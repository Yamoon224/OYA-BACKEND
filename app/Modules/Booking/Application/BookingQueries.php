<?php

declare(strict_types=1);

namespace App\Modules\Booking\Application;

use App\Modules\Availability\Contracts\ClosureImpact;
use App\Modules\Booking\Contracts\BookingDirectory;
use App\Modules\Booking\Contracts\BookingSummary;
use App\Modules\Booking\Domain\Booking;
use App\Modules\Booking\Domain\BookingFilter;
use App\Modules\Booking\Domain\BookingRepository;
use App\Modules\Identity\Contracts\PersonalDataSource;
use Carbon\CarbonImmutable;
use DateTimeImmutable;

final class BookingQueries implements BookingDirectory, ClosureImpact, PersonalDataSource
{
    public function __construct(
        private readonly BookingRepository $bookings,
        private readonly GuestAccess $guests,
    ) {}

    public function summary(string $bookingId): ?BookingSummary
    {
        $booking = $this->bookings->find($bookingId);

        return $booking === null ? null : $this->toSummary($booking);
    }

    public function hasStayed(string $clientId, string $resourceId): bool
    {
        return $this->bookings->hasPastStay($clientId, $resourceId, CarbonImmutable::now());
    }

    public function confirmedStartingBetween(DateTimeImmutable $from, DateTimeImmutable $to): array
    {
        return array_map($this->toSummary(...), $this->bookings->confirmedStartingBetween($from, $to));
    }

    public function affected(string $establishmentId, ?string $resourceId, DateTimeImmutable $from, DateTimeImmutable $to): array
    {
        return array_map(fn (Booking $b): array => [
            'id' => (string) $b->id,
            'number' => $b->number,
            'resource_name' => $b->resourceName,
            'starts_at' => $b->startsAt->format(DATE_ATOM),
            'status' => $b->status()->value,
        ], $this->bookings->activeOverlapping($establishmentId, $resourceId, $from, $to));
    }

    public function section(): string
    {
        return 'bookings';
    }

    public function exportFor(string $userId): array
    {
        $items = $this->bookings->paginate(new BookingFilter(clientId: $userId), 1, 10_000)['items'];

        return array_map(fn (Booking $b): array => [
            'number' => $b->number,
            'resource' => $b->resourceName,
            'starts_at' => $b->startsAt->format(DATE_ATOM),
            'ends_at' => $b->endsAt->format(DATE_ATOM),
            'party_size' => $b->partySize,
            'status' => $b->status()->value,
            'price_amount' => $b->priceAmount,
            'currency' => $b->currency,
        ], $items);
    }

    private function toSummary(Booking $b): BookingSummary
    {
        return new BookingSummary(
            (string) $b->id, $b->number, $b->status(), $b->clientId, $b->resourceId, $b->resourceName,
            $b->establishmentId, $b->timezone, $b->startsAt, $b->endsAt, $b->partySize, $b->priceAmount, $b->currency,
            guestName: $b->customerEmail === null ? null : $b->customerName,
            guestEmail: $b->customerEmail,
            guestLink: $b->customerEmail === null ? null : $this->guests->link((string) $b->id),
        );
    }
}
