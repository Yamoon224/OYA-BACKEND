<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application;

use App\Modules\Identity\Contracts\Role;
use App\Modules\Identity\Contracts\UserLoggedIn;
use App\Modules\Shared\Domain\DomainException;
use Illuminate\Contracts\Events\Dispatcher;

final class VerifyCredentials
{
    public function __construct(
        private readonly Accounts $accounts,
        private readonly TwoFactor $twoFactor,
        private readonly Dispatcher $events,
    ) {}

    public function handle(string $email, string $password, ?string $code = null): Account
    {
        $account = $this->accounts->verify($email, $password)
            ?? throw new DomainException('invalid_credentials', 401);

        if ($account->twoFactorEnabled && $account->role->atLeast(Role::Agent)) {
            if ($code === null || $code === '') {
                throw new DomainException('two_factor_required', 401);
            }

            if (! $this->twoFactor->verify($account->id, $code)) {
                throw new DomainException('invalid_two_factor_code', 401);
            }
        }

        $this->events->dispatch(new UserLoggedIn($account->id));

        return $account;
    }
}
