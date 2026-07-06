<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class SessionController extends Controller
{
    public function index()
    {
        $currentSessionId = session()->getId();
        $companyId = auth()->user()->company_id;

        // Get all company user IDs
        $companyUserIds = User::where('company_id', $companyId)->pluck('id')->toArray();

        // Get all sessions for all company users
        $sessions = DB::table('sessions')
            ->whereIn('user_id', $companyUserIds)
            ->orderByDesc('last_activity')
            ->get()
            ->map(function ($session) use ($currentSessionId) {
                $session->is_current = ($session->id === $currentSessionId);
                $session->last_activity_at = \Carbon\Carbon::createFromTimestamp($session->last_activity);
                $session->device = $this->parseUserAgent($session->user_agent ?? '');
                return $session;
            });

        // Get users keyed by id for display
        $users = User::whereIn('id', $companyUserIds)
            ->select('id', 'name', 'email')
            ->get()
            ->keyBy('id');

        // Group sessions by user
        $groupedSessions = $sessions->groupBy('user_id');

        return view('settings.sessions', compact('sessions', 'users', 'groupedSessions', 'currentSessionId'));
    }

    public function destroyOthers(Request $request)
    {
        $request->validate([
            'password' => 'required|string',
        ]);

        if (!Hash::check($request->password, auth()->user()->password)) {
            return back()->with('error', 'The password you entered is incorrect.');
        }

        $currentSessionId = session()->getId();

        DB::table('sessions')
            ->where('user_id', auth()->id())
            ->where('id', '!=', $currentSessionId)
            ->delete();

        return back()->with('success', 'All other sessions have been logged out.');
    }

    /**
     * Force logout all sessions for a specific user (admin action).
     */
    public function destroyUserSessions($userId)
    {
        $companyId = auth()->user()->company_id;

        // Verify the target user is in the same company
        $targetUser = User::where('id', $userId)->where('company_id', $companyId)->first();

        if (!$targetUser) {
            return back()->with('error', 'User not found.');
        }

        // Don't allow force-logging-out yourself via this method
        if ((int)$userId === (int)auth()->id()) {
            return back()->with('error', 'Use "Log Out Other Devices" for your own sessions.');
        }

        $count = DB::table('sessions')
            ->where('user_id', $userId)
            ->delete();

        return back()->with('success', "Logged out {$targetUser->name} from {$count} session(s).");
    }

    public function destroy($sessionId)
    {
        $currentSessionId = session()->getId();
        $companyId = auth()->user()->company_id;

        if ($sessionId === $currentSessionId) {
            return back()->with('error', 'You cannot revoke the current session.');
        }

        // Allow revoking any session belonging to a company user
        $companyUserIds = User::where('company_id', $companyId)->pluck('id')->toArray();

        $deleted = DB::table('sessions')
            ->where('id', $sessionId)
            ->whereIn('user_id', $companyUserIds)
            ->delete();

        if ($deleted) {
            return back()->with('success', 'Session revoked successfully.');
        }

        return back()->with('error', 'Session not found.');
    }

    /**
     * Parse user agent string to extract browser and OS info.
     */
    private function parseUserAgent(string $ua): object
    {
        $browser = 'Unknown Browser';
        $os = 'Unknown OS';
        $device = 'Desktop';

        // Detect browser
        if (str_contains($ua, 'Edg/') || str_contains($ua, 'Edge/')) {
            $browser = 'Microsoft Edge';
        } elseif (str_contains($ua, 'OPR/') || str_contains($ua, 'Opera/')) {
            $browser = 'Opera';
        } elseif (str_contains($ua, 'Chrome/') && !str_contains($ua, 'Edg/')) {
            $browser = 'Google Chrome';
        } elseif (str_contains($ua, 'Firefox/')) {
            $browser = 'Mozilla Firefox';
        } elseif (str_contains($ua, 'Safari/') && !str_contains($ua, 'Chrome/')) {
            $browser = 'Safari';
        } elseif (str_contains($ua, 'MSIE') || str_contains($ua, 'Trident/')) {
            $browser = 'Internet Explorer';
        }

        // Detect OS
        if (str_contains($ua, 'Windows NT 10')) {
            $os = 'Windows 10/11';
        } elseif (str_contains($ua, 'Windows NT')) {
            $os = 'Windows';
        } elseif (str_contains($ua, 'Mac OS X')) {
            $os = 'macOS';
        } elseif (str_contains($ua, 'Linux') && !str_contains($ua, 'Android')) {
            $os = 'Linux';
        } elseif (str_contains($ua, 'Android')) {
            $os = 'Android';
        } elseif (str_contains($ua, 'iPhone') || str_contains($ua, 'iPad')) {
            $os = 'iOS';
        }

        // Detect device type
        if (str_contains($ua, 'Mobile') || str_contains($ua, 'Android') || str_contains($ua, 'iPhone')) {
            $device = 'Mobile';
        } elseif (str_contains($ua, 'iPad') || str_contains($ua, 'Tablet')) {
            $device = 'Tablet';
        }

        return (object)[
            'browser' => $browser,
            'os' => $os,
            'device' => $device,
            'icon' => $this->getDeviceIcon($device, $browser),
        ];
    }

    private function getDeviceIcon(string $device, string $browser): string
    {
        if ($device === 'Mobile') return 'fa-mobile-screen';
        if ($device === 'Tablet') return 'fa-tablet-screen-button';

        return match ($browser) {
            'Google Chrome' => 'fa-chrome',
            'Mozilla Firefox' => 'fa-firefox-browser',
            'Safari' => 'fa-safari',
            'Microsoft Edge' => 'fa-edge',
            'Opera' => 'fa-opera',
            default => 'fa-desktop',
        };
    }
}
