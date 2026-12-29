<?php

declare(strict_types=1);

namespace App\Modules\Notification\Infrastructure;

use App\Modules\Notification\Application\NotificationStore;
use Illuminate\Support\Facades\DB;

final class DatabaseNotificationStore implements NotificationStore
{
    public function registerDevice(string $userId, string $token, string $platform): void
    {
        // A device belongs to whoever signed in on it last.
        DB::table('device_tokens')->upsert(
            [['user_id' => $userId, 'token' => $token, 'platform' => $platform]], ['token'], ['user_id', 'platform']);
    }

    public function removeDevice(string $userId, string $token): void
    {
        DB::table('device_tokens')->where('user_id', $userId)->where('token', $token)->delete();
    }

    public function deviceTokens(string $userId): array
    {
        return array_values(DB::table('device_tokens')->where('user_id', $userId)->pluck('token')
            ->map(fn (mixed $t): string => (string) $t)->all());
    }

    public function forgetUser(string $userId): void
    {
        DB::table('device_tokens')->where('user_id', $userId)->delete();
        DB::table('notification_preferences')->where('user_id', $userId)->delete();
    }

    public function preferences(string $userId): array
    {
        $row = DB::table('notification_preferences')->where('user_id', $userId)->first();

        return ['push' => (bool) ($row->push ?? true), 'reminders' => (bool) ($row->reminders ?? true)];
    }

    public function savePreferences(string $userId, array $preferences): void
    {
        DB::table('notification_preferences')->updateOrInsert(['user_id' => $userId], $preferences);
    }

    public function template(string $key): ?array
    {
        $row = DB::table('notification_templates')->where('key', $key)->first();

        return $row === null ? null : ['subject' => (string) $row->subject, 'body' => (string) $row->body];
    }

    public function saveTemplate(string $key, string $subject, string $body): void
    {
        DB::table('notification_templates')->updateOrInsert(['key' => $key], ['subject' => $subject, 'body' => $body]);
    }

    public function resetTemplate(string $key): void
    {
        DB::table('notification_templates')->where('key', $key)->delete();
    }

    public function claimReminder(string $bookingId): bool
    {
        return DB::table('reminder_log')->insertOrIgnore(['booking_id' => $bookingId]) === 1;
    }
}
