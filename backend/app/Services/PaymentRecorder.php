<?php

namespace App\Services;

use App\Models\Bill;
use App\Models\Notification;
use App\Models\Payment;

/**
 * Books a payment against a bill: the payment row, the bill totals and the
 * notifications the student and the office receive.
 *
 * Both the manual confirmation form and the Bakong KHQR check go through here,
 * so the two paths cannot drift apart. A reference number (the KHQR md5 for a
 * Bakong payment) makes the call idempotent: checking the same code twice never
 * books the money twice.
 */
class PaymentRecorder
{
    /**
     * @return array{payment: Payment, created: bool}
     */
    public static function record(
        Bill $bill,
        float $amountUsd,
        string $currency = 'USD',
        float $exchangeRate = 1.0,
        string $method = 'cash',
        ?string $reference = null,
        ?string $notes = null,
        bool $idempotent = true,
    ): array {
        $bill->loadMissing('student');

        if ($idempotent && $reference) {
            $existing = Payment::where('bill_id', $bill->id)
                ->where('reference_number', $reference)
                ->first();

            if ($existing) {
                return ['payment' => $existing, 'created' => false];
            }
        }

        $amountUsd = round($amountUsd, 2);

        $payment = Payment::create([
            'bill_id' => $bill->id,
            'student_id' => $bill->student_id,
            'payment_number' => 'PAY-'.strtoupper(uniqid()),
            'amount' => $amountUsd,
            'currency' => $currency,
            'exchange_rate' => $exchangeRate,
            'payment_method' => $method,
            'status' => 'completed',
            'paid_at' => now(),
            'reference_number' => $reference,
            'notes' => $notes,
        ]);

        $newAmountPaid = round((float) $bill->amount_paid + $amountUsd, 2);
        $newRemaining = max(0, round((float) $bill->total_due - $newAmountPaid, 2));

        $bill->update([
            'amount_paid' => $newAmountPaid,
            'remaining_balance' => $newRemaining,
            'status' => $newRemaining <= 0 ? 'paid' : 'partial',
        ]);

        Notification::create([
            'user_id' => $bill->student->user_id,
            'title' => 'Payment Successful',
            'message' => 'Your payment of $'.number_format($amountUsd, 2).' for bill '.$bill->bill_number.' has been received.',
            'type' => 'payment_success',
        ]);

        Notification::toAdmins(
            'Payment submitted',
            $bill->student->full_name.' paid $'.number_format($amountUsd, 2).' for bill '.$bill->bill_number.'.',
            'payment_success',
        );

        return ['payment' => $payment, 'created' => true];
    }
}
