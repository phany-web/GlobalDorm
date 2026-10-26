<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;

class AuditLogger
{
    /**
     * Log a detected security threat or attack attempt.
     */
    public static function logAttack(Request $request, array $threat, int $statusCode = 403): AuditLog
    {
        $user = $request->user();

        return AuditLog::create([
            'user_id' => $user?->id,
            'user_name' => $user?->name ?? 'Anonymous / Attacker',
            'user_email' => $user?->email,
            'role' => $user?->role ?? 'guest',
            'action' => strtolower($threat['attack_type']) . '_attempt',
            'category' => 'security',
            'severity' => $threat['severity'] ?? 'high',
            'description' => "Security Threat Blocked: Detected {$threat['attack_type']} via {$threat['attack_vector']}",
            'ip_address' => $request->ip(),
            'user_agent' => $request->header('User-Agent'),
            'method' => $request->method(),
            'url' => $request->fullUrl(),
            'status' => 'blocked',
            'status_code' => $statusCode,
            'is_attack' => true,
            'attack_type' => $threat['attack_type'],
            'attack_vector' => $threat['attack_vector'],
            'attack_payload' => $threat['attack_payload'],
            'attack_explanation' => $threat['explanation'] ?? '',
            'mitigation' => $threat['mitigation'] ?? '',
            'metadata' => [
                'headers' => [
                    'referer' => $request->header('referer'),
                    'origin' => $request->header('origin'),
                    'accept' => $request->header('accept'),
                ],
                'client_ip' => $request->ip(),
            ],
        ]);
    }

    /**
     * Record a standard user or system action into the audit trail.
     */
    public static function record(
        ?User $user,
        string $action,
        string $description,
        string $category = 'system',
        string $severity = 'info',
        string $status = 'success',
        ?int $statusCode = 200,
        ?Request $request = null,
        ?array $metadata = null
    ): AuditLog {
        $ip = $request ? $request->ip() : request()->ip();
        $ua = $request ? $request->header('User-Agent') : request()->header('User-Agent');
        $method = $request ? $request->method() : request()->method();
        $url = $request ? $request->fullUrl() : request()->fullUrl();

        return AuditLog::create([
            'user_id' => $user?->id,
            'user_name' => $user?->name ?? 'System Process',
            'user_email' => $user?->email,
            'role' => $user?->role ?? 'system',
            'action' => $action,
            'category' => $category,
            'severity' => $severity,
            'description' => $description,
            'ip_address' => $ip,
            'user_agent' => $ua,
            'method' => $method,
            'url' => $url,
            'status' => $status,
            'status_code' => $statusCode,
            'is_attack' => false,
            'metadata' => $metadata,
        ]);
    }
}
