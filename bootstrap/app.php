<?php

declare(strict_types=1);

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))

    /*
    |--------------------------------------------------------------------------
    | ROUTING
    |--------------------------------------------------------------------------
    |
    | web      — Session-based routes for the Blade interface
    | api      — Stateless token-based routes for the Python service and API clients
    | commands — Scheduled tasks and Artisan command registration
    | health   — Laravel's built-in uptime probe (separate from our /health diagnostics)
    |
    */
    ->withRouting(
        web:      __DIR__ . '/../routes/web.php',
        api:      __DIR__ . '/../routes/api.php',
        commands: __DIR__ . '/../routes/console.php',
        health:   '/up',
    )

    /*
    |--------------------------------------------------------------------------
    | MIDDLEWARE
    |--------------------------------------------------------------------------
    */
    ->withMiddleware(function (Middleware $middleware): void {

        // Where unauthenticated users are sent when hitting a protected route.
        $middleware->redirectGuestsTo(fn (Request $request) => route('login'));

        // Where already-authenticated users are sent when hitting a guest-only route.
        $middleware->redirectUsersTo('/dashboard');

        // Enable Sanctum stateful (cookie) authentication for API routes.
        // This allows the Blade frontend to call /api/* routes using the session,
        // while external clients (Python service) use bearer tokens.
        $middleware->statefulApi();

        // Trust proxy headers. Required behind Nginx on the production VPS
        // so that HTTPS detection and client IP resolution work correctly.
        $middleware->trustProxies(at: '*');
        $middleware->alias([
            'internal.api' => \App\Http\Middleware\InternalApiAuth::class,
        ]);
    })

    /*
    |--------------------------------------------------------------------------
    | EXCEPTION HANDLING
    |--------------------------------------------------------------------------
    */
    ->withExceptions(function (Exceptions $exceptions): void {

        // Never write user passwords or tokens into the exception context.
        $exceptions->dontFlash([
            'current_password',
            'password',
            'password_confirmation',
            'token',
        ]);
    })

    ->create();

// Register internal API middleware
