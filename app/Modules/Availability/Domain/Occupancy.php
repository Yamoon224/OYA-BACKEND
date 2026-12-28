<?php

declare(strict_types=1);

namespace App\Modules\Availability\Domain;

use App\Modules\Shared\Domain\Period;

final readonly class Occupancy
{
    public function __construct(
        public Period $period,
        public int $quantity,
    ) {}

    /**
     * Highest total quantity occupied at any instant of the window. Summing every overlapping
     * booking would be wrong: two bookings that follow each other never add up.
     *
     * @param  list<self>  $occupancies
     */
    public static function peak(array $occupancies, Period $window): int
    {
        $peak = 0;
        $overlapping = array_filter($occupancies, fn (self $o): bool => $o->period->overlaps($window));

        foreach ($overlapping as $candidate) {
            $instant = max($candidate->period->start, $window->start);
            $total = 0;

            foreach ($overlapping as $other) {
                if ($other->period->start <= $instant && $instant < $other->period->end) {
                    $total += $other->quantity;
                }
            }

            $peak = max($peak, $total);
        }

        return $peak;
    }
}
