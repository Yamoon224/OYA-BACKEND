<?php

declare(strict_types=1);

namespace App\Modules\Availability\Application;

use App\Modules\Availability\Contracts\Allocation;
use App\Modules\Availability\Contracts\AllocationRequest;
use App\Modules\Availability\Contracts\SlotAllocator;
use App\Modules\Availability\Domain\Occupancy;
use App\Modules\Availability\Domain\SlotGenerator;
use App\Modules\Catalog\Contracts\BookingMode;
use App\Modules\Catalog\Contracts\ResourceCatalog;
use App\Modules\Catalog\Contracts\ResourceData;
use App\Modules\Shared\Domain\DomainException;
use App\Modules\Shared\Domain\Period;
use Carbon\CarbonImmutable;
use DateTimeImmutable;
use DateTimeZone;

/**
 * The only place that writes allocations. Double bookings are prevented by the resource lock:
 * check and insert happen while no other transaction can do the same for this resource.
 */
final class AllocateSlot implements SlotAllocator
{
    public function __construct(
        private readonly AvailabilityStore $store,
        private readonly ResourceCatalog $catalog,
        private readonly SlotGenerator $generator,
    ) {}

    public function lock(string $resourceId): void
    {
        $this->store->lock($resourceId);
    }

    public function allocate(AllocationRequest $request): Allocation
    {
        $this->lock($request->resourceId);

        $resource = $this->catalog->find($request->resourceId) ?? throw DomainException::notFound();
        $now = CarbonImmutable::now();

        if ($request->partySize < 1 || $request->partySize > $resource->capacity) {
            throw new DomainException('capacity_exceeded');
        }

        [$period, $units] = $resource->mode === BookingMode::Slot
            ? [$this->slot($resource, $request), 1]
            : $this->days($resource, $request);

        $this->assertInsideBookingWindow($resource, $period, $request, $now);

        if ($this->store->closures($resource->id, $resource->establishmentId, $period) !== []) {
            throw new DomainException('slot_unavailable', 409);
        }

        $occupied = $period->extendedBy($resource->bufferMinutes);
        $this->store->releaseExpired($resource->id, $now);
        $occupancies = $this->store->occupancies($resource->id, $occupied, $now, forUpdate: true);

        $quantity = $resource->isExclusive ? 1 : $request->partySize;
        $full = $resource->isExclusive
            ? $occupancies !== []
            : Occupancy::peak($occupancies, $occupied) + $quantity > $resource->capacity;

        if ($full) {
            throw new DomainException('slot_unavailable', 409);
        }

        $expiresAt = $this->expiry($resource, $period, $request->holdUntil);
        $id = $this->store->insert($resource->id, $occupied, $quantity, $resource->isExclusive, $expiresAt);

        return new Allocation($id, $period->start, $period->end, $expiresAt, $units);
    }

    public function confirm(string $allocationId): void
    {
        $this->store->clearExpiry($allocationId);
    }

    public function release(string $allocationId): void
    {
        $this->store->release($allocationId, CarbonImmutable::now());
    }

    private function slot(ResourceData $resource, AllocationRequest $request): Period
    {
        $start = $request->startsAt ?? throw new DomainException('invalid_period');
        $timezone = new DateTimeZone($resource->timezone);
        $slots = $this->generator->forDay(
            $start->setTimezone($timezone)->format('Y-m-d'),
            $this->store->openingWindows($resource->id),
            $resource->durationMinutes,
            $timezone,
        );

        foreach ($slots as $slot) {
            if ($slot->start == $start) {
                return $slot;
            }
        }

        throw new DomainException('outside_opening_hours');
    }

    /** @return array{Period, int} */
    private function days(ResourceData $resource, AllocationRequest $request): array
    {
        if ($request->startDate === null || $request->endDate === null) {
            throw new DomainException('invalid_period');
        }

        $timezone = new DateTimeZone($resource->timezone);
        $start = new DateTimeImmutable($request->startDate, $timezone);
        $end = new DateTimeImmutable($request->endDate, $timezone);
        $period = new Period($start, $end);

        return [$period, (int) $start->diff($end)->days];
    }

    private function assertInsideBookingWindow(ResourceData $resource, Period $period, AllocationRequest $request, CarbonImmutable $now): void
    {
        $notice = $request->ignoreMinimumNotice ? 0 : $resource->minNoticeMinutes;
        $earliest = $now->addMinutes($notice);
        $latest = $now->addDays($resource->maxHorizonDays);

        // A day-based booking starts at local midnight: compare dates, so today stays bookable.
        $tooSoon = $resource->mode === BookingMode::Slot
            ? $period->start < $earliest
            : $request->startDate < $earliest->setTimezone($resource->timezone)->format('Y-m-d');

        $tooFar = $resource->mode === BookingMode::Slot
            ? $period->start > $latest
            : $period->end > $latest->addDay();

        if ($tooSoon || $tooFar) {
            throw new DomainException('outside_booking_window');
        }
    }

    /** A pending request lasts until the deadline, and never beyond the start (RG-03). */
    private function expiry(ResourceData $resource, Period $period, ?DateTimeImmutable $holdUntil): ?DateTimeImmutable
    {
        if ($holdUntil === null) {
            return null;
        }

        $limit = $resource->mode === BookingMode::Slot ? $period->start : $period->start->modify('+1 day');

        return min($holdUntil, $limit)->setTimezone(new DateTimeZone('UTC'));
    }
}
