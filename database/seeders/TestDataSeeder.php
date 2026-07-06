<?php

namespace Database\Seeders;

use App\Models\Account;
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
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

/**
 * Complete test data seeder for Autocare.
 * Seeds ALL modules with realistic Nepali business data for testing.
 *
 * Usage: php artisan db:seed --class=TestDataSeeder
 */
class TestDataSeeder extends Seeder
{
    private Company $company;
    private User $user;
    private int $companyId;

    public function run(): void
    {
        $this->command->info('');
        $this->command->info('╔══════════════════════════════════════════════╗');
        $this->command->info('║   Autocare — Test Data Seeder              ║');
        $this->command->info('║   Seeding all modules with test data...      ║');
        $this->command->info('╚══════════════════════════════════════════════╝');
        $this->command->info('');

        DB::statement('SET FOREIGN_KEY_CHECKS=0');

        // ── Phase 1: Foundation ──
        $this->seedRolesAndPermissions();
        $this->seedUserAndCompany();
        $this->seedBranches();
        $this->seedDepartments();
        $this->seedShifts();
        $this->seedCurrencies();
        $this->seedLocations();

        // ── Phase 2: People ──
        $this->seedEmployees();
        $this->seedCustomers();
        $this->seedSuppliers();
        $this->seedCrmContacts();

        // ── Phase 3: Products & Inventory ──
        $this->seedProductCategories();
        $this->seedProducts();
        $this->seedProductBatches();

        // ── Phase 4: Sales & Billing ──
        $this->seedQuotations();
        $this->seedBills();
        $this->seedProformaInvoices();
        $this->seedDeliveryChallans();
        $this->seedRecurringInvoices();
        $this->seedCreditNotes();

        // ── Phase 5: Purchases ──
        $this->seedPurchases();
        $this->seedDebitNotes();

        // ── Phase 6: Finance & Accounting ──
        $this->seedAccounting();
        $this->seedBankAccounts();
        $this->seedJournalEntries();
        $this->seedPaymentVouchers();
        $this->seedReceiptVouchers();
        $this->seedExpenses();
        $this->seedIncomes();
        $this->seedBudgets();
        $this->seedTdsEntries();
        $this->seedFixedAssets();

        // ── Phase 7: HR & Payroll ──
        $this->seedAttendances();
        $this->seedSalaries();
        $this->seedSalaryAdvances();
        $this->seedLeaveManagement();
        $this->seedHolidays();

        // ── Phase 8: EMI & Loans ──
        $this->seedEmiTemplates();
        $this->seedEmis();

        // ── Phase 9: Manufacturing ──
        $this->seedManufacturing();

        // ── Phase 10: Inventory Operations ──
        $this->seedStockAdjustments();
        $this->seedStockTransfers();

        // ── Phase 11: Warranty & Returns ──
        $this->seedWarrantyClaims();
        $this->seedReturnRegister();

        // ── Phase 12: Communication ──
        $this->seedSmsTemplates();
        $this->seedSmsMessages();

        // ── Phase 13: CRM Details ──
        $this->seedCrmDeals();
        $this->seedCrmTasks();
        $this->seedCrmNotes();

        // ── Phase 14: Reports & Settings ──
        $this->seedSavedReports();

        DB::statement('SET FOREIGN_KEY_CHECKS=1');

        $this->command->info('');
        $this->command->info('✅ All test data seeded successfully!');
        $this->command->info('');
    }

    // ══════════════════════════════════════════════════════════════
    // PHASE 1: Foundation
    // ══════════════════════════════════════════════════════════════

    private function seedRolesAndPermissions(): void
    {
        $this->command->info('→ Seeding Roles & Permissions...');

        // Create predefined roles
        $roles = [
            ['name' => 'Owner', 'slug' => 'owner', 'description' => 'Full access', 'is_predefined' => true, 'is_owner' => true],
            ['name' => 'Admin', 'slug' => 'admin', 'description' => 'Admin access', 'is_predefined' => true, 'is_owner' => false],
            ['name' => 'Account Manager', 'slug' => 'account-manager', 'description' => 'Finance access', 'is_predefined' => true, 'is_owner' => false],
            ['name' => 'Store Manager', 'slug' => 'store-manager', 'description' => 'Inventory access', 'is_predefined' => true, 'is_owner' => false],
            ['name' => 'Sales Staff', 'slug' => 'sales-staff', 'description' => 'Sales access', 'is_predefined' => true, 'is_owner' => false],
        ];

        foreach ($roles as $role) {
            Role::firstOrCreate(['slug' => $role['slug'], 'company_id' => null], $role);
        }

        $this->command->info('  ✓ 5 roles created');
    }

    private function seedUserAndCompany(): void
    {
        $this->command->info('→ Seeding User & Company...');

        $ownerRole = Role::where('slug', 'owner')->whereNull('company_id')->first();

        $this->user = User::create([
            'name' => 'Ram Bahadur Sharma',
            'email' => 'admin@autocare.test',
            'phone' => '9841234567',
            'password' => Hash::make('Test@12345'),
            'role_id' => $ownerRole->id,
            'is_active' => true,
        ]);

        $this->company = Company::create([
            'user_id' => $this->user->id,
            'name' => 'Nepal Digital Solutions Pvt. Ltd.',
            'address' => 'Putalisadak, Kathmandu',
            'phone' => '01-4445566',
            'email' => 'info@nepaldigital.com',
            'panNumber' => '301234567',
            'vatNumber' => 'VAT-301234567',
            'registration_number' => 'REG-2080-12345',
            'onboarding_complete' => true,
            'settings' => [
                'currency' => 'NPR',
                'date_format' => 'BS',
                'fiscal_year_start' => '2082-01-01',
            ],
        ]);

        $this->user->update(['company_id' => $this->company->id]);
        $this->companyId = $this->company->id;

        // Seed chart of accounts
        ChartOfAccountsSeeder::seedForCompany($this->companyId);

        // Create additional test users
        $adminRole = Role::where('slug', 'admin')->whereNull('company_id')->first();
        $salesRole = Role::where('slug', 'sales-staff')->whereNull('company_id')->first();

        User::create([
            'name' => 'Sita Devi Thapa',
            'email' => 'sita@autocare.test',
            'phone' => '9812345678',
            'password' => Hash::make('Test@12345'),
            'company_id' => $this->companyId,
            'role_id' => $adminRole?->id,
            'is_active' => true,
            'created_by' => $this->user->id,
        ]);

        User::create([
            'name' => 'Hari Prasad Acharya',
            'email' => 'hari@autocare.test',
            'phone' => '9856543210',
            'password' => Hash::make('Test@12345'),
            'company_id' => $this->companyId,
            'role_id' => $salesRole?->id,
            'is_active' => true,
            'created_by' => $this->user->id,
        ]);

        $this->command->info('  ✓ 3 users and 1 company created');
    }

    private function seedBranches(): void
    {
        $this->command->info('→ Seeding Branches...');

        $branches = [
            ['name' => 'Head Office - Kathmandu', 'address' => 'Putalisadak, Kathmandu', 'phone' => '01-4445566', 'email' => 'hq@nepaldigital.com', 'is_main' => true, 'is_active' => true],
            ['name' => 'Pokhara Branch', 'address' => 'Lakeside, Pokhara', 'phone' => '061-520001', 'email' => 'pokhara@nepaldigital.com', 'is_main' => false, 'is_active' => true],
            ['name' => 'Chitwan Branch', 'address' => 'Narayangarh, Chitwan', 'phone' => '056-520001', 'email' => 'chitwan@nepaldigital.com', 'is_main' => false, 'is_active' => false],
        ];

        foreach ($branches as $branch) {
            Branch::create(array_merge($branch, ['company_id' => $this->companyId]));
        }

        $this->command->info('  ✓ 3 branches created');
    }

    private function seedDepartments(): void
    {
        $this->command->info('→ Seeding Departments...');

        $departments = [
            ['name' => 'Administration', 'description' => 'General admin & management', 'is_active' => true],
            ['name' => 'Sales & Marketing', 'description' => 'Sales and marketing team', 'is_active' => true],
            ['name' => 'Finance & Accounts', 'description' => 'Accounting and finance', 'is_active' => true],
            ['name' => 'IT Department', 'description' => 'Software and IT support', 'is_active' => true],
            ['name' => 'Warehouse', 'description' => 'Inventory and logistics', 'is_active' => true],
            ['name' => 'HR Department', 'description' => 'Human Resources (Inactive)', 'is_active' => false],
        ];

        foreach ($departments as $dept) {
            Department::create(array_merge($dept, ['company_id' => $this->companyId]));
        }

        $this->command->info('  ✓ 6 departments created');
    }

    private function seedShifts(): void
    {
        $this->command->info('→ Seeding Shifts...');

        $shifts = [
            ['name' => 'Morning Shift', 'start_time' => '09:00', 'end_time' => '17:00', 'is_active' => true],
            ['name' => 'Evening Shift', 'start_time' => '14:00', 'end_time' => '22:00', 'is_active' => true],
            ['name' => 'Night Shift', 'start_time' => '22:00', 'end_time' => '06:00', 'is_active' => false],
        ];

        foreach ($shifts as $shift) {
            Shift::create(array_merge($shift, ['company_id' => $this->companyId]));
        }

        $this->command->info('  ✓ 3 shifts created');
    }

