<?php

declare(strict_types=1);

namespace App\Modules\Booking\Contracts;

enum BookingStatus: string
{
    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case Completed = 'completed';
    case NoShow = 'no_show';
    case Cancelled = 'cancelled';
    case Rejected = 'rejected';
    case Expired = 'expired';

    /** Figure 1 of the specification. Any other transition is refused. */
    public function canBecome(self $next): bool
    {
        return in_array($next, match ($this) {
            self::Pending => [self::Confirmed, self::Rejected, self::Expired, self::Cancelled],
            self::Confirmed => [self::Completed, self::NoShow, self::Cancelled],
            default => [],
        }, true);
    }

    public function isActive(): bool
    {
        return $this === self::Pending || $this === self::Confirmed;
    }
}
