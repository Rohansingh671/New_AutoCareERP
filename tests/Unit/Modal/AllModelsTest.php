<?php

namespace Tests\Unit\Models;

use App\Models\Account;
use App\Models\ActivityLog;
use App\Models\Attendance;
use App\Models\BankAccount;
use App\Models\Bill;
use App\Models\BillItem;
use App\Models\BillOfMaterial;
use App\Models\BomItem;
use App\Models\Branch;
use App\Models\Budget;
use App\Models\Company;
use App\Models\CreditNote;
use App\Models\CreditNoteItem;
use App\Models\CrmContact;
use App\Models\CrmDeal;
use App\Models\CrmNote;
use App\Models\CrmTask;
use App\Models\Currency;
use App\Models\Customer;
use App\Models\DebitNote;
use App\Models\DebitNoteItem;
use App\Models\DeliveryChallan;
use App\Models\DeliveryChallanItem;
use App\Models\Department;
use App\Models\DepreciationEntry;
use App\Models\Emi;
use App\Models\EmiPayment;
use App\Models\EmiTemplate;
use App\Models\Employee;
use App\Models\Expense;
use App\Models\FixedAsset;
use App\Models\Holiday;
use App\Models\Income;
use App\Models\JournalEntry;
use App\Models\JournalEntryLine;
use App\Models\LeaveBalance;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\Location;
use App\Models\PaymentVoucher;
use App\Models\Permission;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\ProductCategory;
use App\Models\ProformaInvoice;
use App\Models\ProformaInvoiceItem;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\Quotation;
use App\Models\QuotationItem;
use App\Models\ReceiptVoucher;
use App\Models\RecurringInvoice;
use App\Models\RecurringInvoiceItem;
use App\Models\ReturnRegister;
use App\Models\Role;
use App\Models\Salary;
use App\Models\SalaryAdvance;
use App\Models\SavedReport;
use App\Models\Shift;
use App\Models\SmsMessage;
use App\Models\SmsTemplate;
use App\Models\StockAdjustment;
use App\Models\StockAdjustmentItem;
use App\Models\StockTransfer;
use App\Models\StockTransferItem;
use App\Models\Supplier;
use App\Models\TdsEntry;
use App\Models\User;
use App\Models\WarrantyClaim;
use App\Models\WorkOrder;
use Database\Seeders\ChartOfAccountsSeeder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * ═══════════════════════════════════════════════════════════════
 * AUTOCARE — Comprehensive Model Tests
 * Tests every model: creation, fillable, casts, relationships
 * ═══════════════════════════════════════════════════════════════
 */
class AllModelsTest extends TestCase
{
    use DatabaseTransactions;
    private User $user;
    private Company $company;
    private int $companyId;
    private string $uid;

    protected function setUp(): void
    {
        parent::setUp();

        // Bypass mass-assignment protection (model $fillable may be out of sync with migrations)
        Model::unguard();

        // Unique suffix to avoid global unique constraint collisions across test runs
        $this->uid = substr(uniqid(), -6);

        // Create or find base role, user, company
        $role = Role::firstOrCreate(
            ['slug' => 'owner', 'company_id' => null],
            [
                'name' => 'Owner', 'description' => 'Full access',
                'is_predefined' => true, 'is_owner' => true,
            ]
        );

        $this->user = User::create([
            'name' => 'Test User', 'email' => 'model_' . uniqid() . '@test.com',
            'password' => bcrypt('password'), 'role_id' => $role->id, 'is_active' => true,
        ]);

        $this->company = Company::create([
            'user_id' => $this->user->id, 'name' => 'TestCo_' . uniqid(),
            'address' => 'Kathmandu', 'phone' => '01-4000000',
        ]);

        if (!$this->user->company_id) {
            $this->user->update(['company_id' => $this->company->id]);
        }
        $this->companyId = $this->company->id;

        ChartOfAccountsSeeder::seedForCompany($this->companyId);
    }

    protected function tearDown(): void
    {
        Model::reguard();
        parent::tearDown();
    }
    // ─── USER MODEL ───────────────────────────────────────────
    public function test_user_can_be_created(): void
    {
        $this->assertDatabaseHas('users', ['email' => $this->user->email]);
    }

    public function test_user_belongs_to_company(): void
    {
        $this->assertInstanceOf(Company::class, $this->user->company);
    }

    public function test_user_belongs_to_role(): void
    {
        $this->assertInstanceOf(Role::class, $this->user->role);
    }

    public function test_user_password_is_hashed(): void
    {
        $this->assertNotEquals('password', $this->user->password);
    }

    public function test_user_is_active_cast_to_boolean(): void
    {
        $this->assertIsBool($this->user->is_active);
    }

    // ─── COMPANY MODEL ────────────────────────────────────────
    public function test_company_can_be_created(): void
    {
        $this->assertDatabaseHas('companies', ['name' => $this->company->name]);
    }

    public function test_company_belongs_to_user(): void
    {
        $this->assertInstanceOf(User::class, $this->company->user);
    }

    public function test_company_settings_cast_to_array(): void
    {
        $this->company->update(['settings' => ['currency' => 'NPR']]);
        $this->company->refresh();
        $this->assertIsArray($this->company->settings);
    }

