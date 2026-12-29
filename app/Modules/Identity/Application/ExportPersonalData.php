<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application;

use App\Modules\Identity\Contracts\PersonalDataSource;
use App\Modules\Shared\Domain\DomainException;

final class ExportPersonalData
{
    /** @param iterable<PersonalDataSource> $sources */
    public function __construct(
        private readonly Accounts $accounts,
        private readonly iterable $sources,
    ) {}

    /** @return array<string, mixed> */
    public function handle(string $userId): array
    {
        $account = $this->accounts->find($userId) ?? throw DomainException::notFound();
        $export = ['exported_at' => date(DATE_ATOM), 'account' => $account->toArray()];

        foreach ($this->sources as $source) {
            $export[$source->section()] = $source->exportFor($userId);
        }

        return $export;
    }
}
