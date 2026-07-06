<?php

namespace App\Services\Reports;

use App\Models\Account;
use App\Models\JournalEntry;
use App\Models\JournalEntryLine;
use Illuminate\Support\Collection;
use stdClass;

class AccountingReportService
{
    private const OPERATING_SUB_TYPES = [
        'sales', 'service', 'other_income', 'discount_received', 'interest_income',
        'cogs', 'salary', 'rent', 'utilities', 'office_supplies', 'depreciation',
        'transport', 'insurance', 'marketing', 'repairs', 'communication',
        'bank_charges', 'misc_expense', 'miscellaneous', 'discount_given', 'interest', 'interest_expense',
        'receivable', 'payable', 'inventory', 'prepaid',
        'output_vat', 'input_vat', 'tds_payable', 'tds_receivable',
        'ssf_payable', 'salary_payable',
    ];

    private const INVESTING_SUB_TYPES = ['fixed_asset', 'accumulated_depreciation'];

    private const FINANCING_SUB_TYPES = [
        'capital', 'retained_earnings', 'drawings',
        'short_term_loan', 'bank_loan', 'other_long_term',
    ];

    private const RATIO_ACCOUNT_MAPPINGS = [
        'current_assets' => [
            'type' => 'asset',
            'sub_types' => ['cash', 'bank', 'receivable', 'inventory', 'prepaid', 'tds_receivable', 'input_vat'],
        ],
        'current_liabilities' => [
            'type' => 'liability',
            'sub_types' => ['payable', 'output_vat', 'tds_payable', 'ssf_payable', 'salary_payable', 'short_term_loan'],
        ],
        'current_debt' => [
            'type' => 'liability',
            'sub_types' => ['short_term_loan'],
        ],
        'total_debt' => [
            'type' => 'liability',
            'sub_types' => ['short_term_loan', 'bank_loan', 'other_long_term'],
        ],
        'equity' => [
            'type' => 'equity',
            'sub_types' => ['capital', 'retained_earnings', 'drawings'],
        ],
        'revenue' => [
            'type' => 'revenue',
            'sub_types' => ['sales', 'service', 'other_income', 'discount_received', 'interest_income'],
        ],
        'expenses' => [
            'type' => 'expense',
            'sub_types' => [
                'cogs', 'salary', 'rent', 'utilities', 'office_supplies', 'depreciation',
                'transport', 'insurance', 'marketing', 'repairs', 'communication',
                'bank_charges', 'misc_expense', 'miscellaneous', 'discount_given', 'interest', 'interest_expense',
            ],
        ],
        'interest_expense' => [
            'type' => 'expense',
            'sub_types' => ['interest', 'interest_expense'],
        ],
    ];

    public function trialBalance(int $companyId, string $asOfDate): array
    {
        $accounts = $this->leafAccounts($companyId)
            ->get()
            ->map(function (Account $account) use ($asOfDate) {
                $debit = JournalEntryLine::where('account_id', $account->id)
                    ->whereHas('journalEntry', fn ($query) => $query
                        ->where('is_posted', true)
                        ->where('date', '<=', $asOfDate))
                    ->sum('debit');
                $credit = JournalEntryLine::where('account_id', $account->id)
                    ->whereHas('journalEntry', fn ($query) => $query
                        ->where('is_posted', true)
                        ->where('date', '<=', $asOfDate))
                    ->sum('credit');

                $account->total_debit = round((float) $debit, 2);
                $account->total_credit = round((float) $credit, 2);

                if ($account->isDebitNature()) {
                    $balance = $debit - $credit;
                    $account->balance_debit = $balance > 0 ? round((float) $balance, 2) : 0;
                    $account->balance_credit = $balance < 0 ? round(abs((float) $balance), 2) : 0;
                } else {
                    $balance = $credit - $debit;
                    $account->balance_credit = $balance > 0 ? round((float) $balance, 2) : 0;
                    $account->balance_debit = $balance < 0 ? round(abs((float) $balance), 2) : 0;
                }

                return $account;
            })
            ->filter(fn (Account $account) => $account->balance_debit > 0 || $account->balance_credit > 0)
            ->values();

        return [
            'accounts' => $accounts,
            'totalDebit' => round($accounts->sum('balance_debit'), 2),
            'totalCredit' => round($accounts->sum('balance_credit'), 2),
            'as_of_date' => $asOfDate,
        ];
    }

