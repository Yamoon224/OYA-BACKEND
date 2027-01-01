<?php

declare(strict_types=1);

namespace App\Modules\Booking\Contracts;

use DateTimeImmutable;

final readonly class BookingSummary
{
    public function __construct(
        public string $id,
        public string $number,
        public BookingStatus $status,
        public ?string $clientId,
        public string $resourceId,
        public string $resourceName,
        public string $establishmentId,
        public string $timezone,
        public DateTimeImmutable $startsAt,
        public DateTimeImmutable $endsAt,
        public int $partySize,
        public int $priceAmount,
        public string $currency,
        // Set only for a booking made without an account.
        public ?string $guestName = null,
        public ?string $guestEmail = null,
        public ?string $guestLink = null,
    ) {}
}
