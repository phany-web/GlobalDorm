<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * The product changed its name from DormPay to GSCDorm.
 *
 * The dorm's own name is not in the PHP any more: it is the `dorm_name` row of
 * `settings`, which is what the sidebar, the browser tab, the invoices and the
 * receipts read. A deploy therefore changes every label around it but leaves
 * the name on screen untouched, so this rewrites the rows that still carry the
 * old one.
 *
 * Only the exact seeded values are replaced - a name the office typed itself is
 * never guessed at, and the accounts (superadmin@dormpay.com and friends) keep
 * their addresses, because those are logins, not labels.
 */
return new class extends Migration
{
    /** What the seeders used to write, and what they write now. */
    private const RENAMES = [
        ['settings', 'value', 'DormPay Student Housing', 'GSCDorm Student Housing'],
        ['settings', 'value', 'DormPay', 'GSCDorm'],
        ['users', 'name', 'DormPay Admin', 'GSCDorm Admin'],
        ['notifications', 'title', 'Welcome to DormPay!', 'Welcome to GSCDorm!'],
    ];

    public function up(): void
    {
        $this->rename(self::RENAMES);

        // `SettingController` caches the app settings for ten minutes; without
        // this the old name would survive the deploy that removed it.
        Cache::forget('dormpay_app_settings');
    }

    public function down(): void
    {
        $this->rename(array_map(
            fn (array $row) => [$row[0], $row[1], $row[3], $row[2]],
            self::RENAMES,
        ));

        Cache::forget('dormpay_app_settings');
    }

    /**
     * @param  array<int, array{0: string, 1: string, 2: string, 3: string}>  $rows
     */
    private function rename(array $rows): void
    {
        foreach ($rows as [$table, $column, $from, $to]) {
            DB::table($table)
                ->where($column, $from)
                ->update([$column => $to, 'updated_at' => now()]);
        }
    }
};