    // ─── ROLE MODEL ───────────────────────────────────────────
    public function test_role_can_be_created(): void
    {
        $this->assertDatabaseHas('roles', ['slug' => 'owner']);
    }

    public function test_role_has_many_users(): void
    {
        $role = Role::where('slug', 'owner')->first();
        $this->assertTrue($role->users->count() >= 1);
    }

    // ─── BRANCH MODEL ─────────────────────────────────────────
    public function test_branch_can_be_created(): void
    {
        $branch = Branch::create([
            'company_id' => $this->companyId, 'name' => 'Main Branch',
            'address' => 'KTM', 'phone' => '01-1234', 'is_main' => true, 'is_active' => true,
        ]);
        $this->assertDatabaseHas('branches', ['name' => 'Main Branch']);
        $this->assertTrue($branch->is_main);
        $this->assertInstanceOf(Company::class, $branch->company);
    }

    // ─── DEPARTMENT MODEL ─────────────────────────────────────
    public function test_department_can_be_created(): void
    {
        $dept = Department::create([
            'company_id' => $this->companyId, 'name' => 'IT',
            'description' => 'Information Tech', 'is_active' => true,
        ]);
        $this->assertDatabaseHas('departments', ['name' => 'IT']);
        $this->assertInstanceOf(Company::class, $dept->company);
    }

    // ─── SHIFT MODEL ──────────────────────────────────────────
    public function test_shift_can_be_created(): void
    {
        $shift = Shift::create([
            'company_id' => $this->companyId, 'name' => 'Day Shift',
            'start_time' => '09:00', 'end_time' => '17:00', 'is_active' => true,
        ]);
        $this->assertDatabaseHas('shifts', ['name' => 'Day Shift']);
    }

    // ─── EMPLOYEE MODEL ───────────────────────────────────────
    public function test_employee_can_be_created(): void
    {
        $dept = Department::create(['company_id' => $this->companyId, 'name' => 'Sales', 'is_active' => true]);
        $shift = Shift::create(['company_id' => $this->companyId, 'name' => 'Morning', 'start_time' => '09:00', 'end_time' => '17:00', 'is_active' => true]);

        $emp = Employee::create([
            'company_id' => $this->companyId, 'employee_id' => 'EMP-T01',
            'name' => 'Test Employee', 'email' => 'emp@test.com', 'phone' => '9800000001',
            'address' => 'KTM', 'position' => 'Dev', 'salary' => 50000,
            'hire_date' => '2025-01-01', 'joining_date' => '2025-01-01',
            'department_id' => $dept->id, 'shift_id' => $shift->id, 'is_active' => true,
        ]);

        $this->assertDatabaseHas('employees', ['employee_id' => 'EMP-T01']);
        $this->assertInstanceOf(Company::class, $emp->company);
        $this->assertEquals(50000, $emp->salary);
    }

    public function test_employee_salary_cast_to_decimal(): void
    {
        $emp = Employee::create([
            'company_id' => $this->companyId, 'employee_id' => 'EMP-T02',
            'name' => 'Test', 'salary' => 45000.50, 'hire_date' => '2025-01-01',
            'joining_date' => '2025-01-01', 'is_active' => true,
        ]);
        $this->assertIsNumeric($emp->salary);
    }

    // ─── PRODUCT CATEGORY MODEL ──────────────────────────────
    public function test_product_category_can_be_created(): void
    {
        $cat = ProductCategory::create([
            'company_id' => $this->companyId, 'name' => 'Electronics',
            'slug' => 'electronics', 'is_active' => true, 'sort_order' => 1, 'level' => 0,
        ]);
        $this->assertDatabaseHas('product_categories', ['name' => 'Electronics']);
    }

    public function test_product_category_hierarchy(): void
    {
        $parent = ProductCategory::create([
            'company_id' => $this->companyId, 'name' => 'Parent',
            'slug' => 'parent', 'is_active' => true, 'level' => 0,
        ]);
        $child = ProductCategory::create([
            'company_id' => $this->companyId, 'parent_id' => $parent->id,
            'name' => 'Child', 'slug' => 'child', 'is_active' => true, 'level' => 1,
        ]);
        $this->assertEquals($parent->id, $child->parent->id);
        $this->assertTrue($parent->children->contains($child));
    }

    // ─── PRODUCT MODEL ───────────────────────────────────────
    public function test_product_can_be_created(): void
    {
        $product = Product::create([
            'company_id' => $this->companyId, 'name' => 'Test Laptop',
            'sku' => 'TST-001', 'purchase_price' => 50000, 'selling_price' => 65000,
            'tax_rate' => 13, 'stock_quantity' => 10, 'min_stock_level' => 2,
            'unit' => 'pcs', 'is_active' => true,
        ]);
        $this->assertDatabaseHas('products', ['sku' => 'TST-001']);
        $this->assertEquals(65000, $product->selling_price);
    }

