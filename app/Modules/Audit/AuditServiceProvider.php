<?php

declare(strict_types=1);

namespace App\Modules\Audit;

use App\Modules\Audit\Application\AuditTrail;
use App\Modules\Audit\Application\RecordSensitiveActions;
use App\Modules\Audit\Infrastructure\DatabaseAuditTrail;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

final class AuditServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(AuditTrail::class, DatabaseAuditTrail::class);
    }

    public function boot(Dispatcher $events): void
    {
        $this->loadMigrationsFrom(__DIR__.'/Infrastructure/Migrations');
        $this->app->make(RecordSensitiveActions::class)->subscribe($events);
        Route::middleware(['api', 'throttle:api'])->prefix('api/v1')->group(__DIR__.'/Presentation/routes.php');
    }
}
