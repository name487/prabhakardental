<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequirePasswordChange
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->must_change_password && ! $request->routeIs('password.*', 'logout')) {
            return $request->expectsJson() ? response()->json(['message' => 'Change your password first.'], 403) : redirect()->route('password.edit');
        }

        return $next($request);
    }
}
