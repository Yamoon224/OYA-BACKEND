<?php

declare(strict_types=1);

namespace App\Modules\Notification\Application;

interface NotificationStore
{
    public function registerDevice(int $userId, string $token, string $platform): void;

    public function removeDevice(int $userId, string $token): void;

    /** @return list<string> */
    public function deviceTokens(int $userId): array;

    public function forgetUser(int $userId): void;

    /** @return array{push: bool, reminders: bool} */
    public function preferences(int $userId): array;

    /** @param array{push: bool, reminders: bool} $preferences */
    public function savePreferences(int $userId, array $preferences): void;

    /** @return array{subject: string, body: string}|null customised text (BO-13) */
    public function template(string $key): ?array;

    public function saveTemplate(string $key, string $subject, string $body): void;

    public function resetTemplate(string $key): void;

    /** False when this booking has already been reminded. */
    public function claimReminder(int $bookingId): bool;
}
