<?php

declare(strict_types=1);

namespace App\Modules\Booking\Domain;

use DateTimeImmutable;

/** RG-06: free until N hours before the start, N being frozen on the booking. */
final class FreeUntilDeadline implements CancellationPolicy
{
    public function allowsClient(Booking $booking, DateTimeImmutable $now): bool
    {
        return $now <= $booking->startsAt->modify("-{$booking->cancellationHours} hours");
    }
}
