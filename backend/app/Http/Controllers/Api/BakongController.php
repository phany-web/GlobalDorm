<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Bill;
use App\Models\KhqrRequest;
use App\Models\Payment;
use App\Models\Setting;
use App\Services\BakongService;
use App\Services\KhqrSettlement;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;

/**
 * Bakong Open API (National Bank of Cambodia) - the KHQR side of "Pay Now".
 *
 *   GET  /api/bakong/config   is Bakong wired up, and on which account
 *   GET  /api/bakong/health   does the stored token still work (it lives 90 days)
 *   POST /api/bakong/khqr     build the KHQR for one bill and one amount
 *   POST /api/bakong/check    has the money landed? books it exactly once
 *   POST /api/bakong/decode   read a KHQR string back (support / debugging)
 *
 * The whole thing in one sentence: `khqr` hands back an EMVCo payload, the SPA
 * draws it, and then asks `check` every 1.5s until Bakong (found through the
 * code's md5, or through the hash a bank app prints on its receipt) confirms the
 * transfer - at which point the payment is booked and the sheet closes itself.
 *
 * Full contract, error table and the step-by-step frontend flow:
 * backend/docs/BAKONG_KHQR.md
 */
class BakongController extends Controller
{
    /** The Bakong account the office receives the money on. */
    public function config(): JsonResponse
    {
        $config = BakongService::config();

        return response()->json([
            'configured' => BakongService::isConfigured(),
            'account_id' => $config['account_id'] ?? null,
            'account_name' => $config['account_name'] ?? null,
            'city' => $config['city'] ?? null,
            'expire_minutes' => (int) ($config['expire_minutes'] ?? 15),
        ]);
    }

    /**
     * Is Bakong answering, and does our token still work?
     *
     * A token is only valid for 90 days. When this starts answering
     * `authenticated: false` with "Unauthorized", run
     * `php artisan bakong:renew-token` and the QR calls work again.
     */
    public function health(): JsonResponse
    {
        return response()->json(BakongService::ping());
    }

    /**
     * Build the KHQR for a bill.
     *
     * The amount is what the student typed, or (when omitted) the whole
     * remaining balance. Students only ever get their own bills.
     */
    public function khqr(Request $request): JsonResponse
    {
        $data = $request->validate([
            'bill_id' => ['required', 'exists:bills,id'],
            'amount' => ['nullable', 'numeric', 'min:0.01'],
            'currency' => ['nullable', 'in:USD,KHR'],
            'exchange_rate' => ['nullable', 'numeric', 'min:1'],
        ]);

        if (! BakongService::isConfigured()) {
            return response()->json(['message' => 'Bakong is not configured yet'], 503);
        }

        $bill = Bill::with('student')->find($data['bill_id']);

        if ($denied = $this->guardBill($request, $bill)) {
            return $denied;
        }

        $currency = $data['currency'] ?? 'USD';
        $rate = $currency === 'KHR' ? $this->rate($data['exchange_rate'] ?? null) : 1.0;

        // What the code asks for: the amount the student typed, or the whole
        // remaining balance of the bill.
        $amount = (float) ($data['amount'] ?? ($currency === 'KHR'
            ? round((float) $bill->remaining_balance * $rate)
            : (float) $bill->remaining_balance));

        $amountUsd = round($currency === 'KHR' ? $amount / $rate : $amount, 2);

        if ($amountUsd > (float) $bill->remaining_balance + 0.01) {
            return response()->json(['message' => 'The amount is more than what is left on this bill'], 422);
        }

        $qr = BakongService::buildQr($amount, $currency, $bill->bill_number, $bill->student?->full_name ?? $bill->user?->name);

        // Remembered server-side: the check books this amount (never one the
        // browser sends), and bakong:reconcile can find the code even after
        // the payer's tab is gone.
        KhqrRequest::create([
            'bill_id' => $bill->id,
            'user_id' => $request->user()?->id,
            'md5' => $qr['md5'],
            'amount' => $qr['amount'],
            'currency' => $qr['currency'],
            'exchange_rate' => $rate,
            'amount_usd' => $amountUsd,
            'expires_at' => $qr['expires_at'],
        ]);

        return response()->json($qr + [
            'deeplink' => BakongService::deeplink($qr['qr']),
            'bill_id' => $bill->id,
            'bill_number' => $bill->bill_number,
            'student_name' => $bill->student?->full_name,
            'exchange_rate' => $rate,
            'amount_usd' => $amountUsd,
            'remaining_balance' => (float) $bill->remaining_balance,
        ]);
    }

