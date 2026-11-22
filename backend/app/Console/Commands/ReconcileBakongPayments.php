<?php

namespace App\Console\Commands;

use App\Services\KhqrSettlement;
use Illuminate\Console\Command;

/**
 * Books KHQR payments whose payer stopped watching: asks Bakong about every
 * outstanding code that is due and records the ones that were paid.
 * Scheduled every minute in routes/console.php.
 *
 *   php artisan bakong:reconcile
 */
class ReconcileBakongPayments extends Command
{
    protected $signature = 'bakong:reconcile {--limit=20 : Most codes to ask about in one run}';

    protected $description = 'Ask Bakong about outstanding KHQR codes and book the ones that were paid';

    public function handle(): int
    {
        $summary = KhqrSettlement::reconcile((int) $this->option('limit'));

        $this->info("Checked {$summary['checked']}, booked {$summary['paid']}, expired {$summary['expired']}"
            .($summary['limited'] ? ' - stopped: every Bakong key is at its limit' : ''));

        return self::SUCCESS;
    }
}
