<?php

declare(strict_types=1);

namespace App\Modules\Notification\Application;

use App\Modules\Booking\Contracts\BookingDirectory;
use App\Modules\Identity\Contracts\UserDirectory;
use App\Modules\Notification\Domain\Message;
use App\Modules\Notification\Domain\NotificationChannel;
use App\Modules\Notification\Domain\Recipient;
use DateTimeZone;

/** Builds the message about a booking for its client and hands it to one channel. */
final class BookingMessenger
{
    /** @param iterable<NotificationChannel> $channels */
    public function __construct(
        private readonly BookingDirectory $bookings,
        private readonly UserDirectory $users,
        private readonly NotificationStore $store,
        private readonly Templates $templates,
        private readonly iterable $channels,
    ) {}

    /** @return list<string> */
    public function channelNames(): array
    {
        $names = [];

        foreach ($this->channels as $channel) {
            $names[] = $channel->name();
        }

        return $names;
    }

    public function send(string $bookingId, string $key, string $channelName, ?string $reason = null): void
    {
        $booking = $this->bookings->summary($bookingId);

        // Manual entries without an account have no one to notify.
        if ($booking === null || $booking->clientId === null) {
            return;
        }

        $contact = $this->users->contact($booking->clientId);
        $preferences = $this->store->preferences($booking->clientId);

        if ($contact === null
            || ($channelName === 'push' && ! $preferences['push'])
            || ($key === 'reminder' && ! $preferences['reminders'])) {
            return;
        }

        $local = $booking->startsAt->setTimezone(new DateTimeZone($booking->timezone));
        $template = $this->templates->get($key);
        $message = Message::render($template['subject'], $template['body'], [
            'name' => $contact->name,
            'number' => $booking->number,
            'resource' => $booking->resourceName,
            'date' => $local->format('d/m/Y'),
            'time' => $local->format('H:i'),
            'reason' => $reason ?? '',
        ], ['booking_id' => (string) $booking->id]);

        $recipient = new Recipient($contact->userId, $contact->name, $contact->email, $this->store->deviceTokens($contact->userId));

        foreach ($this->channels as $channel) {
            if ($channel->name() === $channelName) {
                $channel->send($recipient, $message);
            }
        }
    }
}
