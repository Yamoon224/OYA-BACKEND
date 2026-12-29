<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application;

use App\Modules\Identity\Contracts\AccountDeleting;
use App\Modules\Identity\Contracts\Role;
use App\Modules\Shared\Domain\DomainException;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Database\ConnectionInterface;

final class DeleteAccount
{
    public function __construct(
        private readonly Accounts $accounts,
        private readonly Dispatcher $events,
        private readonly ConnectionInterface $db,
    ) {}

    public function handle(string $userId, string $password): void
    {
        $account = $this->accounts->find($userId) ?? throw DomainException::notFound();

        // Internal accounts are disabled by an administrator, so that the history stays readable.
        if ($account->role !== Role::Client) {
            throw DomainException::forbidden();
        }

        if (! $this->accounts->checkPassword($userId, $password)) {
            throw new DomainException('invalid_password');
        }

        $this->db->transaction(function () use ($userId): void {
            $this->events->dispatch(new AccountDeleting($userId));
            $this->accounts->delete($userId);
        });
    }
}
