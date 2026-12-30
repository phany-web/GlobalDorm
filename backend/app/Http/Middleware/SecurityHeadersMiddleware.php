<?php

namespace App\Http\Middleware;

use App\Services\SecurityManager;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeadersMiddleware
{
    /**
     * Attach a per-request CSP nonce (for Vite & inline Blade scripts) and
     * apply the full HTTP security header suite to every web and API response.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->is('api/*')) {
            Vite::useCspNonce();
        }

        $response = $next($request);

        return SecurityManager::applySecurityHeaders($response, $request);
    }
}
