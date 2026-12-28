<?php

declare(strict_types=1);

namespace App\Modules\Notification\Infrastructure;

use App\Modules\Notification\Application\NotificationStore;
use App\Modules\Notification\Domain\Message;
use App\Modules\Notification\Domain\NotificationChannel;
use App\Modules\Notification\Domain\Recipient;
use Illuminate\Contracts\Cache\Repository as Cache;
use Illuminate\Http\Client\Factory as Http;
use RuntimeException;

/** Firebase Cloud Messaging, HTTP v1. Does nothing until a service account is configured. */
final class PushChannel implements NotificationChannel
{
    private const SCOPE = 'https://www.googleapis.com/auth/firebase.messaging';

    public function __construct(
        private readonly Http $http,
        private readonly Cache $cache,
        private readonly NotificationStore $store,
        private readonly ?string $credentialsPath,
    ) {}

    public function name(): string
    {
        return 'push';
    }

    public function send(Recipient $recipient, Message $message): void
    {
        if ($recipient->pushTokens === [] || $this->credentialsPath === null || ! is_file($this->credentialsPath)) {
            return;
        }

        /** @var array{project_id: string, client_email: string, private_key: string, token_uri: string} $account */
        $account = json_decode((string) file_get_contents($this->credentialsPath), true, flags: JSON_THROW_ON_ERROR);
        $accessToken = $this->accessToken($account);

        foreach ($recipient->pushTokens as $token) {
            $response = $this->http->withToken($accessToken)->timeout(10)->post(
                "https://fcm.googleapis.com/v1/projects/{$account['project_id']}/messages:send",
                ['message' => [
                    'token' => $token,
                    'notification' => ['title' => $message->subject, 'body' => $message->body],
                    'data' => $message->data,
                ]],
            );

            // The app was removed from this device.
            if ($response->status() === 404) {
                $this->store->removeDevice($recipient->userId, $token);

                continue;
            }

            $response->throw();
        }
    }

    /** @param array{client_email: string, private_key: string, token_uri: string} $account */
    private function accessToken(array $account): string
    {
        return $this->cache->remember('fcm-access-token', 3300, function () use ($account): string {
            $encode = fn (string $data): string => rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
            $now = time();
            $unsigned = $encode((string) json_encode(['alg' => 'RS256', 'typ' => 'JWT'])).'.'.$encode((string) json_encode([
                'iss' => $account['client_email'], 'scope' => self::SCOPE, 'aud' => $account['token_uri'],
                'iat' => $now, 'exp' => $now + 3600,
            ]));

            if (! openssl_sign($unsigned, $signature, $account['private_key'], OPENSSL_ALGO_SHA256)) {
                throw new RuntimeException('Invalid Firebase private key.');
            }

            return (string) $this->http->asForm()->post($account['token_uri'], [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion' => $unsigned.'.'.$encode($signature),
            ])->throw()->json('access_token');
        });
    }
}
