<?php

declare(strict_types=1);

namespace App\Modules\Availability\Contracts;

use DateTimeImmutable;

final readonly class SlotView
{
    public function __construct(
        public DateTimeImmutable $startsAt,
        public DateTimeImmutable $endsAt,
        public bool $available,
        public int $remaining,
    ) {}
}