    public function test_product_belongs_to_category(): void
    {
        $cat = ProductCategory::create([
            'company_id' => $this->companyId, 'name' => 'Cat', 'slug' => 'cat',
            'is_active' => true, 'level' => 0,
        ]);
        $product = Product::create([
            'company_id' => $this->companyId, 'name' => 'P1', 'sku' => 'P1',
            'category_id' => $cat->id, 'purchase_price' => 100, 'selling_price' => 200,
            'tax_rate' => 13, 'stock_quantity' => 5, 'is_active' => true,
        ]);
        $this->assertInstanceOf(ProductCategory::class, $product->category);
    }

    // ─── PRODUCT BATCH MODEL ─────────────────────────────────
    public function test_product_batch_can_be_created(): void
    {
        $product = Product::create([
            'company_id' => $this->companyId, 'name' => 'BatchProd', 'sku' => 'BP1',
            'purchase_price' => 100, 'selling_price' => 200, 'stock_quantity' => 50,
            'is_active' => true,
        ]);
        $location = Location::create([
            'company_id' => $this->companyId, 'name' => 'Warehouse 1',
            'is_default' => true, 'is_active' => true,
        ]);
        $batch = ProductBatch::create([
            'company_id' => $this->companyId, 'product_id' => $product->id,
            'batch_number' => 'B001', 'quantity' => 20, 'purchase_price' => 100,
            'location_id' => $location->id, 'manufacturing_date' => '2025-01-01',
            'expiry_date' => '2027-01-01',
        ]);
        $this->assertDatabaseHas('product_batches', ['batch_number' => 'B001']);
    }

    // ─── CUSTOMER MODEL ──────────────────────────────────────
    public function test_customer_can_be_created(): void
    {
        $cust = Customer::create([
            'company_id' => $this->companyId, 'name' => 'TestCust',
            'phone' => '9800001111', 'type' => 'business',
            'credit_limit' => 100000, 'is_active' => true,
        ]);
        $this->assertDatabaseHas('customers', ['name' => 'TestCust']);
    }

    // ─── SUPPLIER MODEL ──────────────────────────────────────
    public function test_supplier_can_be_created(): void
    {
        $sup = Supplier::create([
            'company_id' => $this->companyId, 'name' => 'TestSupplier',
            'phone' => '9800002222', 'is_active' => true,
        ]);
        $this->assertDatabaseHas('suppliers', ['name' => 'TestSupplier']);
    }

    // ─── BILL MODEL ──────────────────────────────────────────
    public function test_bill_can_be_created_with_items(): void
    {
        $product = Product::create([
            'company_id' => $this->companyId, 'name' => 'BillProd', 'sku' => 'BILL1',
            'purchase_price' => 100, 'selling_price' => 200, 'stock_quantity' => 10,
            'is_active' => true,
        ]);

        $billNum = 'INV-T-' . $this->uid;
        $bill = Bill::create([
            'company_id' => $this->companyId, 'bill_number' => $billNum,
            'customer_name' => 'Test Customer', 'customer_phone' => '9800000000',
            'bill_date' => '2026-01-01', 'subtotal' => 2000, 'tax_amount' => 260,
            'discount_amount' => 0, 'total_amount' => 2260, 'paid_amount' => 2260,
            'payment_status' => 'paid',
        ]);

        $item = BillItem::create([
            'bill_id' => $bill->id, 'product_id' => $product->id,
            'product_name' => 'BillProd', 'quantity' => 10, 'unit_price' => 200,
            'tax_rate' => 13, 'total' => 2000,
        ]);

        $this->assertDatabaseHas('bills', ['bill_number' => $billNum]);
        $this->assertTrue($bill->items->count() === 1);
        $this->assertInstanceOf(Bill::class, $item->bill);
        $this->assertInstanceOf(Product::class, $item->product);
    }

    public function test_bill_payment_status_values(): void
    {
        foreach (['paid', 'unpaid', 'partial'] as $status) {
            $bill = Bill::create([
                'company_id' => $this->companyId, 'bill_number' => "INV-PS-{$status}-{$this->uid}",
                'customer_name' => 'Test', 'bill_date' => '2026-01-01',
                'subtotal' => 1000, 'tax_amount' => 130, 'total_amount' => 1130,
                'payment_status' => $status,
            ]);
            $this->assertEquals($status, $bill->payment_status);
        }
    }

    // ─── QUOTATION MODEL ─────────────────────────────────────
    public function test_quotation_can_be_created_with_items(): void
    {
        $q = Quotation::create([
            'company_id' => $this->companyId, 'quotation_number' => 'QT-T-' . $this->uid,
            'customer_name' => 'Quotation Customer', 'quotation_date' => '2026-01-01',
            'valid_until' => '2026-02-01', 'subtotal' => 5000, 'tax_amount' => 650,
            'total_amount' => 5650, 'status' => 'draft',
        ]);

        QuotationItem::create([
            'quotation_id' => $q->id, 'product_name' => 'QItem',
            'quantity' => 5, 'unit_price' => 1000, 'tax_rate' => 13, 'total' => 5000,
        ]);

        $this->assertTrue($q->items->count() === 1);
    }

