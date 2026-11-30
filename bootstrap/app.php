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
        // trust its forwarded headers (X-Forwarded-For/-Host/-Port/-Proto) to
        // see the visitor's real scheme and IP. No trusted-hosts check: the
        // health probe calls the app by its internal IP.
        $middleware->trustProxies(at: '*', headers: Request::HEADER_X_FORWARDED_FOR
            | Request::HEADER_X_FORWARDED_HOST
            | Request::HEADER_X_FORWARDED_PORT
            | Request::HEADER_X_FORWARDED_PROTO
            | Request::HEADER_X_FORWARDED_AWS_ELB);

        // Sends visitors who arrived over plain HTTP to HTTPS, never /up.
        // See the class for details.
        $middleware->append(\App\Http\Middleware\SecureHeaders::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('forms/*') || $request->expectsJson(),
        );
    })->create();
