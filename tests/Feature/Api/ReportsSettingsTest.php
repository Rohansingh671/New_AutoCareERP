<?php

namespace Tests\Feature\Api;

use Tests\AutocareTestCase;

/**
 * Reports, Settings, Budget, EMI Template, Audit Log API Tests
 */
class ReportsSettingsTest extends AutocareTestCase
{
    // ═══════ REPORTS ═══════

    public function test_can_get_sales_report(): void
    {
        $response = $this->apiGet('/reports/sales?from_date=2026-01-01&to_date=2026-12-31');
        $response->assertStatus(200);
    }

    public function test_sales_report_fails_without_dates(): void
    {
        $response = $this->apiGet('/reports/sales');
        $response->assertStatus(422);
    }

    public function test_can_get_expense_report(): void
    {
        $response = $this->apiGet('/reports/expenses?from_date=2026-01-01&to_date=2026-12-31');
        $response->assertStatus(200);
    }

    public function test_expense_report_fails_without_dates(): void
    {
        $response = $this->apiGet('/reports/expenses');
        $response->assertStatus(422);
    }

    // ═══════ ACCOUNTING REPORTS ═══════

    public function test_can_get_trial_balance(): void
    {
        $response = $this->apiGet('/accounting-reports/trial-balance');
        $response->assertStatus(200);
    }

    public function test_can_get_balance_sheet(): void
    {
        $response = $this->apiGet('/accounting-reports/balance-sheet');
        $response->assertStatus(200);
    }

    public function test_can_get_profit_loss(): void
    {
        $response = $this->apiGet('/accounting-reports/profit-loss');
        $response->assertStatus(200);
    }

    public function test_can_get_receivable_aging(): void
    {
        $response = $this->apiGet('/accounting-reports/receivable-aging');
        $response->assertStatus(200);
    }

    public function test_can_get_payable_aging(): void
    {
        $response = $this->apiGet('/accounting-reports/payable-aging');
        $response->assertStatus(200);
    }

    public function test_accounting_reports_with_date_params(): void
    {
        $response = $this->apiGet('/accounting-reports/trial-balance?as_of_date=2026-06-30');
        $response->assertStatus(200);
    }

    public function test_can_get_cash_flow_report(): void
    {
        $response = $this->apiGet('/accounting-reports/cash-flow?from_date=2026-01-01&to_date=2026-01-31&method=indirect');
        $response->assertStatus(200)
            ->assertJsonPath('data.method', 'indirect')
            ->assertJsonStructure([
                'data' => [
                    'operating_items',
                    'investing_items',
                    'financing_items',
                    'indirect',
                    'net_cash_change',
                    'opening_cash',
                    'closing_cash',
                    'actual_closing_cash',
                    'reconciliation_difference',
                    'is_reconciled',
                ],
            ]);
    }

