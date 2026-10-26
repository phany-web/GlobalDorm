<?php

namespace App\Providers;

use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;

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
}
