<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application;

interface CatalogAdmin
{
    /**
     * @param  list<int>|null  $scope  establishments of the reader, null means all
     * @return list<array<string, mixed>>
     */
    public function establishments(?array $scope): array;

    /**
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    public function saveEstablishment(?int $id, array $attributes): array;

    /**
     * @param  list<int>|null  $scope
     * @return list<array<string, mixed>>
     */
    public function resources(?array $scope): array;

    /** @return array<string, mixed>|null */
    public function resource(int $id): ?array;

    /**
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    public function saveResource(?int $id, array $attributes): array;

    public function establishmentOf(int $resourceId): ?int;

    /** @return array{id: int, url: string} */
    public function addPhoto(int $resourceId, string $contents): array;

    public function deletePhoto(int $resourceId, int $photoId): bool;
}
