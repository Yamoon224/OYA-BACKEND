<?php

declare(strict_types=1);

namespace App\Modules\Booking\Infrastructure;

use App\Modules\Booking\Contracts\BookingStatus;
use App\Modules\Booking\Domain\Booking;
use App\Modules\Booking\Domain\BookingFilter;
use App\Modules\Booking\Domain\BookingRepository;
use App\Modules\Booking\Infrastructure\Models\BookingRecord;
use App\Modules\Shared\Domain\DomainException;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class EloquentBookingRepository implements BookingRepository
{
    public function add(Booking $booking): void
    {
        try {
            $record = BookingRecord::query()->create($this->attributes($booking));
        } catch (UniqueConstraintViolationException $error) {
            // Same key sent at the same time for two different resources.
            if (str_contains($error->getMessage(), 'bookings_created_by_idempotency_key_unique')) {
                throw new DomainException('idempotency_key_reused');
            }

            throw $error;
        }

        $booking->id = $record->id;
    }

    public function save(Booking $booking): void
    {
        BookingRecord::query()->findOrFail($booking->id)->update($this->attributes($booking));
    }

    public function find(string $id): ?Booking
    {
        return $this->map(BookingRecord::query()->find($id));
    }

    public function findForUpdate(string $id): ?Booking
    {
        return $this->map(BookingRecord::query()->lockForUpdate()->find($id));
    }

    public function findByIdempotencyKey(string $createdBy, string $key): ?Booking
    {
        return $this->map(BookingRecord::query()
            ->where('created_by', $createdBy)
            ->where('idempotency_key', $key)
            ->first());
    }

    public function recordTransition(string $bookingId, ?BookingStatus $from, BookingStatus $to, ?string $actorId, ?string $reason): void
    {
        DB::table('booking_transitions')->insert([
            'id' => (string) Str::uuid7(),
            'booking_id' => $bookingId,
            'from_status' => $from?->value,
            'to_status' => $to->value,
            'actor_id' => $actorId,
            'reason' => $reason,
            'created_at' => now(),
        ]);
    }

    public function dueForExpiry(DateTimeImmutable $now, int $limit): array
    {
        return array_values(BookingRecord::query()
            ->where('status', BookingStatus::Pending)
            ->where('expires_at', '<=', $this->utc($now))
            ->orderBy('expires_at')
            ->limit($limit)
            ->pluck('id')
            ->map(fn (mixed $id): string => (string) $id)
            ->all());
    }

    public function hasPastStay(string $clientId, string $resourceId, DateTimeImmutable $now): bool
    {
        return BookingRecord::query()
            ->where('client_id', $clientId)
            ->where('resource_id', $resourceId)
            ->whereIn('status', [BookingStatus::Confirmed, BookingStatus::Completed])
            ->where('ends_at', '<', $this->utc($now))
            ->exists();
    }

    public function confirmedStartingBetween(DateTimeImmutable $from, DateTimeImmutable $to): array
    {
        return array_values(BookingRecord::query()
            ->where('status', BookingStatus::Confirmed)
            ->where('starts_at', '>=', $this->utc($from))
            ->where('starts_at', '<', $this->utc($to))
            ->get()->map(fn (BookingRecord $r): Booking => $this->toBooking($r))->all());
    }

    public function activeOverlapping(string $establishmentId, ?string $resourceId, DateTimeImmutable $from, DateTimeImmutable $to): array
    {
        return array_values(BookingRecord::query()
            ->where('establishment_id', $establishmentId)
            ->when($resourceId !== null, fn (Builder $q) => $q->where('resource_id', $resourceId))
            ->whereIn('status', [BookingStatus::Pending, BookingStatus::Confirmed])
            ->where('starts_at', '<', $this->utc($to))
            ->where('ends_at', '>', $this->utc($from))
            ->orderBy('starts_at')
            ->get()->map(fn (BookingRecord $r): Booking => $this->toBooking($r))->all());
    }

    public function anonymizeClient(string $clientId): void
    {
        BookingRecord::query()->where('client_id', $clientId)
            ->update(['client_id' => null, 'customer_name' => 'Client supprimé', 'customer_phone' => null]);
    }

    public function countUpcomingGuest(string $email, DateTimeImmutable $now): int
    {
        return BookingRecord::query()
            ->where('customer_email', $email)
            ->whereIn('status', [BookingStatus::Pending, BookingStatus::Confirmed])
            ->where('ends_at', '>', $this->utc($now))
            ->count();
    }

    public function paginate(BookingFilter $filter, int $page, int $perPage, ?string $sort = null, bool $descending = false): array
    {
        $query = BookingRecord::query()
            ->when($filter->clientId !== null, fn (Builder $q) => $q->where('client_id', $filter->clientId))
            ->when($filter->establishmentIds !== null, fn (Builder $q) => $q->whereIn('establishment_id', $filter->establishmentIds ?? []))
            ->when($filter->status !== null, fn (Builder $q) => $q->where('status', $filter->status))
            ->when($filter->establishmentId !== null, fn (Builder $q) => $q->where('establishment_id', $filter->establishmentId))
            ->when($filter->resourceId !== null, fn (Builder $q) => $q->where('resource_id', $filter->resourceId))
            ->when($filter->startsFrom !== null, fn (Builder $q) => $q->where('starts_at', '>=', $this->utc($filter->startsFrom)))
            ->when($filter->startsBefore !== null, fn (Builder $q) => $q->where('starts_at', '<', $this->utc($filter->startsBefore)))
            ->when($filter->search !== null, function (Builder $q) use ($filter): void {
                $like = '%'.addcslashes((string) $filter->search, '%_\\').'%';
                $q->where(fn (Builder $w) => $w->where('number', 'like', $like)
                    ->orWhere('customer_name', 'like', $like)
                    ->orWhere('customer_email', 'like', $like)
                    ->orWhere('customer_phone', 'like', $like)
                    ->orWhereIn('client_id', DB::table('users')->select('id')
                        ->where('name', 'like', $like)->orWhere('email', 'like', $like)));
            });

        $total = (clone $query)->count();
        $direction = $descending ? 'desc' : 'asc';
        match ($sort) {
            'number', 'status' => $query->orderBy($sort, $direction),
            'client' => $query->orderByRaw("coalesce(customer_name, (select name from users where users.id = bookings.client_id)) {$direction}"),
            'resource' => $query->orderByRaw("(select name from resources where resources.id = bookings.resource_id) {$direction}"),
            default => null,
        };
        $records = $query->orderBy('starts_at', $sort === 'starts_at' ? $direction : 'asc')->orderBy('id')
            ->forPage($page, $perPage)->get();

        return [
            'items' => array_values($records->map(fn (BookingRecord $r): Booking => $this->toBooking($r))->all()),
            'total' => $total,
        ];
    }

    private function utc(?DateTimeImmutable $date): ?string
    {
        return $date?->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    }

    /** @return array<string, mixed> */
    private function attributes(Booking $b): array
    {
        return [
            'number' => $b->number,
            'client_id' => $b->clientId,
            'customer_name' => $b->customerName,
            'customer_email' => $b->customerEmail,
            'customer_phone' => $b->customerPhone,
            'resource_id' => $b->resourceId,
            'resource_name' => $b->resourceName,
            'establishment_id' => $b->establishmentId,
            'timezone' => $b->timezone,
            'allocation_id' => $b->allocationId,
            'starts_at' => $this->utc($b->startsAt),
            'ends_at' => $this->utc($b->endsAt),
            'party_size' => $b->partySize,
            'status' => $b->status(),
            'price_amount' => $b->priceAmount,
            'unit_price_amount' => $b->unitPriceAmount,
            'currency' => $b->currency,
            'cancellation_hours' => $b->cancellationHours,
            'auto_confirm' => $b->autoConfirm,
            'expires_at' => $this->utc($b->expiresAt),
            'created_by' => $b->createdBy,
            'idempotency_key' => $b->idempotencyKey,
            'request_hash' => $b->requestHash,
        ];
    }

    private function map(?BookingRecord $record): ?Booking
    {
        return $record === null ? null : $this->toBooking($record);
    }

    private function toBooking(BookingRecord $r): Booking
    {
        return new Booking(
            id: $r->id,
            number: $r->number,
            clientId: $r->client_id,
            customerName: $r->customer_name,
            customerPhone: $r->customer_phone,
            resourceId: $r->resource_id,
            resourceName: $r->resource_name,
            establishmentId: $r->establishment_id,
            timezone: $r->timezone,
            allocationId: $r->allocation_id,
            startsAt: $r->starts_at,
            endsAt: $r->ends_at,
            partySize: $r->party_size,
            status: $r->status,
            priceAmount: $r->price_amount,
            unitPriceAmount: $r->unit_price_amount,
            currency: $r->currency,
            cancellationHours: $r->cancellation_hours,
            autoConfirm: $r->auto_confirm,
            expiresAt: $r->expires_at,
            createdBy: $r->created_by,
            idempotencyKey: $r->idempotency_key,
            requestHash: $r->request_hash,
            customerEmail: $r->customer_email,
        );
    }
}
