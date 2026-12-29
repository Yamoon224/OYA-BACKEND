<?php

declare(strict_types=1);

namespace App\Modules\Booking\Application;

use App\Modules\Availability\Contracts\SlotAllocator;
use App\Modules\Booking\Contracts\BookingStatus;
use App\Modules\Booking\Contracts\BookingStatusChanged;
use App\Modules\Booking\Domain\Booking;
use App\Modules\Booking\Domain\BookingRepository;
use Illuminate\Contracts\Events\Dispatcher;

/** Changes the status, frees the slot when needed, keeps the history and publishes the event. */
final class ApplyTransition
{
    public function __construct(
        private readonly BookingRepository $bookings,
        private readonly SlotAllocator $allocator,
        private readonly Dispatcher $events,
    ) {}

    public function __invoke(Booking $booking, BookingStatus $to, ?string $actorId, ?string $reason = null): Booking
    {
        $from = $booking->transitionTo($to);

        match ($to) {
            BookingStatus::Confirmed => $this->allocator->confirm($booking->allocationId),
            BookingStatus::Cancelled, BookingStatus::Rejected, BookingStatus::Expired => $this->allocator->release($booking->allocationId),
            default => null,
        };

        $id = (string) $booking->id;
        $this->bookings->save($booking);
        $this->bookings->recordTransition($id, $from, $to, $actorId, $reason);
        $this->events->dispatch(new BookingStatusChanged($id, $actorId, $from, $to, $reason));

        return $booking;
    }
}