    public function balanceSheet(int $companyId, string $asOfDate): array
    {
        $assets = $this->accountsWithBalance($companyId, 'asset', null, $asOfDate);
        $liabilities = $this->accountsWithBalance($companyId, 'liability', null, $asOfDate);
        $equity = $this->accountsWithBalance($companyId, 'equity', null, $asOfDate);

        $revenue = $this->sumTypeBalance($companyId, 'revenue', null, $asOfDate);
        $expenses = $this->sumTypeBalance($companyId, 'expense', null, $asOfDate);
        $netProfit = round($revenue - $expenses, 2);

        $totalAssets = round($assets->sum('balance'), 2);
        $totalLiabilities = round($liabilities->sum('balance'), 2);
        $totalEquity = round($equity->sum('balance') + $netProfit, 2);

        return [
            'assets' => $assets,
            'liabilities' => $liabilities,
            'equity' => $equity,
            'netProfit' => $netProfit,
            'totalAssets' => $totalAssets,
            'totalLiabilities' => $totalLiabilities,
            'totalEquity' => $totalEquity,
            'as_of_date' => $asOfDate,
        ];
    }

    public function profitAndLoss(int $companyId, string $fromDate, string $toDate): array
    {
        $revenueAccounts = $this->accountsWithBalance($companyId, 'revenue', $fromDate, $toDate);
        $expenseAccounts = $this->accountsWithBalance($companyId, 'expense', $fromDate, $toDate);

        $totalRevenue = round($revenueAccounts->sum('balance'), 2);
        $totalExpenses = round($expenseAccounts->sum('balance'), 2);

        return [
            'revenueAccounts' => $revenueAccounts,
            'expenseAccounts' => $expenseAccounts,
            'totalRevenue' => $totalRevenue,
            'totalExpenses' => $totalExpenses,
            'netProfit' => round($totalRevenue - $totalExpenses, 2),
            'from_date' => $fromDate,
            'to_date' => $toDate,
        ];
    }

    public function cashFlow(int $companyId, string $fromDate, string $toDate, string $method = 'direct'): array
    {
        $method = in_array($method, ['direct', 'indirect'], true) ? $method : 'direct';
        $dayBeforeFrom = date('Y-m-d', strtotime($fromDate) - 86400);

        $directItems = $this->directCashMovements($companyId, $fromDate, $toDate);
        $operatingItems = $directItems['operating'];
        $totalOperating = round($operatingItems->sum('cash_movement'), 2);

        $investingItems = $directItems['investing'];
        $totalInvesting = round($investingItems->sum('cash_movement'), 2);

        $financingItems = $directItems['financing'];
        $totalFinancing = round($financingItems->sum('cash_movement'), 2);

        $indirect = $this->buildIndirectOperating($companyId, $fromDate, $toDate, $dayBeforeFrom);
        $netOperating = $method === 'indirect' ? $indirect['net_operating'] : $totalOperating;
        $netCashChange = round($netOperating + $totalInvesting + $totalFinancing, 2);

        $openingCash = round($this->leafAccounts($companyId)
            ->whereIn('sub_type', ['cash', 'bank'])
            ->get()
            ->sum(fn (Account $account) => $account->getBalance(null, $dayBeforeFrom)), 2);
        $actualClosingCash = round($this->leafAccounts($companyId)
            ->whereIn('sub_type', ['cash', 'bank'])
            ->get()
            ->sum(fn (Account $account) => $account->getBalance(null, $toDate)), 2);
        $calculatedClosingCash = round($openingCash + $netCashChange, 2);
        $reconciliationDifference = round($actualClosingCash - $calculatedClosingCash, 2);

        return [
            'method' => $method,
            'operatingItems' => $operatingItems,
            'totalOperating' => $totalOperating,
            'indirect' => $indirect,
            'investingItems' => $investingItems,
            'totalInvesting' => $totalInvesting,
            'financingItems' => $financingItems,
            'totalFinancing' => $totalFinancing,
            'netOperating' => round($netOperating, 2),
            'netCashChange' => $netCashChange,
            'openingCash' => $openingCash,
            'closingCash' => $calculatedClosingCash,
            'actualClosingCash' => $actualClosingCash,
            'reconciliationDifference' => $reconciliationDifference,
            'isReconciled' => abs($reconciliationDifference) <= 0.01,
            'from_date' => $fromDate,
            'to_date' => $toDate,
        ];
    }

