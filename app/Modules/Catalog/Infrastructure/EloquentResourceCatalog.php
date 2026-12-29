<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Infrastructure;

use App\Modules\Catalog\Contracts\ResourceCatalog;
use App\Modules\Catalog\Contracts\ResourceData;
use App\Modules\Catalog\Infrastructure\Models\Resource;
use Illuminate\Database\Eloquent\Builder;

final class EloquentResourceCatalog implements ResourceCatalog
{
    public function find(string $resourceId): ?ResourceData
    {
        return Resource::query()->with('establishment')->find($resourceId)?->toData();
    }

    public function published(?string $establishmentId, ?string $type, int $partySize, int $limit): array
    {
        return array_values(Resource::query()
            ->with('establishment')
            ->where('published', true)
            ->where('capacity', '>=', $partySize)
            ->when($establishmentId, fn (Builder $q) => $q->where('establishment_id', $establishmentId))
            ->when($type, fn (Builder $q) => $q->where('type', $type))
            ->orderBy('name')
            ->limit($limit)
            ->get()
            ->map(fn (Resource $r): ResourceData => $r->toData())
            ->all());
    }
}
