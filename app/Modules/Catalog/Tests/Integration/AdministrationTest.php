<?php

use App\Modules\Identity\Contracts\Role;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->travelTo(NOW.' UTC');
});

/** @return array<string, mixed> */
function resourceBody(string $establishmentId): array
{
    return [
        'establishment_id' => $establishmentId, 'name' => 'Studio', 'type' => 'room', 'mode' => 'slot', 'capacity' => 4,
        'is_exclusive' => true, 'duration_minutes' => 60, 'buffer_minutes' => 0, 'price_amount' => 5000, 'currency' => 'XOF',
        'auto_confirm' => true, 'min_notice_minutes' => 120, 'max_horizon_days' => 90, 'cancellation_hours' => 24, 'published' => false,
    ];
}

it('lets a manager create a resource, hidden until published', function () {
    $existing = makeResource();
    actingAsUser(makeUser(Role::Manager, [$existing->establishment_id]));
    $body = resourceBody($existing->establishment_id);

    $id = $this->postJson('/api/v1/admin/resources', $body)->assertCreated()->json('data.id');
    $this->getJson("/api/v1/resources/{$id}")->assertNotFound();
    $this->putJson("/api/v1/admin/resources/{$id}", [...$body, 'published' => true])->assertOk();
    $this->getJson("/api/v1/resources/{$id}")->assertOk();
});

it('keeps managers away from other establishments and agents from changes', function () {
    $mine = makeResource();
    $other = makeResource();
    actingAsUser(makeUser(Role::Manager, [$mine->establishment_id]));

    $this->putJson("/api/v1/admin/resources/{$other->id}", resourceBody($other->establishment_id))->assertNotFound();
    $this->postJson('/api/v1/admin/resources', resourceBody($other->establishment_id))->assertNotFound();

    actingAsUser(makeUser(Role::Agent, [$mine->establishment_id]));
    $this->getJson('/api/v1/admin/resources')->assertOk()->assertJsonCount(1, 'data');
    $this->postJson('/api/v1/admin/resources', resourceBody($mine->establishment_id))->assertForbidden();
});

it('re-encodes photos and refuses files that are not images', function () {
    Storage::fake('public');
    $resource = makeResource();
    actingAsUser(makeUser(Role::Manager, [$resource->establishment_id]));
    $url = "/api/v1/admin/resources/{$resource->id}/photos";

    $this->postJson($url, ['photo' => UploadedFile::fake()->createWithContent('photo.jpg', '<?php echo 1;')])
        ->assertStatus(422)->assertJsonPath('code', 'invalid_image');
    $this->postJson($url, ['photo' => UploadedFile::fake()->image('photo.png', 2000, 1000)])->assertCreated();

    $files = Storage::disk('public')->allFiles();
    expect($files)->toHaveCount(1)->and($files[0])->toEndWith('.webp')
        ->and(getimagesizefromstring(Storage::disk('public')->get($files[0]))[0])->toBe(1600);
});

it('accepts panoramas and 3D models, and serves them for published resources only', function () {
    Storage::fake('public');
    $resource = makeResource();
    actingAsUser(makeUser(Role::Manager, [$resource->establishment_id]));
    $url = "/api/v1/admin/resources/{$resource->id}/views";
    $glb = 'glTF'.pack('VV', 2, 12);

    $this->postJson($url, ['kind' => 'panorama', 'file' => UploadedFile::fake()->image('square.png', 800, 800)])
        ->assertStatus(422)->assertJsonPath('code', 'invalid_panorama');
    $this->postJson($url, ['kind' => 'model', 'file' => UploadedFile::fake()->createWithContent('a.glb', 'not a model')])
        ->assertStatus(422)->assertJsonPath('code', 'invalid_model');
    $this->postJson($url, ['kind' => 'panorama', 'file' => UploadedFile::fake()->image('room.png', 800, 400)])->assertCreated();
    $id = $this->postJson($url, ['kind' => 'model', 'label' => 'Plan', 'file' => UploadedFile::fake()->createWithContent('a.glb', $glb)])
        ->assertCreated()->json('data.id');

    $this->getJson("/api/v1/resources/{$resource->id}")->assertJsonCount(2, 'data.views');
    $this->get("/api/v1/resources/{$resource->id}/views/{$id}")->assertOk()->assertHeader('Content-Type', 'model/gltf-binary');

    $this->deleteJson("{$url}/{$id}")->assertNoContent();
    expect(Storage::disk('public')->allFiles())->toHaveCount(1);

    DB::table('resources')->where('id', $resource->id)->update(['published' => false]);
    $this->getJson("/api/v1/resources/{$resource->id}/views/{$id}")->assertNotFound();
});

it('replaces the opening hours and refuses overlapping ones', function () {
    $resource = makeResource();
    actingAsUser(makeUser(Role::Manager, [$resource->establishment_id]));
    $url = "/api/v1/admin/resources/{$resource->id}/schedule";
    $window = fn (int $from, int $to) => ['weekday' => 2, 'opens_at_minute' => $from, 'closes_at_minute' => $to];

    $this->putJson($url, ['windows' => [$window(540, 720), $window(600, 780)]])->assertStatus(422);
    $this->putJson($url, ['windows' => [$window(540, 720)]])->assertOk();

    $this->getJson("/api/v1/resources/{$resource->id}/availability?from=2027-01-05&to=2027-01-05")->assertJsonCount(3, 'data');
});

it('lists affected bookings before saving a closure, and keeps them', function () {
    $resource = makeResource();
    $manager = makeUser(Role::Manager, [$resource->establishment_id]);
    actingAsUser(makeUser());
    book($resource)->assertCreated();

    actingAsUser($manager);
    $closure = ['establishment_id' => $resource->establishment_id, 'starts_at' => '2027-01-05T00:00:00+00:00', 'ends_at' => '2027-01-06T00:00:00+00:00'];
    $this->postJson('/api/v1/admin/closures', $closure)->assertStatus(409)
        ->assertJsonPath('code', 'closure_has_bookings')->assertJsonCount(1, 'affected');
    $this->postJson('/api/v1/admin/closures', [...$closure, 'acknowledge' => true])->assertCreated();
    $this->getJson('/api/v1/admin/bookings?status=confirmed')->assertJsonPath('meta.total', 1);
});

it('searches resources that are free on a date', function () {
    $resource = makeResource();

    $this->getJson('/api/v1/search?date=2027-01-05')->assertJsonPath('data.0.resource_id', $resource->id)->assertJsonPath('data.0.available_slots', 8);
    $this->getJson('/api/v1/search?date=2027-01-05&party_size=20')->assertJsonCount(0, 'data');
});

it('saves what a resource offers, and refuses unknown equipment', function () {
    $resource = makeResource();
    actingAsUser(makeUser(Role::Manager, [$resource->establishment_id]));
    $body = [
        ...resourceBody($resource->establishment_id),
        'amenities' => ['wifi', 'kitchen'],
        'bedrooms' => [['name' => 'Chambre 1', 'beds' => '1 lit double']],
    ];

    $this->putJson("/api/v1/admin/resources/{$resource->id}", $body)->assertOk()
        ->assertJsonPath('data.amenities', ['wifi', 'kitchen'])
        ->assertJsonPath('data.bedrooms.0.beds', '1 lit double');

    $this->putJson("/api/v1/admin/resources/{$resource->id}", [...$body, 'amenities' => ['jacuzzi']])
        ->assertUnprocessable();
});
