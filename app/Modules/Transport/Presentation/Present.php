<?php

declare(strict_types=1);

namespace App\Modules\Transport\Presentation;

use App\Modules\Transport\Domain\Fare;
use App\Modules\Transport\Domain\Ride;

final class Present
{
    /** @return array<string, mixed> */
    public static function ride(Ride $ride): array
    {
        return [
            'id' => $ride->id,
            'number' => $ride->number,
            'status' => $ride->status->value,
            'call_status' => $ride->callStatus,
            'passenger_name' => $ride->passengerName,
            'passenger_phone' => $ride->passengerPhone,
            'pickup' => ['latitude' => $ride->pickupLatitude, 'longitude' => $ride->pickupLongitude, 'note' => $ride->pickupNote],
            'destination' => $ride->destination,
            'fare' => $ride->fareLabel,
            'price' => $ride->priceAmount === null ? null : ['amount' => $ride->priceAmount, 'currency' => (string) $ride->currency],
            'driver' => $ride->taxi === null ? null : [
                'name' => $ride->taxi->driverName,
                'phone' => $ride->taxi->phone,
                'vehicle' => $ride->taxi->vehicle,
                'plate' => $ride->taxi->plate,
            ],
            'requested_at' => $ride->requestedAt->format(DATE_ATOM),
        ];
    }

    /** @return array<string, mixed> */
    public static function fare(Fare $fare): array
    {
        return [
            'id' => $fare->id,
            'origin' => $fare->origin,
            'destination' => $fare->destination,
            'price' => ['amount' => $fare->priceAmount, 'currency' => $fare->currency],
            'active' => $fare->active,
        ];
    }
}
