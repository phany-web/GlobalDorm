<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| The app
|--------------------------------------------------------------------------
| This is a token-based SPA: Laravel hands out one HTML shell and Vue Router
| takes it from there (resources/js/router/index.js), so every address that is
| not an API call has to reach the shell - including a deep link such as
| /x7k2mq9/0noosku/12, which the browser asks for directly on a refresh.
*/

/*
 * Not one page lives where its name says. Everything answers on the random
 * segment in config/app.php ("Where the app lives"), each of its words
 * scrambled on top (app/Support/RouteCodes.php). Answering 404 on the old
 * spellings is what keeps the app hidden: a stranger who guesses `/login`,
 * `/checkin/<token>` or `/dashboard/students` is told nothing, instead of being
 * shown a sign-in page and where it leads.
 *
 * The API is not affected - it is mounted under /api (routes/api.php) and a
 * request for a token still has to say what it is.
 */
$hidden = ['dashboard', 'login', 'register', 'auth', 'checkin', 'scan'];

foreach ($hidden as $word) {
    Route::get('/'.$word.'/{any?}', fn () => abort(404))->where('any', '.*');
}

Route::get('/{any}', function () {
    return view('app');
})->where('any', '.*');