    private function seedCurrencies(): void
    {
        $this->command->info('→ Seeding Currencies...');

        $currencies = [
            ['code' => 'NPR', 'name' => 'Nepalese Rupee', 'symbol' => 'रु', 'exchange_rate' => 1.00, 'is_default' => true, 'is_active' => true],
            ['code' => 'USD', 'name' => 'US Dollar', 'symbol' => '$', 'exchange_rate' => 133.50, 'is_default' => false, 'is_active' => true],
            ['code' => 'INR', 'name' => 'Indian Rupee', 'symbol' => '₹', 'exchange_rate' => 1.60, 'is_default' => false, 'is_active' => true],
        ];

        foreach ($currencies as $currency) {
            Currency::create(array_merge($currency, ['company_id' => $this->companyId]));
        }

        $this->command->info('  ✓ 3 currencies created');
    }

    private function seedLocations(): void
    {
        $this->command->info('→ Seeding Locations...');

        $locations = [
            ['name' => 'Main Warehouse', 'address' => 'Balaju Industrial Area, Kathmandu', 'is_default' => true, 'is_active' => true],
            ['name' => 'Pokhara Warehouse', 'address' => 'Industrial Area, Pokhara', 'is_default' => false, 'is_active' => true],
            ['name' => 'Showroom Stock', 'address' => 'Putalisadak, Kathmandu', 'is_default' => false, 'is_active' => true],
        ];

        foreach ($locations as $loc) {
            Location::create(array_merge($loc, ['company_id' => $this->companyId]));
        }

        $this->command->info('  ✓ 3 locations created');
    }

    // ══════════════════════════════════════════════════════════════
    // PHASE 2: People
    // ══════════════════════════════════════════════════════════════

    private function seedEmployees(): void
    {
        $this->command->info('→ Seeding Employees...');

        $dept = Department::where('company_id', $this->companyId)->first();
        $shift = Shift::where('company_id', $this->companyId)->where('is_active', true)->first();

        $employees = [
            ['employee_id' => 'EMP-001', 'name' => 'Bikash Shrestha', 'gender' => 'male', 'email' => 'bikash@test.com', 'phone' => '9801000001', 'address' => 'Lalitpur', 'position' => 'Senior Developer', 'designation' => 'Tech Lead', 'salary' => 85000, 'hire_date' => '2024-01-15', 'joining_date' => '2024-01-15', 'date_of_birth' => '1995-05-10', 'citizenship_number' => '01-01-76-12345', 'pan_number' => 'PAN123456', 'is_active' => true],
            ['employee_id' => 'EMP-002', 'name' => 'Sunita Gurung', 'gender' => 'female', 'email' => 'sunita@test.com', 'phone' => '9801000002', 'address' => 'Bhaktapur', 'position' => 'Accountant', 'designation' => 'Finance Officer', 'salary' => 55000, 'hire_date' => '2024-03-01', 'joining_date' => '2024-03-01', 'date_of_birth' => '1998-02-20', 'citizenship_number' => '26-01-76-54321', 'pan_number' => 'PAN654321', 'is_active' => true],
            ['employee_id' => 'EMP-003', 'name' => 'Rajesh Tamang', 'gender' => 'male', 'email' => 'rajesh@test.com', 'phone' => '9801000003', 'address' => 'Kirtipur', 'position' => 'Sales Executive', 'designation' => 'Sales Associate', 'salary' => 35000, 'hire_date' => '2024-06-15', 'joining_date' => '2024-06-15', 'date_of_birth' => '2000-11-05', 'citizenship_number' => '01-01-77-67890', 'pan_number' => 'PAN789012', 'is_active' => true],
            ['employee_id' => 'EMP-004', 'name' => 'Mina Rai', 'gender' => 'female', 'email' => 'mina@test.com', 'phone' => '9801000004', 'address' => 'Patan', 'position' => 'Store Keeper', 'designation' => 'Warehouse Manager', 'salary' => 30000, 'hire_date' => '2024-08-01', 'joining_date' => '2024-08-01', 'date_of_birth' => '1997-07-12', 'citizenship_number' => '25-01-73-11111', 'pan_number' => 'PAN111111', 'is_active' => true],
            ['employee_id' => 'EMP-005', 'name' => 'Dipak KC', 'gender' => 'male', 'email' => 'dipak@test.com', 'phone' => '9801000005', 'address' => 'Baneshwor', 'position' => 'Driver', 'designation' => 'Logistics', 'salary' => 22000, 'hire_date' => '2025-01-01', 'joining_date' => '2025-01-01', 'date_of_birth' => '1990-04-25', 'citizenship_number' => '01-01-66-99999', 'pan_number' => 'PAN999999', 'is_active' => false],
        ];

        foreach ($employees as $emp) {
            $emp['company_id'] = $this->companyId;
            $emp['department_id'] = $dept?->id;
            $emp['shift_id'] = $shift?->id;
            Employee::create($emp);
        }

        $this->command->info('  ✓ 5 employees created');
    }

    private function seedCustomers(): void
    {
        $this->command->info('→ Seeding Customers...');

        $receivableAccount = Account::where('company_id', $this->companyId)->where('code', '1130')->first();

        $customers = [
            ['name' => 'ABC Trading House', 'phone' => '9860000001', 'email' => 'abc@trading.com', 'address' => 'New Road, Kathmandu', 'pan_number' => '400000001', 'type' => 'business', 'credit_limit' => 500000, 'payment_terms_days' => 30, 'opening_balance' => 25000, 'is_active' => true],
            ['name' => 'Asha Electronics', 'phone' => '9860000002', 'email' => 'asha@electronics.com', 'address' => 'Mangalbazar, Patan', 'pan_number' => '400000002', 'type' => 'business', 'credit_limit' => 200000, 'payment_terms_days' => 15, 'opening_balance' => 0, 'is_active' => true],
            ['name' => 'Krishna Bahadur Magar', 'phone' => '9860000003', 'email' => 'krishna@gmail.com', 'address' => 'Lakeside, Pokhara', 'pan_number' => null, 'type' => 'individual', 'credit_limit' => 0, 'payment_terms_days' => 0, 'opening_balance' => 0, 'is_active' => true],
            ['name' => 'Himalayan Traders', 'phone' => '9860000004', 'email' => 'himalayan@traders.com', 'address' => 'Birgunj', 'pan_number' => '400000004', 'type' => 'business', 'credit_limit' => 1000000, 'payment_terms_days' => 45, 'opening_balance' => 150000, 'is_active' => true],
            ['name' => 'Inactive Customer', 'phone' => '9860000005', 'email' => 'inactive@test.com', 'address' => 'Somewhere', 'pan_number' => null, 'type' => 'individual', 'credit_limit' => 0, 'payment_terms_days' => 0, 'opening_balance' => 0, 'is_active' => false],
        ];

        foreach ($customers as $cust) {
            $cust['company_id'] = $this->companyId;
            $cust['account_id'] = $receivableAccount?->id;
            Customer::create($cust);
        }

        $this->command->info('  ✓ 5 customers created');
    }

    private function seedSuppliers(): void
    {
        $this->command->info('→ Seeding Suppliers...');

        $payableAccount = Account::where('company_id', $this->companyId)->where('code', '2110')->first();

        $suppliers = [
            ['name' => 'Nepal Electronics Supply', 'phone' => '9870000001', 'email' => 'supply@nepelec.com', 'address' => 'Ason, Kathmandu', 'pan_number' => '500000001', 'contact_person' => 'Shyam Kumar', 'payment_terms_days' => 30, 'opening_balance' => 75000, 'is_active' => true],
            ['name' => 'Sagarmatha Hardware', 'phone' => '9870000002', 'email' => 'info@sagarmatha.com', 'address' => 'Kalimati, Kathmandu', 'pan_number' => '500000002', 'contact_person' => 'Ram Maya', 'payment_terms_days' => 15, 'opening_balance' => 0, 'is_active' => true],
            ['name' => 'Indian Import House', 'phone' => '9870000003', 'email' => 'import@india.com', 'address' => 'Birgunj', 'pan_number' => '500000003', 'contact_person' => 'Ravi Kumar', 'payment_terms_days' => 60, 'opening_balance' => 250000, 'is_active' => true],
        ];

        foreach ($suppliers as $sup) {
            $sup['company_id'] = $this->companyId;
            $sup['account_id'] = $payableAccount?->id;
            Supplier::create($sup);
        }

        $this->command->info('  ✓ 3 suppliers created');
    }

    private function seedCrmContacts(): void
    {
        $this->command->info('→ Seeding CRM Contacts...');

        $contacts = [
            ['name' => 'Deepak Raj Joshi', 'email' => 'deepak@startup.com', 'phone' => '9845000001', 'company_name' => 'Tech Startup Nepal', 'designation' => 'CEO', 'address' => 'Thamel, Kathmandu', 'type' => 'lead', 'source' => 'website', 'status' => 'active', 'notes' => 'Interested in ERP solution'],
            ['name' => 'Sabina Maharjan', 'email' => 'sabina@fashion.com', 'phone' => '9845000002', 'company_name' => 'Fashion House Pvt Ltd', 'designation' => 'Manager', 'address' => 'Durbar Marg', 'type' => 'prospect', 'source' => 'referral', 'status' => 'active', 'notes' => 'Needs POS system'],
            ['name' => 'Ganesh Adhikari', 'email' => 'ganesh@hotel.com', 'phone' => '9845000003', 'company_name' => 'Hotel Mountain View', 'designation' => 'Owner', 'address' => 'Pokhara', 'type' => 'customer', 'source' => 'cold_call', 'status' => 'inactive', 'notes' => 'Previous customer, went to competitor'],
        ];

        foreach ($contacts as $contact) {
            CrmContact::create(array_merge($contact, ['company_id' => $this->companyId]));
        }

        $this->command->info('  ✓ 3 CRM contacts created');
    }

