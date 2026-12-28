<?php

declare(strict_types=1);

namespace App\Modules\Reporting;

use App\Modules\Booking\Contracts\BookingCreated;
use App\Modules\Booking\Contracts\BookingDirectory;
use App\Modules\Booking\Contracts\BookingRescheduled;
use App\Modules\Booking\Contracts\BookingStatusChanged;
use App\Modules\Reporting\Application\ReportingStore;
use App\Modules\Reporting\Infrastructure\DatabaseReportingStore;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

final class ReportingServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(ReportingStore::class, DatabaseReportingStore::class);
    }

    public function boot(Dispatcher $events): void
    {
        $this->loadMigrationsFrom(__DIR__.'/Infrastructure/Migrations');
        $events->listen(
            [BookingCreated::class, BookingStatusChanged::class, BookingRescheduled::class],
            function (BookingCreated|BookingStatusChanged|BookingRescheduled $event): void {
                $booking = $this->app->make(BookingDirectory::class)->summary($event->bookingId);

                if ($booking !== null) {
                    $this->app->make(ReportingStore::class)->project($booking);
                }
            },
        );
        Route::middleware(['api', 'throttle:api'])->prefix('api/v1')->group(__DIR__.'/Presentation/routes.php');
    }
}
