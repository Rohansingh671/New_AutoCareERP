<?php

namespace Tests\Feature\Web;

use App\Models\Account;
use App\Models\Company;
use App\Models\JournalEntry;
use App\Models\JournalEntryLine;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\ChartOfAccountsSeeder;
use Tests\AutocareTestCase;

class AccountingComplianceReportTest extends AutocareTestCase
{
    public function test_web_report_pages_and_exports_are_available_to_owner(): void
    {
        $this->actingAs($this->user)
            ->get(route('accounting-reports.cash-flow', [
                'from_date' => '2026-01-01',
                'to_date' => '2026-01-31',
            ]))
            ->assertOk()
            ->assertSee(__('messages.cash_flow_statement'));

        $this->actingAs($this->user)
            ->get(route('accounting-reports.ratio-analysis', [
                'from_date' => '2026-01-01',
                'as_of_date' => '2026-01-31',
            ]))
            ->assertOk()
            ->assertSee(__('messages.ratio_analysis'));

        $this->actingAs($this->user)
            ->get(route('accounting-reports.financial-report-pack', [
                'from_date' => '2026-01-01',
                'to_date' => '2026-12-31',
            ]))
            ->assertOk()
            ->assertSee(__('messages.financial_statement_pack'));

        $this->actingAs($this->user)
            ->get(route('reports.sales-register', [
                'from_date' => '2026-01-01',
                'to_date' => '2026-01-31',
            ]))
            ->assertOk()
            ->assertSee(__('messages.ird_sales_register'));

        $this->actingAs($this->user)
            ->get(route('reports.purchase-register', [
                'from_date' => '2026-01-01',
                'to_date' => '2026-01-31',
            ]))
            ->assertOk()
            ->assertSee(__('messages.ird_purchase_register'));
    }

    public function test_pdf_and_excel_report_exports_respond_successfully(): void
    {
        $this->actingAs($this->user)
            ->get(route('accounting-reports.cash-flow', [
                'from_date' => '2026-01-01',
                'to_date' => '2026-01-31',
                'pdf' => 1,
            ]))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->actingAs($this->user)
            ->get(route('accounting-reports.financial-report-pack', [
                'from_date' => '2026-01-01',
                'to_date' => '2026-12-31',
                'pdf' => 1,
            ]))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->actingAs($this->user)
            ->get(route('reports.sales-register.excel', [
                'from_date' => '2026-01-01',
                'to_date' => '2026-01-31',
            ]))
            ->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $this->actingAs($this->user)
            ->get(route('reports.purchase-register.excel', [
                'from_date' => '2026-01-01',
                'to_date' => '2026-01-31',
            ]))
            ->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    }

    public function test_granular_report_permissions_gate_web_pages_and_exports(): void
    {
        $cashFlowUser = $this->userWithPermissions(['cash-flow.view']);

        $this->actingAs($cashFlowUser)
            ->get(route('accounting-reports.cash-flow'))
            ->assertOk();

        $this->actingAs($cashFlowUser)
            ->get(route('accounting-reports.ratio-analysis'))
            ->assertForbidden();

        $this->actingAs($cashFlowUser)
            ->get(route('reports.sales-register'))
            ->assertForbidden();

        $financialPackViewer = $this->userWithPermissions(['financial-report-packs.view']);

        $this->actingAs($financialPackViewer)
            ->get(route('accounting-reports.financial-report-pack'))
            ->assertOk()
            ->assertDontSee('name="notes[0][content]"', false);

        $this->actingAs($financialPackViewer)
            ->get(route('accounting-reports.framework-profile'))
            ->assertForbidden();

        $irdViewer = $this->userWithPermissions(['ird-reports.view']);

        $this->actingAs($irdViewer)
            ->get(route('reports.sales-register'))
            ->assertOk()
            ->assertDontSee(route('reports.sales-register.excel'), false);

        $this->actingAs($irdViewer)
            ->get(route('reports.sales-register.excel'))
            ->assertForbidden();
    }

