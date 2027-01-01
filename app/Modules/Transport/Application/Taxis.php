<?php

declare(strict_types=1);

namespace App\Modules\Transport\Application;

use App\Modules\Transport\Domain\Taxi;
use Carbon\CarbonImmutable;

/** Where the taxis are, and which of them can take a ride. */
final class Taxis
{
    public function __construct(
        private readonly TransportRepository $transport,
        private readonly int $answerMinutes,
        private readonly int $livePositionMinutes,
    ) {}

    /** @return array{latitude: float, longitude: float, live: bool} */
    public function position(Taxi $taxi): array
    {
        $live = $taxi->liveLatitude !== null && $taxi->liveLongitude !== null && $taxi->liveAt !== null
            && $taxi->liveAt > CarbonImmutable::now()->subMinutes($this->livePositionMinutes);

        return $live
            ? ['latitude' => (float) $taxi->liveLatitude, 'longitude' => (float) $taxi->liveLongitude, 'live' => true]
            : ['latitude' => $taxi->baseLatitude, 'longitude' => $taxi->baseLongitude, 'live' => false];
    }

    /** Requests left without an answer lapse, which frees their taxi. */
    public function expireUnanswered(): void
    {
        $this->transport->expireRequestedBefore(CarbonImmutable::now()->subMinutes($this->answerMinutes));
    }

    /** @return list<array{taxi: Taxi, distance_km: float, live: bool}> nearest first */
    public function nearby(float $latitude, float $longitude, int $radiusKm): array
    {
        $this->expireUnanswered();
        $found = [];

        foreach ($this->transport->freeTaxis() as $taxi) {
            $position = $this->position($taxi);
            $distance = self::kilometres($latitude, $longitude, $position['latitude'], $position['longitude']);

            if ($distance <= $radiusKm) {
                $found[] = ['taxi' => $taxi, 'distance_km' => round($distance, 1), 'live' => $position['live']];
            }
        }

        usort($found, fn (array $a, array $b): int => $a['distance_km'] <=> $b['distance_km']);

        return $found;
    }

    /** Great circle distance (haversine): enough to sort the taxis of a city. */
    public static function kilometres(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $a = sin(deg2rad($lat2 - $lat1) / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin(deg2rad($lon2 - $lon1) / 2) ** 2;

        return 12742 * asin(min(1.0, sqrt($a)));
    }
}
