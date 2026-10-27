<?php

namespace Tests\Feature;

use App\Models\Dorm;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * dormpay:reset-data is the command that empties a database which outlives a
 * deploy, so the two things it must never get wrong are covered here: what
 * survives a run, and what --super-admin-only leaves behind.
 */
class ResetDormDataTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_keeps_staff_accounts_and_drops_every_other_row(): void
    {
        $superAdmin = $this->makeUser('super@example.com', User::ROLE_SUPER_ADMIN);
        $admin = $this->makeUser('office@example.com', User::ROLE_ADMIN);
        $student = $this->makeUser('student@example.com', User::ROLE_STUDENT);

        Dorm::create(['name' => 'Dorm A', 'code' => 'DORM-A']);

        // An audit trail entry and a banned address: both point at the data
        // that is about to go, so a reset has to take them with it.
        DB::table('audit_logs')->insert([
            'user_id' => $student->id,
            'user_name' => $student->name,
            'action' => 'test_action',
            'description' => 'row that must not survive the reset',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('banned_ips')->insert([
            'ip_address' => '203.0.113.9',
            'reason' => 'test',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->artisan('dormpay:reset-data', ['--force' => true])->assertExitCode(0);

        $this->assertSame(
            [$superAdmin->id, $admin->id],
            User::orderBy('id')->pluck('id')->all(),
            'the super admin and the office admin are the only accounts left',
        );
        $this->assertSame(0, Dorm::count());
        $this->assertSame(0, DB::table('audit_logs')->count());
        $this->assertSame(0, DB::table('banned_ips')->count());

        // The schema survives and the billing defaults are back in place.
        $this->assertTrue(Schema::hasTable('users'));
        $this->assertSame('USD', Setting::where('key', 'currency')->value('value'));
    }

    public function test_super_admin_only_drops_the_office_admin_too(): void
    {
        $superAdmin = $this->makeUser('super@example.com', User::ROLE_SUPER_ADMIN);
        $this->makeUser('office@example.com', User::ROLE_ADMIN);
        $this->makeUser('leader@example.com', User::ROLE_LEADER);

        $this->artisan('dormpay:reset-data', ['--force' => true, '--super-admin-only' => true])
            ->assertExitCode(0);

        $this->assertSame([$superAdmin->id], User::pluck('id')->all());
        $this->assertSame(0, User::where('role', User::ROLE_ADMIN)->count());
    }

    public function test_super_admin_only_creates_one_when_the_table_would_be_empty(): void
    {
        $this->makeUser('student@example.com', User::ROLE_STUDENT);

        $this->artisan('dormpay:reset-data', ['--force' => true, '--super-admin-only' => true])
            ->assertExitCode(0);

        $this->assertSame(1, User::count());
        $this->assertSame(User::ROLE_SUPER_ADMIN, User::first()->role);
        $this->assertSame('superadmin@dormpay.com', User::first()->email);
    }

    private function makeUser(string $email, string $role): User
    {
        return User::create([
            'name' => ucfirst($role) . ' Person',
            'email' => $email,
            'password' => 'secret123',
            'role' => $role,
            'approval_status' => 'approved',
        ]);
    }
}
