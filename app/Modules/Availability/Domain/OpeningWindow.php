<?php

declare(strict_types=1);

namespace App\Modules\Availability\Domain;

/**
 * Weekly opening hours in the local time of the establishment (ISO weekday, 1 = Monday).
 */
final readonly class OpeningWindow
{
    public function __construct(
        public int $weekday,
        public int $opensAtMinute,
        public int $closesAtMinute,
    ) {}
}
