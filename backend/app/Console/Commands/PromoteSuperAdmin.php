<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class PromoteSuperAdmin extends Command
{
    protected $signature = 'user:super-admin 
                            {email? : Email of the user to promote or create}
                            {--password= : Password to set if creating or updating}
                            {--name= : Name of the user if creating}';

    protected $description = 'Promote an existing user to Super Admin (Developer) role, or create a new super admin';

    public function handle(): int
    {
        $email = $this->argument('email') ?? $this->ask('Enter user email');

        if (! $email) {
            $this->error('Email is required.');
            return self::FAILURE;
        }

        $user = User::where('email', $email)->first();

        if ($user) {
            $user->role = User::ROLE_SUPER_ADMIN;
            if ($password = $this->option('password')) {
                $user->password = $password;
            }
            $user->save();

            $this->info("User '{$user->email}' (ID: {$user->id}) is now a Super Admin!");
            return self::SUCCESS;
        }

        $name = $this->option('name') ?? 'Developer Super Admin';
        $password = $this->option('password') ?? 'password';

        $user = User::create([
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'role' => User::ROLE_SUPER_ADMIN,
        ]);

        $this->info("Super Admin '{$user->email}' created successfully!");
        return self::SUCCESS;
    }
}
