<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Mail;

it('creates the first administrator once', function (): void {
    Mail::fake();
    $arguments = ['email' => 'chef@example.com', 'name' => 'Chef'];

    $this->artisan('users:create-admin', $arguments)->assertSuccessful();
    $this->artisan('users:create-admin', $arguments)->assertFailed();

    $this->assertDatabaseHas('users', ['email' => 'chef@example.com', 'role' => 'admin']);
});
