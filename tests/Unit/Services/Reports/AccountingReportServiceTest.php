<?php

namespace Tests\Unit\Services\Reports;

use App\Models\Account;
use App\Models\JournalEntry;
use App\Models\JournalEntryLine;
use App\Services\Reports\AccountingReportService;
use Tests\AutocareTestCase;

class AccountingReportServiceTest extends AutocareTestCase
{
    private AccountingReportService $reports;

    protected function setUp(): void
    {
        parent::setUp();

        $this->reports = app(AccountingReportService::class);
    }

    public function test_core_reports_use_posted_journal_data(): void
    {
        $this->postJournal('JV-SVC-001', '2026-01-15', [
            ['sub_type' => 'cash', 'debit' => 10000, 'credit' => 0],
            ['sub_type' => 'sales', 'debit' => 0, 'credit' => 10000],
        ]);

        $this->postJournal('JV-SVC-002', '2026-01-20', [
            ['sub_type' => 'salary', 'debit' => 3000, 'credit' => 0],
            ['sub_type' => 'cash', 'debit' => 0, 'credit' => 3000],
        ]);

        $trialBalance = $this->reports->trialBalance($this->company->id, '2026-01-31');
        $this->assertSame(10000.0, $trialBalance['totalDebit']);
        $this->assertSame(10000.0, $trialBalance['totalCredit']);

        $profitAndLoss = $this->reports->profitAndLoss($this->company->id, '2026-01-01', '2026-01-31');
        $this->assertSame(10000.0, $profitAndLoss['totalRevenue']);
        $this->assertSame(3000.0, $profitAndLoss['totalExpenses']);
        $this->assertSame(7000.0, $profitAndLoss['netProfit']);

        $balanceSheet = $this->reports->balanceSheet($this->company->id, '2026-01-31');
        $this->assertSame(7000.0, $balanceSheet['totalAssets']);
        $this->assertSame(7000.0, $balanceSheet['netProfit']);
        $this->assertSame(7000.0, $balanceSheet['totalEquity']);
    }

    public function test_cash_flow_uses_actual_cash_movements_and_reconciles_closing_cash(): void
    {
        $this->postJournal('JV-SVC-003', '2026-02-01', [
            ['sub_type' => 'cash', 'debit' => 5000, 'credit' => 0],
            ['sub_type' => 'sales', 'debit' => 0, 'credit' => 5000],
        ]);
        $this->postJournal('JV-SVC-004', '2026-02-02', [
            ['sub_type' => 'receivable', 'debit' => 2500, 'credit' => 0],
            ['sub_type' => 'sales', 'debit' => 0, 'credit' => 2500],
        ]);
        $this->postJournal('JV-SVC-005', '2026-02-03', [
            ['sub_type' => 'salary', 'debit' => 1000, 'credit' => 0],
            ['sub_type' => 'cash', 'debit' => 0, 'credit' => 1000],
        ]);
        $this->postJournal('JV-SVC-006', '2026-02-04', [
            ['sub_type' => 'fixed_asset', 'debit' => 2000, 'credit' => 0],
            ['sub_type' => 'cash', 'debit' => 0, 'credit' => 2000],
        ]);
        $this->postJournal('JV-SVC-007', '2026-02-05', [
            ['sub_type' => 'cash', 'debit' => 3000, 'credit' => 0],
            ['sub_type' => 'bank_loan', 'debit' => 0, 'credit' => 3000],
        ]);
        $this->postJournal('JV-SVC-008', '2026-02-06', [
            ['sub_type' => 'depreciation', 'debit' => 700, 'credit' => 0],
            ['sub_type' => 'accumulated_depreciation', 'debit' => 0, 'credit' => 700],
        ]);

        $cashFlow = $this->reports->cashFlow($this->company->id, '2026-02-01', '2026-02-28', 'direct');
        $this->assertSame('direct', $cashFlow['method']);
        $this->assertSame(4000.0, $cashFlow['netOperating']);
        $this->assertSame(-2000.0, $cashFlow['totalInvesting']);
        $this->assertSame(3000.0, $cashFlow['totalFinancing']);
        $this->assertSame(5000.0, $cashFlow['netCashChange']);
        $this->assertSame(5000.0, $cashFlow['closingCash']);
        $this->assertSame(5000.0, $cashFlow['actualClosingCash']);
        $this->assertSame(0.0, $cashFlow['reconciliationDifference']);
        $this->assertTrue($cashFlow['isReconciled']);

        $indirectCashFlow = $this->reports->cashFlow($this->company->id, '2026-02-01', '2026-02-28', 'indirect');
        $this->assertSame('indirect', $indirectCashFlow['method']);
        $this->assertSame(5800.0, $indirectCashFlow['indirect']['net_profit']);
        $this->assertSame(700.0, $indirectCashFlow['indirect']['adjustment_total']);
        $this->assertSame(-2500.0, $indirectCashFlow['indirect']['working_capital_total']);
        $this->assertSame(4000.0, $indirectCashFlow['netOperating']);
        $this->assertTrue($indirectCashFlow['isReconciled']);
    }

