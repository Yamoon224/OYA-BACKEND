<?php

declare(strict_types=1);

namespace App\Modules\Availability\Application;

use DateTimeImmutable;

/** Write side of opening hours and closures. */
interface PlanningStore
{
    /** @return list<array{weekday: int, opens_at_minute: int, closes_at_minute: int}> */
    public function schedule(int $resourceId): array;

    /** @param list<array{weekday: int, opens_at_minute: int, closes_at_minute: int}> $windows */
    public function replaceSchedule(int $resourceId, array $windows): void;

    /**
     * @param  list<int>|null  $establishmentIds
     * @return list<array<string, mixed>>
     */
    public function upcomingClosures(?array $establishmentIds, DateTimeImmutable $now): array;

    public function addClosure(int $establishmentId, ?int $resourceId, DateTimeImmutable $from, DateTimeImmutable $to, ?string $reason): int;

    public function closureEstablishment(int $closureId): ?int;

    public function deleteClosure(int $closureId): void;
}
