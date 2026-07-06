<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Supplier;
use App\Services\Reports\AccountingReportService;
use App\Services\Reports\FinancialReportPackService;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;

class AccountingReportController extends Controller
{
    public function __construct(
        private readonly AccountingReportService $reports,
        private readonly FinancialReportPackService $reportPacks
    )
    {
    }

    public function trialBalance(Request $request)
    {
        $asOfDate = $request->as_of_date ?? now()->toDateString();
        $data = $this->reports->trialBalance(auth()->user()->company_id, $asOfDate);

        return $this->successResponse([
            'accounts' => $data['accounts'],
            'total_debit' => $data['totalDebit'],
            'total_credit' => $data['totalCredit'],
            'as_of_date' => $data['as_of_date'],
        ]);
    }

    public function balanceSheet(Request $request)
    {
        $asOfDate = $request->as_of_date ?? now()->toDateString();
        $data = $this->reports->balanceSheet(auth()->user()->company_id, $asOfDate);

        return $this->successResponse([
            'assets' => $data['assets'],
            'liabilities' => $data['liabilities'],
            'equity' => $data['equity'],
            'net_profit' => $data['netProfit'],
            'total_assets' => $data['totalAssets'],
            'total_liabilities' => $data['totalLiabilities'],
            'total_equity' => $data['totalEquity'],
            'as_of_date' => $data['as_of_date'],
        ]);
    }

    public function profitLoss(Request $request)
    {
        $fromDate = $request->from_date ?? now()->startOfMonth()->toDateString();
        $toDate = $request->to_date ?? now()->toDateString();
        $data = $this->reports->profitAndLoss(auth()->user()->company_id, $fromDate, $toDate);

        return $this->successResponse([
            'revenue_accounts' => $data['revenueAccounts'],
            'expense_accounts' => $data['expenseAccounts'],
            'total_revenue' => $data['totalRevenue'],
            'total_expenses' => $data['totalExpenses'],
            'net_profit' => $data['netProfit'],
            'from_date' => $data['from_date'],
            'to_date' => $data['to_date'],
        ]);
    }

    public function receivableAging(Request $request)
    {
        $companyId = auth()->user()->company_id;

        $customers = Customer::where('company_id', $companyId)
            ->with(['bills' => function ($q) {
                $q->where('status', '!=', 'paid')
                  ->where('payment_status', '!=', 'paid');
            }])
            ->get()
            ->map(function ($customer) {
                $aging = ['current' => 0, 'days_30' => 0, 'days_60' => 0, 'days_90' => 0, 'over_90' => 0];

                foreach ($customer->bills as $bill) {
                    $days = now()->diffInDays($bill->bill_date);
                    $due = $bill->total - ($bill->paid_amount ?? 0);

                    if ($days <= 30) {
                        $aging['current'] += $due;
                    } elseif ($days <= 60) {
                        $aging['days_30'] += $due;
                    } elseif ($days <= 90) {
                        $aging['days_60'] += $due;
                    } elseif ($days <= 120) {
                        $aging['days_90'] += $due;
                    } else {
                        $aging['over_90'] += $due;
                    }
                }

                $customer->aging = $aging;
                $customer->total_outstanding = array_sum($aging);

                return $customer;
            })
            ->filter(fn ($customer) => $customer->total_outstanding > 0)
            ->sortByDesc('total_outstanding')
            ->values();

        return $this->successResponse($customers);
    }

    public function payableAging(Request $request)
    {
        $companyId = auth()->user()->company_id;

        $suppliers = Supplier::where('company_id', $companyId)
            ->with(['purchases' => function ($q) {
                $q->where('payment_status', '!=', 'paid');
            }])
            ->get()
            ->map(function ($supplier) {
                $aging = ['current' => 0, 'days_30' => 0, 'days_60' => 0, 'days_90' => 0, 'over_90' => 0];

                foreach ($supplier->purchases as $purchase) {
                    $days = now()->diffInDays($purchase->purchase_date);
                    $due = $purchase->total - ($purchase->paid_amount ?? 0);

                    if ($days <= 30) {
                        $aging['current'] += $due;
                    } elseif ($days <= 60) {
                        $aging['days_30'] += $due;
                    } elseif ($days <= 90) {
                        $aging['days_60'] += $due;
                    } elseif ($days <= 120) {
                        $aging['days_90'] += $due;
                    } else {
                        $aging['over_90'] += $due;
                    }
                }

                $supplier->aging = $aging;
                $supplier->total_outstanding = array_sum($aging);

                return $supplier;
            })
            ->filter(fn ($supplier) => $supplier->total_outstanding > 0)
            ->sortByDesc('total_outstanding')
            ->values();

        return $this->successResponse($suppliers);
    }