    public function ratioAnalysis(int $companyId, string $asOfDate, string $fromDate): array
    {
        $currentAssets = $this->sumByAccountMapping($companyId, self::RATIO_ACCOUNT_MAPPINGS['current_assets'], null, $asOfDate);
        $currentLiabilities = $this->sumByAccountMapping($companyId, self::RATIO_ACCOUNT_MAPPINGS['current_liabilities'], null, $asOfDate);
        $currentRatio = $currentLiabilities > 0 ? round($currentAssets / $currentLiabilities, 2) : null;

        $totalRevenue = $this->sumByAccountMapping($companyId, self::RATIO_ACCOUNT_MAPPINGS['revenue'], $fromDate, $asOfDate);
        $totalExpenses = $this->sumByAccountMapping($companyId, self::RATIO_ACCOUNT_MAPPINGS['expenses'], $fromDate, $asOfDate);
        $interestExpense = $this->sumByAccountMapping($companyId, self::RATIO_ACCOUNT_MAPPINGS['interest_expense'], $fromDate, $asOfDate);
        $ebit = round($totalRevenue - ($totalExpenses - $interestExpense), 2);
        $interestCoverage = $interestExpense > 0 ? round($ebit / $interestExpense, 2) : null;

        $currentDebt = $this->sumByAccountMapping($companyId, self::RATIO_ACCOUNT_MAPPINGS['current_debt'], null, $asOfDate);
        $debtService = round($interestExpense + $currentDebt, 2);
        $dscr = $debtService > 0 ? round($ebit / $debtService, 2) : null;

        $totalDebt = $this->sumByAccountMapping($companyId, self::RATIO_ACCOUNT_MAPPINGS['total_debt'], null, $asOfDate);
        $equity = $this->sumByAccountMapping($companyId, self::RATIO_ACCOUNT_MAPPINGS['equity'], null, $asOfDate);
        $equity = round($equity + ($totalRevenue - $totalExpenses), 2);
        $debtEquity = $equity > 0 ? round($totalDebt / $equity, 2) : null;

        return [
            'ratios' => [
                'current_ratio' => [
                    'value' => $currentRatio,
                    'formula' => 'Current Assets ÷ Current Liabilities',
                    'components' => [
                        'Current Assets' => $currentAssets,
                        'Current Liabilities' => $currentLiabilities,
                    ],
                    'benchmark' => 'Healthy ≥ 1.5 – 2.0',
                ],
                'interest_coverage' => [
                    'value' => $interestCoverage,
                    'formula' => 'EBIT ÷ Interest Expense',
                    'components' => [
                        'Revenue' => $totalRevenue,
                        'Operating Expenses (ex-interest)' => round($totalExpenses - $interestExpense, 2),
                        'EBIT' => $ebit,
                        'Interest Expense' => $interestExpense,
                    ],
                    'benchmark' => 'Healthy ≥ 3.0',
                ],
                'dscr' => [
                    'value' => $dscr,
                    'formula' => 'EBIT ÷ (Interest + Current Debt Due)',
                    'components' => [
                        'EBIT' => $ebit,
                        'Interest Expense' => $interestExpense,
                        'Current Debt Due' => $currentDebt,
                        'Total Debt Service' => $debtService,
                    ],
                    'benchmark' => 'Healthy ≥ 1.25',
                    'note' => 'DSCR currently uses short-term loan/current debt account balances as principal due until a proper loan repayment schedule exists.',
                ],
                'debt_equity' => [
                    'value' => $debtEquity,
                    'formula' => 'Total Debt ÷ Total Equity',
                    'components' => [
                        'Total Debt' => $totalDebt,
                        'Equity (incl. period net profit)' => $equity,
                    ],
                    'benchmark' => 'Healthy ≤ 1.0 – 2.0',
                ],
            ],
            'account_mappings' => self::RATIO_ACCOUNT_MAPPINGS,
            'as_of_date' => $asOfDate,
            'from_date' => $fromDate,
        ];
    }

