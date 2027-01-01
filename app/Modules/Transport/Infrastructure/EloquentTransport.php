<?php

declare(strict_types=1);

namespace App\Modules\Transport\Infrastructure;

use App\Modules\Transport\Application\TransportRepository;
use App\Modules\Transport\Domain\Fare;
use App\Modules\Transport\Domain\Ride;
use App\Modules\Transport\Domain\RideStatus;
use App\Modules\Transport\Domain\Taxi;
use App\Modules\Transport\Infrastructure\Models\Ride as RideRecord;
use App\Modules\Transport\Infrastructure\Models\Taxi as TaxiRecord;
use App\Modules\Transport\Infrastructure\Models\TransferFare as FareRecord;
use DateTimeImmutable;

final class EloquentTransport implements TransportRepository
{
    private const OPEN = [RideStatus::Requested, RideStatus::Accepted];

    public function taxi(string $id, bool $lock = false): ?Taxi
    {
        $record = TaxiRecord::query()->whereKey($id)->when($lock, fn ($q) => $q->lockForUpdate())->first();

        return $record === null ? null : $this->toTaxi($record);
    }

    public function taxis(): array
    {
        return array_values(TaxiRecord::query()->orderBy('driver_name')->get()->map($this->toTaxi(...))->all());
    }

    public function freeTaxis(): array
    {
        $busy = RideRecord::query()->whereIn('status', self::OPEN)->pluck('taxi_id');

        return array_values(TaxiRecord::query()->where('active', true)->where('available', true)
            ->whereNotIn('id', $busy)->get()->map($this->toTaxi(...))->all());
    }

    public function saveTaxi(?string $id, array $attributes): Taxi
    {
        $record = $id === null ? new TaxiRecord : TaxiRecord::query()->findOrFail($id);
        $record->forceFill($attributes)->save();

        return $this->toTaxi($record);
    }

    public function deleteTaxi(string $id): void
    {
        TaxiRecord::query()->whereKey($id)->delete();
    }

    public function fare(string $id): ?Fare
    {
        $record = FareRecord::query()->find($id);

        return $record === null ? null : $this->toFare($record);
    }

    public function fares(bool $activeOnly): array
    {
        return array_values(FareRecord::query()->when($activeOnly, fn ($q) => $q->where('active', true))
            ->orderBy('origin')->orderBy('destination')->get()->map($this->toFare(...))->all());
    }

    public function saveFare(?string $id, array $attributes): Fare
    {
        $record = $id === null ? new FareRecord : FareRecord::query()->findOrFail($id);
        $record->forceFill($attributes)->save();

        return $this->toFare($record);
    }

    public function deleteFare(string $id): void
    {
        FareRecord::query()->whereKey($id)->delete();
    }

    public function ride(string $id, bool $lock = false): ?Ride
    {
        $record = RideRecord::query()->with('taxi')->whereKey($id)->when($lock, fn ($q) => $q->lockForUpdate())->first();

        return $record === null ? null : $this->toRide($record);
    }

    public function rideByKey(string $key): ?Ride
    {
        $record = RideRecord::query()->with('taxi')->where('idempotency_key', $key)->first();

        return $record === null ? null : $this->toRide($record);
    }

    public function openRideOfTaxi(string $taxiId): ?Ride
    {
        $record = RideRecord::query()->with('taxi')->where('taxi_id', $taxiId)->whereIn('status', self::OPEN)->oldest()->first();

        return $record === null ? null : $this->toRide($record);
    }

    public function phoneHasOpenRide(string $phone): bool
    {
        return RideRecord::query()->where('passenger_phone', $phone)->whereIn('status', self::OPEN)->exists();
    }

    public function addRide(array $attributes): Ride
    {
        $record = RideRecord::query()->create($attributes)->load('taxi');

        return $this->toRide($record);
    }

    public function setRideStatus(string $id, RideStatus $status): void
    {
        RideRecord::query()->whereKey($id)->update(['status' => $status]);
    }

    public function setCallStatus(string $id, string $status): void
    {
        RideRecord::query()->whereKey($id)->update(['call_status' => $status]);
    }

    public function expireRequestedBefore(DateTimeImmutable $limit): void
    {
        RideRecord::query()->where('status', RideStatus::Requested)->where('created_at', '<', $limit)
            ->update(['status' => RideStatus::Expired]);
    }

    public function ridePage(int $page, int $perPage, string $column, bool $descending): array
    {
        $total = RideRecord::query()->count();
        $records = RideRecord::query()->with('taxi')->orderBy($column, $descending ? 'desc' : 'asc')->orderBy('id')
            ->forPage($page, $perPage)->get();

        return ['items' => array_values($records->map($this->toRide(...))->all()), 'total' => $total];
    }

    public function ridesOf(string $clientId): array
    {
        return array_values(RideRecord::query()->with('taxi')->where('client_id', $clientId)->latest()->get()->map($this->toRide(...))->all());
    }

    public function anonymizePassenger(string $clientId): void
    {
        RideRecord::query()->where('client_id', $clientId)->update([
            'client_id' => null, 'passenger_name' => 'Client supprimé', 'passenger_phone' => '',
            'pickup_latitude' => 0, 'pickup_longitude' => 0, 'pickup_note' => null,
        ]);
    }

    private function toTaxi(TaxiRecord $r): Taxi
    {
        return new Taxi(
            $r->id, $r->driver_name, $r->phone, $r->vehicle, $r->plate, $r->seats, $r->base_latitude, $r->base_longitude,
            $r->live_latitude, $r->live_longitude, $r->live_at?->toImmutable(), $r->available, $r->active, $r->link_version,
        );
    }

    private function toFare(FareRecord $r): Fare
    {
        return new Fare($r->id, $r->origin, $r->destination, $r->price_amount, $r->currency, $r->active);
    }

    private function toRide(RideRecord $r): Ride
    {
        return new Ride(
            $r->id, $r->number, $r->taxi === null ? null : $this->toTaxi($r->taxi), $r->passenger_name, $r->passenger_phone,
            $r->pickup_latitude, $r->pickup_longitude, $r->pickup_note, $r->destination, $r->fare_label, $r->price_amount,
            $r->currency, $r->status, $r->call_status, $r->request_hash, $r->created_at->toImmutable(),
        );
    }
}
