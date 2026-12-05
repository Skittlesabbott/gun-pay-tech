<?php

use App\Http\Controllers\FormSubmissionController;
use Illuminate\Support\Facades\Route;

/*
| Gun Pay Tech website.
|
| The pages are plain .html files in /public, which the web server serves
| directly. These routes give every page a clean URL (/, /payments, …),
| redirect the old .html addresses to them, and add the two form endpoints.
|
| These routes are registered WITHOUT Laravel's "web" middleware group (see
| bootstrap/app.php): the site has no logins, so no sessions, cookies or
| CSRF tokens are needed. The forms are protected by Turnstile, a honeypot
| field and a rate limit instead.
*/

Route::get('/forms/config', [FormSubmissionController::class, 'config']);

Route::post('/forms/{form}', [FormSubmissionController::class, 'store'])
    ->whereIn('form', ['statement-review', 'payroll-quote'])
    ->middleware('throttle:forms');

// The site's pages, by clean URL. Each one returns the matching file in /public.
$pages = [
    '/' => 'index.html',              // Home
    '/payments' => 'payments.html',   // Payment Solutions
    '/defender-pos' => 'defender-pos.html',
    '/payroll' => 'payroll.html',     // Payroll & PEO
    '/payroll-quote' => 'payroll-quote.html',
    '/it-security' => 'it-security.html', // IT & Security (My IT Masters)
    '/who-we-serve' => 'who-we-serve.html',
    '/about' => 'about.html',
    '/contact' => 'contact.html',     // Free Comparison
    '/privacy' => 'privacy.html',     // Privacy Policy
];

foreach ($pages as $uri => $file) {
    Route::get($uri, fn () => response()->file(public_path($file), [
        'Content-Type' => 'text/html; charset=utf-8',
        // Pages change often: browsers and the edge network must check for a
        // newer version on every visit (images, CSS and JS still cache normally).
        'Cache-Control' => 'no-cache, must-revalidate',
    ]));

    // Old links and bookmarks such as /about.html (or /index.html) go to the clean URL.
    Route::get('/'.$file, fn () => redirect($uri, 301));
}