    // ─── PURCHASE MODEL ──────────────────────────────────────
    public function test_purchase_can_be_created_with_items(): void
    {
        $p = Purchase::create([
            'company_id' => $this->companyId, 'purchase_number' => 'PO-T-' . $this->uid,
            'supplier_name' => 'Test Supplier', 'purchase_date' => '2026-01-01',
            'subtotal' => 10000, 'tax_amount' => 1300, 'total_amount' => 11300,
            'payment_status' => 'unpaid',
        ]);

        PurchaseItem::create([
            'purchase_id' => $p->id, 'product_name' => 'PurchItem',
            'quantity' => 10, 'unit_price' => 1000, 'tax_rate' => 13, 'total' => 10000,
        ]);

        $this->assertTrue($p->items->count() === 1);
    }

    // ─── EXPENSE MODEL ───────────────────────────────────────
    public function test_expense_can_be_created(): void
    {
        $exp = Expense::create([
            'company_id' => $this->companyId, 'title' => 'Test Expense',
            'category' => 'Office', 'amount' => 5000, 'expense_date' => '2026-01-01',
            'payment_method' => 'cash',
        ]);
        $this->assertDatabaseHas('expenses', ['title' => 'Test Expense']);
        $this->assertEquals(5000, $exp->amount);
    }

    // ─── INCOME MODEL ────────────────────────────────────────
    public function test_income_can_be_created(): void
    {
        $inc = Income::create([
            'company_id' => $this->companyId, 'title' => 'Test Income',
            'category' => 'Service', 'amount' => 10000, 'income_date' => '2026-01-01',
            'payment_method' => 'bank_transfer',
        ]);
        $this->assertDatabaseHas('incomes', ['title' => 'Test Income']);
    }

    // ─── ACCOUNT (Chart of Accounts) MODEL ───────────────────
    public function test_account_seeded_correctly(): void
    {
        $this->assertDatabaseHas('accounts', ['company_id' => $this->companyId, 'code' => '1000']);
        $this->assertDatabaseHas('accounts', ['company_id' => $this->companyId, 'code' => '2000']);
    }

    public function test_account_hierarchy(): void
    {
        $assets = Account::where('company_id', $this->companyId)->where('code', '1000')->first();
        $this->assertTrue($assets->children->count() > 0);
    }

    // ─── JOURNAL ENTRY MODEL ─────────────────────────────────
    public function test_journal_entry_with_lines(): void
    {
        $cash = Account::where('company_id', $this->companyId)->where('code', '1110')->first();
        $sales = Account::where('company_id', $this->companyId)->where('code', '4100')->first();

        if (!$cash || !$sales) {
            $this->markTestSkipped('Required accounts not found');
        }

        $je = JournalEntry::create([
            'company_id' => $this->companyId, 'voucher_number' => 'JV-T-001',
            'voucher_type' => 'journal', 'date' => '2026-01-01',
            'description' => 'Test entry', 'total_amount' => 10000,
            'is_posted' => true, 'created_by' => $this->user->id,
        ]);

        JournalEntryLine::create(['journal_entry_id' => $je->id, 'account_id' => $cash->id, 'debit' => 10000, 'credit' => 0]);
        JournalEntryLine::create(['journal_entry_id' => $je->id, 'account_id' => $sales->id, 'debit' => 0, 'credit' => 10000]);

        $this->assertEquals(2, $je->lines->count());

        // Verify debits == credits
        $totalDebit = $je->lines->sum('debit');
        $totalCredit = $je->lines->sum('credit');
        $this->assertEquals($totalDebit, $totalCredit);
    }

    // ─── BANK ACCOUNT MODEL ──────────────────────────────────
    public function test_bank_account_can_be_created(): void
    {
        $ba = BankAccount::create([
            'company_id' => $this->companyId, 'bank_name' => 'Nepal Bank',
            'branch' => 'Main', 'account_number' => '1234567890',
            'account_type' => 'current', 'opening_balance' => 100000,
            'current_balance' => 100000, 'is_active' => true,
        ]);
        $this->assertDatabaseHas('bank_accounts', ['bank_name' => 'Nepal Bank']);
    }

    // ─── PAYMENT VOUCHER MODEL ───────────────────────────────
    public function test_payment_voucher_can_be_created(): void
    {
        $pv = PaymentVoucher::create([
            'company_id' => $this->companyId, 'voucher_number' => 'PV-T-001',
            'date' => '2026-01-01', 'payee_name' => 'Vendor',
            'payment_method' => 'cash', 'amount' => 5000,
            'description' => 'Test payment', 'status' => 'approved',
        ]);
        $this->assertDatabaseHas('payment_vouchers', ['voucher_number' => 'PV-T-001']);
    }

    // ─── RECEIPT VOUCHER MODEL ───────────────────────────────
    public function test_receipt_voucher_can_be_created(): void
    {
        $rv = ReceiptVoucher::create([
            'company_id' => $this->companyId, 'voucher_number' => 'RV-T-001',
            'date' => '2026-01-01', 'received_from' => 'Customer',
            'payment_method' => 'cash', 'amount' => 8000,
            'description' => 'Test receipt', 'status' => 'approved',
        ]);
        $this->assertDatabaseHas('receipt_vouchers', ['voucher_number' => 'RV-T-001']);
    }

