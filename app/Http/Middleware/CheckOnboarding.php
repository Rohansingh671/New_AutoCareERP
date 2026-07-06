<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class CheckOnboarding
{
    public function handle(Request $request, Closure $next)
    {
        // The super admin is not bound by tenant onboarding.
        if (auth()->check() && auth()->user()->isSuperAdmin()) {
            return $next($request);
        }

        if (auth()->check() && auth()->user()->company) {
            $company = auth()->user()->company;
            if (!$company->onboarding_complete && !$request->is('onboarding*') && !$request->is('setup*') && !$request->is('logout')) {
                return redirect()->route('onboarding.index');
            }
        }
        return $next($request);
    }
}
