<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Infrastructure;

use App\Modules\Catalog\Application\Favorites;
use App\Modules\Catalog\Infrastructure\Models\Resource;
use App\Modules\Identity\Contracts\AccountDeleting;
use App\Modules\Identity\Contracts\PersonalDataSource;
use Illuminate\Support\Facades\DB;

final class DatabaseFavorites implements Favorites, PersonalDataSource
{
    public function of(string $userId): array
    {
        return array_values(Resource::query()->with(['establishment', 'photos', 'views'])
            ->join('favorites', 'favorites.resource_id', '=', 'resources.id')
            ->where('favorites.user_id', $userId)
            ->where('published', true)
            ->orderByDesc('favorites.created_at')
            ->orderByDesc('resources.id')
            ->get('resources.*')
            ->map(PresentResource::public(...))->all());
    }

    public function add(string $userId, string $resourceId): bool
    {
        if (! Resource::query()->whereKey($resourceId)->where('published', true)->exists()) {
            return false;
        }

        // Saving twice is not an error.
        DB::table('favorites')->insertOrIgnore(['user_id' => $userId, 'resource_id' => $resourceId, 'created_at' => now()]);

        return true;
    }

    public function remove(string $userId, string $resourceId): void
    {
        DB::table('favorites')->where('user_id', $userId)->where('resource_id', $resourceId)->delete();
    }

    public function forget(string $userId): void
    {
        DB::table('favorites')->where('user_id', $userId)->delete();
    }

    public function handle(AccountDeleting $event): void
    {
        $this->forget($event->userId);
    }

    public function section(): string
    {
        return 'favorites';
    }

    public function exportFor(string $userId): array
    {
        return array_values(DB::table('favorites')
            ->join('resources', 'resources.id', '=', 'favorites.resource_id')
            ->where('user_id', $userId)
            ->get(['resources.name', 'favorites.created_at'])
            ->map(fn (object $row): array => (array) $row)->all());
    }
}
