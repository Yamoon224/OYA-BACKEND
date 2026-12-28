<?php

declare(strict_types=1);

namespace App\Modules\Availability\Infrastructure;

use App\Modules\Availability\Application\PlanningStore;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Query\Builder;

final class DatabasePlanningStore implements PlanningStore
{
    public function __construct(private readonly ConnectionInterface $db) {}

    public function schedule(int $resourceId): array
    {
        return array_values($this->db->table('schedules')->where('resource_id', $resourceId)
            ->orderBy('weekday')->orderBy('opens_at_minute')->get()
            ->map(fn (object $r): array => [
                'weekday' => (int) $r->weekday,
                'opens_at_minute' => (int) $r->opens_at_minute,
                'closes_at_minute' => (int) $r->closes_at_minute,
            ])->all());
    }

    public function replaceSchedule(int $resourceId, array $windows): void
    {
        $this->db->transaction(function () use ($resourceId, $windows): void {
            $this->db->table('schedules')->where('resource_id', $resourceId)->delete();
            $this->db->table('schedules')->insert(array_map(
                fn (array $w): array => ['resource_id' => $resourceId, ...$w], $windows,
            ));
        });
    }

    public function upcomingClosures(?array $establishmentIds, DateTimeImmutable $now): array
    {
        return array_values($this->db->table('closures')
            ->when($establishmentIds !== null, fn (Builder $q) => $q->whereIn('establishment_id', $establishmentIds ?? []))
            ->where('ends_at', '>', $now->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s'))
            ->orderBy('starts_at')->get()
            ->map(fn (object $r): array => [
                'id' => (int) $r->id,
                'establishment_id' => (int) $r->establishment_id,
                'resource_id' => $r->resource_id === null ? null : (int) $r->resource_id,
                'starts_at' => $this->iso($r->starts_at),
                'ends_at' => $this->iso($r->ends_at),
                'reason' => $r->reason,
            ])->all());
    }

    public function addClosure(int $establishmentId, ?int $resourceId, DateTimeImmutable $from, DateTimeImmutable $to, ?string $reason): int
    {
        $utc = new DateTimeZone('UTC');

        return (int) $this->db->table('closures')->insertGetId([
            'establishment_id' => $establishmentId,
            'resource_id' => $resourceId,
            'starts_at' => $from->setTimezone($utc)->format('Y-m-d H:i:s'),
            'ends_at' => $to->setTimezone($utc)->format('Y-m-d H:i:s'),
            'reason' => $reason,
        ]);
    }

    public function closureEstablishment(int $closureId): ?int
    {
        $id = $this->db->table('closures')->where('id', $closureId)->value('establishment_id');

        return $id === null ? null : (int) $id;
    }

    public function deleteClosure(int $closureId): void
    {
        $this->db->table('closures')->where('id', $closureId)->delete();
    }

    private function iso(string $utc): string
    {
        return (new DateTimeImmutable($utc, new DateTimeZone('UTC')))->format(DATE_ATOM);
    }
}
