<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Web\AuthController;
use App\Http\Controllers\Web\DashboardController;
use App\Http\Controllers\Web\BillController;
use App\Http\Controllers\Web\SalesController;
use App\Http\Controllers\Web\QuotationController;
use App\Http\Controllers\Web\ProductController;
use App\Http\Controllers\Web\CategoryController;
use App\Http\Controllers\Web\PurchaseController;
use App\Http\Controllers\Web\ExpenseController;
use App\Http\Controllers\Web\EmployeeController;
use App\Http\Controllers\Web\AttendanceController;
use App\Http\Controllers\Web\ReportController;
use App\Http\Controllers\Web\SettingsController;
use App\Http\Controllers\Web\UserManagementController;
use App\Http\Controllers\Web\ShiftController;
use App\Http\Controllers\Web\DepartmentController;
use App\Http\Controllers\Web\IncomeController;
use App\Http\Controllers\Web\SalaryController;
use App\Http\Controllers\Web\StorageController;
use App\Http\Controllers\Web\SmsController;
use App\Http\Controllers\Web\CrmController;
use App\Http\Controllers\Web\EmiController;
use App\Http\Controllers\Web\EmiTemplateController;
use App\Http\Controllers\Web\WarrantyController;
use App\Http\Controllers\Web\InsuranceController;
use App\Http\Controllers\Web\YatayatController;
use App\Http\Controllers\Web\CreditNoteController;
use App\Http\Controllers\Web\DebitNoteController;
use App\Http\Controllers\Web\AuditLogController;
use App\Http\Controllers\Web\AccountController;
use App\Http\Controllers\Web\JournalController;
use App\Http\Controllers\Web\CustomerController;
use App\Http\Controllers\Web\TicketController;
use App\Http\Controllers\Web\JobController;
use App\Http\Controllers\Web\JobReportController;
use App\Http\Controllers\Web\SupplierController;
use App\Http\Controllers\Web\BankAccountController;
use App\Http\Controllers\Web\PaymentVoucherController;
use App\Http\Controllers\Web\ReceiptVoucherController;
use App\Http\Controllers\Web\TdsController;
use App\Http\Controllers\Web\FixedAssetController;
use App\Http\Controllers\Web\AccountingReportController;
use App\Http\Controllers\Web\PosController;
use App\Http\Controllers\Web\LeaveController;
use App\Http\Controllers\Web\LocationController;
use App\Http\Controllers\Web\StockTransferController;
use App\Http\Controllers\Web\StockAdjustmentController;
use App\Http\Controllers\Web\CategoryStockTransferController;
use App\Http\Controllers\Web\CategoryStockAdjustmentController;
use App\Http\Controllers\Web\ReturnRegisterController;
use App\Http\Controllers\Web\BranchController;
use App\Http\Controllers\Web\BranchAccessController;
use App\Http\Controllers\Web\BudgetController;
use App\Http\Controllers\Web\BackupController;
use App\Http\Controllers\Web\SessionController;
use App\Http\Controllers\Web\SecuritySettingsController;
use App\Http\Controllers\Web\DayBookController;
use App\Http\Controllers\Web\VatSummaryController;
use App\Http\Controllers\Web\StockSummaryController;
use App\Http\Controllers\Web\LedgerVoucherController;
use App\Http\Controllers\Web\LedgerController;
use App\Http\Controllers\Web\SearchController;
use App\Http\Controllers\Web\OnboardingController;
use App\Http\Controllers\Web\SetupController;
use App\Http\Controllers\Web\CustomReportController;
use App\Http\Controllers\Web\ManufacturingController;
use App\Http\Controllers\Web\EmployeePortalController;
use App\Http\Controllers\Web\ProformaInvoiceController;
use App\Http\Controllers\Web\DeliveryChallanController;
use App\Http\Controllers\Web\RecurringInvoiceController;
use App\Http\Controllers\Web\CurrencyController;
use App\Http\Controllers\Web\VehicleController;
use App\Http\Controllers\Web\DriverController;
use App\Http\Controllers\Web\TransportRouteController;
use App\Http\Controllers\Web\DeliveryTripController;
use App\Http\Controllers\Web\VehicleExpenseController;
use App\Http\Controllers\Web\ChatController;

// Storage file serving route (fallback when symlink doesn't work)
Route::get('/storage/{path}', [StorageController::class, 'serve'])->where('path', '.*')->name('storage.serve');

// Offline page (PWA)
Route::get('/offline', fn() => view('offline'))->name('offline');

// Branch access token consumption (public)
Route::get('branch-access/consume', [BranchAccessController::class, 'consume'])->name('branch-access.consume');

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

// Setup routes (step 1 for initial setup, steps 2-7 for authenticated users)
Route::prefix('setup')->name('setup.')->group(function () {
    Route::get('/', [SetupController::class, 'index'])->name('index');
    Route::post('/create-admin', [SetupController::class, 'createAdmin'])->name('create-admin');
    Route::post('/settings', [SetupController::class, 'updateSettings'])->name('update-settings')->middleware('auth');
    Route::post('/branches', [SetupController::class, 'setupBranches'])->name('setup-branches')->middleware('auth');
    Route::post('/departments', [SetupController::class, 'setupDepartments'])->name('setup-departments')->middleware('auth');
    Route::post('/categories', [SetupController::class, 'setupCategories'])->name('setup-categories')->middleware('auth');
    Route::post('/users', [SetupController::class, 'createUsers'])->name('create-users')->middleware('auth');
    Route::post('/complete', [SetupController::class, 'complete'])->name('complete')->middleware('auth');
});