    private function buildIndirectOperating(int $companyId, string $fromDate, string $toDate, string $dayBeforeFrom): array
    {
        $revenue = $this->sumTypeBalance($companyId, 'revenue', $fromDate, $toDate);
        $expenses = $this->sumTypeBalance($companyId, 'expense', $fromDate, $toDate);
        $netProfit = round($revenue - $expenses, 2);

        $depreciation = $this->sumBySubTypes($companyId, ['depreciation'], $fromDate, $toDate);

        $adjustments = [];
        if (abs($depreciation) > 0.01) {
            $adjustments[] = ['label' => 'Depreciation & Amortisation', 'amount' => $depreciation];
        }

        $workingCapitalSubTypes = [
            'receivable' => 'Increase in Accounts Receivable',
            'inventory' => 'Increase in Inventory',
            'prepaid' => 'Increase in Prepaid Expenses',
            'payable' => 'Increase in Accounts Payable',
            'output_vat' => 'Increase in Output VAT Payable',
            'tds_payable' => 'Increase in TDS Payable',
            'ssf_payable' => 'Increase in SSF Payable',
            'salary_payable' => 'Increase in Salary Payable',
        ];

        $workingCapital = [];
        foreach ($workingCapitalSubTypes as $subType => $label) {
            $startBalance = $this->sumBySubTypes($companyId, [$subType], null, $dayBeforeFrom);
            $endBalance = $this->sumBySubTypes($companyId, [$subType], null, $toDate);
            $change = round($endBalance - $startBalance, 2);

            if (abs($change) <= 0.01) {
                continue;
            }

            $workingCapital[] = [
                'label' => $label,
                'amount' => $change,
                'is_asset' => in_array($subType, ['receivable', 'inventory', 'prepaid'], true),
            ];
        }

        $adjustmentTotal = round(array_sum(array_column($adjustments, 'amount')), 2);
        $workingCapitalTotal = round(array_reduce($workingCapital, function (float $total, array $item) {
            return $total + ($item['is_asset'] ? -$item['amount'] : $item['amount']);
        }, 0.0), 2);

        return [
            'net_profit' => $netProfit,
            'adjustments' => $adjustments,
            'adjustment_total' => $adjustmentTotal,
            'working_capital' => $workingCapital,
            'working_capital_total' => $workingCapitalTotal,
            'net_operating' => round($netProfit + $adjustmentTotal + $workingCapitalTotal, 2),
        ];
    }

    private function accountsWithBalance(int $companyId, string $type, ?string $fromDate, string $toDate): Collection
    {
        return $this->leafAccounts($companyId)
            ->where('type', $type)
            ->get()
            ->map(function (Account $account) use ($fromDate, $toDate) {
                $account->balance = $account->getBalance($fromDate, $toDate);

                return $account;
            })
            ->filter(fn (Account $account) => abs($account->balance) > 0.01)
            ->values();
    }