    // ══════════════════════════════════════════════════════════════
    // PHASE 3: Products & Inventory
    // ══════════════════════════════════════════════════════════════

    private function seedProductCategories(): void
    {
        $this->command->info('→ Seeding Product Categories...');

        $electronics = ProductCategory::create(['company_id' => $this->companyId, 'name' => 'Electronics', 'slug' => 'electronics', 'description' => 'Electronic goods', 'is_active' => true, 'sort_order' => 1, 'level' => 0]);
        ProductCategory::create(['company_id' => $this->companyId, 'parent_id' => $electronics->id, 'name' => 'Laptops', 'slug' => 'laptops', 'is_active' => true, 'sort_order' => 1, 'level' => 1]);
        ProductCategory::create(['company_id' => $this->companyId, 'parent_id' => $electronics->id, 'name' => 'Mobile Phones', 'slug' => 'mobile-phones', 'is_active' => true, 'sort_order' => 2, 'level' => 1]);

        $stationery = ProductCategory::create(['company_id' => $this->companyId, 'name' => 'Stationery', 'slug' => 'stationery', 'description' => 'Office & school supplies', 'is_active' => true, 'sort_order' => 2, 'level' => 0]);
        ProductCategory::create(['company_id' => $this->companyId, 'parent_id' => $stationery->id, 'name' => 'Pens & Pencils', 'slug' => 'pens-pencils', 'is_active' => true, 'sort_order' => 1, 'level' => 1]);

        ProductCategory::create(['company_id' => $this->companyId, 'name' => 'Services', 'slug' => 'services', 'description' => 'Service items', 'is_active' => true, 'sort_order' => 3, 'level' => 0]);

        $this->command->info('  ✓ 6 product categories created');
    }

    private function seedProducts(): void
    {
        $this->command->info('→ Seeding Products...');

        $laptopCat = ProductCategory::where('company_id', $this->companyId)->where('slug', 'laptops')->first();
        $mobileCat = ProductCategory::where('company_id', $this->companyId)->where('slug', 'mobile-phones')->first();
        $penCat = ProductCategory::where('company_id', $this->companyId)->where('slug', 'pens-pencils')->first();
        $serviceCat = ProductCategory::where('company_id', $this->companyId)->where('slug', 'services')->first();

        $products = [
            ['name' => 'Dell Inspiron 15 Laptop', 'sku' => 'DELL-INS-15', 'barcode' => '8901234567890', 'hs_code' => '8471.30', 'purchase_price' => 65000, 'selling_price' => 78000, 'tax_rate' => 13, 'stock_quantity' => 25, 'min_stock_level' => 5, 'unit' => 'pcs', 'is_active' => true, 'has_warranty' => true, 'warranty_duration' => 12, 'warranty_type' => 'manufacturer', 'category_id' => $laptopCat?->id, 'description' => 'Dell Inspiron 15, i5, 8GB RAM'],
            ['name' => 'HP ProBook 450', 'sku' => 'HP-PB-450', 'barcode' => '8901234567891', 'hs_code' => '8471.30', 'purchase_price' => 72000, 'selling_price' => 85000, 'tax_rate' => 13, 'stock_quantity' => 15, 'min_stock_level' => 3, 'unit' => 'pcs', 'is_active' => true, 'has_warranty' => true, 'warranty_duration' => 24, 'warranty_type' => 'manufacturer', 'category_id' => $laptopCat?->id, 'description' => 'HP ProBook 450, i7, 16GB RAM'],
            ['name' => 'Samsung Galaxy A54', 'sku' => 'SAM-A54', 'barcode' => '8901234567892', 'hs_code' => '8517.12', 'purchase_price' => 32000, 'selling_price' => 42000, 'tax_rate' => 13, 'stock_quantity' => 50, 'min_stock_level' => 10, 'unit' => 'pcs', 'is_active' => true, 'has_warranty' => true, 'warranty_duration' => 12, 'warranty_type' => 'manufacturer', 'category_id' => $mobileCat?->id, 'description' => 'Samsung Galaxy A54 5G'],
            ['name' => 'Pilot G2 Pen (Blue)', 'sku' => 'PILOT-G2-BL', 'barcode' => '8901234567893', 'hs_code' => '9608.10', 'purchase_price' => 80, 'selling_price' => 120, 'tax_rate' => 13, 'stock_quantity' => 500, 'min_stock_level' => 100, 'unit' => 'pcs', 'is_active' => true, 'has_warranty' => false, 'category_id' => $penCat?->id, 'description' => 'Pilot G2 gel pen, blue ink'],
            ['name' => 'A4 Copier Paper (500 sheets)', 'sku' => 'A4-COPY-500', 'barcode' => '8901234567894', 'hs_code' => '4802.56', 'purchase_price' => 350, 'selling_price' => 480, 'tax_rate' => 13, 'stock_quantity' => 200, 'min_stock_level' => 50, 'unit' => 'ream', 'is_active' => true, 'has_warranty' => false, 'category_id' => $penCat?->id, 'description' => 'A4 size photocopy paper'],
            ['name' => 'IT Support Service (Hourly)', 'sku' => 'SVC-IT-HR', 'barcode' => null, 'hs_code' => null, 'purchase_price' => 0, 'selling_price' => 2000, 'tax_rate' => 13, 'stock_quantity' => 0, 'min_stock_level' => 0, 'unit' => 'hour', 'is_active' => true, 'has_warranty' => false, 'category_id' => $serviceCat?->id, 'description' => 'Hourly IT support and maintenance'],
            ['name' => 'USB-C Cable 1m', 'sku' => 'USB-C-1M', 'barcode' => '8901234567895', 'hs_code' => '8544.42', 'purchase_price' => 150, 'selling_price' => 300, 'tax_rate' => 13, 'stock_quantity' => 100, 'min_stock_level' => 20, 'unit' => 'pcs', 'is_active' => true, 'has_warranty' => false, 'category_id' => $mobileCat?->id, 'description' => 'USB Type-C charging cable'],
            ['name' => 'Discontinued Product', 'sku' => 'DISC-001', 'barcode' => null, 'hs_code' => null, 'purchase_price' => 100, 'selling_price' => 200, 'tax_rate' => 0, 'stock_quantity' => 0, 'min_stock_level' => 0, 'unit' => 'pcs', 'is_active' => false, 'has_warranty' => false, 'category_id' => null, 'description' => 'No longer available'],
        ];

        foreach ($products as $product) {
            Product::create(array_merge($product, ['company_id' => $this->companyId]));
        }

        $this->command->info('  ✓ 8 products created');
    }

    private function seedProductBatches(): void
    {
        $this->command->info('→ Seeding Product Batches...');

        $location = Location::where('company_id', $this->companyId)->where('is_default', true)->first();
        $products = Product::where('company_id', $this->companyId)->where('is_active', true)->take(3)->get();

        foreach ($products as $i => $product) {
            ProductBatch::create([
                'company_id' => $this->companyId,
                'product_id' => $product->id,
                'batch_number' => 'BATCH-2082-' . str_pad($i + 1, 3, '0', STR_PAD_LEFT),
                'manufacturing_date' => '2025-06-01',
                'expiry_date' => '2027-06-01',
                'quantity' => rand(10, 50),
                'purchase_price' => $product->purchase_price,
                'location_id' => $location?->id,
            ]);
        }

        $this->command->info('  ✓ ' . $products->count() . ' product batches created');
    }

    // ══════════════════════════════════════════════════════════════
    // PHASE 4: Sales & Billing
    // ══════════════════════════════════════════════════════════════

