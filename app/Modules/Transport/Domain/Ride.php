<?php

declare(strict_types=1);

namespace App\Modules\Transport\Domain;

use DateTimeImmutable;

final readonly class Ride
{
    public function __construct(
        public string $id,
        public string $number,
        public ?Taxi $taxi,
        public string $passengerName,
        public string $passengerPhone,
        public float $pickupLatitude,
        public float $pickupLongitude,
        public ?string $pickupNote,
        public string $destination,
        public ?string $fareLabel,
        public ?int $priceAmount,
        public ?string $currency,
        public RideStatus $status,
        public string $callStatus,
        public string $requestHash,
        public DateTimeImmutable $requestedAt,
    ) {}
}
