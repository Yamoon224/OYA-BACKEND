<?php

declare(strict_types=1);

namespace App\Modules\Availability\Infrastructure;

use App\Modules\Availability\Application\AvailabilityStore;
use App\Modules\Availability\Domain\Occupancy;
use App\Modules\Availability\Domain\OpeningWindow;
use App\Modules\Shared\Domain\Period;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Str;
use LogicException;

final class DatabaseAvailabilityStore implements AvailabilityStore
{
    private const FORMAT = 'Y-m-d H:i:s';

    public function __construct(private readonly ConnectionInterface $db) {}

    public function lock(string $resourceId): void
    {
        if ($this->db->transactionLevel() === 0) {
            throw new LogicException('A resource can only be locked inside a transaction.');
        }

        // INSERT ... ON DUPLICATE KEY UPDATE takes an exclusive row lock straight away, held until
        // commit. INSERT IGNORE followed by SELECT FOR UPDATE would deadlock under concurrency.
        $this->db->table('resource_locks')->upsert(
            [['resource_id' => $resourceId]],
            ['resource_id'],
            ['resource_id'],
        );
    }

    public function openingWindows(string $resourceId): array
    {
        return array_values($this->db->table('schedules')
            ->where('resource_id', $resourceId)
            ->get()
            ->map(fn (object $row): OpeningWindow => new OpeningWindow(
                (int) $row->weekday,
                (int) $row->opens_at_minute,
                (int) $row->closes_at_minute,
            ))
            ->all());
    }

    public function closures(string $resourceId, string $establishmentId, Period $window): array
    {
        return array_values($this->db->table('closures')
            ->where('establishment_id', $establishmentId)
            ->where(fn (Builder $q) => $q->whereNull('resource_id')->orWhere('resource_id', $resourceId))
            ->where('starts_at', '<', $this->sql($window->end))
            ->where('ends_at', '>', $this->sql($window->start))
            ->get()
            ->map(fn (object $row): Period => new Period($this->date($row->starts_at), $this->date($row->ends_at)))
            ->all());
    }

    public function releaseExpired(string $resourceId, DateTimeImmutable $now): void
    {
        $this->db->table('allocations')
            ->where('resource_id', $resourceId)
            ->whereNull('released_at')
            ->where('expires_at', '<=', $this->sql($now))
            ->update(['released_at' => $this->sql($now)]);
    }

    public function occupancies(string $resourceId, Period $window, DateTimeImmutable $now, bool $forUpdate): array
    {
        $query = $this->db->table('allocations')
            ->where('resource_id', $resourceId)
            ->whereNull('released_at')
            ->where(fn (Builder $q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', $this->sql($now)))
            ->where('starts_at', '<', $this->sql($window->end))
            ->where('ends_at', '>', $this->sql($window->start));

        if ($forUpdate) {
            $query->lockForUpdate();
        }

        return array_values($query->get()
            ->map(fn (object $row): Occupancy => new Occupancy(
                new Period($this->date($row->starts_at), $this->date($row->ends_at)),
                (int) $row->quantity,
            ))
            ->all());
    }

    public function insert(string $resourceId, Period $period, int $quantity, bool $exclusive, ?DateTimeImmutable $expiresAt): string
    {
        $id = (string) Str::uuid7();
        $this->db->table('allocations')->insert([
            'id' => $id,
            'resource_id' => $resourceId,
            'starts_at' => $this->sql($period->start),
            'ends_at' => $this->sql($period->end),
            'quantity' => $quantity,
            'is_exclusive' => $exclusive,
            'expires_at' => $expiresAt === null ? null : $this->sql($expiresAt),
        ]);

        return $id;
    }

    public function clearExpiry(string $allocationId): void
    {
        $this->db->table('allocations')->where('id', $allocationId)->update(['expires_at' => null]);
    }

    public function release(string $allocationId, DateTimeImmutable $now): void
    {
        $this->db->table('allocations')
            ->where('id', $allocationId)
            ->whereNull('released_at')
            ->update(['released_at' => $this->sql($now)]);
    }

    private function sql(DateTimeImmutable $date): string
    {
        return $date->setTimezone(new DateTimeZone('UTC'))->format(self::FORMAT);
    }

    private function date(string $value): DateTimeImmutable
    {
        return new DateTimeImmutable($value, new DateTimeZone('UTC'));
    }
}
