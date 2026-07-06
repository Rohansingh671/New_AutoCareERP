<?php

namespace Database\Seeders;

use App\Models\LeaveType;
use Illuminate\Database\Seeder;

class LeaveTypesSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // This seeder requires a company_id argument or should be called via seedForCompany()
        $this->command->info('Use LeaveTypesSeeder::seedForCompany($companyId) to seed leave types for a specific company.');
    }

    /**
     * Seed default Nepal Labor Act 2074 leave types for a specific company.
     */
    public static function seedForCompany(int $companyId): void
    {
        $leaveTypes = [
            [
                'company_id' => $companyId,
                'name' => 'Annual Leave',
                'days_per_year' => 18,
                'is_paid' => true,
                'is_carry_forward' => true,
                'max_carry_forward_days' => 30,
                'is_active' => true,
            ],
            [
                'company_id' => $companyId,
                'name' => 'Sick Leave',
                'days_per_year' => 12,
                'is_paid' => true,
                'is_carry_forward' => false,
                'max_carry_forward_days' => 0,
                'is_active' => true,
            ],
            [
                'company_id' => $companyId,
                'name' => 'Mourning Leave',
                'days_per_year' => 13,
                'is_paid' => true,
                'is_carry_forward' => false,
                'max_carry_forward_days' => 0,
                'is_active' => true,
            ],
            [
                'company_id' => $companyId,
                'name' => 'Maternity Leave',
                'days_per_year' => 98,
                'is_paid' => true,
                'is_carry_forward' => false,
                'max_carry_forward_days' => 0,
                'is_active' => true,
            ],
            [
                'company_id' => $companyId,
                'name' => 'Paternity Leave',
                'days_per_year' => 15,
                'is_paid' => true,
                'is_carry_forward' => false,
                'max_carry_forward_days' => 0,
                'is_active' => true,
            ],
        ];

        foreach ($leaveTypes as $type) {
            LeaveType::firstOrCreate(
                [
                    'company_id' => $type['company_id'],
                    'name' => $type['name'],
                ],
                $type
            );
        }
    }
}
