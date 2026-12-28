<?php

declare(strict_types=1);

namespace App\Modules\Notification\Domain;

/**
 * Contract shared by every channel (checked by the same test suite): sending to a recipient
 * the channel cannot reach does nothing, a delivery failure throws so that the job is retried.
 */
interface NotificationChannel
{
    public function name(): string;

    public function send(Recipient $recipient, Message $message): void;
}
