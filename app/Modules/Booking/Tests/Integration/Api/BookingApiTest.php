<?php

use App\Modules\Identity\Contracts\Role;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->travelTo(NOW.' UTC');
});

it('books a free slot and freezes the price', function () {
    $resource = makeResource();
    actingAsUser(makeUser());

    $response = book($resource)->assertCreated()
        ->assertJsonPath('data.status', 'confirmed')
        ->assertJsonPath('data.price.amount', 10000);

    $resource->update(['price_amount' => 99999]);

    $this->getJson('/api/v1/bookings/'.$response->json('data.id'))->assertJsonPath('data.price.amount', 10000);
    expect($response->json('data.number'))->toStartWith('RES-');
});

it('answers 409 slot_unavailable for a taken slot', function () {
    $resource = makeResource();
    actingAsUser(makeUser());

    book($resource)->assertCreated();
    book($resource)->assertStatus(409)
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertJsonPath('code', 'slot_unavailable');
});

it('creates one booking for a request sent twice with the same key', function () {
    $resource = makeResource();
    actingAsUser(makeUser());

    $first = book($resource, key: 'same-key')->assertCreated();
    book($resource, key: 'same-key')->assertOk()->assertJsonPath('data.id', $first->json('data.id'));
    book($resource, ['starts_at' => '2027-01-05T14:00:00+00:00'], 'same-key')->assertJsonPath('code', 'idempotency_key_reused');

    expect(DB::table('bookings')->count())->toBe(1);
});

it('accepts back to back bookings, unless a buffer time applies', function (int $buffer, int $expected) {
    $resource = makeResource(['buffer_minutes' => $buffer]);
    actingAsUser(makeUser());

    book($resource)->assertCreated();
    book($resource, ['starts_at' => '2027-01-05T11:00:00+00:00'])->assertStatus($expected);
})->with([[0, 201], [15, 409]]);

it('shares the capacity of a resource that is not exclusive', function () {
    $resource = makeResource(['is_exclusive' => false, 'capacity' => 5]);
    actingAsUser(makeUser());

    book($resource, ['party_size' => 3])->assertCreated();
    book($resource, ['party_size' => 3])->assertStatus(409);
    book($resource, ['party_size' => 2])->assertCreated();
});

it('refuses times outside opening hours and outside the booking window', function (string $startsAt, string $code) {
    $resource = makeResource();
    actingAsUser(makeUser());

    book($resource, ['starts_at' => $startsAt])->assertStatus(422)->assertJsonPath('code', $code);
})->with([
    ['2027-01-05T08:00:00+00:00', 'outside_opening_hours'],
    ['2027-01-05T10:30:00+00:00', 'outside_opening_hours'],
    ['2027-01-03T10:00:00+00:00', 'outside_booking_window'],
    ['2027-06-01T10:00:00+00:00', 'outside_booking_window'],
]);

it('leaves the booking untouched when a reschedule fails', function () {
    $resource = makeResource();
    actingAsUser(makeUser());
    $id = book($resource)->json('data.id');
    book($resource, ['starts_at' => '2027-01-05T14:00:00+00:00'])->assertCreated();

    $this->postJson("/api/v1/bookings/{$id}/reschedule", ['starts_at' => '2027-01-05T14:00:00+00:00'])->assertStatus(409);

    $this->getJson("/api/v1/bookings/{$id}")->assertJsonPath('data.starts_at', '2027-01-05T10:00:00+00:00');
    book($resource)->assertStatus(409);
});

it('frees the old slot after a successful reschedule', function () {
    $resource = makeResource();
    actingAsUser(makeUser());
    $id = book($resource)->json('data.id');

    $this->postJson("/api/v1/bookings/{$id}/reschedule", ['starts_at' => '2027-01-05T14:00:00+00:00'])->assertOk();

    book($resource)->assertCreated();
});

it('expires an unanswered request and frees its slot', function () {
    $resource = makeResource(['auto_confirm' => false]);
    $client = actingAsUser(makeUser());
    $id = book($resource, ['starts_at' => '2027-01-07T10:00:00+00:00'])->assertJsonPath('data.status', 'pending')->json('data.id');

    $this->travel(25)->hours();
    $this->artisan('bookings:expire')->assertSuccessful();

    actingAsUser($client);
    $this->getJson("/api/v1/bookings/{$id}")->assertJsonPath('data.status', 'expired');
    book($resource, ['starts_at' => '2027-01-07T10:00:00+00:00'])->assertCreated();
});

it('frees an expired slot even before the scheduled task has run', function () {
    $resource = makeResource(['auto_confirm' => false]);
    $agent = makeUser(Role::Agent, [$resource->establishment_id]);
    actingAsUser(makeUser());
    $first = book($resource, ['starts_at' => '2027-01-07T10:00:00+00:00'])->json('data.id');

    $this->travel(25)->hours();
    book($resource, ['starts_at' => '2027-01-07T10:00:00+00:00'])->assertCreated();

    actingAsUser($agent);
    $this->postJson("/api/v1/admin/bookings/{$first}/confirm")->assertStatus(409)->assertJsonPath('code', 'booking_expired');
});

