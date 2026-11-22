<?php

namespace App\Services;

use App\Models\Bill;
use App\Models\Notification;
use App\Models\Payment;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Books a payment against a bill: the payment row, the bill totals and the
 * notifications the student and the office receive.
 *
 * Both the manual confirmation form and the Bakong KHQR check go through here,
 * so the two paths cannot drift apart. A reference number (the KHQR md5 for a
 * Bakong payment) makes the call idempotent: checking the same code twice never
 * books the money twice - even at the same instant, because the reference is
 * also written to `idempotency_key`, which has a unique (bill_id, key) index.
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
        $bill->loadMissing(['student', 'user']);
        $key = ($idempotent && $reference) ? $reference : null;

        try {
            return DB::transaction(fn () => self::book(
                $bill, $amountUsd, $currency, $exchangeRate, $method, $reference, $notes, $key,
            ));
        } catch (UniqueConstraintViolationException $e) {
            // A simultaneous check booked this transfer first; the unique
            // (bill_id, idempotency_key) index refused the second copy and
            // rolled back its bill update and notifications with it.
            $existing = $key ? self::existing($bill, $key) : null;

            if (! $existing) {
                throw $e;
            }

            $bill->refresh();

            return ['payment' => $existing, 'created' => false];
        }
    }

    private static function existing(Bill $bill, string $key): ?Payment
    {
        return Payment::where('bill_id', $bill->id)->where('idempotency_key', $key)->first();
    }

    /**
     * The booking itself, inside the transaction. The bill row is locked so
     * two payments on one bill run one after the other: the second sees the
     * first's row (and its totals) instead of racing it.
     *
     * @return array{payment: Payment, created: bool}
     */
    private static function book(
        Bill $bill,
        float $amountUsd,
        string $currency,
        float $exchangeRate,
        string $method,
        ?string $reference,
        ?string $notes,
        ?string $key,
    ): array {
        $locked = Bill::whereKey($bill->id)->lockForUpdate()->firstOrFail();

        if ($key && ($existing = self::existing($bill, $key))) {
            return ['payment' => $existing, 'created' => false];
        }

        $amountUsd = round($amountUsd, 2);

        // A bill belongs to a student, or - for role billing (BILL-...-U{id}-...)
        // - straight to a user with no student record. Both must book.
        $payerUserId = $bill->student?->user_id ?? $bill->user_id;
        $payerName = $bill->student?->full_name ?? $bill->user?->name ?? 'A resident';

        $payment = Payment::create([
            'bill_id' => $bill->id,
            'user_id' => $payerUserId,
            'student_id' => $bill->student_id,
            'payment_number' => 'PAY-'.strtoupper(uniqid()),
            'amount' => $amountUsd,
            'currency' => $currency,
            'exchange_rate' => $exchangeRate,
            'payment_method' => $method,
            'status' => 'completed',
            'paid_at' => now(),
            'reference_number' => $reference,
            'idempotency_key' => $key,
            'notes' => $notes,
        ]);

        // Totals from the locked row, not the caller's copy, which may be stale.
        $newAmountPaid = round((float) $locked->amount_paid + $amountUsd, 2);
        $newRemaining = max(0, round((float) $locked->total_due - $newAmountPaid, 2));

        $bill->update([
            'amount_paid' => $newAmountPaid,
            'remaining_balance' => $newRemaining,
            'status' => $newRemaining <= 0 ? 'paid' : 'partial',
        ]);

        if ($payerUserId) {
            Notification::create([
                'user_id' => $payerUserId,
                'title' => 'Payment Successful',
                'message' => 'Your payment of $'.number_format($amountUsd, 2).' for bill '.$bill->bill_number.' has been received.',
                'type' => 'payment_success',
            ]);
        }

        Notification::toAdmins(
            'Payment submitted',
            $payerName.' paid $'.number_format($amountUsd, 2).' for bill '.$bill->bill_number.'.',
            'payment_success',
        );

        return ['payment' => $payment, 'created' => true];
    }
}
