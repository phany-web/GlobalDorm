<?php

namespace App\Http\Middleware;

use App\Services\FeatureManager;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckFeatureEnabled
{
    /**
     * Intercept and block access to disabled system routes and functions.
     */
    public function handle(Request $request, Closure $next): Response
    {
        // 1. Never block Super Admin endpoints so Developer can always manage the system
        if ($request->is('api/super-admin*')) {
            return $next($request);
        }

        // 2. Developer root bypass: Super Admin has universal access even when a feature is disabled for public
        if ($request->user() && $request->user()->role === 'super_admin') {
            return $next($request);
        }

        // 3. Check if current route or feature is blocked
        $blocked = FeatureManager::checkBlocked($request);

        if ($blocked) {
            return response()->json([
                'message' => $blocked['message'] ?: 'មុខងារនេះត្រូវបានបិទដំណើរការជាបណ្ដោះអាសន្នដោយ Super Admin (This function is temporarily disabled by Super Admin).',
                'code' => 'feature_disabled',
                'type' => $blocked['type'] ?? 'feature',
                'feature' => $blocked['feature_key'] ?? null,
                'feature_name' => $blocked['feature_name'] ?? 'System Feature',
                'disabled_at' => $blocked['disabled_at'] ?? null,
            ], 503);
        }

        return $next($request);
    }
}
