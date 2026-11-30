<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Website forms: at most 5 submissions a minute and 30 an hour per IP.
        RateLimiter::for('forms', fn (Request $request) => [
            Limit::perMinute(5)->by($request->ip())->response(fn () => response()->json([
                'message' => 'Too many attempts. Please wait a minute and try again, or call us at 877-448-6729.',
            ], 429)),
            Limit::perHour(30)->by($request->ip())->response(fn () => response()->json([
                'message' => 'Too many attempts. Please try again later, or call us at 877-448-6729.',
            ], 429)),
        ]);
    }
}
