<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Infrastructure;

use App\Modules\Catalog\Application\CatalogAdmin;
use App\Modules\Catalog\Infrastructure\Models\Establishment;
use App\Modules\Catalog\Infrastructure\Models\Resource;
use App\Modules\Catalog\Infrastructure\Models\ResourcePhoto;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

final class EloquentCatalogAdmin implements CatalogAdmin
{
    public function establishments(?array $scope): array
    {
        return array_values(Establishment::query()
            ->when($scope !== null, fn (Builder $q) => $q->whereIn('id', $scope ?? []))
            ->orderBy('name')->get()
            ->map(PresentResource::establishment(...))->all());
    }

    public function saveEstablishment(?int $id, array $attributes): array
    {
        $establishment = $id === null ? new Establishment : Establishment::query()->findOrFail($id);
        $establishment->fill($attributes)->save();

        return PresentResource::establishment($establishment);
    }

    public function resources(?array $scope): array
    {
        return array_values(Resource::query()->with(['establishment', 'photos'])
            ->when($scope !== null, fn (Builder $q) => $q->whereIn('establishment_id', $scope ?? []))
            ->orderBy('name')->get()
            ->map(PresentResource::admin(...))->all());
    }

    public function resource(int $id): ?array
    {
        $resource = Resource::query()->with(['establishment', 'photos'])->find($id);

        return $resource === null ? null : PresentResource::admin($resource);
    }

    public function saveResource(?int $id, array $attributes): array
    {
        $resource = $id === null ? new Resource : Resource::query()->findOrFail($id);
        $resource->fill($attributes)->save();

        return PresentResource::admin($resource->refresh()->load(['establishment', 'photos']));
    }

    public function establishmentOf(int $resourceId): ?int
    {
        return Resource::query()->find($resourceId)?->establishment_id;
    }

    public function addPhoto(int $resourceId, string $contents): array
    {
        $path = "resources/{$resourceId}/".Str::uuid().'.webp';
        Storage::disk((string) config('catalog.photo_disk'))->put($path, $contents, 'public');
        $photo = ResourcePhoto::query()->create(['resource_id' => $resourceId, 'path' => $path]);

        return ['id' => $photo->id, 'url' => $photo->url()];
    }

    public function deletePhoto(int $resourceId, int $photoId): bool
    {
        $photo = ResourcePhoto::query()->where('resource_id', $resourceId)->find($photoId);

        if ($photo === null) {
            return false;
        }

        Storage::disk((string) config('catalog.photo_disk'))->delete($photo->path);
        $photo->delete();

        return true;
    }
}
