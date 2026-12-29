<?php

declare(strict_types=1);

namespace App\Modules\Booking\Application;

use App\Modules\Booking\Contracts\BookingStatus;
use App\Modules\Booking\Domain\Booking;
use App\Modules\Identity\Contracts\Actor;
use App\Modules\Shared\Domain\DomainException;
use Carbon\CarbonImmutable;

final class ConfirmBooking
{
    public function __construct(
        private readonly LockedBooking $locked,
        private readonly ApplyTransition $apply,
    ) {}

    public function handle(Actor $actor, string $bookingId): Booking
    {
        return $this->locked->run($bookingId, function (Booking $booking) use ($actor): Booking {
            LockedBooking::assertAccess($actor, $booking, asStaff: true);

            // The slot may already have been given to someone else.
            if ($booking->hasExpired(CarbonImmutable::now())) {
                throw new DomainException('booking_expired', 409);
            }

            return ($this->apply)($booking, BookingStatus::Confirmed, $actor->userId);
        });
    }
}
