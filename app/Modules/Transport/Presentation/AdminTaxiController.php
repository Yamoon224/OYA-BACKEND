<?php

declare(strict_types=1);

namespace App\Modules\Transport\Presentation;

use App\Modules\Shared\Domain\DomainException;
use App\Modules\Shared\Presentation\ListQuery;
use App\Modules\Transport\Application\Taxis;
use App\Modules\Transport\Application\TransportAccess;
use App\Modules\Transport\Application\TransportRepository;
use App\Modules\Transport\Domain\Taxi;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

final class AdminTaxiController
{
    public function __construct(
        private readonly TransportRepository $transport,
        private readonly Taxis $taxis,
        private readonly TransportAccess $access,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $list = ListQuery::from($request, ['driver_name', 'vehicle', 'plate', 'seats', 'active', 'available']);

        return $list->respond(array_map($this->present(...), $this->transport->taxis()));
    }

    public function store(Request $request): JsonResponse
    {
        $taxi = $this->transport->saveTaxi(null, $this->validated($request, null));

        return new JsonResponse(['data' => $this->present($taxi)], 201);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $taxi = $this->find($id);
        $taxi = $this->transport->saveTaxi($taxi->id, $this->validated($request, $taxi));

        return new JsonResponse(['data' => $this->present($taxi)]);
    }

    /** Withdraws the link given to the driver and issues another one. */
    public function renewLink(string $id): JsonResponse
    {
        $taxi = $this->find($id);
        $taxi = $this->transport->saveTaxi($taxi->id, ['link_version' => $taxi->linkVersion + 1]);

        return new JsonResponse(['data' => $this->present($taxi)]);
    }

    public function destroy(string $id): Response
    {
        // The past rides stay: they only lose the link to this taxi.
        $this->transport->deleteTaxi($this->find($id)->id);

        return response()->noContent();
    }

    private function find(string $id): Taxi
    {
        return $this->transport->taxi($id) ?? throw DomainException::notFound();
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, ?Taxi $taxi): array
    {
        $required = $taxi === null ? 'required' : 'sometimes';

        return $request->validate([
            'driver_name' => [$required, 'string', 'max:80'],
            'phone' => [$required, 'string', 'max:30', 'regex:/^\+?[0-9 ().-]{6,}$/'],
            'vehicle' => [$required, 'string', 'max:80'],
            'plate' => [$required, 'string', 'max:20', Rule::unique('taxis', 'plate')->ignore($taxi?->id)],
            'seats' => ['integer', 'between:1,60'],
            'base_latitude' => [$required, 'numeric', 'between:-90,90'],
            'base_longitude' => [$required, 'numeric', 'between:-180,180'],
            'active' => ['boolean'],
            'available' => ['boolean'],
        ]);
    }

    /** @return array<string, mixed> */
    private function present(Taxi $taxi): array
    {
        return [
            'id' => $taxi->id,
            'driver_name' => $taxi->driverName,
            'phone' => $taxi->phone,
            'vehicle' => $taxi->vehicle,
            'plate' => $taxi->plate,
            'seats' => $taxi->seats,
            'base_latitude' => $taxi->baseLatitude,
            'base_longitude' => $taxi->baseLongitude,
            'position' => $this->taxis->position($taxi),
            'active' => $taxi->active,
            'available' => $taxi->available,
            'driver_link' => $this->access->driverLink($taxi),
        ];
    }
}
