<?php

declare(strict_types=1);

namespace App\Modules\Booking;

use App\Modules\Availability\Contracts\ClosureImpact;
use App\Modules\Booking\Application\BookingQueries;
use App\Modules\Booking\Application\CreateBooking;
use App\Modules\Booking\Application\ForgetClient;
use App\Modules\Booking\Application\GuestAccess;
use App\Modules\Booking\Application\RescheduleBooking;
use App\Modules\Booking\Contracts\BookingDirectory;
use App\Modules\Booking\Domain\BookingRepository;
use App\Modules\Booking\Domain\CancellationPolicy;
use App\Modules\Booking\Domain\FreeUntilDeadline;
use App\Modules\Booking\Domain\PerUnitPricing;
use App\Modules\Booking\Domain\PricingPolicy;
use App\Modules\Booking\Infrastructure\EloquentBookingRepository;
use App\Modules\Booking\Infrastructure\ExpireBookingsCommand;
use App\Modules\Identity\Contracts\AccountDeleting;
use App\Modules\Identity\Contracts\PersonalDataSource;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

final class BookingServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(BookingRepository::class, EloquentBookingRepository::class);
        $this->app->bind(CancellationPolicy::class, FreeUntilDeadline::class);
        $this->app->bind(PricingPolicy::class, PerUnitPricing::class);

        $this->app->bind(BookingDirectory::class, BookingQueries::class);
        $this->app->bind(ClosureImpact::class, BookingQueries::class);
        $this->app->tag([BookingQueries::class], PersonalDataSource::TAG);

        foreach ([CreateBooking::class, RescheduleBooking::class] as $useCase) {
            $this->app->when($useCase)->needs('$pendingHoldHours')->giveConfig('booking.pending_hold_hours');
        }

        $this->app->when(CreateBooking::class)->needs('$guestActiveLimit')->giveConfig('booking.guest_active_limit');
        $this->app->when(GuestAccess::class)->needs('$secret')->giveConfig('app.key');
        $this->app->when(GuestAccess::class)->needs('$webUrl')->giveConfig('app.web_url');
    }

    public function boot(Dispatcher $events): void
    {
        $events->listen(AccountDeleting::class, [ForgetClient::class, 'handle']);
        $this->loadMigrationsFrom(__DIR__.'/Infrastructure/Migrations');

        // Without an account the address is all there is to count on.
        RateLimiter::for('guest-booking', fn (Request $request): array => [
            Limit::perMinute(5)->by('minute:'.$request->ip()),
            Limit::perHour(20)->by('hour:'.$request->ip()),
        ]);
        RateLimiter::for('booking', fn (Request $request) => Limit::perMinute(10)
            ->by((string) ($request->user()?->getAuthIdentifier() ?? $request->ip())));

        Route::middleware(['api', 'throttle:api'])->prefix('api/v1')->group(__DIR__.'/Presentation/routes.php');

        if ($this->app->runningInConsole()) {
            $this->commands([ExpireBookingsCommand::class]);
            $this->app->booted(fn () => $this->app->make(Schedule::class)
                ->command('bookings:expire')->everyMinute()->withoutOverlapping());
        }
    }
}
