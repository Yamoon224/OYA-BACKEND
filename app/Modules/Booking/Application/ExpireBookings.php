<?php

declare(strict_types=1);

namespace App\Modules\Booking\Application;

use App\Modules\Booking\Contracts\BookingStatus;
use App\Modules\Booking\Domain\Booking;
use App\Modules\Booking\Domain\BookingRepository;
use Carbon\CarbonImmutable;

/** RG-03, run every minute by the scheduler. */
final class ExpireBookings
{
    public function __construct(
        private readonly BookingRepository $bookings,
        private readonly LockedBooking $locked,
        private readonly ApplyTransition $apply,
    ) {}

    public function handle(): int
    {
        $expired = 0;

        foreach ($this->bookings->dueForExpiry(CarbonImmutable::now(), 500) as $id) {
            $expired += $this->locked->run($id, function (Booking $booking): int {
                // It may have been confirmed or cancelled since the list was read.
                if (! $booking->hasExpired(CarbonImmutable::now())) {
                    return 0;
                }

                ($this->apply)($booking, BookingStatus::Expired, null);

                return 1;
            });
        }

        return $expired;
    }
}
