<?php

use App\Modules\Availability\Domain\Occupancy;
use App\Modules\Availability\Domain\OpeningWindow;
use App\Modules\Availability\Domain\SlotGenerator;
use App\Modules\Shared\Domain\Period;

function localHours(string $date, int $opens = 9 * 60, int $closes = 11 * 60): array
{
    $timezone = new DateTimeZone('Europe/Paris');
    $weekday = (int) (new DateTimeImmutable($date))->format('N');
    $slots = (new SlotGenerator)->forDay($date, [new OpeningWindow($weekday, $opens, $closes)], 60, $timezone);

    return array_map(fn (Period $p) => [$p->start->setTimezone($timezone)->format('H:i'), $p->start->format('H:i')], $slots);
}

it('keeps the local opening hours across the daylight saving changes', function () {
    expect(localHours('2027-03-27'))->toBe([['09:00', '08:00'], ['10:00', '09:00']])
        ->and(localHours('2027-03-29'))->toBe([['09:00', '07:00'], ['10:00', '08:00']])
        ->and(localHours('2027-11-01'))->toBe([['09:00', '08:00'], ['10:00', '09:00']]);
});

it('offers no slot at a time that does not exist', function () {
    expect(array_column(localHours('2027-03-28', 60, 4 * 60), 0))->toBe(['01:00', '03:00']);
});

function span(string $from, string $to): Period
{
    return new Period(new DateTimeImmutable("2027-01-05 {$from} UTC"), new DateTimeImmutable("2027-01-05 {$to} UTC"));
}

it('treats periods that touch as free of each other', function () {
    expect(span('10:00', '11:00')->overlaps(span('11:00', '12:00')))->toBeFalse()
        ->and(span('10:00', '11:00')->overlaps(span('10:59', '12:00')))->toBeTrue();
});

it('does not add up bookings that follow each other', function () {
    $occupancies = [new Occupancy(span('10:00', '11:00'), 3), new Occupancy(span('11:00', '12:00'), 4)];

    expect(Occupancy::peak($occupancies, span('10:00', '12:00')))->toBe(4);
});