    private function seedQuotations(): void
    {
        $this->command->info('→ Seeding Quotations...');

        $products = Product::where('company_id', $this->companyId)->where('is_active', true)->take(3)->get();

        $quotations = [
            ['quotation_number' => 'QT-2082-001', 'customer_name' => 'ABC Trading House', 'customer_phone' => '9860000001', 'customer_address' => 'New Road', 'customer_pan' => '400000001', 'quotation_date' => '2026-01-10', 'valid_until' => '2026-02-10', 'status' => 'sent', 'notes' => 'Bulk order quotation'],
            ['quotation_number' => 'QT-2082-002', 'customer_name' => 'Krishna Magar', 'customer_phone' => '9860000003', 'customer_address' => 'Pokhara', 'customer_pan' => null, 'quotation_date' => '2026-01-20', 'valid_until' => '2026-02-20', 'status' => 'draft', 'notes' => 'Individual order'],
            ['quotation_number' => 'QT-2082-003', 'customer_name' => 'Himalayan Traders', 'customer_phone' => '9860000004', 'customer_address' => 'Birgunj', 'customer_pan' => '400000004', 'quotation_date' => '2026-02-01', 'valid_until' => '2026-03-01', 'status' => 'accepted', 'notes' => 'Priority order'],
        ];

        foreach ($quotations as $q) {
            $subtotal = 0;
            $items = [];
            foreach ($products->take(2) as $product) {
                $qty = rand(1, 5);
                $total = $qty * $product->selling_price;
                $subtotal += $total;
                $items[] = ['product_id' => $product->id, 'product_name' => $product->name, 'quantity' => $qty, 'unit_price' => $product->selling_price, 'tax_rate' => $product->tax_rate, 'total' => $total];
            }

            $taxAmount = $subtotal * 0.13;
            $q['company_id'] = $this->companyId;
            $q['subtotal'] = $subtotal;
            $q['tax_amount'] = $taxAmount;
            $q['discount_amount'] = 0;
            $q['total_amount'] = $subtotal + $taxAmount;

            $quotation = Quotation::create($q);
            foreach ($items as $item) {
                QuotationItem::create(array_merge($item, ['quotation_id' => $quotation->id]));
            }
        }

        $this->command->info('  ✓ 3 quotations created');
    }

    private function seedBills(): void
    {
        $this->command->info('→ Seeding Bills...');

        $products = Product::where('company_id', $this->companyId)->where('is_active', true)->get();
        $customer = Customer::where('company_id', $this->companyId)->first();

        $billsData = [
            ['bill_number' => 'INV-2082-0001', 'customer_name' => 'ABC Trading House', 'customer_phone' => '9860000001', 'customer_address' => 'New Road', 'customer_pan' => '400000001', 'bill_date' => '2026-01-15', 'due_date' => '2026-02-15', 'payment_status' => 'paid', 'status' => 'completed', 'notes' => 'First test invoice'],
            ['bill_number' => 'INV-2082-0002', 'customer_name' => 'Asha Electronics', 'customer_phone' => '9860000002', 'customer_address' => 'Patan', 'customer_pan' => '400000002', 'bill_date' => '2026-01-20', 'due_date' => '2026-02-20', 'payment_status' => 'unpaid', 'status' => 'pending', 'notes' => 'Pending payment'],
            ['bill_number' => 'INV-2082-0003', 'customer_name' => 'Krishna Magar', 'customer_phone' => '9860000003', 'customer_address' => 'Pokhara', 'customer_pan' => null, 'bill_date' => '2026-02-01', 'due_date' => '2026-02-15', 'payment_status' => 'partial', 'status' => 'pending', 'notes' => 'Partial payment received'],
            ['bill_number' => 'INV-2082-0004', 'customer_name' => 'Himalayan Traders', 'customer_phone' => '9860000004', 'customer_address' => 'Birgunj', 'customer_pan' => '400000004', 'bill_date' => '2026-02-10', 'due_date' => null, 'payment_status' => 'unpaid', 'status' => 'cancelled', 'cancellation_reason' => 'Customer cancelled order', 'cancelled_at' => '2026-02-12', 'notes' => 'Cancelled bill'],
            ['bill_number' => 'INV-2082-0005', 'customer_name' => 'ABC Trading House', 'customer_phone' => '9860000001', 'customer_address' => 'New Road', 'customer_pan' => '400000001', 'bill_date' => '2026-02-20', 'due_date' => '2026-03-20', 'payment_status' => 'paid', 'status' => 'completed', 'has_emi' => true, 'notes' => 'EMI bill'],
        ];

        foreach ($billsData as $b) {
            $subtotal = 0;
            $items = [];
            $selectedProducts = $products->random(min(3, $products->count()));

            foreach ($selectedProducts as $product) {
                $qty = rand(1, 10);
                $total = $qty * $product->selling_price;
                $subtotal += $total;
                $items[] = [
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'quantity' => $qty,
                    'unit_price' => $product->selling_price,
                    'tax_rate' => $product->tax_rate,
                    'total' => $total,
                    'has_warranty' => $product->has_warranty,
                    'warranty_duration' => $product->warranty_duration,
                    'warranty_type' => $product->warranty_type,
                    'warranty_start_date' => $b['bill_date'],
                    'warranty_end_date' => $product->has_warranty ? date('Y-m-d', strtotime($b['bill_date'] . " +{$product->warranty_duration} months")) : null,
                    'serial_number' => $product->has_warranty ? 'SN-' . strtoupper(substr(md5(rand()), 0, 8)) : null,
                ];
            }

            $taxAmount = $subtotal * 0.13;
            $totalAmount = $subtotal + $taxAmount;
            $paidAmount = match ($b['payment_status']) {
                'paid' => $totalAmount,
                'partial' => round($totalAmount * 0.5, 2),
                default => 0,
            };

            $b['company_id'] = $this->companyId;
            $b['customer_id'] = $customer?->id;
            $b['subtotal'] = $subtotal;
            $b['tax_amount'] = $taxAmount;
            $b['discount_amount'] = 0;
            $b['total_amount'] = $totalAmount;
            $b['paid_amount'] = $paidAmount;

            $bill = Bill::create($b);
            foreach ($items as $item) {
                BillItem::create(array_merge($item, ['bill_id' => $bill->id]));
            }
        }

        $this->command->info('  ✓ 5 bills created');
    }

    private function seedProformaInvoices(): void
    {
        $this->command->info('→ Seeding Proforma Invoices...');

        $product = Product::where('company_id', $this->companyId)->where('is_active', true)->first();

        $pi = ProformaInvoice::create([
            'company_id' => $this->companyId,
            'proforma_number' => 'PI-2082-001',
            'customer_name' => 'ABC Trading House',
            'customer_pan' => '400000001',
            'customer_address' => 'New Road, Kathmandu',
            'customer_phone' => '9860000001',
            'issue_date' => '2026-02-01',
            'valid_until' => '2026-03-01',
            'discount' => 0,
            'discount_type' => 'amount',
            'remarks' => 'Proforma for laptop order',
            'status' => 'sent',
        ]);

        ProformaInvoiceItem::create([
            'proforma_invoice_id' => $pi->id,
            'product_id' => $product?->id,
            'description' => $product?->name ?? 'Laptop',
            'quantity' => 1,
            'rate' => 78000,
            'tax_rate' => 13,
        ]);

        $this->command->info('  ✓ 1 proforma invoice created');
    }

    private function seedDeliveryChallans(): void
    {
        $this->command->info('→ Seeding Delivery Challans...');

        $bill = Bill::where('company_id', $this->companyId)->first();
        $product = Product::where('company_id', $this->companyId)->first();

        $dc = DeliveryChallan::create([
            'company_id' => $this->companyId,
            'challan_number' => 'DC-2082-001',
            'bill_id' => $bill?->id,
            'customer_name' => 'ABC Trading House',
            'customer_address' => 'New Road, Kathmandu',
            'customer_phone' => '9860000001',
            'delivery_date' => '2026-01-16',
            'vehicle_number' => 'BA-1-KHA-1234',
            'driver_name' => 'Dipak KC',
            'notes' => 'Delivered on time',
            'status' => 'delivered',
        ]);

        DeliveryChallanItem::create([
            'delivery_challan_id' => $dc->id,
            'product_id' => $product?->id,
            'product_name' => $product?->name ?? 'Product',
            'quantity' => 2,
            'unit' => 'pcs',
        ]);

        $this->command->info('  ✓ 1 delivery challan created');
    }

    private function seedRecurringInvoices(): void
    {
        $this->command->info('→ Seeding Recurring Invoices...');

        $product = Product::where('company_id', $this->companyId)->where('sku', 'SVC-IT-HR')->first();

        $ri = RecurringInvoice::create([
            'company_id' => $this->companyId,
            'customer_name' => 'ABC Trading House',
            'customer_pan' => '400000001',
            'customer_address' => 'New Road',
            'customer_phone' => '9860000001',
            'frequency' => 'monthly',
            'next_due_date' => '2026-03-01',
            'last_generated_at' => '2026-02-01 00:00:00',
            'discount' => 0,
            'discount_type' => 'amount',
            'remarks' => 'Monthly IT support',
            'is_active' => true,
        ]);

        RecurringInvoiceItem::create([
            'recurring_invoice_id' => $ri->id,
            'product_id' => $product?->id,
            'product_name' => 'IT Support - Monthly',
            'quantity' => 5,
            'unit_price' => 2000,
            'tax_rate' => 13,
        ]);

        $this->command->info('  ✓ 1 recurring invoice created');
    }

    private function seedCreditNotes(): void
    {
        $this->command->info('→ Seeding Credit Notes...');

        $bill = Bill::where('company_id', $this->companyId)->where('payment_status', 'paid')->first();
        $billItem = $bill ? BillItem::where('bill_id', $bill->id)->first() : null;

        if ($bill && $billItem) {
            $cn = CreditNote::create([
                'company_id' => $this->companyId,
                'credit_note_number' => 'CN-2082-001',
                'bill_id' => $bill->id,
                'customer_name' => $bill->customer_name,
                'customer_phone' => $bill->customer_phone,
                'customer_address' => $bill->customer_address,
                'customer_pan' => $bill->customer_pan,
                'credit_note_date' => '2026-02-10',
                'reason' => 'Defective product returned',
                'subtotal' => $billItem->total,
                'tax_amount' => $billItem->total * 0.13,
                'total_amount' => $billItem->total * 1.13,
                'status' => 'issued',
                'notes' => 'Product returned within warranty period',
            ]);

            CreditNoteItem::create([
                'credit_note_id' => $cn->id,
                'bill_item_id' => $billItem->id,
                'product_id' => $billItem->product_id,
                'product_name' => $billItem->product_name,
                'quantity' => 1,
                'unit_price' => $billItem->unit_price,
                'tax_rate' => $billItem->tax_rate,
                'total' => $billItem->total,
            ]);
        }

        $this->command->info('  ✓ 1 credit note created');
    }

