<?php

declare(strict_types=1);

namespace App\Modules\Transport\Domain;

enum RideStatus: string
{
    case Requested = 'requested';
    case Accepted = 'accepted';
    case Completed = 'completed';
    case Declined = 'declined';
    case Cancelled = 'cancelled';
    case Expired = 'expired';

    /** An open ride keeps its taxi busy. */
    public function isOpen(): bool
    {
        return $this === self::Requested || $this === self::Accepted;
    }

    public function canBecome(self $next): bool
    {
        return match ($this) {
            self::Requested => in_array($next, [self::Accepted, self::Declined, self::Cancelled, self::Expired], true),
            self::Accepted => in_array($next, [self::Completed, self::Cancelled], true),
            default => false,
        };
    }
}
