<?php

namespace App\Console\Commands;

use App\Models\User;
use Database\Seeders\AdminOnlySeeder;
use Database\Seeders\SuperAdminOnlySeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Throw the application's data away and leave the staff accounts behind.
 *
 *   php artisan dormpay:reset-data          asks first
 *   php artisan dormpay:reset-data --force  no question (what a script calls)
 *
 *   php artisan dormpay:reset-data --super-admin-only
 *       the same wipe, but a super admin is the only account that survives
 *
 * Every table that holds dorm data is emptied - students, bills, payments,
 * rooms, meetings, chats, notifications, audit logs - while the office's own
 * staff accounts are kept (a default account is created only when there is
 * none at all), and the default settings are restored. `migrations` is left
 * untouched, so the schema survives and nothing has to be migrated again.
 *
 * On the Render deployment this is not usually needed: the SQLite file lives in
 * the container, so every deploy already starts from an empty database and the
 * entrypoint seeds just the admin. It is the command for a local MySQL or any
 * database that outlives a deploy - emptying a database before the app is
 * pointed at it, for example:
 *
 *   php artisan dormpay:reset-data --force --super-admin-only
 */
class ResetDormData extends Command
{
    protected $signature = 'dormpay:reset-data
                            {--force : skip the confirmation prompt}
                            {--super-admin-only : keep super_admin accounts only, drop office admins too}';

    protected $description = 'Delete every record (students, bills, rooms, ...) and keep only the staff accounts';

    /**
     * Child tables first: with foreign keys switched off the order does not
     * matter, but reading it top-down shows what is being removed. Two tables
     * are deliberately absent: `migrations`, because the schema has to stay,
     * and `users`, which handle() empties itself so the staff can survive.
     *
     * The audit trail and the IP ban list are dorm data like any other: they
     * point at accounts and addresses that are about to disappear, so a reset
     * that left them behind would describe a dorm that no longer exists.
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
        'audit_logs',
        'banned_ips',
        'beds',
        'rooms',
        'floors',
        'buildings',
        'dorms',
    ];

    public function handle(): int
    {
        $superAdminOnly = (bool) $this->option('super-admin-only');

        if (! $this->option('force') && ! $this->confirm(
            'This deletes every student, bill, room and user except '
                . ($superAdminOnly ? 'one super admin.' : 'one admin.')
                . ' Continue?'
        )) {
            $this->warn('Nothing was changed.');

            return self::SUCCESS;
        }

        // The accounts that stay: super_admin and admin accounts - or, with
        // --super-admin-only, the super admins alone.
        $keptRoles = $superAdminOnly
            ? [User::ROLE_SUPER_ADMIN]
            : [User::ROLE_SUPER_ADMIN, User::ROLE_ADMIN];

        $keptIds = User::whereIn('role', $keptRoles)->pluck('id')->all();
        $before = User::count();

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

        // users is not in the list above: the kept accounts survive.
        if (Schema::hasTable('users')) {
            if (! empty($keptIds)) {
                DB::table('users')->whereNotIn('id', $keptIds)->delete();
            } else {
                DB::table('users')->truncate();
            }
        }

        Schema::enableForeignKeyConstraints();

        // Back to a known state: the default settings if any went missing, and
        // the account only when there was none to keep. A --super-admin-only
        // run must not hand an office admin back, so it seeds from
        // SuperAdminOnlySeeder instead of AdminOnlySeeder.
        (new AdminOnlySeeder)->seedSettings();

        if (empty($keptIds)) {
            $this->call('db:seed', [
                '--class' => $superAdminOnly ? SuperAdminOnlySeeder::class : AdminOnlySeeder::class,
                '--force' => true,
            ]);
        }

        $this->info(sprintf(
            'Cleared %d table(s); %d account(s) existed before. %d %s account(s) remain.',
            $wiped,
            $before,
            User::whereIn('role', $keptRoles)->count(),
            $superAdminOnly ? 'super admin' : 'staff admin/super-admin',
        ));

        return self::SUCCESS;
    }
}
