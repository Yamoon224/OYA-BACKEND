<?php

declare(strict_types=1);

namespace App\Modules\Availability\Contracts;

final readonly class AvailabilityChanged
{
    public function __construct(
        public string $actorId,
        public string $action,
        public string $subjectType,
        public string $subjectId,
    ) {}
}
