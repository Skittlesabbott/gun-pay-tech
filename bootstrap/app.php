<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        // Stateless: no "web" middleware group (sessions, cookies, CSRF). See routes/web.php.
        then: function () {
            Route::group([], base_path('routes/web.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Laravel Cloud terminates HTTPS at its edge and forwards requests, so
        // trust its forwarded headers to see the real scheme and visitor IP.
        $middleware->trustProxies(at: '*');

        // Only HTTPS in production; also sends HSTS.
        $middleware->append(\App\Http\Middleware\SecureHeaders::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('forms/*') || $request->expectsJson(),
        );
    })->create();