it('hides the booking of another client', function () {
    $resource = makeResource();
    actingAsUser(makeUser());
    $id = book($resource)->json('data.id');

    actingAsUser(makeUser());

    $this->getJson("/api/v1/bookings/{$id}")->assertNotFound();
    $this->postJson("/api/v1/bookings/{$id}/cancel")->assertNotFound();
    $this->getJson('/api/v1/me/bookings')->assertJsonPath('meta.total', 0);
});

it('keeps an agent inside their own establishments', function () {
    $resource = makeResource(['auto_confirm' => false]);
    $other = makeResource();
    actingAsUser(makeUser());
    $id = book($resource)->json('data.id');

    actingAsUser(makeUser(Role::Agent, [$other->establishment_id]));

    $this->getJson('/api/v1/admin/bookings')->assertJsonPath('meta.total', 0);
    $this->getJson("/api/v1/admin/bookings/{$id}")->assertNotFound();
    $this->postJson("/api/v1/admin/bookings/{$id}/confirm")->assertNotFound();
    $this->getJson('/api/v1/admin/audit-logs')->assertForbidden();
});

it('refuses the backoffice to clients', function () {
    actingAsUser(makeUser());

    $this->getJson('/api/v1/admin/bookings')->assertForbidden();
});

it('lets staff confirm or reject, and keeps the history', function () {
    $resource = makeResource(['auto_confirm' => false]);
    $agent = makeUser(Role::Agent, [$resource->establishment_id]);
    actingAsUser(makeUser());
    $first = book($resource)->json('data.id');
    $second = book($resource, ['starts_at' => '2027-01-05T14:00:00+00:00'])->json('data.id');

    actingAsUser($agent);
    $this->postJson("/api/v1/admin/bookings/{$first}/confirm")->assertJsonPath('data.status', 'confirmed');
    $this->postJson("/api/v1/admin/bookings/{$second}/reject")->assertStatus(422);
    $this->postJson("/api/v1/admin/bookings/{$second}/reject", ['reason' => 'Complet'])->assertJsonPath('data.status', 'rejected');
    $this->postJson("/api/v1/admin/bookings/{$first}/complete")->assertJsonPath('code', 'booking_not_started');

    expect(DB::table('booking_transitions')->where('booking_id', $second)->count())->toBe(2)
        ->and(DB::table('audit_logs')->where('action', 'booking.status_changed')->count())->toBe(2);
});

it('applies the same availability checks to a manual entry', function () {
    $resource = makeResource();
    actingAsUser(makeUser(Role::Agent, [$resource->establishment_id]));
    $body = ['resource_id' => $resource->id, 'party_size' => 2, 'starts_at' => '2027-01-05T10:00:00+00:00', 'customer_name' => 'Au comptoir'];

    $this->postJson('/api/v1/admin/bookings', $body, ['Idempotency-Key' => 'a'])->assertCreated();
    $this->postJson('/api/v1/admin/bookings', $body, ['Idempotency-Key' => 'b'])->assertStatus(409);
});

it('blocks client cancellation after the deadline, not staff cancellation', function () {
    $resource = makeResource();
    $agent = makeUser(Role::Agent, [$resource->establishment_id]);
    $client = actingAsUser(makeUser());
    $id = book($resource)->json('data.id');

    $this->travel(5)->hours();
    actingAsUser($client);
    $this->postJson("/api/v1/bookings/{$id}/cancel")->assertStatus(409)->assertJsonPath('code', 'cancellation_deadline_passed');

    actingAsUser($agent);
    $this->postJson("/api/v1/admin/bookings/{$id}/cancel", ['reason' => 'Demande par téléphone'])->assertJsonPath('data.status', 'cancelled');
});

it('books a resource by the day', function () {
    $resource = makeResource(['mode' => 'period']);
    actingAsUser(makeUser());
    $stay = fn (string $from, string $to) => book($resource, ['starts_at' => null, 'start_date' => $from, 'end_date' => $to]);

    $stay('2027-01-10', '2027-01-13')->assertCreated()->assertJsonPath('data.price.amount', 30000);
    $stay('2027-01-12', '2027-01-14')->assertStatus(409);
    $stay('2027-01-13', '2027-01-14')->assertCreated();
});

it('shows taken slots as unavailable', function () {
    $resource = makeResource();
    actingAsUser(makeUser());
    book($resource)->assertCreated();

    $slots = collect($this->getJson("/api/v1/resources/{$resource->id}/availability?from=2027-01-05&to=2027-01-05")->assertOk()->json('data'));

    expect($slots)->toHaveCount(8)
        ->and($slots->where('available', false)->pluck('starts_at')->values()->all())->toBe(['2027-01-05T10:00:00+00:00']);
});
