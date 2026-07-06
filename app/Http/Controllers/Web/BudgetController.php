<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Budget;
use App\Models\Account;
use App\Services\BikramSambat;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BudgetController extends Controller
{
    /**
     * Nepali fiscal year month mapping.
     * Budget month 1-12 maps to BS months: Shrawan(4)..Chaitra(12), Baishakh(1)..Ashadh(3)
     */
    private const FISCAL_MONTH_MAP = [
        1 => 4, 2 => 5, 3 => 6, 4 => 7, 5 => 8, 6 => 9,
        7 => 10, 8 => 11, 9 => 12, 10 => 1, 11 => 2, 12 => 3,
    ];

    private const FISCAL_MONTH_NAMES = [
        1 => 'Shrawan', 2 => 'Bhadra', 3 => 'Ashwin', 4 => 'Kartik',
        5 => 'Mangsir', 6 => 'Poush', 7 => 'Magh', 8 => 'Falgun',
        9 => 'Chaitra', 10 => 'Baishakh', 11 => 'Jestha', 12 => 'Ashadh',
    ];

    /**
     * Get the AD date range for a fiscal-year month.
     */
    private function getFiscalMonthRange(string $fiscalYear, int $budgetMonth): array
    {
        $parts = explode('/', $fiscalYear);
        $startYear = (int) $parts[0];
        $endYear = $startYear + 1;

        $bsMonth = self::FISCAL_MONTH_MAP[$budgetMonth];
        $bsYear = $bsMonth >= 4 ? $startYear : $endYear;

        $days = BikramSambat::getBsMonthDays($bsYear, $bsMonth);
        $monthStart = BikramSambat::bsToAd($bsYear, $bsMonth, 1);
        $monthEnd = BikramSambat::bsToAd($bsYear, $bsMonth, $days);

        return ['start' => $monthStart, 'end' => $monthEnd];
    }

    public function index(Request $request)
    {
        $companyId = auth()->user()->company_id;
        $fiscalYear = $request->fiscal_year ?? BikramSambat::getCurrentFiscalYear();

        // Get all expense and revenue accounts (leaf accounts only)
        $accounts = Account::where('company_id', $companyId)
            ->whereIn('type', ['expense', 'revenue'])
            ->where('is_active', true)
            ->whereDoesntHave('children')
            ->orderBy('type')
            ->orderBy('code')
            ->get();

        // Get existing budgets for the fiscal year
        $budgets = Budget::where('company_id', $companyId)
            ->where('fiscal_year', $fiscalYear)
            ->get()
            ->groupBy('account_id');

        // Calculate actual amounts for comparison
        $actuals = [];
        foreach ($accounts as $account) {
            for ($month = 1; $month <= 12; $month++) {
                $range = $this->getFiscalMonthRange($fiscalYear, $month);
                $actuals[$account->id][$month] = $account->getBalance($range['start'], $range['end']);
            }
        }

        // Available fiscal years for dropdown
        $availableFiscalYears = Budget::where('company_id', $companyId)
            ->distinct('fiscal_year')
            ->pluck('fiscal_year')
            ->push($fiscalYear)
            ->unique()
            ->sortDesc()
            ->values();

        $monthNames = self::FISCAL_MONTH_NAMES;

        return view('budgets.index', compact('accounts', 'budgets', 'actuals', 'fiscalYear', 'availableFiscalYears', 'monthNames'));
    }

    public function create(Request $request)
    {
        $companyId = auth()->user()->company_id;
        $fiscalYear = $request->fiscal_year ?? BikramSambat::getCurrentFiscalYear();

        $accounts = Account::where('company_id', $companyId)
            ->whereIn('type', ['expense', 'revenue'])
            ->where('is_active', true)
            ->whereDoesntHave('children')
            ->orderBy('type')
            ->orderBy('code')
            ->get();

        // Get existing budgets
        $existingBudgets = Budget::where('company_id', $companyId)
            ->where('fiscal_year', $fiscalYear)
            ->get()
            ->groupBy('account_id');

        $monthNames = self::FISCAL_MONTH_NAMES;

        return view('budgets.form', compact('accounts', 'fiscalYear', 'existingBudgets', 'monthNames'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'fiscal_year' => 'required|string|max:10',
            'budgets' => 'required|array',
            'budgets.*.account_id' => 'required|exists:accounts,id',
            'budgets.*.months' => 'required|array|size:12',
            'budgets.*.months.*' => 'nullable|numeric|min:0',
        ]);

        $companyId = auth()->user()->company_id;

        DB::transaction(function () use ($validated, $companyId) {
            foreach ($validated['budgets'] as $budgetData) {
                foreach ($budgetData['months'] as $month => $amount) {
                    $monthNum = $month + 1; // months array is 0-indexed from form
                    if ($amount > 0) {
                        Budget::updateOrCreate(
                            [
                                'company_id' => $companyId,
                                'fiscal_year' => $validated['fiscal_year'],
                                'account_id' => $budgetData['account_id'],
                                'month' => $monthNum,
                            ],
                            ['amount' => $amount]
                        );
                    } else {
                        // Remove budget entry if amount is 0 or null
                        Budget::where([
                            'company_id' => $companyId,
                            'fiscal_year' => $validated['fiscal_year'],
                            'account_id' => $budgetData['account_id'],
                            'month' => $monthNum,
                        ])->delete();
                    }
                }
            }
        });

        return redirect()->route('budgets.index', ['fiscal_year' => $validated['fiscal_year']])
            ->with('success', 'Budget saved successfully.');
    }

    public function report(Request $request)
    {
        $companyId = auth()->user()->company_id;
        $fiscalYear = $request->fiscal_year ?? BikramSambat::getCurrentFiscalYear();

        $accounts = Account::where('company_id', $companyId)
            ->whereIn('type', ['expense', 'revenue'])
            ->where('is_active', true)
            ->whereDoesntHave('children')
            ->orderBy('type')
            ->orderBy('code')
            ->get();

        $fiscalYearRange = BikramSambat::getFiscalYearRange($fiscalYear);

        $reportData = [];
        foreach ($accounts as $account) {
            $totalBudget = Budget::where('company_id', $companyId)
                ->where('fiscal_year', $fiscalYear)
                ->where('account_id', $account->id)
                ->sum('amount');

            $totalActual = $account->getBalance(
                $fiscalYearRange['start'],
                $fiscalYearRange['end']
            );

            $variance = $totalBudget - abs($totalActual);
            $percentUsed = $totalBudget > 0 ? (abs($totalActual) / $totalBudget) * 100 : 0;

            if ($totalBudget > 0 || abs($totalActual) > 0.01) {
                $reportData[] = [
                    'account' => $account,
                    'budget' => $totalBudget,
                    'actual' => abs($totalActual),
                    'variance' => $variance,
                    'percent_used' => $percentUsed,
                ];
            }
        }

        // Separate by type
        $expenseReport = array_filter($reportData, fn($r) => $r['account']->type === 'expense');
        $revenueReport = array_filter($reportData, fn($r) => $r['account']->type === 'revenue');

        // Totals
        $totalExpenseBudget = array_sum(array_column($expenseReport, 'budget'));
        $totalExpenseActual = array_sum(array_column($expenseReport, 'actual'));
        $totalRevenueBudget = array_sum(array_column($revenueReport, 'budget'));
        $totalRevenueActual = array_sum(array_column($revenueReport, 'actual'));

        $availableFiscalYears = Budget::where('company_id', $companyId)
            ->distinct('fiscal_year')
            ->pluck('fiscal_year')
            ->push($fiscalYear)
            ->unique()
            ->sortDesc()
            ->values();

        return view('budgets.report', compact(
            'expenseReport', 'revenueReport',
            'totalExpenseBudget', 'totalExpenseActual',
            'totalRevenueBudget', 'totalRevenueActual',
            'fiscalYear', 'availableFiscalYears'
        ));
    }
}
