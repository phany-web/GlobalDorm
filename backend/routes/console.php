<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

// KHQR payments whose payer closed the tab are still booked (KhqrSettlement).
// Needs `php artisan schedule:run` every minute (cron / the host's scheduler);
// web traffic also drives a lighter version of it - see AppServiceProvider.
Schedule::command('bakong:reconcile')->everyMinute()->withoutOverlapping();

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');
