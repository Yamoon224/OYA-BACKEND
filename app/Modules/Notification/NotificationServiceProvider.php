<?php

declare(strict_types=1);

namespace App\Modules\Notification;

use App\Modules\Identity\Contracts\CurrentActor;
use App\Modules\Notification\Application\BookingMessenger;
use App\Modules\Notification\Application\NotificationStore;
use App\Modules\Notification\Infrastructure\DatabaseNotificationStore;
use App\Modules\Notification\Infrastructure\MailChannel;
use App\Modules\Notification\Infrastructure\NotificationListener;
use App\Modules\Notification\Infrastructure\PushChannel;
use App\Modules\Notification\Infrastructure\SendRemindersCommand;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

final class NotificationServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(NotificationStore::class, DatabaseNotificationStore::class);
        $this->app->when(PushChannel::class)->needs('$credentialsPath')->giveConfig('services.firebase.credentials');
        $this->app->tag([MailChannel::class, PushChannel::class], 'notification-channels');
        $this->app->when(BookingMessenger::class)->needs('$channels')->giveTagged('notification-channels');
    }

    public function boot(Dispatcher $events): void
    {
        $this->loadMigrationsFrom(__DIR__.'/Infrastructure/Migrations');
        (new NotificationListener)->subscribe($events);
        Route::middleware(['api', 'throttle:api'])->prefix('api/v1')->group(__DIR__.'/Presentation/routes.php');

        // POST /api/v1/broadcasting/auth, used by the backoffice to subscribe.
        Broadcast::routes(['prefix' => 'api/v1', 'middleware' => ['api', 'auth:sanctum']]);
        Broadcast::channel('establishments.{id}', fn ($user, $id) => $this->app->make(CurrentActor::class)->get()->worksAt((string) $id), ['guards' => ['sanctum']]);

        if ($this->app->runningInConsole()) {
            $this->commands([SendRemindersCommand::class]);
            $this->app->booted(fn () => $this->app->make(Schedule::class)
                ->command('bookings:remind')->hourly()->withoutOverlapping());
        }
    }
}