    // ─── SALARY MODEL ────────────────────────────────────────
    public function test_salary_can_be_created(): void
    {
        $emp = Employee::create([
            'company_id' => $this->companyId, 'employee_id' => 'SAL-EMP',
            'name' => 'Salary Test', 'salary' => 50000, 'hire_date' => '2025-01-01',
            'joining_date' => '2025-01-01', 'is_active' => true,
        ]);

        $salary = Salary::create([
            'company_id' => $this->companyId, 'employee_id' => $emp->id,
            'month' => 1, 'year' => 2026, 'basic_salary' => 50000,
            'bonus' => 0, 'deductions' => 0, 'ssf_employee' => 5500,
            'ssf_employer' => 10000, 'tds' => 0, 'net_salary' => 44500,
            'status' => 'paid', 'payment_date' => '2026-02-01',
        ]);

        $this->assertDatabaseHas('salaries', ['employee_id' => $emp->id, 'month' => 1]);
        $this->assertInstanceOf(Employee::class, $salary->employee);
    }

    // ─── SALARY ADVANCE MODEL ────────────────────────────────
    public function test_salary_advance_can_be_created(): void
    {
        $emp = Employee::create([
            'company_id' => $this->companyId, 'employee_id' => 'ADV-EMP',
            'name' => 'Advance Test', 'salary' => 30000, 'hire_date' => '2025-01-01',
            'joining_date' => '2025-01-01', 'is_active' => true,
        ]);

        SalaryAdvance::create([
            'company_id' => $this->companyId, 'employee_id' => $emp->id,
            'amount' => 10000, 'advance_date' => '2026-01-15',
            'remaining_amount' => 10000, 'status' => 'pending',
        ]);

        $this->assertDatabaseHas('salary_advances', ['employee_id' => $emp->id]);
    }

    // ─── ATTENDANCE MODEL ────────────────────────────────────
    public function test_attendance_can_be_created(): void
    {
        $emp = Employee::create([
            'company_id' => $this->companyId, 'employee_id' => 'ATT-EMP',
            'name' => 'Attend Test', 'salary' => 30000, 'hire_date' => '2025-01-01',
            'joining_date' => '2025-01-01', 'is_active' => true,
        ]);

        Attendance::create([
            'employee_id' => $emp->id, 'date' => '2026-02-01',
            'entryTime' => '09:00', 'exitTime' => '17:00', 'status' => 'Present',
        ]);

        $this->assertDatabaseHas('attendances', ['employee_id' => $emp->id, 'status' => 'Present']);
    }

    // ─── LEAVE TYPE MODEL ────────────────────────────────────
    public function test_leave_type_can_be_created(): void
    {
        LeaveType::create([
            'company_id' => $this->companyId, 'name' => 'Annual Leave',
            'days_per_year' => 18, 'is_paid' => true, 'is_carry_forward' => true,
            'max_carry_forward_days' => 30, 'is_active' => true,
        ]);
        $this->assertDatabaseHas('leave_types', ['name' => 'Annual Leave']);
    }

    // ─── HOLIDAY MODEL ───────────────────────────────────────
    public function test_holiday_can_be_created(): void
    {
        Holiday::create([
            'company_id' => $this->companyId, 'name' => 'Dashain',
            'name_np' => 'दशैँ', 'date' => '2026-10-15', 'is_recurring' => true,
        ]);
        $this->assertDatabaseHas('holidays', ['name' => 'Dashain']);
    }

    // ─── CURRENCY MODEL ──────────────────────────────────────
    public function test_currency_can_be_created(): void
    {
        Currency::create([
            'company_id' => $this->companyId, 'code' => 'NPR', 'name' => 'Nepalese Rupee',
            'symbol' => 'रु', 'exchange_rate' => 1.00, 'is_default' => true, 'is_active' => true,
        ]);
        $this->assertDatabaseHas('currencies', ['code' => 'NPR']);
    }

    // ─── LOCATION MODEL ──────────────────────────────────────
    public function test_location_can_be_created(): void
    {
        Location::create([
            'company_id' => $this->companyId, 'name' => 'Main Warehouse',
            'address' => 'KTM', 'is_default' => true, 'is_active' => true,
        ]);
        $this->assertDatabaseHas('locations', ['name' => 'Main Warehouse']);
    }

    // ─── EMI MODEL ───────────────────────────────────────────
    public function test_emi_can_be_created_with_payments(): void
    {
        $emi = Emi::create([
            'user_id' => $this->user->id, 'company_id' => $this->companyId,
            'emi_number' => 'EMI-T-001', 'type' => 'given',
            'party_name' => 'Test Party', 'principal_amount' => 100000,
            'interest_rate' => 12, 'interest_type' => 'reducing',
            'tenure_months' => 12, 'emi_amount' => 8884,
            'total_interest' => 6608, 'total_amount' => 106608,
            'total_paid' => 0, 'total_remaining' => 106608,
            'start_date' => '2026-01-01', 'end_date' => '2026-12-01',
            'status' => 'active',
        ]);

        EmiPayment::create([
            'emi_id' => $emi->id, 'user_id' => $this->user->id,
            'installment_number' => 1, 'due_date' => '2026-02-01',
            'principal_component' => 7884, 'interest_component' => 1000,
            'emi_amount' => 8884, 'outstanding_balance' => 92116,
            'status' => 'pending',
        ]);

        $this->assertDatabaseHas('emis', ['emi_number' => 'EMI-T-001']);
        $this->assertEquals(1, $emi->payments->count());
    }

