<?php

declare(strict_types=1);

namespace App\Modules\Notification\Application;

interface NotificationStore
{
    public function registerDevice(string $userId, string $token, string $platform): void;

    public function removeDevice(string $userId, string $token): void;

    /** @return list<string> */
    public function deviceTokens(string $userId): array;

    public function forgetUser(string $userId): void;

    /** @return array{push: bool, reminders: bool} */
    public function preferences(string $userId): array;

    /** @param array{push: bool, reminders: bool} $preferences */
    public function savePreferences(string $userId, array $preferences): void;

    /** @return array{subject: string, body: string}|null customised text (BO-13) */
    public function template(string $key): ?array;

    public function saveTemplate(string $key, string $subject, string $body): void;

    public function resetTemplate(string $key): void;

    /** False when this booking has already been reminded. */
    public function claimReminder(string $bookingId): bool;
}
