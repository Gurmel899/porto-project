<?php

use App\Http\Controllers\ReadinessController;
use App\Http\Middleware\ObserveHttp;
use App\Http\Middleware\SecurityHeaders;
use App\Services\OperationalTelemetry;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function (): void {
            Route::get('/ready', ReadinessController::class)->name('health.ready');
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustHosts(subdomains: false);
        $middleware->append(SecurityHeaders::class);
        $middleware->prepend(ObserveHttp::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->report(function (Throwable $exception) {
            app(OperationalTelemetry::class)->exception($exception, app()->bound('request') ? app('request') : null);

            // In production do not pass exception messages, SQL or traces to the default logger.
            return app()->isProduction() ? false : null;
        });
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
