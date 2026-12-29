<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application;

interface CatalogAdmin
{
    /**
     * @param  list<string>|null  $scope  establishments of the reader, null means all
     * @return list<array<string, mixed>>
     */
    public function establishments(?array $scope): array;

    /**
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    public function saveEstablishment(?string $id, array $attributes): array;

    /**
     * @param  list<string>|null  $scope
     * @return list<array<string, mixed>>
     */
    public function resources(?array $scope): array;

    /** @return array<string, mixed>|null */
    public function resource(string $id): ?array;

    /**
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    public function saveResource(?string $id, array $attributes): array;

    public function establishmentOf(string $resourceId): ?string;

    /** @return array{id: string, url: string} */
    public function addPhoto(string $resourceId, string $contents): array;

    public function deletePhoto(string $resourceId, string $photoId): bool;

    /** @return array{id: string, kind: string, label: string|null, url: string} */
    public function addView(string $resourceId, string $kind, string $contents, ?string $label): array;

    public function deleteView(string $resourceId, string $viewId): bool;
}
