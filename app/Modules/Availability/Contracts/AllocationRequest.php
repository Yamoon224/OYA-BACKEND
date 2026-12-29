<?php

declare(strict_types=1);

namespace App\Modules\Availability\Contracts;

use DateTimeImmutable;

final readonly class AllocationRequest
{
    /**
     * @param  DateTimeImmutable|null  $startsAt  slot mode
     * @param  string|null  $startDate  period mode, local Y-m-d
     * @param  string|null  $endDate  period mode, local Y-m-d of departure (excluded)
     * @param  DateTimeImmutable|null  $holdUntil  set for a pending request, null once confirmed
     */
    public function __construct(
        public string $resourceId,
        public int $partySize,
        public ?DateTimeImmutable $startsAt = null,
        public ?string $startDate = null,
        public ?string $endDate = null,
        public ?DateTimeImmutable $holdUntil = null,
        public bool $ignoreMinimumNotice = false,
    ) {}
}
