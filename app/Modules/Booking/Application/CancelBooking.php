<?php

declare(strict_types=1);

namespace App\Modules\Booking\Application;

use App\Modules\Booking\Contracts\BookingStatus;
use App\Modules\Booking\Domain\Booking;
use App\Modules\Booking\Domain\CancellationPolicy;
use App\Modules\Identity\Contracts\Actor;
use App\Modules\Shared\Domain\DomainException;
use Carbon\CarbonImmutable;

final class CancelBooking
{
    public function __construct(
        private readonly LockedBooking $locked,
        private readonly ApplyTransition $apply,
        private readonly CancellationPolicy $policy,
    ) {}

    public function handle(Actor $actor, string $bookingId, ?string $reason, bool $asStaff): Booking
    {
        return $this->locked->run($bookingId, function (Booking $booking) use ($actor, $reason, $asStaff): Booking {
            LockedBooking::assertAccess($actor, $booking, $asStaff);

            if (! $asStaff && $booking->status()->isActive() && ! $this->policy->allowsClient($booking, CarbonImmutable::now())) {
                throw new DomainException('cancellation_deadline_passed', 409);
            }

            return ($this->apply)($booking, BookingStatus::Cancelled, $actor->userId, $reason);
        });
    }

    /** The caller has already checked the secret of this booking (GuestAccess). */
    public function handleGuest(string $bookingId, ?string $reason): Booking
    {
        return $this->locked->run($bookingId, function (Booking $booking) use ($reason): Booking {
            if ($booking->status()->isActive() && ! $this->policy->allowsClient($booking, CarbonImmutable::now())) {
                throw new DomainException('cancellation_deadline_passed', 409);
            }

            return ($this->apply)($booking, BookingStatus::Cancelled, null, $reason);
        });
    }
}
