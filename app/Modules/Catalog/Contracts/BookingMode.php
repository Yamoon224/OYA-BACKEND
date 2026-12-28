<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Contracts;

enum BookingMode: string
{
    /** A start time and a fixed duration (meeting, table, court). */
    case Slot = 'slot';

    /** A start date and an end date (room, vehicle, hall by the day). */
    case Period = 'period';
}
