<?php

declare(strict_types=1);

namespace App\Modules\Notification\Presentation;

use App\Modules\Identity\Contracts\CurrentActor;
use App\Modules\Notification\Application\NotificationStore;
use App\Modules\Notification\Application\Templates;
use App\Modules\Shared\Domain\DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

final class NotificationController
{
    public function __construct(
        private readonly NotificationStore $store,
        private readonly CurrentActor $actor,
    ) {}

    public function registerDevice(Request $request): Response
    {
        /** @var array{token: string, platform: string} $data */
        $data = $request->validate([
            'token' => ['required', 'string', 'max:512'],
            'platform' => ['required', Rule::in(['android', 'ios'])],
        ]);
        $this->store->registerDevice($this->actor->get()->userId, $data['token'], $data['platform']);

        return response()->noContent();
    }

    public function removeDevice(Request $request): Response
    {
        /** @var array{token: string} $data */
        $data = $request->validate(['token' => ['required', 'string', 'max:512']]);
        $this->store->removeDevice($this->actor->get()->userId, $data['token']);

        return response()->noContent();
    }

    public function preferences(): JsonResponse
    {
        return new JsonResponse(['data' => $this->store->preferences($this->actor->get()->userId)]);
    }

    public function savePreferences(Request $request): JsonResponse
    {
        $data = $request->validate(['push' => ['required', 'boolean'], 'reminders' => ['required', 'boolean']]);
        $this->store->savePreferences($this->actor->get()->userId, ['push' => (bool) $data['push'], 'reminders' => (bool) $data['reminders']]);

        return $this->preferences();
    }

    public function templates(Templates $templates): JsonResponse
    {
        return new JsonResponse(['data' => array_map($templates->get(...), Templates::KEYS)]);
    }

    public function saveTemplate(Request $request, Templates $templates, string $key): JsonResponse
    {
        $this->assertKnown($key);
        /** @var array{subject: string, body: string} $data */
        $data = $request->validate([
            'subject' => ['required', 'string', 'max:200'],
            'body' => ['required', 'string', 'max:5000'],
        ]);
        $this->store->saveTemplate($key, $data['subject'], $data['body']);

        return new JsonResponse(['data' => $templates->get($key)]);
    }

    public function resetTemplate(string $key): Response
    {
        $this->assertKnown($key);
        $this->store->resetTemplate($key);

        return response()->noContent();
    }

    private function assertKnown(string $key): void
    {
        if (! in_array($key, Templates::KEYS, true)) {
            throw DomainException::notFound();
        }
    }
}
