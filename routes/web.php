<?php

use App\Http\Controllers\FormSubmissionController;
use Illuminate\Support\Facades\Route;

/*
| Gun Pay Tech website.
|
| The pages are plain .html files in /public, which the web server serves
| directly. These routes add the home page, clean URLs like /payments, and
| the two form endpoints.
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

Route::get('/', function () {
    return response()->file(public_path('index.html'));
});

Route::get('/{page}', function (string $page) {
    $file = public_path($page.'.html');
    abort_unless(is_file($file), 404);

    return response()->file($file);
})->where('page', '[a-z0-9\-]+');
