<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Company;
use Illuminate\Support\Facades\Storage;

class OnboardingController extends Controller
{
    public function index()
    {
        $company = auth()->user()->company;
        if ($company->onboarding_complete) {
            return redirect('/dashboard');
        }
        $step = request('step', 1);
        return view('onboarding.wizard', compact('company', 'step'));
    }

    public function updateCompany(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'address' => 'nullable|string',
            'phone' => 'nullable|string',
            'email' => 'nullable|email',
            'panNumber' => 'nullable|string',
            'registration_number' => 'nullable|string',
            'fiscal_year_start' => 'nullable|string',
        ]);

        $company = auth()->user()->company;
        $company->update($request->only(['name', 'address', 'phone', 'email', 'panNumber', 'registration_number', 'fiscal_year_start']));

        return redirect()->route('onboarding.index', ['step' => 2]);
    }

    public function updateSettings(Request $request)
    {
        $request->validate([
            'currency_symbol' => 'nullable|string|in:Rs.,NRs.,रू',
            'date_format' => 'nullable|string|in:BS,AD,both',
            'tax_rate' => 'nullable|numeric|min:0|max:100',
            'app_name' => 'nullable|string|max:255',
            'app_title' => 'nullable|string|max:255',
            'app_logo' => 'nullable|image|max:2048',
        ]);

        $company = auth()->user()->company;
        $settings = $company->settings ?? [];
        $settings['currency_symbol'] = $request->input('currency_symbol', 'Rs.');
        $settings['date_format'] = $request->input('date_format', 'BS');
        $settings['tax_rate'] = $request->input('tax_rate', 13);
        $settings['app_name'] = trim((string) $request->input('app_name', $settings['app_name'] ?? ''));
        $settings['app_title'] = trim((string) $request->input('app_title', $settings['app_title'] ?? ''));

        if ($request->hasFile('app_logo')) {
            if (!empty($settings['app_logo'])) {
                Storage::disk('public')->delete($settings['app_logo']);
            }

            $settings['app_logo'] = $request->file('app_logo')->store('branding', 'public');
        }
        $company->settings = $settings;
        $company->save();

        return redirect()->route('onboarding.index', ['step' => 3]);
    }

    public function createUsers(Request $request)
    {
        // Create additional users (optional step)
        $users = $request->input('users', []);
        foreach ($users as $userData) {
            if (!empty($userData['name']) && !empty($userData['email'])) {
                \App\Models\User::create([
                    'name' => $userData['name'],
                    'email' => $userData['email'],
                    'password' => bcrypt($userData['password'] ?? 'password123'),
                    'company_id' => auth()->user()->company_id,
                    'role_id' => $userData['role_id'] ?? null,
                    'is_active' => true,
                ]);
            }
        }

        return redirect()->route('onboarding.index', ['step' => 4]);
    }

    public function complete()
    {
        $company = auth()->user()->company;
        $company->onboarding_complete = true;
        $company->save();

        return redirect('/dashboard')->with('success', 'Setup complete! Welcome to ' . app_brand_name($company) . '.');
    }
}
