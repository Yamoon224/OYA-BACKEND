<?php

declare(strict_types=1);

namespace App\Modules\Identity\Infrastructure\Mail;

use App\Modules\Identity\Infrastructure\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\URL;

/** Queued, so that a mail outage never blocks registration. */
final class VerifyEmailMail extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    /** @return list<string> */
    public function via(User $user): array
    {
        return ['mail'];
    }

    public function toMail(User $user): MailMessage
    {
        $url = URL::temporarySignedRoute('verification.verify', now()->addDay(), [
            'id' => $user->id,
            'hash' => sha1($user->email),
        ]);

        return (new MailMessage)
            ->subject(trans('mail.verify.subject'))
            ->greeting(trans('mail.greeting', ['name' => $user->name]))
            ->line(trans('mail.verify.line'))
            ->action(trans('mail.verify.action'), $url)
            ->salutation(trans('mail.salutation'));
    }
}
