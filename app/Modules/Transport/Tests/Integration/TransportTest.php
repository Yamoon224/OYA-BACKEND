<?php

use App\Modules\Identity\Contracts\Role;
use App\Modules\Transport\Infrastructure\Models\Taxi;
use App\Modules\Transport\Infrastructure\Models\TransferFare;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;

beforeEach(function () {
    $this->travelTo(NOW.' UTC');
});

/** @param array<string, mixed> $attributes */
function makeTaxi(array $attributes = []): Taxi
{
    return Taxi::query()->create([
        'driver_name' => 'Koffi Yao', 'phone' => '+225 07 11 22 33 44', 'vehicle' => 'Toyota Corolla',
        'plate' => uniqid(), 'base_latitude' => 5.2614, 'base_longitude' => -3.9263, ...$attributes,
    ]);
}

/** @param array<string, mixed> $body */
function askRide(Taxi $taxi, array $body = [], ?string $key = null): TestResponse
{
    return test()->postJson('/api/v1/transport/rides', [
        'taxi_id' => $taxi->id,
        'passenger_name' => 'Jane Traveller',
        'passenger_phone' => '+33 6 00 00 00 00',
        'pickup_latitude' => 5.2610,
        'pickup_longitude' => -3.9260,
        'destination' => 'Hôtel Ivoire',
        ...$body,
    ], ['Idempotency-Key' => $key ?? uniqid('', true)]);
}

/** @return array<string, string> */
function driverHeaders(Taxi $taxi): array
{
    $link = test()->actingAs(makeUser(Role::Manager), 'sanctum')->getJson('/api/v1/admin/taxis')
        ->collect('data')->firstWhere('id', $taxi->id)['driver_link'];
    app('auth')->forgetGuards();

    return ['X-Driver-Token' => explode('#cle=', $link)[1]];
}

it('lists the free taxis nearest first, without their phone nor position', function () {
    makeTaxi(['driver_name' => 'Loin Loin', 'base_latitude' => 5.36]);
    makeTaxi();
    makeTaxi(['driver_name' => 'Repos', 'available' => false]);
    makeTaxi(['driver_name' => 'Autre ville', 'base_latitude' => 7.69, 'base_longitude' => -5.03]);

    $response = $this->getJson('/api/v1/transport/taxis?latitude=5.2610&longitude=-3.9260')->assertOk()
        ->assertJsonCount(2, 'data')->assertJsonPath('data.0.driver', 'Koffi');

    expect($response->json('data.0'))->not->toHaveKeys(['phone', 'latitude']);
});

it('rings the driver, shows their phone and keeps the taxi busy', function () {
    $fare = TransferFare::query()->create(['origin' => 'Aéroport', 'destination' => 'Cocody', 'price_amount' => 8000]);
    $taxi = makeTaxi();

    $response = askRide($taxi, ['fare_id' => $fare->id])->assertCreated()
        ->assertJsonPath('data.status', 'requested')
        ->assertJsonPath('data.call_status', 'simulated')
        ->assertJsonPath('data.price.amount', 8000)
        ->assertJsonPath('data.driver.phone', '+225 07 11 22 33 44');

    $this->getJson('/api/v1/transport/taxis?latitude=5.2610&longitude=-3.9260')->assertJsonCount(0, 'data');
    askRide($taxi, ['passenger_phone' => '+33 7 00 00 00 00'])->assertStatus(409)->assertJsonPath('code', 'taxi_unavailable');
    $this->getJson('/api/v1/transport/rides/'.$response->json('data.id'))->assertNotFound();
    $this->getJson('/api/v1/transport/rides/'.$response->json('data.id'), ['X-Ride-Token' => $response->json('access_token')])->assertOk();
});

it('places a real call once an operator is configured', function () {
    config(['transport.call_driver' => 'twilio', 'transport.twilio' => ['sid' => 'AC1', 'token' => 't', 'from' => '+100']]);
    Http::fake(['api.twilio.com/*' => Http::response([], 201)]);

    askRide(makeTaxi(), ['destination' => 'Hôtel <b>'])->assertStatus(422);
    askRide(makeTaxi(), ['destination' => 'Chez Awa & fils'])->assertJsonPath('data.call_status', 'placed');

    Http::assertSent(fn ($request) => $request['To'] === '+2250711223344' && str_contains($request['Twiml'], 'Awa &amp; fils'));
});

it('lets the driver share a position, accept and finish the ride', function () {
    $taxi = makeTaxi(['base_latitude' => 7.69, 'base_longitude' => -5.03]);
    $headers = driverHeaders($taxi);

    $this->patchJson("/api/v1/transport/drivers/{$taxi->id}", ['latitude' => 5.2611, 'longitude' => -3.9261], $headers)->assertOk();
    $this->getJson('/api/v1/transport/taxis?latitude=5.2610&longitude=-3.9260')->assertJsonPath('data.0.live', true);

    $ride = askRide($taxi)->json('data.id');
    $this->getJson("/api/v1/transport/drivers/{$taxi->id}", $headers)->assertJsonPath('data.ride.id', $ride);
    $this->postJson("/api/v1/transport/drivers/{$taxi->id}/rides/{$ride}", ['status' => 'accepted'], $headers)
        ->assertJsonPath('data.ride.status', 'accepted');
    $this->postJson("/api/v1/transport/drivers/{$taxi->id}/rides/{$ride}", ['status' => 'completed'], $headers)
        ->assertJsonPath('data.ride', null);
});

it('frees the taxi when the driver does not answer, and cancels on demand', function () {
    $taxi = makeTaxi();
    $first = askRide($taxi);
    $this->travel(6)->minutes();

    $this->getJson('/api/v1/transport/rides/'.$first->json('data.id'), ['X-Ride-Token' => $first->json('access_token')])
        ->assertJsonPath('data.status', 'expired');
    $second = askRide($taxi)->assertCreated();
    $this->postJson('/api/v1/transport/rides/'.$second->json('data.id').'/cancel', [], ['X-Ride-Token' => $second->json('access_token')])
        ->assertJsonPath('data.status', 'cancelled');
});

it('revokes the link of a driver and keeps taxis to the managers', function () {
    $taxi = makeTaxi();
    $old = driverHeaders($taxi);

    $this->actingAs(makeUser(Role::Manager), 'sanctum')->postJson("/api/v1/admin/taxis/{$taxi->id}/link")->assertOk();
    app('auth')->forgetGuards();
    $this->getJson("/api/v1/transport/drivers/{$taxi->id}", $old)->assertNotFound();

    actingAsUser(makeUser(Role::Agent));
    $this->getJson('/api/v1/admin/taxis')->assertForbidden();
    $this->getJson('/api/v1/admin/rides')->assertOk();
});
