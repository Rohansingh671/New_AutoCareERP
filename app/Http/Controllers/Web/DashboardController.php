<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Bill;
use App\Models\Job;  // ✅ ADD THIS
use App\Models\Product;
use App\Models\Expense;
use App\Models\Income;
use App\Models\Customer;
use App\Models\Employee;
use App\Models\Attendance;
use App\Models\LeaveRequest;
use App\Models\Holiday;
use App\Models\Purchase;
use App\Models\Salary;
use App\Models\BankAccount;
use App\Models\Department;
use App\Models\EmiPayment;
use App\Models\Message;
use App\Models\PaymentVoucher;
use App\Models\DashboardConfig;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $companyId = $user->company_id;

        // Get active dashboard config or create default
        $dashboardConfig = DashboardConfig::where('user_id', $user->id)
            ->where('company_id', $companyId)
            ->where('is_active', true)
            ->first();

        // Get all user's saved dashboards
        $savedDashboards = DashboardConfig::where('user_id', $user->id)
            ->where('company_id', $companyId)
            ->orderBy('name')
            ->get();

        // Default widgets if no config exists
        $activeWidgets = $dashboardConfig
            ? $dashboardConfig->widgets
            : DashboardConfig::getTemplates()['default']['widgets'];

        // Available templates
        $templates = DashboardConfig::getTemplates();
        $availableWidgets = DashboardConfig::getAvailableWidgets();

        // Collect data for all visible widgets
        $widgetData = $this->collectWidgetData($activeWidgets, $companyId);

        // Current BS date and fiscal year
        $nepaliToday = nepali_today();
        $currentFiscalYear = fiscal_year();

        return view('dashboard', compact(
            'dashboardConfig',
            'savedDashboards',
            'activeWidgets',
            'templates',
            'availableWidgets',
            'widgetData',
            'nepaliToday',
            'currentFiscalYear'
        ));
    }

    /**
     * Collect data for all visible widgets
     */
    private function collectWidgetData(array $widgets, int $companyId): array
    {
        $data = [];
        $today = Carbon::today();
        $startOfMonth = Carbon::now()->startOfMonth();

        $visibleIds = collect($widgets)->where('visible', true)->pluck('id')->toArray();

        // ========================================
        // SALES STATS (Combined Bills + Jobs)
        // ========================================

        // Today's sales (Product + Service)
        if (in_array('today_sales', $visibleIds)) {
            $data['today_sales'] = Bill::where('company_id', $companyId)
                ->whereDate('bill_date', $today)
                ->where('status', '!=', 'cancelled')
                ->sum('total_amount');

            $data['today_service_sales'] = Job::where('company_id', $companyId)
                ->whereDate('bill_date', $today)
                ->where('status', '!=', 'cancelled')
                ->sum('total_amount');
        }

        // Monthly sales (Product + Service)
        if (in_array('monthly_sales', $visibleIds)) {
            $data['monthly_sales'] = Bill::where('company_id', $companyId)
                ->whereBetween('bill_date', [$startOfMonth, $today])
                ->where('status', '!=', 'cancelled')
                ->sum('total_amount');

            $data['monthly_service_sales'] = Job::where('company_id', $companyId)
                ->whereBetween('bill_date', [$startOfMonth, $today])
                ->where('status', '!=', 'cancelled')
                ->sum('total_amount');
        }

        // Total bills (Product Bills + Job Bills)
        if (in_array('total_bills', $visibleIds)) {
            $data['total_bills'] = Bill::where('company_id', $companyId)->count();
            $data['total_jobs'] = Job::where('company_id', $companyId)->count();
        }

        // Pending amount (Product + Service)
        if (in_array('pending_amount', $visibleIds)) {
            $data['pending_amount'] = Bill::where('company_id', $companyId)
                ->whereIn('payment_status', ['unpaid', 'partial'])
                ->where('status', '!=', 'cancelled')
                ->selectRaw('SUM(total_amount - paid_amount) as pending')
                ->value('pending') ?? 0;

            $data['pending_bills'] = Bill::where('company_id', $companyId)
                ->whereIn('payment_status', ['unpaid', 'partial'])
                ->where('status', '!=', 'cancelled')
                ->count();

            $data['pending_job_amount'] = Job::where('company_id', $companyId)
                ->whereIn('payment_status', ['unpaid', 'partial'])
                ->where('status', '!=', 'cancelled')
                ->selectRaw('SUM(total_amount - paid_amount) as pending')
                ->value('pending') ?? 0;

            $data['pending_jobs'] = Job::where('company_id', $companyId)
                ->whereIn('payment_status', ['unpaid', 'partial'])
                ->where('status', '!=', 'cancelled')
                ->count();
        }

        // ========================================
        // PRODUCT STATS
        // ========================================

        // Total products
        if (in_array('total_products', $visibleIds)) {
            $data['total_products'] = Product::where('company_id', $companyId)->count();
        }

        // Low stock
        if (in_array('low_stock', $visibleIds) || in_array('low_stock_list', $visibleIds)) {
            $data['low_stock'] = Product::where('company_id', $companyId)
                ->whereRaw('stock_quantity <= min_stock_level')
                ->where('stock_quantity', '>', 0)
                ->count();
            $data['low_stock_products'] = Product::where('company_id', $companyId)
                ->whereRaw('stock_quantity <= min_stock_level')
                ->where('stock_quantity', '>', 0)
                ->take(10)
                ->get();
        }

        // Out of stock
        if (in_array('out_of_stock', $visibleIds)) {
            $data['out_of_stock'] = Product::where('company_id', $companyId)
                ->where('is_active', true)
                ->where('stock_quantity', '<=', 0)
                ->count();
        }

        // Stock value
        if (in_array('stock_value', $visibleIds)) {
            $data['stock_value'] = Product::where('company_id', $companyId)
                ->where('is_active', true)
                ->selectRaw('SUM(stock_quantity * purchase_price) as total')
                ->value('total') ?? 0;
        }

        // ========================================
        // CUSTOMER STATS
        // ========================================

        // Total customers
        if (in_array('total_customers', $visibleIds)) {
            $data['total_customers'] = Customer::where('company_id', $companyId)->count();
        }

        // ========================================
        // FINANCIAL STATS
        // ========================================

        // Income (Product + Service)
        if (in_array('total_income', $visibleIds) || in_array('net_profit', $visibleIds) || in_array('income_expense_chart', $visibleIds)) {
            $data['total_income'] = Bill::where('company_id', $companyId)
                ->where('status', '!=', 'cancelled')
                ->whereBetween('bill_date', [$startOfMonth, $today])
                ->sum('total_amount');

            $data['total_income'] += Job::where('company_id', $companyId)
                ->where('status', '!=', 'cancelled')
                ->whereBetween('bill_date', [$startOfMonth, $today])
                ->sum('total_amount');
        }

        // Expenses
        if (in_array('total_expenses', $visibleIds) || in_array('net_profit', $visibleIds) || in_array('income_expense_chart', $visibleIds)) {
            $data['total_expenses'] = Expense::where('company_id', $companyId)
                ->whereBetween('expense_date', [$startOfMonth, $today])
                ->sum('amount');
        }

        // Net profit
        if (in_array('net_profit', $visibleIds)) {
            $data['net_profit'] = ($data['total_income'] ?? 0) - ($data['total_expenses'] ?? 0);
        }

        // Bank balance
        if (in_array('bank_balance', $visibleIds)) {
            $data['bank_balance'] = BankAccount::where('company_id', $companyId)
                ->where('is_active', true)
                ->sum('current_balance');
        }

        // ========================================
        // EMPLOYEE STATS
        // ========================================

        // Total employees
        if (in_array('total_employees', $visibleIds)) {
            $data['total_employees'] = Employee::where('company_id', $companyId)
                ->where('is_active', true)
                ->count();
        }

        // Present today
        if (in_array('present_today', $visibleIds)) {
            $data['present_today'] = Attendance::whereHas('employee', fn($q) => $q->where('company_id', $companyId))
                ->whereDate('date', $today)
                ->where('status', 'present')
                ->count();
        }

        // Pending leaves
        if (in_array('pending_leaves', $visibleIds)) {
            $data['pending_leaves'] = LeaveRequest::where('company_id', $companyId)
                ->where('status', 'pending')
                ->count();
        }

        // Monthly payroll
        if (in_array('monthly_payroll', $visibleIds)) {
            $data['monthly_payroll'] = Salary::where('company_id', $companyId)
                ->where('month', $today->month)
                ->where('year', $today->year)
                ->sum('net_salary');
        }

        // ========================================
        // CHARTS (Combined Product + Service)
        // ========================================

        // Sales Chart (Last 7 days - Product + Service)
        if (in_array('sales_chart', $visibleIds)) {
            $chartLabels = [];
            $productSales = [];
            $serviceSales = [];
            for ($i = 6; $i >= 0; $i--) {
                $date = Carbon::now()->subDays($i);
                $chartLabels[] = $date->format('D');
                $productSales[] = Bill::where('company_id', $companyId)
                    ->whereDate('bill_date', $date)
                    ->where('status', '!=', 'cancelled')
                    ->sum('total_amount');
                $serviceSales[] = Job::where('company_id', $companyId)
                    ->whereDate('bill_date', $date)
                    ->where('status', '!=', 'cancelled')
                    ->sum('total_amount');
            }
            $data['sales_chart_labels'] = $chartLabels;
            $data['sales_chart_product'] = $productSales;
            $data['sales_chart_service'] = $serviceSales;
        }

        // Monthly Trend (Last 6 months - Product + Service)
        if (in_array('monthly_trend', $visibleIds)) {
            $monthLabels = [];
            $monthProduct = [];
            $monthService = [];
            for ($i = 5; $i >= 0; $i--) {
                $month = Carbon::now()->subMonths($i);
                $monthLabels[] = $month->format('M');
                $monthProduct[] = Bill::where('company_id', $companyId)
                    ->where('status', '!=', 'cancelled')
                    ->whereMonth('bill_date', $month->month)
                    ->whereYear('bill_date', $month->year)
                    ->sum('total_amount');
                $monthService[] = Job::where('company_id', $companyId)
                    ->where('status', '!=', 'cancelled')
                    ->whereMonth('bill_date', $month->month)
                    ->whereYear('bill_date', $month->year)
                    ->sum('total_amount');
            }
            $data['monthly_labels'] = $monthLabels;
            $data['monthly_product'] = $monthProduct;
            $data['monthly_service'] = $monthService;
        }

        // Category Distribution (Product Categories + Services)
        if (in_array('category_distribution', $visibleIds)) {
            $catLabels = [];
            $catValues = [];

            // Get product categories
            $productCategories = DB::table('bill_items')
                ->join('bills', 'bill_items.bill_id', '=', 'bills.id')
                ->join('products', 'bill_items.product_id', '=', 'products.id')
                ->leftJoin('product_categories', 'products.category_id', '=', 'product_categories.id')
                ->where('bills.company_id', $companyId)
                ->where('bills.status', '!=', 'cancelled')
                ->whereBetween('bills.bill_date', [$startOfMonth, $today])
                ->select('product_categories.name as category', DB::raw('SUM(bill_items.total) as total'))
                ->groupBy('product_categories.name')
                ->orderByDesc('total')
                ->take(5)
                ->get();

            foreach ($productCategories as $cat) {
                $catLabels[] = $cat->category ?? 'Uncategorized';
                $catValues[] = $cat->total;
            }

            // Add Service category
            $serviceTotal = Job::where('company_id', $companyId)
                ->where('status', '!=', 'cancelled')
                ->whereBetween('bill_date', [$startOfMonth, $today])
                ->sum('total_amount');

            if ($serviceTotal > 0) {
                $catLabels[] = 'Services';
                $catValues[] = $serviceTotal;
            }

            $data['category_labels'] = $catLabels;
            $data['category_values'] = $catValues;
        }

        // Income vs Expense Chart
        if (in_array('revenue_expense', $visibleIds) || in_array('income_expense_chart', $visibleIds)) {
            $ieLabels = [];
            $incomeData = [];
            $expenseData = [];
            for ($i = 5; $i >= 0; $i--) {
                $month = Carbon::now()->subMonths($i);
                $ieLabels[] = $month->format('M');

                $productIncome = Bill::where('company_id', $companyId)
                    ->where('status', '!=', 'cancelled')
                    ->whereMonth('bill_date', $month->month)
                    ->whereYear('bill_date', $month->year)
                    ->sum('total_amount');

                $serviceIncome = Job::where('company_id', $companyId)
                    ->where('status', '!=', 'cancelled')
                    ->whereMonth('bill_date', $month->month)
                    ->whereYear('bill_date', $month->year)
                    ->sum('total_amount');

                $incomeData[] = $productIncome + $serviceIncome;
                $expenseData[] = Expense::where('company_id', $companyId)
                    ->whereMonth('expense_date', $month->month)
                    ->whereYear('expense_date', $month->year)
                    ->sum('amount');
            }
            $data['ie_chart_labels'] = $ieLabels;
            $data['ie_chart_income'] = $incomeData;
            $data['ie_chart_expense'] = $expenseData;
        }

        // Expense Category Chart
        if (in_array('expense_category_chart', $visibleIds)) {
            $expByCategory = Expense::where('company_id', $companyId)
                ->whereBetween('expense_date', [$startOfMonth, $today])
                ->select('category', DB::raw('SUM(amount) as total'))
                ->groupBy('category')
                ->orderByDesc('total')
                ->take(6)
                ->get();
            $data['expense_cat_labels'] = $expByCategory->pluck('category')->toArray();
            $data['expense_cat_data'] = $expByCategory->pluck('total')->toArray();
        }

        // Profit Trend Chart
        if (in_array('profit_trend', $visibleIds)) {
            $profitLabels = [];
            $profitValues = [];
            for ($i = 6; $i >= 0; $i--) {
                $month = Carbon::now()->subMonths($i);
                $profitLabels[] = $month->format('M');

                $productIncome = Bill::where('company_id', $companyId)
                    ->where('status', '!=', 'cancelled')
                    ->whereMonth('bill_date', $month->month)
                    ->whereYear('bill_date', $month->year)
                    ->sum('total_amount');

                $serviceIncome = Job::where('company_id', $companyId)
                    ->where('status', '!=', 'cancelled')
                    ->whereMonth('bill_date', $month->month)
                    ->whereYear('bill_date', $month->year)
                    ->sum('total_amount');

                $totalIncome = $productIncome + $serviceIncome;
                $totalExpense = Expense::where('company_id', $companyId)
                    ->whereMonth('expense_date', $month->month)
                    ->whereYear('expense_date', $month->year)
                    ->sum('amount');

                $profitValues[] = $totalIncome - $totalExpense;
            }
            $data['profit_labels'] = $profitLabels;
            $data['profit_values'] = $profitValues;
        }

        // Attendance Chart
        if (in_array('attendance_chart', $visibleIds)) {
            $attLabels = [];
            $attData = [];
            for ($i = 6; $i >= 0; $i--) {
                $date = Carbon::now()->subDays($i);
                $attLabels[] = $date->format('D');
                $attData[] = Attendance::whereHas('employee', fn($q) => $q->where('company_id', $companyId))
                    ->whereDate('date', $date)
                    ->where('status', 'present')
                    ->count();
            }
            $data['att_chart_labels'] = $attLabels;
            $data['att_chart_data'] = $attData;
        }

        // Department Chart
        if (in_array('department_chart', $visibleIds)) {
            $deptData = Department::where('company_id', $companyId)
                ->withCount(['employees' => fn($q) => $q->where('is_active', true)])
                ->having('employees_count', '>', 0)
                ->get();
            $data['dept_chart_labels'] = $deptData->pluck('name')->toArray();
            $data['dept_chart_data'] = $deptData->pluck('employees_count')->toArray();
        }

        // ========================================
        // TABLES & LISTS (Combined)
        // ========================================

        // Top Products (Combined: Regular Products + Service Products)
        if (in_array('top_products', $visibleIds)) {
            // 1. Get regular products from bill_items (with product_id)
            $regularProducts = DB::table('bill_items')
                ->join('bills', 'bill_items.bill_id', '=', 'bills.id')
                ->join('products', 'bill_items.product_id', '=', 'products.id')
                ->where('bills.company_id', $companyId)
                ->where('bills.status', '!=', 'cancelled')
                ->select(
                    'products.id',
                    'products.name',
                    'products.selling_price',
                    DB::raw('SUM(bill_items.quantity) as sold_count'),
                    DB::raw('SUM(bill_items.total) as total_amount'),
                    DB::raw('"regular" as source')
                )
                ->groupBy('products.id', 'products.name', 'products.selling_price')
                ->get();

            // 2. Get service products from job_items (with product_id if available)
            $serviceProducts = DB::table('job_items')
                ->join('jobs', 'job_items.job_id', '=', 'jobs.id')
                ->leftJoin('products', 'job_items.product_id', '=', 'products.id')
                ->where('jobs.company_id', $companyId)
                ->where('jobs.status', '!=', 'cancelled')
                ->select(
                    'job_items.product_id as id',
                    DB::raw('COALESCE(products.name, job_items.product_name) as name'),
                    DB::raw('COALESCE(products.selling_price, 0) as selling_price'),
                    DB::raw('SUM(job_items.quantity) as sold_count'),
                    DB::raw('SUM(job_items.total) as total_amount'),
                    DB::raw('"service" as source')
                )
                ->groupBy('job_items.product_id', 'products.name', 'products.selling_price', 'job_items.product_name')
                ->get();

            // 3. Merge both collections and sort by sold_count
            $allProducts = $regularProducts->concat($serviceProducts)
                ->sortByDesc('sold_count')
                ->take(5)
                ->values();

            $data['top_products'] = $allProducts;
        }

        // Top Customers
        if (in_array('top_customers', $visibleIds)) {
            $data['top_customers'] = Customer::where('company_id', $companyId)
                ->withSum(['bills' => fn($q) => $q->where('status', '!=', 'cancelled')], 'total_amount')
                ->orderByDesc('bills_sum_total_amount')
                ->take(5)
                ->get();
        }

        // Recent Bills (Product Sales)
        if (in_array('recent_bills', $visibleIds)) {
            $data['recent_bills'] = Bill::where('company_id', $companyId)
                ->latest('bill_date')
                ->take(5)
                ->get();
        }

        // Recent Jobs (Service Sales)
        if (in_array('recent_jobs', $visibleIds)) {
            $data['recent_jobs'] = Job::where('company_id', $companyId)
                ->latest('bill_date')
                ->take(5)
                ->get();
        }

        // Overdue Bills
        if (in_array('overdue_bills', $visibleIds)) {
            $data['overdue_bills'] = Bill::where('company_id', $companyId)
                ->where('status', '!=', 'cancelled')
                ->whereIn('payment_status', ['unpaid', 'partial'])
                ->whereNotNull('due_date')
                ->where('due_date', '<', $today)
                ->latest('due_date')
                ->take(5)
                ->get();
        }

        // Recent Expenses
        if (in_array('recent_expenses', $visibleIds)) {
            $data['recent_expenses'] = Expense::where('company_id', $companyId)
                ->latest('expense_date')
                ->take(5)
                ->get();
        }

        // Recent Purchases
        if (in_array('recent_purchases', $visibleIds)) {
            $data['recent_purchases'] = Purchase::where('company_id', $companyId)
                ->latest('purchase_date')
                ->take(5)
                ->get();
        }

        // Recent Payments
        if (in_array('recent_payments', $visibleIds)) {
            $data['recent_payments'] = PaymentVoucher::where('company_id', $companyId)
                ->latest('date')
                ->take(5)
                ->get();
        }

        // Recent Leaves
        if (in_array('recent_leaves', $visibleIds)) {
            $data['recent_leaves'] = LeaveRequest::where('company_id', $companyId)
                ->with('employee')
                ->latest()
                ->take(5)
                ->get();
        }

        // Upcoming Holidays
        if (in_array('upcoming_holidays', $visibleIds)) {
            $data['upcoming_holidays'] = Holiday::where('company_id', $companyId)
                ->where('date', '>=', $today)
                ->orderBy('date')
                ->take(5)
                ->get();
        }

        return $data;
    }
    /**
     * Save dashboard configuration
     */
    public function saveConfig(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:100',
            'widgets' => 'required|array',
            'config_id' => 'nullable|integer',
        ]);

        $user = auth()->user();

        if ($request->config_id) {
            $config = DashboardConfig::where('id', $request->config_id)
                ->where('user_id', $user->id)
                ->firstOrFail();

            $config->update([
                'name' => $request->name,
                'widgets' => $request->widgets,
            ]);
        } else {
            // Deactivate other configs
            DashboardConfig::where('user_id', $user->id)
                ->where('company_id', $user->company_id)
                ->update(['is_active' => false]);

            $config = DashboardConfig::create([
                'user_id' => $user->id,
                'company_id' => $user->company_id,
                'name' => $request->name,
                'widgets' => $request->widgets,
                'is_active' => true,
            ]);
        }

        return response()->json(['success' => true, 'config_id' => $config->id]);
    }

    /**
     * Apply a pre-defined template
     */
    public function applyTemplate(Request $request)
    {
        $request->validate([
            'template' => 'required|string',
        ]);

        $templates = DashboardConfig::getTemplates();
        if (!isset($templates[$request->template])) {
            return back()->with('error', 'Template not found.');
        }

        $template = $templates[$request->template];
        $user = auth()->user();

        // Deactivate other configs
        DashboardConfig::where('user_id', $user->id)
            ->where('company_id', $user->company_id)
            ->update(['is_active' => false]);

        DashboardConfig::create([
            'user_id' => $user->id,
            'company_id' => $user->company_id,
            'name' => $template['name'],
            'template' => $request->template,
            'widgets' => $template['widgets'],
            'is_active' => true,
        ]);

        return redirect()->route('dashboard')->with('success', 'Dashboard template applied!');
    }

    /**
     * Activate a saved dashboard config
     */
    public function activateConfig(DashboardConfig $config)
    {
        $user = auth()->user();

        if ($config->user_id !== $user->id || $config->company_id !== $user->company_id) {
            abort(403);
        }

        DashboardConfig::where('user_id', $user->id)
            ->where('company_id', $user->company_id)
            ->update(['is_active' => false]);

        $config->update(['is_active' => true]);

        return redirect()->route('dashboard')->with('success', 'Dashboard switched!');
    }

    /**
     * Delete a saved dashboard config
     */
    public function deleteConfig(DashboardConfig $config)
    {
        if ($config->user_id !== auth()->id() || $config->company_id !== auth()->user()->company_id) {
            abort(403);
        }

        $wasActive = $config->is_active;
        $config->delete();

        // If deleted the active one, activate another or fallback to default
        if ($wasActive) {
            $next = DashboardConfig::where('user_id', auth()->id())
                ->where('company_id', auth()->user()->company_id)
                ->first();
            if ($next) {
                $next->update(['is_active' => true]);
            }
        }

        return response()->json(['success' => true]);
    }

    /**
     * Returns notification data as JSON for the header bell.
     */
    public function notificationsData()
    {
        $user = auth()->user();
        $companyId = $user->company_id;
        $notifications = [];
        $id = 0;
        $notificationSettings = $user->company?->settings['notification_settings'] ?? [];
        $notificationsEnabled = $notificationSettings['enabled'] ?? true;
        $notifyOutOfStock = $notificationsEnabled && ($notificationSettings['out_of_stock'] ?? true);
        $notifyLowStock = $notificationsEnabled && ($notificationSettings['low_stock'] ?? true);
        $notifyOverdueBills = $notificationsEnabled && ($notificationSettings['overdue_bills'] ?? true);
        $notifyDueToday = $notificationsEnabled && ($notificationSettings['due_today'] ?? true);
        $notifyEmiDue = $notificationsEnabled && ($notificationSettings['emi_due'] ?? true);
        $emiReminderDays = min(30, max(0, (int) ($notificationSettings['emi_reminder_days'] ?? 3)));
        $notifyChatMessages = $notificationsEnabled && ($notificationSettings['chat_messages'] ?? true);

        // 1. Out of stock products
        $outOfStock = $notifyOutOfStock
            ? Product::where('company_id', $companyId)
            ->where('is_active', true)
            ->where('stock_quantity', '<=', 0)
            ->take(5)
            ->get()
            : collect();

        foreach ($outOfStock as $product) {
            $notifications[] = [
                'id' => ++$id,
                'title' => $product->name,
                'message' => 'Out of stock — reorder now',
                'icon' => 'fa-box-open',
                'iconBg' => 'bg-red-100 dark:bg-red-900/30',
                'iconColor' => 'text-red-500',
                'url' => route('products.show', $product),
            ];
        }

        // 2. Low stock products
        $lowStock = $notifyLowStock
            ? Product::where('company_id', $companyId)
            ->where('is_active', true)
            ->whereRaw('stock_quantity > 0 AND stock_quantity <= min_stock_level')
            ->take(5)
            ->get()
            : collect();

        foreach ($lowStock as $product) {
            $notifications[] = [
                'id' => ++$id,
                'title' => $product->name,
                'message' => 'Low stock — ' . $product->stock_quantity . ' remaining (min: ' . $product->min_stock_level . ')',
                'icon' => 'fa-exclamation-triangle',
                'iconBg' => 'bg-yellow-100 dark:bg-yellow-900/30',
                'iconColor' => 'text-yellow-500',
                'url' => route('products.show', $product),
            ];
        }

        // 3. Overdue bills
        $overdueBills = $notifyOverdueBills
            ? Bill::where('company_id', $companyId)
            ->where('status', '!=', 'cancelled')
            ->whereIn('payment_status', ['unpaid', 'partial'])
            ->whereNotNull('due_date')
            ->where('due_date', '<', Carbon::today())
            ->latest('due_date')
            ->take(5)
            ->get()
            : collect();

        foreach ($overdueBills as $bill) {
            $daysOverdue = Carbon::today()->diffInDays($bill->due_date);
            $notifications[] = [
                'id' => ++$id,
                'title' => 'Invoice ' . $bill->bill_number,
                'message' => $bill->customer_name . ' — Rs. ' . number_format($bill->total_amount - $bill->paid_amount, 2) . ' overdue by ' . $daysOverdue . ' days',
                'icon' => 'fa-clock',
                'iconBg' => 'bg-red-100 dark:bg-red-900/30',
                'iconColor' => 'text-red-500',
                'url' => route('bills.show', $bill),
            ];
        }

        // 4. Pending (unpaid) bills due today
        $dueToday = $notifyDueToday
            ? Bill::where('company_id', $companyId)
            ->where('status', '!=', 'cancelled')
            ->whereIn('payment_status', ['unpaid', 'partial'])
            ->whereDate('due_date', Carbon::today())
            ->take(3)
            ->get()
            : collect();

        foreach ($dueToday as $bill) {
            $notifications[] = [
                'id' => ++$id,
                'title' => 'Invoice ' . $bill->bill_number . ' due today',
                'message' => $bill->customer_name . ' — Rs. ' . number_format($bill->total_amount - $bill->paid_amount, 2),
                'icon' => 'fa-calendar-day',
                'iconBg' => 'bg-blue-100 dark:bg-blue-900/30',
                'iconColor' => 'text-blue-500',
                'url' => route('bills.show', $bill),
            ];
        }

         // 5. EMI installments that are overdue or approaching their due date
        $emiPaymentsDue = $notifyEmiDue
            ? EmiPayment::query()
                ->whereHas('emi', fn($query) => $query
                    ->where('company_id', $user->getCompanyId())
                    ->whereNotIn('status', ['completed', 'cancelled']))
                ->with('emi:id,company_id,emi_number,party_name,type,status')
                ->whereIn('status', ['pending', 'overdue', 'partially_paid'])
                ->whereDate('due_date', '<=', Carbon::today()->addDays($emiReminderDays))
                ->orderBy('due_date')
                ->take(5)
                ->get()
            : collect();

        foreach ($emiPaymentsDue as $payment) {
            $dueDate = Carbon::parse($payment->due_date)->startOfDay();
            $daysUntilDue = (int) Carbon::today()->diffInDays($dueDate, false);

            if ($daysUntilDue < 0) {
                $timing = abs($daysUntilDue) . ' day' . (abs($daysUntilDue) === 1 ? '' : 's') . ' overdue';
                $iconBg = 'bg-red-100 dark:bg-red-900/30';
                $iconColor = 'text-red-500';
            } elseif ($daysUntilDue === 0) {
                $timing = 'due today';
                $iconBg = 'bg-orange-100 dark:bg-orange-900/30';
                $iconColor = 'text-orange-500';
            } else {
                $timing = 'due in ' . $daysUntilDue . ' day' . ($daysUntilDue === 1 ? '' : 's');
                $iconBg = 'bg-blue-100 dark:bg-blue-900/30';
                $iconColor = 'text-blue-500';
            }

            $notifications[] = [
                'id' => ++$id,
                'title' => 'EMI ' . $payment->emi->emi_number . ' installment #' . $payment->installment_number,
                'message' => $payment->emi->party_name . ' — Rs. '
                    . number_format($payment->balance_due, 2) . ' ' . $timing,
                'icon' => 'fa-calendar-check',
                'iconBg' => $iconBg,
                'iconColor' => $iconColor,
                'url' => route('emis.show', $payment->emi),
            ];
        }

        // 6. Unread chat messages (grouped by sender)
        $chatNotifications = $notifyChatMessages
            ? Message::whereNull('read_at')
            ->where('sender_id', '!=', $user->id)
            ->whereHas('conversation', function ($query) use ($companyId, $user) {
                $query->where('company_id', $companyId)
                    ->where(function ($q) use ($user) {
                        $q->where('user_one_id', $user->id)
                            ->orWhere('user_two_id', $user->id);
                    });
            })
            ->with('sender:id,name,avatar')
            ->latest('created_at')
            ->get()
            ->groupBy('sender_id')
            ->map(function ($messages) {
                $latestMessage = $messages->first();
                return [
                    'sender' => $latestMessage?->sender,
                    'latest_message' => $latestMessage,
                    'unread_count' => $messages->count(),
                ];
            })
            ->filter(fn($item) => $item['sender'] !== null)
            ->sortByDesc(fn($item) => $item['latest_message']?->created_at)
            ->take(5)
            ->values()
            : collect();

        foreach ($chatNotifications as $chatNotification) {
            $sender = $chatNotification['sender'];
            $latestMessage = $chatNotification['latest_message'];
            $preview = \Illuminate\Support\Str::limit($latestMessage->body ?? '', 80);

            $notifications[] = [
                'id' => ++$id,
                'title' => 'New message from ' . $sender->name,
                'message' => $chatNotification['unread_count'] > 1
                    ? $chatNotification['unread_count'] . ' unread messages. Latest: ' . $preview
                    : $preview,
                'icon' => 'fa-comments',
                'iconBg' => 'bg-indigo-100 dark:bg-indigo-900/30',
                'iconColor' => 'text-indigo-500',
                'url' => route('chat.index', ['user' => $sender->id]),
            ];
        }

        // Keep chat alerts on top for quick response.
        usort($notifications, function ($a, $b) {
            $aIsChat = ($a['icon'] ?? null) === 'fa-comments';
            $bIsChat = ($b['icon'] ?? null) === 'fa-comments';
            if ($aIsChat === $bIsChat) {
                return 0;
            }
            return $aIsChat ? -1 : 1;
        });

        $staticCount = count($outOfStock) + count($lowStock) + count($overdueBills)
            + count($dueToday) + count($emiPaymentsDue);
        $chatCount = $chatNotifications->count();
        $totalCount = $staticCount + $chatCount;

        $readAt = $user->notifications_read_at;
        $staticUnreadCount = $staticCount;
        if ($readAt && $readAt->diffInMinutes(now()) < 5) {
            $staticUnreadCount = 0;
        }
        $unreadCount = $staticUnreadCount + $chatCount;

        return response()->json([
            'notifications' => $notifications,
            'totalCount' => $totalCount,
            'unreadCount' => $unreadCount,
            'readAt' => $readAt ? $readAt->toIso8601String() : null,
        ]);
    }

    /**
     * Mark notifications as read
     */
    public function markNotificationsRead()
    {
        auth()->user()->update(['notifications_read_at' => now()]);
        return response()->json(['success' => true]);
    }

    /**
     * Dismiss all notifications
     */
    public function dismissNotifications()
    {
        auth()->user()->update(['notifications_read_at' => now()]);
        return response()->json(['success' => true]);
    }
}
