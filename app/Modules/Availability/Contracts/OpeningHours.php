<?php

declare(strict_types=1);

namespace App\Modules\Availability\Contracts;

interface OpeningHours
{
    /** Scheduled opening time of a resource between two local dates, both included. */
    public function openMinutes(int $resourceId, string $fromDate, string $toDate): int;
}
