<?php

declare(strict_types=1);

namespace App\Modules\Transport\Application;

use App\Modules\Shared\Domain\DomainException;
use App\Modules\Transport\Domain\Ride;
use App\Modules\Transport\Domain\RideStatus;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Str;

final class Rides
{
    public function __construct(
        private readonly ConnectionInterface $db,
        private readonly TransportRepository $transport,
        private readonly Taxis $taxis,
    ) {}

    /**
     * @param  array{taxi_id: string, passenger_name: string, passenger_phone: string, pickup_latitude: float|int|string,
     *     pickup_longitude: float|int|string, pickup_note?: string|null, destination: string, fare_id?: string|null}  $input
     * @return array{ride: Ride, replayed: bool}
     */
    public function request(array $input, string $key, ?string $clientId): array
    {
        $hash = hash('sha256', (string) json_encode([$input['taxi_id'], $input['passenger_phone'], $input['destination'], $input['fare_id'] ?? null]));

        $result = $this->db->transaction(function () use ($input, $key, $clientId, $hash): array {
            $this->taxis->expireUnanswered();
            // Lock the taxi first: two tourists choosing it at once are served one after the other.
            $taxi = $this->transport->taxi($input['taxi_id'], lock: true);
            $existing = $this->transport->rideByKey($key);

            if ($existing !== null) {
                if ($existing->requestHash !== $hash) {
                    throw new DomainException('idempotency_key_reused');
                }

                return ['ride' => $existing, 'replayed' => true];
            }

            if ($taxi === null || ! $taxi->active || ! $taxi->available || $this->transport->openRideOfTaxi($taxi->id) !== null) {
                throw new DomainException('taxi_unavailable', 409);
            }

            // One taxi at a time per person: each request rings a driver.
            if ($this->transport->phoneHasOpenRide($input['passenger_phone'])) {
                throw new DomainException('ride_already_open', 409);
            }

            $fare = isset($input['fare_id']) ? $this->transport->fare($input['fare_id']) : null;

            if (isset($input['fare_id']) && ! $fare?->active) {
                throw DomainException::notFound();
            }

            $ride = $this->transport->addRide([
                'number' => 'TX-'.Str::upper(Str::random(8)),
                'taxi_id' => $taxi->id,
                'client_id' => $clientId,
                'passenger_name' => $input['passenger_name'],
                'passenger_phone' => $input['passenger_phone'],
                'pickup_latitude' => $input['pickup_latitude'],
                'pickup_longitude' => $input['pickup_longitude'],
                'pickup_note' => $input['pickup_note'] ?? null,
                'destination' => $input['destination'],
                'fare_label' => $fare === null ? null : "{$fare->origin} → {$fare->destination}",
                'price_amount' => $fare?->priceAmount,
                'currency' => $fare?->currency,
                'status' => RideStatus::Requested,
                'call_status' => 'pending',
                'idempotency_key' => $key,
                'request_hash' => $hash,
            ]);

            return ['ride' => $ride, 'replayed' => false];
        }, 3);

        if (! $result['replayed']) {
            // The ride stands even when the operator is down: the passenger can still call.
            rescue(fn () => CallDriver::dispatch($result['ride']->id));
            $result['ride'] = $this->transport->ride($result['ride']->id) ?? $result['ride'];
        }

        return $result;
    }

    public function move(string $rideId, RideStatus $to): Ride
    {
        return $this->db->transaction(function () use ($rideId, $to): Ride {
            $this->taxis->expireUnanswered();
            $ride = $this->transport->ride($rideId, lock: true) ?? throw DomainException::notFound();

            if (! $ride->status->canBecome($to)) {
                throw new DomainException('invalid_transition', 409);
            }

            $this->transport->setRideStatus($rideId, $to);

            return $this->transport->ride($rideId) ?? $ride;
        });
    }
}
