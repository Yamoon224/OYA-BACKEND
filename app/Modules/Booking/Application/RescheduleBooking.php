<?php

declare(strict_types=1);

namespace App\Modules\Booking\Application;

use App\Modules\Availability\Contracts\AllocationRequest;
use App\Modules\Availability\Contracts\SlotAllocator;
use App\Modules\Booking\Contracts\BookingRescheduled;
use App\Modules\Booking\Contracts\BookingStatus;
use App\Modules\Booking\Domain\Booking;
use App\Modules\Booking\Domain\BookingRepository;
use App\Modules\Booking\Domain\CancellationPolicy;
use App\Modules\Booking\Domain\PricingPolicy;
use App\Modules\Identity\Contracts\Actor;
use App\Modules\Shared\Domain\DomainException;
use Carbon\CarbonImmutable;
use DateTimeImmutable;
use Illuminate\Contracts\Events\Dispatcher;

/**
 * RG-07: the old slot is freed and the new one taken in one transaction. If the new one is
 * refused, everything rolls back and the initial booking is left intact.
 */
final class RescheduleBooking
{
    public function __construct(
        private readonly LockedBooking $locked,
        private readonly BookingRepository $bookings,
        private readonly SlotAllocator $allocator,
        private readonly CancellationPolicy $policy,
        private readonly PricingPolicy $pricing,
        private readonly Dispatcher $events,
        private readonly int $pendingHoldHours,
    ) {}

    public function handle(
        Actor $actor,
        string $bookingId,
        ?DateTimeImmutable $startsAt,
        ?string $startDate,
        ?string $endDate,
        bool $asStaff,
        ?string $reason = null,
    ): Booking {
        return $this->locked->run($bookingId, function (Booking $booking) use ($actor, $bookingId, $startsAt, $startDate, $endDate, $asStaff, $reason): Booking {
            LockedBooking::assertAccess($actor, $booking, $asStaff);
            $now = CarbonImmutable::now();

            if (! $booking->status()->isActive() || $booking->hasExpired($now)) {
                throw new DomainException('invalid_transition', 409);
            }

            // CL-09: online for automatic confirmation only, and not as a way around the deadline.
            if (! $asStaff && (! $booking->autoConfirm || ! $this->policy->allowsClient($booking, $now))) {
                throw new DomainException('reschedule_not_allowed', 409);
            }

            $this->allocator->release($booking->allocationId);

            $allocation = $this->allocator->allocate(new AllocationRequest(
                resourceId: $booking->resourceId,
                partySize: $booking->partySize,
                startsAt: $startsAt,
                startDate: $startDate,
                endDate: $endDate,
                holdUntil: $booking->status() === BookingStatus::Pending ? $now->addHours($this->pendingHoldHours) : null,
                ignoreMinimumNotice: $asStaff,
            ));

            $booking->allocationId = $allocation->id;
            $booking->startsAt = $allocation->startsAt;
            $booking->endsAt = $allocation->endsAt;
            $booking->expiresAt = $allocation->expiresAt;
            // The unit price stays the one agreed at booking time.
            $booking->priceAmount = $this->pricing->total($booking->unitPriceAmount, $allocation->units);

            $this->bookings->save($booking);
            $this->bookings->recordTransition($bookingId, $booking->status(), $booking->status(), $actor->userId, $reason ?? 'rescheduled');
            $this->events->dispatch(new BookingRescheduled($bookingId, $actor->userId));

            return $booking;
        });
    }
}
