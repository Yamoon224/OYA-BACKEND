<?php

use App\Modules\Catalog\Infrastructure\Models\Establishment;
use App\Modules\Catalog\Infrastructure\Models\Resource;
use App\Modules\Identity\Contracts\Role;
use App\Modules\Identity\Infrastructure\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;

/** Monday 4 January 2027, 06:00 UTC. */
const NOW = '2027-01-04 06:00:00';

/** @param array<string, mixed> $attributes */
function makeResource(array $attributes = [], string $timezone = 'Africa/Abidjan'): Resource
{
    $establishment = Establishment::query()->create(['name' => 'Test', 'timezone' => $timezone]);

    $resource = Resource::query()->create([
        'establishment_id' => $establishment->id,
        'name' => 'Salle Baobab',
        'type' => 'room',
        'mode' => 'slot',
        'capacity' => 8,
        'is_exclusive' => true,
        'duration_minutes' => 60,
        'buffer_minutes' => 0,
        'price_amount' => 10000,
        'auto_confirm' => true,
        'published' => true,
        ...$attributes,
    ]);

    foreach (range(1, 7) as $weekday) {
        DB::table('schedules')->insert([
            'id' => (string) Str::uuid7(), 'resource_id' => $resource->id, 'weekday' => $weekday,
            'opens_at_minute' => 9 * 60, 'closes_at_minute' => 17 * 60,
        ]);
    }

    return $resource;
}

/** @param list<string> $establishmentIds */
function makeUser(Role $role = Role::Client, array $establishmentIds = []): User
{
    $user = new User(['name' => 'Test', 'email' => uniqid('', true).'@example.com', 'password' => 'un-mot-de-passe-long']);
    $user->role = $role;
    $user->email_verified_at = now();
    // Backoffice accounts must have two factor authentication.
    $user->two_factor_confirmed_at = $role === Role::Client ? null : now();
    $user->save();

    foreach ($establishmentIds as $id) {
        DB::table('establishment_user')->insert(['user_id' => $user->id, 'establishment_id' => $id]);
    }

    return $user;
}

function actingAsUser(User $user): User
{
    Sanctum::actingAs($user);

    return $user;
}

/** @param array<string, mixed> $body */
function book(Resource $resource, array $body = [], ?string $key = null): TestResponse
{
    return test()->postJson('/api/v1/bookings', [
        'resource_id' => $resource->id,
        'party_size' => 2,
        'starts_at' => '2027-01-05T10:00:00+00:00',
        ...$body,
    ], ['Idempotency-Key' => $key ?? uniqid('', true)]);
}
