<?php

declare(strict_types=1);

namespace App\Modules\Review;

use App\Modules\Identity\Contracts\AccountDeleting;
use App\Modules\Identity\Contracts\PersonalDataSource;
use App\Modules\Review\Application\ReviewPolicy;
use App\Modules\Review\Application\Reviews;
use App\Modules\Review\Infrastructure\DatabaseReviews;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

final class ReviewServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(Reviews::class, DatabaseReviews::class);
        $this->app->tag([DatabaseReviews::class], PersonalDataSource::TAG);
        $this->app->when(ReviewPolicy::class)->needs('$requireStay')
            ->give(fn (): bool => (bool) config('catalog.reviews_require_stay'));
    }

    public function boot(Dispatcher $events): void
    {
        $events->listen(AccountDeleting::class, [DatabaseReviews::class, 'handle']);
        $this->loadMigrationsFrom(__DIR__.'/Infrastructure/Migrations');
        Route::middleware(['api', 'throttle:api'])->prefix('api/v1')->group(__DIR__.'/Presentation/routes.php');
    }
}