    /**
     * Has this KHQR been paid?
     *
     * Called by the SPA while the code is on screen, by the "Verify" button
     * when a student pastes the hash from their bank receipt, and once when the
     * tab regains focus. The first confirmation books the payment on the bill -
     * and never twice: a second check simply answers with the payment that is
     * already there.
     *
     * The browser is no longer the only thing asking: KhqrSettlement (via
     * bakong:reconcile) books a paid code even if this endpoint is never called
     * again. The amount booked is the one stored when the code was issued; the
     * `amount` / `currency` the browser sends are ignored.
     */
    public function check(Request $request): JsonResponse
    {
        $data = $request->validate([
            'md5' => ['required', 'string', 'size:32'],
            'hash' => ['nullable', 'string', 'max:64'],
            'bill_id' => ['required', 'exists:bills,id'],
            'amount' => ['nullable', 'numeric'],
            'currency' => ['nullable', 'in:USD,KHR'],
            'exchange_rate' => ['nullable', 'numeric'],
            'simulate' => ['nullable', 'boolean'],
        ]);

        // Auto-detect polls with the md5 of the code we issued; a bank app
        // receipt instead gives a short hash like "b026283c".
        $key = $data['hash'] ?? $data['md5'];

        if (! BakongService::isConfigured()) {
            return response()->json(['paid' => false, 'message' => 'Bakong is not configured yet'], 503);
        }

        $bill = Bill::with('student')->find($data['bill_id']);

        if ($denied = $this->guardBill($request, $bill)) {
            return $denied;
        }

        $khqr = KhqrRequest::with('payment')
            ->where('md5', $data['md5'])
            ->where('bill_id', $bill->id)
            ->first();

        if (! $khqr) {
            return response()->json([
                'paid' => false,
                'message' => 'This KHQR was not issued for this bill. Close it and generate a new one.',
            ], 404);
        }

        // 1. Already booked on this bill? Answer straight away (idempotent).
        if ($existing = $this->bookedFor($bill, $key)) {
            return response()->json([
                'paid' => true,
                'created' => false,
                'payment' => $existing->load(['student.user', 'bill']),
            ]);
        }

        // 2. One transfer pays one bill: the same reference on another bill is a
        //    replay, not a payment.
        if ($this->bookedElsewhere($bill, $key)) {
            return response()->json([
                'paid' => false,
                'duplicate' => true,
                'message' => 'This Bakong transaction was already used for another bill.',
            ]);
        }

        // 3. A receipt hash typed in by the payer, checked with the amount and
        //    currency this code was issued for (not what the browser sends).
        $response = null;

        if (! empty($data['hash'])) {
            $byHash = BakongService::checkByShortHash($data['hash'], (float) $khqr->amount, $khqr->currency);
            $response = BakongService::isPaid($byHash) ? $byHash : null;
        }

        // 4. Local demo only: `?simulate_bakong=1` in the address bar makes the
        //    SPA send `simulate: true`. Honoured only when APP_ENV=local, so it
        //    can never fake a payment on a real deployment - it just lets the
        //    auto-detect be watched end to end without a real transfer.
        if (! $response && $request->boolean('simulate') && app()->environment('local')) {
            $response = [
                'responseCode' => 0,
                'responseMessage' => 'Success (Simulated Dev Transfer)',
                'data' => [
                    'hash' => 'SIMULATED_'.strtoupper(bin2hex(random_bytes(8))),
                    'fromAccountId' => 'student_bank@bakong',
                    'amount' => (float) $khqr->amount,
                    'currency' => $khqr->currency,
                ],
            ];
        }

        // 5. Otherwise ask Bakong about the code's md5 - rationed: if another
        //    tab or the scheduler asked a moment ago, their answer is reused.
        $result = KhqrSettlement::settle($khqr, response: $response);
        $response = $result['response'];

        // One line per tick, paid or not. When a code "never closes", this is the
        // log that says whether Bakong answered "not found" (code 1) or the call
        // itself broke - see docs/BAKONG_KHQR.md §9.
        Log::debug('Bakong check', [
            'bill' => $bill->bill_number,
            'key' => substr($key, 0, 12).'…',
            'status' => $result['status'],
            'response_code' => $response['responseCode'] ?? -1,
            'message' => $response['responseMessage'] ?? null,
        ]);

        if ($result['status'] !== 'paid') {
            $limited = $result['status'] === 'limited';

            if ($limited) {
                Log::warning('Bakong daily request limit reached', ['bill' => $bill->bill_number]);
            }

            return response()->json([
                'paid' => false,
                'limited' => $limited,
                'expired' => $result['status'] === 'expired',
                'response_code' => $response['responseCode'] ?? -1,
                'message' => match ($result['status']) {
                    // The sheet stops asking - and that is now safe: the server
                    // keeps checking this code and books it as soon as it can.
                    'limited' => 'Bakong has used up its daily limit of '.(count(BakongService::tokens()) * 100).' checks. The transfer is not lost: it will be recorded automatically as soon as checks are available again, or show the receipt from your banking app to the office.',
                    'expired' => 'This KHQR has expired without a payment. Close it and generate a new one.',
                    default => $response['responseMessage'] ?? 'Transaction could not be found yet.',
                },
            ]);
        }

        // 6. Bakong confirmed it: booked once, with the amount the code was issued for.
        $transaction = (array) ($response['data'] ?? []);

        return response()->json([
            'paid' => true,
            'created' => $result['created'],
            'payment' => $result['payment']->load(['student.user', 'bill']),
            'transaction' => [
                'hash' => $transaction['hash'] ?? null,
                'from_account' => $transaction['fromAccountId'] ?? null,
                'amount' => $transaction['amount'] ?? null,
                'currency' => $transaction['currency'] ?? null,
            ],
        ]);
    }

