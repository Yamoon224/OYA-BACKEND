<?php

declare(strict_types=1);

namespace App\Modules\Availability\Application;

use DateTimeImmutable;

/** Write side of opening hours and closures. */
interface PlanningStore
{
    /** @return list<array{weekday: int, opens_at_minute: int, closes_at_minute: int}> */
    public function schedule(string $resourceId): array;

    /** @param list<array{weekday: int, opens_at_minute: int, closes_at_minute: int}> $windows */
    public function replaceSchedule(string $resourceId, array $windows): void;

    /**
     * @param  list<string>|null  $establishmentIds
     * @return list<array<string, mixed>>
     */
    public function upcomingClosures(?array $establishmentIds, DateTimeImmutable $now): array;

    public function addClosure(string $establishmentId, ?string $resourceId, DateTimeImmutable $from, DateTimeImmutable $to, ?string $reason): string;

    public function closureEstablishment(string $closureId): ?string;

    public function deleteClosure(string $closureId): void;
}
