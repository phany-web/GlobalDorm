<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Application Name
    |--------------------------------------------------------------------------
    |
    | This value is the name of your application, which will be used when the
    | framework needs to place the application's name in a notification or
    | other UI elements where an application name needs to be displayed.
    |
    */

    'name' => env('APP_NAME', 'Laravel'),

    /*
    |--------------------------------------------------------------------------
    | Application Environment
    |--------------------------------------------------------------------------
    |
    | This value determines the "environment" your application is currently
    | running in. This may determine how you prefer to configure various
    | services the application utilizes. Set this in your ".env" file.
    |
    */

    'env' => env('APP_ENV', 'production'),

    /*
    |--------------------------------------------------------------------------
    | Application Debug Mode
    |--------------------------------------------------------------------------
    |
    | When your application is in debug mode, detailed error messages with
    | stack traces will be shown on every error that occurs within your
    | application. If disabled, a simple generic error page is shown.
    |
    */

    'debug' => (bool) env('APP_DEBUG', false),

    /*
    |--------------------------------------------------------------------------
    | Application URL
    |--------------------------------------------------------------------------
    |
    | This URL is used by the console to properly generate URLs when using
    | the Artisan command line tool. You should set this to the root of
    | the application so that it's available within Artisan commands.
    |
    */

    'url' => env('APP_URL', 'http://localhost'),

    /*
    |--------------------------------------------------------------------------
    | Where the app lives
    |--------------------------------------------------------------------------
    |
    | No page is mounted where its name says. Every one - the sign-in page, the
    | register page, the page Google hands the browser back to, the check-in and
    | scan pages a QR code opens, and everything in the dashboard - hangs off
    | this one random-looking segment, on seven characters of its own:
    |
    |     https://gscdorm.com/x7k2mq9/1whbbf8          Students
    |     https://gscdorm.com/x7k2mq9/136x4bp          the sign-in page
    |     https://gscdorm.com/x7k2mq9/0gvbn8d/<token>  a meeting's check-in page
    |
    | So a stranger who guesses /login or /dashboard finds nothing at all, and a
    | link - a screenshot, a shared screen, a QR code somebody photographs -
    | never spells out what it opens. The value travels to the browser in
    | resources/views/app.blade.php (window.__GSCDORM__.adminPath) and every link
    | is built from it - see resources/js/utils/constants.js. The server builds
    | the QR codes and the Google landing with it too, through
    | app/Support/RouteCodes.php, which is the same sum in PHP.
    |
    | Changing it changes every address at once, which is exactly what it is
    | for - including QR codes already printed, so rotate it between meeting
    | seasons and reprint the cards. Keep it short, lowercase and free of
    | slashes; it is one path segment, not a path. "dashboard" is a valid value
    | and turns the hiding off.
    |
    */

    'admin_path' => trim((string) env('ADMIN_PATH', 'x7k2mq9'), '/') ?: 'x7k2mq9',

    /*
    |--------------------------------------------------------------------------
    | Application Timezone
    |--------------------------------------------------------------------------
    |
    | Here you may specify the default timezone for your application, which
    | will be used by the PHP date and date-time functions. The timezone
    | is set to "UTC" by default as it is suitable for most use cases.
    |
    */

    'timezone' => 'UTC',

    /*
    |--------------------------------------------------------------------------
    | Application Locale Configuration
    |--------------------------------------------------------------------------
    |
    | The application locale determines the default locale that will be used
    | by Laravel's translation / localization methods. This option can be
    | set to any locale for which you plan to have translation strings.
    |
    */

    'locale' => env('APP_LOCALE', 'en'),

    'fallback_locale' => env('APP_FALLBACK_LOCALE', 'en'),

    'faker_locale' => env('APP_FAKER_LOCALE', 'en_US'),

    /*
    |--------------------------------------------------------------------------
    | Encryption Key
    |--------------------------------------------------------------------------
    |
    | This key is utilized by Laravel's encryption services and should be set
    | to a random, 32 character string to ensure that all encrypted values
    | are secure. You should do this prior to deploying the application.
    |
    */

    'cipher' => 'AES-256-CBC',

    'key' => env('APP_KEY'),

    'previous_keys' => [
        ...array_filter(
            explode(',', (string) env('APP_PREVIOUS_KEYS', ''))
        ),
    ],

    /*
    |--------------------------------------------------------------------------
    | Maintenance Mode Driver
    |--------------------------------------------------------------------------
    |
    | These configuration options determine the driver used to determine and
    | manage Laravel's "maintenance mode" status. The "cache" driver will
    | allow maintenance mode to be controlled across multiple machines.
    |
    | Supported drivers: "file", "cache", "array"
    |
    */

    'maintenance' => [
        'driver' => env('APP_MAINTENANCE_DRIVER', 'file'),
        'store' => env('APP_MAINTENANCE_STORE', 'database'),
    ],

];
