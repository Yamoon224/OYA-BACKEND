<?php

use App\Modules\Identity\Contracts\Role;
use App\Modules\Identity\Infrastructure\Mail\ResetPasswordMail;
use App\Modules\Identity\Infrastructure\Mail\VerifyEmailMail;
use App\Modules\Identity\Infrastructure\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use PragmaRX\Google2FA\Google2FA;

beforeEach(function () {
    $this->travelTo(NOW.' UTC');
});

it('requires a verified e-mail before booking', function () {
    Notification::fake();
    $resource = makeResource();
    $token = $this->postJson('/api/v1/auth/register', ['name' => 'Awa', 'email' => 'awa@example.com', 'password' => 'un-mot-de-passe-long'])->json('token');
    $user = User::query()->where('email', 'awa@example.com')->firstOrFail();
    Notification::assertSentTo($user, VerifyEmailMail::class);

    $this->withToken($token);
    book($resource)->assertForbidden()->assertJsonPath('code', 'email_not_verified');

    $this->get(URL::temporarySignedRoute('verification.verify', now()->addHour(), ['id' => $user->id, 'hash' => sha1($user->email)]))
        ->assertRedirect('http://localhost:3000/email-verifie?ok=1');
    app('auth')->forgetGuards();

    book($resource)->assertCreated();
});

it('refuses a verification link that was tampered with', function () {
    $this->getJson('/api/v1/auth/verify-email/00000000-0000-7000-8000-000000000000/abc')->assertForbidden();
});

it('resets a password without revealing whether the account exists', function () {
    Notification::fake();
    $user = makeUser();

    $this->postJson('/api/v1/auth/forgot-password', ['email' => $user->email])->assertNoContent();
    $this->postJson('/api/v1/auth/forgot-password', ['email' => 'nobody@example.com'])->assertNoContent();

    $token = null;
    Notification::assertSentTo($user, ResetPasswordMail::class, function (ResetPasswordMail $mail) use ($user, &$token) {
        parse_str((string) parse_url($mail->toMail($user)->actionUrl, PHP_URL_QUERY), $query);
        $token = $query['token'];

        return true;
    });

    $body = ['email' => $user->email, 'token' => $token, 'password' => 'nouveau-mot-de-passe'];
    $this->postJson('/api/v1/auth/reset-password', $body)->assertNoContent();
    $this->postJson('/api/v1/auth/reset-password', $body)->assertJsonPath('code', 'invalid_reset_token');
    $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'nouveau-mot-de-passe'])->assertOk();
});

it('enforces two factor authentication on the backoffice', function () {
    $agent = makeUser(Role::Agent);
    $agent->two_factor_confirmed_at = null;
    $agent->save();
    actingAsUser($agent);

    $this->getJson('/api/v1/admin/bookings')->assertForbidden()->assertJsonPath('code', 'two_factor_setup_required');

    $secret = $this->postJson('/api/v1/auth/two-factor/setup')->assertOk()->json('secret');
    $code = (new Google2FA)->getCurrentOtp($secret);
    $recovery = $this->postJson('/api/v1/auth/two-factor/confirm', ['code' => $code])->assertOk()->json('recovery_codes');
    actingAsUser($agent->refresh());
    $this->getJson('/api/v1/admin/bookings')->assertOk();

    app('auth')->forgetGuards();
    $login = fn (?string $otp) => $this->postJson('/api/v1/auth/login', ['email' => $agent->email, 'password' => 'un-mot-de-passe-long', 'code' => $otp]);

    $login(null)->assertUnauthorized()->assertJsonPath('code', 'two_factor_required');
    // The code used for the confirmation cannot be replayed.
    $login($code)->assertJsonPath('code', 'invalid_two_factor_code');
    $login($recovery[0])->assertOk();
    $this->travel(2)->minutes();
    $login($recovery[0])->assertJsonPath('code', 'invalid_two_factor_code');
});

it('exports the data of a client, then erases it', function () {
    $resource = makeResource();
    $user = actingAsUser(makeUser());
    $id = book($resource)->json('data.id');

    $this->getJson('/api/v1/me/export')->assertOk()->assertJsonPath('account.email', $user->email)->assertJsonCount(1, 'bookings');
    $this->deleteJson('/api/v1/me', ['password' => 'faux'])->assertJsonPath('code', 'invalid_password');
    $this->deleteJson('/api/v1/me', ['password' => 'un-mot-de-passe-long'])->assertNoContent();

    $booking = DB::table('bookings')->find($id);
    expect(User::query()->find($user->id))->toBeNull()
        ->and($booking->client_id)->toBeNull()
        ->and($booking->status)->toBe('cancelled')
        ->and(DB::table('allocations')->whereNull('released_at')->count())->toBe(0);
});

it('lets only an administrator manage internal accounts', function () {
    Notification::fake();
    $resource = makeResource();
    actingAsUser(makeUser(Role::Manager, [$resource->establishment_id]));
    $this->getJson('/api/v1/admin/users')->assertForbidden();

    $admin = actingAsUser(makeUser(Role::Admin));
    $id = $this->postJson('/api/v1/admin/users', [
        'name' => 'Nouvel agent', 'email' => 'agent2@example.com', 'role' => 'agent', 'establishment_ids' => [$resource->establishment_id],
    ])->assertCreated()->json('data.id');
    Notification::assertSentTo(User::query()->findOrFail($id), ResetPasswordMail::class);

    $this->patchJson("/api/v1/admin/users/{$id}", ['role' => 'agent', 'establishment_ids' => [], 'disabled' => true])->assertJsonPath('data.disabled', true);
    $this->patchJson("/api/v1/admin/users/{$admin->id}", ['role' => 'agent', 'establishment_ids' => [], 'disabled' => true])->assertForbidden();
});
