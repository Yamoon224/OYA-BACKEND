<?php

declare(strict_types=1);

namespace App\Modules\Availability\Application;

use App\Modules\Availability\Contracts\AvailabilityReader;
use App\Modules\Availability\Contracts\SlotView;
use App\Modules\Availability\Domain\Occupancy;
use App\Modules\Availability\Domain\SlotGenerator;
use App\Modules\Catalog\Contracts\BookingMode;
use App\Modules\Catalog\Contracts\ResourceCatalog;
use App\Modules\Shared\Domain\DomainException;
use App\Modules\Shared\Domain\Period;
use Carbon\CarbonImmutable;
use DateTimeImmutable;
use DateTimeZone;

final class ReadAvailability implements AvailabilityReader
{
    public function __construct(
        private readonly AvailabilityStore $store,
        private readonly ResourceCatalog $catalog,
        private readonly SlotGenerator $generator,
    ) {}

    public function slots(string $resourceId, string $fromDate, string $toDate, int $partySize): array
    {
        $resource = $this->catalog->find($resourceId);

        if ($resource === null || ! $resource->published) {
            throw DomainException::notFound();
        }

        $now = CarbonImmutable::now();
        $timezone = new DateTimeZone($resource->timezone);
        $from = new DateTimeImmutable($fromDate, $timezone);
        $until = (new DateTimeImmutable($toDate, $timezone))->modify('+1 day');
        $range = new Period($from, $until->modify('+1 day'));

        $windows = $this->store->openingWindows($resourceId);
        $closures = $this->store->closures($resourceId, $resource->establishmentId, $range);
        $occupancies = $this->store->occupancies($resourceId, $range->extendedBy($resource->bufferMinutes), $now, forUpdate: false);

        $earliest = $now->addMinutes($resource->minNoticeMinutes);
        $latest = $now->addDays($resource->maxHorizonDays);
        $views = [];

        for ($day = $from; $day < $until; $day = $day->modify('+1 day')) {
            $date = $day->format('Y-m-d');
            $periods = $resource->mode === BookingMode::Slot
                ? $this->generator->forDay($date, $windows, $resource->durationMinutes, $timezone)
                : [new Period($day, $day->modify('+1 day'))];

            foreach ($periods as $period) {
                $inWindow = $resource->mode === BookingMode::Slot
                    ? $period->start >= $earliest && $period->start <= $latest
                    : $date >= $earliest->setTimezone($timezone)->format('Y-m-d') && $period->start <= $latest;

                $closed = array_filter($closures, fn (Period $c): bool => $c->overlaps($period)) !== [];
                $peak = Occupancy::peak($occupancies, $period->extendedBy($resource->bufferMinutes));

                $remaining = match (true) {
                    $closed, ! $inWindow => 0,
                    $resource->isExclusive => $peak === 0 ? $resource->capacity : 0,
                    default => max(0, $resource->capacity - $peak),
                };

                $views[] = new SlotView($period->start, $period->end, $remaining >= $partySize, $remaining);
            }
        }

        return $views;
    }
}