// Guest routes
Route::middleware('guest')->group(function () {
    Route::get('login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('login', [AuthController::class, 'login']);
});

// Protected routes
Route::middleware('auth')->group(function () {
    // Logout
    Route::post('logout', [AuthController::class, 'logout'])->name('logout');
    
    // Dashboard - accessible to all authenticated users
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard', [DashboardController::class, 'index']);
    Route::get('/notifications/data', [DashboardController::class, 'notificationsData'])->name('notifications.data');
    Route::post('/notifications/mark-read', [DashboardController::class, 'markNotificationsRead'])->name('notifications.mark-read');
    Route::post('/notifications/dismiss', [DashboardController::class, 'dismissNotifications'])->name('notifications.dismiss');

    // Dashboard Customization
    Route::post('/dashboard/save-config', [DashboardController::class, 'saveConfig'])->name('dashboard.save-config');
    Route::post('/dashboard/apply-template', [DashboardController::class, 'applyTemplate'])->name('dashboard.apply-template');
    Route::post('/dashboard/config/{config}/activate', [DashboardController::class, 'activateConfig'])->name('dashboard.activate-config');
    Route::delete('/dashboard/config/{config}', [DashboardController::class, 'deleteConfig'])->name('dashboard.delete-config');
    
    // Global Search
    Route::get('/search', [SearchController::class, 'search'])->name('search');

    // Language Switcher
    Route::post('/locale/{locale}', function (string $locale) {
        if (!in_array($locale, ['en', 'np'])) {
            abort(400);
        }
        session(['locale' => $locale]);
        if (auth()->check()) {
            auth()->user()->update(['locale' => $locale]);
        }
        return redirect()->back();
    })->name('locale.switch');

    // Branch Access
    Route::middleware('permission:branch-access.view,branch-access.manage')->group(function () {
        Route::get('branch-access', [BranchAccessController::class, 'index'])->name('branch-access.index');
        Route::get('branch-access/{branchAccess}/open', [BranchAccessController::class, 'open'])->name('branch-access.open');
    });
    Route::middleware('permission:branch-access.manage')->group(function () {
        Route::post('branch-access', [BranchAccessController::class, 'store'])->name('branch-access.store');
        Route::put('branch-access/{branchAccess}', [BranchAccessController::class, 'update'])->name('branch-access.update');
        Route::delete('branch-access/{branchAccess}', [BranchAccessController::class, 'destroy'])->name('branch-access.destroy');
    });
    
    // Bills
    Route::middleware('permission:bills.view,bills.create,bills.edit,bills.delete,bills.pdf,bills.payment')->group(function () {
        Route::resource('bills', BillController::class)->except(['destroy']);
        Route::post('bills/bulk-action', [BillController::class, 'bulkAction'])->name('bills.bulk-action');
        Route::post('bills/bulk-export', [BillController::class, 'bulkExportPdf'])->name('bills.bulk-export');
        Route::get('bills/{bill}/pdf', [BillController::class, 'pdf'])->name('bills.pdf');
        Route::post('bills/{bill}/payment', [BillController::class, 'recordPayment'])->name('bills.payment');
        Route::get('bills/{bill}/duplicate', [BillController::class, 'duplicate'])->name('bills.duplicate');
        Route::post('bills/{bill}/cancel', [BillController::class, 'cancel'])->name('bills.cancel');
        Route::get('bills/{bill}/insurance-details', [BillController::class, 'insuranceDetails'])->name('bills.insurance.details');
    });

// Sales Profile
Route::middleware('permission:sales.profile.view')->group(function () {
    Route::prefix('sales')->name('sales.')->group(function () {
        Route::get('/', [SalesController::class, 'index'])->name('index');
        Route::get('/{billId}', [SalesController::class, 'show'])->name('show');
        Route::post('/bulk-export', [SalesController::class, 'bulkExportPdf'])->name('bulk-export');
        Route::get('/pdf/{billId}', [SalesController::class, 'pdf'])->name('pdf');
        Route::post('payment', [SalesController::class, 'recordPayment'])->name('payment');
        Route::get('/duplicate/{billId}', [SalesController::class, 'duplicate'])->name('duplicate');
        Route::get('/product/{productId}', [SalesController::class, 'getProductDetails'])->name('product.details');
        Route::get('/bill/{billId}', [SalesController::class, 'getBillDetails'])->name('bill.details');
        Route::post('/cancel', [SalesController::class, 'cancel'])->name('cancel');
    });
});

    // API: Get bill items (for credit notes)
    Route::get('api/bills/{bill}/items', function (\App\Models\Bill $bill) {
        if ($bill->company_id !== auth()->user()->company_id) {
            abort(403);
        }
        return response()->json([
            'items' => $bill->items->map(fn($item) => [
                'id' => $item->id,
                'product_id' => $item->product_id,
                'product_name' => $item->product_name,
                'quantity' => $item->quantity,
                'unit_price' => $item->unit_price,
                'tax_rate' => $item->tax_rate ?? 0,
                'total' => $item->total,
            ])
        ]);
    })->middleware('permission:credit-notes.view,credit-notes.create');
    
    // Quotations
    Route::middleware('permission:quotations.view,quotations.create,quotations.edit,quotations.delete,quotations.convert')->group(function () {

        Route::put('/quotations/{quotation}/mark-status', [QuotationController::class, 'markAsSent'])->name('quotations.mark-status');
        Route::resource('quotations', QuotationController::class);
        Route::post('quotations/bulk-action', [QuotationController::class, 'bulkAction'])->name('quotations.bulk-action');
        Route::post('quotations/bulk-export', [QuotationController::class, 'bulkExportPdf'])->name('quotations.bulk-export');
        Route::get('quotations/customers/search', [QuotationController::class, 'searchCustomers'])->name('quotations.customers.search');
        Route::get('quotations/{quotation}/pdf', [QuotationController::class, 'pdf'])->name('quotations.pdf');
        Route::post('quotations/{quotation}/convert', [QuotationController::class, 'convertToBill'])->name('quotations.convert');
    });
    
    // Products
    Route::middleware('permission:products.view,products.create,products.edit,products.delete')->group(function () {
        Route::post('products/bulk-action', [ProductController::class, 'bulkAction'])->name('products.bulk-action');
        Route::post('products/bulk-export-pdf', [ProductController::class, 'bulkExportPdf'])->name('products.bulk-export-pdf');
        Route::get('products/export-pdf', [ProductController::class, 'exportPdf'])->name('products.export-pdf');
        Route::resource('products', ProductController::class);
        Route::get('products/{product}/barcode-labels', [ProductController::class, 'barcodeLabels'])->name('products.barcode-labels');
    });
    
    // Categories
    Route::middleware('permission:categories.view,categories.manage')->group(function () {
        Route::resource('categories', CategoryController::class)->except(['show', 'create', 'edit']);
    });
    
    // Purchases
    Route::middleware('permission:purchases.view,purchases.create,purchases.edit,purchases.delete')->group(function () {
        Route::post('/purchases/{purchase}/record-payment', [PurchaseController::class, 'recordPayment'])->name('purchases.record-payment');
        Route::resource('purchases', PurchaseController::class);
        Route::post('purchases/bulk-action', [PurchaseController::class, 'bulkAction'])->name('purchases.bulk-action');
        Route::get('purchases/suppliers/search', [PurchaseController::class, 'searchSuppliers'])->name('purchases.suppliers.search');
    });
    
    // Expenses
    Route::middleware('permission:expenses.view,expenses.create,expenses.edit,expenses.delete')->group(function () {
        Route::resource('expenses', ExpenseController::class);
    });
    
    // Employees
    Route::middleware('permission:employees.view,employees.create,employees.edit,employees.delete')->group(function () {
        Route::resource('employees', EmployeeController::class);
    });
    
    // Shifts
    Route::middleware('permission:shifts.view,shifts.manage')->group(function () {
        Route::resource('shifts', ShiftController::class)->except(['show']);
    });
    
    // Departments
    Route::middleware('permission:departments.view,departments.manage')->group(function () {
        Route::resource('departments', DepartmentController::class)->except(['show']);
    });
    
    // Income
    Route::middleware('permission:incomes.view,incomes.create,incomes.edit,incomes.delete')->group(function () {
        Route::resource('incomes', IncomeController::class);
    });
    
    // EMI
    Route::middleware('permission:emis.view,emis.create,emis.edit,emis.payment')->group(function () {
        Route::resource('emis', EmiController::class);
        Route::post('emis/{emi}/payments/{payment}', [EmiController::class, 'recordPayment'])->name('emis.payment');
        Route::post('emis/{emi}/settle', [EmiController::class, 'settle'])->name('emis.settle');
        Route::get('emis/{emi}/payments/{payment}/receipt', [EmiController::class, 'paymentReceipt'])->name('emis.payment.receipt');
    });
    
    // EMI Templates
    Route::middleware('permission:emis.view,emis.create,emis.edit')->group(function () {
        Route::resource('emi-templates', EmiTemplateController::class)->except(['show']);
        Route::post('emi-templates/{emi_template}/calculate', [EmiTemplateController::class, 'calculate'])->name('emi-templates.calculate');
    });

    // Warranty Management
    Route::middleware('permission:bills.view,bills.create')->prefix('warranty')->name('warranty.')->group(function () {
        Route::get('/', [WarrantyController::class, 'index'])->name('index');
        Route::get('/active', [WarrantyController::class, 'activeWarranties'])->name('active');
        Route::get('/product/{billItem}/warranties', [WarrantyController::class, 'productWarranties'])->name('product-warranties');
        Route::get('/claims/create', [WarrantyController::class, 'create'])->name('create');
        Route::post('/claims', [WarrantyController::class, 'store'])->name('store');
        Route::get('/claims/{warrantyClaim}', [WarrantyController::class, 'show'])->name('show');
        Route::patch('/claims/{warrantyClaim}/status', [WarrantyController::class, 'updateStatus'])->name('update-status');
        Route::delete('/claims/{warrantyClaim}', [WarrantyController::class, 'destroy'])->name('destroy');
        Route::delete('/claims/{warrantyClaim}/image', [WarrantyController::class, 'deleteImage'])->name('delete-image');
        Route::put('/settings/terms', [WarrantyController::class, 'updateDefaultTerms'])->name('update-terms');
    });
    
    // Insurance Management
    Route::middleware('permission:bills.view,bills.create')->prefix('insurance')->name('insurance.')->group(function () {
        Route::get('/', [InsuranceController::class, 'index'])->name('index');
        Route::get('/active', [InsuranceController::class, 'activePolicies'])->name('active');
        Route::get('/create', [InsuranceController::class, 'create'])->name('create');
        Route::post('/', [InsuranceController::class, 'store'])->name('store');
        Route::get('/{insuranceClaim}', [InsuranceController::class, 'show'])->name('show');
        Route::get('/{insuranceClaim}/edit', [InsuranceController::class, 'edit'])->name('edit');
        Route::put('/{insuranceClaim}', [InsuranceController::class, 'update'])->name('update');
        Route::delete('/{insuranceClaim}', [InsuranceController::class, 'destroy'])->name('destroy');
        Route::delete('/{insuranceClaim}/photo', [InsuranceController::class, 'deletePhoto'])->name('delete-photo');
        Route::delete('/{insuranceClaim}/document', [InsuranceController::class, 'deleteDocument'])->name('delete-document');
    });
    
    // Yatayat Registration Management
    Route::middleware('permission:bills.view,bills.create')->prefix('yatayat')->name('yatayat.')->group(function () {
        Route::get('/', [YatayatController::class, 'index'])->name('index');
        Route::get('/active', [YatayatController::class, 'activeRegistrations'])->name('active');
        Route::get('/expiring', [YatayatController::class, 'expiringRegistrations'])->name('expiring');
        Route::get('/{productItemsYatayatInsurance}', [YatayatController::class, 'show'])->name('show');
        Route::get('/{productItemsYatayatInsurance}/edit', [YatayatController::class, 'edit'])->name('edit');
        Route::put('/{productItemsYatayatInsurance}', [YatayatController::class, 'update'])->name('update');
        Route::delete('/{productItemsYatayatInsurance}', [YatayatController::class, 'destroy'])->name('destroy');
        Route::delete('/{productItemsYatayatInsurance}/document', [YatayatController::class, 'deleteDocument'])->name('delete-document');
    });

    // Credit Notes
    Route::middleware('permission:credit-notes.view,credit-notes.create')->prefix('credit-notes')->name('credit-notes.')->group(function () {
        Route::get('/', [CreditNoteController::class, 'index'])->name('index');
        Route::get('/create', [CreditNoteController::class, 'create'])->name('create');
        Route::post('/', [CreditNoteController::class, 'store'])->name('store');
        Route::get('/{creditNote}', [CreditNoteController::class, 'show'])->name('show');
        Route::post('/bulk-export', [CreditNoteController::class, 'bulkExportPdf'])->name('bulk-export');
        Route::get('/{creditNote}/pdf', [CreditNoteController::class, 'pdf'])->name('pdf');
    });

    // Return Register
    Route::middleware('permission:reports.view')->group(function () {
    Route::middleware('permission:ird-reports.view,reports.view')->group(function () {
        Route::get('returns', [ReturnRegisterController::class, 'index'])->name('returns.index');
        Route::get('returns/{returnEntry}', [ReturnRegisterController::class, 'show'])->name('returns.show');
    });
    
    });

    // Debit Notes
    Route::middleware('permission:debit-notes.view,debit-notes.create')->prefix('debit-notes')->name('debit-notes.')->group(function () {
        Route::get('/', [DebitNoteController::class, 'index'])->name('index');
        Route::get('/create', [DebitNoteController::class, 'create'])->name('create');
        Route::post('/', [DebitNoteController::class, 'store'])->name('store');
        Route::get('/{debitNote}', [DebitNoteController::class, 'show'])->name('show');
        Route::post('/bulk-export', [DebitNoteController::class, 'bulkExportPdf'])->name('bulk-export');
        Route::get('/{debitNote}/pdf', [DebitNoteController::class, 'pdf'])->name('pdf');
    });

    // Audit Logs
    Route::middleware('permission:audit-logs.view')->prefix('audit-logs')->name('audit-logs.')->group(function () {
        Route::get('/', [AuditLogController::class, 'index'])->name('index');
        Route::get('/export-excel', [AuditLogController::class, 'exportExcel'])->name('export-excel');
        Route::get('/export-pdf', [AuditLogController::class, 'exportPdf'])->name('export-pdf');
        Route::get('/{activityLog}', [AuditLogController::class, 'show'])->name('show');
    });

    // Chart of Accounts
    Route::middleware('permission:accounting.view,accounting.manage')->prefix('accounts')->name('accounts.')->group(function () {
        Route::get('/', [AccountController::class, 'index'])->name('index');
        Route::get('/create', [AccountController::class, 'create'])->name('create');
        Route::post('/', [AccountController::class, 'store'])->name('store');
        Route::get('/opening-balance', [AccountController::class, 'openingBalance'])->name('opening-balance');
        Route::post('/opening-balance', [AccountController::class, 'saveOpeningBalance'])->name('save-opening-balance');
        Route::get('/{account}/edit', [AccountController::class, 'edit'])->name('edit');
        Route::put('/{account}', [AccountController::class, 'update'])->name('update');
        Route::delete('/{account}', [AccountController::class, 'destroy'])->name('destroy');
        Route::get('/{account}/ledger', [AccountController::class, 'ledger'])->name('ledger');
    });

    // Journal Entries
    Route::middleware('permission:accounting.view,accounting.manage')->prefix('journals')->name('journals.')->group(function () {
        Route::get('/', [JournalController::class, 'index'])->name('index');
        Route::get('/create', [JournalController::class, 'create'])->name('create');
        Route::post('/', [JournalController::class, 'store'])->name('store');
        Route::get('/{journalEntry}', [JournalController::class, 'show'])->name('show');
    });

    // Customers
    Route::middleware('permission:customers.view,customers.create,customers.edit,customers.delete')->prefix('customers')->name('customers.')->group(function () {
        Route::get('/', [CustomerController::class, 'index'])->name('index');
        Route::get('/create', [CustomerController::class, 'create'])->name('create');
        Route::post('/', [CustomerController::class, 'store'])->name('store');
        Route::get('/search', [CustomerController::class, 'search'])->name('search');
        Route::get('/{customer}', [CustomerController::class, 'show'])->name('show');
        Route::get('/{customer}/edit', [CustomerController::class, 'edit'])->name('edit');
        Route::put('/{customer}', [CustomerController::class, 'update'])->name('update');
        Route::delete('/{customer}', [CustomerController::class, 'destroy'])->name('destroy');
        Route::get('/{customer}/ledger', [CustomerController::class, 'ledger'])->name('ledger');
    });

   // Tickets Routes - Simplified
    Route::middleware('permission:tickets.view,tickets.create,tickets.edit,tickets.delete')
    ->prefix('tickets')
    ->name('tickets.')
    ->group(function () {

        Route::get('/search', [TicketController::class, 'search'])->name('search');

        Route::get('/', [TicketController::class, 'index'])->name('index');
        Route::get('/create', [TicketController::class, 'create'])->name('create');
        Route::post('/', [TicketController::class, 'store'])->name('store');

        Route::get('/{ticket}', [TicketController::class, 'show'])->name('show');
        Route::get('/{ticket}/ledger', [TicketController::class, 'ledger'])->name('ledger');
        Route::get('/{ticket}/edit', [TicketController::class, 'edit'])->name('edit');
        Route::put('/{ticket}', [TicketController::class, 'update'])->name('update');
        Route::delete('/{ticket}', [TicketController::class, 'destroy'])->name('destroy');
        Route::get('/{ticket}/print', [TicketController::class, 'print'])->name('print');
    });

    // Jobs/Bills Routes
    Route::middleware('permission:jobs.view,jobs.create,jobs.edit,jobs.delete')
    ->prefix('jobs')
    ->name('jobs.')  // This adds 'jobs.' prefix to all routes inside
    ->group(function () {
        Route::get('/', [JobController::class, 'index'])->name('index');  // becomes 'jobs.index'
        Route::get('/create', [JobController::class, 'create'])->name('create');  // becomes 'jobs.create'
        Route::post('/', [JobController::class, 'store'])->name('store');  // becomes 'jobs.store'
        Route::get('/{job}', [JobController::class, 'show'])->name('show');  // becomes 'jobs.show'
        Route::get('/{job}/edit', [JobController::class, 'edit'])->name('edit');  // becomes 'jobs.edit'
        Route::put('/{job}', [JobController::class, 'update'])->name('update');  // becomes 'jobs.update'
        Route::delete('/{job}', [JobController::class, 'destroy'])->name('destroy');  // becomes 'jobs.destroy'
        Route::get('/{job}/pdf', [JobController::class, 'generatePdf'])->name('pdf');  // becomes 'jobs.pdf'
        Route::get('/{job}/proforma', [JobController::class, 'proformaPreview'])->name('proforma');
        Route::get('/{job}/invoice', [JobController::class, 'invoicePreview'])->name('invoice');
        //jobs.export
        Route::post('/bulk-action', [JobController::class, 'bulkAction'])->name('bulk-action');
        Route::post('/bulk-export', [JobController::class, 'bulkExportPdf'])->name('bulk-export');
        // Fix these two - remove the extra 'jobs.' prefix
        Route::post('/{job}/payment', [JobController::class, 'recordPayment'])->name('payment');  // becomes 'jobs.payment'
        Route::put('/{job}/cancel', [JobController::class, 'cancel'])->name('cancel');  // becomes 'jobs.cancel'
        
        Route::post('/{job}/payment-status', [JobController::class, 'updatePaymentStatus'])->name('update-payment-status');
        Route::get('/{job}/duplicate', [JobController::class, 'duplicate'])->name('duplicate');
        Route::get('/{job}/details', [JobController::class, 'getBillDetails'])->name('details');
    });

    // Job Reports Routes
Route::middleware(['auth', 'permission:job-reports.view'])
    ->prefix('job-reports')
    ->name('job-reports.')
    ->group(function () {
        // Ticket Report
        Route::get('/tickets', [JobReportController::class, 'ticketReport'])->name('tickets');
        Route::post('/tickets/export', [JobReportController::class, 'exportTicketReport'])->name('tickets.export');
        
        // Jobs Report
        Route::get('/jobs', [JobReportController::class, 'jobsReport'])->name('jobs');
        Route::post('/jobs/export', [JobReportController::class, 'exportJobsReport'])->name('jobs.export');
        
        // Proforma Report (placeholder)
        Route::get('/proforma', [JobReportController::class, 'proformaReport'])->name('proforma');
        Route::post('/proforma/export', [JobReportController::class, 'exportProformaReport'])->name('proforma.export');
        
        // Invoice Report (placeholder)
        Route::get('/invoice', [JobReportController::class, 'invoiceReport'])->name('invoice');
        Route::post('/invoice/export', [JobReportController::class, 'exportInvoiceReport'])->name('invoice.export');

        Route::delete('/invoice/{job}/delete', [JobReportController::class, 'deleteInvoice'])->name('invoice.delete');
        Route::delete('/proforma/{job}/delete', [JobReportController::class, 'deleteProforma'])->name('proforma.delete');
            });

    // Suppliers
    Route::middleware('permission:suppliers.view,suppliers.create,suppliers.edit,suppliers.delete')->prefix('suppliers')->name('suppliers.')->group(function () {
        Route::get('/', [SupplierController::class, 'index'])->name('index');
        Route::get('/create', [SupplierController::class, 'create'])->name('create');
        Route::post('/', [SupplierController::class, 'store'])->name('store');
        Route::get('/search', [SupplierController::class, 'search'])->name('search');
        Route::get('/{supplier}', [SupplierController::class, 'show'])->name('show');
        Route::get('/{supplier}/edit', [SupplierController::class, 'edit'])->name('edit');
        Route::put('/{supplier}', [SupplierController::class, 'update'])->name('update');
        Route::delete('/{supplier}', [SupplierController::class, 'destroy'])->name('destroy');
        Route::get('/{supplier}/ledger', [SupplierController::class, 'ledger'])->name('ledger');
    });

    // Bank Accounts
    Route::middleware('permission:bank-accounts.view,bank-accounts.manage')->prefix('bank-accounts')->name('bank-accounts.')->group(function () {
        Route::get('/', [BankAccountController::class, 'index'])->name('index');
        Route::get('/create', [BankAccountController::class, 'create'])->name('create');
        Route::post('/', [BankAccountController::class, 'store'])->name('store');
        Route::get('/{bankAccount}', [BankAccountController::class, 'show'])->name('show');
        Route::get('/{bankAccount}/edit', [BankAccountController::class, 'edit'])->name('edit');
        Route::put('/{bankAccount}', [BankAccountController::class, 'update'])->name('update');
        Route::delete('/{bankAccount}', [BankAccountController::class, 'destroy'])->name('destroy');
    });

    // Payment Vouchers
    Route::middleware('permission:accounting.view,accounting.manage')->prefix('payment-vouchers')->name('payment-vouchers.')->group(function () {
        Route::get('/', [PaymentVoucherController::class, 'index'])->name('index');
        Route::get('/create', [PaymentVoucherController::class, 'create'])->name('create');
        Route::post('/', [PaymentVoucherController::class, 'store'])->name('store');
        Route::get('/{paymentVoucher}', [PaymentVoucherController::class, 'show'])->name('show');
        Route::post('/{paymentVoucher}/approve', [PaymentVoucherController::class, 'approve'])->name('approve');
        Route::post('/{paymentVoucher}/void', [PaymentVoucherController::class, 'void'])->name('void');
        Route::get('/{paymentVoucher}/pdf', [PaymentVoucherController::class, 'pdf'])->name('pdf');
    });

    // Receipt Vouchers
    Route::middleware('permission:accounting.view,accounting.manage')->prefix('receipt-vouchers')->name('receipt-vouchers.')->group(function () {
        Route::get('/', [ReceiptVoucherController::class, 'index'])->name('index');
        Route::get('/create', [ReceiptVoucherController::class, 'create'])->name('create');
        Route::post('/', [ReceiptVoucherController::class, 'store'])->name('store');
        Route::get('/{receiptVoucher}', [ReceiptVoucherController::class, 'show'])->name('show');
        Route::post('/{receiptVoucher}/approve', [ReceiptVoucherController::class, 'approve'])->name('approve');
        Route::post('/{receiptVoucher}/void', [ReceiptVoucherController::class, 'void'])->name('void');
        Route::get('/{receiptVoucher}/pdf', [ReceiptVoucherController::class, 'pdf'])->name('pdf');
    });

    // Ledger Vouchers
    Route::middleware('permission:accounting.view,accounting.manage')->prefix('ledger-vouchers')->name('ledger-vouchers.')->group(function () {
        Route::get('/', [LedgerVoucherController::class, 'index'])->name('index');
        Route::get('/create', [LedgerVoucherController::class, 'create'])->name('create');
        Route::post('/', [LedgerVoucherController::class, 'store'])->name('store');
        Route::get('/account/{account}', [LedgerVoucherController::class, 'accountLedger'])->name('account-ledger');
        Route::get('/{ledgerVoucher}', [LedgerVoucherController::class, 'show'])->name('show');
        Route::get('/{ledgerVoucher}/edit', [LedgerVoucherController::class, 'edit'])->name('edit');
        Route::put('/{ledgerVoucher}', [LedgerVoucherController::class, 'update'])->name('update');
        Route::delete('/{ledgerVoucher}', [LedgerVoucherController::class, 'destroy'])->name('destroy');
        Route::get('/{ledgerVoucher}/pdf', [LedgerVoucherController::class, 'pdf'])->name('pdf');
    });

    // Ledgers (New Module)
    Route::middleware('permission:accounting.view,accounting.manage')->prefix('ledgers')->name('ledgers.')->group(function () {
        Route::get('/', [LedgerController::class, 'index'])->name('index');
        Route::get('/expenses/{category}', [LedgerController::class, 'expenseCategoryLedger'])->name('expenses.category');
    });

    // TDS
    Route::middleware('permission:tds.view,tds.manage')->prefix('tds')->name('tds.')->group(function () {
        Route::get('/', [TdsController::class, 'index'])->name('index');
        Route::get('/create', [TdsController::class, 'create'])->name('create');
        Route::post('/', [TdsController::class, 'store'])->name('store');
        Route::get('/{td}', [TdsController::class, 'show'])->name('show');
        Route::post('/{td}/mark-deposited', [TdsController::class, 'markDeposited'])->name('mark-deposited');
        Route::get('/{td}/certificate', [TdsController::class, 'certificate'])->name('certificate');
    });

     // Fixed Assets
    Route::middleware('permission:fixed-assets.view,fixed-assets.manage')->prefix('fixed-assets')->name('fixed-assets.')->group(function () {
        Route::get('/', [FixedAssetController::class, 'index'])->name('index');
        Route::get('/create', [FixedAssetController::class, 'create'])->name('create');
        Route::post('/', [FixedAssetController::class, 'store'])->name('store');
        Route::post('/run-depreciation', [FixedAssetController::class, 'runDepreciation'])->name('run-depreciation');
        Route::get('/{fixedAsset}', [FixedAssetController::class, 'show'])->name('show');
        Route::get('/{fixedAsset}/edit', [FixedAssetController::class, 'edit'])->name('edit');
        Route::put('/{fixedAsset}', [FixedAssetController::class, 'update'])->name('update');
        Route::post('/{fixedAsset}/dispose', [FixedAssetController::class, 'dispose'])->name('dispose');
    });

    // Accounting Reports
    Route::prefix('accounting-reports')->name('accounting-reports.')->group(function () {
        Route::middleware('permission:reports.view,reports.export')->group(function () {
            Route::get('/trial-balance', [AccountingReportController::class, 'trialBalance'])->name('trial-balance');
            Route::get('/balance-sheet', [AccountingReportController::class, 'balanceSheet'])->name('balance-sheet');
            Route::get('/profit-loss', [AccountingReportController::class, 'profitAndLoss'])->name('profit-loss');
            Route::get('/receivable-aging', [AccountingReportController::class, 'receivableAging'])->name('receivable-aging');
            Route::get('/payable-aging', [AccountingReportController::class, 'payableAging'])->name('payable-aging');
            Route::get('/day-book', [DayBookController::class, 'index'])->name('day-book');
            Route::get('/day-book/pdf', [DayBookController::class, 'pdf'])->name('day-book.pdf');
        });

        Route::middleware('permission:cash-flow.view,reports.view,reports.export')->group(function () {
            Route::get('/cash-flow', [AccountingReportController::class, 'cashFlow'])->name('cash-flow');
        });

        Route::middleware('permission:ratio-analysis.view,reports.view,reports.export')->group(function () {
            Route::get('/ratio-analysis', [AccountingReportController::class, 'ratioAnalysis'])->name('ratio-analysis');
        });

        Route::middleware('permission:financial-report-packs.view,financial-report-packs.manage,reports.view,reports.export')->group(function () {
            Route::get('/financial-report-pack', [AccountingReportController::class, 'financialReportPack'])->name('financial-report-pack');
        });

        Route::middleware('permission:financial-report-packs.manage,reports.view,reports.export')->group(function () {
            Route::get('/framework-profile', [AccountingReportController::class, 'frameworkProfile'])->name('framework-profile');
            Route::put('/framework-profile', [AccountingReportController::class, 'updateFrameworkProfile'])->name('framework-profile.update');
            Route::put('/financial-report-pack/notes', [AccountingReportController::class, 'updateFinancialReportNotes'])->name('financial-report-pack.notes.update');
        });
    });

    // Fiscal Year Closing
    Route::middleware('permission:accounting.view,accounting.manage')->prefix('fiscal-year')->name('fiscal-year.')->group(function () {
        Route::get('/', [AccountingReportController::class, 'fiscalYearIndex'])->name('index');
        Route::post('/close', [AccountingReportController::class, 'closeFiscalYear'])->name('close');
    });
    
    // Salaries
    Route::middleware('permission:salaries.view,salaries.create,salaries.edit,salaries.pay')->group(function () {
        Route::resource('salaries', SalaryController::class);
        Route::get('salaries/{salary}/pdf', [SalaryController::class, 'pdf'])->name('salaries.pdf');
        Route::post('salaries/{salary}/mark-paid', [SalaryController::class, 'markPaid'])->name('salaries.mark-paid');
        Route::post('salaries-generate', [SalaryController::class, 'generate'])->name('salaries.generate');
        Route::get('salary-advances', [SalaryController::class, 'advances'])->name('salaries.advances');
        Route::get('salary-advances/create', [SalaryController::class, 'advanceCreate'])->name('salaries.advance.create');
        Route::post('salary-advances', [SalaryController::class, 'advanceStore'])->name('salaries.advance.store');
        Route::delete('salary-advances/{advance}', [SalaryController::class, 'advanceDestroy'])->name('salaries.advance.destroy');
    });
    
    // Attendance
    Route::middleware('permission:attendance.view,attendance.manage')->group(function () {
        Route::get('attendance', [AttendanceController::class, 'index'])->name('attendance.index');
        Route::post('attendance', [AttendanceController::class, 'store'])->name('attendance.store');
        Route::get('attendance/report', [AttendanceController::class, 'report'])->name('attendance.report');
    });
    
    // Reports
        Route::middleware('permission:reports.view,reports.export')->prefix('reports')->name('reports.')->group(function () {
        Route::get('/', [ReportController::class, 'index'])->name('index');
        Route::get('/sales', [ReportController::class, 'sales'])->name('sales');
        Route::get('/inventory', [ReportController::class, 'inventory'])->name('inventory');
        Route::get('/stock-summary', [StockSummaryController::class, 'index'])->name('stock-summary');
        Route::get('/stock-summary/{product}', [StockSummaryController::class, 'productDetail'])->name('stock-detail');
        Route::get('/stock-summary-pdf', [StockSummaryController::class, 'pdf'])->name('stock-summary.pdf');
        Route::get('/expenses', [ReportController::class, 'expenses'])->name('expenses');
        Route::get('/profit-loss', [ReportController::class, 'profitLoss'])->name('profit-loss');
        Route::get('/customers', [ReportController::class, 'customers'])->name('customers');
        Route::get('/tax', [ReportController::class, 'tax'])->name('tax');
        Route::get('/employees', [ReportController::class, 'employees'])->name('employees');
        Route::get('/purchases', [ReportController::class, 'purchases'])->name('purchases');

        // Excel exports
        Route::get('/sales/excel', [ReportController::class, 'salesExcel'])->name('sales.excel');
        Route::get('/inventory/excel', [ReportController::class, 'inventoryExcel'])->name('inventory.excel');
        Route::get('/expenses/excel', [ReportController::class, 'expensesExcel'])->name('expenses.excel');
        Route::get('/profit-loss/excel', [ReportController::class, 'profitLossExcel'])->name('profit-loss.excel');
        Route::get('/customers/excel', [ReportController::class, 'customersExcel'])->name('customers.excel');
        Route::get('/tax/excel', [ReportController::class, 'taxExcel'])->name('tax.excel');
        Route::get('/employees/excel', [ReportController::class, 'employeesExcel'])->name('employees.excel');
        Route::get('/purchases/excel', [ReportController::class, 'purchasesExcel'])->name('purchases.excel');
        Route::get('/employees/pdf', [ReportController::class, 'employeesPdf'])->name('employees.pdf');

        });

        Route::middleware('permission:ird-reports.view,reports.view,reports.export')->prefix('reports')->name('reports.')->group(function () {
        // IRD Compliance Reports
        Route::get('/vat-return', [ReportController::class, 'vatReturn'])->name('vat-return');
        Route::get('/vat-summary', [VatSummaryController::class, 'index'])->name('vat-summary');
        Route::get('/vat-summary/pdf', [VatSummaryController::class, 'pdf'])->name('vat-summary.pdf');
        Route::get('/sales-register', [ReportController::class, 'salesRegister'])->name('sales-register');
        Route::get('/purchase-register', [ReportController::class, 'purchaseRegister'])->name('purchase-register');
        Route::get('/daily-sales', [ReportController::class, 'dailySales'])->name('daily-sales');

        });

        Route::middleware('permission:ird-reports.export,reports.view,reports.export')->prefix('reports')->name('reports.')->group(function () {
        Route::get('/vat-summary/pdf', [VatSummaryController::class, 'pdf'])->name('vat-summary.pdf');
        Route::get('/sales-register/excel', [ReportController::class, 'salesRegisterExcel'])->name('sales-register.excel');
        Route::get('/purchase-register/excel', [ReportController::class, 'purchaseRegisterExcel'])->name('purchase-register.excel');
        Route::get('/daily-sales/excel', [ReportController::class, 'dailySalesExcel'])->name('daily-sales.excel');

        });

        Route::middleware('permission:reports.view,reports.export')->prefix('reports')->name('reports.')->group(function () {

        // PDF exports
        Route::get('/sales/pdf', [ReportController::class, 'salesPdf'])->name('sales.pdf');
        Route::get('/inventory/pdf', [ReportController::class, 'inventoryPdf'])->name('inventory.pdf');
        Route::get('/expenses/pdf', [ReportController::class, 'expensesPdf'])->name('expenses.pdf');
        Route::get('/profit-loss/pdf', [ReportController::class, 'profitLossPdf'])->name('profit-loss.pdf');
        Route::get('/customers/pdf', [ReportController::class, 'customersPdf'])->name('customers.pdf');
        Route::get('/tax/pdf', [ReportController::class, 'taxPdf'])->name('tax.pdf');
        Route::get('/purchases/pdf', [ReportController::class, 'purchasesPdf'])->name('purchases.pdf');
    });
    
    // Settings
    Route::middleware('permission:settings.view,settings.manage,users.view,users.create,users.edit,users.delete,roles.manage')->prefix('settings')->name('settings.')->group(function () {
        Route::get('/', [SettingsController::class, 'index'])->name('index');
        Route::put('/company', [SettingsController::class, 'updateCompany'])->name('company.update');
        Route::put('/user', [SettingsController::class, 'updateUser'])->name('user.update');
        Route::put('/billing', [SettingsController::class, 'updateBilling'])->name('billing.update');
        Route::put('/notifications', [SettingsController::class, 'updateNotifications'])->name('notifications.update');
        Route::put('/password', [SettingsController::class, 'updatePassword'])->name('password.update');
        Route::put('/category-labels', [SettingsController::class, 'updateCategoryLabels'])->name('category-labels.update');
        Route::put('/tax-system', [SettingsController::class, 'updateTaxSystem'])->name('tax-system.update');
        Route::put('/support', [SettingsController::class, 'updateSupport'])->name('support.update');
        Route::put('/date-system', [SettingsController::class, 'updateDateSystem'])->name('date-system.update');

        // User Management (requires users.view or users.create permission, or owner)
        Route::get('/users', [UserManagementController::class, 'index'])->name('users.index');
        Route::post('/users', [UserManagementController::class, 'storeUser'])->name('users.store');
        Route::put('/users/{user}', [UserManagementController::class, 'updateUser'])->name('users.update');
        Route::post('/users/{user}/toggle', [UserManagementController::class, 'toggleUser'])->name('users.toggle');
        Route::delete('/users/{user}', [UserManagementController::class, 'destroyUser'])->name('users.destroy');

        // Role Management
        Route::get('/roles', [UserManagementController::class, 'roles'])->name('roles.index');
        Route::post('/roles', [UserManagementController::class, 'storeRole'])->name('roles.store');
        Route::put('/roles/{role}', [UserManagementController::class, 'updateRole'])->name('roles.update');
        Route::delete('/roles/{role}', [UserManagementController::class, 'destroyRole'])->name('roles.destroy');
    });

    // Branding — restricted to the super admin only (not owners/admins).
    Route::middleware('super_admin')->prefix('settings')->name('settings.')->group(function () {
        Route::put('/branding', [SettingsController::class, 'updateBranding'])->name('branding.update');
    });

    // SMS
    Route::middleware('permission:sms.view,sms.send,sms.templates')->prefix('sms')->name('sms.')->group(function () {
        Route::get('/', [SmsController::class, 'index'])->name('index');
        Route::get('/compose', [SmsController::class, 'compose'])->name('compose');
        Route::post('/send', [SmsController::class, 'send'])->name('send');
        Route::delete('/{smsMessage}', [SmsController::class, 'destroy'])->name('destroy');
        Route::get('/templates', [SmsController::class, 'templates'])->name('templates');
        Route::post('/templates', [SmsController::class, 'storeTemplate'])->name('templates.store');
        Route::delete('/templates/{template}', [SmsController::class, 'destroyTemplate'])->name('templates.destroy');
    });

    // POS
    Route::middleware('permission:bills.view,bills.create')->group(function () {
        Route::get('/pos', [PosController::class, 'index'])->name('pos.index');
        Route::get('/pos/search', [PosController::class, 'searchProducts'])->name('pos.search');
        Route::post('/pos', [PosController::class, 'store'])->name('pos.store');
        Route::get('/pos/{bill}/receipt', [PosController::class, 'receipt'])->name('pos.receipt');
    });

    // CRM
    Route::middleware('permission:crm.view,crm.manage')->prefix('crm')->name('crm.')->group(function () {
        Route::get('/', [CrmController::class, 'index'])->name('index');
        Route::get('/contacts', [CrmController::class, 'contacts'])->name('contacts');
        Route::post('/contacts', [CrmController::class, 'storeContact'])->name('contacts.store');
        Route::put('/contacts/{contact}', [CrmController::class, 'updateContact'])->name('contacts.update');
        Route::delete('/contacts/{contact}', [CrmController::class, 'destroyContact'])->name('contacts.destroy');
        Route::get('/deals', [CrmController::class, 'deals'])->name('deals');
        Route::post('/deals', [CrmController::class, 'storeDeal'])->name('deals.store');
        Route::put('/deals/{deal}', [CrmController::class, 'updateDeal'])->name('deals.update');
        Route::delete('/deals/{deal}', [CrmController::class, 'destroyDeal'])->name('deals.destroy');
        Route::post('/contacts/{contact}/notes', [CrmController::class, 'storeNote'])->name('contacts.notes.store');
        Route::delete('/notes/{note}', [CrmController::class, 'destroyNote'])->name('notes.destroy');
        Route::post('/contacts/{contact}/tasks', [CrmController::class, 'storeTask'])->name('contacts.tasks.store');
        Route::put('/tasks/{task}', [CrmController::class, 'updateTask'])->name('tasks.update');
        Route::delete('/tasks/{task}', [CrmController::class, 'destroyTask'])->name('tasks.destroy');
    });

    // Leave Management
    Route::middleware('permission:leaves.view,leaves.create,leaves.approve,leaves.manage')->prefix('leaves')->name('leaves.')->group(function () {
        Route::get('/', [LeaveController::class, 'index'])->name('index');
        Route::get('/create', [LeaveController::class, 'create'])->name('create');
        Route::post('/', [LeaveController::class, 'store'])->name('store');
        Route::post('/{leaveRequest}/approve', [LeaveController::class, 'approve'])->name('approve');
        Route::post('/{leaveRequest}/reject', [LeaveController::class, 'reject'])->name('reject');
        Route::get('/balances', [LeaveController::class, 'balances'])->name('balances');
        Route::post('/initialize-balances', [LeaveController::class, 'initializeBalances'])->name('initialize-balances');
        Route::get('/types', [LeaveController::class, 'leaveTypes'])->name('types');
        Route::post('/types', [LeaveController::class, 'storeLeaveType'])->name('types.store');
        Route::put('/types/{leaveType}', [LeaveController::class, 'updateLeaveType'])->name('types.update');
        Route::delete('/types/{leaveType}', [LeaveController::class, 'destroyLeaveType'])->name('types.destroy');
        Route::get('/holidays', [LeaveController::class, 'holidays'])->name('holidays');
        Route::post('/holidays', [LeaveController::class, 'storeHoliday'])->name('holidays.store');
        Route::delete('/holidays/{holiday}', [LeaveController::class, 'destroyHoliday'])->name('holidays.destroy');
    });

    // Branches
    Route::middleware('permission:settings.manage')->prefix('branches')->name('branches.')->group(function () {
        Route::get('/', [BranchController::class, 'index'])->name('index');
        Route::post('/', [BranchController::class, 'store'])->name('store');
        Route::put('/{branch}', [BranchController::class, 'update'])->name('update');
        Route::delete('/{branch}', [BranchController::class, 'destroy'])->name('destroy');
    });
    Route::post('/switch-branch', [BranchController::class, 'switchBranch'])->name('branches.switch');

    // Locations
    Route::middleware('permission:inventory.view,inventory.manage')->group(function () {
        Route::resource('locations', LocationController::class)->only(['index', 'store', 'update', 'destroy']);
    });

    // Stock Transfers
    Route::middleware('permission:inventory.view,inventory.manage')->group(function () {
        Route::get('stock-transfers', [StockTransferController::class, 'index'])->name('stock-transfers.index');
        Route::get('stock-transfers/create', [StockTransferController::class, 'create'])->name('stock-transfers.create');
        Route::post('stock-transfers', [StockTransferController::class, 'store'])->name('stock-transfers.store');
        Route::get('stock-transfers/{stockTransfer}', [StockTransferController::class, 'show'])->name('stock-transfers.show');
        Route::post('stock-transfers/{stockTransfer}/complete', [StockTransferController::class, 'complete'])->name('stock-transfers.complete');
        Route::post('stock-transfers/{stockTransfer}/cancel', [StockTransferController::class, 'cancel'])->name('stock-transfers.cancel');
    });

    // Product stock availability (AJAX for stock transfers)
    Route::get('api/products/{product}/stock', function (\App\Models\Product $product, \Illuminate\Http\Request $request) {
        if ($product->company_id !== auth()->user()->company_id) {
            abort(403);
        }
        $availableQty = \App\Models\ProductBatch::where('product_id', $product->id)
            ->where('company_id', auth()->user()->company_id)
            ->where('quantity', '>', 0)
            ->when($request->location_id, fn($q) => $q->where('location_id', $request->location_id))
            ->sum('quantity');
        return response()->json(['available_qty' => (int) $availableQty]);
    })->name('products.stock');

    // Stock Adjustments
    Route::middleware('permission:inventory.view,inventory.manage')->group(function () {
        Route::get('stock-adjustments', [StockAdjustmentController::class, 'index'])->name('stock-adjustments.index');
        Route::get('stock-adjustments/create', [StockAdjustmentController::class, 'create'])->name('stock-adjustments.create');
        Route::post('stock-adjustments', [StockAdjustmentController::class, 'store'])->name('stock-adjustments.store');
        Route::get('stock-adjustments/{stockAdjustment}', [StockAdjustmentController::class, 'show'])->name('stock-adjustments.show');
    });

    // Category Stock Transfers
    Route::middleware('permission:inventory.view,inventory.manage')->group(function () {
        Route::get('category-stock-transfers', [CategoryStockTransferController::class, 'index'])->name('category-stock-transfers.index');
        Route::get('category-stock-transfers/create', [CategoryStockTransferController::class, 'create'])->name('category-stock-transfers.create');
        Route::post('category-stock-transfers', [CategoryStockTransferController::class, 'store'])->name('category-stock-transfers.store');
        Route::get('category-stock-transfers/{categoryStockTransfer}', [CategoryStockTransferController::class, 'show'])->name('category-stock-transfers.show');
    });

    // Category Stock Adjustments
    Route::middleware('permission:inventory.view,inventory.manage')->group(function () {
        Route::get('category-stock-adjustments', [CategoryStockAdjustmentController::class, 'index'])->name('category-stock-adjustments.index');
        Route::get('category-stock-adjustments/create', [CategoryStockAdjustmentController::class, 'create'])->name('category-stock-adjustments.create');
        Route::post('category-stock-adjustments', [CategoryStockAdjustmentController::class, 'store'])->name('category-stock-adjustments.store');
        Route::get('category-stock-adjustments/{categoryStockAdjustment}', [CategoryStockAdjustmentController::class, 'show'])->name('category-stock-adjustments.show');
    });

    // Budgets
    Route::middleware('permission:accounting.view,accounting.manage')->prefix('budgets')->name('budgets.')->group(function () {
        Route::get('/', [BudgetController::class, 'index'])->name('index');
        Route::get('/create', [BudgetController::class, 'create'])->name('create');
        Route::post('/', [BudgetController::class, 'store'])->name('store');
        Route::get('/report', [BudgetController::class, 'report'])->name('report');
    });

    // Backup routes
    Route::prefix('backups')->middleware('permission:settings.manage')->group(function () {
        Route::get('/', [BackupController::class, 'index'])->name('backups.index');
        Route::post('/', [BackupController::class, 'create'])->name('backups.create');
        Route::get('/{filename}', [BackupController::class, 'download'])->name('backups.download');
        Route::delete('/{filename}', [BackupController::class, 'destroy'])->name('backups.destroy');
    });

    // Session management
    Route::prefix('sessions')->group(function () {
        Route::get('/', [SessionController::class, 'index'])->name('sessions.index');
        Route::delete('/others', [SessionController::class, 'destroyOthers'])->name('sessions.destroy-others');
        Route::delete('/user/{user}', [SessionController::class, 'destroyUserSessions'])->name('sessions.destroy-user');
        Route::delete('/{session}', [SessionController::class, 'destroy'])->name('sessions.destroy');
    });

    // Security settings
    Route::prefix('security-settings')->middleware('permission:settings.manage')->group(function () {
        Route::get('/', [SecuritySettingsController::class, 'index'])->name('security-settings.index');
        Route::put('/', [SecuritySettingsController::class, 'update'])->name('security-settings.update');
    });

    // Onboarding
    Route::prefix('onboarding')->group(function () {
        Route::get('/', [OnboardingController::class, 'index'])->name('onboarding.index');
        Route::post('/company', [OnboardingController::class, 'updateCompany'])->name('onboarding.update-company');
        Route::post('/settings', [OnboardingController::class, 'updateSettings'])->name('onboarding.update-settings');
        Route::post('/users', [OnboardingController::class, 'createUsers'])->name('onboarding.create-users');
        Route::post('/complete', [OnboardingController::class, 'complete'])->name('onboarding.complete');
    });

    // Custom Reports
    Route::prefix('custom-reports')->group(function () {
        Route::get('/', [CustomReportController::class, 'index'])->name('custom-reports.index');
        Route::get('/fields', [CustomReportController::class, 'getFields'])->name('custom-reports.fields');
        Route::post('/generate', [CustomReportController::class, 'generate'])->name('custom-reports.generate');
        Route::post('/save', [CustomReportController::class, 'save'])->name('custom-reports.save');
        Route::post('/export-excel', [CustomReportController::class, 'exportExcel'])->name('custom-reports.export-excel');
        Route::post('/export-pdf', [CustomReportController::class, 'exportPdf'])->name('custom-reports.export-pdf');
        Route::get('/load/{id}', [CustomReportController::class, 'load'])->name('custom-reports.load');
        Route::delete('/{id}', [CustomReportController::class, 'destroy'])->name('custom-reports.destroy');
    });

    // Manufacturing
    Route::prefix('manufacturing')->group(function () {
        Route::get('/bom', [ManufacturingController::class, 'bomIndex'])->name('manufacturing.bom.index');
        Route::get('/bom/create', [ManufacturingController::class, 'bomCreate'])->name('manufacturing.bom.create');
        Route::post('/bom', [ManufacturingController::class, 'bomStore'])->name('manufacturing.bom.store');
        Route::get('/bom/{id}', [ManufacturingController::class, 'bomShow'])->name('manufacturing.bom.show');
        Route::get('/bom/{id}/edit', [ManufacturingController::class, 'bomEdit'])->name('manufacturing.bom.edit');
        Route::put('/bom/{id}', [ManufacturingController::class, 'bomUpdate'])->name('manufacturing.bom.update');
        Route::delete('/bom/{id}', [ManufacturingController::class, 'bomDestroy'])->name('manufacturing.bom.destroy');
        Route::get('/work-orders', [ManufacturingController::class, 'workOrderIndex'])->name('manufacturing.workorders.index');
        Route::get('/work-orders/create', [ManufacturingController::class, 'workOrderCreate'])->name('manufacturing.workorders.create');
        Route::post('/work-orders', [ManufacturingController::class, 'workOrderStore'])->name('manufacturing.workorders.store');
        Route::get('/work-orders/{id}', [ManufacturingController::class, 'workOrderShow'])->name('manufacturing.workorders.show');
        Route::put('/work-orders/{id}/status', [ManufacturingController::class, 'workOrderUpdateStatus'])->name('manufacturing.workorders.update-status');
    });

    // Employee Self-Service Portal
    Route::prefix('employee-portal')->group(function () {
        Route::get('/', [EmployeePortalController::class, 'dashboard'])->name('employee-portal.dashboard');
        Route::get('/attendance', [EmployeePortalController::class, 'attendance'])->name('employee-portal.attendance');
        Route::get('/salaries', [EmployeePortalController::class, 'salaries'])->name('employee-portal.salaries');
        Route::get('/profile', [EmployeePortalController::class, 'profile'])->name('employee-portal.profile');
        Route::put('/profile', [EmployeePortalController::class, 'updateProfile'])->name('employee-portal.update-profile');

        // Leave Management
        Route::get('/leaves', [EmployeePortalController::class, 'leaves'])->name('employee-portal.leaves');
        Route::post('/leaves', [EmployeePortalController::class, 'requestLeave'])->name('employee-portal.request-leave');
        Route::delete('/leaves/{leaveRequest}', [EmployeePortalController::class, 'cancelLeave'])->name('employee-portal.cancel-leave');

        // Today's Attendance & Break Tracking
        Route::get('/today', [EmployeePortalController::class, 'todayAttendance'])->name('employee-portal.today');
        Route::post('/breaks/start', [EmployeePortalController::class, 'startBreak'])->name('employee-portal.break-start');
        Route::post('/breaks/end', [EmployeePortalController::class, 'endBreak'])->name('employee-portal.break-end');

        // Security Settings
        Route::get('/security', [EmployeePortalController::class, 'security'])->name('employee-portal.security');
        Route::put('/security/password', [EmployeePortalController::class, 'updatePassword'])->name('employee-portal.update-password');
        Route::delete('/security/sessions', [EmployeePortalController::class, 'destroyOtherSessions'])->name('employee-portal.destroy-sessions');
    });

    // Chat System
    Route::prefix('chat')->name('chat.')->group(function () {
        Route::get('/', [ChatController::class, 'index'])->name('index');
        Route::get('/user/{recipient}', [ChatController::class, 'show'])->name('show');
        Route::post('/send', [ChatController::class, 'store'])->name('store');
        Route::get('/conversation/{conversation}/messages', [ChatController::class, 'getMessages'])->name('messages');
        Route::get('/unread-counts', [ChatController::class, 'unreadCounts'])->name('unread-counts');
    });

    // Proforma Invoices
    Route::resource('proforma-invoices', ProformaInvoiceController::class);
    Route::post('proforma-invoices/bulk-action', [ProformaInvoiceController::class, 'bulkAction'])->name('proforma-invoices.bulk-action');
    Route::post('proforma-invoices/bulk-export', [ProformaInvoiceController::class, 'bulkExportPdf'])->name('proforma-invoices.bulk-export');
    Route::post('proforma-invoices/{id}/convert', [ProformaInvoiceController::class, 'convertToBill'])->name('proforma-invoices.convert');
    Route::get('proforma-invoices/{id}/pdf', [ProformaInvoiceController::class, 'downloadPdf'])->name('proforma-invoices.pdf');

    // Delivery Challans
    Route::resource('delivery-challans', DeliveryChallanController::class);
    Route::post('delivery-challans/bulk-action', [DeliveryChallanController::class, 'bulkAction'])->name('delivery-challans.bulk-action');
    Route::post('delivery-challans/bulk-export', [DeliveryChallanController::class, 'bulkExportPdf'])->name('delivery-challans.bulk-export');
    Route::get('delivery-challans/{id}/pdf', [DeliveryChallanController::class, 'pdf'])->name('delivery-challans.pdf');
    Route::put('delivery-challans/{id}/status', [DeliveryChallanController::class, 'updateStatus'])->name('delivery-challans.update-status');

    // Recurring Invoices
    Route::resource('recurring-invoices', RecurringInvoiceController::class);
    Route::post('recurring-invoices/bulk-action', [RecurringInvoiceController::class, 'bulkAction'])->name('recurring-invoices.bulk-action');
    Route::put('recurring-invoices/{id}/toggle', [RecurringInvoiceController::class, 'toggleActive'])->name('recurring-invoices.toggle');

    // Currencies
    Route::resource('currencies', CurrencyController::class)->except(['show']);

    // ========================================
    // TRANSPORTATION MANAGEMENT SYSTEM
    // ========================================

    // Vehicles
    Route::resource('vehicles', VehicleController::class);
    Route::put('vehicles/{id}/status', [VehicleController::class, 'updateStatus'])->name('vehicles.update-status');

    // Drivers
    Route::resource('drivers', DriverController::class);
    Route::put('drivers/{id}/status', [DriverController::class, 'updateStatus'])->name('drivers.update-status');

    // Transport Routes (Employee Transport)
    Route::resource('transport-routes', TransportRouteController::class);
    Route::get('transport-routes/{id}/allocations', [TransportRouteController::class, 'allocations'])->name('transport-routes.allocations');
    Route::post('transport-routes/{id}/allocations', [TransportRouteController::class, 'storeAllocation'])->name('transport-routes.allocations.store');
    Route::delete('transport-routes/{id}/allocations/{allocationId}', [TransportRouteController::class, 'removeAllocation'])->name('transport-routes.allocations.remove');

    // Delivery Trips (Goods Delivery)
    Route::resource('delivery-trips', DeliveryTripController::class);
    Route::post('delivery-trips/{id}/start', [DeliveryTripController::class, 'start'])->name('delivery-trips.start');
    Route::post('delivery-trips/{id}/complete', [DeliveryTripController::class, 'complete'])->name('delivery-trips.complete');
    Route::post('delivery-trips/{id}/cancel', [DeliveryTripController::class, 'cancel'])->name('delivery-trips.cancel');
    Route::put('delivery-trips/{tripId}/items/{itemId}/status', [DeliveryTripController::class, 'updateItemStatus'])->name('delivery-trips.items.update-status');

    // Vehicle Expenses
    Route::resource('vehicle-expenses', VehicleExpenseController::class);
});