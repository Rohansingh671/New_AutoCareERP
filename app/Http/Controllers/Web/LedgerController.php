<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Bill;
use App\Models\Job;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Services\BranchScope;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LedgerController extends Controller
{
    public function index(Request $request)
    {
        $companyId = auth()->user()->company_id;
        $year = $request->query('year', date('Y'));
        $tab = $request->query('tab', 'sales');

        // Fetch dynamic list of available years
        $billYears = Bill::where('company_id', $companyId)->selectRaw('YEAR(bill_date) as year')->distinct()->pluck('year');
        $jobYears = Job::where('company_id', $companyId)->selectRaw('YEAR(bill_date) as year')->distinct()->pluck('year');
        $purchaseYears = Purchase::where('company_id', $companyId)->selectRaw('YEAR(purchase_date) as year')->distinct()->pluck('year');
        $expenseYears = Expense::where('company_id', $companyId)->selectRaw('YEAR(expense_date) as year')->distinct()->pluck('year');

        $years = collect()
            ->concat($billYears)
            ->concat($jobYears)
            ->concat($purchaseYears)
            ->concat($expenseYears)
            ->filter()
            ->unique()
            ->sortDesc()
            ->values()
            ->all();

        if (empty($years)) {
            $years = [date('Y')];
        }

        $data = collect();
        $totals = [
            'amount' => 0,
            'payment' => 0,
            'dues' => 0,
        ];

        if ($tab === 'sales') {
            // ✅ 1. Get customers with Bills (Product Sales)
            $billCustomers = Customer::where('company_id', $companyId)
                ->whereHas('bills', function ($q) use ($year) {
                    $q->whereYear('bill_date', $year);
                    BranchScope::apply($q);
                })
                ->with(['bills' => function ($q) use ($year) {
                    $q->whereYear('bill_date', $year);
                    BranchScope::apply($q);
                }])
                ->get()
                ->map(function ($customer) {
                    $totalAmount = $customer->bills->sum('total_amount');
                    $totalPayment = $customer->bills->sum('paid_amount');
                    $dues = max($totalAmount - $totalPayment, 0);

                    return (object) [
                        'id' => $customer->id,
                        'name' => $customer->name,
                        'type' => 'customer',
                        'source' => 'product',
                        'has_products' => true,
                        'has_services' => false,
                        'total_amount' => $totalAmount,
                        'total_payment' => $totalPayment,
                        'dues' => $dues,
                    ];
                })->filter(fn ($c) => $c->total_amount > 0 || $c->total_payment > 0 || $c->dues > 0);

            // ✅ 2. Get customers from Jobs (Service Sales)
            // Jobs store customer_name directly, not customer_id
            $jobCustomers = Job::where('company_id', $companyId)
                ->whereYear('bill_date', $year)
                ->where('status', '!=', 'cancelled')
                ->whereNotNull('customer_name')
                ->select(
                    'customer_name',
                    DB::raw('SUM(total_amount) as total_amount'),
                    DB::raw('SUM(paid_amount) as total_payment')
                )
                ->groupBy('customer_name')
                ->get()
                ->map(function ($job) {
                    $totalAmount = (float) $job->total_amount;
                    $totalPayment = (float) $job->total_payment;
                    $dues = max($totalAmount - $totalPayment, 0);

                    // Try to find if this customer exists in Customer model
                    $customer = Customer::where('company_id', auth()->user()->company_id)
                        ->where('name', $job->customer_name)
                        ->first();

                    return (object) [
                        'id' => $customer ? $customer->id : null,
                        'name' => $job->customer_name,
                        'type' => 'customer',
                        'source' => 'service',
                        'has_products' => false,
                        'has_services' => true,
                        'total_amount' => $totalAmount,
                        'total_payment' => $totalPayment,
                        'dues' => $dues,
                    ];
                })->filter(fn ($c) => $c->total_amount > 0 || $c->total_payment > 0 || $c->dues > 0);

            // ✅ 3. Get jobs with empty customer_name (fallback)
            $jobWithEmptyName = Job::where('company_id', $companyId)
                ->whereYear('bill_date', $year)
                ->where('status', '!=', 'cancelled')
                ->whereNull('customer_name')
                ->select(
                    DB::raw("'Unknown Customer' as customer_name"),
                    DB::raw('SUM(total_amount) as total_amount'),
                    DB::raw('SUM(paid_amount) as total_payment')
                )
                ->first();

            if ($jobWithEmptyName && $jobWithEmptyName->total_amount > 0) {
                $totalAmount = (float) $jobWithEmptyName->total_amount;
                $totalPayment = (float) $jobWithEmptyName->total_payment;
                $dues = max($totalAmount - $totalPayment, 0);

                $jobCustomers->push((object) [
                    'id' => null,
                    'name' => 'Unknown Customer',
                    'type' => 'customer',
                    'source' => 'service',
                    'has_products' => false,
                    'has_services' => true,
                    'total_amount' => $totalAmount,
                    'total_payment' => $totalPayment,
                    'dues' => $dues,
                ]);
            }

            // ✅ MERGE both datasets and group by customer name
            $mergedData = $billCustomers->concat($jobCustomers)
                ->groupBy('name')
                ->map(function ($group) {
                    $first = $group->first();
                    return (object) [
                        'id' => $first->id,
                        'name' => $first->name,
                        'type' => 'customer',
                        'has_products' => $group->contains(fn($item) => $item->source === 'product'),
                        'has_services' => $group->contains(fn($item) => $item->source === 'service'),
                        'total_amount' => $group->sum('total_amount'),
                        'total_payment' => $group->sum('total_payment'),
                        'dues' => $group->sum('dues'),
                    ];
                })
                ->values();

            $data = $mergedData
                ->filter(fn ($c) => $c->total_amount > 0 || $c->total_payment > 0 || $c->dues > 0)
                ->sortByDesc('total_amount')
                ->values();

            $totals['amount'] = $data->sum('total_amount');
            $totals['payment'] = $data->sum('total_payment');
            $totals['dues'] = $data->sum('dues');

        } elseif ($tab === 'purchase') {
            // Purchase (Payables): suppliers with purchases in the selected year
            $suppliers = Supplier::where('company_id', $companyId)
                ->whereHas('purchases', function ($q) use ($year) {
                    $q->whereYear('purchase_date', $year);
                    BranchScope::apply($q);
                })
                ->with(['purchases' => function ($q) use ($year) {
                    $q->whereYear('purchase_date', $year);
                    BranchScope::apply($q);
                }])
                ->get();

            $data = $suppliers->map(function ($supplier) {
                $totalAmount = $supplier->purchases->sum('total_amount');
                $totalPayment = $supplier->purchases->sum('paid_amount');
                $dues = max($totalAmount - $totalPayment, 0);

                return (object) [
                    'id' => $supplier->id,
                    'name' => $supplier->name,
                    'type' => 'supplier',
                    'total_amount' => $totalAmount,
                    'total_payment' => $totalPayment,
                    'dues' => $dues,
                ];
            })->filter(fn ($s) => $s->total_amount > 0 || $s->total_payment > 0 || $s->dues > 0);

            $totals['amount'] = $data->sum('total_amount');
            $totals['payment'] = $data->sum('total_payment');
            $totals['dues'] = $data->sum('dues');

        } elseif ($tab === 'expenses') {
            // Expenses: group by category in the selected year
            $expenseQuery = Expense::where('company_id', $companyId)
                ->whereYear('expense_date', $year);
            $expenseQuery = BranchScope::apply($expenseQuery);

            $expenses = $expenseQuery->selectRaw('category, SUM(amount) as total_amount')
                ->groupBy('category')
                ->get();

            $data = $expenses->map(function ($expense) {
                return (object) [
                    'category' => $expense->category,
                    'total_amount' => $expense->total_amount,
                    'total_payment' => $expense->total_amount,
                    'dues' => 0,
                ];
            });

            $totals['amount'] = $data->sum('total_amount');
            $totals['payment'] = $data->sum('total_payment');
            $totals['dues'] = 0;
        }

        return view('ledgers.index', compact('years', 'year', 'tab', 'data', 'totals'));
    }

    public function expenseCategoryLedger(Request $request, string $category)
    {
        $companyId = auth()->user()->company_id;
        $year = $request->query('year', date('Y'));

        $query = Expense::where('company_id', $companyId)
            ->where('category', $category)
            ->whereYear('expense_date', $year);
        $query = BranchScope::apply($query);

        $expenses = $query->orderBy('expense_date', 'asc')->get();
        $totalAmount = $expenses->sum('amount');

        return view('ledgers.expense_category', compact('expenses', 'category', 'year', 'totalAmount'));
    }
}