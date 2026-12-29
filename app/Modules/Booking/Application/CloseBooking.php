<?php

declare(strict_types=1);

namespace App\Modules\Booking\Application;

use App\Modules\Booking\Contracts\BookingStatus;
use App\Modules\Booking\Domain\Booking;
use App\Modules\Identity\Contracts\Actor;
use App\Modules\Shared\Domain\DomainException;
use Carbon\CarbonImmutable;

/** BO-06: the visit happened (completed) or the client did not come (no show). */
final class CloseBooking
{
    public function __construct(
        private readonly LockedBooking $locked,
        private readonly ApplyTransition $apply,
    ) {}

    public function complete(Actor $actor, string $bookingId): Booking
    {
        return $this->close($actor, $bookingId, BookingStatus::Completed);
    }

    public function noShow(Actor $actor, string $bookingId): Booking
    {
        return $this->close($actor, $bookingId, BookingStatus::NoShow);
    }

    private function close(Actor $actor, string $bookingId, BookingStatus $outcome): Booking
    {
        return $this->locked->run($bookingId, function (Booking $booking) use ($actor, $outcome): Booking {
            LockedBooking::assertAccess($actor, $booking, asStaff: true);

            if (! $booking->hasStarted(CarbonImmutable::now())) {
                throw new DomainException('booking_not_started', 409);
            }

            return ($this->apply)($booking, $outcome, $actor->userId);
        });
    }
}
