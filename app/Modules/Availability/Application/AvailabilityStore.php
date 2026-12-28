<?php

declare(strict_types=1);

namespace App\Modules\Availability\Application;

use App\Modules\Availability\Domain\Occupancy;
use App\Modules\Availability\Domain\OpeningWindow;
use App\Modules\Shared\Domain\Period;
use DateTimeImmutable;

interface AvailabilityStore
{
    public function lock(int $resourceId): void;

    /** @return list<OpeningWindow> */
    public function openingWindows(int $resourceId): array;

    /** @return list<Period> */
    public function closures(int $resourceId, int $establishmentId, Period $window): array;

    public function releaseExpired(int $resourceId, DateTimeImmutable $now): void;

    /**
     * Occupations neither released nor expired that touch the window.
     *
     * @return list<Occupancy>
     */
    public function occupancies(int $resourceId, Period $window, DateTimeImmutable $now, bool $forUpdate): array;

    public function insert(int $resourceId, Period $period, int $quantity, bool $exclusive, ?DateTimeImmutable $expiresAt): int;

    public function clearExpiry(int $allocationId): void;

    public function release(int $allocationId, DateTimeImmutable $now): void;
}
