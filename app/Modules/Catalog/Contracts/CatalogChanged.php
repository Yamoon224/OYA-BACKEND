<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Contracts;

final readonly class CatalogChanged
{
    public function __construct(
        public string $actorId,
        public string $action,
        public string $subjectType,
        public string $subjectId,
    ) {}
}