    private function directCashMovements(int $companyId, string $fromDate, string $toDate): array
    {
        $movements = [
            'operating' => collect(),
            'investing' => collect(),
            'financing' => collect(),
        ];

        JournalEntry::where('company_id', $companyId)
            ->posted()
            ->whereBetween('date', [$fromDate, $toDate])
            ->whereHas('lines.account', fn ($query) => $query->whereIn('sub_type', ['cash', 'bank']))
            ->with('lines.account')
            ->orderBy('date')
            ->chunk(100, function (Collection $journals) use (&$movements) {
                foreach ($journals as $journal) {
                    $cashDelta = $journal->lines
                        ->filter(fn (JournalEntryLine $line) => in_array($line->account?->sub_type, ['cash', 'bank'], true))
                        ->sum(fn (JournalEntryLine $line) => (float) $line->debit - (float) $line->credit);

                    if (abs($cashDelta) <= 0.01) {
                        continue;
                    }

                    $counterLines = $journal->lines
                        ->filter(fn (JournalEntryLine $line) => ! in_array($line->account?->sub_type, ['cash', 'bank'], true))
                        ->filter(fn (JournalEntryLine $line) => ((float) $line->debit + (float) $line->credit) > 0.01)
                        ->values();

                    $counterTotal = $counterLines->sum(fn (JournalEntryLine $line) => (float) $line->debit + (float) $line->credit);
                    if ($counterTotal <= 0.01) {
                        continue;
                    }

                    $allocated = 0.0;
                    $lastIndex = $counterLines->count() - 1;
                    foreach ($counterLines as $index => $line) {
                        $account = $line->account;
                        if (! $account) {
                            continue;
                        }

                        $amount = $index === $lastIndex
                            ? round($cashDelta - $allocated, 2)
                            : round($cashDelta * (((float) $line->debit + (float) $line->credit) / $counterTotal), 2);
                        $allocated = round($allocated + $amount, 2);
                        $category = $this->cashFlowCategory($account->sub_type);

                        if (! $movements[$category]->has($account->id)) {
                            $movements[$category]->put($account->id, $this->cashMovementItem($account));
                        }

                        $movements[$category][$account->id]->cash_movement = round(
                            $movements[$category][$account->id]->cash_movement + $amount,
                            2
                        );
                    }
                }
            });

        foreach ($movements as $category => $items) {
            $movements[$category] = $items
                ->filter(fn (stdClass $item) => abs($item->cash_movement) > 0.01)
                ->sortBy('code')
                ->values();
        }

        return $movements;
    }

    private function cashFlowCategory(?string $subType): string
    {
        if (in_array($subType, self::INVESTING_SUB_TYPES, true)) {
            return 'investing';
        }

        if (in_array($subType, self::FINANCING_SUB_TYPES, true)) {
            return 'financing';
        }

        return 'operating';
    }

    private function cashMovementItem(Account $account): stdClass
    {
        return (object) [
            'id' => $account->id,
            'code' => $account->code,
            'name' => $account->name,
            'sub_type' => $account->sub_type,
            'cash_movement' => 0.0,
        ];
    }

    private function sumTypeBalance(int $companyId, string $type, ?string $fromDate, string $toDate): float
    {
        return round($this->leafAccounts($companyId)
            ->where('type', $type)
            ->get()
            ->sum(fn (Account $account) => $account->getBalance($fromDate, $toDate)), 2);
    }

    private function sumBySubTypes(int $companyId, array $subTypes, ?string $fromDate, string $toDate): float
    {
        return round($this->leafAccounts($companyId)
            ->whereIn('sub_type', $subTypes)
            ->get()
            ->sum(fn (Account $account) => $account->getBalance($fromDate, $toDate)), 2);
    }

    private function sumByAccountMapping(int $companyId, array $mapping, ?string $fromDate, string $toDate): float
    {
        $query = $this->leafAccounts($companyId);

        if (! empty($mapping['type'])) {
            $query->where('type', $mapping['type']);
        }

        if (! empty($mapping['sub_types'])) {
            $query->whereIn('sub_type', $mapping['sub_types']);
        }

        return round($query
            ->get()
            ->sum(fn (Account $account) => $account->getBalance($fromDate, $toDate)), 2);
    }

    private function leafAccounts(int $companyId)
    {
        return Account::where('company_id', $companyId)
            ->where('is_active', true)
            ->whereDoesntHave('children')
            ->orderBy('code');
    }
}