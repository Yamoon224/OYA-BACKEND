<?php

use Illuminate\Support\Facades\DB;

it('saves a resource once, lists it and removes it', function () {
    $resource = makeResource();
    actingAsUser(makeUser());

    $this->putJson("/api/v1/me/favorites/{$resource->id}")->assertNoContent();
    $this->putJson("/api/v1/me/favorites/{$resource->id}")->assertNoContent();
    $this->getJson('/api/v1/me/favorites')->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $resource->id);
    $this->getJson('/api/v1/me/export')->assertJsonCount(1, 'favorites');

    $this->deleteJson("/api/v1/me/favorites/{$resource->id}")->assertNoContent();
    $this->getJson('/api/v1/me/favorites')->assertJsonCount(0, 'data');
});

it('keeps favorites private and hides unpublished resources', function () {
    $resource = makeResource();
    actingAsUser(makeUser());
    $this->putJson("/api/v1/me/favorites/{$resource->id}")->assertNoContent();

    actingAsUser(makeUser());
    $this->getJson('/api/v1/me/favorites')->assertJsonCount(0, 'data');

    DB::table('resources')->where('id', $resource->id)->update(['published' => false]);
    $this->putJson("/api/v1/me/favorites/{$resource->id}")->assertNotFound();
});

it('asks visitors to sign in', function () {
    $this->getJson('/api/v1/me/favorites')->assertUnauthorized();
});
