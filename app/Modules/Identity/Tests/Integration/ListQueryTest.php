<?php

declare(strict_types=1);

use App\Modules\Identity\Contracts\Role;
use App\Modules\Identity\Infrastructure\Models\User;

it('sorts and pages a staff list in the database', function () {
    $admin = User::factory()->create(['name' => 'Bintou', 'role' => Role::Admin]);
    User::factory()->create(['name' => 'Awa', 'role' => Role::Agent]);
    User::factory()->create(['name' => 'Cheick', 'role' => Role::Agent]);

    $this->actingAs($admin)->getJson('/api/v1/admin/users?sort=name&dir=desc&per_page=2')
        ->assertOk()
        ->assertJsonPath('meta.total', 3)
        ->assertJsonPath('meta.per_page', 2)
        ->assertJsonPath('data.0.name', 'Cheick')
        ->assertJsonPath('data.1.name', 'Bintou');

    $this->actingAs($admin)->getJson('/api/v1/admin/users?sort=name&per_page=all')
        ->assertJsonCount(3, 'data')
        ->assertJsonPath('data.0.name', 'Awa');

    // Only the listed columns may be sorted on.
    $this->actingAs($admin)->getJson('/api/v1/admin/users?sort=password')->assertStatus(422);
});
