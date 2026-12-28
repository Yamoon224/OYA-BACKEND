<?php

declare(strict_types=1);

namespace App\Modules\Identity\Contracts;

/**
 * The authenticated person, as seen by the other modules.
 */
final readonly class Actor
{
    /** @param list<int> $establishmentIds */
    public function __construct(
        public int $userId,
        public Role $role,
        public array $establishmentIds = [],
        public bool $emailVerified = true,
        public bool $twoFactorEnabled = false,
    ) {}

    public function isStaff(): bool
    {
        return $this->role->atLeast(Role::Agent);
    }

    public function worksAt(int $establishmentId): bool
    {
        if ($this->role === Role::Admin) {
            return true;
        }

        return $this->isStaff() && in_array($establishmentId, $this->establishmentIds, true);
    }

    /** @return list<int>|null null means every establishment */
    public function establishmentScope(): ?array
    {
        return $this->role === Role::Admin ? null : $this->establishmentIds;
    }
}
