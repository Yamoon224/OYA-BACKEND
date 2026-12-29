<?php

declare(strict_types=1);

namespace App\Modules\Identity\Contracts;

final readonly class Contact
{
    public function __construct(
        public string $userId,
        public string $name,
        public string $email,
    ) {}
}
