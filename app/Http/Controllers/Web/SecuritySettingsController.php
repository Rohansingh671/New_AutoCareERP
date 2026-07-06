<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class SecuritySettingsController extends Controller
{
    public function index()
    {
        $company = auth()->user()->company;
        $settings = $company->settings ?? [];

        $passwordPolicy = $settings['password_policy'] ?? [
            'min_length' => 8,
            'require_uppercase' => false,
            'require_numbers' => false,
            'require_special' => false,
        ];

        $autoLogoutMinutes = $settings['auto_logout_minutes'] ?? 30;
        $backupFrequency = $settings['backup_frequency'] ?? 'weekly';
        $backupRetentionDays = $settings['backup_retention_days'] ?? 30;

        return view('settings.security', compact(
            'company',
            'passwordPolicy',
            'autoLogoutMinutes',
            'backupFrequency',
            'backupRetentionDays'
        ));
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'min_length' => 'required|integer|min:6|max:20',
            'require_uppercase' => 'nullable|boolean',
            'require_numbers' => 'nullable|boolean',
            'require_special' => 'nullable|boolean',
            'auto_logout_minutes' => 'required|integer|in:15,30,60,120,480',
            'backup_frequency' => 'required|string|in:daily,weekly,biweekly,monthly',
            'backup_retention_days' => 'required|integer|min:1|max:365',
        ]);

        $company = auth()->user()->company;
        $settings = $company->settings ?? [];

        $settings['password_policy'] = [
            'min_length' => (int)$validated['min_length'],
            'require_uppercase' => (bool)($request->input('require_uppercase', false)),
            'require_numbers' => (bool)($request->input('require_numbers', false)),
            'require_special' => (bool)($request->input('require_special', false)),
        ];

        $settings['auto_logout_minutes'] = (int)$validated['auto_logout_minutes'];
        $settings['backup_frequency'] = $validated['backup_frequency'];
        $settings['backup_retention_days'] = (int)$validated['backup_retention_days'];

        $company->update(['settings' => $settings]);

        return back()->with('success', 'Security settings updated successfully.');
    }
}
