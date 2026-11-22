<?php

namespace Tests\Feature;

use App\Models\Bill;
use App\Models\Payment;
use App\Models\Student;
use App\Models\User;
use App\Services\PaymentRecorder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * One Bakong transfer is booked on a bill once, and the database itself
 * enforces it - a "does it exist yet?" query alone lets two simultaneous
 * checks both through.
 */
class PaymentRecorderTest extends TestCase
{
    use RefreshDatabase;

    public function test_recording_the_same_bakong_reference_twice_books_it_once(): void
    {
        $bill = $this->bill();

        $first = PaymentRecorder::record($bill, 40, method: 'aba', reference: 'TXN-1');
        $second = PaymentRecorder::record($bill, 40, method: 'aba', reference: 'TXN-1');

        $this->assertTrue($first['created']);
        $this->assertFalse($second['created']);
        $this->assertSame($first['payment']->id, $second['payment']->id);
        $this->assertSame(1, Payment::count());
        $this->assertEquals(60, $bill->fresh()->remaining_balance);
    }

    public function test_the_database_refuses_a_second_row_for_the_same_transfer(): void
    {
        $bill = $this->bill();
        PaymentRecorder::record($bill, 40, method: 'aba', reference: 'TXN-1');

        // What a racing second check would try to insert once past the lookup.
        $this->expectException(UniqueConstraintViolationException::class);

        Payment::create([
            'bill_id' => $bill->id,
            'student_id' => $bill->student_id,
            'payment_number' => 'PAY-RACE',
            'amount' => 40,
            'currency' => 'USD',
            'payment_method' => 'aba',
            'status' => 'completed',
            'reference_number' => 'TXN-1',
            'idempotency_key' => 'TXN-1',
        ]);
    }

    public function test_the_office_can_still_repeat_a_receipt_number_on_one_bill(): void
    {
        $bill = $this->bill();

        // The manual form passes idempotent: false - two instalments, one receipt book number.
        PaymentRecorder::record($bill, 30, method: 'cash', reference: 'R-77', idempotent: false);
        PaymentRecorder::record($bill, 30, method: 'cash', reference: 'R-77', idempotent: false);

        $this->assertSame(2, Payment::count());
        $this->assertEquals(40, $bill->fresh()->remaining_balance);
    }

    public function test_totals_come_from_the_database_not_a_stale_copy_of_the_bill(): void
    {
        $bill = $this->bill();
        $stale = Bill::find($bill->id);

        PaymentRecorder::record($bill, 30, method: 'aba', reference: 'TXN-A');
        PaymentRecorder::record($stale, 30, method: 'aba', reference: 'TXN-B');

        $this->assertEquals(60, $bill->fresh()->amount_paid);
        $this->assertEquals(40, $bill->fresh()->remaining_balance);
    }

    private function bill(): Bill
    {
        $user = User::create([
            'name' => 'Student Person',
            'email' => 'recorder@example.com',
            'password' => 'secret123',
            'role' => 'student',
            'approval_status' => 'approved',
        ]);

        $student = Student::create([
            'user_id' => $user->id,
            'student_id' => 'STU901',
            'full_name' => $user->name,
            'gender' => 'male',
        ]);

        return Bill::create([
            'student_id' => $student->id,
            'bill_number' => 'INV-REC-1',
            'month' => 'November',
            'year' => (int) date('Y'),
            'monthly_rent' => 100,
            'total_due' => 100,
            'remaining_balance' => 100,
            'status' => 'unpaid',
            'due_date' => date('Y-m-d'),
        ]);
    }
}
