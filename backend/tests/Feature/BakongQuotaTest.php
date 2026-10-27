<?php

namespace Tests\Feature;

use App\Models\Bill;
use App\Models\Student;
use App\Models\User;
use App\Services\BakongService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Bakong's public API answers `responseCode: 1` for two very different things:
 *
 *   "Transaction could not be found."            -> keep asking, the money may still land
 *   "Daily request limit of 100 exceeded..."     -> stop asking, everything is refused today
 *
 * The sheet used to treat both as "not yet" and pressed once a second, which spent
 * the whole 100-call day in under two minutes - and then a transfer that really did
 * arrive could never be seen. This pins the distinction on the wire.
 */
class BakongQuotaTest extends TestCase
{
    use RefreshDatabase;

    /** The invoice the student is paying in these tests. */
    private ?Bill $bill = null;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.bakong.token' => 'test-token',
            'services.bakong.account_id' => 'office@bkrt',
            'services.bakong.account_name' => 'Global Student Centre',
            'services.bakong.api_url' => 'https://api-bakong.nbc.gov.kh',
            'services.bakong.verify_ssl' => false,
        ]);
    }

    public function test_check_reports_when_the_daily_limit_is_used_up(): void
    {
        Http::fake([
            'api-bakong.nbc.gov.kh/*' => Http::response([
                'responseCode' => 1,
                'responseMessage' => 'Daily request limit of 100 exceeded. Please try again tomorrow.',
                'data' => null,
            ]),
        ]);

        $response = $this->asStudent()->postJson('/api/bakong/check', $this->payload());

        $response->assertOk();
        $response->assertJsonPath('paid', false);
        $response->assertJsonPath('limited', true);
        $this->assertStringContainsString('daily limit', (string) $response->json('message'));
    }

    public function test_a_plain_not_found_is_not_mistaken_for_the_daily_limit(): void
    {
        Http::fake([
            'api-bakong.nbc.gov.kh/*' => Http::response([
                'responseCode' => 1,
                'responseMessage' => 'Transaction could not be found.',
                'data' => null,
            ]),
        ]);

        $response = $this->asStudent()->postJson('/api/bakong/check', $this->payload());

        $response->assertOk();
        $response->assertJsonPath('paid', false);
        $response->assertJsonPath('limited', false);
        $response->assertJsonPath('message', 'Transaction could not be found.');
    }

    public function test_the_service_reads_the_limit_off_the_message_not_the_code(): void
    {
        $this->assertTrue(BakongService::isRateLimited([
            'responseCode' => 1,
            'responseMessage' => 'Daily request limit of 100 exceeded. Please try again tomorrow.',
        ]));

        $this->assertFalse(BakongService::isRateLimited([
            'responseCode' => 1,
            'responseMessage' => 'Transaction could not be found.',
        ]));

        // A confirmed payment outranks any wording.
        $this->assertFalse(BakongService::isRateLimited([
            'responseCode' => 0,
            'responseMessage' => 'Success',
            'data' => ['hash' => 'abc'],
        ]));
    }

    /** A bill that still owes money, and a token for the student who owns it. */
    private function asStudent(): static
    {
        $user = User::create([
            'name' => 'Student Person',
            'email' => 'khqr@example.com',
            'password' => 'secret123',
            'role' => 'student',
            'approval_status' => 'approved',
        ]);

        $student = Student::create([
            'user_id' => $user->id,
            'student_id' => 'STU900',
            'full_name' => $user->name,
            'gender' => 'male',
        ]);

        $this->bill = Bill::create([
            'student_id' => $student->id,
            'bill_number' => 'INV-KHQR-1',
            'month' => 'October',
            'year' => (int) date('Y'),
            'monthly_rent' => 100,
            'total_due' => 100,
            'remaining_balance' => 100,
            'status' => 'unpaid',
            'due_date' => date('Y-m-d'),
        ]);

        return $this->withToken($user->createToken('test')->plainTextToken);
    }

    /** @return array<string, mixed> */
    private function payload(): array
    {
        return [
            'md5' => str_repeat('a', 32),
            'bill_id' => $this->bill->id,
            'amount' => 100,
            'currency' => 'USD',
        ];
    }
}
