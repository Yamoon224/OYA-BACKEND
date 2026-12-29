<?php

declare(strict_types=1);

namespace App\Modules\Notification\Infrastructure;

use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;

/** BO-01. Carries no personal data: the screen reloads the list through the API. */
final class BackofficeAlert implements ShouldBroadcast
{
    public function __construct(
        public readonly string $establishmentId,
        public readonly string $type,
        public readonly string $bookingId,
        public readonly string $number,
    ) {}

    public function broadcastOn(): PrivateChannel
    {
        return new PrivateChannel("establishments.{$this->establishmentId}");
    }

    public function broadcastAs(): string
    {
        return 'booking.alert';
    }
}
