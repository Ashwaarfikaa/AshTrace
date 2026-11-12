<?php

namespace App\Http\Middleware;

use App\Enums\UserRole;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     * @param  string  ...$roles Allowed role names (e.g. 'ADMIN', 'OPERATOR')
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        // 1. Check if user is authenticated
        if (! $user) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthenticated. Please log in first.',
                ], 401);
            }

            return redirect()->guest(route('login'));
        }

        // 2. Normalize user role value (handle enum or raw string)
        $userRoleValue = $user->role instanceof UserRole ? $user->role->value : (string) $user->role;

        // 3. Compare against allowed roles (case-insensitive)
        $allowed = array_map('strtoupper', $roles);
        if (! in_array(strtoupper($userRoleValue), $allowed, true)) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Forbidden. Your role ('.$userRoleValue.') is not authorized to access this resource.',
                ], 403);
            }

            abort(403, 'Unauthorized access: You do not have permission to view this page.');
        }

        return $next($request);
    }
}