    public function cashFlow(Request $request)
    {
        $fromDate = $request->from_date ?? now()->startOfMonth()->toDateString();
        $toDate = $request->to_date ?? now()->toDateString();
        $requestedMethod = $request->input('method');
        $method = in_array($requestedMethod, ['direct', 'indirect'], true) ? $requestedMethod : 'direct';
        $data = $this->reports->cashFlow(auth()->user()->company_id, $fromDate, $toDate, $method);

        return $this->successResponse([
            'method' => $data['method'],
            'from_date' => $data['from_date'],
            'to_date' => $data['to_date'],
            'operating_items' => $this->cashMovementItems($data['operatingItems']),
            'total_operating' => $data['totalOperating'],
            'investing_items' => $this->cashMovementItems($data['investingItems']),
            'total_investing' => $data['totalInvesting'],
            'financing_items' => $this->cashMovementItems($data['financingItems']),
            'total_financing' => $data['totalFinancing'],
            'indirect' => $data['indirect'],
            'net_operating' => $data['netOperating'],
            'net_cash_change' => $data['netCashChange'],
            'opening_cash' => $data['openingCash'],
            'closing_cash' => $data['closingCash'],
            'actual_closing_cash' => $data['actualClosingCash'],
            'reconciliation_difference' => $data['reconciliationDifference'],
            'is_reconciled' => $data['isReconciled'],
        ]);
    }

    public function ratioAnalysis(Request $request)
    {
        $asOfDate = $request->as_of_date ?? now()->toDateString();
        $fromDate = $request->from_date ?? date('Y-m-d', strtotime('first day of january this year'));

        return $this->successResponse($this->reports->ratioAnalysis(
            auth()->user()->company_id,
            $asOfDate,
            $fromDate
        ));
    }

    public function frameworkProfile(Request $request)
    {
        $company = $request->user()->getCompany();

        return $this->successResponse([
            'profile' => $this->reportPacks->profileFor($company),
            'frameworks' => $this->reportPacks->availableFrameworks(),
        ]);
    }

    public function updateFrameworkProfile(Request $request)
    {
        $validated = $request->validate([
            'framework' => ['required', Rule::in(array_keys($this->reportPacks->availableFrameworks()))],
            'presentation_currency' => 'required|string|max:10',
            'basis_of_preparation' => 'nullable|string',
            'account_mappings' => 'nullable|array',
        ]);

        return $this->successResponse(
            $this->reportPacks->updateProfile($request->user()->getCompany(), $validated),
            'Reporting framework profile updated successfully'
        );
    }

    public function financialReportPack(Request $request)
    {
        $request->validate([
            'from_date' => 'nullable|date',
            'to_date' => 'nullable|date|after_or_equal:from_date',
        ]);

        $fromDate = $request->from_date ?? now()->startOfYear()->toDateString();
        $toDate = $request->to_date ?? now()->toDateString();

        return $this->successResponse($this->reportPacks->reportPack(
            $request->user()->getCompany(),
            $fromDate,
            $toDate
        ));
    }

    public function updateFinancialReportNotes(Request $request)
    {
        $validated = $request->validate([
            'from_date' => 'required|date',
            'to_date' => 'required|date|after_or_equal:from_date',
            'notes' => 'required|array',
            'notes.*.section_key' => 'required|string|max:80',
            'notes.*.note_key' => 'required|string|max:80',
            'notes.*.title' => 'required|string|max:255',
            'notes.*.content' => 'nullable|string',
        ]);

        return $this->successResponse(
            $this->reportPacks->saveNotes(
                $request->user()->getCompany(),
                $validated['from_date'],
                $validated['to_date'],
                $validated['notes']
            ),
            'Financial report notes updated successfully'
        );
    }

    private function cashMovementItems(Collection $accounts): Collection
    {
        return $accounts
            ->map(fn ($account) => [
                'code' => $account->code,
                'name' => $account->name,
                'cash_movement' => round((float) $account->cash_movement, 2),
            ])
            ->values();
    }
}