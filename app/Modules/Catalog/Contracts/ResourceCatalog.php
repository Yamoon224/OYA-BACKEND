<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Contracts;

interface ResourceCatalog
{
    public function find(int $resourceId): ?ResourceData;

    /** @return list<ResourceData> published resources, for the search by date */
    public function published(?int $establishmentId, ?string $type, int $partySize, int $limit): array;
}
