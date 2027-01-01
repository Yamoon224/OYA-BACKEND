<?php

use App\Modules\Identity\Contracts\Role;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;

beforeEach(function () {
    $this->travelTo(NOW.' UTC');
});

/** @param array<string, mixed> $body */
function bookAsGuest(string $resourceId, array $body = [], ?string $key = null): TestResponse
{
    return test()->postJson('/api/v1/guest/bookings', [
        'resource_id' => $resourceId,
        'party_size' => 2,
        'starts_at' => '2027-01-05T10:00:00+00:00',
        'customer_name' => 'Awa Koné',
        'customer_email' => 'Awa@example.com',
        'customer_phone' => '+225 07 00 00 00 00',
        ...$body,
    ], ['Idempotency-Key' => $key ?? uniqid('', true)]);
}

it('books without an account and e-mails the link that manages the booking', function () {
    $resource = makeResource();

    $response = bookAsGuest($resource->id)->assertCreated()->assertJsonPath('data.status', 'confirmed');
    $id = $response->json('data.id');
    $token = $response->json('access_token');

    $this->assertDatabaseHas('bookings', ['id' => $id, 'client_id' => null, 'customer_email' => 'awa@example.com']);
    $mails = app('mailer')->getSymfonyTransport()->messages();
    expect($mails)->toHaveCount(1)
        ->and($mails[0]->getOriginalMessage()->getTextBody())->toContain("/reserver/confirmation/{$id}#cle={$token}");

    $this->getJson("/api/v1/guest/bookings/{$id}", ['X-Booking-Token' => $token])
        ->assertOk()->assertJsonPath('data.number', $response->json('data.number'));
});

it('hides a guest booking from whoever lacks its secret', function () {
    $resource = makeResource();
    $id = bookAsGuest($resource->id)->json('data.id');

    $this->getJson("/api/v1/guest/bookings/{$id}")->assertNotFound();
    $this->getJson("/api/v1/guest/bookings/{$id}", ['X-Booking-Token' => str_repeat('a', 64)])->assertNotFound();
    $this->postJson("/api/v1/guest/bookings/{$id}/cancel", [], ['X-Booking-Token' => 'x'])->assertNotFound();
});

it('lets the guest cancel and frees the slot', function () {
    $resource = makeResource();
    $response = bookAsGuest($resource->id);

    $this->postJson('/api/v1/guest/bookings/'.$response->json('data.id').'/cancel', [], ['X-Booking-Token' => $response->json('access_token')])
        ->assertOk()->assertJsonPath('data.status', 'cancelled');
    bookAsGuest($resource->id, ['customer_email' => 'autre@example.com'])->assertCreated();
});

it('books once for a request sent twice and keeps each guest keys apart', function () {
    $resource = makeResource();

    $first = bookAsGuest($resource->id, key: 'same')->assertCreated();
    bookAsGuest($resource->id, key: 'same')->assertOk()->assertJsonPath('data.id', $first->json('data.id'));
    bookAsGuest($resource->id, ['customer_email' => 'autre@example.com'], 'same')->assertStatus(409);

    expect(DB::table('bookings')->count())->toBe(1);
});

it('limits the bookings to come of one address', function () {
    $resource = makeResource();

    foreach ([10, 11, 12] as $hour) {
        bookAsGuest($resource->id, ['starts_at' => "2027-01-05T{$hour}:00:00+00:00"])->assertCreated();
    }

    bookAsGuest($resource->id, ['starts_at' => '2027-01-05T13:00:00+00:00'])
        ->assertStatus(409)->assertJsonPath('code', 'guest_booking_limit');
});

it('requires a way to reach the guest, without links in the name', function (array $body, string $field) {
    bookAsGuest(makeResource()->id, $body)->assertStatus(422)->assertJsonValidationErrors($field);
})->with([
    [['customer_email' => ''], 'customer_email'],
    [['customer_phone' => 'abc'], 'customer_phone'],
    [['customer_name' => 'Gagnez sur http://exemple.test'], 'customer_name'],
]);

it('shows the guest to the staff', function () {
    $resource = makeResource();
    bookAsGuest($resource->id)->assertCreated();
    actingAsUser(makeUser(Role::Manager, [$resource->establishment_id]));

    $this->getJson('/api/v1/admin/bookings?search=awa@')
        ->assertOk()->assertJsonPath('data.0.client_email', 'awa@example.com')->assertJsonPath('data.0.customer_name', 'Awa Koné');
});