    // ══════════════════════════════════════════════════════════════
    // PHASE 5: Purchases
    // ══════════════════════════════════════════════════════════════

    private function seedPurchases(): void
    {
        $this->command->info('→ Seeding Purchases...');

        $products = Product::where('company_id', $this->companyId)->where('is_active', true)->take(4)->get();
        $supplier = Supplier::where('company_id', $this->companyId)->first();

        $purchases = [
            ['purchase_number' => 'PO-2082-001', 'supplier_name' => 'Nepal Electronics Supply', 'supplier_phone' => '9870000001', 'supplier_address' => 'Ason', 'supplier_pan' => '500000001', 'purchase_date' => '2026-01-05', 'payment_status' => 'paid', 'notes' => 'First stock purchase'],
            ['purchase_number' => 'PO-2082-002', 'supplier_name' => 'Sagarmatha Hardware', 'supplier_phone' => '9870000002', 'supplier_address' => 'Kalimati', 'supplier_pan' => '500000002', 'purchase_date' => '2026-02-01', 'payment_status' => 'unpaid', 'notes' => 'Pending payment'],
        ];

        foreach ($purchases as $p) {
            $subtotal = 0;
            $items = [];
            foreach ($products->take(2) as $product) {
                $qty = rand(5, 20);
                $total = $qty * $product->purchase_price;
                $subtotal += $total;
                $items[] = ['product_id' => $product->id, 'product_name' => $product->name, 'quantity' => $qty, 'unit_price' => $product->purchase_price, 'tax_rate' => 13, 'total' => $total];
            }

            $taxAmount = $subtotal * 0.13;
            $totalAmount = $subtotal + $taxAmount;

            $p['company_id'] = $this->companyId;
            $p['subtotal'] = $subtotal;
            $p['tax_amount'] = $taxAmount;
            $p['discount_amount'] = 0;
            $p['total_amount'] = $totalAmount;
            $p['paid_amount'] = $p['payment_status'] === 'paid' ? $totalAmount : 0;

            $purchase = Purchase::create($p);
            foreach ($items as $item) {
                PurchaseItem::create(array_merge($item, ['purchase_id' => $purchase->id]));
            }
        }

        $this->command->info('  ✓ 2 purchases created');
    }

    private function seedDebitNotes(): void
    {
        $this->command->info('→ Seeding Debit Notes...');

        $purchase = Purchase::where('company_id', $this->companyId)->first();
        $purchaseItem = $purchase ? PurchaseItem::where('purchase_id', $purchase->id)->first() : null;

        if ($purchase && $purchaseItem) {
            $dn = DebitNote::create([
                'company_id' => $this->companyId,
                'debit_note_number' => 'DN-2082-001',
                'purchase_id' => $purchase->id,
                'supplier_name' => $purchase->supplier_name,
                'supplier_phone' => $purchase->supplier_phone,
                'supplier_address' => $purchase->supplier_address,
                'supplier_pan' => $purchase->supplier_pan,
                'debit_note_date' => '2026-02-15',
                'reason' => 'Defective goods received',
                'subtotal' => $purchaseItem->total,
                'tax_amount' => $purchaseItem->total * 0.13,
                'total_amount' => $purchaseItem->total * 1.13,
                'status' => 'issued',
                'notes' => 'Returning damaged items',
            ]);

            DebitNoteItem::create([
                'debit_note_id' => $dn->id,
                'purchase_item_id' => $purchaseItem->id,
                'product_id' => $purchaseItem->product_id,
                'product_name' => $purchaseItem->product_name,
                'quantity' => 1,
                'unit_price' => $purchaseItem->unit_price,
                'tax_rate' => $purchaseItem->tax_rate,
                'total' => $purchaseItem->total,
            ]);
        }

        $this->command->info('  ✓ 1 debit note created');
    }

    // ══════════════════════════════════════════════════════════════
    // PHASE 6: Finance & Accounting
    // ══════════════════════════════════════════════════════════════

    private function seedAccounting(): void
    {
        // Chart of accounts already seeded in seedUserAndCompany
        $this->command->info('→ Chart of Accounts already seeded with company');
    }

    private function seedBankAccounts(): void
    {
        $this->command->info('→ Seeding Bank Accounts...');

        $bankChartAccount = Account::where('company_id', $this->companyId)->where('code', '1120')->first();

        $banks = [
            ['bank_name' => 'Nepal Bank Limited', 'branch' => 'New Road Branch', 'account_number' => '0123456789', 'account_type' => 'current', 'opening_balance' => 500000, 'current_balance' => 850000, 'is_active' => true],
            ['bank_name' => 'Nabil Bank', 'branch' => 'Thamel Branch', 'account_number' => '9876543210', 'account_type' => 'savings', 'opening_balance' => 100000, 'current_balance' => 275000, 'is_active' => true],
            ['bank_name' => 'NIC Asia Bank', 'branch' => 'Patan Branch', 'account_number' => '5555555555', 'account_type' => 'current', 'opening_balance' => 50000, 'current_balance' => 50000, 'is_active' => false],
        ];

        foreach ($banks as $bank) {
            $bank['company_id'] = $this->companyId;
            $bank['account_id'] = $bankChartAccount?->id;
            BankAccount::create($bank);
        }

        $this->command->info('  ✓ 3 bank accounts created');
    }

    private function seedJournalEntries(): void
    {
        $this->command->info('→ Seeding Journal Entries...');

        $cashAccount = Account::where('company_id', $this->companyId)->where('code', '1110')->first();
        $salesAccount = Account::where('company_id', $this->companyId)->where('code', '4100')->first();
        $receivableAccount = Account::where('company_id', $this->companyId)->where('code', '1130')->first();

        if (!$cashAccount || !$salesAccount) {
            $this->command->warn('  ⚠ Skipping journal entries - missing accounts');
            return;
        }

        $entries = [
            ['voucher_number' => 'JV-2082-001', 'voucher_type' => 'journal', 'date' => '2026-01-15', 'description' => 'Cash sale entry', 'total_amount' => 50000, 'is_posted' => true,
             'lines' => [
                 ['account_id' => $cashAccount->id, 'debit' => 50000, 'credit' => 0, 'description' => 'Cash received'],
                 ['account_id' => $salesAccount->id, 'debit' => 0, 'credit' => 50000, 'description' => 'Sales revenue'],
             ]],
            ['voucher_number' => 'JV-2082-002', 'voucher_type' => 'sales', 'date' => '2026-02-01', 'description' => 'Credit sale', 'total_amount' => 85000, 'is_posted' => true,
             'lines' => [
                 ['account_id' => $receivableAccount->id, 'debit' => 85000, 'credit' => 0, 'description' => 'Amount receivable'],
                 ['account_id' => $salesAccount->id, 'debit' => 0, 'credit' => 85000, 'description' => 'Credit sale revenue'],
             ]],
        ];

        foreach ($entries as $e) {
            $lines = $e['lines'];
            unset($e['lines']);
            $e['company_id'] = $this->companyId;
            $e['created_by'] = $this->user->id;

            $je = JournalEntry::create($e);
            foreach ($lines as $line) {
                JournalEntryLine::create(array_merge($line, ['journal_entry_id' => $je->id]));
            }
        }

        $this->command->info('  ✓ 2 journal entries created');
    }

    private function seedPaymentVouchers(): void
    {
        $this->command->info('→ Seeding Payment Vouchers...');

        $bankAccount = BankAccount::where('company_id', $this->companyId)->where('is_active', true)->first();

        PaymentVoucher::create([
            'company_id' => $this->companyId,
            'voucher_number' => 'PV-2082-001',
            'date' => '2026-01-20',
            'payee_name' => 'Nepal Electronics Supply',
            'payee_type' => 'supplier',
            'payment_method' => 'bank_transfer',
            'bank_account_id' => $bankAccount?->id,
            'amount' => 150000,
            'description' => 'Payment for PO-2082-001',
            'reference' => 'PO-2082-001',
            'status' => 'approved',
        ]);

        PaymentVoucher::create([
            'company_id' => $this->companyId,
            'voucher_number' => 'PV-2082-002',
            'date' => '2026-02-05',
            'payee_name' => 'Office Rent',
            'payee_type' => 'other',
            'payment_method' => 'cheque',
            'bank_account_id' => $bankAccount?->id,
            'cheque_number' => 'CHQ-00123',
            'cheque_date' => '2026-02-05',
            'amount' => 35000,
            'description' => 'Monthly rent payment',
            'status' => 'approved',
        ]);

        $this->command->info('  ✓ 2 payment vouchers created');
    }

