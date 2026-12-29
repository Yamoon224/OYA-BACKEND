<?php

declare(strict_types=1);

namespace App\Modules\Availability\Contracts;

use DateTimeImmutable;

final readonly class Allocation
{
    /**
     * @param  DateTimeImmutable  $endsAt  end of the service, buffer time excluded
     * @param  int  $units  number of billable units: 1 slot, or a number of days
     */
    public function __construct(
        public string $id,
        public DateTimeImmutable $startsAt,
        public DateTimeImmutable $endsAt,
        public ?DateTimeImmutable $expiresAt,
        public int $units,
    ) {}
}