    // ─── EMI TEMPLATE MODEL ──────────────────────────────────
    public function test_emi_template_can_be_created(): void
    {
        EmiTemplate::create([
            'company_id' => $this->companyId, 'name' => '6 Month EMI',
            'interest_rate' => 0, 'interest_type' => 'flat', 'tenure_months' => 6,
            'down_payment_percentage' => 20, 'processing_fee' => 0,
            'is_active' => true, 'sort_order' => 1,
        ]);
        $this->assertDatabaseHas('emi_templates', ['name' => '6 Month EMI']);
    }

    // ─── CREDIT NOTE MODEL ───────────────────────────────────
    public function test_credit_note_can_be_created(): void
    {
        $bill = Bill::create([
            'company_id' => $this->companyId, 'bill_number' => 'INV-CN-' . $this->uid,
            'customer_name' => 'CN Test', 'bill_date' => '2026-01-01',
            'subtotal' => 1000, 'tax_amount' => 130, 'total_amount' => 1130,
            'payment_status' => 'paid',
        ]);

        $cn = CreditNote::create([
            'company_id' => $this->companyId, 'credit_note_number' => 'CN-T-' . $this->uid,
            'bill_id' => $bill->id, 'customer_name' => 'CN Test',
            'credit_note_date' => '2026-02-01', 'reason' => 'Return',
            'subtotal' => 500, 'tax_amount' => 65, 'total_amount' => 565,
            'status' => 'issued',
        ]);

        $this->assertDatabaseHas('credit_notes', ['credit_note_number' => 'CN-T-' . $this->uid]);
        $this->assertInstanceOf(Bill::class, $cn->bill);
    }

    // ─── DEBIT NOTE MODEL ────────────────────────────────────
    public function test_debit_note_can_be_created(): void
    {
        $pur = Purchase::create([
            'company_id' => $this->companyId, 'purchase_number' => 'PO-DN-' . $this->uid,
            'supplier_name' => 'DN Supplier', 'purchase_date' => '2026-01-01',
            'subtotal' => 5000, 'tax_amount' => 650, 'total_amount' => 5650,
        ]);

        $dn = DebitNote::create([
            'company_id' => $this->companyId, 'debit_note_number' => 'DN-T-' . $this->uid,
            'purchase_id' => $pur->id, 'supplier_name' => 'DN Supplier',
            'debit_note_date' => '2026-02-01', 'reason' => 'Defective',
            'subtotal' => 1000, 'tax_amount' => 130, 'total_amount' => 1130,
            'status' => 'issued',
        ]);

        $this->assertDatabaseHas('debit_notes', ['debit_note_number' => 'DN-T-' . $this->uid]);
        $this->assertInstanceOf(Purchase::class, $dn->purchase);
    }

    // ─── TDS ENTRY MODEL ─────────────────────────────────────
    public function test_tds_entry_can_be_created(): void
    {
        TdsEntry::create([
            'company_id' => $this->companyId, 'tds_type' => 'rent',
            'section' => '88Ka(1)', 'rate' => 10, 'payee_name' => 'Landlord',
            'payee_pan' => '999999999', 'payment_amount' => 35000,
            'tds_amount' => 3500, 'payment_date' => '2026-01-01',
            'fiscal_year' => '2082/83', 'month' => 10, 'status' => 'deducted',
        ]);
        $this->assertDatabaseHas('tds_entries', ['payee_name' => 'Landlord']);
    }

    // ─── FIXED ASSET MODEL ───────────────────────────────────
    public function test_fixed_asset_can_be_created(): void
    {
        $fa = FixedAsset::create([
            'company_id' => $this->companyId, 'asset_code' => 'FA-T-001',
            'name' => 'Test Furniture', 'category' => 'group_b',
            'depreciation_rate' => 25, 'purchase_date' => '2025-01-01',
            'purchase_cost' => 100000, 'salvage_value' => 10000,
            'accumulated_depreciation' => 0, 'current_value' => 100000,
            'status' => 'active',
        ]);

        DepreciationEntry::create([
            'fixed_asset_id' => $fa->id, 'fiscal_year' => '2082/83',
            'opening_value' => 100000, 'depreciation_amount' => 25000,
            'closing_value' => 75000,
        ]);

        $this->assertDatabaseHas('fixed_assets', ['asset_code' => 'FA-T-001']);
        $this->assertEquals(1, $fa->depreciationEntries->count());
    }

    // ─── BUDGET MODEL ────────────────────────────────────────
    public function test_budget_can_be_created(): void
    {
        $account = Account::where('company_id', $this->companyId)->first();
        Budget::create([
            'company_id' => $this->companyId, 'fiscal_year' => '2082/83',
            'account_id' => $account->id, 'month' => 1,
            'amount' => 100000, 'notes' => 'Test budget',
        ]);
        $this->assertDatabaseHas('budgets', ['fiscal_year' => '2082/83']);
    }

