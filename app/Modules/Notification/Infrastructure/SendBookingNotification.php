<?php

declare(strict_types=1);

namespace App\Modules\Notification\Infrastructure;

use App\Modules\Notification\Application\BookingMessenger;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;

/** One job per channel: an e-mail outage is retried without sending the push twice. */
final class SendBookingNotification implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;

    public int $tries = 6;

    public function __construct(
        public readonly string $bookingId,
        public readonly string $template,
        public readonly string $channel,
        public readonly ?string $reason = null,
    ) {}

    /** @return list<int> seconds */
    public function backoff(): array
    {
        return [30, 120, 600, 1800, 7200];
    }

    public function handle(BookingMessenger $messenger): void
    {
        $messenger->send($this->bookingId, $this->template, $this->channel, $this->reason);
    }
}
