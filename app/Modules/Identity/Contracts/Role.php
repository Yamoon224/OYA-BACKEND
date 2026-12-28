<?php

declare(strict_types=1);

namespace App\Modules\Identity\Contracts;

enum Role: string
{
    case Client = 'client';
    case Agent = 'agent';
    case Manager = 'manager';
    case Admin = 'admin';

    public function atLeast(self $role): bool
    {
        return $this->rank() >= $role->rank();
    }

    private function rank(): int
    {
        return match ($this) {
            self::Client => 0,
            self::Agent => 1,
            self::Manager => 2,
            self::Admin => 3,
        };
    }
}
