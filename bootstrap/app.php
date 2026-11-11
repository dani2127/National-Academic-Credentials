<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->web(append: [
            \App\Http\Middleware\SetLocale::class,
            \App\Http\Middleware\EnsureUserIsActive::class,
            \App\Http\Middleware\SecurityHeaders::class,
        ]);
        // Railway terminates HTTPS at its proxy. Trusting it gives the real visitor IP
        // (rate limits, fraud logs) and correct https detection. The app is only
        // reachable through that proxy; narrow with TRUSTED_PROXIES if that changes.
        $middleware->trustProxies(at: env('TRUSTED_PROXIES', '*'));
        // Chapa posts webhooks server-to-server without a CSRF token
        $middleware->validateCsrfTokens(except: [
            'chapa/webhook',
        ]);
        // Spatie Permission middleware aliases
        $middleware->alias([
            'role'              => \Spatie\Permission\Middleware\RoleMiddleware::class,
            'permission'        => \Spatie\Permission\Middleware\PermissionMiddleware::class,
            'role_or_permission'=> \Spatie\Permission\Middleware\RoleOrPermissionMiddleware::class,
            'employer.approved' => \App\Http\Middleware\EnsureEmployerApproved::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