    public function test_can_get_ratio_analysis_report(): void
    {
        $response = $this->apiGet('/accounting-reports/ratio-analysis?from_date=2026-01-01&as_of_date=2026-01-31');
        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    'as_of_date',
                    'from_date',
                    'ratios' => [
                        'current_ratio',
                        'interest_coverage',
                        'dscr',
                        'debt_equity',
                    ],
                ],
            ]);
    }

    // ═══════ SETTINGS ═══════

    public function test_can_get_settings(): void
    {
        $response = $this->apiGet('/settings');
        $response->assertStatus(200);
    }

    public function test_can_update_settings(): void
    {
        $response = $this->apiPut('/settings', [
            'name' => 'Updated Company Name',
            'email' => 'updated@test.com',
            'phone' => '9841234567',
            'address' => 'New Address, Kathmandu',
            'panNumber' => '301234567',
            'bill_prefix' => 'INV-',
            'quotation_prefix' => 'QTN-',
            'default_tax_rate' => 13,
            'currency_symbol' => 'Rs.',
            'tax_system' => 'pan',
        ]);
        $response->assertStatus(200);
    }

    public function test_settings_fails_with_invalid_email(): void
    {
        $response = $this->apiPut('/settings', [
            'name' => 'Test',
            'email' => 'invalid',
        ]);
        $response->assertStatus(422)->assertJsonValidationErrors(['email']);
    }

    public function test_settings_fails_with_invalid_tax_system(): void
    {
        $response = $this->apiPut('/settings', [
            'name' => 'Test',
            'tax_system' => 'gst',
        ]);
        $response->assertStatus(422)->assertJsonValidationErrors(['tax_system']);
    }

    public function test_settings_fails_with_tax_rate_over_100(): void
    {
        $response = $this->apiPut('/settings', [
            'name' => 'Test',
            'default_tax_rate' => 101,
        ]);
        $response->assertStatus(422)->assertJsonValidationErrors(['default_tax_rate']);
    }

    // ═══════ BUDGETS ═══════

    public function test_can_list_budgets(): void
    {
        $response = $this->apiGet('/budgets');
        $response->assertStatus(200);
    }

    public function test_can_create_budget(): void
    {
        // Create an account first
        $account = $this->apiPost('/accounts', [
            'code' => 'BDG-001',
            'name' => 'Budget Test Account',
            'type' => 'expense',
        ]);
        $accountId = $account->json('data.id');

        $response = $this->apiPost('/budgets', [
            'fiscal_year' => '2082/83',
            'budgets' => [
                [
                    'account_id' => $accountId,
                    'months' => [10000, 10000, 10000, 10000, 15000, 15000, 15000, 15000, 20000, 20000, 20000, 20000],
                ],
            ],
        ]);
        $response->assertStatus(200);
    }

    public function test_budget_fails_without_fiscal_year(): void
    {
        $response = $this->apiPost('/budgets', [
            'budgets' => [],
        ]);
        $response->assertStatus(422)->assertJsonValidationErrors(['fiscal_year']);
    }

    public function test_budget_fails_without_budgets(): void
    {
        $response = $this->apiPost('/budgets', [
            'fiscal_year' => '2082/83',
        ]);
        $response->assertStatus(422)->assertJsonValidationErrors(['budgets']);
    }

    public function test_can_get_budget_report(): void
    {
        $response = $this->apiGet('/budgets/report');
        $response->assertStatus(200);
    }

    // ═══════ EMI TEMPLATES ═══════

    public function test_can_create_emi_template(): void
    {
        $response = $this->apiPost('/emi-templates', [
            'name' => 'Standard Loan',
            'description' => '12-month standard loan template',
            'interest_rate' => 12,
            'interest_type' => 'reducing',
            'tenure_months' => 12,
            'down_payment_percentage' => 10,
            'processing_fee' => 500,
            'is_active' => true,
        ]);
        $response->assertStatus(201);
    }

    public function test_emi_template_fails_without_name(): void
    {
        $response = $this->apiPost('/emi-templates', [
            'interest_rate' => 12,
            'interest_type' => 'reducing',
            'tenure_months' => 12,
        ]);
        $response->assertStatus(422)->assertJsonValidationErrors(['name']);
    }

    public function test_emi_template_fails_without_interest_rate(): void
    {
        $response = $this->apiPost('/emi-templates', [
            'name' => 'Bad Template',
            'interest_type' => 'reducing',
            'tenure_months' => 12,
        ]);
        $response->assertStatus(422)->assertJsonValidationErrors(['interest_rate']);
    }

    public function test_emi_template_fails_with_invalid_interest_type(): void
    {
        $response = $this->apiPost('/emi-templates', [
            'name' => 'Bad Type',
            'interest_rate' => 12,
            'interest_type' => 'compound',
            'tenure_months' => 12,
        ]);
        $response->assertStatus(422)->assertJsonValidationErrors(['interest_type']);
    }

    public function test_can_list_emi_templates(): void
    {
        $response = $this->apiGet('/emi-templates');
        $response->assertStatus(200);
    }

    public function test_can_show_emi_template(): void
    {
        $create = $this->apiPost('/emi-templates', [
            'name' => 'Show Template',
            'interest_rate' => 10,
            'interest_type' => 'flat',
            'tenure_months' => 6,
        ]);
        $id = $create->json('data.id');
        $response = $this->apiGet("/emi-templates/{$id}");
        $response->assertStatus(200);
    }

    public function test_can_calculate_from_template(): void
    {
        $create = $this->apiPost('/emi-templates', [
            'name' => 'Calc Template',
            'interest_rate' => 12,
            'interest_type' => 'reducing',
            'tenure_months' => 12,
        ]);
        $response = $this->apiPost('/emi-templates/calculate', [
            'template_id' => $create->json('data.id'),
            'total_amount' => 100000,
        ]);
        $response->assertStatus(200);
    }

    public function test_can_delete_emi_template(): void
    {
        $create = $this->apiPost('/emi-templates', [
            'name' => 'Del Template',
            'interest_rate' => 10,
            'interest_type' => 'flat',
            'tenure_months' => 6,
        ]);
        $id = $create->json('data.id');
        $response = $this->apiDelete("/emi-templates/{$id}");
        $response->assertStatus(200);
    }

    // ═══════ AUDIT LOGS ═══════

    public function test_can_list_audit_logs(): void
    {
        $response = $this->apiGet('/audit-logs');
        $response->assertStatus(200);
    }

    public function test_audit_logs_with_filters(): void
    {
        $response = $this->apiGet('/audit-logs?action=create&date_from=2026-01-01&date_to=2026-12-31');
        $response->assertStatus(200);
    }

    // ═══════ AUTH ═══════

    public function test_unauthenticated_reports(): void
    {
        $response = $this->getJson('/api/reports/sales?from_date=2026-01-01&to_date=2026-12-31');
        $response->assertStatus(401);
    }

    public function test_unauthenticated_settings(): void
    {
        $response = $this->getJson('/api/settings');
        $response->assertStatus(401);
    }

    public function test_unauthenticated_audit_logs(): void
    {
        $response = $this->getJson('/api/audit-logs');
        $response->assertStatus(401);
    }
}