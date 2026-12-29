<?php

declare(strict_types=1);

namespace App\Modules\Identity\Contracts;

/** Implemented by every module that stores data about a client (export, CL-13). */
interface PersonalDataSource
{
    public const TAG = 'personal-data';

    public function section(): string;

    /** @return list<array<string, mixed>> */
    public function exportFor(string $userId): array;
}
