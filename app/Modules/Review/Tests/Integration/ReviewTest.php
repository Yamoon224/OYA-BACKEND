<?php

use App\Modules\Identity\Contracts\Role;
use Illuminate\Support\Facades\DB;

const COMMENT = 'Très bel espace, propre et calme.';

it('lets only someone who has stayed write a review, once, and rewrite it', function () {
    $this->travelTo(NOW.' UTC');
    $resource = makeResource();
    $client = makeUser();
    actingAsUser($client);
    $url = "/api/v1/me/reviews/{$resource->id}";

    $this->getJson($url)->assertOk()->assertJsonPath('data.refusal', 'review_without_stay');
    $this->putJson($url, ['rating' => 5, 'comment' => COMMENT])->assertForbidden();

    book($resource)->assertCreated();
    $this->travel(3)->days();

    $this->getJson($url)->assertJsonPath('data.refusal', null);
    $this->putJson($url, ['rating' => 4, 'comment' => COMMENT])->assertNoContent();
    $this->putJson($url, ['rating' => 2, 'comment' => COMMENT])->assertNoContent();

    $this->getJson("/api/v1/resources/{$resource->id}/reviews")->assertOk()
        ->assertJsonPath('summary.count', 1)
        ->assertJsonPath('summary.average', 2)
        ->assertJsonPath('summary.distribution', [0, 1, 0, 0, 0])
        ->assertJsonPath('data.0.author', 'Test');

    $this->deleteJson($url)->assertNoContent();
    expect(DB::table('reviews')->count())->toBe(0);
});

it('refuses a rating out of range, a short comment and a hidden resource', function () {
    config(['catalog.reviews_require_stay' => false]);
    $resource = makeResource();
    actingAsUser(makeUser());

    $this->putJson("/api/v1/me/reviews/{$resource->id}", ['rating' => 6, 'comment' => 'Court'])
        ->assertUnprocessable()->assertJsonValidationErrors(['rating', 'comment']);

    $hidden = makeResource(['published' => false]);
    $this->getJson("/api/v1/resources/{$hidden->id}/reviews")->assertNotFound();
});

it('lets a manager remove a review of their establishment only, and records it', function () {
    config(['catalog.reviews_require_stay' => false]);
    $mine = makeResource();
    $other = makeResource();
    actingAsUser(makeUser());
    foreach ([$mine, $other] as $resource) {
        $this->putJson("/api/v1/me/reviews/{$resource->id}", ['rating' => 1, 'comment' => COMMENT])->assertNoContent();
    }
    $idOf = fn (string $resourceId): string => (string) DB::table('reviews')->where('resource_id', $resourceId)->value('id');

    $this->getJson('/api/v1/admin/reviews')->assertForbidden();
    actingAsUser(makeUser(Role::Manager, [$mine->establishment_id]));

    $this->getJson('/api/v1/admin/reviews?page=1')->assertOk()
        ->assertJsonPath('meta.total', 1)
        ->assertJsonPath('data.0.resource_name', $mine->name);
    $this->deleteJson('/api/v1/admin/reviews/'.$idOf($other->id))->assertNotFound();
    $this->deleteJson('/api/v1/admin/reviews/'.$idOf($mine->id))->assertNoContent();

    expect(DB::table('reviews')->count())->toBe(1)
        ->and(DB::table('audit_logs')->where('action', 'review.removed')->count())->toBe(1);
});
