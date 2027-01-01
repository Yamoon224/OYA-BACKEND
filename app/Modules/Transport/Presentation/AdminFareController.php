<?php

declare(strict_types=1);

namespace App\Modules\Transport\Presentation;

use App\Modules\Shared\Domain\DomainException;
use App\Modules\Shared\Presentation\ListQuery;
use App\Modules\Transport\Application\TransportRepository;
use App\Modules\Transport\Domain\Fare;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

final class AdminFareController
{
    public function __construct(private readonly TransportRepository $transport) {}

    public function index(Request $request): JsonResponse
    {
        $list = ListQuery::from($request, ['origin', 'destination', 'price.amount', 'active']);

        return $list->respond(array_map(Present::fare(...), $this->transport->fares(activeOnly: false)));
    }

    public function store(Request $request): JsonResponse
    {
        $fare = $this->transport->saveFare(null, $this->validated($request, 'required'));

        return new JsonResponse(['data' => Present::fare($fare)], 201);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $fare = $this->transport->saveFare($this->find($id)->id, $this->validated($request, 'sometimes'));

        return new JsonResponse(['data' => Present::fare($fare)]);
    }

    public function destroy(string $id): Response
    {
        $this->transport->deleteFare($this->find($id)->id);

        return response()->noContent();
    }

    private function find(string $id): Fare
    {
        return $this->transport->fare($id) ?? throw DomainException::notFound();
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, string $required): array
    {
        return $request->validate([
            'origin' => [$required, 'string', 'max:120'],
            'destination' => [$required, 'string', 'max:120'],
            'price_amount' => [$required, 'integer', 'min:0', 'max:100000000'],
            'currency' => ['string', 'size:3'],
            'active' => ['boolean'],
        ]);
    }
}
