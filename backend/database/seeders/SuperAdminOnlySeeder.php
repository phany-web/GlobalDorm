<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * The smallest database that can still be signed into: the billing defaults
 * and one account - the developer super admin. No office admin, no demo dorm,
 * no sample students.
 *
 * AdminOnlySeeder is the normal fresh-install seed and leaves an office admin
 * behind as well. This one exists for a database that must hold nothing but the
 * super admin, which is what `dormpay:reset-data --super-admin-only` restores
 * when it finds no account to keep.
 */
class SuperAdminOnlySeeder extends Seeder
{
    public function run(): void
    {
        // The same billing / dorm defaults every other seeder writes: a dorm
        // with no settings cannot price a room or print an invoice.
        (new AdminOnlySeeder)->seedSettings();

        if (User::where('role', User::ROLE_SUPER_ADMIN)->doesntExist()) {
            User::create([
                'name' => 'Developer Super Admin',
                'email' => 'superadmin@dormpay.com',
                'password' => 'password',
                'role' => User::ROLE_SUPER_ADMIN,
                'phone' => '+855 99 999 999',
            ]);
        }

        $this->command?->info('One super admin account is in place, no other data.');
        $this->command?->info('Super admin login: superadmin@dormpay.com / password');
    }
}
