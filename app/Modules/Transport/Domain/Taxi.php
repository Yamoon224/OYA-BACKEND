<?php

declare(strict_types=1);

namespace App\Modules\Transport\Domain;

use DateTimeImmutable;

final readonly class Taxi
{
    public function __construct(
        public string $id,
        public string $driverName,
        public string $phone,
        public string $vehicle,
        public string $plate,
        public int $seats,
        public float $baseLatitude,
        public float $baseLongitude,
        public ?float $liveLatitude,
        public ?float $liveLongitude,
        public ?DateTimeImmutable $liveAt,
        public bool $available,
        public bool $active,
        public int $linkVersion,
    ) {}
}
