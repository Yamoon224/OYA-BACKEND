<?php

declare(strict_types=1);

namespace App\Modules\Availability\Presentation;

use App\Modules\Availability\Contracts\AvailabilityReader;
use App\Modules\Availability\Contracts\SlotView;
use App\Modules\Catalog\Contracts\ResourceCatalog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** CL-01: resources that still have room on a given date. */
final class SearchController
{
    public function __invoke(Request $request, ResourceCatalog $catalog, AvailabilityReader $availability): JsonResponse
    {
        $data = $request->validate([
            'date' => ['required', 'date_format:Y-m-d'],
            'party_size' => ['integer', 'min:1'],
            'establishment_id' => ['uuid'],
            'type' => ['string', 'max:50'],
        ]);
        $partySize = (int) ($data['party_size'] ?? 1);
        $results = [];

        $candidates = $catalog->published(
            isset($data['establishment_id']) ? (string) $data['establishment_id'] : null,
            $data['type'] ?? null,
            $partySize,
            50,
        );

        foreach ($candidates as $resource) {
            $free = count(array_filter(
                $availability->slots($resource->id, $data['date'], $data['date'], $partySize),
                fn (SlotView $slot): bool => $slot->available,
            ));

            if ($free > 0) {
                $results[] = ['resource_id' => $resource->id, 'available_slots' => $free];
            }
        }

        return new JsonResponse(['data' => $results]);
    }
}
