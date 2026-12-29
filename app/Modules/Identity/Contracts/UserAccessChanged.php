<?php

declare(strict_types=1);

namespace App\Modules\Identity\Contracts;

final readonly class UserAccessChanged
{
    /** @param list<string> $establishmentIds */
    public function __construct(
        public string $actorId,
        public string $userId,
        public Role $role,
        public array $establishmentIds,
        public bool $disabled,
    ) {}
}
