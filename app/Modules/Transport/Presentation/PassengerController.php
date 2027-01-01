<?php

declare(strict_types=1);

namespace App\Modules\Transport\Presentation;

use App\Modules\Shared\Domain\DomainException;
use App\Modules\Transport\Application\Rides;
use App\Modules\Transport\Application\Taxis;
use App\Modules\Transport\Application\TransportAccess;
use App\Modules\Transport\Application\TransportRepository;
use App\Modules\Transport\Domain\Ride;
use App\Modules\Transport\Domain\RideStatus;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/** What the traveller does, signed in or not: the secret of the ride stands for the session. */
final class PassengerController
{
    public function __construct(
        private readonly Rides $rides,
        private readonly TransportRepository $transport,
        private readonly TransportAccess $access,
    ) {}

    public function nearby(Request $request, Taxis $taxis): JsonResponse
    {
        $data = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
        ]);
        $found = $taxis->nearby((float) $data['latitude'], (float) $data['longitude'], (int) config('transport.radius_km'));

        // Neither the phone nor the exact position before a ride is asked for.
        return new JsonResponse(['data' => array_map(fn (array $row): array => [
            'id' => $row['taxi']->id,
            'driver' => Str::before($row['taxi']->driverName, ' '),
            'vehicle' => $row['taxi']->vehicle,
            'seats' => $row['taxi']->seats,
            'distance_km' => $row['distance_km'],
            'live' => $row['live'],
        ], array_slice($found, 0, 20))]);
    }

    public function fares(): JsonResponse
    {
        return new JsonResponse(['data' => array_map(Present::fare(...), $this->transport->fares(activeOnly: true))]);
    }

    public function store(Request $request): JsonResponse
    {
        $key = (string) $request->header('Idempotency-Key');

        if ($key === '' || strlen($key) > 100) {
            throw new DomainException('idempotency_key_required', 400);
        }

        // These words are read to a driver and shown on their page: no links in them.
        $plain = 'not_regex:~://|www\.|[\r\n<>]~i';
        /** @var array{taxi_id: string, passenger_name: string, passenger_phone: string, pickup_latitude: float, pickup_longitude: float, pickup_note?: string|null, destination: string, fare_id?: string|null} $input */
        $input = $request->validate([
            'taxi_id' => ['required', 'uuid'],
            'passenger_name' => ['required', 'string', 'max:80', $plain],
            'passenger_phone' => ['required', 'string', 'max:30', 'regex:/^\+?[0-9 ().-]{6,}$/'],
            'pickup_latitude' => ['required', 'numeric', 'between:-90,90'],
            'pickup_longitude' => ['required', 'numeric', 'between:-180,180'],
            'pickup_note' => ['nullable', 'string', 'max:200', $plain],
            'destination' => ['required', 'string', 'max:200', $plain],
            'fare_id' => ['nullable', 'uuid'],
        ]);
        $clientId = $request->user('sanctum')?->getAuthIdentifier();
        $result = $this->rides->request($input, $key, $clientId === null ? null : (string) $clientId);

        return new JsonResponse([
            'data' => Present::ride($result['ride']),
            'access_token' => $this->access->rideToken($result['ride']->id),
        ], $result['replayed'] ? 200 : 201);
    }

    public function show(Request $request, string $id, Taxis $taxis): JsonResponse
    {
        $taxis->expireUnanswered();

        return new JsonResponse(['data' => Present::ride($this->owned($request, $id))]);
    }

    public function cancel(Request $request, string $id): JsonResponse
    {
        $this->owned($request, $id);

        return new JsonResponse(['data' => Present::ride($this->rides->move($id, RideStatus::Cancelled))]);
    }

    private function owned(Request $request, string $id): Ride
    {
        if (! hash_equals($this->access->rideToken($id), (string) $request->header('X-Ride-Token'))) {
            throw DomainException::notFound();
        }

        return $this->transport->ride($id) ?? throw DomainException::notFound();
    }
}
