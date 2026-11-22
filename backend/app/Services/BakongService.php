<?php

namespace App\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Bakong Open API (National Bank of Cambodia) - KHQR payments.
 *
 * A KHQR code is an EMVCo QR payload carrying the Bakong account, the amount
 * and the bill number. The payload is assembled here (tags + CRC16) and the
 * Bakong API is then used to turn it into a deeplink and to ask whether the
 * money has actually arrived (by looking the code's md5 up).
 *
 * Reference: EMVCo QRCPS Merchant-Presented Mode plus the KHQR tags Bakong
 * adds on top (29 individual account, 99 timestamp).
 */
class BakongService
{
    /** Merchant category code: 5999 "miscellaneous retail", as in the KHQR examples. */
    private const MCC = '5999';

    private const CURRENCY_NUMBERS = ['USD' => '840', 'KHR' => '116'];

    /** @return array<string, mixed> */
    public static function config(): array
    {
        return (array) config('services.bakong');
    }

    public static function isConfigured(): bool
    {
        return self::tokens() !== [] && ! empty(self::config()['account_id']);
    }

    /**
     * Every API token, in the order they are tried: BAKONG_TOKENS first, then
     * BAKONG_TOKEN if it is not already in that list.
     *
     * @return list<string>
     */
    public static function tokens(): array
    {
        $config = self::config();
        $tokens = (array) ($config['tokens'] ?? []);
        $tokens[] = (string) ($config['token'] ?? '');

        return array_values(array_unique(array_filter(array_map('trim', $tokens))));
    }

    /**
     * Build the KHQR payload following the official NBC KHQR guideline.
     * Supports both Dynamic (010212) and Static (010211), and both Tag 29
     * (Individual / Solo Merchant) and Tag 30 (Corporate Merchant).
     *
     * @param  array{merchant_id?: ?string, acquiring_bank?: ?string, store_label?: ?string, terminal_label?: ?string, mobile_number?: ?string, is_static?: bool}  $options
     * @return array{qr: string, md5: string, amount: float, currency: string, account_id: string, account_name: string, is_dynamic: bool, created_at: string, expires_at: ?string}
     */
    public static function buildQr(
        float $amount,
        string $currency = 'USD',
        ?string $billNumber = null,
        ?string $note = null,
        array $options = [],
    ): array {
        $config = self::config();
        $currency = strtoupper($currency) === 'KHR' ? 'KHR' : 'USD';
        $isStatic = (bool) ($options['is_static'] ?? ($amount <= 0));
        $amount = $currency === 'KHR' ? round($amount) : round($amount, 2);

        $accountId = (string) ($options['account_id'] ?? $config['account_id']);
        $merchantId = $options['merchant_id'] ?? ($config['merchant_id'] ?? null);
        $acquiringBank = $options['acquiring_bank'] ?? ($config['acquiring_bank'] ?? null);

        // Tag 00: Payload Format Indicator (Version 1 = "01") -> 000201
        $payload = self::tag('00', '01');

        // Tag 01: Point of Initiation Method: 11 = Static, 12 = Dynamic
        $payload .= self::tag('01', $isStatic ? '11' : '12');

        // Tag 29 (Individual / Solo Merchant) vs Tag 30 (Corporate Merchant)
        if ($merchantId) {
            // Corporate Merchant uses Tag 30
            // Subtag 00: Desktop wallet / Bakong account ID
            // Subtag 01: Merchant ID
            // Subtag 02: Acquiring bank (optional)
            $accountPayload = self::tag('00', $accountId)
                .self::tag('01', (string) $merchantId);

            if ($acquiringBank) {
                $accountPayload .= self::tag('02', (string) $acquiringBank);
            }

            $payload .= self::tag('30', $accountPayload);
        } else {
            // Individual / Solo Merchant uses Tag 29
            // Subtag 00: Bakong account ID
            $accountPayload = self::tag('00', $accountId);

            if ($acquiringBank) {
                $accountPayload .= self::tag('02', (string) $acquiringBank);
            }

            $payload .= self::tag('29', $accountPayload);
        }

        // Tag 52: Merchant Category Code (MCC) - 5999 (Miscellaneous retail)
        $payload .= self::tag('52', self::MCC);

        // Tag 53: Transaction Currency (840 = USD, 116 = KHR)
        $payload .= self::tag('53', self::CURRENCY_NUMBERS[$currency] ?? '840');

        // Tag 54: Transaction Amount (omitted for static QR per guideline section 7 & 10)
        if (! $isStatic && $amount > 0) {
            $payload .= self::tag('54', self::amountText($amount, $currency));
        }

        // Tag 58: Country Code (KH = Cambodia)
        $payload .= self::tag('58', 'KH');

        // Tag 59: Merchant Name (max 25 chars)
        $payload .= self::tag('59', self::shorten((string) ($options['account_name'] ?? $config['account_name']), 25));

        // Tag 60: Merchant City (max 15 chars, default Phnom Penh)
        $payload .= self::tag('60', self::shorten((string) ($options['city'] ?? $config['city']), 15));

        // Tag 62: Additional Data Template
        // Subtags: 01 Bill Number, 02 Mobile Number, 03 Store Label, 07 Terminal Number, 08 Purpose
        $additional = '';
        if ($billNumber) {
            $additional .= self::tag('01', self::shorten($billNumber, 25));
        }
        if (! empty($options['mobile_number'])) {
            $additional .= self::tag('02', self::shorten($options['mobile_number'], 25));
        }
        if (! empty($options['store_label'])) {
            $additional .= self::tag('03', self::shorten($options['store_label'], 25));
        }
        if (! empty($options['terminal_label'])) {
            $additional .= self::tag('07', self::shorten($options['terminal_label'], 25));
        }
        if ($note) {
            $additional .= self::tag('08', self::shorten($note, 25));
        }
        if ($additional !== '') {
            $payload .= self::tag('62', $additional);
        }

        // Tag 99: Timestamp field (created ms, and expires ms for dynamic codes)
        $createdMs = (int) round(microtime(true) * 1000);
        $expiresMs = $isStatic ? null : ($createdMs + ((int) ($config['expire_minutes'] ?? 15)) * 60000);

        if ($expiresMs) {
            $payload .= self::tag('99', self::tag('00', (string) $createdMs).self::tag('01', (string) $expiresMs));
        } else {
            $payload .= self::tag('99', self::tag('00', (string) $createdMs));
        }

        // Tag 63: CRC16-CCITT Checksum over the entire payload including "6304"
        $payload .= '6304';
        $crc = self::crc16($payload);
        $qr = $payload.$crc;

        return [
            'qr' => $qr,
            'md5' => md5($qr),
            'amount' => (float) $amount,
            'currency' => $currency,
            'account_id' => $accountId,
            'account_name' => (string) ($options['account_name'] ?? $config['account_name']),
            'is_dynamic' => ! $isStatic,
            'created_at' => Carbon::createFromTimestampMs($createdMs)->toIso8601String(),
            'expires_at' => $expiresMs ? Carbon::createFromTimestampMs($expiresMs)->toIso8601String() : null,
        ];
    }

    /**
     * Parse and validate any KHQR string according to EMVCo TLV specification.
     *
     * @return array{valid: bool, crc_valid: bool, tags: array<string, mixed>}
     */
    public static function parseKhqr(string $qr): array
    {
        $tags = [];
        $offset = 0;
        $length = strlen($qr);

        while ($offset + 4 <= $length) {
            $tag = substr($qr, $offset, 2);
            $valLen = (int) substr($qr, $offset + 2, 2);
            $value = substr($qr, $offset + 4, $valLen);
            $offset += 4 + $valLen;

            $tags[$tag] = $value;
        }

        $expectedCrc = $tags['63'] ?? '';
        $computedCrc = '';
        $crcValid = false;

        if (strlen($expectedCrc) === 4) {
            $payloadWithoutChecksum = substr($qr, 0, -4);
            $computedCrc = self::crc16($payloadWithoutChecksum);
            $crcValid = (strtoupper($expectedCrc) === strtoupper($computedCrc));
        }

        return [
            'valid' => ! empty($tags['00']) && ! empty($tags['01']) && (! empty($tags['29']) || ! empty($tags['30'])),
            'crc_valid' => $crcValid,
            'expected_crc' => $expectedCrc,
            'computed_crc' => $computedCrc,
            'tags' => $tags,
            'type' => ! empty($tags['30']) ? 'corporate' : 'individual',
            'initiation' => ($tags['01'] ?? '') === '12' ? 'dynamic' : 'static',
            'currency' => ($tags['53'] ?? '') === '116' ? 'KHR' : 'USD',
            'amount' => isset($tags['54']) ? (float) $tags['54'] : null,
        ];
    }

    /** EMVCo field: 2-digit tag, 2-digit length, value. */
    private static function tag(string $tag, string $value): string
    {
        return $tag.str_pad((string) strlen($value), 2, '0', STR_PAD_LEFT).$value;
    }

    private static function amountText(float $amount, string $currency): string
    {
        // Riel is always a whole number; dollars only show cents when there
        // are any (the official SDK writes "60" rather than "60.00").
        if ($currency === 'KHR') {
            return (string) (int) $amount;
        }

        return $amount == floor($amount) ? (string) (int) $amount : number_format($amount, 2, '.', '');
    }

    private static function shorten(string $value, int $max): string
    {
        return mb_substr(trim($value), 0, $max);
    }

    /** CRC16-CCITT (0x1021, init 0xFFFF) - the checksum an EMVCo QR ends with. */
    public static function crc16(string $payload): string
    {
        $crc = 0xFFFF;

        for ($i = 0, $length = strlen($payload); $i < $length; $i++) {
            $crc ^= ord($payload[$i]) << 8;

            for ($bit = 0; $bit < 8; $bit++) {
                $crc = ($crc & 0x8000) ? (($crc << 1) ^ 0x1021) & 0xFFFF : ($crc << 1) & 0xFFFF;
            }
        }

        return strtoupper(str_pad(dechex($crc), 4, '0', STR_PAD_LEFT));
    }

    /* ---------------------------------------------------------------------
     | Bakong Open API calls
     | ------------------------------------------------------------------ */

    private static function http(string $token): PendingRequest
    {
        return Http::withToken($token)
            ->baseUrl(rtrim((string) self::config()['api_url'], '/'))
            ->withOptions(['verify' => self::verifyOption()])
            ->acceptJson()
            ->timeout(15);
    }

    /**
     * Send one API call, falling through the tokens until one is accepted.
     *
     * Each token has its own daily request limit. A token Bakong refuses -
     * limit used up, HTTP 429, or 401/403 because it expired or was revoked -
     * is set aside for `key_cooldown_minutes` and the same call is repeated
     * with the next one, so the caller only ever sees a refusal when every
     * key has been refused. Network errors are thrown, not rotated: another
     * token would not reach the server any better.
     *
     * Null when every token is cooling down (or past its expiry) and nothing
     * was sent at all.
     */
    private static function send(string $method, string $path, array $data = []): ?Response
    {
        $last = null;

        foreach (self::tokens() as $index => $token) {
            if (self::unavailableReason($token) !== null) {
                continue;
            }

            $response = $method === 'GET'
                ? self::http($token)->get($path, $data)
                : self::http($token)->post($path, $data);

            $reason = self::refusalReason($response);

            if ($reason === null) {
                return $response;
            }

            self::coolDown($token, $reason);
            Log::warning('Bakong key #'.($index + 1).' set aside, trying the next one', ['reason' => $reason]);
            $last = $response;
        }

        return $last;
    }

    /** Why Bakong turned this token away, or null when it was accepted. */
    private static function refusalReason(Response $response): ?string
    {
        if (in_array($response->status(), [401, 403], true)) {
            return 'unauthorized';
        }

        if ($response->status() === 429 || self::isRateLimited((array) ($response->json() ?? []))) {
            return 'limit';
        }

        return null;
    }

    private static function cooldownKey(string $token): string
    {
        return 'bakong:key-cooldown:'.hash('sha256', $token);
    }

    private static function coolDown(string $token, string $reason): void
    {
        $minutes = max(1, (int) (self::config()['key_cooldown_minutes'] ?? 60));
        $until = now()->addMinutes($minutes);

        Cache::put(self::cooldownKey($token), ['reason' => $reason, 'until' => $until->toIso8601String()], $until);
    }

    /** 'limit' / 'unauthorized' while cooling down, 'expired' past the JWT exp, else null. */
    private static function unavailableReason(string $token): ?string
    {
        $expires = self::tokenExpiry($token);

        if ($expires && $expires->isPast()) {
            return 'expired';
        }

        return Cache::get(self::cooldownKey($token))['reason'] ?? null;
    }

    /** The `exp` claim of a Bakong JWT - read only, the signature is not checked. */
    private static function tokenExpiry(string $token): ?Carbon
    {
        $parts = explode('.', $token);
        $claims = count($parts) === 3
            ? json_decode((string) base64_decode(strtr($parts[1], '-_', '+/')), true)
            : null;

        return is_array($claims) && isset($claims['exp']) ? Carbon::createFromTimestamp((int) $claims['exp']) : null;
    }

    /**
     * Where each key stands, without spending a request on any of them.
     *
     * @return list<array{key: int, available: bool, reason: ?string, retry_at: ?string, expires_at: ?string}>
     */
    public static function keyStatus(): array
    {
        return array_map(function (string $token, int $index) {
            $reason = self::unavailableReason($token);
            $expires = self::tokenExpiry($token);

            return [
                'key' => $index + 1,
                'available' => $reason === null,
                'reason' => $reason,
                'retry_at' => Cache::get(self::cooldownKey($token))['until'] ?? null,
                'expires_at' => $expires?->toIso8601String(),
            ];
        }, self::tokens(), array_keys(self::tokens()));
    }

    /** What the caller sees when no key could be used at all. */
    private static function allKeysSpent(): array
    {
        return [
            'responseCode' => 1,
            'responseMessage' => 'Request limit reached on every Bakong key. Please try again later.',
            'data' => null,
        ];
    }

    /**
     * Where the TLS trust store lives. Windows PHP builds often have none, so
     * the bundle in storage/app (see config/services.php) is used when it is
     * there; otherwise cURL's own store applies.
     */
    private static function verifyOption(): string|bool
    {
        $config = self::config();

        if (($config['verify_ssl'] ?? true) === false) {
            return false;
        }

        $bundle = (string) ($config['ca_bundle'] ?? '');

        return ($bundle !== '' && is_file($bundle)) ? $bundle : true;
    }

    /**
     * Turn a KHQR payload into an https://link.bakong.cards/... deeplink that
     * opens the banking app straight away. Null when Bakong refuses the code.
     */
    public static function deeplink(string $qr): ?string
    {
        if (! self::isConfigured()) {
            return null;
        }

        try {
            $response = self::send('POST', '/v1/generate_deeplink_by_qr', ['qr' => $qr])?->json();

            if (($response['responseCode'] ?? null) === 0) {
                return $response['data']['shortLink'] ?? null;
            }

            Log::warning('Bakong deeplink refused the QR', ['response' => $response]);
        } catch (\Throwable $e) {
            Log::warning('Bakong deeplink call failed: '.$e->getMessage());
        }

        return null;
    }

    /**
     * Ask Bakong whether the payment behind a KHQR (found by its md5) arrived.
     *
     * @return array{responseCode: int, responseMessage: string, data: mixed}
     */
    public static function checkByMd5(string $md5): array
    {
        if (! self::isConfigured()) {
            return ['responseCode' => -1, 'responseMessage' => 'Bakong is not configured', 'data' => null];
        }

        try {
            $response = self::send('POST', '/v1/check_transaction_by_md5', ['md5' => $md5]);

            if ($response === null) {
                return self::allKeysSpent();
            }

            $response = $response->json();

            if (is_array($response)) {
                return [
                    'responseCode' => (int) ($response['responseCode'] ?? -1),
                    'responseMessage' => (string) ($response['responseMessage'] ?? ''),
                    'data' => $response['data'] ?? null,
                ];
            }
        } catch (\Throwable $e) {
            return ['responseCode' => -1, 'responseMessage' => $e->getMessage(), 'data' => null];
        }

        return ['responseCode' => -1, 'responseMessage' => 'Unexpected response from Bakong', 'data' => null];
    }

    /**
     * Check transaction by short hash or full hash from banking apps (e.g. ABA Mobile, Bakong).
     *
     * @return array{responseCode: int, responseMessage: string, data: mixed}
     */
    public static function checkByShortHash(string $hash, float $amount, string $currency = 'USD'): array
    {
        if (! self::isConfigured()) {
            return ['responseCode' => -1, 'responseMessage' => 'Bakong is not configured', 'data' => null];
        }

        try {
            $currency = strtoupper($currency) === 'KHR' ? 'KHR' : 'USD';
            $payload = [
                'hash' => trim($hash),
                'amount' => $currency === 'KHR' ? round($amount) : round($amount, 2),
                'currency' => $currency,
            ];

            $response = self::send('POST', '/v1/check_transaction_by_short_hash', $payload);

            if ($response === null) {
                return self::allKeysSpent();
            }

            $response = $response->json();

            if (is_array($response)) {
                return [
                    'responseCode' => (int) ($response['responseCode'] ?? -1),
                    'responseMessage' => (string) ($response['responseMessage'] ?? ''),
                    'data' => $response['data'] ?? null,
                ];
            }
        } catch (\Throwable $e) {
            return ['responseCode' => -1, 'responseMessage' => $e->getMessage(), 'data' => null];
        }

        return ['responseCode' => -1, 'responseMessage' => 'Unexpected response from Bakong', 'data' => null];
    }

    /**
     * Is Bakong up, and does our token still get through?
     *
     * The cheapest question the API answers: ask for the transaction behind an
     * all-zero md5. "Not found" (responseCode 1) is a perfectly good answer - it
     * proves the token was accepted and the service is alive. A 401/Unauthorized
     * means the 90-day token has to be renewed.
     *
     * With several keys this goes through the same rotation as a real call,
     * and `keys` shows where each one stands (read from the cache, not asked).
     *
     * @return array{configured: bool, reachable: bool, authenticated: bool, response_code: ?int, message: string, latency_ms: int, api_url: ?string, keys: list<array<string, mixed>>}
     */
    public static function ping(): array
    {
        $config = self::config();
        $apiUrl = $config['api_url'] ?? null;

        if (! self::isConfigured()) {
            return [
                'configured' => false,
                'reachable' => false,
                'authenticated' => false,
                'response_code' => null,
                'message' => 'BAKONG_TOKENS (or BAKONG_TOKEN) / BAKONG_ACCOUNT_ID are not set in .env',
                'latency_ms' => 0,
                'api_url' => $apiUrl,
                'keys' => [],
            ];
        }

        $started = microtime(true);

        try {
            $response = self::send('POST', '/v1/check_transaction_by_md5', ['md5' => str_repeat('0', 32)]);
        } catch (\Throwable $e) {
            return [
                'configured' => true,
                'reachable' => false,
                'authenticated' => false,
                'response_code' => null,
                'message' => 'Bakong could not be reached: '.$e->getMessage(),
                'latency_ms' => (int) round((microtime(true) - $started) * 1000),
                'api_url' => $apiUrl,
                'keys' => self::keyStatus(),
            ];
        }

        if ($response === null) {
            return [
                'configured' => true,
                'reachable' => false,
                'authenticated' => false,
                'response_code' => 1,
                'message' => self::allKeysSpent()['responseMessage'],
                'latency_ms' => 0,
                'api_url' => $apiUrl,
                'keys' => self::keyStatus(),
            ];
        }

        $body = $response->json();
        $code = is_array($body) ? (int) ($body['responseCode'] ?? -1) : null;

        if (is_array($body)) {
            $message = (string) ($body['responseMessage'] ?? '');
        } else {
            $raw = trim(strip_tags($response->body()));
            $message = $raw !== '' ? $raw : 'HTTP '.$response->status();
        }

        return [
            'configured' => true,
            'reachable' => is_array($body),
            'authenticated' => in_array($code, [0, 1], true),
            'response_code' => $code,
            'message' => $message,
            'latency_ms' => (int) round((microtime(true) - $started) * 1000),
            'api_url' => $apiUrl,
            'keys' => self::keyStatus(),
        ];
    }

    /** responseCode 0 with a transaction body means the student has paid. */
    public static function isPaid(array $response): bool
    {
        return ($response['responseCode'] ?? -1) === 0 && ! empty($response['data']);
    }

    /**
     * Did Bakong refuse the call because the day's request budget is gone?
     *
     * The public API answers `responseCode: 1` for **both** "this transaction is
     * not known yet" *and* "Daily request limit of 100 exceeded. Please try again
     * tomorrow.", so the code alone cannot tell them apart - only the message
     * can. The difference decides what the payer is told: "not found" means keep
     * asking, "limit" means every further ask is refused as well and the receipt
     * in their bank app has to be confirmed by the office instead.
     */
    public static function isRateLimited(array $response): bool
    {
        if (self::isPaid($response)) {
            return false;
        }

        $message = strtolower((string) ($response['responseMessage'] ?? ''));

        return str_contains($message, 'daily request limit')
            || str_contains($message, 'request limit')
            || str_contains($message, 'too many requests');
    }

    /**
     * A Bakong token lives 90 days: ask for a new one for every configured
     * key and swap each into .env in place (BAKONG_TOKENS or BAKONG_TOKEN,
     * wherever it sits), so the next request keeps working.
     *
     * @return array{ok: bool, renewed: int, results: list<array{key: int, ok: bool, message: string}>, message: string}
     */
    public static function renewToken(): array
    {
        if (! self::isConfigured()) {
            return ['ok' => false, 'renewed' => 0, 'results' => [], 'message' => 'Bakong is not configured'];
        }

        $path = base_path('.env');
        $results = [];

        foreach (self::tokens() as $index => $old) {
            try {
                $response = self::http($old)->get('/v1/renew_token')->json();
            } catch (\Throwable $e) {
                $results[] = ['key' => $index + 1, 'ok' => false, 'message' => $e->getMessage()];

                continue;
            }

            $token = $response['data']['token'] ?? null;

            if (($response['responseCode'] ?? null) !== 0 || ! $token) {
                $results[] = ['key' => $index + 1, 'ok' => false, 'message' => (string) ($response['responseMessage'] ?? 'Bakong refused the renewal')];

                continue;
            }

            if (is_file($path)) {
                file_put_contents($path, str_replace($old, $token, (string) file_get_contents($path)));
            }

            Cache::forget(self::cooldownKey($old));
            $results[] = ['key' => $index + 1, 'ok' => true, 'message' => 'Renewed'];
        }

        $renewed = count(array_filter($results, fn ($r) => $r['ok']));

        return [
            'ok' => $renewed > 0,
            'renewed' => $renewed,
            'results' => $results,
            'message' => $renewed.' of '.count($results).' key(s) renewed and saved to .env',
        ];
    }
}
