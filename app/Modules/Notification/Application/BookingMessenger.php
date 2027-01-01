<?php

declare(strict_types=1);

namespace App\Modules\Notification\Application;

use App\Modules\Booking\Contracts\BookingDirectory;
use App\Modules\Booking\Contracts\BookingSummary;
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

        if ($booking === null) {
            return;
        }

        $recipient = $booking->clientId === null
            ? $this->guest($booking, $channelName)
            : $this->client($booking->clientId, $key, $channelName);

        // Manual entries without an account nor an e-mail have no one to notify.
        if ($recipient === null) {
            return;
        }

        $local = $booking->startsAt->setTimezone(new DateTimeZone($booking->timezone));
        $template = $this->templates->get($key);
        $body = $booking->guestLink === null
            ? $template['body']
            : $template['body']."\n\nSuivre ou annuler votre réservation : {link}";
        $message = Message::render($template['subject'], $body, [
            'name' => $recipient->name,
            'number' => $booking->number,
            'resource' => $booking->resourceName,
            'date' => $local->format('d/m/Y'),
            'time' => $local->format('H:i'),
            'reason' => $reason ?? '',
            'link' => $booking->guestLink ?? '',
        ], ['booking_id' => (string) $booking->id]);

        foreach ($this->channels as $channel) {
            if ($channel->name() === $channelName) {
                $channel->send($recipient, $message);
            }
        }
    }

    private function client(string $clientId, string $key, string $channelName): ?Recipient
    {
        $contact = $this->users->contact($clientId);
        $preferences = $this->store->preferences($clientId);

        if ($contact === null
            || ($channelName === 'push' && ! $preferences['push'])
            || ($key === 'reminder' && ! $preferences['reminders'])) {
            return null;
        }

        return new Recipient($contact->userId, $contact->name, $contact->email, $this->store->deviceTokens($contact->userId));
    }

    /** A customer without an account can only be reached by e-mail. */
    private function guest(BookingSummary $booking, string $channelName): ?Recipient
    {
        return $booking->guestEmail === null || $channelName !== 'mail'
            ? null
            : new Recipient('', (string) $booking->guestName, $booking->guestEmail);
    }
}
