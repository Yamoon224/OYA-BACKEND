<?php

declare(strict_types=1);

namespace App\Modules\Identity\Presentation;

use App\Modules\Identity\Application\Accounts;
use App\Modules\Identity\Application\DeleteAccount;
use App\Modules\Identity\Application\ExportPersonalData;
use App\Modules\Identity\Application\TwoFactor;
use App\Modules\Identity\Contracts\CurrentActor;
use App\Modules\Shared\Domain\DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;

final class ProfileController
{
    public function __construct(
        private readonly CurrentActor $actor,
        private readonly Accounts $accounts,
    ) {}

    public function show(): JsonResponse
    {
        $account = $this->accounts->find($this->actor->get()->userId) ?? throw DomainException::notFound();

        return new JsonResponse(['user' => $account->toArray()]);
    }

    public function update(Request $request): JsonResponse
    {
        /** @var array{name?: string, phone?: string|null, marketing_consent?: bool} $data */
        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:30'],
            'marketing_consent' => ['boolean'],
        ]);

        return new JsonResponse(['user' => $this->accounts->updateProfile($this->actor->get()->userId, $data)->toArray()]);
    }

    public function password(Request $request): Response
    {
        /** @var array{current_password: string, password: string} $data */
        $data = $request->validate([
            'current_password' => ['required', 'string', 'max:200'],
            'password' => ['required', 'string', 'max:200', Password::defaults()],
        ]);
        $userId = $this->actor->get()->userId;

        if (! $this->accounts->checkPassword($userId, $data['current_password'])) {
            throw new DomainException('invalid_password');
        }

        $this->accounts->changePassword($userId, $data['password']);

        return response()->noContent();
    }

    public function resendVerification(): Response
    {
        $this->accounts->sendVerification($this->actor->get()->userId);

        return response()->noContent();
    }

    public function export(ExportPersonalData $export): JsonResponse
    {
        return new JsonResponse(
            $export->handle($this->actor->get()->userId),
            headers: ['Content-Disposition' => 'attachment; filename="mes-donnees.json"'],
        );
    }

    public function destroy(Request $request, DeleteAccount $delete): Response
    {
        /** @var array{password: string} $data */
        $data = $request->validate(['password' => ['required', 'string', 'max:200']]);
        $delete->handle($this->actor->get()->userId, $data['password']);

        if ($request->hasSession()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
        }

        return response()->noContent();
    }

    public function setupTwoFactor(TwoFactor $twoFactor): JsonResponse
    {
        $actor = $this->actor->get();

        if (! $actor->isStaff()) {
            throw DomainException::forbidden();
        }

        return new JsonResponse($twoFactor->setup($actor->userId));
    }

    public function confirmTwoFactor(Request $request, TwoFactor $twoFactor): JsonResponse
    {
        /** @var array{code: string} $data */
        $data = $request->validate(['code' => ['required', 'string', 'max:20']]);
        $codes = $twoFactor->confirm($this->actor->get()->userId, $data['code'])
            ?? throw new DomainException('invalid_two_factor_code');

        return new JsonResponse(['recovery_codes' => $codes]);
    }
}
