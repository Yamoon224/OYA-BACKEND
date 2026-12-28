<?php

declare(strict_types=1);

namespace App\Modules\Availability\Domain;

use App\Modules\Shared\Domain\Period;
use DateTimeImmutable;
use DateTimeZone;

/**
 * Turns local opening hours into UTC slots. Wall-clock times are resolved day by day,
 * so a daylight saving change never shifts the displayed hours.
 */
final class SlotGenerator
{
    /**
     * @param  string  $date  local date, Y-m-d
     * @param  list<OpeningWindow>  $windows
     * @return list<Period>
     */
    public function forDay(string $date, array $windows, int $durationMinutes, DateTimeZone $timezone): array
    {
        $weekday = (int) (new DateTimeImmutable($date, $timezone))->format('N');
        $slots = [];

        foreach ($windows as $window) {
            if ($window->weekday !== $weekday || $durationMinutes < 1) {
                continue;
            }

            for ($minute = $window->opensAtMinute; $minute + $durationMinutes <= $window->closesAtMinute; $minute += $durationMinutes) {
                $wallClock = sprintf('%02d:%02d', intdiv($minute, 60), $minute % 60);
                $start = new DateTimeImmutable("{$date} {$wallClock}", $timezone);

                // A time skipped by the spring change does not exist: no slot for it.
                if ($start->format('H:i') !== $wallClock) {
                    continue;
                }

                $startUtc = $start->setTimezone(new DateTimeZone('UTC'));
                $slots[] = new Period($startUtc, $startUtc->modify("+{$durationMinutes} minutes"));
            }
        }

        usort($slots, fn (Period $a, Period $b): int => $a->start <=> $b->start);

        return $slots;
    }
}
