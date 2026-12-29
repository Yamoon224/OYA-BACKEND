<?php

declare(strict_types=1);

namespace App\Modules\Identity\Infrastructure;

use App\Modules\Identity\Application\TwoFactor;
use App\Modules\Identity\Infrastructure\Models\User;
use App\Modules\Shared\Domain\DomainException;
use Illuminate\Support\Str;
use PragmaRX\Google2FA\Google2FA;

final class TotpTwoFactor implements TwoFactor
{
    public function __construct(private readonly Google2FA $totp) {}

    public function setup(string $userId): array
    {
        $user = User::query()->findOrFail($userId);

        if ($user->two_factor_confirmed_at !== null) {
            throw new DomainException('two_factor_already_enabled', 409);
        }

        $secret = $this->totp->generateSecretKey(32);
        $user->two_factor_secret = $secret;
        $user->save();

        return [
            'secret' => $secret,
            'otpauth_url' => $this->totp->getQRCodeUrl((string) config('app.name'), $user->email, $secret),
        ];
    }

    public function confirm(string $userId, string $code): ?array
    {
        $user = User::query()->findOrFail($userId);

        if ($user->two_factor_secret === null || $user->two_factor_confirmed_at !== null || ! $this->checkTotp($user, $code)) {
            return null;
        }

        $codes = array_map(fn (): string => Str::lower(Str::random(10)), range(1, 8));
        $user->two_factor_recovery_codes = array_map(fn (string $c): string => hash('sha256', $c), $codes);
        $user->two_factor_confirmed_at = now();
        $user->save();

        return $codes;
    }

    public function verify(string $userId, string $code): bool
    {
        $user = User::query()->findOrFail($userId);

        if ($this->checkTotp($user, $code)) {
            $user->save();

            return true;
        }

        $remaining = $user->two_factor_recovery_codes ?? [];
        $index = array_search(hash('sha256', $code), $remaining, true);

        if ($index === false) {
            return false;
        }

        unset($remaining[$index]);
        $user->two_factor_recovery_codes = array_values($remaining);
        $user->save();

        return true;
    }

    /** A code already used cannot be replayed. */
    private function checkTotp(User $user, string $code): bool
    {
        if ($user->two_factor_secret === null || ! preg_match('/^\d{6}$/', $code)) {
            return false;
        }

        $step = $this->totp->verifyKeyNewer($user->two_factor_secret, $code, $user->two_factor_last_step ?? 0, 1);

        if ($step === false) {
            return false;
        }

        $user->two_factor_last_step = $step === true ? $this->totp->getTimestamp() : $step;

        return true;
    }
}
