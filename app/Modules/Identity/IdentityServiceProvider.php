<?php

declare(strict_types=1);

namespace App\Modules\Identity;

use App\Modules\Identity\Application\Accounts;
use App\Modules\Identity\Application\ExportPersonalData;
use App\Modules\Identity\Application\TwoFactor;
use App\Modules\Identity\Contracts\CurrentActor;
use App\Modules\Identity\Contracts\PersonalDataSource;
use App\Modules\Identity\Contracts\UserDirectory;
use App\Modules\Identity\Infrastructure\AuthCurrentActor;
use App\Modules\Identity\Infrastructure\EloquentAccounts;
use App\Modules\Identity\Infrastructure\Models\PersonalAccessToken;
use App\Modules\Identity\Infrastructure\TotpTwoFactor;
use App\Modules\Identity\Presentation\CreateAdminCommand;
use App\Modules\Identity\Presentation\EnsureRole;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Laravel\Sanctum\Sanctum;

final class IdentityServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(CurrentActor::class, AuthCurrentActor::class);
        $this->app->bind(Accounts::class, EloquentAccounts::class);
        $this->app->bind(UserDirectory::class, EloquentAccounts::class);
        $this->app->bind(TwoFactor::class, TotpTwoFactor::class);
        $this->app->when(ExportPersonalData::class)->needs('$sources')->giveTagged(PersonalDataSource::TAG);
    }

    public function boot(Router $router): void
    {
        $this->loadMigrationsFrom(__DIR__.'/Infrastructure/Migrations');
        Sanctum::usePersonalAccessTokenModel(PersonalAccessToken::class);
        $router->aliasMiddleware('role', EnsureRole::class);
        $this->commands([CreateAdminCommand::class]);

        Password::defaults(fn () => $this->app->isProduction()
            ? Password::min(12)->uncompromised()
            : Password::min(12));

        RateLimiter::for('auth', fn (Request $request) => [
            Limit::perMinute(20)->by((string) $request->ip()),
            Limit::perMinute(5)->by($request->string('email')->lower().'|'.$request->user()?->getAuthIdentifier().'|'.$request->ip().'|'.$request->path()),
        ]);

        Route::middleware('api')->prefix('api/v1')->group(__DIR__.'/Presentation/routes.php');
    }
}
