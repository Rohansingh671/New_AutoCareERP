<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Company;
use App\Models\Role;
use App\Models\Branch;
use App\Models\Department;
use App\Models\ProductCategory;
use App\Models\LeaveType;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;

class SetupController extends Controller
{
    /**
     * Show setup wizard
     * - Step 1 (create admin) only accessible if no users exist
     * - Steps 2-7 accessible to logged-in users whose company hasn't completed onboarding
     */
    public function index()
    {
        $step = (int) request('step', 1);

        // If standard users already exist, only allow steps 2+ for the logged-in owner
        if (User::standard()->count() > 0) {
            if (!auth()->check()) {
                return redirect()->route('login');
            }

            $company = auth()->user()->company;

            // If onboarding is already complete, go to dashboard
            if ($company && $company->onboarding_complete) {
                return redirect()->route('dashboard');
            }

            // Force to at least step 2 (admin already created)
            $step = max(2, $step);
        }

        $step = max(1, min($step, 7));

        // Get roles for team member step
        $roles = Role::whereNull('company_id')
            ->where('is_owner', false)
            ->get();

        return view('setup.wizard', compact('step', 'roles'));
    }

    /**
     * Step 1: Create admin user and company
     */
    public function createAdmin(Request $request)
    {
        if (User::standard()->count() > 0) {
            return redirect()->route('login');
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => ['required', 'confirmed', Password::min(8)],
            'company_name' => 'required|string|max:255',
            'company_phone' => 'nullable|string|max:20',
            'company_email' => 'nullable|email|max:255',
            'company_address' => 'nullable|string|max:500',
            'pan_number' => 'nullable|string|max:20',
            'registration_number' => 'nullable|string|max:50',
            'fiscal_year_start' => 'nullable|string|in:shrawan,baisakh',
        ]);

        DB::transaction(function () use ($validated) {
            // Ensure roles and permissions exist
            $this->ensureRolesExist();

            $ownerRole = Role::where('slug', 'owner')->whereNull('company_id')->first();

            // Create user
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'role_id' => $ownerRole?->id,
                'is_active' => true,
            ]);

            // Create company
            $company = Company::create([
                'user_id' => $user->id,
                'name' => $validated['company_name'],
                'phone' => $validated['company_phone'] ?? null,
                'email' => $validated['company_email'] ?? null,
                'address' => $validated['company_address'] ?? null,
                'panNumber' => $validated['pan_number'] ?? null,
                'registration_number' => $validated['registration_number'] ?? null,
                'fiscal_year_start' => $validated['fiscal_year_start'] ?? 'shrawan',
                'onboarding_complete' => false,
            ]);

            // Link user to company
            $user->update(['company_id' => $company->id]);

            // Seed Chart of Accounts
            \Database\Seeders\ChartOfAccountsSeeder::seedForCompany($company->id);

            // Seed Leave Types
            \Database\Seeders\LeaveTypesSeeder::seedForCompany($company->id);

