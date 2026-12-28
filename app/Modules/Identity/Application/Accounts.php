<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application;

use App\Modules\Identity\Contracts\Role;

interface Accounts
{
    public function createClient(string $name, string $email, string $password, ?string $phone, bool $marketingConsent): Account;

    /** Returns null for an unknown e-mail, a wrong password or a disabled account. */
    public function verify(string $email, string $password): ?Account;

    public function checkPassword(int $userId, string $password): bool;

    public function find(int $userId): ?Account;

    public function issueToken(int $userId): string;

    /** Returns false when the current request is not authenticated by a token. */
    public function revokeCurrentToken(): bool;

    /** @param array{name?: string, phone?: string|null, marketing_consent?: bool} $changes */
    public function updateProfile(int $userId, array $changes): Account;

    public function changePassword(int $userId, string $password): void;

    public function sendVerification(int $userId): void;

    /** Returns false when the link does not match the account. */
    public function markVerified(int $userId, string $emailHash): bool;

    public function sendResetLink(string $email): void;

    public function resetPassword(string $email, string $token, string $password): bool;

    public function delete(int $userId): void;

    /** @return array{items: list<Account>, total: int} internal users only */
    public function staff(int $page, int $perPage): array;

    /** @param list<int> $establishmentIds */
    public function createStaff(string $name, string $email, Role $role, array $establishmentIds): Account;

    /** @param list<int> $establishmentIds */
    public function updateAccess(int $userId, Role $role, array $establishmentIds, bool $disabled): Account;
}
