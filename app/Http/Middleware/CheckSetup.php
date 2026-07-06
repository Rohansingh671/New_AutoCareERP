<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Models\User;

class CheckSetup
{
    /**
     * If no users exist in the database, redirect to the setup page.
     * This is the initial setup check - if no one has set up the software yet,
     * we show the setup wizard instead of login.
     */
    public function handle(Request $request, Closure $next)
    {
        // Skip if already on setup routes
        if ($request->is('setup*')) {
            return $next($request);
        }

        // Check if any standard (tenant) users exist. The seeded super admin
        // is excluded so it never short-circuits the first-run setup wizard.
        if (User::standard()->count() === 0) {
            return redirect()->route('setup.index');
        }

        return $next($request);
    }
}
