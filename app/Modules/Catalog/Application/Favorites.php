<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application;

/** The resources a person has saved. Unpublished ones are kept but not shown. */
interface Favorites
{
    /** @return list<array<string, mixed>> latest first */
    public function of(string $userId): array;

    /** Returns false when there is no such published resource. */
    public function add(string $userId, string $resourceId): bool;

    public function remove(string $userId, string $resourceId): void;

    public function forget(string $userId): void;
}
