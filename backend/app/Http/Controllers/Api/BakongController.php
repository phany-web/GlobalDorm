<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Bill;
use App\Models\Setting;
use App\Services\BakongService;
use App\Services\PaymentRecorder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Paying with Bakong (National Bank of Cambodia) - the KHQR behind "Pay Now".
 *
 * The student's QR is built for one bill and one amount. While the popup is
 * open the SPA asks `check` whether the money has landed; Bakong answers by
 * looking the code's md5 up, and the first time it says yes the payment is
 * booked on the bill.
 */
class BakongController extends Controller
{
    /** The Bakong account the office receives the money on. */
    public function config()
    {
        $config = BakongService::config();

        return response()->json([
            'configured' => BakongService::isConfigured(),
            'account_id' => $config['account_id'] ?? null,
            'account_name' => $config['account_name'] ?? null,
        ]);
    }

    /** Build the KHQR for a bill (students only ever get their own). */
    public function khqr(Request $request)
    {
        $data = $request->validate([
            'bill_id' => 'required|exists:bills,id',
            'amount' => 'nullable|numeric|min:0.01',
            'currency' => 'nullable|in:USD,KHR',
            'exchange_rate' => 'nullable|numeric|min:1',
        ]);

        if (! BakongService::isConfigured()) {
            return response()->json(['message' => 'Bakong is not configured yet'], 503);
        }

        $bill = Bill::with('student')->find($data['bill_id']);

        $denied = $this->guardBill($request, $bill);
        if ($denied) {
            return $denied;
        }

        $currency = $data['currency'] ?? 'USD';
        $rate = $currency === 'KHR' ? $this->rate($data['exchange_rate'] ?? null) : 1.0;

        // What the code asks for: an amount the student typed, or the whole
        // remaining balance of the bill.
        $amount = (float) ($data['amount'] ?? ($currency === 'KHR'
            ? round((float) $bill->remaining_balance * $rate)
            : (float) $bill->remaining_balance));

        $amountUsd = $currency === 'KHR' ? $amount / $rate : $amount;

        if ($amountUsd > (float) $bill->remaining_balance + 0.01) {
            return response()->json(['message' => 'The amount is more than what is left on this bill'], 422);
        }

        $qr = BakongService::buildQr($amount, $currency, $bill->bill_number, $bill->student?->full_name);

        return response()->json($qr + [
            'deeplink' => BakongService::deeplink($qr['qr']),
            'bill_id' => $bill->id,
            'bill_number' => $bill->bill_number,
            'student_name' => $bill->student?->full_name,
            'exchange_rate' => $rate,
            'amount_usd' => round($amountUsd, 2),
        ]);
    }

    /**
     * Has this KHQR been paid? Called while the popup is open. The first
     * confirmation books the payment on the bill (and never twice).
     */
    public function check(Request $request)
    {
        $data = $request->validate([
            'md5' => 'required|string|size:32',
            'bill_id' => 'required|exists:bills,id',
            'amount' => 'required|numeric|min:0.01',
            'currency' => 'nullable|in:USD,KHR',
            'exchange_rate' => 'nullable|numeric|min:1',
        ]);

        if (! BakongService::isConfigured()) {
            return response()->json(['message' => 'Bakong is not configured yet'], 503);
        }

        $bill = Bill::with('student')->find($data['bill_id']);

        $denied = $this->guardBill($request, $bill);
        if ($denied) {
            return $denied;
        }

        $response = BakongService::checkByMd5($data['md5']);

        if (! BakongService::isPaid($response)) {
            return response()->json([
                'paid' => false,
                'response_code' => $response['responseCode'],
                'message' => $response['responseMessage'],
            ]);
        }

        // Bakong confirmed it: the money is booked once, keyed on the md5.
        $currency = $data['currency'] ?? 'USD';
        $rate = $currency === 'KHR' ? $this->rate($data['exchange_rate'] ?? null) : 1.0;
        $amountUsd = $currency === 'KHR' ? (float) $data['amount'] / $rate : (float) $data['amount'];

        $transaction = (array) $response['data'];

        $result = PaymentRecorder::record(
            $bill,
            $amountUsd,
            $currency,
            $rate,
            'aba', // the KHQR method in the payment sheet
            $data['md5'],
            'Bakong KHQR '.$data['md5']
                .' | txn '.($transaction['hash'] ?? '-')
                .' | from '.($transaction['fromAccountId'] ?? '-'),
        );

        Log::info('Bakong payment booked', [
            'bill' => $bill->bill_number,
            'payment' => $result['payment']->payment_number,
            'amount_usd' => $amountUsd,
            'transaction' => $transaction['hash'] ?? null,
        ]);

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

    /** Students can only touch their own bills, and a settled bill is closed. */
    private function guardBill(Request $request, ?Bill $bill)
    {
        if (! $bill) {
            return response()->json(['message' => 'Bill not found'], 404);
        }

        if ($request->user()->role === 'student') {
            $myStudentId = $request->user()->student?->id;

            if (! $myStudentId || $bill->student_id !== $myStudentId) {
                return response()->json(['message' => 'You can only pay your own bills'], 403);
            }
        }

        if ((float) $bill->remaining_balance <= 0) {
            return response()->json(['message' => 'This bill is already fully paid'], 422);
        }

        return null;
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
