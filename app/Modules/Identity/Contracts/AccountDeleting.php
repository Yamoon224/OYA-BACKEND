<?php

declare(strict_types=1);

namespace App\Modules\Identity\Contracts;

/** Dispatched inside the deletion transaction: listeners erase or anonymise their data. */
final readonly class AccountDeleting
{
    public function __construct(public string $userId) {}
}
