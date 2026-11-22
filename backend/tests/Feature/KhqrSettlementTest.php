<?php

namespace Tests\Feature;

use App\Models\Bill;
use App\Models\KhqrRequest;
use App\Models\Payment;
use App\Models\Student;
use App\Models\User;
use App\Services\KhqrSettlement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * "The money arrived but the bill was never updated": a KHQR used to be booked
 * only if the payer's own tab happened to ask Bakong after the transfer. These
 * pin the server-side record of every code and the reconcile that books it.
 */
class KhqrSettlementTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Bill $bill;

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

        $this->user = User::create([
            'name' => 'Student Person',
            'email' => 'settle@example.com',
            'password' => 'secret123',
            'role' => 'student',
            'approval_status' => 'approved',
        ]);

        $student = Student::create([
            'user_id' => $this->user->id,
            'student_id' => 'STU902',
            'full_name' => $this->user->name,
            'gender' => 'male',
        ]);

        $this->bill = Bill::create([
            'student_id' => $student->id,
            'bill_number' => 'INV-SET-1',
            'month' => 'November',
            'year' => (int) date('Y'),
            'monthly_rent' => 100,
            'total_due' => 100,
            'remaining_balance' => 100,
            'status' => 'unpaid',
            'due_date' => date('Y-m-d'),
        ]);
    }

    public function test_issuing_a_code_remembers_it_on_the_server(): void
    {
        $this->fakeBakong('missing');

        $qr = $this->asStudent()->postJson('/api/bakong/khqr', ['bill_id' => $this->bill->id, 'amount' => 40])->json();

        $this->assertDatabaseHas('khqr_requests', [
            'md5' => $qr['md5'],
            'bill_id' => $this->bill->id,
            'amount_usd' => 40,
            'status' => 'pending',
        ]);
    }

    public function test_a_paid_code_is_booked_even_when_the_payer_never_checks_again(): void
    {
        $khqr = $this->code(40);
        $this->fakeBakong('paid');

        $this->artisan('bakong:reconcile')->assertSuccessful();

        $this->assertSame('paid', $khqr->fresh()->status);
        $this->assertSame(1, Payment::count());
        $this->assertEquals(60, $this->bill->fresh()->remaining_balance);
    }

    public function test_many_payers_at_once_are_all_booked(): void
    {
        $codes = collect(range(1, 6))->map(fn ($i) => $this->code(10, md5("code-$i")));
        $this->fakeBakong('paid');

        $this->artisan('bakong:reconcile')->assertSuccessful();

        $codes->each(fn ($khqr) => $this->assertSame('paid', $khqr->fresh()->status));
        $this->assertSame(6, Payment::count());
        $this->assertEquals(40, $this->bill->fresh()->remaining_balance);
    }

    public function test_the_amount_booked_is_the_one_issued_not_the_one_the_browser_sends(): void
    {
        $this->code(1);
        $this->fakeBakong('paid');

        // Paid a $1 code, claims $100.
        $this->asStudent()->postJson('/api/bakong/check', [
            'md5' => str_repeat('c', 32),
            'bill_id' => $this->bill->id,
            'amount' => 100,
            'currency' => 'USD',
        ])->assertJsonPath('paid', true);

        $this->assertEquals(1, Payment::first()->amount);
        $this->assertEquals(99, $this->bill->fresh()->remaining_balance);
    }

    public function test_a_leaders_role_bill_is_booked_when_paid(): void
    {
        $this->user->update(['role' => 'leader']);

        $this->test_a_role_bill_with_no_student_is_booked_when_paid();
    }

    public function test_a_role_bill_with_no_student_is_booked_when_paid(): void
    {
        // BILL-NOV2026-U113-...: addressed to the account, no student record.
        $roleBill = Bill::create([
            'user_id' => $this->user->id,
            'bill_number' => 'BILL-NOV2026-U'.$this->user->id.'-TEST',
            'month' => 'November',
            'year' => (int) date('Y'),
            'monthly_rent' => 0.01,
            'total_due' => 0.01,
            'remaining_balance' => 0.01,
            'status' => 'unpaid',
            'due_date' => date('Y-m-d'),
        ]);
        $this->fakeBakong('paid');

        $qr = $this->asStudent()->postJson('/api/bakong/khqr', ['bill_id' => $roleBill->id])->assertOk()->json();

        $this->asStudent()->postJson('/api/bakong/check', ['md5' => $qr['md5'], 'bill_id' => $roleBill->id])
            ->assertOk()
            ->assertJsonPath('paid', true);

        $this->assertSame('paid', $roleBill->fresh()->status);
        $this->assertSame($this->user->id, Payment::first()->user_id);
        $this->assertDatabaseHas('notifications', ['user_id' => $this->user->id, 'type' => 'payment_success']);
    }

    public function test_a_code_the_server_never_issued_is_refused(): void
    {
        $this->fakeBakong('paid');

        $this->asStudent()->postJson('/api/bakong/check', [
            'md5' => str_repeat('f', 32),
            'bill_id' => $this->bill->id,
            'amount' => 100,
        ])->assertNotFound();

        $this->assertSame(0, Payment::count());
        Http::assertNothingSent();
    }

    public function test_tabs_checking_the_same_code_at_once_share_one_bakong_call(): void
    {
        $khqr = $this->code(40);
        $this->fakeBakong('missing');

        KhqrSettlement::settle($khqr);
        KhqrSettlement::settle($khqr->fresh());
        KhqrSettlement::settle($khqr->fresh());

        Http::assertSentCount(1);
    }

    public function test_a_code_is_kept_pending_while_every_key_is_at_its_limit(): void
    {
        $khqr = $this->code(40, expiresAt: now()->subHour());
        $this->fakeBakong('limit');

        $this->artisan('bakong:reconcile')->assertSuccessful();

        // Not an answer about the code, so it is not given up on.
        $this->assertSame('pending', $khqr->fresh()->status);
    }

    public function test_an_unpaid_code_expires_after_its_grace_period(): void
    {
        $khqr = $this->code(40, expiresAt: now()->subMinutes(KhqrSettlement::GRACE_MINUTES + 1));
        $this->fakeBakong('missing');

        $this->artisan('bakong:reconcile')->assertSuccessful();

        $this->assertSame('expired', $khqr->fresh()->status);
    }

    public function test_an_unwatched_code_is_not_asked_about_again_within_a_minute(): void
    {
        $this->code(40);
        $this->fakeBakong('missing');

        $this->artisan('bakong:reconcile');
        $this->artisan('bakong:reconcile');

        Http::assertSentCount(1);
    }

    private function code(float $usd, ?string $md5 = null, $expiresAt = null): KhqrRequest
    {
        return KhqrRequest::create([
            'bill_id' => $this->bill->id,
            'user_id' => $this->user->id,
            'md5' => $md5 ?? str_repeat('c', 32),
            'amount' => $usd,
            'currency' => 'USD',
            'amount_usd' => $usd,
            'expires_at' => $expiresAt ?? now()->addMinutes(15),
        ]);
    }

    /** @param  'paid'|'missing'|'limit'  $answer */
    private function fakeBakong(string $answer): void
    {
        Http::fake(['api-bakong.nbc.gov.kh/*' => function ($request) use ($answer) {
            return Http::response(match ($answer) {
                'paid' => ['responseCode' => 0, 'responseMessage' => 'Success', 'data' => [
                    'hash' => 'txn-'.$request['md5'], 'fromAccountId' => 'payer@aba', 'amount' => 1, 'currency' => 'USD',
                ]],
                'missing' => ['responseCode' => 1, 'responseMessage' => 'Transaction could not be found.', 'data' => null],
                'limit' => ['responseCode' => 1, 'responseMessage' => 'Daily request limit of 100 exceeded. Please try again tomorrow.', 'data' => null],
            });
        }]);
    }

    private function asStudent(): static
    {
        return $this->withToken($this->user->createToken('test')->plainTextToken);
    }
}