    public function test_ratios_are_returned_from_service(): void
    {
        $this->postJournal('JV-SVC-009', '2026-02-01', [
            ['sub_type' => 'cash', 'debit' => 5000, 'credit' => 0],
            ['sub_type' => 'sales', 'debit' => 0, 'credit' => 5000],
        ]);

        $ratios = $this->reports->ratioAnalysis($this->company->id, '2026-02-28', '2026-01-01');
        $this->assertArrayHasKey('current_ratio', $ratios['ratios']);
        $this->assertArrayHasKey('interest_coverage', $ratios['ratios']);
        $this->assertArrayHasKey('dscr', $ratios['ratios']);
        $this->assertArrayHasKey('debt_equity', $ratios['ratios']);
    }

    public function test_ratio_analysis_calculates_stage_three_ratios_from_account_mappings(): void
    {
        $this->postJournal('JV-RATIO-001', '2026-03-01', [
            ['sub_type' => 'cash', 'debit' => 10000, 'credit' => 0],
            ['sub_type' => 'sales', 'debit' => 0, 'credit' => 10000],
        ]);
        $this->postJournal('JV-RATIO-002', '2026-03-02', [
            ['sub_type' => 'salary', 'debit' => 3000, 'credit' => 0],
            ['sub_type' => 'cash', 'debit' => 0, 'credit' => 3000],
        ]);
        $this->postJournal('JV-RATIO-003', '2026-03-03', [
            ['sub_type' => 'interest', 'debit' => 500, 'credit' => 0],
            ['sub_type' => 'cash', 'debit' => 0, 'credit' => 500],
        ]);
        $this->postJournal('JV-RATIO-004', '2026-03-04', [
            ['sub_type' => 'cash', 'debit' => 4000, 'credit' => 0],
            ['sub_type' => 'bank_loan', 'debit' => 0, 'credit' => 4000],
        ]);
        $this->postJournal('JV-RATIO-005', '2026-03-05', [
            ['sub_type' => 'inventory', 'debit' => 2000, 'credit' => 0],
            ['sub_type' => 'payable', 'debit' => 0, 'credit' => 2000],
        ]);
        $this->postJournal('JV-RATIO-006', '2026-03-06', [
            ['sub_type' => 'cash', 'debit' => 1000, 'credit' => 0],
            ['sub_type' => 'short_term_loan', 'debit' => 0, 'credit' => 1000],
        ]);
        $this->postJournal('JV-RATIO-007', '2026-03-07', [
            ['sub_type' => 'cash', 'debit' => 5000, 'credit' => 0],
            ['sub_type' => 'capital', 'debit' => 0, 'credit' => 5000],
        ]);

        $ratios = $this->reports->ratioAnalysis($this->company->id, '2026-03-31', '2026-03-01');

        $this->assertSame(6.17, $ratios['ratios']['current_ratio']['value']);
        $this->assertSame(18500.0, $ratios['ratios']['current_ratio']['components']['Current Assets']);
        $this->assertSame(3000.0, $ratios['ratios']['current_ratio']['components']['Current Liabilities']);

        $this->assertSame(14.0, $ratios['ratios']['interest_coverage']['value']);
        $this->assertSame(7000.0, $ratios['ratios']['interest_coverage']['components']['EBIT']);
        $this->assertSame(500.0, $ratios['ratios']['interest_coverage']['components']['Interest Expense']);

        $this->assertSame(4.67, $ratios['ratios']['dscr']['value']);
        $this->assertSame(1000.0, $ratios['ratios']['dscr']['components']['Current Debt Due']);
        $this->assertSame(1500.0, $ratios['ratios']['dscr']['components']['Total Debt Service']);
        $this->assertStringContainsString(
            'short-term loan/current debt account balances',
            $ratios['ratios']['dscr']['note']
        );

        $this->assertSame(0.43, $ratios['ratios']['debt_equity']['value']);
        $this->assertSame(5000.0, $ratios['ratios']['debt_equity']['components']['Total Debt']);
        $this->assertSame(11500.0, $ratios['ratios']['debt_equity']['components']['Equity (incl. period net profit)']);

        $this->assertSame(['type', 'sub_types'], array_keys($ratios['account_mappings']['current_assets']));
    }

