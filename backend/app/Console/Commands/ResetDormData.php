<?php

namespace App\Console\Commands;

use App\Models\User;
use Database\Seeders\AdminOnlySeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Throw the application's data away and leave one account behind: the admin.
 *
 *   php artisan dormpay:reset-data          asks first
 *   php artisan dormpay:reset-data --force  no question (what a script calls)
 *
 * Every table that holds dorm data is emptied - students, bills, payments,
 * rooms, meetings, chats, notifications - while the office's own admin account
 * is kept (the default account is created only when there is no admin at all),
 * and the default settings are restored. `migrations` is left untouched, so the
 * schema survives and nothing has to be migrated again.
 *
 * On the Render deployment this is not usually needed: the SQLite file lives in
 * the container, so every deploy already starts from an empty database and the
 * entrypoint seeds just the admin. It is the command for a local MySQL or any
 * database that outlives a deploy.
 */
class ResetDormData extends Command
{
    protected $signature = 'dormpay:reset-data
                            {--force : skip the confirmation prompt}';

    protected $description = 'Delete every record (students, bills, rooms, ...) and keep only one admin account';

    /**
     * Child tables first: with foreign keys switched off the order does not
     * matter, but reading it top-down shows what is being removed. Two tables
     * are deliberately absent: `migrations`, because the schema has to stay,
     * and `users`, which handle() empties itself so one admin can survive.
     */
    private const TABLES = [
        'conversation_participants',
        'messages',
        'conversations',
        'meeting_attendances',
        'meetings',
        'notifications',
        'documents',
        'announcements',
        'maintenance_requests',
        'payments',
        'bills',
        'monthly_discounts',
        'students',
        'leader_floors',
        'personal_access_tokens',
        'password_reset_tokens',
        'sessions',
        'cache',
        'cache_locks',
        'jobs',
        'job_batches',
        'failed_jobs',
        'beds',
        'rooms',
        'floors',
        'buildings',
        'dorms',
    ];

    public function handle(): int
    {
        if (! $this->option('force') && ! $this->confirm(
            'This deletes every student, bill, room and user except one admin. Continue?'
        )) {
            $this->warn('Nothing was changed.');

            return self::SUCCESS;
        }

        // The account that stays: the office's own admin, the oldest one when
        // there is more than one. Settings are configuration rather than data,
        // so they are left in place (and topped up below if any are missing).
        $admin = User::where('role', 'admin')->orderBy('id')->first();
        $before = User::count();
        $keptId = $admin?->id;

        // Foreign keys off while the tables are emptied: nothing may block a
        // delete because a row it points at is still on the way out.
        Schema::disableForeignKeyConstraints();

        $wiped = 0;

        foreach (self::TABLES as $table) {
            if (Schema::hasTable($table)) {
                DB::table($table)->truncate();
                $wiped++;
            }
        }

        // users is not in the list above: the admin survives, every other
        // account - leaders, students, a second admin - goes.
        if (Schema::hasTable('users')) {
            if ($keptId) {
                DB::table('users')->where('id', '!=', $keptId)->delete();
            } else {
                DB::table('users')->truncate();
            }
        }

        Schema::enableForeignKeyConstraints();

        // Back to a known state: the default settings if any went missing, and
        // the admin account only when there was none to keep.
        (new AdminOnlySeeder)->seedSettings();

        if (! $admin) {
            $this->call('db:seed', [
                '--class' => AdminOnlySeeder::class,
                '--force' => true,
            ]);
        }

        $this->info(sprintf(
            'Cleared %d table(s); %d account(s) existed before. %d admin account(s) remain.',
            $wiped,
            $before,
            User::where('role', 'admin')->count(),
        ));

        if ($admin) {
            $this->line('Kept admin: '.$admin->email);
        }

        return self::SUCCESS;
    }
}
