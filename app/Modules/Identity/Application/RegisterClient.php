<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application;

final class RegisterClient
{
    public function __construct(private readonly Accounts $accounts) {}

    public function handle(string $name, string $email, string $password, ?string $phone = null, bool $marketingConsent = false): Account
    {
        $account = $this->accounts->createClient($name, $email, $password, $phone, $marketingConsent);
        $this->accounts->sendVerification($account->id);

        return $account;
    }
}
