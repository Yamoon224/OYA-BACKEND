<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application;

interface TwoFactor
{
    /** @return array{secret: string, otpauth_url: string} */
    public function setup(int $userId): array;

    /** @return list<string>|null recovery codes, shown once; null when the code is wrong */
    public function confirm(int $userId, string $code): ?array;

    /** Accepts a current TOTP code (once) or an unused recovery code. */
    public function verify(int $userId, string $code): bool;
}
