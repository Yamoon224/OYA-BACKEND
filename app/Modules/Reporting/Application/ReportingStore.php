<?php

declare(strict_types=1);

namespace App\Modules\Reporting\Application;

use App\Modules\Booking\Contracts\BookingSummary;

/** Own copy of the figures, fed by events: the booking tables are never queried. */
interface ReportingStore
{
    public function project(BookingSummary $booking): void;

    /**
     * @param  list<string>|null  $establishmentIds
     * @return list<array{resource_id: string, resource_name: string, establishment_id: string, bookings: int, cancelled: int, no_show: int, booked_minutes: int, revenue: int, currency: string}>
     */
    public function totals(string $fromUtc, string $toUtc, ?array $establishmentIds): array;
}
