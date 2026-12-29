<?php

declare(strict_types=1);

namespace App\Modules\Notification\Infrastructure;

use App\Modules\Booking\Contracts\BookingCreated;
use App\Modules\Booking\Contracts\BookingDirectory;
use App\Modules\Booking\Contracts\BookingRescheduled;
use App\Modules\Booking\Contracts\BookingStatus;
use App\Modules\Booking\Contracts\BookingStatusChanged;
use App\Modules\Identity\Contracts\AccountDeleting;
use App\Modules\Notification\Application\BookingMessenger;
use App\Modules\Notification\Application\NotificationStore;
use Illuminate\Contracts\Events\Dispatcher;
use Throwable;

/**
 * Reacts after the booking is committed. A failure here must never turn a saved booking into
 * an error for the client, so it is reported and swallowed.
 */
final class NotificationListener
{
    public function subscribe(Dispatcher $events): void
    {
        $events->listen(BookingCreated::class, fn (BookingCreated $e) => $this->safely(function () use ($e): void {
            $this->notify($e->bookingId, $e->status === BookingStatus::Pending ? 'pending' : 'confirmed');
            $this->alert($e->bookingId, 'created');
        }));
        $events->listen(BookingStatusChanged::class, fn (BookingStatusChanged $e) => $this->safely(function () use ($e): void {
            if (in_array($e->to, [BookingStatus::Confirmed, BookingStatus::Rejected, BookingStatus::Cancelled, BookingStatus::Expired], true)) {
                $this->notify($e->bookingId, $e->to->value, $e->reason === 'account_deleted' ? null : $e->reason);
            }
            $this->alert($e->bookingId, $e->to->value);
        }));
        $events->listen(BookingRescheduled::class, fn (BookingRescheduled $e) => $this->safely(function () use ($e): void {
            $this->notify($e->bookingId, 'rescheduled');
            $this->alert($e->bookingId, 'rescheduled');
        }));
        $events->listen(AccountDeleting::class, fn (AccountDeleting $e) => app(NotificationStore::class)->forgetUser($e->userId));
    }

    private function notify(string $bookingId, string $template, ?string $reason = null): void
    {
        foreach (app(BookingMessenger::class)->channelNames() as $channel) {
            $this->safely(fn () => SendBookingNotification::dispatch($bookingId, $template, $channel, $reason));
        }
    }

    private function alert(string $bookingId, string $type): void
    {
        $booking = app(BookingDirectory::class)->summary($bookingId);

        if ($booking !== null) {
            $this->safely(fn () => event(new BackofficeAlert($booking->establishmentId, $type, $booking->id, $booking->number)));
        }
    }

    private function safely(callable $work): void
    {
        try {
            $work();
        } catch (Throwable $error) {
            report($error);
        }
    }
}
