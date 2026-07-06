<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EmployeeRedirect
{
    /**
     * Redirect employee-role users to the employee portal.
     * Employees can access employee-portal routes, chat, notifications, and logout.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        // Only apply to authenticated users with employee role
        if (!$user || !$user->role || $user->role->slug !== 'employee') {
            return $next($request);
        }

        // Allow access to employee portal routes
        if ($request->routeIs('employee-portal.*')) {
            return $next($request);
        }

        // Allow chat routes so employees can access the chat feed.
        if ($request->routeIs('chat.*')) {
            return $next($request);
        }

        // Allow notification routes for top-bar alerts.
        if ($request->routeIs('notifications.*')) {
            return $next($request);
        }

        // Allow logout
        if ($request->routeIs('logout')) {
            return $next($request);
        }

        // Allow profile routes (if they exist for changing password, etc.)
        if ($request->routeIs('profile.*')) {
            return $next($request);
        }

        // Redirect all other routes to employee portal dashboard
        return redirect()->route('employee-portal.dashboard');
    }
}
