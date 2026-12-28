<?php

declare(strict_types=1);

namespace App\Modules\Identity\Contracts;

final readonly class UserAccessChanged
{
    /** @param list<int> $establishmentIds */
    public function __construct(
        public int $actorId,
        public int $userId,
        public Role $role,
        public array $establishmentIds,
        public bool $disabled,
    ) {}
}
