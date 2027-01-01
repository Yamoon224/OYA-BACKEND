<?php

declare(strict_types=1);

namespace App\Modules\Transport\Application;

use App\Modules\Transport\Domain\Fare;
use App\Modules\Transport\Domain\Ride;
use App\Modules\Transport\Domain\RideStatus;
use App\Modules\Transport\Domain\Taxi;
use DateTimeImmutable;

interface TransportRepository
{
    /** @param bool $lock hold the row until the transaction ends */
    public function taxi(string $id, bool $lock = false): ?Taxi;

    /** @return list<Taxi> by driver name */
    public function taxis(): array;

    /** @return list<Taxi> listed, ready and without an open ride */
    public function freeTaxis(): array;

    /** @param array<string, mixed> $attributes */
    public function saveTaxi(?string $id, array $attributes): Taxi;

    public function deleteTaxi(string $id): void;

    public function fare(string $id): ?Fare;

    /** @return list<Fare> */
    public function fares(bool $activeOnly): array;

    /** @param array<string, mixed> $attributes */
    public function saveFare(?string $id, array $attributes): Fare;

    public function deleteFare(string $id): void;

    public function ride(string $id, bool $lock = false): ?Ride;

    public function rideByKey(string $key): ?Ride;

    public function openRideOfTaxi(string $taxiId): ?Ride;

    public function phoneHasOpenRide(string $phone): bool;

    /** @param array<string, mixed> $attributes */
    public function addRide(array $attributes): Ride;

    public function setRideStatus(string $id, RideStatus $status): void;

    public function setCallStatus(string $id, string $status): void;

    public function expireRequestedBefore(DateTimeImmutable $limit): void;

    /** @return array{items: list<Ride>, total: int} */
    public function ridePage(int $page, int $perPage, string $column, bool $descending): array;

    /** @return list<Ride> */
    public function ridesOf(string $clientId): array;

    public function anonymizePassenger(string $clientId): void;
}
