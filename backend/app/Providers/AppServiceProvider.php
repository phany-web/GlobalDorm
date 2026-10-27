<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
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
