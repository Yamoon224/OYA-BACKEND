<?php

declare(strict_types=1);

namespace App\Modules\Audit\Application;

/** Append only: there is deliberately no update or delete. */
interface AuditTrail
{
    /** @param array<string, mixed> $context */
    public function record(?string $actorId, string $action, string $subjectType, string $subjectId, array $context = []): void;

    /** @return array{items: list<array<string, mixed>>, total: int} */
    public function paginate(int $page, int $perPage, ?string $sort = null, bool $descending = true): array;
}
