<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

/*
| Payment day: the whole dorm is on one Wi-Fi, so every resident reaches us from
| the same IP. The shield's per-minute budget must belong to each signed-in
| person, not to the address they share - otherwise sixty KHQR sheets polling
| /bakong/check refuse each other with 429.
*/
class SharedIpRateLimitTest extends TestCase
{
    use RefreshDatabase;

    private function resident(string $email): User
    {
        return User::create([
            'name' => 'Resident '.$email,
            'email' => $email,
            'password' => 'secret123',
            'role' => 'admin',
            'approval_status' => 'approved',
        ]);
    }

    private function tightBudget(int $rpm): void
    {
        Cache::put('dormpay_security_config', array_merge(
            \App\Services\SecurityManager::defaultConfig(),
            ['rate_limit_rpm' => $rpm],
        ), 300);
    }

    public function test_residents_on_one_ip_each_get_their_own_budget(): void
    {
        $this->tightBudget(10);

        $first = $this->resident('first@example.com')->createToken('t')->plainTextToken;
        $second = $this->resident('second@example.com')->createToken('t')->plainTextToken;

        for ($i = 0; $i < 10; $i++) {
            $this->withToken($first)->getJson('/api/me')->assertOk();
        }

        // The first resident has spent their minute...
        $this->withToken($first)->getJson('/api/me')->assertStatus(429);

        // ...and the next one on the same Wi-Fi is not affected.
        $this->app['auth']->forgetGuards();
        $this->withToken($second)->getJson('/api/me')->assertOk();
    }

    public function test_anonymous_callers_are_still_counted_per_ip(): void
    {
        $this->tightBudget(10);

        for ($i = 0; $i < 10; $i++) {
            $this->getJson('/api/auth/google/status');
        }

        $this->getJson('/api/auth/google/status')->assertStatus(429);
    }
}
