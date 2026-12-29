<?php

declare(strict_types=1);

namespace App\Modules\Booking\Application;

use App\Modules\Availability\Contracts\SlotAllocator;
use App\Modules\Booking\Domain\Booking;
use App\Modules\Booking\Domain\BookingRepository;
use App\Modules\Identity\Contracts\Actor;
use App\Modules\Shared\Domain\DomainException;
use Closure;
use Illuminate\Database\ConnectionInterface;

/**
 * Runs a change on a booking inside a transaction. Locks are always taken in the same order
 * (resource, then booking), which avoids deadlocks with booking creation.
 */
final class LockedBooking
{
    public function __construct(
        private readonly ConnectionInterface $db,
        private readonly BookingRepository $bookings,
        private readonly SlotAllocator $allocator,
    ) {}

    /**
     * @template T
     *
     * @param  Closure(Booking): T  $change
     * @return T
     */
    public function run(string $bookingId, Closure $change): mixed
    {
        return $this->db->transaction(function () use ($bookingId, $change): mixed {
            $resourceId = $this->bookings->find($bookingId)->resourceId ?? throw DomainException::notFound();
            $this->allocator->lock($resourceId);
            $booking = $this->bookings->findForUpdate($bookingId) ?? throw DomainException::notFound();

            return $change($booking);
        }, 3);
    }

    /**
     * Someone else's booking answers "not found", so its existence is not revealed.
     */
    public static function assertAccess(Actor $actor, Booking $booking, bool $asStaff): void
    {
        $allowed = $asStaff
            ? $actor->worksAt($booking->establishmentId)
            : $booking->clientId === $actor->userId;

        if (! $allowed) {
            throw DomainException::notFound();
        }
    }
}
