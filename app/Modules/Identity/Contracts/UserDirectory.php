<?php

declare(strict_types=1);

namespace App\Modules\Identity\Contracts;

interface UserDirectory
{
    public function contact(int $userId): ?Contact;

    /**
     * @param  list<int>  $userIds
     * @return array<int, Contact> keyed by user id
     */
    public function contacts(array $userIds): array;
}
