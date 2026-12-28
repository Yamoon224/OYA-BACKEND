<?php

declare(strict_types=1);

namespace App\Modules\Availability\Contracts;

final readonly class AvailabilityChanged
{
    public function __construct(
        public int $actorId,
        public string $action,
        public string $subjectType,
        public int $subjectId,
    ) {}
}
