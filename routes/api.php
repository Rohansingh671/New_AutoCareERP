<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\CompanyController;
use App\Http\Controllers\Api\ProductCategoryController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\BillController;
use App\Http\Controllers\Api\QuotationController;
use App\Http\Controllers\Api\PurchaseController;
use App\Http\Controllers\Api\ExpenseController;
use App\Http\Controllers\Api\EmployeeController;
use App\Http\Controllers\Api\AttendanceController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\EmiController;
use App\Http\Controllers\Api\IncomeController;
use App\Http\Controllers\Api\CreditNoteController;
use App\Http\Controllers\Api\DebitNoteController;
use App\Http\Controllers\Api\CustomerController;
use App\Http\Controllers\Api\SupplierController;
use App\Http\Controllers\Api\AccountController;
use App\Http\Controllers\Api\JournalController;
use App\Http\Controllers\Api\BankAccountController;
use App\Http\Controllers\Api\PaymentVoucherController;
use App\Http\Controllers\Api\ReceiptVoucherController;
use App\Http\Controllers\Api\TdsController;
use App\Http\Controllers\Api\FixedAssetController;
use App\Http\Controllers\Api\SalaryController;
use App\Http\Controllers\Api\DepartmentController;
use App\Http\Controllers\Api\ShiftController;
use App\Http\Controllers\Api\WarrantyController;
use App\Http\Controllers\Api\EmiTemplateController;
use App\Http\Controllers\Api\SmsController;
use App\Http\Controllers\Api\CrmController;
use App\Http\Controllers\Api\SettingsController;
use App\Http\Controllers\Api\AuditLogController;
use App\Http\Controllers\Api\AccountingReportController;
use App\Http\Controllers\Api\PosController;
use App\Http\Controllers\Api\LeaveController;
use App\Http\Controllers\Api\LocationController;
use App\Http\Controllers\Api\StockTransferController;
use App\Http\Controllers\Api\StockAdjustmentController;
use App\Http\Controllers\Api\CategoryStockTransferController;
use App\Http\Controllers\Api\CategoryStockAdjustmentController;
use App\Http\Controllers\Api\BranchController;
use App\Http\Controllers\Api\BudgetController;
use App\Http\Controllers\Api\ReturnRegisterController;
use Illuminate\Support\Facades\Route;

// Language switch (works both authenticated and unauthenticated)
Route::post('/language/switch', function (\Illuminate\Http\Request $request) {
    $request->validate(['locale' => 'required|in:en,np']);

    $locale = $request->input('locale');
    session(['locale' => $locale]);

    if (auth()->check()) {
        auth()->user()->update(['locale' => $locale]);
    }

    app()->setLocale($locale);

    return response()->json([
        'message' => __('messages.language_switched'),
        'locale'  => $locale,
    ]);
});

