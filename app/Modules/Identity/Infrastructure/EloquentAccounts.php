<?php

declare(strict_types=1);

namespace App\Modules\Identity\Infrastructure;

use App\Modules\Identity\Application\Account;
use App\Modules\Identity\Application\Accounts;
use App\Modules\Identity\Contracts\Contact;
use App\Modules\Identity\Contracts\Role;
use App\Modules\Identity\Contracts\UserDirectory;
use App\Modules\Identity\Infrastructure\Models\User;
use Illuminate\Contracts\Auth\Factory;
use Illuminate\Contracts\Hashing\Hasher;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Laravel\Sanctum\PersonalAccessToken;

final class EloquentAccounts implements Accounts, UserDirectory
{
    public function __construct(
        private readonly Hasher $hasher,
        private readonly Factory $auth,
    ) {}

    public function createClient(string $name, string $email, string $password, ?string $phone, bool $marketingConsent): Account
    {
        $user = new User(['name' => $name, 'email' => $email, 'password' => $password, 'phone' => $phone, 'marketing_consent' => $marketingConsent]);
        $user->role = Role::Client;
        $user->save();

        return $this->toAccount($user);
    }

    public function verify(string $email, string $password): ?Account
    {
        $user = User::query()->where('email', $email)->first();

        if ($user === null) {
            // Same work as for an existing account, so timing does not reveal which e-mails exist.
            $this->hasher->make($password);

            return null;
        }

        return $this->hasher->check($password, $user->getAuthPassword()) && $user->disabled_at === null
            ? $this->toAccount($user)
            : null;
    }

    public function checkPassword(string $userId, string $password): bool
    {
        return $this->hasher->check($password, $this->user($userId)->getAuthPassword());
    }

    public function find(string $userId): ?Account
    {
        $user = User::query()->find($userId);

        return $user === null ? null : $this->toAccount($user);
    }

    public function contact(string $userId): ?Contact
    {
        $user = User::query()->find($userId);

        return $user === null ? null : new Contact($user->id, $user->name, $user->email);
    }

    public function contacts(array $userIds): array
    {
        $contacts = [];

        foreach (User::query()->whereIn('id', $userIds)->get() as $user) {
            $contacts[$user->id] = new Contact($user->id, $user->name, $user->email);
        }

        return $contacts;
    }

    public function issueToken(string $userId): string
    {
        return $this->user($userId)->createToken('mobile', expiresAt: now()->addDays(60))->plainTextToken;
    }

    public function revokeCurrentToken(): bool
    {
        $user = $this->auth->guard('sanctum')->user();
        $token = $user instanceof User ? $user->currentAccessToken() : null;

        if (! $token instanceof PersonalAccessToken) {
            return false;
        }

        $token->delete();

        return true;
    }

    public function updateProfile(string $userId, array $changes): Account
    {
        $user = $this->user($userId);
        $user->fill($changes)->save();

        return $this->toAccount($user);
    }

    public function changePassword(string $userId, string $password): void
    {
        $user = $this->user($userId);
        $user->password = $password;
        $user->setRememberToken(Str::random(60));
        $user->save();
        $user->tokens()->delete();
    }

    public function sendVerification(string $userId): void
    {
        $user = $this->user($userId);

        if (! $user->hasVerifiedEmail()) {
            $user->sendEmailVerificationNotification();
        }
    }

    public function markVerified(string $userId, string $emailHash): bool
    {
        $user = User::query()->find($userId);

        if ($user === null || ! hash_equals(sha1($user->email), $emailHash)) {
            return false;
        }

        $user->markEmailAsVerified();

        return true;
    }

    public function sendResetLink(string $email): void
    {
        // The result is ignored on purpose: the caller answers the same way for any address.
        Password::sendResetLink(['email' => $email]);
    }

    public function resetPassword(string $email, string $token, string $password): bool
    {
        $status = Password::reset(
            ['email' => $email, 'token' => $token, 'password' => $password],
            function (User $user, string $password): void {
                // Receiving the link proves ownership of the address (invited staff included).
                $user->email_verified_at ??= now();
                $user->save();
                $this->changePassword($user->id, $password);
            },
        );

        return $status === Password::PASSWORD_RESET;
    }

    public function delete(string $userId): void
    {
        $user = $this->user($userId);
        $user->tokens()->delete();
        DB::table('sessions')->where('user_id', $userId)->delete();
        DB::table('password_reset_tokens')->where('email', $user->email)->delete();
        $user->delete();
    }

    public function staff(int $page, int $perPage, ?string $sort = null, bool $descending = false): array
    {
        $query = User::query()->where('role', '!=', Role::Client);
        $total = (clone $query)->count();

        return [
            'items' => array_values($query
                ->orderBy($sort === 'disabled' ? 'disabled_at' : ($sort ?? 'name'), $descending ? 'desc' : 'asc')
                ->orderBy('id')->forPage($page, $perPage)->get()
                ->map(fn (User $user): Account => $this->toAccount($user))->all()),
            'total' => $total,
        ];
    }

    public function createStaff(string $name, string $email, Role $role, array $establishmentIds): Account
    {
        $user = new User(['name' => $name, 'email' => $email, 'password' => Str::password(32)]);
        $user->role = $role;
        $user->save();
        $this->assign($user, $establishmentIds);
        $this->sendResetLink($email);

        return $this->toAccount($user);
    }

    public function updateAccess(string $userId, Role $role, array $establishmentIds, bool $disabled): Account
    {
        $user = $this->user($userId);
        $user->role = $role;
        $user->disabled_at = $disabled ? ($user->disabled_at ?? now()) : null;
        $user->save();
        $this->assign($user, $establishmentIds);

        if ($disabled) {
            $user->tokens()->delete();
            DB::table('sessions')->where('user_id', $userId)->delete();
        }

        return $this->toAccount($user);
    }

    private function user(string $userId): User
    {
        return User::query()->findOrFail($userId);
    }

    /** @param list<string> $establishmentIds */
    private function assign(User $user, array $establishmentIds): void
    {
        DB::table('establishment_user')->where('user_id', $user->id)->delete();
        DB::table('establishment_user')->insert(array_map(
            fn (string $id): array => ['user_id' => $user->id, 'establishment_id' => $id],
            array_values(array_unique($establishmentIds)),
        ));
    }

    private function toAccount(User $user): Account
    {
        return new Account(
            $user->id,
            $user->name,
            $user->email,
            $user->phone,
            $user->role,
            $user->email_verified_at !== null,
            $user->two_factor_confirmed_at !== null,
            (bool) $user->marketing_consent,
            $user->disabled_at !== null,
            $user->role === Role::Client ? [] : $user->establishmentIds(),
        );
    }
}
