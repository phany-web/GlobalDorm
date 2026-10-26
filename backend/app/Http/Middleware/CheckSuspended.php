<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckSuspended
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->isSuspended()) {
            // Revoke current access token so user is forced to log out
            $user->currentAccessToken()?->delete();

            $untilFormatted = $user->suspended_until
                ? $user->suspended_until->timezone(config('app.timezone', 'Asia/Phnom_Penh'))->format('d/m/Y H:i')
                : 'Further notice';
            $diffForHumans = $user->suspended_until ? $user->suspended_until->diffForHumans() : '';
            $reason = $user->suspended_reason ?: 'No specific reason provided';

            return response()->json([
                'message' => "គណនីរបស់អ្នកត្រូវបានផ្អាកជាបណ្ដោះអាសន្ន។ មូលហេតុ៖ {$reason}។ ពេលវេលាបើកដំណើរការឡើងវិញ៖ {$untilFormatted} ({$diffForHumans})",
                'code' => 'account_suspended',
                'suspended' => true,
                'suspended_reason' => $reason,
                'suspended_until' => $user->suspended_until ? $user->suspended_until->toIso8601String() : null,
                'suspended_until_formatted' => $untilFormatted,
                'suspended_until_diff' => $diffForHumans,
            ], 403);
        }

        return $next($request);
    }
}
