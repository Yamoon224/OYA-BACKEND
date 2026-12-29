<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application;

use App\Modules\Identity\Contracts\Role;

interface Accounts
{
    public function createClient(string $name, string $email, string $password, ?string $phone, bool $marketingConsent): Account;

    /** Returns null for an unknown e-mail, a wrong password or a disabled account. */
    public function verify(string $email, string $password): ?Account;

    public function checkPassword(string $userId, string $password): bool;

    public function find(string $userId): ?Account;

    public function issueToken(string $userId): string;

    /** Returns false when the current request is not authenticated by a token. */
    public function revokeCurrentToken(): bool;

    /** @param array{name?: string, phone?: string|null, marketing_consent?: bool} $changes */
    public function updateProfile(string $userId, array $changes): Account;

    public function changePassword(string $userId, string $password): void;

    public function sendVerification(string $userId): void;

    /** Returns false when the link does not match the account. */
    public function markVerified(string $userId, string $emailHash): bool;

    public function sendResetLink(string $email): void;

    public function resetPassword(string $email, string $token, string $password): bool;

    public function delete(string $userId): void;

    /** @return array{items: list<Account>, total: int} internal users only */
    public function staff(int $page, int $perPage, ?string $sort = null, bool $descending = false): array;

    /** @param list<string> $establishmentIds */
    public function createStaff(string $name, string $email, Role $role, array $establishmentIds): Account;

    /** @param list<string> $establishmentIds */
    public function updateAccess(string $userId, Role $role, array $establishmentIds, bool $disabled): Account;
}
