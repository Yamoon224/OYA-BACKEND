<?php

declare(strict_types=1);

namespace App\Modules\Notification\Domain;

final readonly class Recipient
{
    /** @param list<string> $pushTokens */
    public function __construct(
        public string $userId,
        public string $name,
        public string $email,
        public array $pushTokens = [],
    ) {}
}
