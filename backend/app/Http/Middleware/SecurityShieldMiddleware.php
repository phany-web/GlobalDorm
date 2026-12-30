<?php

namespace App\Http\Middleware;

use App\Models\AuditLog;
use App\Services\AuditLogger;
use App\Services\SecurityManager;
use App\Services\SecurityThreatDetector;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityShieldMiddleware
{
    /**
     * Handle an incoming request through the multi-layered defense pipeline.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $ip = $request->ip();

        // 1. EMERGENCY LOCKDOWN / DEFCON DEFENSE GATE
        $securityConfig = SecurityManager::getConfig();
        if (!empty($securityConfig['emergency_lockdown'])) {
            $user = $request->user();
            // Allow super admin bypass to manage and debug
            if (!$user || $user->role !== 'super_admin') {
                return response()->json([
                    'message' => 'GSCDorm Emergency Security Lockdown: ប្រព័ន្ធត្រូវបានចាក់សោរបណ្ដោះអាសន្នដោយ Super Admin សម្រាប់ការថែទាំសន្តិសុខជាបន្ទាន់។ មានតែ Developer Super Admin ប៉ុណ្ណោះដែលអាចចូលប្រើប្រាស់បាន។',
                    'status' => 'emergency_lockdown',
                    'code' => 503,
                ], 503);
            }
        }

        // Whitelist super admin audit & simulation routes so developer can manage defenses without blocking
        if ($request->is('api/super-admin/audit-logs*', 'api/super-admin/security*')) {
            $response = $next($request);
            return SecurityManager::applySecurityHeaders($response, $request);
        }

        // 2. ACTIVE IP BAN / JAIL GATE
        $banned = SecurityManager::isIpBanned($ip);
        if ($banned) {
            return response()->json([
                'message' => 'Access Denied: Your IP address has been banned by GSCDorm Security Shield due to malicious cyber attack activity.',
                'ip' => $ip,
                'reason' => $banned->reason,
                'banned_until' => $banned->banned_until?->toIso8601String() ?? 'Permanent Ban',
                'strike_count' => $banned->strike_count,
                'code' => 403,
            ], 403);
        }

        // 3. BURST RATE LIMITING & ANTI-BRUTE-FORCE GATE
        if (!SecurityManager::checkRateLimit($request)) {
            AuditLogger::record(
                $request->user(),
                'rate_limit_exceeded',
                "Rate limit exceeded from IP {$ip} on {$request->method()} /{$request->path()}",
                'security',
                'warning',
                'blocked',
                429,
                $request
            );

            return response()->json([
                'message' => 'Too Many Requests: Rate limit threshold exceeded. Please wait a moment before trying again.',
                'retry_after_seconds' => 60,
                'code' => 429,
            ], 429);
        }

        // 4. INPUT SANITIZATION (Strip null bytes and binary control code injection)
        SecurityManager::sanitizeRequest($request);

        // 5. EXPLOIT & THREAT SIGNATURE INSPECTION
        $threat = SecurityThreatDetector::inspect($request);

        if ($threat) {
            $log = AuditLogger::logAttack($request, $threat, 403);

            // Record strike against IP and trigger Auto-Ban if threshold reached
            $bannedRecord = SecurityManager::recordThreatStrike($ip, $threat);

            if (!empty($threat['should_block'])) {
                $msg = 'GSCDorm Security Shield: ការវាយប្រហារត្រូវបានទប់ស្កាត់ដោយស្វ័យប្រវត្តិ (Malicious request detected and blocked).';
                if ($bannedRecord) {
                    $msg .= ' Your IP address has now been jailed/banned for security violations.';
                }

                $response = response()->json([
                    'message' => $msg,
                    'threat_type' => $threat['attack_type'],
                    'severity' => $threat['severity'],
                    'vector' => $threat['attack_vector'],
                    'auto_banned' => $bannedRecord ? true : false,
                    'incident_id' => $log->id,
                ], 403);

                return SecurityManager::applySecurityHeaders($response, $request);
            }
        }

        // 6. PROCESS REQUEST THROUGH THE APPLICATION
        $response = $next($request);

        // 7. POST-EXECUTION DEFENSES: APPLY SECURITY RESPONSE HEADERS
        $response = SecurityManager::applySecurityHeaders($response, $request);

        // 8. LOG STATE-CHANGING OPERATIONS INTO AUDIT TRAIL
        $this->logStateChangingAction($request, $response);

        return $response;
    }

    /**
     * Auto-record state-changing actions into the audit trail.
     */
    protected function logStateChangingAction(Request $request, Response $response): void
    {
        $method = $request->method();

        // Only log state modifications (POST, PUT, PATCH, DELETE) and Auth endpoints
        if (!in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE']) && !$request->is('api/login', 'api/logout')) {
            return;
        }

        // Skip internal/health routes or high-frequency polling
        if ($request->is('up', 'api/system-features/status', 'api/chat/messages/poll*')) {
            return;
        }

        $user = $request->user();
        $path = $request->path();
        $statusCode = $response->getStatusCode();
        $isSuccess = $statusCode >= 200 && $statusCode < 400;

        // Categorize action and create human-readable description
        $category = 'operations';
        $severity = 'info';
        $action = strtolower($method) . '_' . str_replace('/', '_', $path);
        $description = "Executed {$method} on /{$path}";

        if (str_contains($path, 'login')) {
            $category = 'auth';
            $action = $isSuccess ? 'user_login' : 'login_failed';
            $severity = $isSuccess ? 'info' : 'warning';
            $description = $isSuccess
                ? "User \"{$user?->name}\" ({$user?->role}) logged into system"
                : "Failed login attempt for email \"{$request->input('email')}\"";
        } elseif (str_contains($path, 'logout')) {
            $category = 'auth';
            $action = 'user_logout';
            $description = "User \"{$user?->name}\" signed out";
        } elseif (str_contains($path, 'register')) {
            $category = 'auth';
            $action = 'student_registered';
            $description = "New student registered account: {$request->input('name')} ({$request->input('email')})";
        } elseif (str_contains($path, 'bakong') || str_contains($path, 'payments')) {
            $category = 'billing';
            $action = 'payment_action';
            $description = "Processed payment transaction via Bakong KHQR";
        } elseif (str_contains($path, 'bills')) {
            $category = 'billing';
            $action = 'billing_update';
            $description = "Billing invoice updated / generated";
        } elseif (str_contains($path, 'maintenance')) {
            $category = 'facility';
            $action = 'maintenance_action';
            $description = "Room maintenance ticket operation performed";
        } elseif (str_contains($path, 'announcements')) {
            $category = 'communication';
            $action = 'announcement_posted';
            $description = "Dormitory announcement posted or updated";
        } elseif (str_contains($path, 'super-admin/features')) {
            $category = 'system';
            $severity = 'warning';
            $action = 'killswitch_toggled';
            $description = "Super Admin toggled function kill-switch or firewall rule";
        } elseif (str_contains($path, 'super-admin/users')) {
            $category = 'system';
            $severity = 'warning';
            $action = 'superadmin_user_management';
            $description = "Super Admin modified user account / privileges";
        } elseif (str_contains($path, 'clear-cache')) {
            $category = 'system';
            $severity = 'warning';
            $action = 'cache_cleared';
            $description = "Super Admin purged application memory cache";
        } elseif (str_contains($path, 'super-admin/security')) {
            $category = 'security';
            $severity = 'warning';
            $action = 'security_defense_reconfigured';
            $description = "Super Admin updated active firewall defense rules";
        }

        AuditLog::create([
            'user_id' => $user?->id,
            'user_name' => $user?->name ?? ($request->input('name') ?: 'Guest / Unauthenticated'),
            'user_email' => $user?->email ?? $request->input('email'),
            'role' => $user?->role ?? 'guest',
            'action' => $action,
            'category' => $category,
            'severity' => $severity,
            'description' => $description,
            'ip_address' => $request->ip(),
            'user_agent' => $request->header('User-Agent'),
            'method' => $method,
            'url' => $request->fullUrl(),
            'status' => $isSuccess ? 'success' : 'failed',
            'status_code' => $statusCode,
            'is_attack' => false,
            'metadata' => [
                'route' => $path,
                'status' => $statusCode,
            ],
        ]);
    }
}
