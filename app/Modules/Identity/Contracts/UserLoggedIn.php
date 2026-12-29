<?php

declare(strict_types=1);

namespace App\Modules\Identity\Contracts;

final readonly class UserLoggedIn
{
    public function __construct(public string $userId) {}
}
