<?php

declare(strict_types=1);

namespace App\Modules\Booking\Domain;

use App\Modules\Booking\Contracts\BookingStatus;
use DateTimeImmutable;

interface BookingRepository
{
    /** Assigns the identifier. */
    public function add(Booking $booking): void;

    public function save(Booking $booking): void;

    public function find(int $id): ?Booking;

    public function findForUpdate(int $id): ?Booking;

    public function findByIdempotencyKey(int $createdBy, string $key): ?Booking;

    public function recordTransition(int $bookingId, ?BookingStatus $from, BookingStatus $to, ?int $actorId, ?string $reason): void;

    /** @return list<int> pending bookings whose hold has run out */
    public function dueForExpiry(DateTimeImmutable $now, int $limit): array;

    /** @return list<Booking> */
    public function confirmedStartingBetween(DateTimeImmutable $from, DateTimeImmutable $to): array;

    /** @return list<Booking> pending or confirmed bookings touching the window */
    public function activeOverlapping(int $establishmentId, ?int $resourceId, DateTimeImmutable $from, DateTimeImmutable $to): array;

    public function anonymizeClient(int $clientId): void;

    /** @return array{items: list<Booking>, total: int} */
    public function paginate(BookingFilter $filter, int $page, int $perPage): array;
}
