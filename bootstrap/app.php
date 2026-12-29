<?php

use App\Modules\Shared\Domain\DomainException;
use App\Modules\Shared\Presentation\ProblemDetails;
use App\Modules\Shared\Presentation\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Sentry\Laravel\Integration;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function (): void {
            require __DIR__.'/../routes/docs.php';
            require __DIR__.'/../routes/home.php';
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->statefulApi();
        $middleware->api(append: [SecurityHeaders::class]);
        $middleware->redirectGuestsTo(fn () => null);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Refused slots and denied access are normal business answers, not incidents.
        $exceptions->dontReport(DomainException::class);
        // Error monitoring, inactive as long as SENTRY_LARAVEL_DSN is empty.
        Integration::handles($exceptions);
        $exceptions->shouldRenderJsonWhen(fn (Request $request) => $request->is('api/*') || $request->expectsJson());
        $exceptions->render(fn (Throwable $error, Request $request) => ProblemDetails::render($error, $request));
    })->create();
