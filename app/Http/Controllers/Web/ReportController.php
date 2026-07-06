<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Bill;
use App\Models\Job; // ADD THIS
use App\Models\Expense;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\ProductCategory;
use App\Models\Employee;
use App\Models\Department;
use App\Models\Attendance;
use App\Models\CreditNote;
use App\Models\DebitNote;
use App\Services\Reports\IrdRegisterReportService;
use App\Services\BikramSambat;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Auth;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Color;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        $companyId = Auth::user()->company_id;
        $period = $request->period ?? 'month';

        [$startDate, $endDate] = $this->getPeriodDates($period);

        // UPDATED: Include both Bills and Jobs for revenue
        $totalRevenue = Bill::where('company_id', $companyId)
            ->whereBetween('bill_date', [$startDate, $endDate])
            ->where('status', '!=', 'cancelled')
            ->sum('total_amount');

        $totalServiceRevenue = Job::where('company_id', $companyId)
            ->whereBetween('bill_date', [$startDate, $endDate])
            ->where('status', '!=', 'cancelled')
            ->sum('total_amount');

        $totalRevenue = $totalRevenue + $totalServiceRevenue;

        $totalExpenses = Expense::where('company_id', $companyId)
            ->whereBetween('expense_date', [$startDate, $endDate])
            ->sum('amount');

        $totalPurchases = Purchase::where('company_id', $companyId)
            ->whereBetween('purchase_date', [$startDate, $endDate])
            ->sum('total_amount');

        $netProfit = $totalRevenue - $totalExpenses - $totalPurchases;
        $profitMargin = $totalRevenue > 0 ? round(($netProfit / $totalRevenue) * 100, 1) : 0;

        // UPDATED: Include both Bills and Jobs for order count
        $totalOrders = Bill::where('company_id', $companyId)
            ->whereBetween('bill_date', [$startDate, $endDate])
            ->where('status', '!=', 'cancelled')
            ->count();

        $totalServiceOrders = Job::where('company_id', $companyId)
            ->whereBetween('bill_date', [$startDate, $endDate])
            ->where('status', '!=', 'cancelled')
            ->count();

        $totalOrders = $totalOrders + $totalServiceOrders;

        $avgOrderValue = $totalOrders > 0 ? $totalRevenue / $totalOrders : 0;

        // UPDATED: Chart data including both Bills and Jobs
        $chartLabels = [];
        $revenueData = [];
        $expenseData = [];

        for ($i = 5; $i >= 0; $i--) {
            $month = Carbon::now()->subMonths($i);
            $chartLabels[] = $month->format('M');

            $billRevenue = Bill::where('company_id', $companyId)
                ->whereMonth('bill_date', $month->month)
                ->whereYear('bill_date', $month->year)
                ->where('status', '!=', 'cancelled')
                ->sum('total_amount');

            $jobRevenue = Job::where('company_id', $companyId)
                ->whereMonth('bill_date', $month->month)
                ->whereYear('bill_date', $month->year)
                ->where('status', '!=', 'cancelled')
                ->sum('total_amount');

            $revenueData[] = $billRevenue + $jobRevenue;

            $expenseData[] = Expense::where('company_id', $companyId)
                ->whereMonth('expense_date', $month->month)
                ->whereYear('expense_date', $month->year)
                ->sum('amount');
        }

        // UPDATED: Category sales distribution including Jobs
        $categoryLabels = [];
        $categoryData = [];

        // Product category sales from bills
        $productCategorySales = DB::table('bill_items')
            ->join('bills', 'bill_items.bill_id', '=', 'bills.id')
            ->join('products', 'bill_items.product_id', '=', 'products.id')
            ->leftJoin('product_categories', 'products.category_id', '=', 'product_categories.id')
            ->where('bills.company_id', $companyId)
            ->whereBetween('bills.bill_date', [$startDate, $endDate])
            ->where('bills.status', '!=', 'cancelled')
            ->select('product_categories.name as category', DB::raw('SUM(bill_items.total) as total'))
            ->groupBy('product_categories.name')
            ->orderByDesc('total')
            ->take(3)
            ->get();

        // Service categories from jobs (using custom items and regular items)
        $serviceCategorySales = Job::where('company_id', $companyId)
            ->whereBetween('bill_date', [$startDate, $endDate])
            ->where('status', '!=', 'cancelled')
            ->select(
                DB::raw("'Service' as category"),
                DB::raw('SUM(subtotal) as total')
            )
            ->first();

        foreach ($productCategorySales as $sale) {
            $categoryLabels[] = $sale->category ?? 'Uncategorized';
            $categoryData[] = $sale->total;
        }

        // Add service category if there are service sales
        if ($serviceCategorySales && $serviceCategorySales->total > 0) {
            $categoryLabels[] = 'Services';
            $categoryData[] = $serviceCategorySales->total;
        }

        // UPDATED: Recent transactions including Jobs
        $recentTransactions = collect();

        // Add recent bills
        $bills = Bill::where('company_id', $companyId)
            ->where('status', '!=', 'cancelled')
            ->latest('bill_date')
            ->take(5)
            ->get()
            ->map(fn($b) => (object)[
                'date' => $b->bill_date,
                'type' => 'Product Sale',
                'reference' => $b->bill_number,
                'party_name' => $b->customer_name,
                'amount' => $b->total_amount,
            ]);

        // Add recent jobs
        $jobs = Job::where('company_id', $companyId)
            ->where('status', '!=', 'cancelled')
            ->latest('bill_date')
            ->take(5)
            ->get()
            ->map(fn($j) => (object)[
                'date' => $j->bill_date,
                'type' => 'Service Sale',
                'reference' => $j->bill_number,
                'party_name' => $j->customer_name,
                'amount' => $j->total_amount,
            ]);

        // Add recent expenses
        $expenses = Expense::where('company_id', $companyId)
            ->latest('expense_date')
            ->take(5)
            ->get()
            ->map(fn($e) => (object)[
                'date' => $e->expense_date,
                'type' => 'Expense',
                'reference' => 'EXP-' . $e->id,
                'party_name' => $e->title,
                'amount' => $e->amount,
            ]);

        $recentTransactions = $bills->concat($jobs)->concat($expenses)->sortByDesc('date')->take(10);

        return view('reports.index', compact(
            'totalRevenue',
            'totalExpenses',
            'netProfit',
            'profitMargin',
            'totalOrders',
            'avgOrderValue',
            'chartLabels',
            'revenueData',
            'expenseData',
            'categoryLabels',
            'categoryData',
            'recentTransactions'
        ));
    }

    public function sales(Request $request)
{
    $companyId = Auth::user()->company_id;
    [$startDate, $endDate] = $this->getDateRange($request);

    // ✅ 1. Get Bills (Product Sales)
    $bills = Bill::where('company_id', $companyId)
        ->whereBetween('bill_date', [$startDate, $endDate])
        ->where('status', '!=', 'cancelled')
        ->with('items')
        ->latest('bill_date')
        ->get()
        ->map(function ($bill) {
            $bill->sale_type = 'Product Sale';
            return $bill;
        });

    // ✅ 2. Get Jobs (Service Sales with Products)
    $jobs = Job::where('company_id', $companyId)
        ->whereBetween('bill_date', [$startDate, $endDate])
        ->where('status', '!=', 'cancelled')
        ->with(['items', 'customItems'])
        ->latest('bill_date')
        ->get()
        ->map(function ($job) {
            $job->sale_type = 'Service Sale';
            return $job;
        });

    // Combine and sort by date
    $allSales = $bills->concat($jobs)->sortByDesc('bill_date');

    // ✅ 3. Calculate Product Sales from Bills only (standalone product sales)
    $standaloneProductSales = Bill::where('company_id', $companyId)
        ->whereBetween('bill_date', [$startDate, $endDate])
        ->where('status', '!=', 'cancelled')
        ->sum('total_amount');

    // ✅ 4. Calculate Product Sales from Job items (products sold in jobs)
    $jobProductSales = DB::table('job_items')
        ->join('jobs', 'job_items.job_id', '=', 'jobs.id')
        ->where('jobs.company_id', $companyId)
        ->whereBetween('jobs.bill_date', [$startDate, $endDate])
        ->where('jobs.status', '!=', 'cancelled')
        ->sum('job_items.total');

    // ✅ 5. Total Product Sales = Bills + Products from Jobs
    $totalProductSales = $standaloneProductSales + $jobProductSales;

    // ✅ 6. Service Sales = Custom items from Jobs only
    $serviceSales = DB::table('custom_job_items')
        ->join('jobs', 'custom_job_items.job_id', '=', 'jobs.id')
        ->where('jobs.company_id', $companyId)
        ->whereBetween('jobs.bill_date', [$startDate, $endDate])
        ->where('jobs.status', '!=', 'cancelled')
        ->sum('custom_job_items.total');

    // ✅ 7. Total Sales = Standalone Bills + All Job items (both product and custom)
    $totalSales = $standaloneProductSales + ($jobProductSales + $serviceSales);

    // Calculate Tax
    $totalProductTax = Bill::where('company_id', $companyId)
        ->whereBetween('bill_date', [$startDate, $endDate])
        ->where('status', '!=', 'cancelled')
        ->sum('tax_amount');

    $totalServiceTax = Job::where('company_id', $companyId)
        ->whereBetween('bill_date', [$startDate, $endDate])
        ->where('status', '!=', 'cancelled')
        ->sum('tax_amount');

    $totalTax = $totalProductTax + $totalServiceTax;

    $totalProductBills = Bill::where('company_id', $companyId)
        ->whereBetween('bill_date', [$startDate, $endDate])
        ->where('status', '!=', 'cancelled')
        ->count();

    $totalServiceBills = Job::where('company_id', $companyId)
        ->whereBetween('bill_date', [$startDate, $endDate])
        ->where('status', '!=', 'cancelled')
        ->count();

    $totalBills = $totalProductBills + $totalServiceBills;

    $summary = [
        'total_sales' => $totalSales,
        'total_bills' => $totalBills,
        'total_tax' => $totalTax,
        'avg_bill_value' => $totalBills > 0 ? $totalSales / $totalBills : 0,
        'product_sales' => $totalProductSales,
        'service_sales' => $serviceSales,
        'job_product_sales' => $jobProductSales,
        'standalone_product_sales' => $standaloneProductSales,
    ];

        // UPDATED: Chart data - daily sales for the period including both
        $chartLabels = [];
        $chartValues = [];
        $current = $startDate->copy();
        while ($current <= $endDate) {
            $chartLabels[] = $current->format('M d');

            $dayProductSales = Bill::where('company_id', $companyId)
                ->whereDate('bill_date', $current)
                ->where('status', '!=', 'cancelled')
                ->sum('total_amount');

            $dayServiceSales = Job::where('company_id', $companyId)
                ->whereDate('bill_date', $current)
                ->where('status', '!=', 'cancelled')
                ->sum('total_amount');

            $chartValues[] = $dayProductSales + $dayServiceSales;
            $current->addDay();
        }

        $chartData = [
            'labels' => $chartLabels,
            'values' => $chartValues,
        ];

        // Paginate the combined collection
        $perPage = 20;
        $currentPage = request()->input('page', 1);
        $paginatedSales = new \Illuminate\Pagination\LengthAwarePaginator(
            $allSales->forPage($currentPage, $perPage),
            $allSales->count(),
            $perPage,
            $currentPage,
            ['path' => request()->url(), 'query' => request()->query()]
        );

        // FIX: Pass both $bills (for the view) and $paginatedSales (for pagination)
        return view('reports.sales', compact('paginatedSales', 'bills', 'summary', 'chartData', 'startDate', 'endDate'));
    }

    public function purchases(Request $request)
    {
        $companyId = Auth::user()->company_id;
        [$startDate, $endDate] = $this->getDateRange($request);

        $purchases = Purchase::where('company_id', $companyId)
            ->whereBetween('purchase_date', [$startDate, $endDate])
            ->with('items')
            ->latest('purchase_date')
            ->paginate(20);

        $totalPurchases = Purchase::where('company_id', $companyId)
            ->whereBetween('purchase_date', [$startDate, $endDate])
            ->sum('total_amount');

        $totalTax = Purchase::where('company_id', $companyId)
            ->whereBetween('purchase_date', [$startDate, $endDate])
            ->sum('tax_amount');

        $totalCount = Purchase::where('company_id', $companyId)
            ->whereBetween('purchase_date', [$startDate, $endDate])
            ->count();

        $summary = [
            'total_purchases' => $totalPurchases,
            'total_count' => $totalCount,
            'total_tax' => $totalTax,
            'avg_purchase_value' => $totalCount > 0 ? $totalPurchases / $totalCount : 0,
        ];

        // Chart data - daily purchases for the period
        $chartLabels = [];
        $chartValues = [];
        $current = $startDate->copy();
        while ($current <= $endDate) {
            $chartLabels[] = $current->format('M d');
            $chartValues[] = Purchase::where('company_id', $companyId)
                ->whereDate('purchase_date', $current)
                ->sum('total_amount');
            $current->addDay();
        }

        $chartData = [
            'labels' => $chartLabels,
            'values' => $chartValues,
        ];

        return view('reports.purchases', compact('purchases', 'summary', 'chartData', 'startDate', 'endDate'));
    }

    public function purchasesExcel(Request $request)
    {
        $companyId = Auth::user()->company_id;
        [$startDate, $endDate] = $this->getDateRange($request);

        $purchases = Purchase::where('company_id', $companyId)
            ->whereBetween('purchase_date', [$startDate, $endDate])
            ->latest('purchase_date')
            ->get();

        $csvData = "Purchase #,Date,Supplier,Subtotal,Tax,Total,Status\n";
        foreach ($purchases as $purchase) {
            $csvData .= "{$purchase->purchase_number},{$purchase->purchase_date->toDateString()},\"" . str_replace('"', '""', $purchase->supplier_name) . "\",{$purchase->subtotal},{$purchase->tax_amount},{$purchase->total_amount},{$purchase->payment_status}\n";
        }

        return response($csvData)
            ->header('Content-Type', 'text/csv')
            ->header('Content-Disposition', 'attachment; filename="purchases_report_' . $startDate->toDateString() . '_to_' . $endDate->toDateString() . '.csv"');
    }

    public function purchasesPdf(Request $request)
    {
        $companyId = Auth::user()->company_id;
        [$startDate, $endDate] = $this->getDateRange($request);
        $company = Auth::user()->company;

        $purchases = Purchase::where('company_id', $companyId)
            ->whereBetween('purchase_date', [$startDate, $endDate])
            ->latest('purchase_date')
            ->get();

        $summary = [
            'total_purchases' => $purchases->sum('total_amount'),
            'total_count' => $purchases->count(),
            'total_tax' => $purchases->sum('tax_amount'),
            'total_discount' => $purchases->sum('discount_amount'),
        ];

        $pdf = Pdf::loadView('pdf.purchases-report', compact('company', 'purchases', 'summary', 'startDate', 'endDate'));
        $pdf->setPaper('A4', 'landscape');
        return $pdf->download('purchases-report-' . $startDate->toDateString() . '.pdf');
    }

    public function inventory(Request $request)
    {
        $companyId = auth()->user()->company_id;

        $query = Product::where('company_id', $companyId)->with('category');

        // Apply filters
        if ($request->category_id) {
            $query->where('category_id', $request->category_id);
        }

        if ($request->stock_status) {
            if ($request->stock_status === 'out_of_stock') {
                $query->where('stock_quantity', '<=', 0);
            } elseif ($request->stock_status === 'low_stock') {
                $query->whereColumn('stock_quantity', '<=', 'min_stock_level')->where('stock_quantity', '>', 0);
            } elseif ($request->stock_status === 'in_stock') {
                $query->whereColumn('stock_quantity', '>', 'min_stock_level');
            }
        }

        $products = $query->paginate(20);

        // Get all products for summary calculations
        $allProducts = Product::where('company_id', $companyId)->get();

        $summary = [
            'total_products' => $allProducts->count(),
            'total_value' => $allProducts->sum(fn($p) => $p->stock_quantity * $p->purchase_price),
            'low_stock' => $allProducts->filter(fn($p) => $p->stock_quantity > 0 && $p->stock_quantity <= $p->min_stock_level)->count(),
            'out_of_stock' => $allProducts->filter(fn($p) => $p->stock_quantity <= 0)->count(),
            'in_stock' => $allProducts->filter(fn($p) => $p->stock_quantity > $p->min_stock_level)->count(),
        ];

        // Categories for filter
        $categories = \App\Models\ProductCategory::where('company_id', $companyId)->get();

        // Category chart data
        $categoryChartLabels = [];
        $categoryChartValues = [];
        $categoryData = $allProducts->groupBy(fn($p) => $p->category->name ?? 'Uncategorized');
        foreach ($categoryData as $categoryName => $products_in_cat) {
            $categoryChartLabels[] = $categoryName;
            $categoryChartValues[] = $products_in_cat->sum(fn($p) => $p->stock_quantity * $p->purchase_price);
        }

        $categoryChartData = [
            'labels' => $categoryChartLabels,
            'values' => $categoryChartValues,
        ];

        return view('reports.inventory', compact('products', 'summary', 'categories', 'categoryChartData'));
    }

    public function expenses(Request $request)
    {
        $companyId = auth()->user()->company_id;
        [$startDate, $endDate] = $this->getDateRange($request);

        $query = Expense::where('company_id', $companyId)
            ->whereBetween('expense_date', [$startDate, $endDate]);

        if ($request->category) {
            $query->where('category', $request->category);
        }

        $expenses = $query->latest('expense_date')->paginate(20);

        // Category breakdown
        $categoryData = Expense::where('company_id', $companyId)
            ->whereBetween('expense_date', [$startDate, $endDate])
            ->select('category', DB::raw('SUM(amount) as total'))
            ->groupBy('category')
            ->orderByDesc('total')
            ->get();

        $totalExpenses = $categoryData->sum('total');
        $totalEntries = Expense::where('company_id', $companyId)
            ->whereBetween('expense_date', [$startDate, $endDate])
            ->count();

        // Category breakdown with percentages for the view
        $categoryBreakdown = [];
        foreach ($categoryData as $cat) {
            $categoryBreakdown[$cat->category] = [
                'amount' => $cat->total,
                'percentage' => $totalExpenses > 0 ? ($cat->total / $totalExpenses) * 100 : 0,
            ];
        }

        $summary = [
            'total_expenses' => $totalExpenses,
            'total_entries' => $totalEntries,
            'avg_expense' => $totalEntries > 0 ? $totalExpenses / $totalEntries : 0,
            'top_category' => $categoryData->first()->category ?? 'N/A',
        ];

        // Get distinct categories for filter
        $expenseCategories = Expense::where('company_id', $companyId)
            ->distinct()
            ->pluck('category')
            ->filter()
            ->values();

        // Trend chart data - daily
        $trendLabels = [];
        $trendValues = [];
        $current = $startDate->copy();
        while ($current <= $endDate) {
            $trendLabels[] = $current->format('M d');
            $trendValues[] = Expense::where('company_id', $companyId)
                ->whereDate('expense_date', $current)
                ->sum('amount');
            $current->addDay();
        }

        $trendChartData = [
            'labels' => $trendLabels,
            'values' => $trendValues,
        ];

        $categoryChartData = [
            'labels' => $categoryData->pluck('category')->toArray(),
            'values' => $categoryData->pluck('total')->toArray(),
        ];

        return view('reports.expenses', compact(
            'expenses',
            'categoryBreakdown',
            'summary',
            'startDate',
            'endDate',
            'expenseCategories',
            'trendChartData',
            'categoryChartData'
        ));
    }

    public function salesRegister(Request $request)
    {
        $companyId = auth()->user()->company_id;
        $fromDate = $request->from_date ? Carbon::parse($request->from_date) : Carbon::now()->startOfMonth();
        $toDate = $request->to_date ? Carbon::parse($request->to_date) : Carbon::now()->endOfMonth();

        // UPDATED: Get both Bills and Jobs
        $bills = Bill::where('company_id', $companyId)
            ->whereBetween('bill_date', [$fromDate, $toDate])
            ->where('status', '!=', 'cancelled')
            ->with('items')
            ->orderBy('bill_date')
            ->orderBy('bill_number')
            ->get()
            ->map(function ($bill) {
                $bill->register_type = 'Product';
                $bill->reference_number = $bill->bill_number;
                $bill->party_name = $bill->customer_name;
                $bill->party_pan = $bill->customer_pan ?? '';
                $bill->sale_date = $bill->bill_date;
                $bill->taxable_amount = $bill->subtotal;
                $bill->tax_amount = $bill->tax_amount;
                $bill->total_amount = $bill->total_amount;
                $bill->payment_status = $bill->payment_status;
                return $bill;
            });

        $jobs = Job::where('company_id', $companyId)
            ->whereBetween('bill_date', [$fromDate, $toDate])
            ->where('status', '!=', 'cancelled')
            ->with(['items', 'customItems'])
            ->orderBy('bill_date')
            ->orderBy('bill_number')
            ->get()
            ->map(function ($job) {
                $job->register_type = 'Service';
                $job->reference_number = $job->bill_number;
                $job->party_name = $job->customer_name;
                $job->party_pan = $job->customer_vat ?? '';
                $job->sale_date = $job->bill_date;
                $job->taxable_amount = $job->subtotal;
                $job->tax_amount = $job->tax_amount;
                $job->total_amount = $job->total_amount;
                $job->payment_status = $job->payment_status;
                return $job;
            });

        // Combine and sort
        $allSales = $bills->concat($jobs)->sortBy('sale_date');

        return view('reports.sales-register', compact('allSales', 'fromDate', 'toDate'));
    }

    public function salesRegisterExcel(Request $request)
    {
        $companyId = Auth::user()->company_id;
        $company = Auth::user()->company;
        $fromDate = $request->from_date ? Carbon::parse($request->from_date) : Carbon::now()->startOfMonth();
        $toDate = $request->to_date ? Carbon::parse($request->to_date) : Carbon::now()->endOfMonth();

        // UPDATED: Get both Bills and Jobs
        $bills = Bill::where('company_id', $companyId)
            ->whereBetween('bill_date', [$fromDate, $toDate])
            ->where('status', '!=', 'cancelled')
            ->with('items')
            ->orderBy('bill_date')
            ->orderBy('bill_number')
            ->get()
            ->map(function ($bill) {
                return [
                    'type' => 'Product',
                    'date' => $bill->bill_date,
                    'reference' => $bill->bill_number,
                    'party' => $bill->customer_name,
                    'pan' => $bill->customer_pan ?? '',
                    'taxable' => $bill->subtotal,
                    'tax' => $bill->tax_amount,
                    'total' => $bill->total_amount,
                    'status' => $bill->payment_status,
                ];
            });

        $jobs = Job::where('company_id', $companyId)
            ->whereBetween('bill_date', [$fromDate, $toDate])
            ->where('status', '!=', 'cancelled')
            ->with(['items', 'customItems'])
            ->orderBy('bill_date')
            ->orderBy('bill_number')
            ->get()
            ->map(function ($job) {
                return [
                    'type' => 'Service',
                    'date' => $job->bill_date,
                    'reference' => $job->bill_number,
                    'party' => $job->customer_name,
                    'pan' => $job->customer_vat ?? '',
                    'taxable' => $job->subtotal,
                    'tax' => $job->tax_amount,
                    'total' => $job->total_amount,
                    'status' => $job->payment_status,
                ];
            });

        $allSales = $bills->concat($jobs)->sortBy('date');

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Sales Register');

        // Header
        $sheet->setCellValue('A1', $company->name ?? 'Company');
        $sheet->mergeCells('A1:K1');
        $this->styleExcelHeader($sheet, 'A1:K1');

        $sheet->setCellValue('A2', 'IRD Sales Register (Products & Services)');
        $sheet->mergeCells('A2:K2');
        $sheet->getStyle('A2:K2')->applyFromArray([
            'font' => ['bold' => true, 'size' => 12],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);

        $sheet->setCellValue('A3', 'Period: ' . $fromDate->toDateString() . ' to ' . $toDate->toDateString());
        $sheet->mergeCells('A3:K3');
        $sheet->getStyle('A3')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        // Table Headers
        $headers = ['S.N.', 'Type', 'Date (AD)', 'Date (BS)', 'Invoice No.', 'Customer Name', 'PAN No.', 'Taxable Amount', 'Tax Amount', 'Total Amount', 'Payment Status'];
        $col = 'A';
        foreach ($headers as $header) {
            $sheet->setCellValue($col . '5', $header);
            $col++;
        }
        $this->styleExcelTableHeader($sheet, 'A5:K5');

        $row = 6;
        $sn = 1;
        foreach ($allSales as $sale) {
            $sheet->setCellValue('A' . $row, $sn++);
            $sheet->setCellValue('B' . $row, $sale['type']);
            $sheet->setCellValue('C' . $row, $sale['date']->toDateString());
            $sheet->setCellValue('D' . $row, nepali_date($sale['date']));
            $sheet->setCellValue('E' . $row, $sale['reference']);
            $sheet->setCellValue('F' . $row, $sale['party']);
            $sheet->setCellValue('G' . $row, $sale['pan']);
            $sheet->setCellValue('H' . $row, $sale['taxable']);
            $sheet->setCellValue('I' . $row, $sale['tax']);
            $sheet->setCellValue('J' . $row, $sale['total']);
            $sheet->setCellValue('K' . $row, ucfirst($sale['status']));
            $row++;
        }

        // Totals
        $sheet->setCellValue('A' . $row, 'TOTAL');
        $sheet->setCellValue('H' . $row, $allSales->sum('taxable'));
        $sheet->setCellValue('I' . $row, $allSales->sum('tax'));
        $sheet->setCellValue('J' . $row, $allSales->sum('total'));
        $sheet->getStyle('A' . $row . ':K' . $row)->getFont()->setBold(true);

        $this->autoSizeColumns($sheet, 'A', 'K');
        $sheet->getStyle('H6:J' . $row)->getNumberFormat()->setFormatCode('#,##0.00');

        return $this->downloadExcel($spreadsheet, 'sales-register-' . $fromDate->toDateString());
    }

    public function dailySales(Request $request)
    {
        $companyId = auth()->user()->company_id;
        $fromDate = $request->from_date ? Carbon::parse($request->from_date) : Carbon::now()->startOfMonth();
        $toDate = $request->to_date ? Carbon::parse($request->to_date) : Carbon::now()->endOfMonth();

        // Build daily summary using a single combined approach
        $dailySummary = collect();

        // Get all dates that have any sales data
        $billDates = Bill::where('company_id', $companyId)
            ->whereBetween('bill_date', [$fromDate, $toDate])
            ->where('status', '!=', 'cancelled')
            ->select('bill_date')
            ->distinct()
            ->pluck('bill_date')
            ->toArray();

        $jobDates = Job::where('company_id', $companyId)
            ->whereBetween('bill_date', [$fromDate, $toDate])
            ->where('status', '!=', 'cancelled')
            ->select('bill_date')
            ->distinct()
            ->pluck('bill_date')
            ->toArray();

        $allDates = array_unique(array_merge($billDates, $jobDates));
        sort($allDates);

        if (empty($allDates)) {
            return view('reports.daily-sales', compact('dailySummary', 'fromDate', 'toDate'));
        }

        foreach ($allDates as $date) {
            // Get Bill data for this date
            $billData = Bill::where('company_id', $companyId)
                ->whereDate('bill_date', $date)
                ->where('status', '!=', 'cancelled')
                ->select(
                    DB::raw('COUNT(*) as bill_count'),
                    DB::raw('COALESCE(SUM(subtotal), 0) as bill_taxable'),
                    DB::raw('COALESCE(SUM(tax_amount), 0) as bill_tax'),
                    DB::raw('COALESCE(SUM(total_amount), 0) as bill_amount'),
                    DB::raw('COALESCE(SUM(CASE WHEN payment_status = "paid" THEN total_amount ELSE 0 END), 0) as bill_collected'),
                    DB::raw('COALESCE(SUM(CASE WHEN payment_status != "paid" THEN total_amount ELSE 0 END), 0) as bill_outstanding')
                )
                ->first();

            // Get Job data for this date
            $jobData = Job::where('company_id', $companyId)
                ->whereDate('bill_date', $date)
                ->where('status', '!=', 'cancelled')
                ->select(
                    DB::raw('COUNT(*) as job_count'),
                    DB::raw('COALESCE(SUM(subtotal), 0) as job_taxable'),
                    DB::raw('COALESCE(SUM(tax_amount), 0) as job_tax'),
                    DB::raw('COALESCE(SUM(total_amount), 0) as job_amount'),
                    DB::raw('COALESCE(SUM(CASE WHEN payment_status = "paid" THEN total_amount ELSE 0 END), 0) as job_collected'),
                    DB::raw('COALESCE(SUM(CASE WHEN payment_status != "paid" THEN total_amount ELSE 0 END), 0) as job_outstanding')
                )
                ->first();

            // Get Bill Items COUNT (unique products, not quantity)
            $billItemsCount = DB::table('bill_items')
                ->join('bills', 'bill_items.bill_id', '=', 'bills.id')
                ->where('bills.company_id', $companyId)
                ->whereDate('bills.bill_date', $date)
                ->where('bills.status', '!=', 'cancelled')
                ->select(DB::raw('COUNT(bill_items.id) as items_count'))
                ->first();

            // Get Job Items COUNT (unique products, not quantity)
            $jobItemsCount = DB::table('job_items')
                ->join('jobs', 'job_items.job_id', '=', 'jobs.id')
                ->where('jobs.company_id', $companyId)
                ->whereDate('jobs.bill_date', $date)
                ->where('jobs.status', '!=', 'cancelled')
                ->select(DB::raw('COUNT(job_items.id) as items_count'))
                ->first();

            // Get Custom Job Items COUNT (unique products, not quantity)
            $customItemsCount = DB::table('custom_job_items')
                ->join('jobs', 'custom_job_items.job_id', '=', 'jobs.id')
                ->where('jobs.company_id', $companyId)
                ->whereDate('jobs.bill_date', $date)
                ->where('jobs.status', '!=', 'cancelled')
                ->select(DB::raw('COUNT(custom_job_items.id) as items_count'))
                ->first();

            // Extract values
            $billCount = $billData ? (int) $billData->bill_count : 0;
            $jobCount = $jobData ? (int) $jobData->job_count : 0;
            $billAmount = $billData ? (float) $billData->bill_amount : 0;
            $jobAmount = $jobData ? (float) $jobData->job_amount : 0;
            $billTax = $billData ? (float) $billData->bill_tax : 0;
            $jobTax = $jobData ? (float) $jobData->job_tax : 0;
            $billCollected = $billData ? (float) $billData->bill_collected : 0;
            $jobCollected = $jobData ? (float) $jobData->job_collected : 0;
            $billOutstanding = $billData ? (float) $billData->bill_outstanding : 0;
            $jobOutstanding = $jobData ? (float) $jobData->job_outstanding : 0;

            // Use COUNT(id) instead of SUM(quantity) to count unique products
            $billRegularItems = $billItemsCount ? (int) $billItemsCount->items_count : 0;
            $jobRegularItems = $jobItemsCount ? (int) $jobItemsCount->items_count : 0;
            $customItems = $customItemsCount ? (int) $customItemsCount->items_count : 0;

            $regularItemsTotal = $billRegularItems + $jobRegularItems;
            $totalItems = $regularItemsTotal + $customItems;
            $totalAmount = $billAmount + $jobAmount;
            $totalTax = $billTax + $jobTax;
            $totalCollected = $billCollected + $jobCollected;
            $totalOutstanding = $billOutstanding + $jobOutstanding;

            // Only add if there is data
            if ($billCount > 0 || $jobCount > 0 || $totalItems > 0 || $totalAmount > 0) {
                $dailySummary->push((object)[
                    'bill_date' => $date,
                    'bill_count' => $billCount,
                    'job_count' => $jobCount,
                    'total_bills' => $billCount + $jobCount,
                    'bill_regular_items' => $billRegularItems,
                    'job_regular_items' => $jobRegularItems,
                    'regular_items_total' => $regularItemsTotal,
                    'custom_items_total' => $customItems,
                    'total_items' => $totalItems,
                    'bill_amount' => $billAmount,
                    'job_amount' => $jobAmount,
                    'total_amount' => $totalAmount,
                    'bill_tax' => $billTax,
                    'job_tax' => $jobTax,
                    'total_tax' => $totalTax,
                    'bill_taxable' => $billData ? (float) $billData->bill_taxable : 0,
                    'job_taxable' => $jobData ? (float) $jobData->job_taxable : 0,
                    'total_taxable' => ($billData ? (float) $billData->bill_taxable : 0) + ($jobData ? (float) $jobData->job_taxable : 0),
                    'bill_collected' => $billCollected,
                    'job_collected' => $jobCollected,
                    'total_collected' => $totalCollected,
                    'bill_outstanding' => $billOutstanding,
                    'job_outstanding' => $jobOutstanding,
                    'total_outstanding' => $totalOutstanding,
                ]);
            }
        }

        return view('reports.daily-sales', compact('dailySummary', 'fromDate', 'toDate'));
    }
    public function dailySalesExcel(Request $request)
    {
        $companyId = Auth::user()->company_id;
        $company = Auth::user()->company;
        $fromDate = $request->from_date ? Carbon::parse($request->from_date) : Carbon::now()->startOfMonth();
        $toDate = $request->to_date ? Carbon::parse($request->to_date) : Carbon::now()->endOfMonth();

        // Get all dates that have any sales data
        $billDates = Bill::where('company_id', $companyId)
            ->whereBetween('bill_date', [$fromDate, $toDate])
            ->where('status', '!=', 'cancelled')
            ->select('bill_date')
            ->distinct()
            ->pluck('bill_date')
            ->toArray();

        $jobDates = Job::where('company_id', $companyId)
            ->whereBetween('bill_date', [$fromDate, $toDate])
            ->where('status', '!=', 'cancelled')
            ->select('bill_date')
            ->distinct()
            ->pluck('bill_date')
            ->toArray();

        $allDates = array_unique(array_merge($billDates, $jobDates));
        sort($allDates);

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Daily Sales Summary');

        // Header
        $sheet->setCellValue('A1', $company->name ?? 'Company');
        $sheet->mergeCells('A1:P1');
        $this->styleExcelHeader($sheet, 'A1:P1');

        $sheet->setCellValue('A2', 'Daily Sales Summary');
        $sheet->mergeCells('A2:P2');
        $sheet->getStyle('A2:P2')->applyFromArray([
            'font' => ['bold' => true, 'size' => 12],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);

        $sheet->setCellValue('A3', 'Period: ' . $fromDate->toDateString() . ' to ' . $toDate->toDateString());
        $sheet->mergeCells('A3:P3');
        $sheet->getStyle('A3')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        // Headers
        $headers = [
            'S.N.',
            'Date (AD)',
            'Date (BS)',
            'Day',
            'Main Bills',
            'Job Bills',
            'Total Bills',
            'Main Regular',
            'Job Regular',
            'Regular Total',
            '+ Custom',
            'Total Items',
            'Amount',
            'Tax',
            'Collected',
            'Outstanding'
        ];
        $col = 'A';
        foreach ($headers as $header) {
            $sheet->setCellValue($col . '5', $header);
            $col++;
        }
        $this->styleExcelTableHeader($sheet, 'A5:P5');

        $row = 6;
        $sn = 1;
        $hasData = false;

        if (empty($allDates)) {
            $sheet->setCellValue('A' . $row, 'No data found for this period');
            $sheet->mergeCells('A' . $row . ':P' . $row);
            $sheet->getStyle('A' . $row . ':P' . $row)->applyFromArray([
                'font' => ['bold' => true],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            ]);
            return $this->downloadExcel($spreadsheet, 'daily-sales-summary-' . $fromDate->toDateString());
        }

        foreach ($allDates as $date) {
            // Get Bill data for this date
            $billData = Bill::where('company_id', $companyId)
                ->whereDate('bill_date', $date)
                ->where('status', '!=', 'cancelled')
                ->select(
                    DB::raw('COUNT(*) as bill_count'),
                    DB::raw('COALESCE(SUM(subtotal), 0) as bill_taxable'),
                    DB::raw('COALESCE(SUM(tax_amount), 0) as bill_tax'),
                    DB::raw('COALESCE(SUM(total_amount), 0) as bill_amount'),
                    DB::raw('COALESCE(SUM(CASE WHEN payment_status = "paid" THEN total_amount ELSE 0 END), 0) as bill_collected'),
                    DB::raw('COALESCE(SUM(CASE WHEN payment_status != "paid" THEN total_amount ELSE 0 END), 0) as bill_outstanding')
                )
                ->first();

            // Get Job data for this date
            $jobData = Job::where('company_id', $companyId)
                ->whereDate('bill_date', $date)
                ->where('status', '!=', 'cancelled')
                ->select(
                    DB::raw('COUNT(*) as job_count'),
                    DB::raw('COALESCE(SUM(subtotal), 0) as job_taxable'),
                    DB::raw('COALESCE(SUM(tax_amount), 0) as job_tax'),
                    DB::raw('COALESCE(SUM(total_amount), 0) as job_amount'),
                    DB::raw('COALESCE(SUM(CASE WHEN payment_status = "paid" THEN total_amount ELSE 0 END), 0) as job_collected'),
                    DB::raw('COALESCE(SUM(CASE WHEN payment_status != "paid" THEN total_amount ELSE 0 END), 0) as job_outstanding')
                )
                ->first();

            // Get Bill Items COUNT (unique products, not quantity)
            $billItemsCount = DB::table('bill_items')
                ->join('bills', 'bill_items.bill_id', '=', 'bills.id')
                ->where('bills.company_id', $companyId)
                ->whereDate('bills.bill_date', $date)
                ->where('bills.status', '!=', 'cancelled')
                ->select(DB::raw('COALESCE(COUNT(bill_items.id), 0) as items_count'))
                ->first();

            // Get Job Items COUNT (unique products, not quantity)
            $jobItemsCount = DB::table('job_items')
                ->join('jobs', 'job_items.job_id', '=', 'jobs.id')
                ->where('jobs.company_id', $companyId)
                ->whereDate('jobs.bill_date', $date)
                ->where('jobs.status', '!=', 'cancelled')
                ->select(DB::raw('COALESCE(COUNT(job_items.id), 0) as items_count'))
                ->first();

            // Get Custom Job Items COUNT (unique products, not quantity)
            $customItemsCount = DB::table('custom_job_items')
                ->join('jobs', 'custom_job_items.job_id', '=', 'jobs.id')
                ->where('jobs.company_id', $companyId)
                ->whereDate('jobs.bill_date', $date)
                ->where('jobs.status', '!=', 'cancelled')
                ->select(DB::raw('COALESCE(COUNT(custom_job_items.id), 0) as items_count'))
                ->first();

            // Extract values
            $billCount = $billData ? (int) $billData->bill_count : 0;
            $jobCount = $jobData ? (int) $jobData->job_count : 0;
            $billAmount = $billData ? (float) $billData->bill_amount : 0;
            $jobAmount = $jobData ? (float) $jobData->job_amount : 0;
            $billTax = $billData ? (float) $billData->bill_tax : 0;
            $jobTax = $jobData ? (float) $jobData->job_tax : 0;
            $billCollected = $billData ? (float) $billData->bill_collected : 0;
            $jobCollected = $jobData ? (float) $jobData->job_collected : 0;
            $billOutstanding = $billData ? (float) $billData->bill_outstanding : 0;
            $jobOutstanding = $jobData ? (float) $jobData->job_outstanding : 0;

            $billRegularItems = $billItemsCount ? (int) $billItemsCount->items_count : 0;
            $jobRegularItems = $jobItemsCount ? (int) $jobItemsCount->items_count : 0;
            $customItems = $customItemsCount ? (int) $customItemsCount->items_count : 0;

            $regularItemsTotal = $billRegularItems + $jobRegularItems;
            $totalItems = $regularItemsTotal + $customItems;
            $totalAmount = $billAmount + $jobAmount;
            $totalTax = $billTax + $jobTax;
            $totalCollected = $billCollected + $jobCollected;
            $totalOutstanding = $billOutstanding + $jobOutstanding;

            // Skip if no data
            if ($billCount == 0 && $jobCount == 0 && $totalItems == 0 && $totalAmount == 0) {
                continue;
            }

            $hasData = true;
            $dateObj = Carbon::parse($date);

            $sheet->setCellValue('A' . $row, $sn++);
            $sheet->setCellValue('B' . $row, $dateObj->toDateString());
            $sheet->setCellValue('C' . $row, nepali_date($dateObj));
            $sheet->setCellValue('D' . $row, $dateObj->format('l'));
            $sheet->setCellValue('E' . $row, $billCount);
            $sheet->setCellValue('F' . $row, $jobCount);
            $sheet->setCellValue('G' . $row, $billCount + $jobCount);
            $sheet->setCellValue('H' . $row, $billRegularItems);
            $sheet->setCellValue('I' . $row, $jobRegularItems);
            $sheet->setCellValue('J' . $row, $regularItemsTotal);
            $sheet->setCellValue('K' . $row, $customItems);
            $sheet->setCellValue('L' . $row, $totalItems);
            $sheet->setCellValue('M' . $row, $totalAmount);
            $sheet->setCellValue('N' . $row, $totalTax);
            $sheet->setCellValue('O' . $row, $totalCollected);
            $sheet->setCellValue('P' . $row, $totalOutstanding);
            $row++;
        }

        if (!$hasData) {
            $sheet->setCellValue('A' . $row, 'No data found for this period');
            $sheet->mergeCells('A' . $row . ':P' . $row);
            $sheet->getStyle('A' . $row . ':P' . $row)->applyFromArray([
                'font' => ['bold' => true],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            ]);
        } else {
            // Totals row
            $sheet->setCellValue('A' . $row, 'TOTAL');
            $sheet->setCellValue('E' . $row, '=SUM(E6:E' . ($row - 1) . ')');
            $sheet->setCellValue('F' . $row, '=SUM(F6:F' . ($row - 1) . ')');
            $sheet->setCellValue('G' . $row, '=SUM(G6:G' . ($row - 1) . ')');
            $sheet->setCellValue('H' . $row, '=SUM(H6:H' . ($row - 1) . ')');
            $sheet->setCellValue('I' . $row, '=SUM(I6:I' . ($row - 1) . ')');
            $sheet->setCellValue('J' . $row, '=SUM(J6:J' . ($row - 1) . ')');
            $sheet->setCellValue('K' . $row, '=SUM(K6:K' . ($row - 1) . ')');
            $sheet->setCellValue('L' . $row, '=SUM(L6:L' . ($row - 1) . ')');
            $sheet->setCellValue('M' . $row, '=SUM(M6:M' . ($row - 1) . ')');
            $sheet->setCellValue('N' . $row, '=SUM(N6:N' . ($row - 1) . ')');
            $sheet->setCellValue('O' . $row, '=SUM(O6:O' . ($row - 1) . ')');
            $sheet->setCellValue('P' . $row, '=SUM(P6:P' . ($row - 1) . ')');
            $sheet->getStyle('A' . $row . ':P' . $row)->getFont()->setBold(true);
        }

        $this->autoSizeColumns($sheet, 'A', 'P');
        $sheet->getStyle('M6:P' . $row)->getNumberFormat()->setFormatCode('#,##0.00');

        return $this->downloadExcel($spreadsheet, 'daily-sales-summary-' . $fromDate->toDateString());
    }

    public function profitLoss(Request $request)
    {
        $companyId = auth()->user()->company_id;
        [$startDate, $endDate] = $this->getDateRange($request);

        // UPDATED: Sales Revenue from both Bills and Jobs
        $productSalesRevenue = Bill::where('company_id', $companyId)
            ->whereBetween('bill_date', [$startDate, $endDate])
            ->where('status', '!=', 'cancelled')
            ->sum('subtotal');

        $serviceSalesRevenue = Job::where('company_id', $companyId)
            ->whereBetween('bill_date', [$startDate, $endDate])
            ->where('status', '!=', 'cancelled')
            ->sum('subtotal');

        $salesRevenue = $productSalesRevenue + $serviceSalesRevenue;

        // UPDATED: Tax collected from both
        $productTaxCollected = Bill::where('company_id', $companyId)
            ->whereBetween('bill_date', [$startDate, $endDate])
            ->where('status', '!=', 'cancelled')
            ->sum('tax_amount');

        $serviceTaxCollected = Job::where('company_id', $companyId)
            ->whereBetween('bill_date', [$startDate, $endDate])
            ->where('status', '!=', 'cancelled')
            ->sum('tax_amount');

        $taxCollected = $productTaxCollected + $serviceTaxCollected;

        // UPDATED: Discounts from both
        $productDiscounts = Bill::where('company_id', $companyId)
            ->whereBetween('bill_date', [$startDate, $endDate])
            ->where('status', '!=', 'cancelled')
            ->sum('discount_amount');

        $serviceDiscounts = Job::where('company_id', $companyId)
            ->whereBetween('bill_date', [$startDate, $endDate])
            ->where('status', '!=', 'cancelled')
            ->sum('discount_amount');

        $discounts = $productDiscounts + $serviceDiscounts;

        $totalRevenue = $salesRevenue + $taxCollected - $discounts;

        // Cost of Goods Sold (from purchases)
        $cogs = Purchase::where('company_id', $companyId)
            ->whereBetween('purchase_date', [$startDate, $endDate])
            ->sum('total_amount');

        // Gross Profit
        $grossProfit = $salesRevenue - $cogs;

        // Expense breakdown by category
        $expenseBreakdown = Expense::where('company_id', $companyId)
            ->whereBetween('expense_date', [$startDate, $endDate])
            ->select('category', DB::raw('SUM(amount) as total'))
            ->groupBy('category')
            ->orderByDesc('total')
            ->get();

        $operatingExpenses = $expenseBreakdown->sum('total');
        $totalExpenses = $cogs + $operatingExpenses; // This is the variable we need

        // Net Profit
        $netProfit = $grossProfit - $operatingExpenses;

        // Calculate margins
        $grossMargin = $salesRevenue > 0 ? ($grossProfit / $salesRevenue) * 100 : 0;
        $netMargin = $totalRevenue > 0 ? ($netProfit / $totalRevenue) * 100 : 0;
        $expenseRatio = $totalRevenue > 0 ? ($totalExpenses / $totalRevenue) * 100 : 0;

        $summary = [
            'total_revenue' => $totalRevenue,
            'total_expenses' => $totalExpenses,
            'gross_profit' => $grossProfit,
            'net_profit' => $netProfit,
            'gross_margin' => $grossMargin,
            'net_margin' => $netMargin,
            'expense_ratio' => $expenseRatio,
        ];

        $revenue = [
            'product_sales' => $productSalesRevenue,
            'service_sales' => $serviceSalesRevenue,
            'tax' => $taxCollected,
            'discounts' => $discounts,
            'other' => 0,
        ];

        $expenseCategories = [];
        foreach ($expenseBreakdown as $expense) {
            $expenseCategories[$expense->category] = $expense->total;
        }

        $expenses = [
            'cogs' => $cogs,
            'categories' => $expenseCategories,
        ];

        // UPDATED: Chart data for trend including both
        $chartLabels = [];
        $revenueData = [];
        $expenseData = [];
        $profitData = [];
        $current = $startDate->copy();
        while ($current <= $endDate) {
            $chartLabels[] = $current->format('M d');

            $dayProductRevenue = Bill::where('company_id', $companyId)
                ->whereDate('bill_date', $current)
                ->where('status', '!=', 'cancelled')
                ->sum('total_amount');

            $dayServiceRevenue = Job::where('company_id', $companyId)
                ->whereDate('bill_date', $current)
                ->where('status', '!=', 'cancelled')
                ->sum('total_amount');

            $dayRevenue = $dayProductRevenue + $dayServiceRevenue;
            $dayExpense = Expense::where('company_id', $companyId)
                ->whereDate('expense_date', $current)
                ->sum('amount');

            $revenueData[] = $dayRevenue;
            $expenseData[] = $dayExpense;
            $profitData[] = $dayRevenue - $dayExpense;
            $current->addDay();
        }

        $chartData = [
            'labels' => $chartLabels,
            'revenue' => $revenueData,
            'expenses' => $expenseData,
            'profit' => $profitData,
        ];

        $from_date = $startDate->toDateString();
        $to_date = $endDate->toDateString();

        // Create account-like objects for view compatibility
        $revenueAccounts = collect([
            (object)['name' => 'Product Sales Revenue', 'balance' => $productSalesRevenue],
            (object)['name' => 'Service Sales Revenue', 'balance' => $serviceSalesRevenue],
            (object)['name' => 'Tax Collected', 'balance' => $taxCollected],
        ])->filter(fn($a) => abs($a->balance) > 0.01);

        if ($discounts > 0) {
            $revenueAccounts->push((object)['name' => 'Less: Discounts', 'balance' => -$discounts]);
        }

        $expenseAccounts = collect([
            (object)['name' => 'Cost of Goods Sold', 'balance' => $cogs],
        ]);
        foreach ($expenseBreakdown as $expense) {
            $expenseAccounts->push((object)['name' => ucfirst($expense->category ?? 'Other'), 'balance' => $expense->total]);
        }
        $expenseAccounts = $expenseAccounts->filter(fn($a) => abs($a->balance) > 0.01);

        $totalRevenueCalc = $revenueAccounts->sum('balance');
        $totalExpensesCalc = $expenseAccounts->sum('balance');

        if ($request->pdf) {
            $company = auth()->user()->company;
            $data = compact(
                'company',
                'productSalesRevenue',
                'serviceSalesRevenue',
                'salesRevenue',
                'taxCollected',
                'discounts',
                'totalRevenue',
                'cogs',
                'grossProfit',
                'expenseBreakdown',
                'operatingExpenses',
                'netProfit',
                'startDate',
                'endDate'
            );
            $pdf = Pdf::loadView('pdf.profit-loss-report', $data);
            $pdf->setPaper('A4', 'portrait');
            return $pdf->download('profit-loss-report-' . $startDate->toDateString() . '.pdf');
        }

        // FIX: Pass BOTH $totalExpenses and $totalExpensesCalc to the view
        return view('reports.profit-loss', compact(
            'summary',
            'revenue',
            'expenses',
            'chartData',
            'startDate',
            'endDate',
            'from_date',
            'to_date',
            'revenueAccounts',
            'expenseAccounts',
            'totalRevenue',      // Required by view
            'totalRevenueCalc',
            'totalExpenses',     // Required by view (ADD THIS)
            'totalExpensesCalc'
        ));
    }

    public function customers(Request $request)
    {
        $companyId = auth()->user()->company_id;
        [$startDate, $endDate] = $this->getDateRange($request);

        // ✅ Get customers with Bills (Product Sales)
        $billCustomers = Bill::where('company_id', $companyId)
            ->whereBetween('bill_date', [$startDate, $endDate])
            ->where('status', '!=', 'cancelled')
            ->select(
                'customer_name',
                'customer_phone',
                'customer_email',
                DB::raw('COUNT(*) as total_orders'),
                DB::raw('SUM(total_amount) as total_spent'),
                DB::raw('AVG(total_amount) as avg_order'),
                DB::raw('SUM(CASE WHEN payment_status != "paid" THEN total_amount - COALESCE(paid_amount, 0) ELSE 0 END) as outstanding'),
                DB::raw('MAX(bill_date) as last_order'),
                DB::raw('"product" as source')
            )
            ->groupBy('customer_name', 'customer_phone', 'customer_email')
            ->get();

        // ✅ Get customers with Jobs (Service Sales)
        $jobCustomers = Job::where('company_id', $companyId)
            ->whereBetween('bill_date', [$startDate, $endDate])
            ->where('status', '!=', 'cancelled')
            ->select(
                'customer_name',
                DB::raw('NULL as customer_phone'),
                DB::raw('NULL as customer_email'),
                DB::raw('COUNT(*) as total_orders'),
                DB::raw('SUM(total_amount) as total_spent'),
                DB::raw('AVG(total_amount) as avg_order'),
                DB::raw('SUM(CASE WHEN payment_status != "paid" THEN total_amount - COALESCE(paid_amount, 0) ELSE 0 END) as outstanding'),
                DB::raw('MAX(bill_date) as last_order'),
                DB::raw('"service" as source')
            )
            ->groupBy('customer_name')
            ->get();

        // ✅ Merge both datasets
        $mergedCustomers = $billCustomers->concat($jobCustomers)
            ->groupBy('customer_name')
            ->map(function ($group) {
                $first = $group->first();
                $hasProduct = $group->contains('source', 'product');
                $hasService = $group->contains('source', 'service');

                return (object)[
                    'name' => $first->customer_name,
                    'customer_name' => $first->customer_name,
                    'phone' => $group->whereNotNull('customer_phone')->first()->customer_phone ?? '',
                    'customer_phone' => $group->whereNotNull('customer_phone')->first()->customer_phone ?? '',
                    'email' => $group->whereNotNull('customer_email')->first()->customer_email ?? '',
                    'customer_email' => $group->whereNotNull('customer_email')->first()->customer_email ?? '',
                    'total_orders' => $group->sum('total_orders'),
                    'total_spent' => $group->sum('total_spent'),
                    'avg_order' => $group->sum('total_orders') > 0 ? $group->sum('total_spent') / $group->sum('total_orders') : 0,
                    'outstanding' => $group->sum('outstanding'),
                    'last_order' => $group->max('last_order'),
                    'source' => ($hasProduct && $hasService) ? 'both' : ($hasService ? 'service' : 'product'),
                ];
            })
            ->values();

        // ✅ Paginate the merged collection
        $perPage = 20;
        $currentPage = request()->input('page', 1);
        $paginatedCustomers = new \Illuminate\Pagination\LengthAwarePaginator(
            $mergedCustomers->forPage($currentPage, $perPage),
            $mergedCustomers->count(),
            $perPage,
            $currentPage,
            ['path' => request()->url(), 'query' => request()->query()]
        );

        // ✅ For the view - use $customers variable name
        $customers = $paginatedCustomers;

        // Summary stats
        $totalCustomers = $mergedCustomers->count();
        $totalRevenue = $mergedCustomers->sum('total_spent');
        $totalOrders = $mergedCustomers->sum('total_orders');
        $totalOutstanding = $mergedCustomers->sum('outstanding');

        // Count new vs returning customers
        $customerOrderCounts = $mergedCustomers->groupBy('name')
            ->map(fn($group) => $group->sum('total_orders'));

        $newCustomers = $customerOrderCounts->filter(fn($count) => $count == 1)->count();
        $returningCustomers = $customerOrderCounts->filter(fn($count) => $count > 1)->count();

        $summary = [
            'total_customers' => $totalCustomers,
            'total_revenue' => $totalRevenue,
            'avg_order_value' => $totalOrders > 0 ? $totalRevenue / $totalOrders : 0,
            'total_outstanding' => $totalOutstanding,
            'new_customers' => $newCustomers,
            'returning_customers' => $returningCustomers,
        ];

        // Top customers for chart
        $topCustomersData = $mergedCustomers
            ->sortByDesc('total_spent')
            ->take(10)
            ->values();

        $topCustomersChart = [
            'labels' => $topCustomersData->pluck('name')->toArray(),
            'values' => $topCustomersData->pluck('total_spent')->toArray(),
        ];

        // ✅ Outstanding customers with pending_bills count
        $outstandingCustomers = $mergedCustomers
            ->filter(fn($c) => $c->outstanding > 0)
            ->sortByDesc('outstanding')
            ->take(10)
            ->values()
            ->map(function ($customer) use ($companyId, $startDate, $endDate) {
                // ✅ Count pending bills for this customer
                $billPending = Bill::where('company_id', $companyId)
                    ->where('customer_name', $customer->name)
                    ->whereBetween('bill_date', [$startDate, $endDate])
                    ->where('status', '!=', 'cancelled')
                    ->whereIn('payment_status', ['unpaid', 'partial'])
                    ->count();

                $jobPending = Job::where('company_id', $companyId)
                    ->where('customer_name', $customer->name)
                    ->whereBetween('bill_date', [$startDate, $endDate])
                    ->where('status', '!=', 'cancelled')
                    ->whereIn('payment_status', ['unpaid', 'partial'])
                    ->count();

                $customer->pending_bills = $billPending + $jobPending;
                $customer->customer_name = $customer->name;
                $customer->customer_phone = $customer->phone ?? '';
                $customer->oldest_due = $customer->last_order ?? now();

                return $customer;
            });

        return view('reports.customers', compact(
            'customers',
            'summary',
            'topCustomersChart',
            'outstandingCustomers',
            'startDate',
            'endDate'
        ));
    }

    public function tax(Request $request)
    {
        $companyId = auth()->user()->company_id;
        [$startDate, $endDate] = $this->getDateRange($request);

        // Output Tax from Bills (Product Sales)
        $billOutputTax = Bill::where('company_id', $companyId)
            ->whereBetween('bill_date', [$startDate, $endDate])
            ->where('status', '!=', 'cancelled')
            ->sum('tax_amount');

        // Output Tax from Jobs (Service Sales)
        $jobOutputTax = Job::where('company_id', $companyId)
            ->whereBetween('bill_date', [$startDate, $endDate])
            ->where('status', '!=', 'cancelled')
            ->sum('tax_amount');

        $outputTax = $billOutputTax + $jobOutputTax;

        // Input Tax (from purchases)
        $inputTax = Purchase::where('company_id', $companyId)
            ->whereBetween('purchase_date', [$startDate, $endDate])
            ->sum('tax_amount');

        // Net Tax Liability
        $netTax = $outputTax - $inputTax;

        // Taxable value (sales subtotal)
        $billTaxableValue = Bill::where('company_id', $companyId)
            ->whereBetween('bill_date', [$startDate, $endDate])
            ->where('status', '!=', 'cancelled')
            ->sum('subtotal');

        $jobTaxableValue = Job::where('company_id', $companyId)
            ->whereBetween('bill_date', [$startDate, $endDate])
            ->where('status', '!=', 'cancelled')
            ->sum('subtotal');

        $taxableValue = $billTaxableValue + $jobTaxableValue;

        $summary = [
            'output_tax' => $outputTax,
            'input_tax' => $inputTax,
            'net_tax' => $netTax,
            'taxable_value' => $taxableValue,
            'product_output_tax' => $billOutputTax,
            'service_output_tax' => $jobOutputTax,
        ];

        // Output tax breakdown by tax rate - using bill items + job items
        $billOutputTaxBreakdown = $this->getTaxBreakdown($companyId, 'bills', 'bill_items', 'bill_id', 'bill_date', $startDate, $endDate);
        $jobOutputTaxBreakdown = $this->getTaxBreakdown($companyId, 'jobs', 'job_items', 'job_id', 'bill_date', $startDate, $endDate);

        // Merge breakdowns
        $outputTaxBreakdown = [];
        foreach ($billOutputTaxBreakdown as $rate => $data) {
            $outputTaxBreakdown[$rate] = $data;
        }
        foreach ($jobOutputTaxBreakdown as $rate => $data) {
            if (isset($outputTaxBreakdown[$rate])) {
                $outputTaxBreakdown[$rate]['taxable'] += $data['taxable'];
                $outputTaxBreakdown[$rate]['cgst'] += $data['cgst'];
                $outputTaxBreakdown[$rate]['sgst'] += $data['sgst'];
                $outputTaxBreakdown[$rate]['total'] += $data['total'];
            } else {
                $outputTaxBreakdown[$rate] = $data;
            }
        }

        // Input tax breakdown by tax rate - using purchase items
        $inputTaxBreakdown = $this->getTaxBreakdown($companyId, 'purchases', 'purchase_items', 'purchase_id', 'purchase_date', $startDate, $endDate);

        // Monthly breakdown for chart
        $monthlyTax = [];
        $chartLabels = [];
        $chartOutput = [];
        $chartInput = [];
        $current = Carbon::parse($startDate)->startOfMonth();
        $end = Carbon::parse($endDate)->endOfMonth();

        while ($current <= $end) {
            $monthStart = $current->copy()->startOfMonth();
            $monthEnd = $current->copy()->endOfMonth();

            $billOutput = Bill::where('company_id', $companyId)
                ->whereBetween('bill_date', [$monthStart, $monthEnd])
                ->where('status', '!=', 'cancelled')
                ->sum('tax_amount');

            $jobOutput = Job::where('company_id', $companyId)
                ->whereBetween('bill_date', [$monthStart, $monthEnd])
                ->where('status', '!=', 'cancelled')
                ->sum('tax_amount');

            $output = $billOutput + $jobOutput;
            $input = Purchase::where('company_id', $companyId)
                ->whereBetween('purchase_date', [$monthStart, $monthEnd])
                ->sum('tax_amount');

            $monthlyTax[] = [
                'month' => $current->format('M Y'),
                'output' => $output,
                'input' => $input,
                'net' => $output - $input,
            ];

            $chartLabels[] = $current->format('M Y');
            $chartOutput[] = $output;
            $chartInput[] = $input;

            $current->addMonth();
        }

        $chartData = [
            'labels' => $chartLabels,
            'output' => $chartOutput,
            'input' => $chartInput,
        ];

        // HSN-wise summary from bill items + job items
        $billHsnSummary = DB::table('bill_items')
            ->join('bills', 'bill_items.bill_id', '=', 'bills.id')
            ->leftJoin('products', 'bill_items.product_id', '=', 'products.id')
            ->where('bills.company_id', $companyId)
            ->whereBetween('bills.bill_date', [$startDate, $endDate])
            ->where('bills.status', '!=', 'cancelled')
            ->select(
                DB::raw('COALESCE(products.sku, "N/A") as hsn_code'),
                'bill_items.product_name as description',
                DB::raw('SUM(bill_items.quantity) as quantity'),
                DB::raw('SUM(bill_items.quantity * bill_items.unit_price) as taxable_value'),
                DB::raw('MAX(bill_items.tax_rate) as tax_rate'),
                DB::raw('"product" as source')
            )
            ->groupBy('products.sku', 'bill_items.product_name')
            ->get();

        $jobHsnSummary = DB::table('job_items')
            ->join('jobs', 'job_items.job_id', '=', 'jobs.id')
            ->leftJoin('products', 'job_items.product_id', '=', 'products.id')
            ->where('jobs.company_id', $companyId)
            ->whereBetween('jobs.bill_date', [$startDate, $endDate])
            ->where('jobs.status', '!=', 'cancelled')
            ->select(
                DB::raw('COALESCE(products.sku, "N/A") as hsn_code'),
                'job_items.product_name as description',
                DB::raw('SUM(job_items.quantity) as quantity'),
                DB::raw('SUM(job_items.quantity * job_items.unit_price) as taxable_value'),
                DB::raw('MAX(job_items.tax_rate) as tax_rate'),
                DB::raw('"service" as source')
            )
            ->groupBy('products.sku', 'job_items.product_name')
            ->get();

        $hsnSummary = $billHsnSummary->concat($jobHsnSummary)
            ->groupBy('hsn_code')
            ->map(function ($group) {
                $first = $group->first();
                return (object)[
                    'hsn_code' => $first->hsn_code,
                    'description' => $first->description,
                    'quantity' => $group->sum('quantity'),
                    'taxable_value' => $group->sum('taxable_value'),
                    'tax_rate' => $group->max('tax_rate'),
                    'source' => $group->count() > 1 ? 'both' : $first->source,
                ];
            })
            ->sortByDesc('taxable_value')
            ->values();

        return view('reports.tax', compact(
            'summary',
            'outputTaxBreakdown',
            'inputTaxBreakdown',
            'monthlyTax',
            'chartData',
            'hsnSummary',
            'startDate',
            'endDate'
        ));
    }

    // ==========================================
    // EXCEL EXPORT METHODS
    // ==========================================

    public function salesExcel(Request $request)
    {
        $companyId = auth()->user()->company_id;
        [$startDate, $endDate] = $this->getDateRange($request);
        $company = auth()->user()->company;

        // UPDATED: Get both Bills and Jobs
        $bills = Bill::where('company_id', $companyId)
            ->whereBetween('bill_date', [$startDate, $endDate])
            ->where('status', '!=', 'cancelled')
            ->latest('bill_date')
            ->get()
            ->map(function ($bill) {
                $bill->sale_type = 'Product Sale';
                $bill->ref_number = $bill->bill_number;
                return $bill;
            });

        $jobs = Job::where('company_id', $companyId)
            ->whereBetween('bill_date', [$startDate, $endDate])
            ->where('status', '!=', 'cancelled')
            ->latest('bill_date')
            ->get()
            ->map(function ($job) {
                $job->sale_type = 'Service Sale';
                $job->ref_number = $job->bill_number;
                return $job;
            });

        $allSales = $bills->concat($jobs)->sortByDesc('bill_date');

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Sales Report');

        // Header
        $sheet->setCellValue('A1', $company->name ?? 'Autocare');
        $sheet->setCellValue('A2', 'Sales Report (Products & Services)');
        $sheet->setCellValue('A3', $startDate->format('M d, Y') . ' - ' . $endDate->format('M d, Y'));
        $sheet->mergeCells('A1:J1');
        $sheet->mergeCells('A2:J2');
        $sheet->mergeCells('A3:J3');
        $this->styleExcelHeader($sheet, 'A1:J3');

        // Summary
        $sheet->setCellValue('A5', 'Total Sales');
        $sheet->setCellValue('B5', $allSales->sum('total_amount'));
        $sheet->setCellValue('C5', 'Total Invoices');
        $sheet->setCellValue('D5', $allSales->count());
        $sheet->setCellValue('E5', 'Product Sales');
        $sheet->setCellValue('F5', $bills->sum('total_amount'));
        $sheet->setCellValue('G5', 'Service Sales');
        $sheet->setCellValue('H5', $jobs->sum('total_amount'));
        $sheet->getStyle('A5:H5')->getFont()->setBold(true);

        // Table headers
        $headers = ['Type', 'Invoice #', 'Date', 'Customer', 'Phone', 'Subtotal', 'Tax', 'Discount', 'Total', 'Status'];
        $col = 'A';
        foreach ($headers as $header) {
            $sheet->setCellValue($col . '7', $header);
            $col++;
        }
        $this->styleExcelTableHeader($sheet, 'A7:J7');

        // Data
        $row = 8;
        foreach ($allSales as $sale) {
            $sheet->setCellValue('A' . $row, $sale->sale_type ?? 'Sale');
            $sheet->setCellValue('B' . $row, $sale->ref_number ?? $sale->bill_number);
            $sheet->setCellValue('C' . $row, $sale->bill_date->toDateString());
            $sheet->setCellValue('D' . $row, $sale->customer_name);
            $sheet->setCellValue('E' . $row, $sale->customer_phone ?? $sale->contact_number ?? '');
            $sheet->setCellValue('F' . $row, $sale->subtotal);
            $sheet->setCellValue('G' . $row, $sale->tax_amount);
            $sheet->setCellValue('H' . $row, $sale->discount_amount ?? 0);
            $sheet->setCellValue('I' . $row, $sale->total_amount);
            $sheet->setCellValue('J' . $row, ucfirst($sale->payment_status));
            $row++;
        }

        // Totals row
        $sheet->setCellValue('A' . $row, 'TOTAL');
        $sheet->setCellValue('F' . $row, $allSales->sum('subtotal'));
        $sheet->setCellValue('G' . $row, $allSales->sum('tax_amount'));
        $sheet->setCellValue('H' . $row, $allSales->sum('discount_amount'));
        $sheet->setCellValue('I' . $row, $allSales->sum('total_amount'));
        $sheet->getStyle('A' . $row . ':J' . $row)->getFont()->setBold(true);

        $this->autoSizeColumns($sheet, 'A', 'J');
        $sheet->getStyle('F8:I' . $row)->getNumberFormat()->setFormatCode('#,##0.00');

        return $this->downloadExcel($spreadsheet, 'sales-report');
    }
    public function inventoryExcel(Request $request)
    {
        $companyId = Auth::user()->company_id;
        $company = Auth::user()->company;

        $products = Product::where('company_id', $companyId)->with('category')->get();

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Inventory Report');

        $sheet->setCellValue('A1', $company->name ?? 'Autocare');
        $sheet->setCellValue('A2', 'Inventory Report');
        $sheet->setCellValue('A3', 'Generated: ' . now()->format('M d, Y'));
        $sheet->mergeCells('A1:I1');
        $sheet->mergeCells('A2:I2');
        $sheet->mergeCells('A3:I3');
        $this->styleExcelHeader($sheet, 'A1:I3');

        // Summary
        $sheet->setCellValue('A5', 'Total Products');
        $sheet->setCellValue('B5', $products->count());
        $sheet->setCellValue('C5', 'Total Stock Value');
        $sheet->setCellValue('D5', $products->sum(fn($p) => $p->stock_quantity * $p->purchase_price));
        $sheet->setCellValue('E5', 'Low Stock');
        $sheet->setCellValue('F5', $products->filter(fn($p) => $p->stock_quantity > 0 && $p->stock_quantity <= $p->min_stock_level)->count());
        $sheet->setCellValue('G5', 'Out of Stock');
        $sheet->setCellValue('H5', $products->filter(fn($p) => $p->stock_quantity <= 0)->count());
        $sheet->getStyle('A5:H5')->getFont()->setBold(true);

        $headers = ['Product', 'SKU', 'Category', 'Stock Qty', 'Min Stock', 'Cost Price', 'Sale Price', 'Stock Value', 'Status'];
        $col = 'A';
        foreach ($headers as $header) {
            $sheet->setCellValue($col . '7', $header);
            $col++;
        }
        $this->styleExcelTableHeader($sheet, 'A7:I7');

        $row = 8;
        foreach ($products as $product) {
            $status = 'In Stock';
            if ($product->stock_quantity <= 0) $status = 'Out of Stock';
            elseif ($product->stock_quantity <= $product->min_stock_level) $status = 'Low Stock';

            $sheet->setCellValue('A' . $row, $product->name);
            $sheet->setCellValue('B' . $row, $product->sku);
            $sheet->setCellValue('C' . $row, $product->category->name ?? 'Uncategorized');
            $sheet->setCellValue('D' . $row, $product->stock_quantity);
            $sheet->setCellValue('E' . $row, $product->min_stock_level);
            $sheet->setCellValue('F' . $row, $product->purchase_price);
            $sheet->setCellValue('G' . $row, $product->selling_price);
            $sheet->setCellValue('H' . $row, $product->stock_quantity * $product->purchase_price);
            $sheet->setCellValue('I' . $row, $status);
            $row++;
        }

        $this->autoSizeColumns($sheet, 'A', 'I');
        $sheet->getStyle('F8:H' . ($row - 1))->getNumberFormat()->setFormatCode('#,##0.00');

        return $this->downloadExcel($spreadsheet, 'inventory-report');
    }

    public function expensesExcel(Request $request)
    {
        $companyId = Auth::user()->company_id;
        [$startDate, $endDate] = $this->getDateRange($request);
        $company = auth()->user()->company;

        $expenses = Expense::where('company_id', $companyId)
            ->whereBetween('expense_date', [$startDate, $endDate])
            ->latest('expense_date')
            ->get();

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Expense Report');

        $sheet->setCellValue('A1', $company->name ?? 'Autocare');
        $sheet->setCellValue('A2', 'Expense Report');
        $sheet->setCellValue('A3', $startDate->format('M d, Y') . ' - ' . $endDate->format('M d, Y'));
        $sheet->mergeCells('A1:F1');
        $sheet->mergeCells('A2:F2');
        $sheet->mergeCells('A3:F3');
        $this->styleExcelHeader($sheet, 'A1:F3');

        // Summary
        $sheet->setCellValue('A5', 'Total Expenses');
        $sheet->setCellValue('B5', $expenses->sum('amount'));
        $sheet->setCellValue('C5', 'Total Entries');
        $sheet->setCellValue('D5', $expenses->count());
        $sheet->getStyle('A5:D5')->getFont()->setBold(true);

        // Category breakdown sheet
        $categoryData = $expenses->groupBy('category');
        $sheet->setCellValue('A7', 'Category Breakdown');
        $sheet->getStyle('A7')->getFont()->setBold(true)->setSize(12);
        $catRow = 8;
        $sheet->setCellValue('A' . $catRow, 'Category');
        $sheet->setCellValue('B' . $catRow, 'Amount');
        $sheet->setCellValue('C' . $catRow, 'Count');
        $sheet->getStyle('A' . $catRow . ':C' . $catRow)->getFont()->setBold(true);
        $catRow++;
        foreach ($categoryData as $catName => $catExpenses) {
            $sheet->setCellValue('A' . $catRow, $catName ?: 'Uncategorized');
            $sheet->setCellValue('B' . $catRow, $catExpenses->sum('amount'));
            $sheet->setCellValue('C' . $catRow, $catExpenses->count());
            $catRow++;
        }

        // Detailed data
        $detailRow = $catRow + 1;
        $sheet->setCellValue('A' . $detailRow, 'All Expenses');
        $sheet->getStyle('A' . $detailRow)->getFont()->setBold(true)->setSize(12);
        $detailRow++;

        $headers = ['Date', 'Category', 'Title', 'Description', 'Payment Method', 'Amount'];
        $col = 'A';
        foreach ($headers as $header) {
            $sheet->setCellValue($col . $detailRow, $header);
            $col++;
        }
        $this->styleExcelTableHeader($sheet, 'A' . $detailRow . ':F' . $detailRow);
        $detailRow++;

        foreach ($expenses as $expense) {
            $sheet->setCellValue('A' . $detailRow, $expense->expense_date->toDateString());
            $sheet->setCellValue('B' . $detailRow, $expense->category);
            $sheet->setCellValue('C' . $detailRow, $expense->title);
            $sheet->setCellValue('D' . $detailRow, $expense->description);
            $sheet->setCellValue('E' . $detailRow, $expense->payment_method ?? 'N/A');
            $sheet->setCellValue('F' . $detailRow, $expense->amount);
            $detailRow++;
        }

        $sheet->setCellValue('A' . $detailRow, 'TOTAL');
        $sheet->setCellValue('F' . $detailRow, $expenses->sum('amount'));
        $sheet->getStyle('A' . $detailRow . ':F' . $detailRow)->getFont()->setBold(true);

        $this->autoSizeColumns($sheet, 'A', 'F');

        return $this->downloadExcel($spreadsheet, 'expense-report');
    }

    public function profitLossExcel(Request $request)
    {
        $companyId = Auth::user()->company_id;
        [$startDate, $endDate] = $this->getDateRange($request);
        $company = auth()->user()->company;

        $salesRevenue = Bill::where('company_id', $companyId)->whereBetween('bill_date', [$startDate, $endDate])->sum('subtotal');
        $taxCollected = Bill::where('company_id', $companyId)->whereBetween('bill_date', [$startDate, $endDate])->sum('tax_amount');
        $discounts = Bill::where('company_id', $companyId)->whereBetween('bill_date', [$startDate, $endDate])->sum('discount_amount');
        $totalRevenue = $salesRevenue + $taxCollected - $discounts;
        $cogs = Purchase::where('company_id', $companyId)->whereBetween('purchase_date', [$startDate, $endDate])->sum('total_amount');
        $grossProfit = $salesRevenue - $cogs;

        $expenseBreakdown = Expense::where('company_id', $companyId)
            ->whereBetween('expense_date', [$startDate, $endDate])
            ->select('category', DB::raw('SUM(amount) as total'))
            ->groupBy('category')
            ->orderByDesc('total')
            ->get();
        $operatingExpenses = $expenseBreakdown->sum('total');
        $netProfit = $grossProfit - $operatingExpenses;

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Profit & Loss');

        $sheet->setCellValue('A1', $company->name ?? 'Autocare');
        $sheet->setCellValue('A2', 'Profit & Loss Statement');
        $sheet->setCellValue('A3', $startDate->format('M d, Y') . ' - ' . $endDate->format('M d, Y'));
        $sheet->mergeCells('A1:C1');
        $sheet->mergeCells('A2:C2');
        $sheet->mergeCells('A3:C3');
        $this->styleExcelHeader($sheet, 'A1:C3');

        $row = 5;
        $sheet->setCellValue('A' . $row, 'REVENUE');
        $sheet->getStyle('A' . $row)->getFont()->setBold(true)->setSize(12);
        $row++;
        $sheet->setCellValue('A' . $row, 'Sales Revenue');
        $sheet->setCellValue('C' . $row, $salesRevenue);
        $row++;
        $sheet->setCellValue('A' . $row, 'Tax Collected');
        $sheet->setCellValue('C' . $row, $taxCollected);
        $row++;
        $sheet->setCellValue('A' . $row, 'Less: Discounts');
        $sheet->setCellValue('C' . $row, -$discounts);
        $row++;
        $sheet->setCellValue('A' . $row, 'Total Revenue');
        $sheet->setCellValue('C' . $row, $totalRevenue);
        $sheet->getStyle('A' . $row . ':C' . $row)->getFont()->setBold(true);
        $sheet->getStyle('A' . $row . ':C' . $row)->getBorders()->getTop()->setBorderStyle(Border::BORDER_THIN);
        $row += 2;

        $sheet->setCellValue('A' . $row, 'COST OF GOODS SOLD');
        $sheet->getStyle('A' . $row)->getFont()->setBold(true)->setSize(12);
        $row++;
        $sheet->setCellValue('A' . $row, 'Purchases');
        $sheet->setCellValue('C' . $row, $cogs);
        $row++;
        $sheet->setCellValue('A' . $row, 'Gross Profit');
        $sheet->setCellValue('C' . $row, $grossProfit);
        $sheet->getStyle('A' . $row . ':C' . $row)->getFont()->setBold(true);
        $sheet->getStyle('A' . $row . ':C' . $row)->getBorders()->getTop()->setBorderStyle(Border::BORDER_THIN);
        $row += 2;

        $sheet->setCellValue('A' . $row, 'OPERATING EXPENSES');
        $sheet->getStyle('A' . $row)->getFont()->setBold(true)->setSize(12);
        $row++;
        foreach ($expenseBreakdown as $expense) {
            $sheet->setCellValue('A' . $row, $expense->category);
            $sheet->setCellValue('C' . $row, $expense->total);
            $row++;
        }
        $sheet->setCellValue('A' . $row, 'Total Operating Expenses');
        $sheet->setCellValue('C' . $row, $operatingExpenses);
        $sheet->getStyle('A' . $row . ':C' . $row)->getFont()->setBold(true);
        $sheet->getStyle('A' . $row . ':C' . $row)->getBorders()->getTop()->setBorderStyle(Border::BORDER_THIN);
        $row += 2;

        $sheet->setCellValue('A' . $row, 'NET PROFIT / LOSS');
        $sheet->setCellValue('C' . $row, $netProfit);
        $sheet->getStyle('A' . $row . ':C' . $row)->getFont()->setBold(true)->setSize(13);
        $sheet->getStyle('A' . $row . ':C' . $row)->getBorders()->getTop()->setBorderStyle(Border::BORDER_DOUBLE);
        if ($netProfit < 0) {
            $sheet->getStyle('C' . $row)->getFont()->getColor()->setRGB('FF0000');
        } else {
            $sheet->getStyle('C' . $row)->getFont()->getColor()->setRGB('008000');
        }

        $this->autoSizeColumns($sheet, 'A', 'C');
        $sheet->getStyle('C5:C' . $row)->getNumberFormat()->setFormatCode('#,##0.00');

        return $this->downloadExcel($spreadsheet, 'profit-loss-report');
    }

    public function customersExcel(Request $request)
    {
        $companyId = Auth::user()->company_id;
        [$startDate, $endDate] = $this->getDateRange($request);
        $company = auth()->user()->company;

        // Get customers with Bills (Product Sales)
        $billCustomers = Bill::where('company_id', $companyId)
            ->whereBetween('bill_date', [$startDate, $endDate])
            ->where('status', '!=', 'cancelled')
            ->select(
                'customer_name',
                'customer_phone',
                'customer_email',
                DB::raw('COUNT(*) as total_orders'),
                DB::raw('SUM(total_amount) as total_spent'),
                DB::raw('AVG(total_amount) as avg_order'),
                DB::raw('MAX(bill_date) as last_order')
            )
            ->groupBy('customer_name', 'customer_phone', 'customer_email')
            ->get();

        // Get customers with Jobs (Service Sales)
        $jobCustomers = Job::where('company_id', $companyId)
            ->whereBetween('bill_date', [$startDate, $endDate])
            ->where('status', '!=', 'cancelled')
            ->select(
                'customer_name',
                DB::raw('NULL as customer_phone'),
                DB::raw('NULL as customer_email'),
                DB::raw('COUNT(*) as total_orders'),
                DB::raw('SUM(total_amount) as total_spent'),
                DB::raw('AVG(total_amount) as avg_order'),
                DB::raw('MAX(bill_date) as last_order')
            )
            ->groupBy('customer_name')
            ->get();

        // Merge both datasets
        $customers = $billCustomers->concat($jobCustomers)
            ->groupBy('customer_name')
            ->map(function ($group) {
                $first = $group->first();
                return (object)[
                    'customer_name' => $first->customer_name,
                    'customer_phone' => $group->whereNotNull('customer_phone')->first()->customer_phone ?? '',
                    'customer_email' => $group->whereNotNull('customer_email')->first()->customer_email ?? '',
                    'total_orders' => $group->sum('total_orders'),
                    'total_spent' => $group->sum('total_spent'),
                    'avg_order' => $group->sum('total_orders') > 0 ? $group->sum('total_spent') / $group->sum('total_orders') : 0,
                    'last_order' => $group->max('last_order'),
                ];
            })
            ->values();

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Customer Report');

        $sheet->setCellValue('A1', $company->name ?? 'Autocare');
        $sheet->setCellValue('A2', 'Customer Report (Products & Services)');
        $sheet->setCellValue('A3', $startDate->format('M d, Y') . ' - ' . $endDate->format('M d, Y'));
        $sheet->mergeCells('A1:H1');
        $sheet->mergeCells('A2:H2');
        $sheet->mergeCells('A3:H3');
        $this->styleExcelHeader($sheet, 'A1:H3');

        $headers = ['Customer Name', 'Phone', 'Email', 'Total Orders', 'Total Spent', 'Avg Order Value', 'Last Order', 'Type'];
        $col = 'A';
        foreach ($headers as $header) {
            $sheet->setCellValue($col . '5', $header);
            $col++;
        }
        $this->styleExcelTableHeader($sheet, 'A5:H5');

        $row = 6;
        foreach ($customers as $customer) {
            $sheet->setCellValue('A' . $row, $customer->customer_name);
            $sheet->setCellValue('B' . $row, $customer->customer_phone);
            $sheet->setCellValue('C' . $row, $customer->customer_email);
            $sheet->setCellValue('D' . $row, $customer->total_orders);
            $sheet->setCellValue('E' . $row, $customer->total_spent);
            $sheet->setCellValue('F' . $row, round($customer->avg_order, 2));
            $sheet->setCellValue('G' . $row, $customer->last_order);
            $sheet->setCellValue('H' . $row, 'Product + Service');
            $row++;
        }

        $sheet->setCellValue('A' . $row, 'TOTAL');
        $sheet->setCellValue('D' . $row, $customers->sum('total_orders'));
        $sheet->setCellValue('E' . $row, $customers->sum('total_spent'));
        $sheet->getStyle('A' . $row . ':H' . $row)->getFont()->setBold(true);

        $this->autoSizeColumns($sheet, 'A', 'H');
        $sheet->getStyle('E6:F' . $row)->getNumberFormat()->setFormatCode('#,##0.00');

        return $this->downloadExcel($spreadsheet, 'customer-report');
    }

    public function taxExcel(Request $request)
    {
        $companyId = Auth::user()->company_id;
        [$startDate, $endDate] = $this->getDateRange($request);
        $company = auth()->user()->company;

        // Output Tax from Bills + Jobs
        $billOutputTax = Bill::where('company_id', $companyId)
            ->whereBetween('bill_date', [$startDate, $endDate])
            ->where('status', '!=', 'cancelled')
            ->sum('tax_amount');

        $jobOutputTax = Job::where('company_id', $companyId)
            ->whereBetween('bill_date', [$startDate, $endDate])
            ->where('status', '!=', 'cancelled')
            ->sum('tax_amount');

        $outputTax = $billOutputTax + $jobOutputTax;

        $inputTax = Purchase::where('company_id', $companyId)
            ->whereBetween('purchase_date', [$startDate, $endDate])
            ->sum('tax_amount');

        $netTax = $outputTax - $inputTax;

        $billTaxableValue = Bill::where('company_id', $companyId)
            ->whereBetween('bill_date', [$startDate, $endDate])
            ->where('status', '!=', 'cancelled')
            ->sum('subtotal');

        $jobTaxableValue = Job::where('company_id', $companyId)
            ->whereBetween('bill_date', [$startDate, $endDate])
            ->where('status', '!=', 'cancelled')
            ->sum('subtotal');

        $taxableValue = $billTaxableValue + $jobTaxableValue;

        // Output tax breakdown from Bills + Jobs
        $billOutputTaxBreakdown = $this->getTaxBreakdown($companyId, 'bills', 'bill_items', 'bill_id', 'bill_date', $startDate, $endDate);
        $jobOutputTaxBreakdown = $this->getTaxBreakdown($companyId, 'jobs', 'job_items', 'job_id', 'bill_date', $startDate, $endDate);

        $outputTaxBreakdown = [];
        foreach ($billOutputTaxBreakdown as $rate => $data) {
            $outputTaxBreakdown[$rate] = $data;
        }
        foreach ($jobOutputTaxBreakdown as $rate => $data) {
            if (isset($outputTaxBreakdown[$rate])) {
                $outputTaxBreakdown[$rate]['taxable'] += $data['taxable'];
                $outputTaxBreakdown[$rate]['cgst'] += $data['cgst'];
                $outputTaxBreakdown[$rate]['sgst'] += $data['sgst'];
                $outputTaxBreakdown[$rate]['total'] += $data['total'];
            } else {
                $outputTaxBreakdown[$rate] = $data;
            }
        }

        $inputTaxBreakdown = $this->getTaxBreakdown($companyId, 'purchases', 'purchase_items', 'purchase_id', 'purchase_date', $startDate, $endDate);

        // HSN Summary from Bills + Jobs
        $billHsnSummary = DB::table('bill_items')
            ->join('bills', 'bill_items.bill_id', '=', 'bills.id')
            ->leftJoin('products', 'bill_items.product_id', '=', 'products.id')
            ->where('bills.company_id', $companyId)
            ->whereBetween('bills.bill_date', [$startDate, $endDate])
            ->where('bills.status', '!=', 'cancelled')
            ->select(
                DB::raw('COALESCE(products.sku, "N/A") as hsn_code'),
                'bill_items.product_name as description',
                DB::raw('SUM(bill_items.quantity) as quantity'),
                DB::raw('SUM(bill_items.quantity * bill_items.unit_price) as taxable_value'),
                DB::raw('MAX(bill_items.tax_rate) as tax_rate')
            )
            ->groupBy('products.sku', 'bill_items.product_name')
            ->get();

        $jobHsnSummary = DB::table('job_items')
            ->join('jobs', 'job_items.job_id', '=', 'jobs.id')
            ->leftJoin('products', 'job_items.product_id', '=', 'products.id')
            ->where('jobs.company_id', $companyId)
            ->whereBetween('jobs.bill_date', [$startDate, $endDate])
            ->where('jobs.status', '!=', 'cancelled')
            ->select(
                DB::raw('COALESCE(products.sku, "N/A") as hsn_code'),
                'job_items.product_name as description',
                DB::raw('SUM(job_items.quantity) as quantity'),
                DB::raw('SUM(job_items.quantity * job_items.unit_price) as taxable_value'),
                DB::raw('MAX(job_items.tax_rate) as tax_rate')
            )
            ->groupBy('products.sku', 'job_items.product_name')
            ->get();

        $hsnSummary = $billHsnSummary->concat($jobHsnSummary)
            ->groupBy('hsn_code')
            ->map(function ($group) {
                $first = $group->first();
                return (object)[
                    'hsn_code' => $first->hsn_code,
                    'description' => $first->description,
                    'quantity' => $group->sum('quantity'),
                    'taxable_value' => $group->sum('taxable_value'),
                    'tax_rate' => $group->max('tax_rate'),
                ];
            })
            ->sortByDesc('taxable_value')
            ->values();

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Tax Report');

        $sheet->setCellValue('A1', $company->name ?? 'Autocare');
        $sheet->setCellValue('A2', 'Tax Report (Products & Services)');
        $sheet->setCellValue('A3', $startDate->format('M d, Y') . ' - ' . $endDate->format('M d, Y'));
        $sheet->mergeCells('A1:H1');
        $sheet->mergeCells('A2:H2');
        $sheet->mergeCells('A3:H3');
        $this->styleExcelHeader($sheet, 'A1:H3');

        $row = 5;
        $sheet->setCellValue('A' . $row, 'TAX SUMMARY');
        $sheet->getStyle('A' . $row)->getFont()->setBold(true)->setSize(12);
        $row++;
        $sheet->setCellValue('A' . $row, 'Output Tax (Sales - Products + Services)');
        $sheet->setCellValue('B' . $row, $outputTax);
        $row++;
        $sheet->setCellValue('A' . $row, 'Input Tax (Purchases)');
        $sheet->setCellValue('B' . $row, $inputTax);
        $row++;
        $sheet->setCellValue('A' . $row, 'Net Tax Liability');
        $sheet->setCellValue('B' . $row, $netTax);
        $sheet->getStyle('A' . $row . ':B' . $row)->getFont()->setBold(true);
        $sheet->getStyle('A' . $row . ':B' . $row)->getBorders()->getTop()->setBorderStyle(Border::BORDER_THIN);
        $row++;
        $sheet->setCellValue('A' . $row, 'Total Taxable Value');
        $sheet->setCellValue('B' . $row, $taxableValue);
        $row += 2;

        // Output Tax Breakdown
        $sheet->setCellValue('A' . $row, 'OUTPUT TAX BREAKDOWN');
        $sheet->getStyle('A' . $row)->getFont()->setBold(true)->setSize(12);
        $row++;
        $sheet->setCellValue('A' . $row, 'Tax Rate');
        $sheet->setCellValue('B' . $row, 'Taxable Value');
        $sheet->setCellValue('C' . $row, 'CGST');
        $sheet->setCellValue('D' . $row, 'SGST');
        $sheet->setCellValue('E' . $row, 'Total Tax');
        $this->styleExcelTableHeader($sheet, 'A' . $row . ':E' . $row);
        $row++;
        foreach ($outputTaxBreakdown as $rate => $data) {
            $sheet->setCellValue('A' . $row, $rate . '%');
            $sheet->setCellValue('B' . $row, $data['taxable']);
            $sheet->setCellValue('C' . $row, $data['cgst']);
            $sheet->setCellValue('D' . $row, $data['sgst']);
            $sheet->setCellValue('E' . $row, $data['total']);
            $row++;
        }
        $row++;

        // Input Tax Breakdown
        $sheet->setCellValue('A' . $row, 'INPUT TAX BREAKDOWN');
        $sheet->getStyle('A' . $row)->getFont()->setBold(true)->setSize(12);
        $row++;
        $sheet->setCellValue('A' . $row, 'Tax Rate');
        $sheet->setCellValue('B' . $row, 'Taxable Value');
        $sheet->setCellValue('C' . $row, 'CGST');
        $sheet->setCellValue('D' . $row, 'SGST');
        $sheet->setCellValue('E' . $row, 'Total Tax');
        $this->styleExcelTableHeader($sheet, 'A' . $row . ':E' . $row);
        $row++;
        foreach ($inputTaxBreakdown as $rate => $data) {
            $sheet->setCellValue('A' . $row, $rate . '%');
            $sheet->setCellValue('B' . $row, $data['taxable']);
            $sheet->setCellValue('C' . $row, $data['cgst']);
            $sheet->setCellValue('D' . $row, $data['sgst']);
            $sheet->setCellValue('E' . $row, $data['total']);
            $row++;
        }
        $row++;

        // HSN Summary
        $sheet->setCellValue('A' . $row, 'HSN-WISE SUMMARY');
        $sheet->getStyle('A' . $row)->getFont()->setBold(true)->setSize(12);
        $row++;
        $hsnHeaders = ['HSN Code', 'Description', 'Qty', 'Taxable Value', 'Tax Rate', 'CGST', 'SGST', 'Total'];
        $col = 'A';
        foreach ($hsnHeaders as $h) {
            $sheet->setCellValue($col . $row, $h);
            $col++;
        }
        $this->styleExcelTableHeader($sheet, 'A' . $row . ':H' . $row);
        $row++;
        foreach ($hsnSummary as $hsn) {
            $taxAmount = $hsn->taxable_value * ($hsn->tax_rate / 100);
            $sheet->setCellValue('A' . $row, $hsn->hsn_code);
            $sheet->setCellValue('B' . $row, $hsn->description);
            $sheet->setCellValue('C' . $row, $hsn->quantity);
            $sheet->setCellValue('D' . $row, $hsn->taxable_value);
            $sheet->setCellValue('E' . $row, $hsn->tax_rate . '%');
            $sheet->setCellValue('F' . $row, $taxAmount / 2);
            $sheet->setCellValue('G' . $row, $taxAmount / 2);
            $sheet->setCellValue('H' . $row, $taxAmount);
            $row++;
        }

        $this->autoSizeColumns($sheet, 'A', 'H');

        return $this->downloadExcel($spreadsheet, 'tax-report');
    }

    // ==========================================
    // PDF EXPORT METHODS
    // ==========================================

    public function salesPdf(Request $request)
    {
        $companyId = Auth::user()->company_id;
        [$startDate, $endDate] = $this->getDateRange($request);
        $company = auth()->user()->company;

        // UPDATED: Get both Bills and Jobs
        $bills = Bill::where('company_id', $companyId)
            ->whereBetween('bill_date', [$startDate, $endDate])
            ->where('status', '!=', 'cancelled')
            ->latest('bill_date')
            ->get()
            ->map(function ($bill) {
                $bill->sale_type = 'Product Sale';
                return $bill;
            });

        $jobs = Job::where('company_id', $companyId)
            ->whereBetween('bill_date', [$startDate, $endDate])
            ->where('status', '!=', 'cancelled')
            ->latest('bill_date')
            ->get()
            ->map(function ($job) {
                $job->sale_type = 'Service Sale';
                return $job;
            });

        $allSales = $bills->concat($jobs)->sortByDesc('bill_date');

        $summary = [
            'total_sales' => $allSales->sum('total_amount'),
            'total_bills' => $allSales->count(),
            'total_tax' => $allSales->sum('tax_amount'),
            'total_discount' => $allSales->sum('discount_amount'),
            'product_sales' => $bills->sum('total_amount'),
            'service_sales' => $jobs->sum('total_amount'),
        ];

        $pdf = Pdf::loadView('pdf.sales-report-new', compact('company', 'allSales', 'summary', 'startDate', 'endDate'));
        $pdf->setPaper('A4', 'landscape');
        return $pdf->download('sales-report-' . $startDate->toDateString() . '.pdf');
    }

    public function inventoryPdf(Request $request)
    {
        $companyId = Auth::user()->company_id;
        $company = Auth::user()->company;

        $products = Product::where('company_id', $companyId)->with('category')->get();

        $summary = [
            'total_products' => $products->count(),
            'total_value' => $products->sum(fn($p) => $p->stock_quantity * $p->purchase_price),
            'low_stock' => $products->filter(fn($p) => $p->stock_quantity > 0 && $p->stock_quantity <= $p->min_stock_level)->count(),
            'out_of_stock' => $products->filter(fn($p) => $p->stock_quantity <= 0)->count(),
        ];

        $pdf = Pdf::loadView('pdf.inventory-report', compact('company', 'products', 'summary'));
        $pdf->setPaper('A4', 'landscape');
        return $pdf->download('inventory-report-' . now()->toDateString() . '.pdf');
    }

    public function expensesPdf(Request $request)
    {
        $companyId = auth()->user()->company_id;
        [$startDate, $endDate] = $this->getDateRange($request);
        $company = auth()->user()->company;

        $expenses = Expense::where('company_id', $companyId)
            ->whereBetween('expense_date', [$startDate, $endDate])
            ->latest('expense_date')
            ->get();

        $categoryBreakdown = $expenses->groupBy('category')->map(function ($items, $category) {
            return [
                'category' => $category,
                'total' => $items->sum('amount'),
                'count' => $items->count(),
            ];
        })->values();

        $summary = [
            'total_expenses' => $expenses->sum('amount'),
            'total_entries' => $expenses->count(),
        ];

        $pdf = Pdf::loadView('pdf.expense-report-new', compact('company', 'expenses', 'summary', 'categoryBreakdown', 'startDate', 'endDate'));
        $pdf->setPaper('A4', 'landscape');
        return $pdf->download('expense-report-' . $startDate->toDateString() . '.pdf');
    }

    public function profitLossPdf(Request $request)
    {
        $companyId = auth()->user()->company_id;
        [$startDate, $endDate] = $this->getDateRange($request);
        $company = auth()->user()->company;

        $salesRevenue = Bill::where('company_id', $companyId)->whereBetween('bill_date', [$startDate, $endDate])->sum('subtotal');
        $taxCollected = Bill::where('company_id', $companyId)->whereBetween('bill_date', [$startDate, $endDate])->sum('tax_amount');
        $discounts = Bill::where('company_id', $companyId)->whereBetween('bill_date', [$startDate, $endDate])->sum('discount_amount');
        $totalRevenue = $salesRevenue + $taxCollected - $discounts;
        $cogs = Purchase::where('company_id', $companyId)->whereBetween('purchase_date', [$startDate, $endDate])->sum('total_amount');
        $grossProfit = $salesRevenue - $cogs;

        $expenseBreakdown = Expense::where('company_id', $companyId)
            ->whereBetween('expense_date', [$startDate, $endDate])
            ->select('category', DB::raw('SUM(amount) as total'))
            ->groupBy('category')
            ->orderByDesc('total')
            ->get();
        $operatingExpenses = $expenseBreakdown->sum('total');
        $netProfit = $grossProfit - $operatingExpenses;

        $data = compact('company', 'salesRevenue', 'taxCollected', 'discounts', 'totalRevenue', 'cogs', 'grossProfit', 'expenseBreakdown', 'operatingExpenses', 'netProfit', 'startDate', 'endDate');

        $pdf = Pdf::loadView('pdf.profit-loss-report', $data);
        $pdf->setPaper('A4', 'portrait');
        return $pdf->download('profit-loss-report-' . $startDate->toDateString() . '.pdf');
    }

    public function customersPdf(Request $request)
    {
        $companyId = auth()->user()->company_id;
        [$startDate, $endDate] = $this->getDateRange($request);
        $company = auth()->user()->company;

        // Get customers with Bills (Product Sales)
        $billCustomers = Bill::where('company_id', $companyId)
            ->whereBetween('bill_date', [$startDate, $endDate])
            ->where('status', '!=', 'cancelled')
            ->select(
                'customer_name',
                'customer_phone',
                'customer_email',
                DB::raw('COUNT(*) as total_orders'),
                DB::raw('SUM(total_amount) as total_spent'),
                DB::raw('AVG(total_amount) as avg_order'),
                DB::raw('MAX(bill_date) as last_order')
            )
            ->groupBy('customer_name', 'customer_phone', 'customer_email')
            ->get();

        // Get customers with Jobs (Service Sales)
        $jobCustomers = Job::where('company_id', $companyId)
            ->whereBetween('bill_date', [$startDate, $endDate])
            ->where('status', '!=', 'cancelled')
            ->select(
                'customer_name',
                DB::raw('NULL as customer_phone'),
                DB::raw('NULL as customer_email'),
                DB::raw('COUNT(*) as total_orders'),
                DB::raw('SUM(total_amount) as total_spent'),
                DB::raw('AVG(total_amount) as avg_order'),
                DB::raw('MAX(bill_date) as last_order')
            )
            ->groupBy('customer_name')
            ->get();

        // Merge both datasets
        $customers = $billCustomers->concat($jobCustomers)
            ->groupBy('customer_name')
            ->map(function ($group) {
                $first = $group->first();
                return (object)[
                    'customer_name' => $first->customer_name,
                    'customer_phone' => $group->whereNotNull('customer_phone')->first()->customer_phone ?? '',
                    'customer_email' => $group->whereNotNull('customer_email')->first()->customer_email ?? '',
                    'total_orders' => $group->sum('total_orders'),
                    'total_spent' => $group->sum('total_spent'),
                    'avg_order' => $group->sum('total_orders') > 0 ? $group->sum('total_spent') / $group->sum('total_orders') : 0,
                    'last_order' => $group->max('last_order'),
                ];
            })
            ->values();

        $summary = [
            'total_customers' => $customers->count(),
            'total_revenue' => $customers->sum('total_spent'),
            'total_orders' => $customers->sum('total_orders'),
        ];

        $pdf = Pdf::loadView('pdf.customer-report', compact('company', 'customers', 'summary', 'startDate', 'endDate'));
        $pdf->setPaper('A4', 'landscape');
        return $pdf->download('customer-report-' . $startDate->toDateString() . '.pdf');
    }

    public function taxPdf(Request $request)
    {
        $companyId = auth()->user()->company_id;
        [$startDate, $endDate] = $this->getDateRange($request);
        $company = auth()->user()->company;

        // Output Tax from Bills + Jobs
        $billOutputTax = Bill::where('company_id', $companyId)
            ->whereBetween('bill_date', [$startDate, $endDate])
            ->where('status', '!=', 'cancelled')
            ->sum('tax_amount');

        $jobOutputTax = Job::where('company_id', $companyId)
            ->whereBetween('bill_date', [$startDate, $endDate])
            ->where('status', '!=', 'cancelled')
            ->sum('tax_amount');

        $outputTax = $billOutputTax + $jobOutputTax;

        $inputTax = Purchase::where('company_id', $companyId)
            ->whereBetween('purchase_date', [$startDate, $endDate])
            ->sum('tax_amount');

        $netTax = $outputTax - $inputTax;

        $billTaxableValue = Bill::where('company_id', $companyId)
            ->whereBetween('bill_date', [$startDate, $endDate])
            ->where('status', '!=', 'cancelled')
            ->sum('subtotal');

        $jobTaxableValue = Job::where('company_id', $companyId)
            ->whereBetween('bill_date', [$startDate, $endDate])
            ->where('status', '!=', 'cancelled')
            ->sum('subtotal');

        $taxableValue = $billTaxableValue + $jobTaxableValue;

        $summary = compact('outputTax', 'inputTax', 'netTax', 'taxableValue');

        $billOutputTaxBreakdown = $this->getTaxBreakdown($companyId, 'bills', 'bill_items', 'bill_id', 'bill_date', $startDate, $endDate);
        $jobOutputTaxBreakdown = $this->getTaxBreakdown($companyId, 'jobs', 'job_items', 'job_id', 'bill_date', $startDate, $endDate);

        $outputTaxBreakdown = [];
        foreach ($billOutputTaxBreakdown as $rate => $data) {
            $outputTaxBreakdown[$rate] = $data;
        }
        foreach ($jobOutputTaxBreakdown as $rate => $data) {
            if (isset($outputTaxBreakdown[$rate])) {
                $outputTaxBreakdown[$rate]['taxable'] += $data['taxable'];
                $outputTaxBreakdown[$rate]['cgst'] += $data['cgst'];
                $outputTaxBreakdown[$rate]['sgst'] += $data['sgst'];
                $outputTaxBreakdown[$rate]['total'] += $data['total'];
            } else {
                $outputTaxBreakdown[$rate] = $data;
            }
        }

        $inputTaxBreakdown = $this->getTaxBreakdown($companyId, 'purchases', 'purchase_items', 'purchase_id', 'purchase_date', $startDate, $endDate);

        $billHsnSummary = DB::table('bill_items')
            ->join('bills', 'bill_items.bill_id', '=', 'bills.id')
            ->leftJoin('products', 'bill_items.product_id', '=', 'products.id')
            ->where('bills.company_id', $companyId)
            ->whereBetween('bills.bill_date', [$startDate, $endDate])
            ->where('bills.status', '!=', 'cancelled')
            ->select(
                DB::raw('COALESCE(products.sku, "N/A") as hsn_code'),
                'bill_items.product_name as description',
                DB::raw('SUM(bill_items.quantity) as quantity'),
                DB::raw('SUM(bill_items.quantity * bill_items.unit_price) as taxable_value'),
                DB::raw('MAX(bill_items.tax_rate) as tax_rate')
            )
            ->groupBy('products.sku', 'bill_items.product_name')
            ->get();

        $jobHsnSummary = DB::table('job_items')
            ->join('jobs', 'job_items.job_id', '=', 'jobs.id')
            ->leftJoin('products', 'job_items.product_id', '=', 'products.id')
            ->where('jobs.company_id', $companyId)
            ->whereBetween('jobs.bill_date', [$startDate, $endDate])
            ->where('jobs.status', '!=', 'cancelled')
            ->select(
                DB::raw('COALESCE(products.sku, "N/A") as hsn_code'),
                'job_items.product_name as description',
                DB::raw('SUM(job_items.quantity) as quantity'),
                DB::raw('SUM(job_items.quantity * job_items.unit_price) as taxable_value'),
                DB::raw('MAX(job_items.tax_rate) as tax_rate')
            )
            ->groupBy('products.sku', 'job_items.product_name')
            ->get();

        $hsnSummary = $billHsnSummary->concat($jobHsnSummary)
            ->groupBy('hsn_code')
            ->map(function ($group) {
                $first = $group->first();
                return (object)[
                    'hsn_code' => $first->hsn_code,
                    'description' => $first->description,
                    'quantity' => $group->sum('quantity'),
                    'taxable_value' => $group->sum('taxable_value'),
                    'tax_rate' => $group->max('tax_rate'),
                ];
            })
            ->sortByDesc('taxable_value')
            ->values();

        $data = compact('company', 'summary', 'outputTaxBreakdown', 'inputTaxBreakdown', 'hsnSummary', 'startDate', 'endDate');

        $pdf = Pdf::loadView('pdf.tax-report', $data);
        $pdf->setPaper('A4', 'landscape');
        return $pdf->download('tax-report-' . $startDate->toDateString() . '.pdf');
    }
    // ==========================================
    // EXCEL HELPER METHODS
    // ==========================================

    protected function styleExcelHeader($sheet, $range)
    {
        $sheet->getStyle($range)->applyFromArray([
            'font' => ['bold' => true, 'size' => 14],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);
        $sheet->getStyle(explode(':', $range)[0])->getFont()->setSize(16)->getColor()->setRGB('F97316');
    }

    protected function styleExcelTableHeader($sheet, $range)
    {
        $sheet->getStyle($range)->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 10],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F97316']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
        ]);
    }

    protected function autoSizeColumns($sheet, $from, $to)
    {
        $start = ord($from);
        $end = ord($to);
        for ($i = $start; $i <= $end; $i++) {
            $sheet->getColumnDimension(chr($i))->setAutoSize(true);
        }
    }

    protected function downloadExcel($spreadsheet, $filename)
    {
        $writer = new Xlsx($spreadsheet);
        $tempFile = tempnam(sys_get_temp_dir(), $filename);
        $writer->save($tempFile);

        return response()->download($tempFile, $filename . '-' . now()->toDateString() . '.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    // ==========================================
    // HELPER METHODS
    // ==========================================

    protected function getTaxBreakdown($companyId, $parentTable, $itemsTable, $foreignKey, $dateColumn, $startDate, $endDate): array
    {
        // Get unique tax rates and calculate breakdown
        $breakdown = [];
        $rates = [5, 13, 18, 28]; // Common Tax rates

        foreach ($rates as $rate) {
            $items = DB::table($itemsTable)
                ->join($parentTable, "$itemsTable.$foreignKey", '=', "$parentTable.id")
                ->where("$parentTable.company_id", $companyId)
                ->whereBetween("$parentTable.$dateColumn", [$startDate, $endDate])
                ->where("$itemsTable.tax_rate", $rate)
                ->select(
                    DB::raw("SUM($itemsTable.quantity * $itemsTable.unit_price) as taxable"),
                    DB::raw("SUM($itemsTable.total - ($itemsTable.quantity * $itemsTable.unit_price)) as total_tax")
                )
                ->first();

            if ($items && $items->taxable > 0) {
                $totalTax = $items->total_tax ?? 0;
                $breakdown[$rate] = [
                    'taxable' => $items->taxable ?? 0,
                    'cgst' => $totalTax / 2,
                    'sgst' => $totalTax / 2,
                    'total' => $totalTax,
                ];
            }
        }

        return $breakdown;
    }

    protected function getPeriodDates($period): array
    {
        switch ($period) {
            case 'today':
                return [Carbon::today(), Carbon::today()];
            case 'week':
                return [Carbon::now()->startOfWeek(), Carbon::now()->endOfWeek()];
            case 'month':
                return [Carbon::now()->startOfMonth(), Carbon::now()->endOfMonth()];
            case 'quarter':
                return [Carbon::now()->startOfQuarter(), Carbon::now()->endOfQuarter()];
            case 'year':
                return [Carbon::now()->startOfYear(), Carbon::now()->endOfYear()];
            default:
                return [Carbon::now()->startOfMonth(), Carbon::now()->endOfMonth()];
        }
    }

    protected function getDateRange(Request $request): array
    {
        // Support both naming conventions
        $startDate = $request->start_date ?? $request->from_date;
        $endDate = $request->end_date ?? $request->to_date;

        if ($startDate && $endDate) {
            return [Carbon::parse($startDate), Carbon::parse($endDate)];
        }

        return [Carbon::now()->startOfMonth(), Carbon::now()->endOfMonth()];
    }

    // ==========================================
    // EMPLOYEE REPORT
    // ==========================================

    public function employees(Request $request)
    {
        $companyId = auth()->user()->company_id;
        $month = $request->month ? Carbon::parse($request->month . '-01') : Carbon::now();
        $monthStart = $month->copy()->startOfMonth();
        $monthEnd = $month->copy()->endOfMonth();

        $query = Employee::where('company_id', $companyId)->with(['departmentModel', 'shift']);

        if ($request->department_id) {
            $query->where('department_id', $request->department_id);
        }

        if ($request->status) {
            $query->where('is_active', $request->status === 'active');
        }

        // Get attendance counts per employee for the month
        $attendanceCounts = Attendance::whereHas('employee', function ($q) use ($companyId) {
            $q->where('company_id', $companyId);
        })
            ->whereBetween('date', [$monthStart, $monthEnd])
            ->select(
                'employee_id',
                DB::raw("SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present_days"),
                DB::raw("SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) as absent_days"),
                DB::raw("SUM(CASE WHEN status = 'leave' THEN 1 ELSE 0 END) as leave_days")
            )
            ->groupBy('employee_id')
            ->get()
            ->keyBy('employee_id');

        $allEmployees = $query->get();

        // Attach attendance data to employees
        $allEmployees->each(function ($emp) use ($attendanceCounts) {
            $att = $attendanceCounts->get($emp->id);
            $emp->present_days = $att ? $att->present_days : 0;
            $emp->absent_days = $att ? $att->absent_days : 0;
            $emp->leave_days = $att ? $att->leave_days : 0;
        });

        // Summary
        $totalEmployees = $allEmployees->count();
        $activeEmployees = $allEmployees->where('is_active', true)->count();
        $inactiveEmployees = $totalEmployees - $activeEmployees;
        $totalMonthlySalary = $allEmployees->where('is_active', true)->sum('salary');

        // Attendance summary for the month
        $totalPresent = $attendanceCounts->sum('present_days');
        $totalAbsent = $attendanceCounts->sum('absent_days');
        $totalLeave = $attendanceCounts->sum('leave_days');
        $totalAttRecords = $totalPresent + $totalAbsent + $totalLeave;
        $avgAttendance = $totalAttRecords > 0 ? round(($totalPresent / $totalAttRecords) * 100, 1) : 0;

        $summary = [
            'total_employees' => $totalEmployees,
            'active_employees' => $activeEmployees,
            'inactive_employees' => $inactiveEmployees,
            'total_monthly_salary' => $totalMonthlySalary,
            'avg_attendance' => $avgAttendance,
        ];

        // Department breakdown
        $departments = Department::where('company_id', $companyId)->where('is_active', true)->get();
        $departmentBreakdown = [];
        foreach ($departments as $dept) {
            $deptEmployees = $allEmployees->where('department_id', $dept->id);
            $departmentBreakdown[] = [
                'name' => $dept->name,
                'total' => $deptEmployees->count(),
                'active' => $deptEmployees->where('is_active', true)->count(),
                'total_salary' => $deptEmployees->where('is_active', true)->sum('salary'),
                'avg_salary' => $deptEmployees->where('is_active', true)->count() > 0
                    ? $deptEmployees->where('is_active', true)->avg('salary') : 0,
            ];
        }

        // Unassigned employees
        $unassigned = $allEmployees->whereNull('department_id');
        if ($unassigned->count() > 0) {
            $departmentBreakdown[] = [
                'name' => 'Unassigned',
                'total' => $unassigned->count(),
                'active' => $unassigned->where('is_active', true)->count(),
                'total_salary' => $unassigned->where('is_active', true)->sum('salary'),
                'avg_salary' => $unassigned->where('is_active', true)->count() > 0
                    ? $unassigned->where('is_active', true)->avg('salary') : 0,
            ];
        }

        // Chart data
        $deptChartData = [
            'labels' => collect($departmentBreakdown)->pluck('name')->toArray(),
            'values' => collect($departmentBreakdown)->pluck('total')->toArray(),
        ];

        $attendanceData = [
            'present' => $totalPresent,
            'absent' => $totalAbsent,
            'leave' => $totalLeave,
        ];

        // Paginate employees
        $employees = $query->latest()->paginate(20)->withQueryString();
        // Attach attendance data to paginated employees too
        $employees->each(function ($emp) use ($attendanceCounts) {
            $att = $attendanceCounts->get($emp->id);
            $emp->present_days = $att ? $att->present_days : 0;
            $emp->absent_days = $att ? $att->absent_days : 0;
        });

        return view('reports.employees', compact(
            'employees',
            'summary',
            'departmentBreakdown',
            'departments',
            'deptChartData',
            'attendanceData'
        ));
    }

    public function employeesPdf(Request $request)
    {
        $companyId = Auth::user()->company_id;
        $company = Auth::user()->company;
        $month = $request->month ? Carbon::parse($request->month . '-01') : Carbon::now();

        $employees = Employee::where('company_id', $companyId)
            ->with('departmentModel')
            ->get();

        $summary = [
            'total_employees' => $employees->count(),
            'active_employees' => $employees->where('is_active', true)->count(),
            'total_monthly_salary' => $employees->where('is_active', true)->sum('salary'),
        ];

        $pdf = Pdf::loadView('pdf.employee-report', compact('company', 'employees', 'summary', 'month'));
        $pdf->setPaper('A4', 'landscape');
        return $pdf->download('employee-report-' . $month->format('Y-m') . '.pdf');
    }

    public function employeesExcel(Request $request)
    {
        $companyId = Auth::user()->company_id;
        $company = Auth::user()->company;
        $month = $request->month ? Carbon::parse($request->month . '-01') : Carbon::now();
        $monthStart = $month->copy()->startOfMonth();
        $monthEnd = $month->copy()->endOfMonth();

        $query = Employee::where('company_id', $companyId)->with(['departmentModel', 'shift']);

        if ($request->department_id) {
            $query->where('department_id', $request->department_id);
        }

        if ($request->status) {
            $query->where('is_active', $request->status === 'active');
        }

        $employees = $query->get();

        // Get attendance data
        $attendanceCounts = Attendance::whereHas('employee', function ($q) use ($companyId) {
            $q->where('company_id', $companyId);
        })
            ->whereBetween('date', [$monthStart, $monthEnd])
            ->select(
                'employee_id',
                DB::raw("SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present_days"),
                DB::raw("SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) as absent_days"),
                DB::raw("SUM(CASE WHEN status = 'leave' THEN 1 ELSE 0 END) as leave_days")
            )
            ->groupBy('employee_id')
            ->get()
            ->keyBy('employee_id');

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Employee Report');

        // Header
        $sheet->setCellValue('A1', $company->name ?? 'Autocare');
        $sheet->setCellValue('A2', 'Employee Report');
        $sheet->setCellValue('A3', 'Month: ' . $month->format('F Y'));
        $sheet->mergeCells('A1:L1');
        $sheet->mergeCells('A2:L2');
        $sheet->mergeCells('A3:L3');
        $this->styleExcelHeader($sheet, 'A1:L3');

        // Summary Row
        $sheet->setCellValue('A5', 'Total Employees:');
        $sheet->setCellValue('B5', $employees->count());
        $sheet->setCellValue('C5', 'Active:');
        $sheet->setCellValue('D5', $employees->where('is_active', true)->count());
        $sheet->setCellValue('E5', 'Total Monthly Salary:');
        $sheet->mergeCells('E5:F5');
        $sheet->setCellValue('G5', $employees->where('is_active', true)->sum('salary'));
        $sheet->getStyle('A5:G5')->getFont()->setBold(true);
        $sheet->getStyle('G5')->getNumberFormat()->setFormatCode('#,##0.00');

        // Table Headers
        $headers = ['Employee Name', 'Employee ID', 'Department', 'Position', 'Phone', 'Email', 'Salary', 'Status', 'Present Days', 'Absent Days', 'Leave Days', 'Join Date'];
        $col = 'A';
        foreach ($headers as $header) {
            $sheet->setCellValue($col . '7', $header);
            $col++;
        }
        $this->styleExcelTableHeader($sheet, 'A7:L7');

        // Data Rows
        $row = 8;
        foreach ($employees as $employee) {
            $att = $attendanceCounts->get($employee->id);
            $sheet->setCellValue('A' . $row, $employee->name);
            $sheet->setCellValue('B' . $row, $employee->employee_id ?? '');
            $sheet->setCellValue('C' . $row, $employee->departmentModel->name ?? 'N/A');
            $sheet->setCellValue('D' . $row, $employee->position ?? $employee->designation ?? 'N/A');
            $sheet->setCellValue('E' . $row, $employee->phone ?? '');
            $sheet->setCellValue('F' . $row, $employee->email ?? '');
            $sheet->setCellValue('G' . $row, $employee->salary);
            $sheet->setCellValue('H' . $row, $employee->is_active ? 'Active' : 'Inactive');
            $sheet->setCellValue('I' . $row, $att ? $att->present_days : 0);
            $sheet->setCellValue('J' . $row, $att ? $att->absent_days : 0);
            $sheet->setCellValue('K' . $row, $att ? $att->leave_days : 0);
            $sheet->setCellValue('L' . $row, $employee->joining_date ? $employee->joining_date->toDateString() : 'N/A');
            $row++;
        }

        // Total Row
        $sheet->setCellValue('A' . $row, 'TOTAL');
        $sheet->setCellValue('G' . $row, $employees->sum('salary'));
        $sheet->setCellValue('I' . $row, $attendanceCounts->sum('present_days'));
        $sheet->setCellValue('J' . $row, $attendanceCounts->sum('absent_days'));
        $sheet->setCellValue('K' . $row, $attendanceCounts->sum('leave_days'));
        $sheet->getStyle('A' . $row . ':L' . $row)->getFont()->setBold(true);

        $this->autoSizeColumns($sheet, 'A', 'L');
        $sheet->getStyle('G8:G' . $row)->getNumberFormat()->setFormatCode('#,##0.00');

        return $this->downloadExcel($spreadsheet, 'employee-report-' . $month->format('Y-m'));
    }

    // ==========================================
    // IRD COMPLIANCE REPORTS
    // ==========================================

    public function vatReturn(Request $request)
    {
        $companyId = Auth::user()->company_id;
        $company = Auth::user()->company;

        $fromDate = $request->from_date ? Carbon::parse($request->from_date) : Carbon::now()->startOfMonth();
        $toDate = $request->to_date ? Carbon::parse($request->to_date) : Carbon::now()->endOfMonth();

        // UPDATED: Sales summary from BOTH bills and jobs
        $billSalesData = Bill::where('company_id', $companyId)
            ->whereBetween('bill_date', [$fromDate, $toDate])
            ->where('status', '!=', 'cancelled')
            ->select(
                DB::raw('COUNT(*) as total_invoices'),
                DB::raw('SUM(subtotal) as total_taxable_sales'),
                DB::raw('SUM(tax_amount) as total_output_vat'),
                DB::raw('SUM(total_amount) as total_sales')
            )
            ->first();

        $jobSalesData = Job::where('company_id', $companyId)
            ->whereBetween('bill_date', [$fromDate, $toDate])
            ->where('status', '!=', 'cancelled')
            ->select(
                DB::raw('COUNT(*) as total_invoices'),
                DB::raw('SUM(subtotal) as total_taxable_sales'),
                DB::raw('SUM(tax_amount) as total_output_vat'),
                DB::raw('SUM(total_amount) as total_sales')
            )
            ->first();

        // Combine sales data
        $salesData = (object)[
            'total_invoices' => ($billSalesData->total_invoices ?? 0) + ($jobSalesData->total_invoices ?? 0),
            'total_taxable_sales' => ($billSalesData->total_taxable_sales ?? 0) + ($jobSalesData->total_taxable_sales ?? 0),
            'total_output_vat' => ($billSalesData->total_output_vat ?? 0) + ($jobSalesData->total_output_vat ?? 0),
            'total_sales' => ($billSalesData->total_sales ?? 0) + ($jobSalesData->total_sales ?? 0),
        ];

        // UPDATED: Exempt/Zero-rated sales from BOTH
        $billExemptSales = DB::table('bill_items')
            ->join('bills', 'bill_items.bill_id', '=', 'bills.id')
            ->where('bills.company_id', $companyId)
            ->whereBetween('bills.bill_date', [$fromDate, $toDate])
            ->where('bills.status', '!=', 'cancelled')
            ->where('bill_items.tax_rate', 0)
            ->sum(DB::raw('bill_items.quantity * bill_items.unit_price'));

        $jobExemptSales = DB::table('job_items')
            ->join('jobs', 'job_items.job_id', '=', 'jobs.id')
            ->where('jobs.company_id', $companyId)
            ->whereBetween('jobs.bill_date', [$fromDate, $toDate])
            ->where('jobs.status', '!=', 'cancelled')
            ->where('job_items.tax_rate', 0)
            ->sum(DB::raw('job_items.quantity * job_items.unit_price'));

        $exemptSales = $billExemptSales + $jobExemptSales;

        // Purchase summary (unchanged)
        $purchaseData = Purchase::where('company_id', $companyId)
            ->whereBetween('purchase_date', [$fromDate, $toDate])
            ->select(
                DB::raw('COUNT(*) as total_purchases'),
                DB::raw('SUM(subtotal) as total_taxable_purchases'),
                DB::raw('SUM(tax_amount) as total_input_vat'),
                DB::raw('SUM(total_amount) as total_purchases_amount')
            )
            ->first();

        // Credit notes (sales returns) - unchanged
        $creditNoteTotal = CreditNote::where('company_id', $companyId)
            ->whereBetween('credit_note_date', [$fromDate, $toDate])
            ->sum('total_amount');

        $creditNoteTax = CreditNote::where('company_id', $companyId)
            ->whereBetween('credit_note_date', [$fromDate, $toDate])
            ->sum('tax_amount');

        // Debit notes (purchase returns) - unchanged
        $debitNoteTotal = DebitNote::where('company_id', $companyId)
            ->whereBetween('debit_note_date', [$fromDate, $toDate])
            ->sum('total_amount');

        $debitNoteTax = DebitNote::where('company_id', $companyId)
            ->whereBetween('debit_note_date', [$fromDate, $toDate])
            ->sum('tax_amount');

        // Net VAT calculation
        $netOutputVat = ($salesData->total_output_vat ?? 0) - ($creditNoteTax ?? 0);
        $netInputVat = ($purchaseData->total_input_vat ?? 0) - ($debitNoteTax ?? 0);
        $vatPayable = $netOutputVat - $netInputVat;

        return view('reports.vat-return', compact(
            'company',
            'fromDate',
            'toDate',
            'salesData',
            'exemptSales',
            'purchaseData',
            'creditNoteTotal',
            'creditNoteTax',
            'debitNoteTotal',
            'debitNoteTax',
            'netOutputVat',
            'netInputVat',
            'vatPayable'
        ));
    }

    public function purchaseRegister(Request $request)
    {
        $companyId = auth()->user()->company_id;
        $fromDate = $request->from_date ? Carbon::parse($request->from_date) : Carbon::now()->startOfMonth();
        $toDate = $request->to_date ? Carbon::parse($request->to_date) : Carbon::now()->endOfMonth();

        $purchases = Purchase::where('company_id', $companyId)
            ->whereBetween('purchase_date', [$fromDate, $toDate])
            ->with('items')
            ->orderBy('purchase_date')
            ->orderBy('purchase_number')
            ->get();

        return view('reports.purchase-register', compact('purchases', 'fromDate', 'toDate'));
    }

    public function purchaseRegisterExcel(Request $request)
    {
        $companyId = Auth::user()->company_id;
        $company = Auth::user()->company;
        $fromDate = $request->from_date ? Carbon::parse($request->from_date) : Carbon::now()->startOfMonth();
        $toDate = $request->to_date ? Carbon::parse($request->to_date) : Carbon::now()->endOfMonth();

        $purchases = Purchase::where('company_id', $companyId)
            ->whereBetween('purchase_date', [$fromDate, $toDate])
            ->with('items')
            ->orderBy('purchase_date')
            ->orderBy('purchase_number')
            ->get();

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Purchase Register');

        $sheet->setCellValue('A1', $company->name ?? 'Company');
        $sheet->mergeCells('A1:J1');
        $this->styleExcelHeader($sheet, 'A1:J1');

        $sheet->setCellValue('A2', 'IRD Purchase Register');
        $sheet->mergeCells('A2:J2');
        $sheet->getStyle('A2:J2')->applyFromArray([
            'font' => ['bold' => true, 'size' => 12],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);

        $sheet->setCellValue('A3', 'Period: ' . $fromDate->toDateString() . ' to ' . $toDate->toDateString());
        $sheet->mergeCells('A3:J3');
        $sheet->getStyle('A3')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $headers = ['S.N.', 'Date (AD)', 'Date (BS)', 'Purchase No.', 'Supplier Name', 'PAN No.', 'Taxable Amount', 'Tax Amount', 'Total Amount', 'Payment Status'];
        $col = 'A';
        foreach ($headers as $header) {
            $sheet->setCellValue($col . '5', $header);
            $col++;
        }
        $this->styleExcelTableHeader($sheet, 'A5:J5');

        $row = 6;
        $sn = 1;
        foreach ($purchases as $purchase) {
            $sheet->setCellValue('A' . $row, $sn++);
            $sheet->setCellValue('B' . $row, $purchase->purchase_date->toDateString());
            $sheet->setCellValue('C' . $row, nepali_date($purchase->purchase_date));
            $sheet->setCellValue('D' . $row, $purchase->purchase_number);
            $sheet->setCellValue('E' . $row, $purchase->supplier_name);
            $sheet->setCellValue('F' . $row, $purchase->supplier_pan ?? $purchase->supplier_gstin ?? '');
            $sheet->setCellValue('G' . $row, $purchase->subtotal);
            $sheet->setCellValue('H' . $row, $purchase->tax_amount);
            $sheet->setCellValue('I' . $row, $purchase->total_amount);
            $sheet->setCellValue('J' . $row, ucfirst($purchase->payment_status));
            $row++;
        }

        $sheet->setCellValue('A' . $row, 'TOTAL');
        $sheet->setCellValue('G' . $row, $purchases->sum('subtotal'));
        $sheet->setCellValue('H' . $row, $purchases->sum('tax_amount'));
        $sheet->setCellValue('I' . $row, $purchases->sum('total_amount'));
        $sheet->getStyle('A' . $row . ':J' . $row)->getFont()->setBold(true);

        $this->autoSizeColumns($sheet, 'A', 'J');
        $sheet->getStyle('G6:I' . $row)->getNumberFormat()->setFormatCode('#,##0.00');

        return $this->downloadExcel($spreadsheet, 'purchase-register-' . $fromDate->toDateString());
    }
}
