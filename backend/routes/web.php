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
 * The dashboard does not live at /dashboard any more: it answers on the random
 * segment in config/app.php ("The dashboard's address"). Answering 404 there
 * is what keeps it hidden - a stranger who guesses the old address is told
 * nothing, instead of being shown a sign-in page and where it leads.
 */
Route::get('/dashboard/{any?}', fn () => abort(404))->where('any', '.*');

Route::get('/{any}', function () {
    return view('app');
})->where('any', '.*');