<?php

declare(strict_types=1);

namespace App\Modules\Transport\Domain;

final readonly class Fare
{
    public function __construct(
        public string $id,
        public string $origin,
        public string $destination,
        public int $priceAmount,
        public string $currency,
        public bool $active,
    ) {}
}
