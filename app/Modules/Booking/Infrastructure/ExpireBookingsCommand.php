<?php

declare(strict_types=1);

namespace App\Modules\Booking\Infrastructure;

use App\Modules\Booking\Application\ExpireBookings;
use Illuminate\Console\Command;

final class ExpireBookingsCommand extends Command
{
    protected $signature = 'bookings:expire';

    protected $description = 'Expire unanswered pending bookings and free their slots';

    public function handle(ExpireBookings $expire): int
    {
        $this->info("{$expire->handle()} booking(s) expired.");

        return self::SUCCESS;
    }
}