            // Login the admin
            Auth::login($user);
        });

        return redirect()->route('setup.index', ['step' => 2]);
    }

    /**
     * Step 2: Business settings
     */
    public function updateSettings(Request $request)
    {
        $request->validate([
            'currency_symbol' => 'required|string|in:Rs.,NRs.,रू',
            'date_format' => 'required|string|in:BS,AD,both',
            'tax_rate' => 'required|numeric|min:0|max:100',
            'tax_system' => 'nullable|string|in:pan,vat,none',
            'dark_mode' => 'nullable|string|in:light,dark,system',
            'language' => 'nullable|string|in:en,np',
            'bill_prefix' => 'nullable|string|max:10',
            'bill_start_number' => 'nullable|integer|min:1',
            'app_name' => 'nullable|string|max:255',
            'app_title' => 'nullable|string|max:255',
            'app_logo' => 'nullable|image|max:2048',
        ]);

        $company = auth()->user()->company;
        $settings = $company->settings ?? [];

        $settings['currency_symbol'] = $request->input('currency_symbol', 'Rs.');
        $settings['date_format'] = $request->input('date_format', 'BS');
        $settings['tax_rate'] = $request->input('tax_rate', 13);
        $settings['tax_system'] = $request->input('tax_system', 'pan');
        $settings['dark_mode'] = $request->input('dark_mode', 'light');
        $settings['language'] = $request->input('language', 'en');
        $settings['bill_prefix'] = $request->input('bill_prefix', 'INV-');
        $settings['bill_start_number'] = $request->input('bill_start_number', 1);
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

        // Update user locale
        auth()->user()->update(['locale' => $request->input('language', 'en')]);

        return redirect()->route('setup.index', ['step' => 3]);
    }

    /**
     * Step 3: Branches setup
     */
    public function setupBranches(Request $request)
    {
        $request->validate([
            'branches' => 'nullable|array',
            'branches.*.name' => 'required_with:branches|string|max:255',
            'branches.*.code' => 'nullable|string|max:20',
            'branches.*.address' => 'nullable|string|max:500',
            'branches.*.phone' => 'nullable|string|max:20',
            'branches.*.is_main' => 'nullable|boolean',
        ]);

        $companyId = auth()->user()->company_id;
        $branches = $request->input('branches', []);

        foreach ($branches as $branchData) {
            if (!empty($branchData['name'])) {
                Branch::create([
                    'company_id' => $companyId,
                    'name' => $branchData['name'],
                    'code' => $branchData['code'] ?? null,
                    'address' => $branchData['address'] ?? null,
                    'phone' => $branchData['phone'] ?? null,
                    'is_main' => $branchData['is_main'] ?? false,
                    'is_active' => true,
                ]);
            }
        }

        return redirect()->route('setup.index', ['step' => 4]);
    }

    /**
     * Step 4: Departments & shifts setup
     */
    public function setupDepartments(Request $request)
    {
        $request->validate([
            'departments' => 'nullable|array',
            'departments.*' => 'required|string|max:255',
        ]);

        $companyId = auth()->user()->company_id;
        $departments = $request->input('departments', []);

        foreach ($departments as $deptName) {
            if (!empty($deptName)) {
                Department::firstOrCreate(
                    ['company_id' => $companyId, 'name' => $deptName],
                    ['is_active' => true]
                );
            }
        }

        return redirect()->route('setup.index', ['step' => 5]);
    }

    /**
     * Step 5: Product categories setup
     */
    public function setupCategories(Request $request)
    {
        $request->validate([
            'categories' => 'nullable|array',
            'categories.*' => 'required|string|max:255',
        ]);

        $companyId = auth()->user()->company_id;
        $categories = $request->input('categories', []);

        foreach ($categories as $catName) {
            if (!empty($catName)) {
                ProductCategory::firstOrCreate(
                    ['company_id' => $companyId, 'name' => $catName],
                    ['level' => 0, 'is_active' => true]
                );
            }
        }

        return redirect()->route('setup.index', ['step' => 6]);
    }

    /**
     * Step 6: Team members
     */
    public function createUsers(Request $request)
    {
        $request->validate([
            'users' => 'nullable|array',
            'users.*.name' => 'required_with:users|string|max:255',
            'users.*.email' => 'required_with:users|email|max:255',
            'users.*.password' => 'required_with:users|string|min:6',
            'users.*.role_id' => 'nullable|exists:roles,id',
        ]);

        $companyId = auth()->user()->company_id;
        $users = $request->input('users', []);

        foreach ($users as $userData) {
            if (!empty($userData['name']) && !empty($userData['email'])) {
                // Skip if email already exists
                if (User::where('email', $userData['email'])->exists()) {
                    continue;
                }

                User::create([
                    'name' => $userData['name'],
                    'email' => $userData['email'],
                    'password' => Hash::make($userData['password'] ?? 'password123'),
                    'company_id' => $companyId,
                    'role_id' => $userData['role_id'] ?? null,
                    'is_active' => true,
                    'created_by' => auth()->id(),
                ]);
            }
        }

        return redirect()->route('setup.index', ['step' => 7]);
    }

    /**
     * Step 7: Complete setup
     */
    public function complete()
    {
        $company = auth()->user()->company;
        $company->onboarding_complete = true;
        $company->save();

        // Apply dark mode preference
        $settings = $company->settings ?? [];
        $darkMode = $settings['dark_mode'] ?? 'light';

        return redirect('/dashboard')->with('success', 'Setup complete! Welcome to ' . app_brand_name($company) . '.');
    }

    /**
     * Ensure roles and permissions are seeded
     */
    private function ensureRolesExist(): void
    {
        if (Role::count() === 0) {
            // Seed permissions
            $definitions = \App\Models\Permission::getPermissionDefinitions();
            foreach ($definitions as $def) {
                \App\Models\Permission::updateOrCreate(
                    ['slug' => $def['slug']],
                    $def
                );
            }

            // Seed roles
            $predefinedRoles = [
                ['name' => 'Owner', 'slug' => 'owner', 'description' => 'Full access to everything.', 'is_predefined' => true, 'is_owner' => true],
                ['name' => 'Admin', 'slug' => 'admin', 'description' => 'Full access except role management.', 'is_predefined' => true, 'is_owner' => false],
                ['name' => 'Account Manager', 'slug' => 'account-manager', 'description' => 'Manages financial operations.', 'is_predefined' => true, 'is_owner' => false],
                ['name' => 'Store Manager', 'slug' => 'store-manager', 'description' => 'Manages inventory and store operations.', 'is_predefined' => true, 'is_owner' => false],
                ['name' => 'Sales Staff', 'slug' => 'sales-staff', 'description' => 'Creates bills and quotations.', 'is_predefined' => true, 'is_owner' => false],
            ];

            $rolePermissions = \App\Models\Permission::getPredefinedRolePermissions();

            foreach ($predefinedRoles as $roleData) {
                $role = Role::updateOrCreate(
                    ['slug' => $roleData['slug'], 'company_id' => null],
                    $roleData
                );

                if (!$role->is_owner && isset($rolePermissions[$roleData['slug']])) {
                    $permissionIds = \App\Models\Permission::whereIn('slug', $rolePermissions[$roleData['slug']])
                        ->pluck('id')
                        ->toArray();
                    $role->permissions()->sync($permissionIds);
                }
            }
        }
    }
}
