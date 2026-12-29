<?php

namespace App\Http\Middleware;

use App\Models\AuditLog;
use App\Models\Setting;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Signs out users who have not done anything for the configured time. Background refreshes
 * (marked with the X-Background header) are checked but do not count as activity.
 */
class EnforceIdleTimeout
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::check()) {
            return $next($request);
        }

        $last = (int) $request->session()->get('last_activity_at', now()->timestamp);
        $user = Auth::user();

        if (! $user->is_active || now()->timestamp - $last > max(1, Setting::int('session_timeout_minutes')) * 60) {
            if ($user->is_active) {
                AuditLog::record('timeout', 'Signed out after inactivity', $user);
            }
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return $request->expectsJson()
                ? response()->json(['message' => 'Your session has ended. Sign in again.'], 401)
                : redirect()->route('login')->with('status', $user->is_active ? 'You were signed out after a period of inactivity.' : 'This account is disabled.');
        }

        if (! $request->hasHeader('X-Background')) {
            $request->session()->put('last_activity_at', now()->timestamp);
        }

        return $next($request);
    }
}
