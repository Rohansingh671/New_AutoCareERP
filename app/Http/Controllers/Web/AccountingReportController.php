<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Supplier;
use App\Models\Job;
use App\Services\BikramSambat;
use App\Services\FiscalYearService;
use App\Services\Reports\AccountingReportService;
use App\Services\Reports\FinancialReportPackService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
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

        if ($request->pdf) {
            $pdf = Pdf::loadView('pdf.trial-balance', $data + [
                'company' => auth()->user()->getCompany(),
            ]);

            return $pdf->download("Trial-Balance-{$asOfDate}.pdf");
        }

        return view('reports.trial-balance', $data);
    }

    public function balanceSheet(Request $request)
    {
        $asOfDate = $request->as_of_date ?? now()->toDateString();
        $data = $this->reports->balanceSheet(auth()->user()->company_id, $asOfDate);

        if ($request->pdf) {
            $pdf = Pdf::loadView('pdf.balance-sheet', $data + [
                'company' => auth()->user()->getCompany(),
            ]);

            return $pdf->download("Balance-Sheet-{$asOfDate}.pdf");
        }

        return view('reports.balance-sheet', $data);
    }

    public function profitAndLoss(Request $request)
    {
        $fromDate = $request->from_date ?? now()->startOfMonth()->toDateString();
        $toDate = $request->to_date ?? now()->toDateString();
        $data = $this->reports->profitAndLoss(auth()->user()->company_id, $fromDate, $toDate);

        if ($request->pdf) {
            $pdf = Pdf::loadView('pdf.profit-loss', $data + [
                'company' => auth()->user()->getCompany(),
            ]);

            return $pdf->download("Profit-Loss-{$fromDate}-to-{$toDate}.pdf");
        }

        return view('reports.profit-loss', $data);
    }

    /**
     * Accounts Receivable Aging Report - Updated with Job integration
     */
    public function receivableAging(Request $request)
    {
        $companyId = auth()->user()->company_id;
        $asOfDate = $request->as_of_date ? Carbon::parse($request->as_of_date) : now();

        $customers = collect();

        // ✅ 1. Get customers with BILLS (Product Sales) that have outstanding
        $billCustomers = Customer::where('company_id', $companyId)
            ->whereHas('bills', function ($q) use ($asOfDate) {
                $q->where('status', '!=', 'cancelled')
                    ->whereIn('payment_status', ['unpaid', 'partial'])
                    ->where('bill_date', '<=', $asOfDate);
            })
            ->with(['bills' => function ($q) use ($asOfDate) {
                $q->where('status', '!=', 'cancelled')
                    ->whereIn('payment_status', ['unpaid', 'partial'])
                    ->where('bill_date', '<=', $asOfDate);
            }])
            ->get()
            ->map(function ($customer) use ($asOfDate) {
                $aging = ['current' => 0, 'days_30' => 0, 'days_60' => 0, 'days_90' => 0, 'over_90' => 0];
                $totalOutstanding = 0;

                foreach ($customer->bills as $bill) {
                    $days = $asOfDate->diffInDays($bill->bill_date);
                    $due = $bill->total_amount - ($bill->paid_amount ?? 0);
                    $totalOutstanding += $due;

                    if ($days <= 30) $aging['current'] += $due;
                    elseif ($days <= 60) $aging['days_30'] += $due;
                    elseif ($days <= 90) $aging['days_60'] += $due;
                    elseif ($days <= 120) $aging['days_90'] += $due;
                    else $aging['over_90'] += $due;
                }

                $customer->aging = $aging;
                $customer->total_outstanding = $totalOutstanding;
                $customer->product_outstanding = $totalOutstanding;
                $customer->job_outstanding = 0;
                $customer->source = 'product';
                return $customer;
            })
            ->filter(fn($c) => $c->total_outstanding > 0);

        // ✅ 2. Get customers from JOBS (Service Sales) that have outstanding
        $jobCustomers = Job::where('company_id', $companyId)
            ->where('status', '!=', 'cancelled')
            ->whereIn('payment_status', ['unpaid', 'partial'])
            ->where('bill_date', '<=', $asOfDate)
            ->select('customer_name')
            ->distinct()
            ->get()
            ->map(function ($job) use ($asOfDate, $companyId) {
                // Get all unpaid/partial jobs for this customer
                $jobs = Job::where('company_id', $companyId)
                    ->where('customer_name', $job->customer_name)
                    ->where('status', '!=', 'cancelled')
                    ->whereIn('payment_status', ['unpaid', 'partial'])
                    ->where('bill_date', '<=', $asOfDate)
                    ->get();

                if ($jobs->isEmpty()) {
                    return null;
                }

                $aging = ['current' => 0, 'days_30' => 0, 'days_60' => 0, 'days_90' => 0, 'over_90' => 0];
                $totalOutstanding = 0;

                foreach ($jobs as $jobItem) {
                    $days = $asOfDate->diffInDays($jobItem->bill_date);
                    $due = $jobItem->total_amount - ($jobItem->paid_amount ?? 0);
                    $totalOutstanding += $due;

                    if ($days <= 30) $aging['current'] += $due;
                    elseif ($days <= 60) $aging['days_30'] += $due;
                    elseif ($days <= 90) $aging['days_60'] += $due;
                    elseif ($days <= 120) $aging['days_90'] += $due;
                    else $aging['over_90'] += $due;
                }

                // Find if this customer exists in Customer model
                $customer = Customer::where('company_id', $companyId)
                    ->where('name', $job->customer_name)
                    ->first();

                if ($customer) {
                    $customer->aging = $aging;
                    $customer->total_outstanding = $totalOutstanding;
                    $customer->product_outstanding = 0;
                    $customer->job_outstanding = $totalOutstanding;
                    $customer->source = 'service';
                    return $customer;
                } else {
                    // Create a virtual customer object
                    $virtualCustomer = new \stdClass();
                    $virtualCustomer->id = null;
                    $virtualCustomer->name = $job->customer_name;
                    $virtualCustomer->phone = null;
                    $virtualCustomer->email = null;
                    $virtualCustomer->aging = $aging;
                    $virtualCustomer->total_outstanding = $totalOutstanding;
                    $virtualCustomer->product_outstanding = 0;
                    $virtualCustomer->job_outstanding = $totalOutstanding;
                    $virtualCustomer->source = 'service';
                    return $virtualCustomer;
                }
            })
            ->filter()
            ->values();

        // ✅ 3. Merge both datasets
        $mergedCustomers = $billCustomers->concat($jobCustomers)
            ->groupBy('name')
            ->map(function ($group) {
                $first = $group->first();
                $hasProduct = $group->contains('source', 'product');
                $hasService = $group->contains('source', 'service');

                // Combine aging arrays
                $combinedAging = [
                    'current' => $group->sum(fn($c) => $c->aging['current'] ?? 0),
                    'days_30' => $group->sum(fn($c) => $c->aging['days_30'] ?? 0),
                    'days_60' => $group->sum(fn($c) => $c->aging['days_60'] ?? 0),
                    'days_90' => $group->sum(fn($c) => $c->aging['days_90'] ?? 0),
                    'over_90' => $group->sum(fn($c) => $c->aging['over_90'] ?? 0),
                ];

                return (object) [
                    'id' => $first->id,
                    'name' => $first->name,
                    'phone' => $first->phone ?? null,
                    'email' => $first->email ?? null,
                    'source' => ($hasProduct && $hasService) ? 'both' : ($hasService ? 'service' : 'product'),
                    'aging' => $combinedAging,
                    'total_outstanding' => $group->sum('total_outstanding'),
                    'product_outstanding' => $group->sum('product_outstanding'),
                    'job_outstanding' => $group->sum('job_outstanding'),
                ];
            })
            ->values();

        // ✅ Sort by total outstanding
        $customers = $mergedCustomers->sortByDesc('total_outstanding')->values();

        return view('reports.receivable-aging', compact('customers', 'asOfDate'));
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
                    $due = $purchase->total_amount - ($purchase->paid_amount ?? 0);

                    if ($days <= 30) $aging['current'] += $due;
                    elseif ($days <= 60) $aging['days_30'] += $due;
                    elseif ($days <= 90) $aging['days_60'] += $due;
                    elseif ($days <= 120) $aging['days_90'] += $due;
                    else $aging['over_90'] += $due;
                }

                $supplier->aging = $aging;
                $supplier->total_outstanding = array_sum($aging);
                return $supplier;
            })
            ->filter(fn($s) => $s->total_outstanding > 0)
            ->sortByDesc('total_outstanding');

        return view('reports.payable-aging', compact('suppliers'));
    }

    public function cashFlow(Request $request)
    {
        $fromDate = $request->from_date ?? now()->startOfMonth()->toDateString();
        $toDate = $request->to_date ?? now()->toDateString();
        $requestedMethod = $request->input('method');
        $method = in_array($requestedMethod, ['direct', 'indirect'], true) ? $requestedMethod : 'direct';
        $data = $this->reports->cashFlow(auth()->user()->company_id, $fromDate, $toDate, $method);

        if ($request->pdf) {
            $pdf = Pdf::loadView('pdf.cash-flow', $data + [
                'company' => auth()->user()->getCompany(),
            ]);

            return $pdf->download("Cash-Flow-{$method}-{$fromDate}-to-{$toDate}.pdf");
        }

        return view('reports.cash-flow', $data);
    }

    public function ratioAnalysis(Request $request)
    {
        $asOfDate = $request->as_of_date ?? now()->toDateString();
        $fromDate = $request->from_date ?? date('Y-m-d', strtotime('first day of january this year'));
        $data = $this->reports->ratioAnalysis(auth()->user()->company_id, $asOfDate, $fromDate);

        if ($request->pdf) {
            $pdf = Pdf::loadView('pdf.ratio-analysis', $data + [
                'company' => auth()->user()->getCompany(),
            ]);

            return $pdf->download("Ratio-Analysis-{$asOfDate}.pdf");
        }

        return view('reports.ratio-analysis', $data);
    }

    public function frameworkProfile()
    {
        $company = auth()->user()->getCompany();

        return view('reports.framework-profile', [
            'company' => $company,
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
        ]);

        $this->reportPacks->updateProfile(auth()->user()->getCompany(), $validated);

        return redirect()->route('accounting-reports.framework-profile')
            ->with('success', __('messages.reporting_framework_profile_updated'));
    }

    public function financialReportPack(Request $request)
    {
        $request->validate([
            'from_date' => 'nullable|date',
            'to_date' => 'nullable|date|after_or_equal:from_date',
        ]);

        $fromDate = $request->from_date ?? now()->startOfYear()->toDateString();
        $toDate = $request->to_date ?? now()->toDateString();
        $data = $this->reportPacks->reportPack(auth()->user()->getCompany(), $fromDate, $toDate);

        if ($request->pdf) {
            $pdf = Pdf::loadView('pdf.financial-report-pack', $data);

            return $pdf->download("Financial-Report-Pack-{$fromDate}-to-{$toDate}.pdf");
        }

        return view('reports.financial-report-pack', $data);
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

        $this->reportPacks->saveNotes(
            auth()->user()->getCompany(),
            $validated['from_date'],
            $validated['to_date'],
            $validated['notes']
        );

        return redirect()
            ->route('accounting-reports.financial-report-pack', [
                'from_date' => $validated['from_date'],
                'to_date' => $validated['to_date'],
            ])
            ->with('success', __('messages.financial_report_notes_updated'));
    }

    public function fiscalYearIndex()
    {
        $companyId = auth()->user()->company_id;
        $availableYears = FiscalYearService::getAvailableFiscalYears($companyId);

        $fiscalYears = collect($availableYears)->map(function ($fy) use ($companyId) {
            return [
                'year' => $fy,
                'is_closed' => FiscalYearService::isYearClosed($companyId, $fy),
            ];
        });

        return view('reports.fiscal-year', compact('fiscalYears'));
    }

    public function closeFiscalYear(Request $request)
    {
        $request->validate([
            'fiscal_year' => 'required|string',
        ]);

        $companyId = auth()->user()->company_id;

        try {
            $journal = FiscalYearService::closeYear($companyId, $request->fiscal_year);

            return redirect()->route('fiscal-year.index')
                ->with('success', "Fiscal year {$request->fiscal_year} closed successfully. Closing journal entry #{$journal->voucher_number} created.");
        } catch (\RuntimeException $e) {
            return redirect()->route('fiscal-year.index')
                ->with('error', $e->getMessage());
        }
    }
}