<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Schema::defaultStringLength(191);

        $this->registerPhotoRule();

        $this->defineRateLimits();

        $clearDashboard = function () {
            \Illuminate\Support\Facades\Cache::forget('admin_dashboard_data');
        };

        \App\Models\Bill::saved($clearDashboard);
        \App\Models\Bill::deleted($clearDashboard);
        \App\Models\Payment::saved($clearDashboard);
        \App\Models\Payment::deleted($clearDashboard);
        \App\Models\Student::saved($clearDashboard);
        \App\Models\Student::deleted($clearDashboard);
        \App\Models\MaintenanceRequest::saved($clearDashboard);
        \App\Models\MaintenanceRequest::deleted($clearDashboard);
    }

    /**
     * The `photo` rule: what the image rule accepts, plus what an iPhone
     * hands over.
     *
     * The stock image rule asks GD for the dimensions, and GD cannot read a
     * HEIC / HEIF file - so every iPhone photo was refused with "must be an
     * image". Those are recognised from the container's `ftyp` box instead,
     * the same four characters a browser reads when it decides what a file
     * is. Everything else is judged exactly the way the image rule judged it:
     * by the pixels GD can actually see.
     *
     * The file itself stays HEIC in storage; Cloudinary turns it into a WebP
     * at delivery (MediaStorage), so the stored URL draws in every browser.
     */
    private function registerPhotoRule(): void
    {
        Validator::extend(
            'photo',
            function (string $attribute, mixed $value): bool {
                if (! $value instanceof UploadedFile || ! is_string($value->getRealPath()) || ! is_file($value->getRealPath())) {
                    return false;
                }

                if (in_array(strtolower((string) $value->getClientOriginalExtension()), ['heic', 'heif'], true)) {
                    $box = (string) @file_get_contents($value->getRealPath(), false, null, 4, 12);

                    return (bool) preg_match('/^ftyp(heic|heix|heif|hevc|hevx|mif1|msf1)/', $box);
                }

                return @getimagesize($value->getRealPath()) !== false;
            },
            'The :attribute must be an image.',
        );
    }

    /**
     * How often the front door may be knocked on.
     *
     * Two limits on signing in, because they stop different things. The narrow
     * one counts a single account from a single address - five wrong passwords
     * a minute is already a script, and a person who has forgotten which
     * password they used never reaches it. The wide one counts one address
     * whatever account it names, so an attacker cannot dodge the narrow limit
     * by walking a list of emails.
     *
     * Signing out is limited too: it revokes a token, and a client stuck in a
     * retry loop should not be able to keep the database busy doing it.
     *
     * Applied in routes/api.php with `throttle:login` / `throttle:logout`; a
     * request over the limit gets a 429 (see bootstrap/app.php for the body).
     */
    private function defineRateLimits(): void
    {
        RateLimiter::for('login', function (Request $request) {
            $email = Str::lower((string) $request->input('email'));

            return [
                Limit::perMinute(5)->by($email.'|'.$request->ip()),
                Limit::perMinute(20)->by($request->ip()),
            ];
        });

        RateLimiter::for('logout', function (Request $request) {
            return Limit::perMinute(10)->by($request->user()?->id ?: $request->ip());
        });
    }
}
