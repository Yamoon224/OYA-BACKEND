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

    public function find(string $id): ?Booking;

    public function findForUpdate(string $id): ?Booking;

    public function findByIdempotencyKey(string $createdBy, string $key): ?Booking;

    public function recordTransition(string $bookingId, ?BookingStatus $from, BookingStatus $to, ?string $actorId, ?string $reason): void;

    /** @return list<string> pending bookings whose hold has run out */
    public function dueForExpiry(DateTimeImmutable $now, int $limit): array;

    public function hasPastStay(string $clientId, string $resourceId, DateTimeImmutable $now): bool;

    /** @return list<Booking> */
    public function confirmedStartingBetween(DateTimeImmutable $from, DateTimeImmutable $to): array;

    /** @return list<Booking> pending or confirmed bookings touching the window */
    public function activeOverlapping(string $establishmentId, ?string $resourceId, DateTimeImmutable $from, DateTimeImmutable $to): array;

    public function anonymizeClient(string $clientId): void;

    /** Bookings still to come that were made without an account with this e-mail. */
    public function countUpcomingGuest(string $email, DateTimeImmutable $now): int;

    /** @return array{items: list<Booking>, total: int} */
    public function paginate(BookingFilter $filter, int $page, int $perPage, ?string $sort = null, bool $descending = false): array;
}
