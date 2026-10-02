<?php

namespace App\Services;

use Illuminate\Support\Carbon;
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
        $config = self::config();

        return ! empty($config['token']) && ! empty($config['account_id']);
    }

    /**
     * Build the KHQR payload for an amount.
     *
     * @return array{qr: string, md5: string, amount: float, currency: string, account_id: string, account_name: string, expires_at: string}
     */
    public static function buildQr(
        float $amount,
        string $currency = 'USD',
        ?string $billNumber = null,
        ?string $note = null,
    ): array {
        $config = self::config();
        $currency = strtoupper($currency) === 'KHR' ? 'KHR' : 'USD';
        $amount = $currency === 'KHR' ? round($amount) : round($amount, 2);

        $payload = self::tag('00', '01')                                  // payload format indicator
            . self::tag('01', '12')                                       // 12 = dynamic: one payment, fixed amount
            . self::tag('29', self::tag('00', (string) $config['account_id'])) // individual Bakong account
            . self::tag('52', self::MCC)
            . self::tag('53', self::CURRENCY_NUMBERS[$currency])
            . self::tag('54', self::amountText($amount, $currency))
            . self::tag('58', 'KH')
            . self::tag('59', self::shorten((string) $config['account_name'], 25))
            . self::tag('60', self::shorten((string) $config['city'], 15));

        // Additional data: the bill number and the purpose the student sees.
        // Sub-tags follow the KHQR spec: 01 bill, 02 mobile, 03 store label,
        // 07 terminal, 08 purpose of transaction.
        $additional = '';
        if ($billNumber) {
            $additional .= self::tag('01', self::shorten($billNumber, 25));
        }
        if ($note) {
            $additional .= self::tag('08', self::shorten($note, 25));
        }
        if ($additional !== '') {
            $payload .= self::tag('62', $additional);
        }

        // Tag 99 carries two millisecond timestamps: 00 when the code was made
        // and 01 when it stops working. A dynamic KHQR must have the second
        // one, otherwise every banking app answers "this QR code has expired".
        $createdMs = (int) round(microtime(true) * 1000);
        $expiresMs = $createdMs + ((int) $config['expire_minutes']) * 60000;

        $payload .= self::tag('99', self::tag('00', (string) $createdMs).self::tag('01', (string) $expiresMs));

        // The CRC is calculated over the payload *including* "6304".
        $payload .= '6304';
        $qr = $payload . self::crc16($payload);

        return [
            'qr' => $qr,
            'md5' => md5($qr),
            'amount' => (float) $amount,
            'currency' => $currency,
            'account_id' => (string) $config['account_id'],
            'account_name' => (string) $config['account_name'],
            'created_at' => Carbon::createFromTimestampMs($createdMs)->toIso8601String(),
            'expires_at' => Carbon::createFromTimestampMs($expiresMs)->toIso8601String(),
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

    private static function http()
    {
        $config = self::config();

        return Http::withToken((string) $config['token'])
            ->baseUrl(rtrim((string) $config['api_url'], '/'))
            ->withOptions(['verify' => self::verifyOption()])
            ->acceptJson()
            ->timeout(15);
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
            $response = self::http()->post('/v1/generate_deeplink_by_qr', ['qr' => $qr])->json();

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
            $response = self::http()->post('/v1/check_transaction_by_md5', ['md5' => $md5])->json();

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

    /** responseCode 0 with a transaction body means the student has paid. */
    public static function isPaid(array $response): bool
    {
        return ($response['responseCode'] ?? -1) === 0 && ! empty($response['data']);
    }

    /**
     * A Bakong token lives 90 days: ask for a new one and store it in .env so
     * the next request keeps working.
     *
     * @return array{ok: bool, token: ?string, message: string}
     */
    public static function renewToken(): array
    {
        if (! self::isConfigured()) {
            return ['ok' => false, 'token' => null, 'message' => 'Bakong is not configured'];
        }

        try {
            $response = self::http()->get('/v1/renew_token')->json();
        } catch (\Throwable $e) {
            return ['ok' => false, 'token' => null, 'message' => $e->getMessage()];
        }

        $token = $response['data']['token'] ?? null;

        if (($response['responseCode'] ?? null) !== 0 || ! $token) {
            return ['ok' => false, 'token' => null, 'message' => (string) ($response['responseMessage'] ?? 'Bakong refused the renewal')];
        }

        $path = base_path('.env');

        if (is_file($path) && str_contains($content = (string) file_get_contents($path), 'BAKONG_TOKEN=')) {
            file_put_contents($path, preg_replace(
                '/^BAKONG_TOKEN=.*$/m',
                'BAKONG_TOKEN='.$token,
                $content,
            ));
        }

        return ['ok' => true, 'token' => $token, 'message' => 'Token renewed and saved to .env'];
    }
}
