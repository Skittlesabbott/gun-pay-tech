<?php

use Illuminate\Support\Facades\Route;

/*
| Gun Pay Tech static website.
| The pages live in /public as plain .html files. Laravel serves files in
| /public directly, so these routes only cover the home page and clean URLs
| like /payments (in addition to /payments.html).
*/

Route::get('/', function () {
    return response()->file(public_path('index.html'));
});

Route::get('/{page}', function (string $page) {
    $file = public_path($page . '.html');
    abort_unless(is_file($file), 404);
    return response()->file($file);
})->where('page', '[a-z0-9\-]+');
