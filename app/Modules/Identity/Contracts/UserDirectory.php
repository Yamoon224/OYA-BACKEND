<?php

declare(strict_types=1);

namespace App\Modules\Identity\Contracts;

interface UserDirectory
{
    public function contact(string $userId): ?Contact;

    /**
     * @param  list<string>  $userIds
     * @return array<string, Contact> keyed by user id
     */
    public function contacts(array $userIds): array;
}
