<?php

declare(strict_types=1);

namespace App\Modules\Booking\Contracts;

use DateTimeImmutable;

/** Read access for the other modules. */
interface BookingDirectory
{
    public function summary(string $bookingId): ?BookingSummary;

    /** Whether a booking of this person for this resource has been honoured and is over. */
    public function hasStayed(string $clientId, string $resourceId): bool;

    /** @return list<BookingSummary> */
    public function confirmedStartingBetween(DateTimeImmutable $from, DateTimeImmutable $to): array;
}
