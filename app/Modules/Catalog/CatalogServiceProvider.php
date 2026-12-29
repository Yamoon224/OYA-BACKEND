<?php

declare(strict_types=1);

namespace App\Modules\Catalog;

use App\Modules\Catalog\Application\CatalogAdmin;
use App\Modules\Catalog\Application\CatalogQueries;
use App\Modules\Catalog\Application\Favorites;
use App\Modules\Catalog\Contracts\ResourceCatalog;
use App\Modules\Catalog\Infrastructure\DatabaseFavorites;
use App\Modules\Catalog\Infrastructure\EloquentCatalogAdmin;
use App\Modules\Catalog\Infrastructure\EloquentCatalogQueries;
use App\Modules\Catalog\Infrastructure\EloquentResourceCatalog;
use App\Modules\Identity\Contracts\AccountDeleting;
use App\Modules\Identity\Contracts\PersonalDataSource;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

final class CatalogServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(ResourceCatalog::class, EloquentResourceCatalog::class);
        $this->app->bind(CatalogQueries::class, EloquentCatalogQueries::class);
        $this->app->bind(CatalogAdmin::class, EloquentCatalogAdmin::class);
        $this->app->bind(Favorites::class, DatabaseFavorites::class);
        $this->app->tag([DatabaseFavorites::class], PersonalDataSource::TAG);
    }

    public function boot(Dispatcher $events): void
    {
        $events->listen(AccountDeleting::class, [DatabaseFavorites::class, 'handle']);
        $this->loadMigrationsFrom(__DIR__.'/Infrastructure/Migrations');
        Route::middleware(['api', 'throttle:api'])->prefix('api/v1')->group(__DIR__.'/Presentation/routes.php');
    }
}
