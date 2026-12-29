<?php

declare(strict_types=1);

namespace App\Modules\Availability\Application;

use App\Modules\Availability\Contracts\OpeningHours;
use DateTimeImmutable;

final class CountOpenMinutes implements OpeningHours
{
    public function __construct(private readonly AvailabilityStore $store) {}

    public function openMinutes(string $resourceId, string $fromDate, string $toDate): int
    {
        $perWeekday = array_fill(1, 7, 0);

        foreach ($this->store->openingWindows($resourceId) as $window) {
            $perWeekday[$window->weekday] += $window->closesAtMinute - $window->opensAtMinute;
        }

        $total = 0;
        $end = new DateTimeImmutable($toDate);

        for ($day = new DateTimeImmutable($fromDate); $day <= $end; $day = $day->modify('+1 day')) {
            $total += $perWeekday[(int) $day->format('N')];
        }

        return $total;
    }
}
