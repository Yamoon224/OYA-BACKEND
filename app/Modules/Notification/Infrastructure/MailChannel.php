<?php

declare(strict_types=1);

namespace App\Modules\Notification\Infrastructure;

use App\Modules\Notification\Domain\Message;
use App\Modules\Notification\Domain\NotificationChannel;
use App\Modules\Notification\Domain\Recipient;
use Illuminate\Contracts\Mail\Mailer;
use Illuminate\Mail\Message as MailMessage;

final class MailChannel implements NotificationChannel
{
    public function __construct(private readonly Mailer $mailer) {}

    public function name(): string
    {
        return 'mail';
    }

    public function send(Recipient $recipient, Message $message): void
    {
        $this->mailer->raw($message->body, function (MailMessage $mail) use ($recipient, $message): void {
            $mail->to($recipient->email, $recipient->name)->subject($message->subject);
        });
    }
}
