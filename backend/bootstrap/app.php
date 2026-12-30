<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Both the Docker stack and a hosting platform put a reverse proxy in
        // front of PHP: it terminates TLS and passes the original scheme along
        // in X-Forwarded-Proto. Without this, every absolute URL the app builds
        // - the public disk's /storage links, the Google sign-in callback, the
        // sitemap - would come out as http:// behind an https:// address.
        $middleware->trustProxies(at: '*');

        $middleware->append(\App\Http\Middleware\SecurityHeadersMiddleware::class);

        $middleware->api(append: [
            \App\Http\Middleware\CheckFeatureEnabled::class,
            \App\Http\Middleware\SecurityShieldMiddleware::class,
        ]);

        $middleware->alias([
            'role' => \App\Http\Middleware\CheckRole::class,
            'suspended' => \App\Http\Middleware\CheckSuspended::class,
            'feature' => \App\Http\Middleware\CheckFeatureEnabled::class,
        ]);
        $middleware->redirectGuestsTo(function (\Illuminate\Http\Request $request) {
            // API is a token-based SPA backend: never redirect to a web login route.
            if ($request->is('api/*') || $request->expectsJson()) {
                return null;
            }
            return null;
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        /*
         * Too many sign-in attempts (AppServiceProvider::defineRateLimits).
         *
         * The default body is the bare "Too Many Attempts."; this one says the
         * same thing in the language the sign-in page is written in, and carries
         * the number of seconds so a client could count down. Retry-After itself
         * stays in the header where HTTP clients look for it.
         */
        $exceptions->render(function (ThrottleRequestsException $e, Request $request) {
            if (! $request->is('api/*') && ! $request->expectsJson()) {
                return null;
            }

            $retryAfter = (int) ($e->getHeaders()['Retry-After'] ?? 60);

            return response()->json([
                'message' => "ព្យាយាមច្រើនដងពេក។ សូមរង់ចាំ {$retryAfter} វិនាទី ហើយព្យាយាមម្ដងទៀត។ "
                    ."(Too many attempts. Please wait {$retryAfter} seconds and try again.)",
                'code' => 'too_many_attempts',
                'retry_after' => $retryAfter,
            ], 429, $e->getHeaders());
        });
    })->create();