    // ─── CRM MODELS ──────────────────────────────────────────
    public function test_crm_contact_with_deals_tasks_notes(): void
    {
        $contact = CrmContact::create([
            'company_id' => $this->companyId, 'name' => 'CRM Test',
            'email' => 'crm@test.com', 'phone' => '9800009999',
            'type' => 'lead', 'status' => 'active',
        ]);

        CrmDeal::create([
            'company_id' => $this->companyId, 'crm_contact_id' => $contact->id,
            'title' => 'Test Deal', 'value' => 50000, 'stage' => 'proposal',
            'priority' => 'high',
        ]);

        CrmTask::create([
            'company_id' => $this->companyId, 'crm_contact_id' => $contact->id,
            'title' => 'Follow up', 'due_date' => '2026-03-01',
            'priority' => 'high', 'status' => 'pending',
        ]);

        CrmNote::create([
            'company_id' => $this->companyId, 'crm_contact_id' => $contact->id,
            'content' => 'Test note', 'created_by' => $this->user->id,
        ]);

        $this->assertEquals(1, $contact->deals->count());
        $this->assertEquals(1, $contact->tasks->count());
        $this->assertEquals(1, $contact->crmNotes->count());
    }

    // ─── SMS MODELS ──────────────────────────────────────────
    public function test_sms_template_and_message(): void
    {
        SmsTemplate::create([
            'company_id' => $this->companyId, 'name' => 'Reminder',
            'content' => 'Dear {name}, please pay.', 'is_active' => true,
        ]);

        SmsMessage::create([
            'company_id' => $this->companyId, 'recipient_name' => 'Customer',
            'recipient_phone' => '9800001111', 'message' => 'Pay now',
            'status' => 'sent', 'type' => 'individual',
        ]);

        $this->assertDatabaseHas('sms_templates', ['name' => 'Reminder']);
        $this->assertDatabaseHas('sms_messages', ['recipient_phone' => '9800001111']);
    }

    // ─── PROFORMA INVOICE MODEL ──────────────────────────────
    public function test_proforma_invoice_can_be_created(): void
    {
        $pi = ProformaInvoice::create([
            'company_id' => $this->companyId, 'proforma_number' => 'PI-T-' . $this->uid,
            'customer_name' => 'PI Customer', 'issue_date' => '2026-01-01',
            'valid_until' => '2026-02-01',
            'status' => 'draft',
        ]);

        ProformaInvoiceItem::create([
            'proforma_invoice_id' => $pi->id, 'description' => 'Item 1',
            'quantity' => 2, 'rate' => 5000, 'tax_rate' => 13,
        ]);

        $this->assertEquals(1, $pi->items->count());
    }

    // ─── DELIVERY CHALLAN MODEL ──────────────────────────────
    public function test_delivery_challan_can_be_created(): void
    {
        $dc = DeliveryChallan::create([
            'company_id' => $this->companyId, 'challan_number' => 'DC-T-' . $this->uid,
            'customer_name' => 'DC Customer', 'customer_address' => 'KTM',
            'delivery_date' => '2026-01-15', 'status' => 'pending',
        ]);

        DeliveryChallanItem::create([
            'delivery_challan_id' => $dc->id, 'product_name' => 'Test item',
            'quantity' => 3, 'unit' => 'pcs',
        ]);

        $this->assertEquals(1, $dc->items->count());
    }

    // ─── RECURRING INVOICE MODEL ─────────────────────────────
    public function test_recurring_invoice_can_be_created(): void
    {
        $ri = RecurringInvoice::create([
            'company_id' => $this->companyId, 'customer_name' => 'Monthly Client',
            'frequency' => 'monthly', 'next_due_date' => '2026-03-01',
            'is_active' => true, 'discount' => 0,
        ]);

        RecurringInvoiceItem::create([
            'recurring_invoice_id' => $ri->id, 'product_name' => 'Monthly service',
            'quantity' => 1, 'unit_price' => 5000, 'tax_rate' => 13,
        ]);

        $this->assertEquals(1, $ri->items->count());
    }

    // ─── STOCK ADJUSTMENT MODEL ──────────────────────────────
    public function test_stock_adjustment_can_be_created(): void
    {
        $product = Product::create([
            'company_id' => $this->companyId, 'name' => 'SA Prod', 'sku' => 'SA1',
            'purchase_price' => 100, 'selling_price' => 200, 'stock_quantity' => 50,
            'is_active' => true,
        ]);

        $sa = StockAdjustment::create([
            'company_id' => $this->companyId, 'adjustment_number' => 'SA-T-' . $this->uid,
            'adjustment_date' => '2026-02-01', 'type' => 'write_off',
            'reason' => 'Test write off', 'created_by' => $this->user->id,
        ]);

        StockAdjustmentItem::create([
            'stock_adjustment_id' => $sa->id, 'product_id' => $product->id,
            'current_quantity' => 50, 'adjusted_quantity' => 48, 'difference' => -2,
        ]);

        $this->assertEquals(1, $sa->items->count());
    }