    /**
     * Read a KHQR string back (support tool).
     *
     * Answers the same questions a bank app asks before it lets a student pay:
     * is the payload well formed, does the CRC match, what amount/currency does
     * it ask for, and which bill number did we put in tag 62.
     */
    public function decode(Request $request): JsonResponse
    {
        $data = $request->validate([
            'qr' => ['required', 'string', 'min:20', 'max:1024'],
        ]);

        $parsed = BakongService::parseKhqr($data['qr']);
        $tags = $parsed['tags'];

        // Tag 29/30 hold the account, tag 62 the invoice data, tag 99 time.
        $account = BakongService::parseKhqr($tags['30'] ?? $tags['29'] ?? '')['tags'];
        $invoice = BakongService::parseKhqr($tags['62'] ?? '')['tags'];
        $expiry = BakongService::parseKhqr($tags['99'] ?? '')['tags']['01'] ?? null;

        return response()->json([
            'valid' => $parsed['valid'] && $parsed['crc_valid'],
            'crc_valid' => $parsed['crc_valid'],
            'expected_crc' => $parsed['expected_crc'],
            'computed_crc' => $parsed['computed_crc'],
            'md5' => md5($data['qr']),
            'type' => $parsed['type'],
            'initiation' => $parsed['initiation'],
            'currency' => $parsed['currency'],
            'amount' => $parsed['amount'],
            'account_id' => $account['00'] ?? null,
            'merchant_id' => $account['01'] ?? null,
            'merchant_name' => $tags['59'] ?? null,
            'city' => $tags['60'] ?? null,
            'bill_number' => $invoice['01'] ?? null,
            'phone' => $invoice['02'] ?? null,
            'expires_at' => $expiry ? Carbon::createFromTimestampMs((int) $expiry)->toIso8601String() : null,
            'tags' => $tags,
        ]);
    }

    /* ---------------------------------------------------------------------
     | Guards and lookups
     | ------------------------------------------------------------------ */

    /** Students can only touch their own bills. */
    private function guardBill(Request $request, ?Bill $bill): ?JsonResponse
    {
        if (! $bill) {
            return response()->json(['message' => 'Bill not found'], 404);
        }

        if ($request->user()?->role === 'student') {
            $myStudentId = $request->user()->student?->id;

            // Their student bill, or a role bill addressed to their account.
            $mine = ($myStudentId && $bill->student_id === $myStudentId)
                || ($bill->user_id && $bill->user_id === $request->user()->id);

            if (! $mine) {
                return response()->json(['message' => 'You can only pay your own bills'], 403);
            }
        }

        return null;
    }

    /** An earlier check that already booked this reference on this bill. */
    private function bookedFor(Bill $bill, string $key): ?Payment
    {
        return Payment::where('bill_id', $bill->id)
            ->where(function ($query) use ($key) {
                $query->where('reference_number', $key)
                    ->orWhere('reference_number', 'LIKE', '%'.$key.'%')
                    ->orWhere('notes', 'LIKE', '%'.$key.'%');
            })
            ->first();
    }

    /** The same transfer already credited to a different bill (a replay). */
    private function bookedElsewhere(Bill $bill, string $key): ?Payment
    {
        return Payment::where('bill_id', '!=', $bill->id)
            ->where(function ($query) use ($key) {
                $query->where('reference_number', $key)
                    ->orWhere('notes', 'LIKE', '%'.$key.'%');
            })
            ->first();
    }

    /** KHR per USD: what the request carries, else the saved setting. */
    private function rate($requested): float
    {
        if ($requested !== null && (float) $requested > 0) {
            return (float) $requested;
        }

        return (float) (Setting::where('key', 'khr_exchange_rate')->value('value') ?: 4100);
    }
}
