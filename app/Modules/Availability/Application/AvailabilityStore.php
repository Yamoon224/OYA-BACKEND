<?php

declare(strict_types=1);

namespace App\Modules\Availability\Application;

use App\Modules\Availability\Domain\Occupancy;
use App\Modules\Availability\Domain\OpeningWindow;
use App\Modules\Shared\Domain\Period;
use DateTimeImmutable;

interface AvailabilityStore
{
    public function lock(string $resourceId): void;

    /** @return list<OpeningWindow> */
    public function openingWindows(string $resourceId): array;

    /** @return list<Period> */
    public function closures(string $resourceId, string $establishmentId, Period $window): array;

    public function releaseExpired(string $resourceId, DateTimeImmutable $now): void;

    /**
     * Occupations neither released nor expired that touch the window.
     *
     * @return list<Occupancy>
     */
    public function occupancies(string $resourceId, Period $window, DateTimeImmutable $now, bool $forUpdate): array;

    public function insert(string $resourceId, Period $period, int $quantity, bool $exclusive, ?DateTimeImmutable $expiresAt): string;

    public function clearExpiry(string $allocationId): void;

    public function release(string $allocationId, DateTimeImmutable $now): void;
}
