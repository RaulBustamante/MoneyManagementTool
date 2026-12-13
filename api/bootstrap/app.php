<?php

use App\Exceptions\DomainErrorRenderer;
use App\Http\Middleware\EnsureTwoFactorConfirmed;
use App\Http\Middleware\ReplaySafe;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // First-party PWA: Sanctum session cookies with CSRF protection (D-06).
        $middleware->statefulApi();
        $middleware->append(SecurityHeaders::class);
        $middleware->alias(['two-factor.confirmed' => EnsureTwoFactorConfirmed::class, 'replay-safe' => ReplaySafe::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->render(new DomainErrorRenderer);
        $exceptions->dontReportWhen(DomainErrorRenderer::isExpected(...));

        // NFR-04: the driver message can quote personal values, so failed queries are logged by SQL and code only.
        $exceptions->report(function (QueryException $e): void {
            Log::error('Database query failed.', ['sql' => $e->getSql(), 'sqlstate' => $e->getCode()]);
        })->stop();
    })->create();
