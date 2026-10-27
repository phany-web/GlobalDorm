<?php

namespace Database\Seeders;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * A database with nobody in it is a login page nobody can pass, so a fresh
 * install gets exactly one account: the office admin. No demo dorm, no sample
 * students, no bills, no rooms - the office adds its own once it is in.
 *
 * This is what a deploy seeds when the SQLite file comes up empty
 * (docker/php/entrypoint.sh). The full demo data is still one command away:
 * SEED_DEMO=true, or `php artisan db:seed` by hand.
 */
class AdminOnlySeeder extends Seeder
{
    public function run(): void
    {
        $this->seedSettings();

        if (User::where('role', 'super_admin')->doesntExist()) {
            User::create([
                'name' => 'Developer Super Admin',
                'email' => 'superadmin@dormpay.com',
                'password' => 'password',
                'role' => 'super_admin',
                'phone' => '+855 99 999 999',
            ]);
        }

        if (User::where('role', 'admin')->doesntExist()) {
            User::create([
                'name' => 'GSCDorm Admin',
                'email' => 'admin@dormpay.com',
                'password' => 'password',
                'role' => 'admin',
                'phone' => '+855 12 345 678',
            ]);
        }

        $this->command?->info('One admin account is in place, no demo data.');
        $this->command?->info('Admin login: admin@dormpay.com / password');
    }

    /**
     * The same defaults DatabaseSeeder writes, kept identical on purpose: a
     * fresh install has to be able to price a room and print a dorm name.
     *
     * Public because ResetDormData restores the defaults itself when the admin
     * it keeps means this seeder's run() never fires.
     */
    public function seedSettings(): void
    {
        $settings = [
            ['key' => 'dorm_name', 'value' => 'GSCDorm Student Housing', 'group' => 'general'],
            ['key' => 'currency', 'value' => 'USD', 'group' => 'billing'],
            ['key' => 'khr_exchange_rate', 'value' => '4100', 'group' => 'billing'],
            ['key' => 'electricity_rate', 'value' => '0.25', 'group' => 'billing'],
            ['key' => 'room_rate_solo', 'value' => '60', 'group' => 'billing'],
            ['key' => 'room_rate_shared', 'value' => '10', 'group' => 'billing'],
            ['key' => 'water_rate', 'value' => '2.5', 'group' => 'billing'],
            ['key' => 'internet_fee', 'value' => '10', 'group' => 'billing'],
            ['key' => 'cleaning_fee', 'value' => '5', 'group' => 'billing'],
            ['key' => 'late_fee_per_day', 'value' => '1', 'group' => 'billing'],
        ];

        foreach ($settings as $setting) {
            Setting::firstOrCreate(['key' => $setting['key']], $setting);
        }
    }
}
