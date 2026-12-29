<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application;

/**
 * Public read side of the catalogue: published resources only.
 */
interface CatalogQueries
{
    /**
     * @param  array{establishment_id?: int|string, type?: string, party_size?: int|string}  $filters
     * @return array{data: list<array<string, mixed>>, meta: array{page: int, per_page: int, total: int}}
     */
    public function publishedResources(array $filters, int $perPage): array;

    /** @return array<string, mixed>|null */
    public function publishedResource(string $id): ?array;

    /** @return list<array<string, mixed>> */
    public function establishments(): array;

    /** @return list<string> */
    public function types(): array;

    /** Path, on the photo disk, of a view of a published resource. */
    public function publishedViewPath(string $resourceId, string $viewId): ?string;
}
