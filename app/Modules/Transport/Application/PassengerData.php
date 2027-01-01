<?php

declare(strict_types=1);

namespace App\Modules\Transport\Application;

use App\Modules\Identity\Contracts\AccountDeleting;
use App\Modules\Identity\Contracts\PersonalDataSource;
use App\Modules\Transport\Domain\Ride;

/** What the rides keep about a signed in passenger: exported, then anonymised. */
final class PassengerData implements PersonalDataSource
{
    public function __construct(private readonly TransportRepository $transport) {}

    public function section(): string
    {
        return 'rides';
    }

    public function exportFor(string $userId): array
    {
        return array_map(fn (Ride $ride): array => [
            'number' => $ride->number,
            'destination' => $ride->destination,
            'status' => $ride->status->value,
            'pickup' => [$ride->pickupLatitude, $ride->pickupLongitude],
            'requested_at' => $ride->requestedAt->format(DATE_ATOM),
        ], $this->transport->ridesOf($userId));
    }

    public function handle(AccountDeleting $event): void
    {
        $this->transport->anonymizePassenger($event->userId);
    }
}
