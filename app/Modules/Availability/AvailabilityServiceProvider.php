<?php

declare(strict_types=1);

namespace App\Modules\Availability;

use App\Modules\Availability\Application\AllocateSlot;
use App\Modules\Availability\Application\AvailabilityStore;
use App\Modules\Availability\Application\CountOpenMinutes;
use App\Modules\Availability\Application\PlanningStore;
use App\Modules\Availability\Application\ReadAvailability;
use App\Modules\Availability\Contracts\AvailabilityReader;
use App\Modules\Availability\Contracts\OpeningHours;
use App\Modules\Availability\Contracts\SlotAllocator;
use App\Modules\Availability\Infrastructure\DatabaseAvailabilityStore;
use App\Modules\Availability\Infrastructure\DatabasePlanningStore;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

final class AvailabilityServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(AvailabilityStore::class, fn ($app) => new DatabaseAvailabilityStore($app['db']->connection()));
        $this->app->bind(SlotAllocator::class, AllocateSlot::class);
        $this->app->bind(AvailabilityReader::class, ReadAvailability::class);
        $this->app->bind(OpeningHours::class, CountOpenMinutes::class);
        $this->app->bind(PlanningStore::class, fn ($app) => new DatabasePlanningStore($app['db']->connection()));
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/Infrastructure/Migrations');
        Route::middleware(['api', 'throttle:api'])->prefix('api/v1')->group(__DIR__.'/Presentation/routes.php');
    }
}