    private function seedReceiptVouchers(): void
    {
        $this->command->info('→ Seeding Receipt Vouchers...');

        $bankAccount = BankAccount::where('company_id', $this->companyId)->where('is_active', true)->first();

        ReceiptVoucher::create([
            'company_id' => $this->companyId,
            'voucher_number' => 'RV-2082-001',
            'date' => '2026-01-25',
            'received_from' => 'ABC Trading House',
            'payer_type' => 'customer',
            'payment_method' => 'bank_transfer',
            'bank_account_id' => $bankAccount?->id,
            'amount' => 200000,
            'description' => 'Payment for INV-2082-0001',
            'reference' => 'INV-2082-0001',
            'status' => 'approved',
        ]);

        $this->command->info('  ✓ 1 receipt voucher created');
    }

    private function seedExpenses(): void
    {
        $this->command->info('→ Seeding Expenses...');

        $expenses = [
            ['title' => 'Office Rent', 'category' => 'Rent', 'description' => 'Monthly office rent for Shrawan', 'amount' => 35000, 'expense_date' => '2026-01-01', 'payment_method' => 'bank_transfer', 'reference' => 'RENT-082-01'],
            ['title' => 'Internet Bill', 'category' => 'Utilities', 'description' => 'WorldLink internet bill', 'amount' => 5500, 'expense_date' => '2026-01-05', 'payment_method' => 'cash', 'reference' => 'UTIL-082-01'],
            ['title' => 'Office Supplies', 'category' => 'Office Supplies', 'description' => 'Printer cartridge & paper', 'amount' => 3200, 'expense_date' => '2026-01-15', 'payment_method' => 'cash', 'reference' => 'SUP-082-01'],
            ['title' => 'Staff Lunch', 'category' => 'Food & Beverages', 'description' => 'Team lunch meeting', 'amount' => 4500, 'expense_date' => '2026-02-10', 'payment_method' => 'cash', 'reference' => null],
            ['title' => 'Vehicle Fuel', 'category' => 'Transportation', 'description' => 'Petrol for delivery van', 'amount' => 8000, 'expense_date' => '2026-02-20', 'payment_method' => 'cash', 'reference' => 'FUEL-082-02'],
        ];

        foreach ($expenses as $exp) {
            Expense::create(array_merge($exp, ['company_id' => $this->companyId]));
        }

        $this->command->info('  ✓ 5 expenses created');
    }

    private function seedIncomes(): void
    {
        $this->command->info('→ Seeding Incomes...');

        $incomes = [
            ['title' => 'Consulting Fee', 'category' => 'Service Income', 'description' => 'IT consulting for Hotel Mountain View', 'amount' => 50000, 'income_date' => '2026-01-15', 'payment_method' => 'bank_transfer', 'reference' => 'CON-082-01'],
            ['title' => 'Interest Income', 'category' => 'Financial Income', 'description' => 'Bank FD interest', 'amount' => 12500, 'income_date' => '2026-02-01', 'payment_method' => 'bank_transfer', 'reference' => 'INT-082-01'],
            ['title' => 'Commission Received', 'category' => 'Commission', 'description' => 'Commission from referral', 'amount' => 8000, 'income_date' => '2026-02-15', 'payment_method' => 'cash', 'reference' => null],
        ];

        foreach ($incomes as $inc) {
            Income::create(array_merge($inc, ['company_id' => $this->companyId]));
        }

        $this->command->info('  ✓ 3 incomes created');
    }

    private function seedBudgets(): void
    {
        $this->command->info('→ Seeding Budgets...');

        $accounts = Account::where('company_id', $this->companyId)->whereIn('type', ['expense', 'revenue'])->take(4)->get();

        foreach ($accounts as $account) {
            for ($month = 1; $month <= 3; $month++) {
                Budget::create([
                    'company_id' => $this->companyId,
                    'fiscal_year' => '2082/83',
                    'account_id' => $account->id,
                    'month' => $month,
                    'amount' => rand(50000, 500000),
                    'notes' => "Budget for {$account->name} - Month {$month}",
                ]);
            }
        }

        $this->command->info('  ✓ ' . ($accounts->count() * 3) . ' budget entries created');
    }

    private function seedTdsEntries(): void
    {
        $this->command->info('→ Seeding TDS Entries...');

        $tdsEntries = [
            ['tds_type' => 'rent', 'section' => '88Ka(1)', 'rate' => 10, 'payee_name' => 'Landlord Sharma', 'payee_pan' => '600000001', 'payment_amount' => 35000, 'tds_amount' => 3500, 'payment_date' => '2026-01-01', 'fiscal_year' => '2082/83', 'month' => 10, 'status' => 'deposited', 'deposit_date' => '2026-01-25', 'deposit_reference' => 'DEP-001'],
            ['tds_type' => 'professional_fee', 'section' => '88Ka(5)', 'rate' => 15, 'payee_name' => 'Legal Consultant', 'payee_pan' => '600000002', 'payment_amount' => 25000, 'tds_amount' => 3750, 'payment_date' => '2026-02-01', 'fiscal_year' => '2082/83', 'month' => 11, 'status' => 'deducted'],
        ];

        foreach ($tdsEntries as $tds) {
            TdsEntry::create(array_merge($tds, ['company_id' => $this->companyId]));
        }

        $this->command->info('  ✓ 2 TDS entries created');
    }

    private function seedFixedAssets(): void
    {
        $this->command->info('→ Seeding Fixed Assets...');

        $assetAccount = Account::where('company_id', $this->companyId)->where('code', '1210')->first();

        $assets = [
            ['asset_code' => 'FA-001', 'name' => 'Office Furniture Set', 'description' => 'Desks, chairs, cabinets', 'category' => 'group_b', 'depreciation_rate' => 25, 'purchase_date' => '2024-01-01', 'purchase_cost' => 250000, 'salvage_value' => 25000, 'accumulated_depreciation' => 62500, 'current_value' => 187500, 'status' => 'active', 'location' => 'Head Office'],
            ['asset_code' => 'FA-002', 'name' => 'Dell Server', 'description' => 'PowerEdge R740', 'category' => 'group_c', 'depreciation_rate' => 25, 'purchase_date' => '2024-06-01', 'purchase_cost' => 450000, 'salvage_value' => 0, 'accumulated_depreciation' => 56250, 'current_value' => 393750, 'status' => 'active', 'location' => 'Server Room'],
            ['asset_code' => 'FA-003', 'name' => 'Toyota HiAce', 'description' => 'Delivery van', 'category' => 'group_d', 'depreciation_rate' => 20, 'purchase_date' => '2023-01-01', 'purchase_cost' => 3500000, 'salvage_value' => 500000, 'accumulated_depreciation' => 600000, 'current_value' => 2900000, 'status' => 'active', 'location' => 'Garage'],
        ];

        foreach ($assets as $asset) {
            $asset['company_id'] = $this->companyId;
            $asset['account_id'] = $assetAccount?->id;
            $fa = FixedAsset::create($asset);

            // Create depreciation entry
            DepreciationEntry::create([
                'fixed_asset_id' => $fa->id,
                'fiscal_year' => '2081/82',
                'opening_value' => $fa->purchase_cost,
                'depreciation_amount' => $fa->accumulated_depreciation,
                'closing_value' => $fa->current_value,
            ]);
        }

        $this->command->info('  ✓ 3 fixed assets with depreciation entries created');
    }

    // ══════════════════════════════════════════════════════════════
    // PHASE 7: HR & Payroll
    // ══════════════════════════════════════════════════════════════

    private function seedAttendances(): void
    {
        $this->command->info('→ Seeding Attendances...');

        $employees = Employee::where('company_id', $this->companyId)->where('is_active', true)->get();
        $count = 0;

        foreach ($employees as $emp) {
            // Seed 5 days of attendance per employee
            for ($day = 1; $day <= 5; $day++) {
                $date = "2026-02-" . str_pad($day, 2, '0', STR_PAD_LEFT);
                $statuses = ['Present', 'Present', 'Present', 'Absent', 'Half-day'];
                $status = $statuses[array_rand($statuses)];

                Attendance::create([
                    'employee_id' => $emp->id,
                    'date' => $date,
                    'entryTime' => $status !== 'Absent' ? '09:00' : null,
                    'exitTime' => $status === 'Present' ? '17:00' : ($status === 'Half-day' ? '13:00' : null),
                    'status' => $status,
                    'remarks' => $status === 'Absent' ? 'Called in sick' : null,
                ]);
                $count++;
            }
        }

        $this->command->info("  ✓ {$count} attendance records created");
    }

    private function seedSalaries(): void
    {
        $this->command->info('→ Seeding Salaries...');

        $employees = Employee::where('company_id', $this->companyId)->where('is_active', true)->get();

        foreach ($employees as $emp) {
            $basicSalary = $emp->salary;
            $ssfEmployee = $basicSalary * 0.11;
            $ssfEmployer = $basicSalary * 0.20;
            $tds = max(0, ($basicSalary - 50000) * 0.01);

            Salary::create([
                'company_id' => $this->companyId,
                'employee_id' => $emp->id,
                'month' => 1,
                'year' => 2026,
                'basic_salary' => $basicSalary,
                'bonus' => 0,
                'deductions' => 0,
                'advance_deduction' => 0,
                'ssf_employee' => $ssfEmployee,
                'ssf_employer' => $ssfEmployer,
                'tds' => $tds,
                'net_salary' => $basicSalary - $ssfEmployee - $tds,
                'payment_date' => '2026-02-01',
                'payment_method' => 'bank_transfer',
                'status' => 'paid',
                'notes' => 'Salary for Magh 2082',
            ]);
        }

        $this->command->info('  ✓ ' . $employees->count() . ' salary records created');
    }

