<?php

declare(strict_types=1);

namespace App\Modules\Notification\Application;

/** Texts live in lang/, administrators can override them without a deployment. */
final class Templates
{
    public const KEYS = ['pending', 'confirmed', 'rejected', 'cancelled', 'expired', 'rescheduled', 'reminder'];

    public function __construct(private readonly NotificationStore $store) {}

    /** @return array{key: string, subject: string, body: string, customized: bool} */
    public function get(string $key): array
    {
        $custom = $this->store->template($key);

        return [
            'key' => $key,
            'subject' => $custom['subject'] ?? (string) trans("notifications.{$key}.subject"),
            'body' => $custom['body'] ?? (string) trans("notifications.{$key}.body"),
            'customized' => $custom !== null,
        ];
    }
}
