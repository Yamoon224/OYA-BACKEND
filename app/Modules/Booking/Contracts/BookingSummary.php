<?php

declare(strict_types=1);

namespace App\Modules\Booking\Contracts;

use DateTimeImmutable;

final readonly class BookingSummary
{
    public function __construct(
        public int $id,
        public string $number,
        public BookingStatus $status,
        public ?int $clientId,
        public int $resourceId,
        public string $resourceName,
        public int $establishmentId,
        public string $timezone,
        public DateTimeImmutable $startsAt,
        public DateTimeImmutable $endsAt,
        public int $partySize,
        public int $priceAmount,
        public string $currency,
    ) {}
}
