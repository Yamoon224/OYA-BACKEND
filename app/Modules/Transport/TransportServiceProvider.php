<?php

declare(strict_types=1);

namespace App\Modules\Transport;

use App\Modules\Identity\Contracts\AccountDeleting;
use App\Modules\Identity\Contracts\PersonalDataSource;
use App\Modules\Transport\Application\PassengerData;
use App\Modules\Transport\Application\Taxis;
use App\Modules\Transport\Application\TransportAccess;
use App\Modules\Transport\Application\TransportRepository;
use App\Modules\Transport\Domain\VoiceCaller;
use App\Modules\Transport\Infrastructure\EloquentTransport;
use App\Modules\Transport\Infrastructure\LogVoiceCaller;
use App\Modules\Transport\Infrastructure\TwilioVoiceCaller;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

final class TransportServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(TransportRepository::class, EloquentTransport::class);
        $this->app->when(TransportAccess::class)->needs('$secret')->giveConfig('app.key');
        $this->app->when(TransportAccess::class)->needs('$webUrl')->giveConfig('app.web_url');
        $this->app->when(Taxis::class)->needs('$answerMinutes')->giveConfig('transport.answer_minutes');
        $this->app->when(Taxis::class)->needs('$livePositionMinutes')->giveConfig('transport.live_position_minutes');
        $this->app->tag([PassengerData::class], PersonalDataSource::TAG);

        $this->app->bind(VoiceCaller::class, fn ($app): VoiceCaller => config('transport.call_driver') === 'twilio'
            ? new TwilioVoiceCaller($app->make(Factory::class), (string) config('transport.twilio.sid'), (string) config('transport.twilio.token'), (string) config('transport.twilio.from'))
            : $app->make(LogVoiceCaller::class));
    }

    public function boot(Dispatcher $events): void
    {
        $events->listen(AccountDeleting::class, [PassengerData::class, 'handle']);
        $this->loadMigrationsFrom(__DIR__.'/Infrastructure/Migrations');

        // Each request may ring a driver, and with a real operator each call is paid.
        RateLimiter::for('ride', fn (Request $request): array => [
            Limit::perMinute(3)->by('minute:'.$request->ip()),
            Limit::perHour(15)->by('hour:'.$request->ip()),
        ]);

        Route::middleware(['api', 'throttle:api'])->prefix('api/v1')->group(__DIR__.'/Presentation/routes.php');
    }
}
