<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Infrastructure;

use App\Modules\Catalog\Application\CatalogQueries;
use App\Modules\Catalog\Infrastructure\Models\Establishment;
use App\Modules\Catalog\Infrastructure\Models\Resource;
use App\Modules\Catalog\Infrastructure\Models\ResourceView;
use Illuminate\Database\Eloquent\Builder;

final class EloquentCatalogQueries implements CatalogQueries
{
    public function publishedResources(array $filters, int $perPage): array
    {
        $page = Resource::query()
            ->with(['establishment', 'photos', 'views'])
            ->where('published', true)
            ->when($filters['establishment_id'] ?? null, fn (Builder $q, mixed $id) => $q->where('establishment_id', $id))
            ->when($filters['type'] ?? null, fn (Builder $q, mixed $type) => $q->where('type', $type))
            ->when($filters['party_size'] ?? null, fn (Builder $q, mixed $size) => $q->where('capacity', '>=', $size))
            ->orderBy('name')
            ->paginate($perPage);

        return [
            'data' => array_values(array_map(PresentResource::public(...), $page->items())),
            'meta' => ['page' => $page->currentPage(), 'per_page' => $page->perPage(), 'total' => $page->total()],
        ];
    }

    public function publishedResource(string $id): ?array
    {
        $resource = Resource::query()->with(['establishment', 'photos', 'views'])->where('published', true)->find($id);

        return $resource === null ? null : PresentResource::public($resource);
    }

    public function publishedViewPath(string $resourceId, string $viewId): ?string
    {
        if (! Resource::query()->whereKey($resourceId)->where('published', true)->exists()) {
            return null;
        }

        return ResourceView::query()->where('resource_id', $resourceId)->find($viewId)?->path;
    }

    public function establishments(): array
    {
        return array_values(Establishment::query()->orderBy('name')->get()
            ->map(PresentResource::establishment(...))->all());
    }

    public function types(): array
    {
        return array_values(Resource::query()->where('published', true)->distinct()->orderBy('type')->pluck('type')
            ->map(fn (mixed $type): string => (string) $type)->all());
    }
}
