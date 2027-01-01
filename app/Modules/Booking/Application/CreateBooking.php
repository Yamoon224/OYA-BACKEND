<?php

declare(strict_types=1);

namespace App\Modules\Booking\Application;

use App\Modules\Availability\Contracts\AllocationRequest;
use App\Modules\Availability\Contracts\SlotAllocator;
use App\Modules\Booking\Contracts\BookingCreated;
use App\Modules\Booking\Contracts\BookingStatus;
use App\Modules\Booking\Domain\Booking;
use App\Modules\Booking\Domain\BookingNumber;
use App\Modules\Booking\Domain\BookingRepository;
use App\Modules\Booking\Domain\PricingPolicy;
use App\Modules\Catalog\Contracts\ResourceCatalog;
use App\Modules\Identity\Contracts\Actor;
use App\Modules\Shared\Domain\DomainException;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Database\ConnectionInterface;

final class CreateBooking
{
    public function __construct(
        private readonly ConnectionInterface $db,
        private readonly BookingRepository $bookings,
        private readonly SlotAllocator $allocator,
        private readonly ResourceCatalog $catalog,
        private readonly PricingPolicy $pricing,
        private readonly Dispatcher $events,
        private readonly GuestAccess $guests,
        private readonly int $pendingHoldHours,
        private readonly int $guestActiveLimit,
    ) {}

    /**
     * @param  Actor|null  $actor  null for a customer who books without an account
     * @param  bool  $byStaff  manual entry from the backoffice (BO-05)
     * @return array{booking: Booking, replayed: bool}
     */
    public function handle(?Actor $actor, NewBooking $input, bool $byStaff = false): array
    {
        // CL-04: an account must have proven its e-mail before it can hold a slot.
        if (! $byStaff && $actor !== null && ! $actor->emailVerified) {
            throw new DomainException('email_not_verified', 403);
        }

        $authorId = $actor->userId ?? $this->guests->authorId((string) $input->customerEmail);

        return $this->db->transaction(function () use ($actor, $input, $byStaff, $authorId): array {
            // Lock first: a replay racing with the original request waits here, then finds it.
            $this->allocator->lock($input->resourceId);

            $existing = $this->bookings->findByIdempotencyKey($authorId, $input->idempotencyKey);

            if ($existing !== null) {
                if ($existing->requestHash !== $input->fingerprint()) {
                    throw new DomainException('idempotency_key_reused');
                }

                return ['booking' => $existing, 'replayed' => true];
            }

            $resource = $this->catalog->find($input->resourceId);

            if ($resource === null || (! $byStaff && ! $resource->published)) {
                throw DomainException::notFound();
            }

            if ($byStaff && ! $actor?->worksAt($resource->establishmentId)) {
                throw DomainException::forbidden();
            }

            // Without an account nothing else stops one person from holding every slot.
            if ($actor === null && $this->bookings->countUpcomingGuest((string) $input->customerEmail, CarbonImmutable::now()) >= $this->guestActiveLimit) {
                throw new DomainException('guest_booking_limit', 409);
            }

            $confirmed = $byStaff || $resource->autoConfirm;

            $allocation = $this->allocator->allocate(new AllocationRequest(
                resourceId: $resource->id,
                partySize: $input->partySize,
                startsAt: $input->startsAt,
                startDate: $input->startDate,
                endDate: $input->endDate,
                holdUntil: $confirmed ? null : CarbonImmutable::now()->addHours($this->pendingHoldHours),
                ignoreMinimumNotice: $byStaff,
            ));

            $booking = new Booking(
                id: null,
                number: BookingNumber::generate(),
                clientId: $byStaff ? $input->clientId : $actor?->userId,
                customerName: $byStaff || $actor === null ? $input->customerName : null,
                customerPhone: $byStaff || $actor === null ? $input->customerPhone : null,
                resourceId: $resource->id,
                resourceName: $resource->name,
                establishmentId: $resource->establishmentId,
                timezone: $resource->timezone,
                allocationId: $allocation->id,
                startsAt: $allocation->startsAt,
                endsAt: $allocation->endsAt,
                partySize: $input->partySize,
                status: $confirmed ? BookingStatus::Confirmed : BookingStatus::Pending,
                priceAmount: $this->pricing->total($resource->priceAmount, $allocation->units),
                unitPriceAmount: $resource->priceAmount,
                currency: $resource->currency,
                cancellationHours: $resource->cancellationHours,
                autoConfirm: $resource->autoConfirm,
                expiresAt: $allocation->expiresAt,
                createdBy: $authorId,
                idempotencyKey: $input->idempotencyKey,
                requestHash: $input->fingerprint(),
                customerEmail: $actor === null ? $input->customerEmail : null,
            );

            $this->bookings->add($booking);
            $id = (string) $booking->id;
            $this->bookings->recordTransition($id, null, $booking->status(), $actor?->userId, null);
            $this->events->dispatch(new BookingCreated($id, $actor?->userId, $booking->status()));

            return ['booking' => $booking, 'replayed' => false];
        }, 3);
    }
}
