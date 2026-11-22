<?php

namespace App\Services;

use App\Models\KhqrRequest;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Turns an issued KHQR into a booked payment - from the browser's check, the
 * scheduler, or the background tick, whichever sees the money first.
 *
 * Why this exists: the payer's tab used to be the only thing that ever asked
 * Bakong. When several people paid at once the shared daily quota ran out (the
 * sheet then stops asking for good), the bank app pushed the tab into the
 * background, or a request was refused - and a transfer that really arrived was
 * never booked. Now the server remembers every code and keeps asking itself.
 *
 * Bakong requests are rationed per code: one at a time (an atomic claim on the
 * row, so ten open tabs and the scheduler cost one call, not eleven), no more
 * than every few seconds while someone is watching, and backing off with age
 * when nobody is.
 */
class KhqrSettlement
{
    /** Shortest gap between two Bakong asks for one code while a payer is watching. */
    public const WATCHED_INTERVAL_SECONDS = 4;

    /** A code is still asked about this long after it expired (a late confirmation). */
    public const GRACE_MINUTES = 5;

    /** Pending codes older than this are given up on. */
    public const GIVE_UP_DAYS = 7;

    /**
     * Ask Bakong about one code (unless a response is handed in) and book it if paid.
     *
     * @return array{status: 'paid'|'pending'|'limited'|'expired'|'busy', response: array, payment: ?Payment, created: bool}
     */
    public static function settle(KhqrRequest $khqr, int $minInterval = self::WATCHED_INTERVAL_SECONDS, ?array $response = null): array
    {
        if ($khqr->status === 'paid' && $khqr->payment) {
            return self::result('paid', ['responseCode' => 0, 'responseMessage' => 'Already booked', 'data' => null], $khqr->payment);
        }

        if ($khqr->status === 'expired' && $response === null) {
            return self::result('expired', ['responseCode' => 1, 'responseMessage' => 'This KHQR has expired.', 'data' => null]);
        }

        if ($response === null) {
            if (! self::claim($khqr, $minInterval)) {
                // Someone else asked a moment ago: share their answer, spend nothing.
                return self::result('busy', [
                    'responseCode' => 1,
                    'responseMessage' => $khqr->fresh()?->last_message ?: 'Transaction could not be found yet.',
                    'data' => null,
                ]);
            }

            $response = BakongService::checkByMd5($khqr->md5);
        }

        $khqr->forceFill(['last_message' => mb_substr((string) ($response['responseMessage'] ?? ''), 0, 191)])->save();

        if (BakongService::isPaid($response)) {
            return self::book($khqr, $response);
        }

        if (BakongService::isRateLimited($response)) {
            // Not an answer about this code: keep it pending, ask again later.
            return self::result('limited', $response);
        }

        $definitelyAbsent = ($response['responseCode'] ?? -1) === 1;

        if ($definitelyAbsent && $khqr->expires_at && $khqr->expires_at->copy()->addMinutes(self::GRACE_MINUTES)->isPast()) {
            $khqr->forceFill(['status' => 'expired'])->save();

            return self::result('expired', $response);
        }

        return self::result('pending', $response);
    }

    /**
     * Ask about the outstanding codes nobody is watching. Run by the scheduler
     * (`bakong:reconcile`) and by the background tick after web requests.
     *
     * @return array{checked: int, paid: int, expired: int, limited: bool}
     */
    public static function reconcile(int $limit = 10): array
    {
        $summary = ['checked' => 0, 'paid' => 0, 'expired' => 0, 'limited' => false];

        KhqrRequest::where('status', 'pending')
            ->where('created_at', '<', now()->subDays(self::GIVE_UP_DAYS))
            ->update(['status' => 'expired']);

        $due = KhqrRequest::with(['bill.student', 'payment'])
            ->where('status', 'pending')
            ->orderByRaw('last_checked_at is null desc')
            ->orderBy('last_checked_at')
            ->limit($limit * 5)
            ->get()
            ->filter(fn (KhqrRequest $khqr) => self::isDue($khqr))
            ->take($limit);

        foreach ($due as $khqr) {
            $result = self::settle($khqr, self::backgroundInterval($khqr));

            if ($result['status'] === 'busy') {
                continue;
            }

            $summary['checked']++;
            $summary['paid'] += $result['status'] === 'paid' ? 1 : 0;
            $summary['expired'] += $result['status'] === 'expired' ? 1 : 0;

            if ($result['status'] === 'limited') {
                // Every key is spent: the rest would be refused too.
                $summary['limited'] = true;
                break;
            }
        }

        return $summary;
    }

    /** Unwatched codes are asked about at least a minute apart, and less often as they age. */
    private static function backgroundInterval(KhqrRequest $khqr): int
    {
        return (int) max(60, $khqr->created_at->diffInSeconds(now()) / 4);
    }

    private static function isDue(KhqrRequest $khqr): bool
    {
        return $khqr->last_checked_at === null
            || $khqr->last_checked_at->lte(now()->subSeconds(self::backgroundInterval($khqr)));
    }

    /**
     * Take the right to ask Bakong about this code now. Atomic: of any number
     * of simultaneous callers, only one gets it.
     */
    private static function claim(KhqrRequest $khqr, int $minInterval): bool
    {
        return KhqrRequest::whereKey($khqr->id)
            ->where('status', 'pending')
            ->where(fn ($query) => $query
                ->whereNull('last_checked_at')
                ->orWhere('last_checked_at', '<=', now()->subSeconds($minInterval)))
            ->update([
                'last_checked_at' => now(),
                'check_count' => DB::raw('check_count + 1'),
            ]) === 1;
    }

    /** Bakong confirmed it: book the amount we issued, once. */
    private static function book(KhqrRequest $khqr, array $response): array
    {
        $transaction = (array) $response['data'];
        $bill = $khqr->bill()->with('student')->firstOrFail();

        $result = PaymentRecorder::record(
            $bill,
            (float) $khqr->amount_usd,
            $khqr->currency,
            (float) $khqr->exchange_rate,
            'aba', // the KHQR method in the payment sheet
            $transaction['hash'] ?? $khqr->md5,
            'Bakong KHQR '.$khqr->md5
                .' | txn '.($transaction['hash'] ?? '-')
                .' | from '.($transaction['fromAccountId'] ?? '-'),
        );

        $khqr->forceFill([
            'status' => 'paid',
            'payment_id' => $result['payment']->id,
            'paid_at' => $khqr->paid_at ?? now(),
        ])->save();

        if ($result['created']) {
            Log::info('Bakong payment booked', [
                'bill' => $bill->bill_number,
                'payment' => $result['payment']->payment_number,
                'amount_usd' => (float) $khqr->amount_usd,
                'transaction' => $transaction['hash'] ?? null,
            ]);
        }

        return self::result('paid', $response, $result['payment'], $result['created']);
    }

    private static function result(string $status, array $response, ?Payment $payment = null, bool $created = false): array
    {
        return ['status' => $status, 'response' => $response, 'payment' => $payment, 'created' => $created];
    }
}
