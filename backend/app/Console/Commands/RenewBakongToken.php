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

    protected $description = 'Fetch a new Bakong Open API token (valid 90 days) for every configured key and save them to .env';

    public function handle(): int
    {
        $result = BakongService::renewToken();

        foreach ($result['results'] as $row) {
            $row['ok']
                ? $this->info("Key #{$row['key']}: renewed")
                : $this->warn("Key #{$row['key']}: {$row['message']}");
        }

        if (! $result['ok']) {
            $this->error('Could not renew any token: '.$result['message']);

            return self::FAILURE;
        }

        $this->info($result['message']);
        $this->call('config:clear');
        $this->line('Configuration cache cleared - the app uses the new token from now on.');

        return self::SUCCESS;
    }
}
