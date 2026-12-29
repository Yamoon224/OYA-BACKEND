<?php

declare(strict_types=1);

namespace App\Modules\Booking\Application;

use App\Modules\Booking\Contracts\BookingStatus;
use App\Modules\Booking\Domain\Booking;
use App\Modules\Identity\Contracts\Actor;

final class RejectBooking
{
    public function __construct(
        private readonly LockedBooking $locked,
        private readonly ApplyTransition $apply,
    ) {}

    public function handle(Actor $actor, string $bookingId, string $reason): Booking
    {
        return $this->locked->run($bookingId, function (Booking $booking) use ($actor, $reason): Booking {
            LockedBooking::assertAccess($actor, $booking, asStaff: true);

            return ($this->apply)($booking, BookingStatus::Rejected, $actor->userId, $reason);
        });
    }
}
