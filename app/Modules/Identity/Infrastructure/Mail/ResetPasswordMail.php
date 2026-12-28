<?php

declare(strict_types=1);

namespace App\Modules\Identity\Infrastructure\Mail;

use App\Modules\Identity\Contracts\Role;
use App\Modules\Identity\Infrastructure\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

final class ResetPasswordMail extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    public function __construct(private readonly string $token) {}

    /** @return list<string> */
    public function via(User $user): array
    {
        return ['mail'];
    }

    public function toMail(User $user): MailMessage
    {
        $base = $user->role === Role::Client ? config('app.web_url') : config('app.backoffice_url');
        $url = rtrim((string) $base, '/').'/reinitialiser?'.http_build_query(['token' => $this->token, 'email' => $user->email]);

        return (new MailMessage)
            ->subject(trans('mail.reset.subject'))
            ->greeting(trans('mail.greeting', ['name' => $user->name]))
            ->line(trans('mail.reset.line'))
            ->action(trans('mail.reset.action'), $url)
            ->salutation(trans('mail.salutation'));
    }
}
