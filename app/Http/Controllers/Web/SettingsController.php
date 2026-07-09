<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\ProductCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules\Password;

class SettingsController extends Controller
{
    public function index()
    {
        $company = auth()->user()->company;
        $settings = (object)($company->settings ?? []);
        
        // Detect the max category level used in the system
        $maxCategoryLevel = ProductCategory::where('company_id', $company->id)->max('level') ?? 0;
        // Show levels 0 through maxCategoryLevel (at minimum level 0)
        $categoryLevelCount = max($maxCategoryLevel + 1, 1);
        
        return view('settings.index', compact('company', 'settings', 'categoryLevelCount'));
    }

    public function updateCompany(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string',
            'logo' => 'nullable|image|max:2048',
        ]);

        $company = auth()->user()->company;

        if ($request->hasFile('logo')) {
            if ($company->logo) {
                Storage::disk('public')->delete($company->logo);
            }
            $validated['logo'] = $request->file('logo')->store('logos', 'public');
        }

        $company->update($validated);

        return back()->with('success', 'Company profile updated successfully.');
    }

    public function updateBranding(Request $request)
    {
        // Branding is a platform-level (super admin only) setting. The route
        // is already gated by the super_admin middleware; this is defence in depth.
        abort_unless(auth()->user()->isSuperAdmin(), 403);

        $validated = $request->validate([
            'app_name' => 'nullable|string|max:255',
            'app_title' => 'nullable|string|max:255',
            'app_primary_color' => ['nullable', 'string', 'regex:/^(#?[0-9a-fA-F]{3}|#?[0-9a-fA-F]{6})$/'],
            'app_logo' => 'nullable|image|max:2048',
            'remove_app_logo' => 'nullable|boolean',
        ]);

        // Branding is stored on the primary company (app_branding() falls back
        // to the first company), so target the super admin's company or the first one.
        $company = auth()->user()->company ?? Company::query()->first();

        abort_if($company === null, 404, 'No company has been set up yet.');

        $settings = $company->settings ?? [];

        $settings['app_name'] = trim((string) ($validated['app_name'] ?? ''));
        $settings['app_title'] = trim((string) ($validated['app_title'] ?? ''));
        $settings['app_primary_color'] = app_brand_normalize_hex(
            $validated['app_primary_color'] ?? ($settings['app_primary_color'] ?? '')
        );

        if ($request->boolean('remove_app_logo') && !empty($settings['app_logo'])) {
            Storage::disk('public')->delete($settings['app_logo']);
            $settings['app_logo'] = null;
        }

        if ($request->hasFile('app_logo')) {
            if (!empty($settings['app_logo'])) {
                Storage::disk('public')->delete($settings['app_logo']);
            }
            $settings['app_logo'] = $request->file('app_logo')->store('branding', 'public');
        }

        $company->update(['settings' => $settings]);

        return back()->with('success', 'Branding updated successfully.');
    }

    public function updateUser(Request $request)
    {
        $user = auth()->user();
        
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email,' . $user->id,
            'avatar' => 'nullable|image|max:2048',
        ]);

        if ($request->hasFile('avatar')) {
            // Delete old avatar
            if ($user->avatar) {
                Storage::disk('public')->delete($user->avatar);
            }
            $validated['avatar'] = $request->file('avatar')->store('avatars', 'public');
        }

        if ($request->boolean('remove_avatar') && $user->avatar) {
            Storage::disk('public')->delete($user->avatar);
            $validated['avatar'] = null;
        }

        $user->update($validated);

        return back()->with('success', 'Profile updated successfully.');
    }

    public function updateBilling(Request $request)
    {
        $validated = $request->validate([
            'bill_prefix' => 'nullable|string|max:10',
            'quotation_prefix' => 'nullable|string|max:10',
            'default_tax_rate' => 'nullable|numeric|min:0|max:100',
            'currency_symbol' => 'nullable|string|max:5',
            'bill_footer' => 'nullable|string',
            'terms_conditions' => 'nullable|string',
        ]);

        $company = auth()->user()->company;
        $settings = $company->settings ?? [];
        
        $company->update([
            'settings' => array_merge($settings, $validated),
        ]);

        return back()->with('success', 'Billing settings updated successfully.');
    }

    public function updateNotifications(Request $request)
    {
        $request->validate([
            'notifications_enabled' => 'nullable|boolean',
            'notify_out_of_stock' => 'nullable|boolean',
            'notify_low_stock' => 'nullable|boolean',
            'notify_overdue_bills' => 'nullable|boolean',
            'notify_due_today' => 'nullable|boolean',
            'notify_emi_due' => 'nullable|boolean',
            'emi_reminder_days' => 'required|integer|min:0|max:30',
            'notify_chat_messages' => 'nullable|boolean',
        ]);

        $company = auth()->user()->company;
        $settings = $company->settings ?? [];

        $settings['notification_settings'] = [
            'enabled' => $request->boolean('notifications_enabled'),
            'out_of_stock' => $request->boolean('notify_out_of_stock'),
            'low_stock' => $request->boolean('notify_low_stock'),
            'overdue_bills' => $request->boolean('notify_overdue_bills'),
            'due_today' => $request->boolean('notify_due_today'),
            'emi_due' => $request->boolean('notify_emi_due'),
            'emi_reminder_days' => $request->integer('emi_reminder_days'),
            'chat_messages' => $request->boolean('notify_chat_messages'),
        ];

        $company->update(['settings' => $settings]);

        return back()->with('success', 'Notification settings updated successfully.');
    }

    public function updatePassword(Request $request)
    {
        $validated = $request->validate([
            'current_password' => 'required|current_password',
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        auth()->user()->update([
            'password' => Hash::make($validated['password']),
        ]);

        return back()->with('success', 'Password changed successfully.');
    }

    public function updateCategoryLabels(Request $request)
    {
        $company = auth()->user()->company;
        
        $labels = [];
        foreach ($request->input('level_labels', []) as $level => $label) {
            if (!empty(trim($label))) {
                $labels[(int)$level] = trim($label);
            }
        }

        $company->update([
            'category_level_labels' => $labels,
        ]);

        return back()->with('success', 'Category level labels updated successfully.');
    }

    public function updateTaxSystem(Request $request)
    {
        $validated = $request->validate([
            'tax_system' => 'required|in:none,pan,vat',
            'panNumber' => 'nullable|string|max:50',
            'vatNumber' => 'nullable|string|max:50',
        ]);

        $company = auth()->user()->company;
        $settings = $company->settings ?? [];
        $settings['tax_system'] = $validated['tax_system'];

        $updateData = ['settings' => $settings];

        // Only save the relevant tax number based on selected system
        if ($validated['tax_system'] === 'pan') {
            $updateData['panNumber'] = $validated['panNumber'];
            $updateData['vatNumber'] = null;
        } elseif ($validated['tax_system'] === 'vat') {
            $updateData['vatNumber'] = $validated['vatNumber'];
            $updateData['panNumber'] = null;
        } else {
            $updateData['panNumber'] = null;
            $updateData['vatNumber'] = null;
        }

        $company->update($updateData);

        return back()->with('success', 'Tax system settings updated successfully.');
    }

    public function updateSupport(Request $request)
    {
        $validated = $request->validate([
            'support_phone' => 'nullable|string|max:30',
            'support_whatsapp' => 'nullable|string|max:30',
            'support_email' => 'nullable|email|max:255',
        ]);

        $company = auth()->user()->company;
        $settings = $company->settings ?? [];
        $settings['support_phone'] = $validated['support_phone'] ?? '';
        $settings['support_whatsapp'] = $validated['support_whatsapp'] ?? '';
        $settings['support_email'] = $validated['support_email'] ?? '';

        $company->update(['settings' => $settings]);

        return back()->with('success', 'Support contact details updated successfully.');
    }

    public function updateDateSystem(Request $request)
    {
        $validated = $request->validate([
            'date_system' => 'required|in:ad,bs',
        ]);

        $company = auth()->user()->company;
        $settings = $company->settings ?? [];
        $settings['date_system'] = $validated['date_system'];

        $company->update(['settings' => $settings]);

        return back()->with('success', 'Date system updated successfully.');
    }
}