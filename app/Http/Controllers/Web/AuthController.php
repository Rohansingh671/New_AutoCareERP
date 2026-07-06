<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Company;
use App\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use App\Services\ActivityLogger;

class AuthController extends Controller
{
    public function showLogin()
    {
        // If no standard users exist yet, redirect to setup. The seeded
        // super admin is excluded so it doesn't bypass the setup wizard.
        if (User::standard()->count() === 0) {
            return redirect()->route('setup.index');
        }

        return view('auth.login');
    }

    public function login(Request $request)
    {
        $request->validate([
            'login' => 'required|string',
            'password' => 'required',
        ]);

        // Accept either an email address or a username (the super admin logs
        // in by username). Anything that isn't a valid email is treated as a
        // username so normal email logins keep working unchanged.
        $login = $request->input('login');
        $field = filter_var($login, FILTER_VALIDATE_EMAIL) ? 'email' : 'username';

        $credentials = [
            $field => $login,
            'password' => $request->input('password'),
        ];

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $user = Auth::user();

            // Check if account is active
            if ($user->is_active === false) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
                return back()->withErrors([
                    'login' => 'Your account has been deactivated. Please contact the administrator.',
                ])->onlyInput('login');
            }

            // The super admin has no company of its own. Attach it to the
            // primary company so it can navigate the app and manage branding.
            if ($user->isSuperAdmin() && $user->company_id === null) {
                $primaryCompany = Company::query()->first();
                if ($primaryCompany) {
                    $user->forceFill(['company_id' => $primaryCompany->id])->save();
                }
            }

            $request->session()->regenerate();

            // Log successful login
            ActivityLogger::logLogin();

            // Redirect employee-role users to employee portal
            if ($user->role && $user->role->slug === 'employee') {
                return redirect()->route('employee-portal.dashboard');
            }

            return redirect()->intended(route('dashboard'));
        }

        return back()->withErrors([
            'login' => 'The provided credentials do not match our records.',
        ])->onlyInput('login');
    }

    public function logout(Request $request)
    {
        // Log logout before destroying session
        ActivityLogger::logLogout();

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login');
    }
}
