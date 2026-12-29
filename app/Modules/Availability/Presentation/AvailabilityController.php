<?php

declare(strict_types=1);

namespace App\Modules\Availability\Presentation;

use App\Modules\Availability\Contracts\AvailabilityReader;
use App\Modules\Availability\Contracts\SlotView;
use App\Modules\Shared\Domain\DomainException;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class AvailabilityController
{
    private const MAX_DAYS = 42;

    public function __invoke(Request $request, AvailabilityReader $availability, string $id): JsonResponse
    {
        /** @var array{from: string, to: string, party_size?: int|string} $data */
        $data = $request->validate([
            'from' => ['required', 'date_format:Y-m-d'],
            'to' => ['required', 'date_format:Y-m-d', 'after_or_equal:from'],
            'party_size' => ['integer', 'min:1'],
        ]);

        if (CarbonImmutable::parse($data['from'])->diffInDays(CarbonImmutable::parse($data['to'])) >= self::MAX_DAYS) {
            throw new DomainException('invalid_period');
        }

        $slots = $availability->slots($id, $data['from'], $data['to'], (int) ($data['party_size'] ?? 1));

        return new JsonResponse(['data' => array_map(fn (SlotView $slot): array => [
            'starts_at' => $slot->startsAt->format(DATE_ATOM),
            'ends_at' => $slot->endsAt->format(DATE_ATOM),
            'available' => $slot->available,
            'remaining' => $slot->remaining,
        ], $slots)]);
    }
}
