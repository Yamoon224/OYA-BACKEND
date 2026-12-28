<?php

declare(strict_types=1);

namespace App\Modules\Identity\Infrastructure;

use App\Modules\Identity\Contracts\Actor;
use App\Modules\Identity\Contracts\CurrentActor;
use App\Modules\Identity\Infrastructure\Models\User;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Contracts\Auth\Factory;

final class AuthCurrentActor implements CurrentActor
{
    public function __construct(private readonly Factory $auth) {}

    public function get(): Actor
    {
        $user = $this->auth->guard('sanctum')->user();

        if (! $user instanceof User || $user->disabled_at !== null) {
            throw new AuthenticationException;
        }

        return new Actor(
            $user->id,
            $user->role,
            $user->establishmentIds(),
            $user->email_verified_at !== null,
            $user->two_factor_confirmed_at !== null,
        );
    }
}