    public function test_ratio_analysis_returns_null_when_denominator_is_zero(): void
    {
        $this->postJournal('JV-RATIO-ZERO-001', '2026-04-01', [
            ['sub_type' => 'cash', 'debit' => 5000, 'credit' => 0],
            ['sub_type' => 'sales', 'debit' => 0, 'credit' => 5000],
        ]);

        $ratios = $this->reports->ratioAnalysis($this->company->id, '2026-04-30', '2026-04-01');

        $this->assertNull($ratios['ratios']['current_ratio']['value']);
        $this->assertNull($ratios['ratios']['interest_coverage']['value']);
        $this->assertNull($ratios['ratios']['dscr']['value']);
        $this->assertSame(0.0, $ratios['ratios']['debt_equity']['value']);
    }

    public function test_debt_equity_ratio_returns_null_when_equity_denominator_is_zero(): void
    {
        $this->postJournal('JV-RATIO-ZERO-EQUITY-001', '2026-04-02', [
            ['sub_type' => 'cash', 'debit' => 1000, 'credit' => 0],
            ['sub_type' => 'short_term_loan', 'debit' => 0, 'credit' => 1000],
        ]);

        $ratios = $this->reports->ratioAnalysis($this->company->id, '2026-04-30', '2026-04-01');

        $this->assertNull($ratios['ratios']['debt_equity']['value']);
    }

    private function postJournal(string $voucherNumber, string $date, array $lines): void
    {
        $journal = JournalEntry::create([
            'company_id' => $this->company->id,
            'voucher_number' => $voucherNumber,
            'voucher_type' => 'journal',
            'date' => $date,
            'description' => "Test journal {$voucherNumber}",
            'total_amount' => array_sum(array_column($lines, 'debit')),
            'is_posted' => true,
            'created_by' => $this->user->id,
        ]);

        foreach ($lines as $line) {
            JournalEntryLine::create([
                'journal_entry_id' => $journal->id,
                'account_id' => $this->account($line['sub_type'])->id,
                'debit' => $line['debit'],
                'credit' => $line['credit'],
            ]);
        }
    }

    private function account(string $subType): Account
    {
        return Account::where('company_id', $this->company->id)
            ->where('sub_type', $subType)
            ->whereDoesntHave('children')
            ->firstOrFail();
    }
}