    private function seedSalaryAdvances(): void
    {
        $this->command->info('→ Seeding Salary Advances...');

        $employee = Employee::where('company_id', $this->companyId)->where('is_active', true)->first();

        if ($employee) {
            SalaryAdvance::create([
                'company_id' => $this->companyId,
                'employee_id' => $employee->id,
                'amount' => 15000,
                'advance_date' => '2026-01-15',
                'remaining_amount' => 10000,
                'payment_method' => 'cash',
                'reason' => 'Medical emergency',
                'status' => 'partially_deducted',
            ]);

            SalaryAdvance::create([
                'company_id' => $this->companyId,
                'employee_id' => $employee->id,
                'amount' => 5000,
                'advance_date' => '2026-02-01',
                'remaining_amount' => 5000,
                'payment_method' => 'bank_transfer',
                'reason' => 'Personal need',
                'status' => 'pending',
            ]);
        }

        $this->command->info('  ✓ 2 salary advances created');
    }

    private function seedLeaveManagement(): void
    {
        $this->command->info('→ Seeding Leave Management...');

        // Leave types
        $leaveTypes = [
            ['name' => 'Annual Leave', 'days_per_year' => 18, 'is_paid' => true, 'is_carry_forward' => true, 'max_carry_forward_days' => 30, 'is_active' => true],
            ['name' => 'Sick Leave', 'days_per_year' => 12, 'is_paid' => true, 'is_carry_forward' => false, 'max_carry_forward_days' => 0, 'is_active' => true],
            ['name' => 'Maternity Leave', 'days_per_year' => 60, 'is_paid' => true, 'is_carry_forward' => false, 'max_carry_forward_days' => 0, 'is_active' => true],
            ['name' => 'Unpaid Leave', 'days_per_year' => 30, 'is_paid' => false, 'is_carry_forward' => false, 'max_carry_forward_days' => 0, 'is_active' => true],
        ];

        foreach ($leaveTypes as $lt) {
            LeaveType::create(array_merge($lt, ['company_id' => $this->companyId]));
        }

        // Leave balances and requests
        $employees = Employee::where('company_id', $this->companyId)->where('is_active', true)->take(3)->get();
        $annualLeave = LeaveType::where('company_id', $this->companyId)->where('name', 'Annual Leave')->first();
        $sickLeave = LeaveType::where('company_id', $this->companyId)->where('name', 'Sick Leave')->first();

        foreach ($employees as $emp) {
            if ($annualLeave) {
                LeaveBalance::create([
                    'company_id' => $this->companyId,
                    'employee_id' => $emp->id,
                    'leave_type_id' => $annualLeave->id,
                    'fiscal_year' => '2082/83',
                    'total_days' => 18,
                    'used_days' => 3,
                    'carried_forward_days' => 2,
                ]);
            }
        }

        if ($annualLeave && $employees->first()) {
            LeaveRequest::create([
                'company_id' => $this->companyId,
                'employee_id' => $employees->first()->id,
                'leave_type_id' => $annualLeave->id,
                'start_date' => '2026-03-01',
                'end_date' => '2026-03-03',
                'days' => 3,
                'reason' => 'Family function in village',
                'status' => 'approved',
                'approved_by' => $this->user->id,
                'approved_at' => now(),
            ]);

            if ($sickLeave) {
                LeaveRequest::create([
                    'company_id' => $this->companyId,
                    'employee_id' => $employees->first()->id,
                    'leave_type_id' => $sickLeave->id,
                    'start_date' => '2026-02-25',
                    'end_date' => '2026-02-25',
                    'days' => 1,
                    'reason' => 'Fever and cold',
                    'status' => 'pending',
                ]);
            }
        }

        $this->command->info('  ✓ 4 leave types, balances, and 2 leave requests created');
    }

    private function seedHolidays(): void
    {
        $this->command->info('→ Seeding Holidays...');

        $holidays = [
            ['name' => 'Dashain', 'name_np' => 'दशैँ', 'date' => '2026-10-15', 'is_recurring' => true],
            ['name' => 'Tihar', 'name_np' => 'तिहार', 'date' => '2026-11-03', 'is_recurring' => true],
            ['name' => 'Republic Day', 'name_np' => 'गणतन्त्र दिवस', 'date' => '2026-05-29', 'is_recurring' => true],
            ['name' => 'Nepal Sambat New Year', 'name_np' => 'नेपाल सम्वत्', 'date' => '2026-11-14', 'is_recurring' => true],
            ['name' => 'Company Foundation Day', 'name_np' => 'कम्पनी स्थापना दिवस', 'date' => '2026-07-15', 'is_recurring' => false],
        ];

        foreach ($holidays as $h) {
            Holiday::create(array_merge($h, ['company_id' => $this->companyId]));
        }

        $this->command->info('  ✓ 5 holidays created');
    }

    // ══════════════════════════════════════════════════════════════
    // PHASE 8: EMI & Loans
    // ══════════════════════════════════════════════════════════════

    private function seedEmiTemplates(): void
    {
        $this->command->info('→ Seeding EMI Templates...');

        $templates = [
            ['name' => '6 Month Easy EMI', 'description' => '0% interest for 6 months', 'interest_rate' => 0, 'interest_type' => 'flat', 'tenure_months' => 6, 'down_payment_percentage' => 20, 'processing_fee' => 0, 'is_active' => true, 'sort_order' => 1],
            ['name' => '12 Month Standard EMI', 'description' => '12% annual interest', 'interest_rate' => 12, 'interest_type' => 'reducing', 'tenure_months' => 12, 'down_payment_percentage' => 10, 'processing_fee' => 500, 'is_active' => true, 'sort_order' => 2],
            ['name' => '24 Month Extended EMI', 'description' => '15% annual interest', 'interest_rate' => 15, 'interest_type' => 'reducing', 'tenure_months' => 24, 'down_payment_percentage' => 15, 'processing_fee' => 1000, 'is_active' => true, 'sort_order' => 3],
        ];

        foreach ($templates as $t) {
            EmiTemplate::create(array_merge($t, ['company_id' => $this->companyId]));
        }

        $this->command->info('  ✓ 3 EMI templates created');
    }

    private function seedEmis(): void
    {
        $this->command->info('→ Seeding EMIs...');

        $emi = Emi::create([
            'user_id' => $this->user->id,
            'company_id' => $this->companyId,
            'emi_number' => 'EMI-2082-001',
            'type' => 'given',
            'party_name' => 'ABC Trading House',
            'party_phone' => '9860000001',
            'party_email' => 'abc@trading.com',
            'party_address' => 'New Road, Kathmandu',
            'loan_purpose' => 'Laptop purchase on EMI',
            'principal_amount' => 78000,
            'interest_rate' => 12,
            'interest_type' => 'reducing',
            'tenure_months' => 12,
            'emi_amount' => 6925,
            'total_interest' => 5100,
            'total_amount' => 83100,
            'total_paid' => 13850,
            'total_remaining' => 69250,
            'paid_installments' => 2,
            'remaining_installments' => 10,
            'start_date' => '2026-01-01',
            'end_date' => '2026-12-01',
            'payment_day' => 1,
            'status' => 'active',
            'notes' => 'EMI for laptop purchase',
        ]);

        // Create 2 payments
        for ($i = 1; $i <= 2; $i++) {
            EmiPayment::create([
                'emi_id' => $emi->id,
                'user_id' => $this->user->id,
                'installment_number' => $i,
                'due_date' => "2026-0{$i}-01",
                'paid_date' => "2026-0{$i}-01",
                'principal_component' => 6200,
                'interest_component' => 725,
                'emi_amount' => 6925,
                'paid_amount' => 6925,
                'penalty_amount' => 0,
                'outstanding_balance' => 78000 - ($i * 6200),
                'payment_method' => 'bank_transfer',
                'status' => 'paid',
            ]);
        }

        $this->command->info('  ✓ 1 EMI with 2 payments created');
    }

    // ══════════════════════════════════════════════════════════════
    // PHASE 9: Manufacturing
    // ══════════════════════════════════════════════════════════════

    private function seedManufacturing(): void
    {
        $this->command->info('→ Seeding Manufacturing (BOM & Work Orders)...');

        $finishedProduct = Product::where('company_id', $this->companyId)->where('sku', 'DELL-INS-15')->first();
        $rawMaterial = Product::where('company_id', $this->companyId)->where('sku', 'USB-C-1M')->first();

        if ($finishedProduct && $rawMaterial) {
            $bom = BillOfMaterial::create([
                'company_id' => $this->companyId,
                'product_id' => $finishedProduct->id,
                'name' => 'Dell Laptop Kit',
                'description' => 'Assembly kit for Dell Inspiron 15',
                'is_active' => true,
            ]);

            BomItem::create([
                'bom_id' => $bom->id,
                'raw_material_id' => $rawMaterial->id,
                'quantity' => 1,
                'unit' => 'pcs',
                'wastage_percent' => 5,
            ]);

            WorkOrder::create([
                'company_id' => $this->companyId,
                'bom_id' => $bom->id,
                'work_order_number' => 'WO-2082-001',
                'quantity' => 5,
                'start_date' => '2026-02-01',
                'expected_completion_date' => '2026-02-15',
                'status' => 'in_progress',
                'notes' => 'First production batch',
                'created_by' => $this->user->id,
            ]);
        }

        $this->command->info('  ✓ 1 BOM and 1 work order created');
    }

