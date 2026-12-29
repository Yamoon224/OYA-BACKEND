<?php

declare(strict_types=1);

namespace App\Modules\Reporting\Application;

use App\Modules\Availability\Contracts\OpeningHours;
use DateTimeImmutable;
use DateTimeZone;

/** BO-11. */
final class OccupancyReport
{
    public function __construct(
        private readonly ReportingStore $store,
        private readonly OpeningHours $hours,
    ) {}

    /**
     * @param  list<string>|null  $establishmentIds
     * @return list<array<string, mixed>>
     */
    public function handle(string $fromDate, string $toDate, ?array $establishmentIds): array
    {
        $utc = new DateTimeZone('UTC');
        $rows = $this->store->totals(
            (new DateTimeImmutable($fromDate, $utc))->format('Y-m-d H:i:s'),
            (new DateTimeImmutable($toDate, $utc))->modify('+1 day')->format('Y-m-d H:i:s'),
            $establishmentIds,
        );

        return array_map(function (array $row) use ($fromDate, $toDate): array {
            $open = $this->hours->openMinutes($row['resource_id'], $fromDate, $toDate);

            return [
                ...$row,
                'open_minutes' => $open,
                // No schedule (day based resources): no meaningful rate.
                'occupancy_rate' => $open === 0 ? null : round(min(1, $row['booked_minutes'] / $open), 4),
            ];
        }, $rows);
    }

    /** @param list<array<string, mixed>> $rows */
    public function csv(array $rows): string
    {
        $columns = ['resource_name', 'bookings', 'cancelled', 'no_show', 'booked_minutes', 'open_minutes', 'occupancy_rate', 'revenue', 'currency'];
        $lines = [implode(';', $columns)];

        foreach ($rows as $row) {
            $lines[] = implode(';', array_map(function (string $column) use ($row): string {
                $value = (string) ($row[$column] ?? '');
                // A spreadsheet would execute a cell starting with these characters.
                $value = preg_match('/^[=+\-@\t\r]/', $value) ? "'{$value}" : $value;

                return '"'.str_replace('"', '""', $value).'"';
            }, $columns));
        }

        return "\xEF\xBB\xBF".implode("\r\n", $lines)."\r\n";
    }
}