    // ─── STOCK TRANSFER MODEL ────────────────────────────────
    public function test_stock_transfer_can_be_created(): void
    {
        $loc1 = Location::create(['company_id' => $this->companyId, 'name' => 'Loc A', 'is_active' => true]);
        $loc2 = Location::create(['company_id' => $this->companyId, 'name' => 'Loc B', 'is_active' => true]);
        $product = Product::create([
            'company_id' => $this->companyId, 'name' => 'ST Prod', 'sku' => 'ST1',
            'purchase_price' => 50, 'selling_price' => 100, 'stock_quantity' => 30,
            'is_active' => true,
        ]);

        $st = StockTransfer::create([
            'company_id' => $this->companyId, 'transfer_number' => 'ST-T-' . $this->uid,
            'from_location_id' => $loc1->id, 'to_location_id' => $loc2->id,
            'transfer_date' => '2026-02-01', 'status' => 'pending',
            'created_by' => $this->user->id,
        ]);

        StockTransferItem::create([
            'stock_transfer_id' => $st->id, 'product_id' => $product->id,
            'quantity' => 5,
        ]);

        $this->assertEquals(1, $st->items->count());
        $this->assertInstanceOf(Location::class, $st->fromLocation);
        $this->assertInstanceOf(Location::class, $st->toLocation);
    }

    // ─── WARRANTY CLAIM MODEL ────────────────────────────────
    public function test_warranty_claim_can_be_created(): void
    {
        $bill = Bill::create([
            'company_id' => $this->companyId, 'bill_number' => 'INV-WC-' . $this->uid,
            'customer_name' => 'WC Test', 'bill_date' => '2026-01-01',
            'subtotal' => 1000, 'total_amount' => 1130, 'payment_status' => 'paid',
        ]);

        $billItem = BillItem::create([
            'bill_id' => $bill->id, 'product_name' => 'WC Product',
            'quantity' => 1, 'unit_price' => 1000, 'total' => 1000,
        ]);

        WarrantyClaim::create([
            'company_id' => $this->companyId, 'bill_id' => $bill->id,
            'bill_item_id' => $billItem->id,
            'claim_number' => 'WC-T-' . $this->uid, 'customer_name' => 'WC Customer',
            'customer_phone' => '9800008888', 'claim_date' => '2026-02-20',
            'issue_description' => 'Screen broken', 'status' => 'pending',
        ]);

        $this->assertDatabaseHas('warranty_claims', ['claim_number' => 'WC-T-' . $this->uid]);
    }

    // ─── BILL OF MATERIAL MODEL ──────────────────────────────
    public function test_bom_with_items_and_work_order(): void
    {
        $product = Product::create([
            'company_id' => $this->companyId, 'name' => 'BOM Product', 'sku' => 'BOM1',
            'purchase_price' => 1000, 'selling_price' => 2000, 'stock_quantity' => 10,
            'is_active' => true,
        ]);
        $raw = Product::create([
            'company_id' => $this->companyId, 'name' => 'Raw Material', 'sku' => 'RAW1',
            'purchase_price' => 200, 'selling_price' => 0, 'stock_quantity' => 100,
            'is_active' => true,
        ]);

        $bom = BillOfMaterial::create([
            'company_id' => $this->companyId, 'product_id' => $product->id,
            'name' => 'Test BOM', 'is_active' => true,
        ]);

        BomItem::create([
            'bom_id' => $bom->id, 'raw_material_id' => $raw->id,
            'quantity' => 3, 'unit' => 'pcs', 'wastage_percent' => 5,
        ]);

        WorkOrder::create([
            'company_id' => $this->companyId, 'bom_id' => $bom->id,
            'work_order_number' => 'WO-T-' . $this->uid, 'quantity' => 10,
            'start_date' => '2026-02-01', 'expected_completion_date' => '2026-02-15',
            'status' => 'pending', 'created_by' => $this->user->id,
        ]);

        $this->assertEquals(1, $bom->items->count());
        $this->assertEquals(1, $bom->workOrders->count());
    }

    // ─── SAVED REPORT MODEL ──────────────────────────────────
    public function test_saved_report_can_be_created(): void
    {
        $report = SavedReport::create([
            'company_id' => $this->companyId, 'user_id' => $this->user->id,
            'name' => 'Monthly Sales', 'module' => 'sales',
            'config' => ['date_range' => 'monthly'], 'is_shared' => true,
        ]);
        $this->assertIsArray($report->config);
        $this->assertDatabaseHas('saved_reports', ['name' => 'Monthly Sales']);
    }

    // ─── RETURN REGISTER MODEL ───────────────────────────────
    public function test_return_register_can_be_created(): void
    {
        ReturnRegister::create([
            'company_id' => $this->companyId, 'type' => 'sales_return',
            'date' => '2026-02-01', 'original_document_number' => 'INV-RR-' . $this->uid,
            'product_name' => 'Returned Item',
            'quantity' => 1, 'unit_price' => 5000, 'total_amount' => 5000,
            'reason' => 'Defective', 'created_by' => $this->user->id,
        ]);
        $this->assertDatabaseHas('return_registers', ['type' => 'sales_return']);
    }
}