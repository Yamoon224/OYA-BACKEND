<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Presentation;

use App\Modules\Catalog\Application\CatalogQueries;
use App\Modules\Shared\Domain\DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class CatalogController
{
    public function __construct(private readonly CatalogQueries $catalog) {}

    public function index(Request $request): JsonResponse
    {
        /** @var array{establishment_id?: int|string, type?: string, party_size?: int|string, per_page?: int|string} $filters */
        $filters = $request->validate([
            'establishment_id' => ['integer'],
            'type' => ['string', 'max:50'],
            'party_size' => ['integer', 'min:1'],
            'per_page' => ['integer', 'min:1', 'max:50'],
        ]);

        return new JsonResponse($this->catalog->publishedResources($filters, (int) ($filters['per_page'] ?? 20)));
    }

    public function show(int $id): JsonResponse
    {
        $resource = $this->catalog->publishedResource($id) ?? throw DomainException::notFound();

        return new JsonResponse(['data' => $resource]);
    }

    public function filters(): JsonResponse
    {
        return new JsonResponse(['data' => [
            'establishments' => $this->catalog->establishments(),
            'types' => $this->catalog->types(),
        ]]);
    }
}
