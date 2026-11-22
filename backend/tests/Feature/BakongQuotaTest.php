<?php

namespace Tests\Feature;

use App\Models\Bill;
use App\Models\KhqrRequest;
use App\Models\Student;
use App\Models\User;
use App\Services\BakongService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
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
            'services.bakong.tokens' => [],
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
        $this->assertStringContainsString('daily limit of 100 checks', (string) $response->json('message'));
    }

    public function test_the_limit_message_counts_every_key(): void
    {
        config(['services.bakong.token' => null, 'services.bakong.tokens' => ['k1', 'k2', 'k3', 'k4', 'k5']]);
        $this->fakeKeys(array_fill_keys(['k1', 'k2', 'k3', 'k4', 'k5'], 'limit'));

        $response = $this->asStudent()->postJson('/api/bakong/check', $this->payload());

        $response->assertJsonPath('limited', true);
        $this->assertStringContainsString('daily limit of 500 checks', (string) $response->json('message'));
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

    public function test_a_spent_key_hands_the_same_call_to_the_next_key(): void
    {
        config(['services.bakong.token' => null, 'services.bakong.tokens' => ['key-a', 'key-b', 'key-c']]);
        $this->fakeKeys(['key-a' => 'limit', 'key-b' => 'ok', 'key-c' => 'ok']);

        $response = $this->asStudent()->postJson('/api/bakong/check', $this->payload());

        $response->assertJsonPath('limited', false);
        $response->assertJsonPath('message', 'Transaction could not be found.');
        $this->assertSame(['key-a', 'key-b'], $this->tokensSent());
    }

    public function test_a_spent_key_is_skipped_on_the_next_call(): void
    {
        config(['services.bakong.token' => null, 'services.bakong.tokens' => ['key-a', 'key-b']]);
        $this->fakeKeys(['key-a' => 'limit', 'key-b' => 'ok']);

        BakongService::checkByMd5(str_repeat('a', 32));
        BakongService::checkByMd5(str_repeat('b', 32));

        // key-a is asked once, then left alone while it cools down.
        $this->assertSame(['key-a', 'key-b', 'key-b'], $this->tokensSent());
        $this->assertFalse(BakongService::keyStatus()[0]['available']);
        $this->assertSame('limit', BakongService::keyStatus()[0]['reason']);
    }

    public function test_an_unauthorized_key_is_rotated_past_too(): void
    {
        config(['services.bakong.token' => null, 'services.bakong.tokens' => ['key-a', 'key-b']]);
        $this->fakeKeys(['key-a' => 'unauthorized', 'key-b' => 'ok']);

        $result = BakongService::checkByMd5(str_repeat('a', 32));

        $this->assertSame('Transaction could not be found.', $result['responseMessage']);
        $this->assertSame('unauthorized', BakongService::keyStatus()[0]['reason']);
    }

    public function test_the_limit_is_only_reported_when_every_key_is_spent(): void
    {
        config(['services.bakong.token' => null, 'services.bakong.tokens' => ['key-a', 'key-b']]);
        $this->fakeKeys(['key-a' => 'limit', 'key-b' => 'limit']);

        $first = BakongService::checkByMd5(str_repeat('a', 32));
        $this->assertTrue(BakongService::isRateLimited($first));

        // Every key is cooling down: nothing more is sent, and it still reads as the limit.
        $second = BakongService::checkByMd5(str_repeat('a', 32));
        $this->assertTrue(BakongService::isRateLimited($second));
        $this->assertCount(2, $this->tokensSent());
    }

    /** @param  array<string, 'ok'|'limit'|'unauthorized'>  $keys */
    private function fakeKeys(array $keys): void
    {
        Http::fake(function (Request $request) use ($keys) {
            $token = substr((string) $request->header('Authorization')[0], 7);

            return match ($keys[$token] ?? 'unauthorized') {
                'ok' => Http::response(['responseCode' => 1, 'responseMessage' => 'Transaction could not be found.', 'data' => null]),
                'limit' => Http::response(['responseCode' => 1, 'responseMessage' => 'Daily request limit of 100 exceeded. Please try again tomorrow.', 'data' => null]),
                'unauthorized' => Http::response('Unauthorized', 401),
            };
        });
    }

    /** @return list<string> The bearer token of every request sent, in order. */
    private function tokensSent(): array
    {
        return Http::recorded()
            ->map(fn ($pair) => substr((string) $pair[0]->header('Authorization')[0], 7))
            ->values()
            ->all();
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

        // The code the sheet is checking, as khqr() would have stored it.
        KhqrRequest::create([
            'bill_id' => $this->bill->id,
            'md5' => str_repeat('a', 32),
            'amount' => 100,
            'currency' => 'USD',
            'amount_usd' => 100,
            'expires_at' => now()->addMinutes(15),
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