// Public routes
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// Protected routes
Route::middleware('auth:sanctum')->group(function () {
    // Auth
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', [AuthController::class, 'user']);
    Route::put('/profile', [AuthController::class, 'updateProfile']);
    Route::put('/change-password', [AuthController::class, 'changePassword']);

    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index']);

    // Company
    Route::get('/company', [CompanyController::class, 'show']);
    Route::post('/company', [CompanyController::class, 'store']);
    Route::put('/company', [CompanyController::class, 'update']);

    // Product Categories — hierarchical tree system
    Route::get('/product-categories/tree', [ProductCategoryController::class, 'tree']);
    Route::post('/product-categories/reorder', [ProductCategoryController::class, 'reorder']);
    Route::patch('/product-categories/{productCategory}/move', [ProductCategoryController::class, 'move']);
    Route::patch('/product-categories/{productCategory}/toggle-active', [ProductCategoryController::class, 'toggleActive']);
    Route::get('/product-categories/{productCategory}/descendants', [ProductCategoryController::class, 'descendants']);
    Route::get('/product-categories/{productCategory}/ancestors', [ProductCategoryController::class, 'ancestors']);
    Route::get('/product-categories/{productCategory}/products', [ProductCategoryController::class, 'products']);
    Route::apiResource('product-categories', ProductCategoryController::class)->names('api.product-categories');

    // Products
    Route::get('/products/all', [ProductController::class, 'all']);
    Route::apiResource('products', ProductController::class)->names('api.products');

    // Bills
    Route::get('/bills/next-number', [BillController::class, 'getNextInvoiceNumber']);
    Route::patch('/bills/{bill}/status', [BillController::class, 'updateStatus']);
    Route::get('/bills/{bill}/pdf', [BillController::class, 'generatePdf']);
    Route::apiResource('bills', BillController::class)->names('api.bills');

    // Quotations
    Route::get('/quotations/next-number', [QuotationController::class, 'getNextQuotationNumber']);
    Route::get('/quotations/{quotation}/pdf', [QuotationController::class, 'generatePdf']);
    Route::post('/quotations/{quotation}/convert-to-bill', [QuotationController::class, 'convertToBill']);
    Route::apiResource('quotations', QuotationController::class)->names('api.quotations');

    // Purchases
    Route::apiResource('purchases', PurchaseController::class)->names('api.purchases');

    // Expenses
    Route::get('/expenses/categories', [ExpenseController::class, 'categories']);
    Route::get('/expenses/summary', [ExpenseController::class, 'summary']);
    Route::apiResource('expenses', ExpenseController::class)->names('api.expenses');

    // Employees
    Route::get('/employees/all', [EmployeeController::class, 'all']);
    Route::apiResource('employees', EmployeeController::class)->names('api.employees');

    // Attendances
    Route::post('/attendances/bulk', [AttendanceController::class, 'bulkStore']);
    Route::get('/attendances/by-date', [AttendanceController::class, 'getByDate']);
    Route::apiResource('attendances', AttendanceController::class)->names('api.attendances');

    // Reports
    Route::get('/reports/sales', [ReportController::class, 'salesReport']);
    Route::get('/reports/sales/pdf', [ReportController::class, 'salesReportPdf']);
    Route::get('/reports/expenses', [ReportController::class, 'expenseReport']);
    Route::get('/reports/expenses/pdf', [ReportController::class, 'expenseReportPdf']);

    // EMIs (Loan Management)
    Route::get('/emis/next-number', [EmiController::class, 'getNextEmiNumber']);
    Route::post('/emis/calculate', [EmiController::class, 'calculate']);
    Route::get('/emis/summary', [EmiController::class, 'summary']);
    Route::patch('/emis/{emi}/status', [EmiController::class, 'updateStatus']);
    Route::get('/emis/{emi}/schedule', [EmiController::class, 'schedule']);
    Route::post('/emis/{emi}/payments/{payment}', [EmiController::class, 'recordPayment']);
    Route::apiResource('emis', EmiController::class)->names('api.emis');

    // Incomes
    Route::apiResource('incomes', IncomeController::class)->names('api.incomes');

    // Credit Notes
    Route::apiResource('credit-notes', CreditNoteController::class)->names('api.credit-notes');

    // Debit Notes
    Route::apiResource('debit-notes', DebitNoteController::class)->names('api.debit-notes');

    // Customers
    Route::get('/customers/all', [CustomerController::class, 'all']);
    Route::apiResource('customers', CustomerController::class)->names('api.customers');

    // Suppliers
    Route::get('/suppliers/all', [SupplierController::class, 'all']);
    Route::apiResource('suppliers', SupplierController::class)->names('api.suppliers');

    // Chart of Accounts
    Route::get('/accounts/tree', [AccountController::class, 'tree']);
    Route::apiResource('accounts', AccountController::class)->names('api.accounts');

    // Journal Entries
    Route::apiResource('journal-entries', JournalController::class)->names('api.journal-entries');

    // Bank Accounts
    Route::apiResource('bank-accounts', BankAccountController::class)->names('api.bank-accounts');

    // Payment Vouchers
    Route::apiResource('payment-vouchers', PaymentVoucherController::class)->names('api.payment-vouchers');

    // Receipt Vouchers
    Route::apiResource('receipt-vouchers', ReceiptVoucherController::class)->names('api.receipt-vouchers');

    // TDS Entries
    Route::get('/tds/summary', [TdsController::class, 'summary']);
    Route::apiResource('tds', TdsController::class)->names('api.tds');

    // Fixed Assets
    Route::post('/fixed-assets/{fixedAsset}/depreciate', [FixedAssetController::class, 'depreciate']);
    Route::apiResource('fixed-assets', FixedAssetController::class)->names('api.fixed-assets');

    // Salaries
    Route::patch('/salaries/{salary}/mark-paid', [SalaryController::class, 'markPaid']);
    Route::apiResource('salaries', SalaryController::class)->names('api.salaries')->except(['destroy']);

    // Departments
    Route::apiResource('departments', DepartmentController::class)->names('api.departments');

    // Shifts
    Route::apiResource('shifts', ShiftController::class)->names('api.shifts');

    // Warranty Claims
    Route::apiResource('warranty-claims', WarrantyController::class)->names('api.warranty-claims')->except(['destroy']);

    // EMI Templates
    Route::post('/emi-templates/calculate', [EmiTemplateController::class, 'calculate']);
    Route::apiResource('emi-templates', EmiTemplateController::class)->names('api.emi-templates');

    // SMS
    Route::get('/sms', [SmsController::class, 'index']);
    Route::post('/sms/send', [SmsController::class, 'send']);
    Route::get('/sms/{sms}', [SmsController::class, 'show']);

    // CRM
    Route::get('/crm/contacts', [CrmController::class, 'contacts']);
    Route::post('/crm/contacts', [CrmController::class, 'storeContact']);
    Route::get('/crm/contacts/{contact}', [CrmController::class, 'showContact']);
    Route::get('/crm/deals', [CrmController::class, 'deals']);
    Route::post('/crm/deals', [CrmController::class, 'storeDeal']);
    Route::get('/crm/deals/{deal}', [CrmController::class, 'showDeal']);
    Route::put('/crm/deals/{deal}', [CrmController::class, 'updateDeal']);

    // Settings
    Route::get('/settings', [SettingsController::class, 'show']);
    Route::put('/settings', [SettingsController::class, 'update']);
    Route::post('/settings/logo', [SettingsController::class, 'updateLogo']);

    // Audit Logs
    Route::get('/audit-logs', [AuditLogController::class, 'index']);

     // Accounting Reports
    Route::get('/accounting-reports/trial-balance', [AccountingReportController::class, 'trialBalance']);
    Route::get('/accounting-reports/balance-sheet', [AccountingReportController::class, 'balanceSheet']);
    Route::get('/accounting-reports/profit-loss', [AccountingReportController::class, 'profitLoss']);
    Route::get('/accounting-reports/receivable-aging', [AccountingReportController::class, 'receivableAging']);
    Route::get('/accounting-reports/payable-aging', [AccountingReportController::class, 'payableAging']);
    Route::get('/accounting-reports/cash-flow', [AccountingReportController::class, 'cashFlow']);
    Route::get('/accounting-reports/ratio-analysis', [AccountingReportController::class, 'ratioAnalysis']);
    Route::get('/accounting-reports/framework-profile', [AccountingReportController::class, 'frameworkProfile']);
    Route::put('/accounting-reports/framework-profile', [AccountingReportController::class, 'updateFrameworkProfile']);
    Route::get('/accounting-reports/financial-report-pack', [AccountingReportController::class, 'financialReportPack']);
    Route::put('/accounting-reports/financial-report-pack/notes', [AccountingReportController::class, 'updateFinancialReportNotes']);
    Route::get('/accounting-reports/cash-flow', [AccountingReportController::class, 'cashFlow'])
        ->middleware('permission:cash-flow.view,reports.view,reports.export');
    Route::get('/accounting-reports/ratio-analysis', [AccountingReportController::class, 'ratioAnalysis'])
        ->middleware('permission:ratio-analysis.view,reports.view,reports.export');
    Route::get('/accounting-reports/framework-profile', [AccountingReportController::class, 'frameworkProfile'])
        ->middleware('permission:financial-report-packs.manage,reports.view,reports.export');
    Route::put('/accounting-reports/framework-profile', [AccountingReportController::class, 'updateFrameworkProfile'])
        ->middleware('permission:financial-report-packs.manage,reports.view,reports.export');
    Route::get('/accounting-reports/financial-report-pack', [AccountingReportController::class, 'financialReportPack'])
        ->middleware('permission:financial-report-packs.view,financial-report-packs.manage,reports.view,reports.export');
    Route::put('/accounting-reports/financial-report-pack/notes', [AccountingReportController::class, 'updateFinancialReportNotes'])
        ->middleware('permission:financial-report-packs.manage,reports.view,reports.export');

    // POS (Point of Sale)
    Route::get('/pos/products', [PosController::class, 'searchProducts']);
    Route::post('/pos/sale', [PosController::class, 'store']);

    // Leave Management
    Route::get('/leaves/balances', [LeaveController::class, 'balances']);
    Route::get('/leaves/types', [LeaveController::class, 'leaveTypes']);
    Route::get('/leaves/holidays', [LeaveController::class, 'holidays']);
    Route::patch('/leaves/{leave}/approve', [LeaveController::class, 'approve']);
    Route::patch('/leaves/{leave}/reject', [LeaveController::class, 'reject']);
    Route::get('/leaves', [LeaveController::class, 'index']);
    Route::post('/leaves', [LeaveController::class, 'store']);

    // Locations
    Route::apiResource('locations', LocationController::class)->names('api.locations')->except(['show']);

    // Stock Transfers
    Route::get('/stock-transfers/batches-at-location', [StockTransferController::class, 'getBatchesAtLocation']);
    Route::patch('/stock-transfers/{stockTransfer}/complete', [StockTransferController::class, 'complete']);
    Route::patch('/stock-transfers/{stockTransfer}/cancel', [StockTransferController::class, 'cancel']);
    Route::apiResource('stock-transfers', StockTransferController::class)->names('api.stock-transfers')->only(['index', 'store', 'show']);

    // Stock Adjustments
    Route::apiResource('stock-adjustments', StockAdjustmentController::class)->names('api.stock-adjustments')->only(['index', 'store', 'show']);

    // Category Stock Transfers
    Route::apiResource('category-stock-transfers', CategoryStockTransferController::class)
        ->names('api.category-stock-transfers')
        ->only(['index', 'store', 'show']);

    // Category Stock Adjustments
    Route::apiResource('category-stock-adjustments', CategoryStockAdjustmentController::class)
        ->names('api.category-stock-adjustments')
        ->only(['index', 'store', 'show']);

    // Branches
    Route::post('/branches/switch', [BranchController::class, 'switchBranch']);
    Route::apiResource('branches', BranchController::class)->names('api.branches')->except(['show']);

    // Budgets
    Route::get('/budgets/report', [BudgetController::class, 'report']);
    Route::get('/budgets', [BudgetController::class, 'index']);
    Route::post('/budgets', [BudgetController::class, 'store']);

    // Return Register
    Route::get('/return-register', [ReturnRegisterController::class, 'index']);
});
