<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application;

use App\Modules\Identity\Contracts\Role;

final readonly class Account
{
    /** @param list<string> $establishmentIds */
    public function __construct(
        public string $id,
        public string $name,
        public string $email,
        public ?string $phone,
        public Role $role,
        public bool $emailVerified = false,
        public bool $twoFactorEnabled = false,
        public bool $marketingConsent = false,
        public bool $disabled = false,
        public array $establishmentIds = [],
    ) {}

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'role' => $this->role->value,
            'email_verified' => $this->emailVerified,
            'two_factor_enabled' => $this->twoFactorEnabled,
            'marketing_consent' => $this->marketingConsent,
            'disabled' => $this->disabled,
            'establishment_ids' => $this->establishmentIds,
        ];
    }
}
