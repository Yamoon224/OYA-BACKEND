<?php

declare(strict_types=1);

namespace App\Modules\Transport\Presentation;

use App\Modules\Shared\Domain\DomainException;
use App\Modules\Transport\Application\Rides;
use App\Modules\Transport\Application\Taxis;
use App\Modules\Transport\Application\TransportAccess;
use App\Modules\Transport\Application\TransportRepository;
use App\Modules\Transport\Domain\RideStatus;
use App\Modules\Transport\Domain\Taxi;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** The page a driver opens from their link: no account, no application to install. */
final class DriverController
{
    public function __construct(
        private readonly TransportRepository $transport,
        private readonly TransportAccess $access,
        private readonly Taxis $taxis,
    ) {}

    public function show(Request $request, string $id): JsonResponse
    {
        return $this->respond($this->driver($request, $id));
    }

    /** Position and availability, as often as the page sends them. */
    public function update(Request $request, string $id): JsonResponse
    {
        $taxi = $this->driver($request, $id);
        $data = $request->validate([
            'available' => ['boolean'],
            'latitude' => ['numeric', 'between:-90,90', 'required_with:longitude'],
            'longitude' => ['numeric', 'between:-180,180', 'required_with:latitude'],
        ]);

        $changes = array_intersect_key($data, ['available' => true]);

        if (isset($data['latitude'], $data['longitude'])) {
            $changes += ['live_latitude' => $data['latitude'], 'live_longitude' => $data['longitude'], 'live_at' => CarbonImmutable::now()];
        }

        return $this->respond($this->transport->saveTaxi($taxi->id, $changes));
    }

    public function answer(Request $request, Rides $rides, string $id, string $ride): JsonResponse
    {
        $taxi = $this->driver($request, $id);
        $data = $request->validate(['status' => ['required', Rule::in(['accepted', 'declined', 'completed'])]]);

        if ($this->transport->ride($ride)?->taxi?->id !== $taxi->id) {
            throw DomainException::notFound();
        }

        $rides->move($ride, RideStatus::from($data['status']));

        return $this->respond($taxi);
    }

    private function driver(Request $request, string $id): Taxi
    {
        $taxi = $this->transport->taxi($id);

        if ($taxi === null || ! hash_equals($this->access->driverToken($taxi), (string) $request->header('X-Driver-Token'))) {
            throw DomainException::notFound();
        }

        return $taxi;
    }

    private function respond(Taxi $taxi): JsonResponse
    {
        $this->taxis->expireUnanswered();
        $ride = $this->transport->openRideOfTaxi($taxi->id);

        return new JsonResponse(['data' => [
            'driver_name' => $taxi->driverName,
            'plate' => $taxi->plate,
            'available' => $taxi->available,
            'ride' => $ride === null ? null : Present::ride($ride),
        ]]);
    }
}