    // ══════════════════════════════════════════════════════════════
    // PHASE 10: Inventory Operations
    // ══════════════════════════════════════════════════════════════

    private function seedStockAdjustments(): void
    {
        $this->command->info('→ Seeding Stock Adjustments...');

        $product = Product::where('company_id', $this->companyId)->where('is_active', true)->first();

        $sa = StockAdjustment::create([
            'company_id' => $this->companyId,
            'adjustment_number' => 'SA-2082-001',
            'adjustment_date' => '2026-02-15',
            'type' => 'write_off',
            'reason' => 'Water damage in warehouse',
            'reference' => 'Incident report #IR-001',
            'created_by' => $this->user->id,
        ]);

        StockAdjustmentItem::create([
            'stock_adjustment_id' => $sa->id,
            'product_id' => $product->id,
            'current_quantity' => $product->stock_quantity,
            'adjusted_quantity' => $product->stock_quantity - 2,
            'difference' => -2,
        ]);

        $this->command->info('  ✓ 1 stock adjustment created');
    }

    private function seedStockTransfers(): void
    {
        $this->command->info('→ Seeding Stock Transfers...');

        $locations = Location::where('company_id', $this->companyId)->where('is_active', true)->take(2)->get();
        $product = Product::where('company_id', $this->companyId)->where('is_active', true)->first();

        if ($locations->count() >= 2) {
            $st = StockTransfer::create([
                'company_id' => $this->companyId,
                'transfer_number' => 'ST-2082-001',
                'from_location_id' => $locations[0]->id,
                'to_location_id' => $locations[1]->id,
                'transfer_date' => '2026-02-10',
                'status' => 'completed',
                'notes' => 'Stock transfer to Pokhara warehouse',
                'created_by' => $this->user->id,
            ]);

            StockTransferItem::create([
                'stock_transfer_id' => $st->id,
                'product_id' => $product->id,
                'quantity' => 5,
            ]);
        }

        $this->command->info('  ✓ 1 stock transfer created');
    }

    // ══════════════════════════════════════════════════════════════
    // PHASE 11: Warranty & Returns
    // ══════════════════════════════════════════════════════════════

    private function seedWarrantyClaims(): void
    {
        $this->command->info('→ Seeding Warranty Claims...');

        $bill = Bill::where('company_id', $this->companyId)->first();
        $billItem = $bill ? BillItem::where('bill_id', $bill->id)->where('has_warranty', true)->first() : null;

        if ($bill && $billItem) {
            WarrantyClaim::create([
                'company_id' => $this->companyId,
                'bill_id' => $bill->id,
                'bill_item_id' => $billItem->id,
                'product_id' => $billItem->product_id,
                'claim_number' => 'WC-2082-001',
                'customer_name' => $bill->customer_name,
                'customer_phone' => $bill->customer_phone,
                'serial_number' => $billItem->serial_number,
                'claim_date' => '2026-02-20',
                'issue_description' => 'Screen flickering after 2 months of use',
                'status' => 'in_progress',
                'notes' => 'Sent to service center',
            ]);
        }

        $this->command->info('  ✓ 1 warranty claim created');
    }

    private function seedReturnRegister(): void
    {
        $this->command->info('→ Seeding Return Register...');

        $creditNote = CreditNote::where('company_id', $this->companyId)->first();
        $product = Product::where('company_id', $this->companyId)->first();

        if ($creditNote) {
            ReturnRegister::create([
                'company_id' => $this->companyId,
                'type' => 'sales_return',
                'date' => '2026-02-10',
                'original_document_number' => 'INV-2082-0001',
                'credit_note_id' => $creditNote->id,
                'product_id' => $product?->id,
                'product_name' => $product?->name ?? 'Test Product',
                'quantity' => 1,
                'unit_price' => 78000,
                'total_amount' => 78000,
                'reason' => 'Defective product returned',
                'created_by' => $this->user->id,
            ]);
        }

        $this->command->info('  ✓ 1 return register entry created');
    }

    // ══════════════════════════════════════════════════════════════
    // PHASE 12: Communication
    // ══════════════════════════════════════════════════════════════

    private function seedSmsTemplates(): void
    {
        $this->command->info('→ Seeding SMS Templates...');

        $templates = [
            ['name' => 'Payment Reminder', 'content' => 'Dear {customer_name}, your payment of Rs. {amount} for invoice {invoice_number} is due on {due_date}. Please pay on time.', 'is_active' => true],
            ['name' => 'Invoice Sent', 'content' => 'Dear {customer_name}, invoice {invoice_number} of Rs. {amount} has been generated. Thank you for your business.', 'is_active' => true],
            ['name' => 'Payment Received', 'content' => 'Dear {customer_name}, we have received your payment of Rs. {amount}. Thank you!', 'is_active' => true],
        ];

        foreach ($templates as $t) {
            SmsTemplate::create(array_merge($t, ['company_id' => $this->companyId]));
        }

        $this->command->info('  ✓ 3 SMS templates created');
    }

    private function seedSmsMessages(): void
    {
        $this->command->info('→ Seeding SMS Messages...');

        SmsMessage::create([
            'company_id' => $this->companyId,
            'recipient_name' => 'ABC Trading House',
            'recipient_phone' => '9860000001',
            'message' => 'Dear ABC Trading House, your payment of Rs. 88,140 for invoice INV-2082-0002 is due on 2026-02-20. Please pay on time.',
            'status' => 'sent',
            'type' => 'individual',
            'sent_at' => '2026-02-18 10:00:00',
        ]);

        $this->command->info('  ✓ 1 SMS message created');
    }

    // ══════════════════════════════════════════════════════════════
    // PHASE 13: CRM Details
    // ══════════════════════════════════════════════════════════════

    private function seedCrmDeals(): void
    {
        $this->command->info('→ Seeding CRM Deals...');

        $contact = CrmContact::where('company_id', $this->companyId)->first();

        if ($contact) {
            CrmDeal::create([
                'company_id' => $this->companyId,
                'crm_contact_id' => $contact->id,
                'title' => 'ERP System Implementation',
                'value' => 500000,
                'stage' => 'proposal',
                'priority' => 'high',
                'expected_close_date' => '2026-04-15',
                'description' => 'Full ERP implementation for Tech Startup Nepal',
            ]);

            CrmDeal::create([
                'company_id' => $this->companyId,
                'crm_contact_id' => $contact->id,
                'title' => 'POS System Sale',
                'value' => 150000,
                'stage' => 'negotiation',
                'priority' => 'medium',
                'expected_close_date' => '2026-03-01',
                'description' => 'POS system for restaurant',
            ]);
        }

        $this->command->info('  ✓ 2 CRM deals created');
    }

    private function seedCrmTasks(): void
    {
        $this->command->info('→ Seeding CRM Tasks...');

        $contact = CrmContact::where('company_id', $this->companyId)->first();

        if ($contact) {
            CrmTask::create([
                'company_id' => $this->companyId,
                'crm_contact_id' => $contact->id,
                'title' => 'Follow up on ERP proposal',
                'description' => 'Call client to discuss pricing',
                'due_date' => '2026-03-05',
                'priority' => 'high',
                'status' => 'pending',
            ]);
        }

        $this->command->info('  ✓ 1 CRM task created');
    }

    private function seedCrmNotes(): void
    {
        $this->command->info('→ Seeding CRM Notes...');

        $contact = CrmContact::where('company_id', $this->companyId)->first();

        if ($contact) {
            CrmNote::create([
                'company_id' => $this->companyId,
                'crm_contact_id' => $contact->id,
                'content' => 'Client is very interested in our ERP solution. They want a demo next week.',
                'created_by' => $this->user->id,
            ]);
        }

        $this->command->info('  ✓ 1 CRM note created');
    }

    // ══════════════════════════════════════════════════════════════
    // PHASE 14: Reports & Settings
    // ══════════════════════════════════════════════════════════════

    private function seedSavedReports(): void
    {
        $this->command->info('→ Seeding Saved Reports...');

        SavedReport::create([
            'company_id' => $this->companyId,
            'user_id' => $this->user->id,
            'name' => 'Monthly Sales Report',
            'description' => 'Sales summary for current month',
            'module' => 'sales',
            'config' => ['date_range' => 'current_month', 'group_by' => 'day', 'include_cancelled' => false],
            'is_shared' => true,
        ]);

        SavedReport::create([
            'company_id' => $this->companyId,
            'user_id' => $this->user->id,
            'name' => 'Expense Analysis',
            'description' => 'Category-wise expense breakdown',
            'module' => 'expenses',
            'config' => ['date_range' => 'current_fiscal_year', 'group_by' => 'category'],
            'is_shared' => false,
        ]);

        $this->command->info('  ✓ 2 saved reports created');
    }
}
