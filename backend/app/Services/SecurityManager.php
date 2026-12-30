<?php

namespace App\Services;

use App\Models\BannedIp;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

class SecurityManager
{
    private const CACHE_CONFIG_KEY = 'dormpay_security_config';
    private const CACHE_BAN_PREFIX = 'banned_ip_';
    private const CACHE_STRIKES_PREFIX = 'ip_strikes_';

    /**
     * Default security firewall configuration.
     */
    public static function defaultConfig(): array
    {
        return [
            'shield_enabled' => true,
            'auto_ban_enabled' => true,
            'auto_ban_threshold' => 2, // 2 strikes to trigger auto-ban
            'auto_ban_hours' => 24, // 24 hours ban duration (0 = permanent)
            'rate_limit_enabled' => true,
            'rate_limit_rpm' => 120, // 120 requests/minute for general endpoints
            'login_rate_limit_rpm' => 8, // 8 failed attempts/minute for login
            'security_headers_enabled' => true,
            'input_sanitization_enabled' => true,
            'emergency_lockdown' => false,
        ];
    }

    /**
     * Retrieve security settings with caching.
     * Falls back to defaultConfig() if the settings table is not yet available
     * (e.g. during initial boot, health checks, or tests without migrations).
     */
    public static function getConfig(): array
    {
        try {
            return Cache::remember(self::CACHE_CONFIG_KEY, 300, function () {
                $setting = Setting::where('key', 'security_firewall_config')->first();
                if ($setting && !empty($setting->value)) {
                    $decoded = json_decode($setting->value, true);
                    if (is_array($decoded)) {
                        return array_merge(self::defaultConfig(), $decoded);
                    }
                }
                return self::defaultConfig();
            });
        } catch (\Throwable) {
            return self::defaultConfig();
        }
    }

    /**
     * Save updated security settings.
     */
    public static function saveConfig(array $config): array
    {
        $merged = array_merge(self::defaultConfig(), $config);

        Setting::updateOrCreate(
            ['key' => 'security_firewall_config'],
            [
                'value' => json_encode($merged),
                'group' => 'security',
            ]
        );

        Cache::forget(self::CACHE_CONFIG_KEY);

        return $merged;
    }

    /**
     * Check if an IP address is actively banned.
     */
    public static function isIpBanned(string $ip): ?BannedIp
    {
        $cacheKey = self::CACHE_BAN_PREFIX . md5($ip);

        // Check fast memory cache first
        if (Cache::has($cacheKey)) {
            $cachedStatus = Cache::get($cacheKey);
            if ($cachedStatus === 'CLEAN') {
                return null;
            }
        }

        $ban = BannedIp::where('ip_address', $ip)
            ->where('is_active', true)
            ->first();

        if (!$ban) {
            Cache::put($cacheKey, 'CLEAN', 60);
            return null;
        }

        // Check if ban has expired
        if ($ban->banned_until !== null && $ban->banned_until->isPast()) {
            $ban->update(['is_active' => false]);
            Cache::put($cacheKey, 'CLEAN', 60);
            return null;
        }

        Cache::put($cacheKey, 'BANNED', 60);
        return $ban;
    }

    /**
     * Record a threat strike against an attacker IP and trigger Auto-Ban if threshold reached.
     */
    public static function recordThreatStrike(string $ip, array $threat): ?BannedIp
    {
        $config = self::getConfig();
        if (empty($config['auto_ban_enabled'])) {
            return null;
        }

        $strikeKey = self::CACHE_STRIKES_PREFIX . md5($ip);
        // Critical threats immediately count as 2 strikes, others as 1
        $weight = ($threat['severity'] ?? '') === 'critical' ? 2 : 1;
        $strikes = Cache::increment($strikeKey, $weight);
        Cache::put($strikeKey, $strikes, 3600); // 1-hour rolling strike window

        $threshold = (int) ($config['auto_ban_threshold'] ?? 2);

        if ($strikes >= $threshold) {
            $hours = (int) ($config['auto_ban_hours'] ?? 24);
            $bannedUntil = $hours > 0 ? Carbon::now()->addHours($hours) : null;

            $banned = BannedIp::updateOrCreate(
                ['ip_address' => $ip],
                [
                    'reason' => "Auto-Ban: Triggered {$strikes} threat strikes ({$threat['attack_type']} via {$threat['attack_vector']})",
                    'attack_type' => $threat['attack_type'],
                    'strike_count' => $strikes,
                    'banned_until' => $bannedUntil,
                    'banned_by' => 'Security Shield (Auto-Jail)',
                    'is_active' => true,
                ]
            );

            // Invalidate cache immediately
            Cache::forget(self::CACHE_BAN_PREFIX . md5($ip));

            return $banned;
        }

        return null;
    }

    /**
     * Manually ban an IP address.
     */
    public static function banIp(string $ip, string $reason, ?int $hours = 24, string $bannedBy = 'Super Admin'): BannedIp
    {
        $bannedUntil = $hours > 0 ? Carbon::now()->addHours($hours) : null;

        $ban = BannedIp::updateOrCreate(
            ['ip_address' => $ip],
            [
                'reason' => $reason,
                'strike_count' => 1,
                'banned_until' => $bannedUntil,
                'banned_by' => $bannedBy,
                'is_active' => true,
            ]
        );

        Cache::forget(self::CACHE_BAN_PREFIX . md5($ip));

        return $ban;
    }

    /**
     * Unban an IP address.
     */
    public static function unbanIp(string $ip): bool
    {
        $ban = BannedIp::where('ip_address', $ip)->first();
        if ($ban) {
            $ban->update(['is_active' => false]);
        }

        Cache::forget(self::CACHE_BAN_PREFIX . md5($ip));
        Cache::forget(self::CACHE_STRIKES_PREFIX . md5($ip));

        return true;
    }

