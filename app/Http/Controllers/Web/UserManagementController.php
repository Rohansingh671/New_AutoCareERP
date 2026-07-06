<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class UserManagementController extends Controller
{
    // ─── Users ─────────────────────────────────────────────────

    /**
     * Show the user management page (inside Settings)
     */
    public function index()
    {
        $user = auth()->user();
        $companyId = $user->getCompanyId();

        $users = User::where('company_id', $companyId)
            ->with(['role', 'branch'])
            ->orderByDesc('id')
            ->get();

        // Also include the owner (who may not have company_id set but has a Company hasOne)
        if ($user->company && !$users->contains('id', $user->id)) {
            $users->prepend($user->load('role'));
        }

        $roles = Role::where(function ($q) use ($companyId) {
                $q->where('company_id', $companyId)
                    ->orWhere('is_predefined', true);
            })
            ->orderByDesc('is_owner')
            ->orderByDesc('is_predefined')
            ->orderBy('name')
            ->get();

        $branches = Branch::where('company_id', $companyId)->orderBy('name')->get();

        return view('settings.users', compact('users', 'roles', 'branches'));
    }

    /**
     * Store a new user (sub-user for this company)
     */
    public function storeUser(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'phone' => 'nullable|string|max:20',
            'password' => ['required', 'confirmed', Password::min(8)],
            'role_id' => 'required|exists:roles,id',
            'branch_id' => 'nullable|exists:branches,id',
        ]);

        $currentUser = auth()->user();
        $companyId = $currentUser->getCompanyId();

        // Verify the role belongs to this company or is predefined
        $role = Role::where('id', $validated['role_id'])
            ->where(function ($q) use ($companyId) {
                $q->where('company_id', $companyId)
                    ->orWhere('is_predefined', true);
            })
            ->firstOrFail();

        // Don't allow creating another owner
        if ($role->is_owner) {
            return back()->with('error', 'Cannot assign Owner role to new users.');
        }

        User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'password' => Hash::make($validated['password']),
            'company_id' => $companyId,
            'role_id' => $role->id,
            'branch_id' => $validated['branch_id'] ?? null,
            'created_by' => $currentUser->id,
            'is_active' => true,
        ]);

        return back()->with('success', 'User created successfully. They can now login with their email and password.');
    }

    /**
     * Update an existing sub-user
     */
    public function updateUser(Request $request, User $user)
    {
        $currentUser = auth()->user();
        $companyId = $currentUser->getCompanyId();

        // Can only edit users in same company
        if ($user->company_id != $companyId && $user->id != $currentUser->id) {
            abort(403);
        }

        // Cannot edit the owner's role
        if ($user->isOwner() && $request->has('role_id')) {
            return back()->with('error', 'Cannot change the Owner\'s role.');
        }

        $rules = [
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email,' . $user->id,
            'phone' => 'nullable|string|max:20',
            'role_id' => 'required|exists:roles,id',
            'branch_id' => 'nullable|exists:branches,id',
            'is_active' => 'boolean',
        ];

        if ($request->filled('password')) {
            $rules['password'] = ['confirmed', Password::min(8)];
        }

        $validated = $request->validate($rules);

        $data = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'role_id' => $validated['role_id'],
            'branch_id' => $validated['branch_id'] ?? null,
            'is_active' => $request->boolean('is_active', true),
        ];

        if ($request->filled('password')) {
            $data['password'] = Hash::make($validated['password']);
        }

        $user->update($data);

        return back()->with('success', 'User updated successfully.');
    }

    /**
     * Toggle user active state
     */
    public function toggleUser(User $user)
    {
        $currentUser = auth()->user();
        $companyId = $currentUser->getCompanyId();

        if ($user->company_id != $companyId) {
            abort(403);
        }

        // Can't deactivate yourself or the owner
        if ($user->id === $currentUser->id) {
            return back()->with('error', 'You cannot deactivate your own account.');
        }

        if ($user->isOwner()) {
            return back()->with('error', 'Cannot deactivate the Owner account.');
        }

        $user->update(['is_active' => !$user->is_active]);

        $status = $user->is_active ? 'activated' : 'deactivated';
        return back()->with('success', "User {$status} successfully.");
    }

    /**
     * Delete a sub-user
     */
    public function destroyUser(User $user)
    {
        $currentUser = auth()->user();
        $companyId = $currentUser->getCompanyId();

        if ($user->company_id != $companyId) {
            abort(403);
        }

        if ($user->id === $currentUser->id) {
            return back()->with('error', 'You cannot delete your own account.');
        }

        if ($user->isOwner()) {
            return back()->with('error', 'Cannot delete the Owner account.');
        }

        $user->delete();

        return back()->with('success', 'User deleted successfully.');
    }

    // ─── Roles ─────────────────────────────────────────────────

    /**
     * Show roles management page
     */
    public function roles()
    {
        $user = auth()->user();
        $companyId = $user->getCompanyId();

        // Auto-seed permissions if table is empty
        if (Permission::count() === 0) {
            $definitions = Permission::getPermissionDefinitions();
            foreach ($definitions as $def) {
                Permission::create($def);
            }
        }

        // Auto-seed predefined roles if none exist
        if (Role::where('is_predefined', true)->count() === 0) {
            $this->seedPredefinedRoles();
        }

        $roles = Role::where(function ($q) use ($companyId) {
                $q->where('company_id', $companyId)
                    ->orWhere('is_predefined', true);
            })
            ->withCount('users')
            ->with('permissions')
            ->orderByDesc('is_owner')
            ->orderByDesc('is_predefined')
            ->orderBy('name')
            ->get();

        $permissions = Permission::orderBy('group')->orderBy('module')->orderBy('action')->get()->groupBy('group');

        return view('settings.roles', compact('roles', 'permissions'));
    }

    /**
     * Store a new custom role
     */
    public function storeRole(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string|max:500',
            'permissions' => 'array',
            'permissions.*' => 'exists:permissions,id',
        ]);

        $companyId = auth()->user()->getCompanyId();

        $role = Role::create([
            'company_id' => $companyId,
            'name' => $validated['name'],
            'slug' => Str::slug($validated['name']) . '-' . $companyId,
            'description' => $validated['description'] ?? null,
            'is_predefined' => false,
            'is_owner' => false,
        ]);

        if (!empty($validated['permissions'])) {
            $role->permissions()->sync($validated['permissions']);
        }

        return back()->with('success', 'Custom role "' . $role->name . '" created successfully.');
    }

    /**
     * Update a custom role
     */
    public function updateRole(Request $request, Role $role)
    {
        $companyId = auth()->user()->getCompanyId();

        // Can only edit custom roles belonging to this company
        if ($role->is_owner) {
            return back()->with('error', 'Cannot edit the Owner role.');
        }

        // Predefined roles: can only change permissions (for this company's instance), not name
        if ($role->is_predefined && $role->company_id === null) {
            // Create a company-specific copy of the predefined role
            $companyRole = Role::firstOrCreate([
                'company_id' => $companyId,
                'slug' => $role->slug . '-' . $companyId,
            ], [
                'name' => $role->name,
                'description' => $role->description,
                'is_predefined' => false,
                'is_owner' => false,
            ]);

            if (!empty($request->permissions)) {
                $companyRole->permissions()->sync($request->permissions);
            }

            // Move users from predefined role to company role
            User::where('company_id', $companyId)
                ->where('role_id', $role->id)
                ->update(['role_id' => $companyRole->id]);

            return back()->with('success', 'Role permissions updated successfully.');
        }

        if ($role->company_id != $companyId) {
            abort(403);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string|max:500',
            'permissions' => 'array',
            'permissions.*' => 'exists:permissions,id',
        ]);

        $role->update([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
        ]);

        $role->permissions()->sync($validated['permissions'] ?? []);

        return back()->with('success', 'Role updated successfully.');
    }

    /**
     * Delete a custom role
     */
    public function destroyRole(Role $role)
    {
        $companyId = auth()->user()->getCompanyId();

        if ($role->is_predefined || $role->is_owner) {
            return back()->with('error', 'Cannot delete predefined roles.');
        }

        if ($role->company_id != $companyId) {
            abort(403);
        }

        if ($role->users()->count() > 0) {
            return back()->with('error', 'Cannot delete a role that has users assigned. Reassign users first.');
        }

        $role->delete();

        return back()->with('success', 'Role deleted successfully.');
    }

    /**
     * Seed predefined roles and assign permissions.
     */
    private function seedPredefinedRoles(): void
    {
        $predefinedRoles = [
            ['name' => 'Owner', 'slug' => 'owner', 'description' => 'Full access to everything. This is the account creator.', 'is_predefined' => true, 'is_owner' => true],
            ['name' => 'Admin', 'slug' => 'admin', 'description' => 'Full access except managing roles. Can create users and manage all modules.', 'is_predefined' => true, 'is_owner' => false],
            ['name' => 'Account Manager', 'slug' => 'account-manager', 'description' => 'Manages financial operations — bills, expenses, income, EMI, and reports.', 'is_predefined' => true, 'is_owner' => false],
            ['name' => 'Store Manager', 'slug' => 'store-manager', 'description' => 'Manages inventory, purchases, products, and store operations.', 'is_predefined' => true, 'is_owner' => false],
            ['name' => 'Sales Staff', 'slug' => 'sales-staff', 'description' => 'Creates bills and quotations. View-only access to products.', 'is_predefined' => true, 'is_owner' => false],
        ];

        $rolePermissions = Permission::getPredefinedRolePermissions();

        foreach ($predefinedRoles as $roleData) {
            $role = Role::updateOrCreate(
                ['slug' => $roleData['slug'], 'company_id' => null],
                $roleData
            );

            if (!$role->is_owner && isset($rolePermissions[$roleData['slug']])) {
                $permissionIds = Permission::whereIn('slug', $rolePermissions[$roleData['slug']])->pluck('id')->toArray();
                $role->permissions()->sync($permissionIds);
            }
        }

        // Assign Owner role to current user if they don't have one
        $ownerRole = Role::where('slug', 'owner')->whereNull('company_id')->first();
        if ($ownerRole && auth()->user() && !auth()->user()->role_id) {
            auth()->user()->update(['role_id' => $ownerRole->id]);
        }
    }
}
