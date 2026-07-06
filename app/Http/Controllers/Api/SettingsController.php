<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Company;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class SettingsController extends Controller
{
    /**
     * Get current company settings.
     */
    public function show(Request $request)
    {
        $company = auth()->user()->company;

        $data = [
            'id' => $company->id,
            'name' => $company->name,
            'address' => $company->address,
            'phone' => $company->phone,
            'email' => $company->email,
            'panNumber' => $company->panNumber,
            'vatNumber' => $company->vatNumber,
            'logo' => $company->logo ? asset('storage/' . $company->logo) : null,
            'settings' => $company->settings ?? [],
            'category_level_labels' => $company->category_level_labels ?? [],
        ];

        return $this->successResponse($data);
    }

    /**
     * Update company settings.
     */
    public function update(Request $request)
    {
        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string',
            'panNumber' => 'nullable|string|max:50',
            'vatNumber' => 'nullable|string|max:50',
            // Billing settings (stored in settings JSON)
            'bill_prefix' => 'nullable|string|max:10',
            'quotation_prefix' => 'nullable|string|max:10',
            'default_tax_rate' => 'nullable|numeric|min:0|max:100',
            'currency_symbol' => 'nullable|string|max:5',
            'bill_footer' => 'nullable|string',
            'terms_conditions' => 'nullable|string',
            'tax_system' => 'nullable|in:none,pan,vat',
            'app_primary_color' => ['nullable', 'string', 'regex:/^(#?[0-9a-fA-F]{3}|#?[0-9a-fA-F]{6})$/'],
        ]);

        $company = auth()->user()->company;

        // Separate direct fields from settings fields
        $directFields = ['name', 'email', 'phone', 'address', 'panNumber', 'vatNumber'];
        $updateData = [];

        foreach ($directFields as $field) {
            if (array_key_exists($field, $validated)) {
                $updateData[$field] = $validated[$field];
            }
        }

        // Merge billing/settings fields into settings JSON
        $settingsFields = ['bill_prefix', 'quotation_prefix', 'default_tax_rate', 'currency_symbol', 'bill_footer', 'terms_conditions', 'tax_system', 'app_primary_color'];
        $newSettings = [];
        foreach ($settingsFields as $field) {
            if (array_key_exists($field, $validated)) {
                $newSettings[$field] = $validated[$field];
            }
        }

        // Brand colour is part of branding — only the super admin may change it.
        if (array_key_exists('app_primary_color', $newSettings)) {
            if (auth()->user()->isSuperAdmin()) {
                $newSettings['app_primary_color'] = app_brand_normalize_hex($newSettings['app_primary_color']);
            } else {
                unset($newSettings['app_primary_color']);
            }
        }

        if (!empty($newSettings)) {
            $existingSettings = $company->settings ?? [];
            $updateData['settings'] = array_merge($existingSettings, $newSettings);
        }

        $company->update($updateData);

        return $this->successResponse($company->fresh(), 'Settings updated successfully');
    }

    /**
     * Upload company logo.
     */
    public function updateLogo(Request $request)
    {
        $request->validate([
            'logo' => 'required|image|max:2048',
        ]);

        $company = auth()->user()->company;

        // Delete old logo
        if ($company->logo) {
            Storage::disk('public')->delete($company->logo);
        }

        $path = $request->file('logo')->store('logos', 'public');
        $company->update(['logo' => $path]);

        return $this->successResponse([
            'logo' => asset('storage/' . $path),
        ], 'Logo updated successfully');
    }
}