    public function test_api_report_data_is_limited_to_authenticated_users_company(): void
    {
        $otherCompany = $this->createOtherCompanyWithPostedCashSale();

        $this->assertNotSame($this->company->id, $otherCompany->id);

        $this->apiGet('/accounting-reports/cash-flow?from_date=2026-06-01&to_date=2026-06-30')
            ->assertOk()
            ->assertJsonPath('data.net_cash_change', 0)
            ->assertJsonPath('data.actual_closing_cash', 0)
            ->assertJsonCount(0, 'data.operating_items');
    }

    private function userWithPermissions(array $slugs): User
    {
        $this->seedPermissions();

        $role = Role::create([
            'company_id' => $this->company->id,
            'name' => 'Scoped Report Role ' . uniqid(),
            'slug' => 'scoped-report-role-' . uniqid(),
            'description' => 'Scoped report test role',
            'is_predefined' => false,
            'is_owner' => false,
        ]);
        $role->syncPermissionsBySlugs($slugs);

        return User::create([
            'company_id' => $this->company->id,
            'role_id' => $role->id,
            'created_by' => $this->user->id,
            'name' => 'Scoped Report User',
            'email' => 'scoped_' . uniqid() . '@autocare.test',
            'phone' => '9800000000',
            'password' => bcrypt('password123'),
            'is_active' => true,
        ]);
    }

    private function seedPermissions(): void
    {
        foreach (Permission::getPermissionDefinitions() as $definition) {
            Permission::updateOrCreate(
                ['slug' => $definition['slug']],
                $definition
            );
        }
    }

    private function createOtherCompanyWithPostedCashSale(): Company
    {
        $ownerRole = Role::where('slug', 'owner')->firstOrFail();

        $otherUser = User::create([
            'name' => 'Other Owner',
            'email' => 'other_' . uniqid() . '@autocare.test',
            'phone' => '9810000000',
            'password' => bcrypt('password123'),
            'role_id' => $ownerRole->id,
            'is_active' => true,
        ]);

        $otherCompany = Company::create([
            'user_id' => $otherUser->id,
            'name' => 'Other Company Pvt. Ltd.',
            'address' => 'Lalitpur, Nepal',
            'phone' => '01-5000000',
            'email' => 'other_company_' . uniqid() . '@test.com',
            'panNumber' => '987654321',
            'onboarding_complete' => true,
        ]);

        $otherUser->update(['company_id' => $otherCompany->id]);

        ChartOfAccountsSeeder::seedForCompany($otherCompany->id);

        $this->postJournalForCompany($otherCompany, $otherUser, 'JV-OTHER-001', '2026-06-15', [
            ['sub_type' => 'cash', 'debit' => 12345, 'credit' => 0],
            ['sub_type' => 'sales', 'debit' => 0, 'credit' => 12345],
        ]);

        return $otherCompany;
    }

    private function postJournalForCompany(Company $company, User $user, string $voucherNumber, string $date, array $lines): void
    {
        $journal = JournalEntry::create([
            'company_id' => $company->id,
            'voucher_number' => $voucherNumber,
            'voucher_type' => 'journal',
            'date' => $date,
            'description' => "Test journal {$voucherNumber}",
            'total_amount' => array_sum(array_column($lines, 'debit')),
            'is_posted' => true,
            'created_by' => $user->id,
        ]);

        foreach ($lines as $line) {
            JournalEntryLine::create([
                'journal_entry_id' => $journal->id,
                'account_id' => $this->accountForCompany($company, $line['sub_type'])->id,
                'debit' => $line['debit'],
                'credit' => $line['credit'],
            ]);
        }
    }

    private function accountForCompany(Company $company, string $subType): Account
    {
        return Account::where('company_id', $company->id)
            ->where('sub_type', $subType)
            ->whereDoesntHave('children')
            ->firstOrFail();
    }
}