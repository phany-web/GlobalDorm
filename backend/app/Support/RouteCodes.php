<?php

namespace App\Support;

/*
|--------------------------------------------------------------------------
| The words a page is called, and the words it answers on
|--------------------------------------------------------------------------
|
| The browser hides every page behind one random segment and seven unexplained
| characters per word - `/x7k2mq9/1whbbf8` is the dashboard's students page
| (resources/js/utils/route-codes.js). The sum is small enough to write twice,
| and it has to be written twice: the QR codes and the Google landing page are
| built here, on the server, so this class is the server's copy of the map.
|
| The two copies are held together by `npm run check:routes`, which runs both
| and compares every code, so a change on one side cannot quietly break the
| other.
|
| This is the same kind of hiding as ADMIN_PATH itself: it keeps the pages from
| being found, it is not what keeps them shut (auth:sanctum plus roles are).
|
*/

final class RouteCodes
{
    /**
     * The dashboard's own words, once each. A page not listed here keeps its
     * name in the address bar.
     */
    public const DASHBOARD_PAGES = [
        'students',
        'approvals',
        'rooms',
        'billing',
        'create',
        'payments',
        'maintenance',
        'announcements',
        'documents',
        'notifications',
        'profile',
        'settings',
        'chat',
        'meetings',
        'leaders',
        'system',
        'reports',
    ];

    /** The pages in front of the dashboard, and the two a QR code opens. */
    public const APP_PAGES = ['login', 'register', 'auth', 'google', 'callback', 'checkin', 'scan'];

    /** Seven characters, always. */
    public const CODE_LENGTH = 7;

    /** Used when there is no Laravel application (a unit test, a console script). */
    public const FALLBACK_SALT = 'x7k2mq9';

    /** Every word the app hides. */
    public static function words(): array
    {
        return [...self::DASHBOARD_PAGES, ...self::APP_PAGES];
    }

    /** The one segment the app answers on, without slashes. */
    public static function salt(): string
    {
        $salt = function_exists('config') ? config('app.admin_path') : null;

        if (! is_string($salt) || $salt === '') {
            $salt = getenv('ADMIN_PATH') ?: self::FALLBACK_SALT;
        }

        return trim((string) $salt, '/') ?: self::FALLBACK_SALT;
    }

    /**
     * One word, scrambled: `scramble('students', 'x7k2mq9') === '1whbbf8'`.
     *
     * FNV-1a over `salt:word`, one more mix, then base 36 - the same arithmetic
     * as the browser's (resources/js/utils/route-codes.js), which is the whole
     * point: an address made here has to be one the SPA answers on.
     *
     * `$attempt` is the one-in-a-billion case where two words land on the same
     * characters: ask again with the next number instead of giving two pages
     * one address.
     */
    public static function scramble(string $word, ?string $salt = null, int $attempt = 0): string
    {
        $input = ($salt ?: self::salt()).':'.$word.($attempt > 0 ? ':'.$attempt : '');

        // 32-bit unsigned arithmetic, kept in range by the mask. PHP ints are
        // 64-bit on any machine this runs on, so every step is masked by hand.
        $hash = 0x811c9dc5;

        for ($i = 0, $length = strlen($input); $i < $length; $i++) {
            $hash ^= ord($input[$i]);
            $hash = ($hash * 0x01000193) & 0xFFFFFFFF;
        }

        // One more mix, so `room` and `rooms` do not look related.
        $hash ^= ($hash >> 15) & 0xFFFFFFFF;
        $hash = ($hash * 0x2545f491) & 0xFFFFFFFF;

        return str_pad(self::base36($hash), self::CODE_LENGTH, '0', STR_PAD_LEFT);
    }

    /**
     * Every word's characters for one deployment:
     * `['students' => '1whbbf8', 'billing' => '0noosku', ...]`.
     *
     * @return array<string, string>
     */
    public static function map(?string $salt = null): array
    {
        $salt = $salt ?: self::salt();
        $codes = [];
        $taken = [];

        foreach (self::words() as $word) {
            $attempt = 0;
            $code = self::scramble($word, $salt, $attempt);

            while (isset($taken[$code])) {
                $attempt++;
                $code = self::scramble($word, $salt, $attempt);
            }

            $taken[$code] = true;
            $codes[$word] = $code;
        }

        return $codes;
    }

    /**
     * The address a page is really served from - the server's copy of the
     * browser's adminPath():
     *
     *   '/checkin/'.$token      -> '/x7k2mq9/<seven characters>/'.$token
     *   '/scan/'.$token         -> '/x7k2mq9/<seven characters>/'.$token
     *   '/auth/google/callback' -> '/x7k2mq9/<seven>/<seven>/<seven>'
     *   '/dashboard/billing/12' -> '/x7k2mq9/0noosku/12'
     *
     * A path that starts with a word the app does not hide is handed back
     * untouched, and a segment that is not a word - a token, an id - is kept,
     * so the address keeps its invoice number and its check-in token.
     */
    public static function path(string $path, ?string $salt = null): string
    {
        $salt = $salt ?: self::salt();

        // The query and the hash belong to the page, not to its address.
        $cut = strcspn($path, '?#');
        $tail = substr($path, $cut);
        $clean = rtrim(substr($path, 0, $cut), '/');

        if ($clean === '' || $clean[0] !== '/') {
            return $path;
        }

        if ($clean === '/dashboard') {
            return '/'.$salt.$tail;
        }

        $rest = str_starts_with($clean, '/dashboard/')
            ? substr($clean, strlen('/dashboard/'))
            : substr($clean, 1);

        $segments = explode('/', $rest);
        $codes = self::map($salt);

        if (! str_starts_with($clean, '/dashboard/') && ! isset($codes[$segments[0]])) {
            return $path;
        }

        $hidden = implode('/', array_map(
            fn (string $segment) => $codes[$segment] ?? $segment,
            $segments,
        ));

        return '/'.$salt.'/'.$hidden.$tail;
    }

    /** A 32-bit number in base 36, lower case, without a sign. */
    private static function base36(int $number): string
    {
        $digits = '0123456789abcdefghijklmnopqrstuvwxyz';
        $out = '';

        do {
            $out = $digits[$number % 36].$out;
            $number = intdiv($number, 36);
        } while ($number > 0);

        return $out;
    }
}
