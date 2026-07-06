<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Create all permissions
        $definitions = Permission::getPermissionDefinitions();
        foreach ($definitions as $def) {
            Permission::updateOrCreate(
                ['slug' => $def['slug']],
                $def
            );
        }

        $this->command->info('✓ ' . count($definitions) . ' permissions created/updated.');

        // 2. Create predefined roles
        $predefinedRoles = [
            [
                'name' => 'Owner',
                'slug' => 'owner',
                'description' => 'Full access to everything. This is the account creator.',
                'is_predefined' => true,
                'is_owner' => true,
            ],
            [
                'name' => 'Admin',
                'slug' => 'admin',
                'description' => 'Full access except managing roles. Can create users and manage all modules.',
                'is_predefined' => true,
                'is_owner' => false,
            ],
            [
                'name' => 'Account Manager',
                'slug' => 'account-manager',
                'description' => 'Manages financial operations — bills, expenses, income, EMI, and reports.',
                'is_predefined' => true,
                'is_owner' => false,
            ],
            [
                'name' => 'Store Manager',
                'slug' => 'store-manager',
                'description' => 'Manages inventory, purchases, products, and store operations.',
                'is_predefined' => true,
                'is_owner' => false,
            ],
            [
                'name' => 'Sales Staff',
                'slug' => 'sales-staff',
                'description' => 'Creates bills and quotations. View-only access to products.',
                'is_predefined' => true,
                'is_owner' => false,
            ],
            [
                'name' => 'Employee',
                'slug' => 'employee',
                'description' => 'Employee self-service portal. View own attendance, salary, and request leave.',
                'is_predefined' => true,
                'is_owner' => false,
            ],
        ];

        $rolePermissions = Permission::getPredefinedRolePermissions();

        foreach ($predefinedRoles as $roleData) {
            $role = Role::updateOrCreate(
                ['slug' => $roleData['slug'], 'company_id' => null],
                $roleData
            );

            // Assign permissions (skip owner — handled via is_owner flag)
            if (!$role->is_owner && isset($rolePermissions[$roleData['slug']])) {
                $permissionIds = Permission::whereIn('slug', $rolePermissions[$roleData['slug']])
                    ->pluck('id')
                    ->toArray();
                $role->permissions()->sync($permissionIds);
            }

            $this->command->info("  ✓ Role '{$role->name}' created with permissions.");
        }

        // 3. Assign the 'Owner' role to all existing users (who are account owners)
        $ownerRole = Role::where('slug', 'owner')->whereNull('company_id')->first();
        if ($ownerRole) {
            \App\Models\User::whereNull('role_id')
                ->whereNull('created_by')
                ->update(['role_id' => $ownerRole->id]);
            
            $this->command->info('✓ Existing users assigned Owner role.');
        }

        $this->command->info('');
        $this->command->info('🎉 Roles & Permissions seeding complete!');
    }
}
