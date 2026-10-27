<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| The front door is not open to a script
|--------------------------------------------------------------------------
| AppServiceProvider::defineRateLimits() defines two limits on signing in and
| one on signing out; routes/api.php attaches them. These tests are the promise
| those two files make: a person who mistypes still gets in, a script does not,
| and "/dashboard" is not an address any more.
*/
class AuthThrottleTest extends TestCase
{
    use RefreshDatabase;

    private function account(string $email = 'tenant@example.com', string $password = 'secret123'): User
    {
        return User::create([
            'name' => 'Test Tenant',
            'email' => $email,
            'password' => $password,
            'role' => 'admin',
            'approval_status' => 'approved',
        ]);
    }

    public function test_signing_in_stops_after_five_wrong_passwords_for_the_same_account(): void
    {
        $user = $this->account();

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->postJson('/api/login', [
                'email' => $user->email,
                'password' => 'not-the-password',
            ])->assertStatus(422);
        }

        // The sixth try is refused before the password is even read - correct
        // password or not, the answer is the same one.
        $response = $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'secret123',
        ]);

        $response->assertStatus(429);
        $response->assertJsonPath('code', 'too_many_attempts');
        $response->assertJsonStructure(['message', 'code', 'retry_after']);
        $this->assertNotNull($response->headers->get('Retry-After'));

        // Five failures leave the account itself alone: the password still works
        // once the minute is up.
        $this->travel(61)->seconds();

        $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'secret123',
        ])->assertOk()->assertJsonStructure(['token', 'user']);
    }

    public function test_one_account_s_failures_do_not_lock_out_another(): void
    {
        $noisy = $this->account('noisy@example.com');
        $quiet = $this->account('quiet@example.com');

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->postJson('/api/login', [
                'email' => $noisy->email,
                'password' => 'not-the-password',
            ])->assertStatus(422);
        }

        $this->postJson('/api/login', [
            'email' => $quiet->email,
            'password' => 'secret123',
        ])->assertOk();
    }

    public function test_signing_out_is_limited_per_account(): void
    {
        $user = $this->account();

        for ($attempt = 1; $attempt <= 10; $attempt++) {
            // A fresh token each time: signing out revokes the one it was given,
            // and the limit counts the account, not the token.
            $token = $user->createToken('logout-'.$attempt)->plainTextToken;

            $this->withToken($token)->postJson('/api/logout')->assertOk();
        }

        $token = $user->createToken('logout-eleven')->plainTextToken;

        $this->withToken($token)->postJson('/api/logout')->assertStatus(429);
    }

    public function test_the_dashboard_is_not_at_dashboard_any_more(): void
    {
        $this->withoutVite();

        $this->get('/dashboard')->assertNotFound();
        $this->get('/dashboard/students')->assertNotFound();

        // The address it really answers on: one random segment, then the page.
        $this->get('/'.config('app.admin_path').'/students')->assertOk();
    }
}
