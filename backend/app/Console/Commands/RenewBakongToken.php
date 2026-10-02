<?php

namespace App\Console\Commands;

use App\Services\BakongService;
use Illuminate\Console\Command;

/**
 * A Bakong Open API token is only valid for 90 days. When the QR calls start
 * answering "Unauthorized", run this: it fetches a fresh token and saves it to
 * .env, so nothing else has to change.
 *
 *   php artisan bakong:renew-token
 */
class RenewBakongToken extends Command
{
    protected $signature = 'bakong:renew-token';

    protected $description = 'Fetch a new Bakong Open API token (valid 90 days) and save it to .env';

    public function handle(): int
    {
        $result = BakongService::renewToken();

        if (! $result['ok']) {
            $this->error('Could not renew the token: '.$result['message']);

            return self::FAILURE;
        }

        $this->info('New token saved to .env: '.substr((string) $result['token'], 0, 24).'...');
        $this->call('config:clear');
        $this->line('Configuration cache cleared - the app uses the new token from now on.');

        return self::SUCCESS;
    }
}