    /**
     * Apply active security response headers to safeguard against clickjacking,
     * MIME sniffing, protocol downgrade, and XSS.
     */
    public static function applySecurityHeaders(Response $response, ?Request $request = null): Response
    {
        $config = self::getConfig();
        if (empty($config['security_headers_enabled'])) {
            return $response;
        }

        $request ??= request();
        $isSecure = $request instanceof Request && $request->isSecure();
        $isApi = $request instanceof Request && $request->is('api/*');

        $headers = $response->headers;
        $headers->remove('X-Powered-By');

        $headers->set('X-Content-Type-Options', 'nosniff');
        $headers->set('X-Frame-Options', 'DENY');
        $headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $headers->set(
            'Permissions-Policy',
            'camera=(self), microphone=(self), geolocation=(self), payment=(), usb=(), magnetometer=(), gyroscope=(), accelerometer=(), browsing-topics=()'
        );
        $headers->set('Cross-Origin-Opener-Policy', 'same-origin-allow-popups');
        $headers->set('Cross-Origin-Resource-Policy', 'same-origin');

        if ($isSecure) {
            $headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains; preload');
        }

        $headers->set('Content-Security-Policy', self::buildContentSecurityPolicy($isApi, $isSecure));

        return $response;
    }

    /**
     * Build a strict Content-Security-Policy tailored for either API JSON
     * responses or the Vue 3 + Vite SPA shell.
     */
    public static function buildContentSecurityPolicy(bool $isApi, bool $isSecure): string
    {
        if ($isApi) {
            return "default-src 'none'; frame-ancestors 'none'; base-uri 'none'; form-action 'none'";
        }

        $nonce = Vite::cspNonce();
        $isHot = app()->isLocal() && Vite::isRunningHot();
        $viteHttp = $isHot ? ' http://127.0.0.1:5173 http://localhost:5173' : '';
        $viteWs = $isHot ? ' ws://127.0.0.1:5173 ws://localhost:5173' : '';

        $scriptSources = "'self'";
        if ($nonce) {
            $scriptSources .= " 'nonce-{$nonce}'";
        }
        $scriptSources .= " 'wasm-unsafe-eval'{$viteHttp}";

        $directives = [
            "default-src 'self'",
            "base-uri 'self'",
            "form-action 'self' https://accounts.google.com",
            "frame-ancestors 'none'",
            "object-src 'none'",
            "script-src {$scriptSources}",
            "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com{$viteHttp}",
            "font-src 'self' https://fonts.gstatic.com data:",
            "img-src 'self' data: blob: https://res.cloudinary.com https://api.qrserver.com https://lh3.googleusercontent.com",
            "media-src 'self' blob: https://res.cloudinary.com",
            "connect-src 'self' blob: data: https://res.cloudinary.com{$viteHttp}{$viteWs}",
            "worker-src 'self' blob:",
        ];

        if ($isSecure) {
            $directives[] = 'upgrade-insecure-requests';
        }

        return implode('; ', $directives);
    }

    /**
     * Check rate limiting for the incoming request IP.
     */
    public static function checkRateLimit(Request $request): bool
    {
        $config = self::getConfig();
        if (empty($config['rate_limit_enabled'])) {
            return true;
        }

        $isLoginRoute = $request->is('api/login', 'api/register');
        $limit = $isLoginRoute
            ? (int) ($config['login_rate_limit_rpm'] ?? 8)
            : (int) ($config['rate_limit_rpm'] ?? 120);

        $key = 'rate_rpm_' . ($isLoginRoute ? 'auth_' : 'gen_') . md5(self::rateLimitIdentity($request, $isLoginRoute));

        $current = Cache::increment($key);
        if ($current === 1) {
            Cache::put($key, 1, 60); // 1-minute expiration
        }

        return $current <= $limit;
    }

    /**
     * Who a request's budget belongs to.
     *
     * Not the IP alone: a whole dorm on one Wi-Fi (or a carrier's CGNAT) leaves
     * through one public address, so sixty residents paying their KHQR at once
     * - each sheet polling /bakong/check - would share one budget and all be
     * refused with 429. So:
     *
     *  - a signed-in caller (bearer token) gets a budget of their own;
     *  - sign-in / register is counted per account on that IP, so one person's
     *    typos never lock the room out (throttle:login still caps the IP);
     *  - everything else anonymous is counted per IP, as before.
     *
     * The shield runs before auth:sanctum, so the token is resolved here
     * through the sanctum guard; the guard keeps the user, so the route's own
     * auth check does not look it up a second time.
     */
    private static function rateLimitIdentity(Request $request, bool $isLoginRoute): string
    {
        $ip = (string) $request->ip();

        if ($isLoginRoute) {
            return 'ip:' . $ip . '|email:' . strtolower(trim((string) $request->input('email')));
        }

        try {
            $user = $request->bearerToken() ? auth('sanctum')->user() : null;
        } catch (\Throwable) {
            $user = null;
        }

        return $user ? 'user:' . $user->getAuthIdentifier() : 'ip:' . $ip;
    }

    /**
     * Sanitize request inputs against null-bytes and control character corruption.
     */
    public static function sanitizeRequest(Request $request): void
    {
        $config = self::getConfig();
        if (empty($config['input_sanitization_enabled'])) {
            return;
        }

        $clean = function ($input) use (&$clean) {
            if (is_array($input)) {
                return array_map($clean, $input);
            }
            if (is_string($input)) {
                // Strip null bytes
                return str_replace(["\0", "\x00"], '', $input);
            }
            return $input;
        };

        $sanitized = $clean($request->all());
        $request->merge($sanitized);
    }
}
