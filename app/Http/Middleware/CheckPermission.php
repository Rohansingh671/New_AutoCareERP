<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckPermission
{
    /**
     * Handle an incoming request.
     *
     * @param  string  ...$permissions  One or more permission slugs (user needs ANY of them)
     */
    public function handle(Request $request, Closure $next, string ...$permissions): Response
    {
        $user = $request->user();

        if (!$user) {
            return redirect()->route('login');
        }

        // Check if user is active
        if (!$user->is_active) {
            auth()->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            return redirect()->route('login')->withErrors([
                'email' => 'Your account has been deactivated. Please contact the administrator.',
            ]);
        }

        // Owner always has access
        if ($user->isOwner()) {
            return $next($request);
        }

        // Users without a role have no access (except to basic dashboard)
        if (!$user->role) {
            if ($request->routeIs('dashboard') || $request->routeIs('logout')) {
                return $next($request);
            }
            abort(403, 'You do not have a role assigned. Please contact the administrator.');
        }

        // If no specific permissions required, just check active user with role
        if (empty($permissions)) {
            return $next($request);
        }

        // Check if user has any of the required permissions
        if ($user->hasAnyPermission($permissions)) {
            return $next($request);
        }

        abort(403, 'You do not have permission to access this resource.');
    }
}
