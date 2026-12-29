<?php

declare(strict_types=1);

namespace App\Modules\Identity\Infrastructure\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Laravel\Sanctum\PersonalAccessToken as SanctumToken;

/** Sanctum's token, with a UUID key like every other table. */
final class PersonalAccessToken extends SanctumToken
{
    use HasUuids;

    protected $table = 'personal_access_tokens';
}
