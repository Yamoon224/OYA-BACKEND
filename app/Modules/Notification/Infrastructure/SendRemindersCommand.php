<?php

declare(strict_types=1);

namespace App\Modules\Notification\Infrastructure;

use App\Modules\Booking\Contracts\BookingDirectory;
use App\Modules\Notification\Application\BookingMessenger;
use App\Modules\Notification\Application\NotificationStore;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;

/** CL-10, run every hour. */
final class SendRemindersCommand extends Command
{
    protected $signature = 'bookings:remind';

    protected $description = 'Remind clients of bookings starting in the next 24 hours';

    public function handle(BookingDirectory $bookings, NotificationStore $store, BookingMessenger $messenger): int
    {
        $now = CarbonImmutable::now();
        $sent = 0;

        foreach ($bookings->confirmedStartingBetween($now, $now->addDay()) as $booking) {
            if (($booking->clientId === null && $booking->guestEmail === null) || ! $store->claimReminder($booking->id)) {
                continue;
            }

            foreach ($messenger->channelNames() as $channel) {
                SendBookingNotification::dispatch($booking->id, 'reminder', $channel);
            }

            $sent++;
        }

        $this->info("{$sent} reminder(s) queued.");

        return self::SUCCESS;
    }
}
