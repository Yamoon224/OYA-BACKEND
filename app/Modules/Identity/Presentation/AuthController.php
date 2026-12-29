<?php

declare(strict_types=1);

namespace App\Modules\Identity\Presentation;

use App\Modules\Identity\Application\Account;
use App\Modules\Identity\Application\Accounts;
use App\Modules\Identity\Application\RegisterClient;
use App\Modules\Identity\Application\VerifyCredentials;
use App\Modules\Shared\Domain\DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;

/**
 * Web and backoffice get an HttpOnly session cookie, mobile gets a revocable token.
 */
final class AuthController
{
    public function __construct(private readonly Accounts $accounts) {}

    public function register(Request $request, RegisterClient $register): JsonResponse
    {
        /** @var array{name: string, email: string, password: string, phone?: string|null, marketing_consent?: bool} $data */
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['required', 'string', 'max:200', Password::defaults()],
            'marketing_consent' => ['boolean'],
        ]);

        $account = $register->handle($data['name'], $data['email'], $data['password'], $data['phone'] ?? null, (bool) ($data['marketing_consent'] ?? false));

        return $this->authenticated($request, $account, 201);
    }

    public function login(Request $request, VerifyCredentials $verify): JsonResponse
    {
        /** @var array{email: string, password: string, code?: string|null} $data */
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'max:200'],
            'code' => ['nullable', 'string', 'max:20'],
        ]);

        return $this->authenticated($request, $verify->handle($data['email'], $data['password'], $data['code'] ?? null));
    }

    public function logout(Request $request): Response
    {
        if (! $this->accounts->revokeCurrentToken()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return response()->noContent();
    }

    public function forgotPassword(Request $request): Response
    {
        /** @var array{email: string} $data */
        $data = $request->validate(['email' => ['required', 'email']]);
        $this->accounts->sendResetLink($data['email']);

        return response()->noContent();
    }

    public function resetPassword(Request $request): Response
    {
        /** @var array{email: string, token: string, password: string} $data */
        $data = $request->validate([
            'email' => ['required', 'email'],
            'token' => ['required', 'string'],
            'password' => ['required', 'string', 'max:200', Password::defaults()],
        ]);

        if (! $this->accounts->resetPassword($data['email'], $data['token'], $data['password'])) {
            throw new DomainException('invalid_reset_token');
        }

        return response()->noContent();
    }

    /** Opened from the e-mail: the signature is the proof, no session is needed. */
    public function verifyEmail(string $id, string $hash): RedirectResponse
    {
        $ok = $this->accounts->markVerified($id, $hash);

        return redirect()->away(rtrim((string) config('app.web_url'), '/').'/email-verifie?ok='.($ok ? '1' : '0'));
    }

    private function authenticated(Request $request, Account $account, int $status = 200): JsonResponse
    {
        $body = ['user' => $account->toArray()];

        if ($request->hasSession()) {
            Auth::guard('web')->loginUsingId($account->id);
            $request->session()->regenerate();
            $request->session()->forget('backoffice_seen_at');
        } else {
            $body['token'] = $this->accounts->issueToken($account->id);
        }

        return new JsonResponse($body, $status);
    }
}
