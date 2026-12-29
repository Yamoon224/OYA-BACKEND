<?php

declare(strict_types=1);

namespace App\Modules\Identity\Infrastructure\Models;

use App\Modules\Identity\Contracts\Role;
use App\Modules\Identity\Infrastructure\Mail\ResetPasswordMail;
use App\Modules\Identity\Infrastructure\Mail\VerifyEmailMail;
use Illuminate\Auth\MustVerifyEmail;
use Illuminate\Contracts\Auth\MustVerifyEmail as MustVerifyEmailContract;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\HasApiTokens;

/**
 * @property string $id
 * @property string $name
 * @property string $email
 * @property string $password
 * @property string|null $phone
 * @property Role $role
 * @property string|null $two_factor_secret
 * @property list<string>|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property int|null $two_factor_last_step
 * @property bool $marketing_consent
 * @property Carbon|null $email_verified_at
 * @property Carbon|null $disabled_at
 */
class User extends Authenticatable implements MustVerifyEmailContract
{
    use HasApiTokens;
    use HasUuids;
    use MustVerifyEmail;
    use Notifiable;

    // Role, verification and two factor fields are deliberately not fillable.
    protected $fillable = ['name', 'email', 'phone', 'password', 'marketing_consent'];

    protected $hidden = ['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'two_factor_confirmed_at' => 'datetime',
            'disabled_at' => 'datetime',
            'two_factor_secret' => 'encrypted',
            'two_factor_recovery_codes' => 'encrypted:array',
            'marketing_consent' => 'boolean',
            'password' => 'hashed',
            'role' => Role::class,
        ];
    }

    /** @return list<string> */
    public function establishmentIds(): array
    {
        return array_values(DB::table('establishment_user')
            ->where('user_id', $this->id)
            ->pluck('establishment_id')
            ->map(fn (mixed $id): string => (string) $id)
            ->all());
    }

    public function sendEmailVerificationNotification(): void
    {
        $this->notify(new VerifyEmailMail);
    }

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new ResetPasswordMail($token));
    }
}
