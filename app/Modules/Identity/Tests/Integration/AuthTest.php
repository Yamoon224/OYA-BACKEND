<?php

it('registers a client and returns a token to the mobile app', function () {
    $this->postJson('/api/v1/auth/register', [
        'name' => 'Awa', 'email' => 'awa@example.com', 'password' => 'un-mot-de-passe-long', 'role' => 'admin',
    ])->assertCreated()->assertJsonPath('user.role', 'client')->assertJsonStructure(['token']);
});

it('refuses a password shorter than 12 characters', function () {
    $this->postJson('/api/v1/auth/register', ['name' => 'Awa', 'email' => 'awa@example.com', 'password' => 'court'])
        ->assertStatus(422)->assertJsonPath('code', 'validation_failed');
});

it('answers the same way for a wrong password and an unknown account', function () {
    $user = makeUser();

    foreach ([$user->email, 'inconnu@example.com'] as $email) {
        $this->postJson('/api/v1/auth/login', ['email' => $email, 'password' => 'mauvais-mot-de-passe'])
            ->assertUnauthorized()->assertJsonPath('code', 'invalid_credentials');
    }
});

it('revokes the token on logout', function () {
    $user = makeUser();
    $token = $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'un-mot-de-passe-long'])->json('token');

    $this->withToken($token)->postJson('/api/v1/auth/logout')->assertNoContent();

    expect($user->tokens()->count())->toBe(0);
});

it('limits repeated login attempts', function () {
    foreach (range(1, 5) as $ignored) {
        $this->postJson('/api/v1/auth/login', ['email' => 'x@example.com', 'password' => 'mauvais'])->assertUnauthorized();
    }

    $this->postJson('/api/v1/auth/login', ['email' => 'x@example.com', 'password' => 'mauvais'])->assertTooManyRequests();
});
