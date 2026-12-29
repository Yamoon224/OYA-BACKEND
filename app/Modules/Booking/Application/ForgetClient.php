<?php

declare(strict_types=1);

namespace App\Modules\Booking\Application;

use App\Modules\Booking\Contracts\BookingStatus;
use App\Modules\Booking\Domain\Booking;
use App\Modules\Booking\Domain\BookingFilter;
use App\Modules\Booking\Domain\BookingRepository;
use App\Modules\Identity\Contracts\AccountDeleting;

/** When an account is deleted: upcoming bookings are cancelled, the rest is anonymised. */
final class ForgetClient
{
    public function __construct(
        private readonly BookingRepository $bookings,
        private readonly LockedBooking $locked,
        private readonly ApplyTransition $apply,
    ) {}

    public function handle(AccountDeleting $event): void
    {
        $items = $this->bookings->paginate(new BookingFilter(clientId: $event->userId), 1, 10_000)['items'];

        foreach ($items as $booking) {
            if ($booking->status()->isActive()) {
                $this->locked->run((string) $booking->id, fn (Booking $b): Booking => ($this->apply)($b, BookingStatus::Cancelled, $event->userId, 'account_deleted'));
            }
        }

        $this->bookings->anonymizeClient($event->userId);
    }
}
