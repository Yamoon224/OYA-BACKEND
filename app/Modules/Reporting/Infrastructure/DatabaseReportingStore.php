<?php

declare(strict_types=1);

namespace App\Modules\Reporting\Infrastructure;

use App\Modules\Booking\Contracts\BookingSummary;
use App\Modules\Reporting\Application\ReportingStore;
use DateTimeZone;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

final class DatabaseReportingStore implements ReportingStore
{
    public function project(BookingSummary $b): void
    {
        DB::table('booking_facts')->updateOrInsert(['booking_id' => $b->id], [
            'establishment_id' => $b->establishmentId,
            'resource_id' => $b->resourceId,
            'resource_name' => $b->resourceName,
            'status' => $b->status->value,
            'starts_at' => $b->startsAt->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s'),
            'minutes' => intdiv($b->endsAt->getTimestamp() - $b->startsAt->getTimestamp(), 60),
            'amount' => $b->priceAmount,
            'currency' => $b->currency,
        ]);
    }

    public function totals(string $fromUtc, string $toUtc, ?array $establishmentIds): array
    {
        $occupying = "status in ('confirmed','completed','no_show')";

        return array_values(DB::table('booking_facts')
            ->when($establishmentIds !== null, fn (Builder $q) => $q->whereIn('establishment_id', $establishmentIds ?? []))
            ->where('starts_at', '>=', $fromUtc)->where('starts_at', '<', $toUtc)
            ->groupBy('resource_id', 'establishment_id', 'currency')
            ->selectRaw("resource_id, establishment_id, currency, max(resource_name) as resource_name, count(*) as bookings,
                sum(status = 'cancelled') as cancelled, sum(status = 'no_show') as no_show,
                sum(if({$occupying}, minutes, 0)) as booked_minutes,
                sum(if(status in ('confirmed','completed'), amount, 0)) as revenue")
            ->orderBy('resource_name')->get()
            ->map(fn (object $r): array => [
                'resource_id' => (string) $r->resource_id,
                'resource_name' => (string) $r->resource_name,
                'establishment_id' => (string) $r->establishment_id,
                'bookings' => (int) $r->bookings,
                'cancelled' => (int) $r->cancelled,
                'no_show' => (int) $r->no_show,
                'booked_minutes' => (int) $r->booked_minutes,
                'revenue' => (int) $r->revenue,
                'currency' => (string) $r->currency,
            ])->all());
    }
}
