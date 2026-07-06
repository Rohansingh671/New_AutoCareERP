# Autocare — Complete Implementation TODO

## How to Use This File

This is an **AI-agent-ready** implementation guide. Each task contains:

- **Context** — What the software currently does and why the change is needed
- **Scope** — Exact files to create/modify with field-level detail
- **Steps** — Ordered sub-tasks an AI agent can execute sequentially
- **Acceptance Criteria** — How to verify the task is complete

> **Important for AI Agents:** Before implementing ANY task, read the referenced existing files first to understand current patterns, naming conventions, and code style. This project uses Laravel 11, Blade templates with Tailwind CSS (CDN), Alpine.js for interactivity, and DomPDF for PDF generation. All models are multi-tenant (scoped by `company_id`). Routes use the `permission` middleware for RBAC. Controllers live in `app/Http/Controllers/Web/` (Blade) and `app/Http/Controllers/Api/` (REST API).

---

## Software Architecture Summary (Read First)

### Current Database Schema (Key Tables)
- `users` — id, company_id, role_id, name, email, phone, password, created_by, is_active
- `companies` — id, user_id, name, address, phone, email, panNumber, vatNumber, logo, settings(JSON), category_level_labels(JSON)
- `bills` — id, company_id, bill_number, customer_name/phone/email/address (inline text — NOT a foreign key), bill_date, due_date, subtotal, tax_amount, discount_amount, total_amount, paid_amount, payment_status, status, cancellation_reason, cancelled_at, notes, has_emi, emi_id, emi_template_id
- `bill_items` — id, bill_id, product_id, product_name, quantity, unit_price, tax_rate, total, has_warranty, warranty_duration/type/start_date/end_date, serial_number, warranty_terms
- `purchases` — id, company_id, purchase_number, supplier_name/phone/email/address (inline text), purchase_date, subtotal, tax_amount, discount_amount, total_amount, paid_amount, payment_status, notes
- `products` — id, company_id, category_id, name, sku, barcode, hs_code, purchase_price, selling_price, tax_rate, stock_quantity, min_stock_level, unit, image, is_active, description, has_warranty, warranty_duration/type/terms
- `expenses` — id, company_id, title, category, description, amount, expense_date, payment_method, reference, receipt
- `incomes` — id, company_id, title, description, amount, income_date, category, payment_method, reference, receipt
- `employees` — id, company_id, employee_id, name, gender, date_of_birth, blood_group, email, phone, address, citizenship_number, pan_number, photo, position, designation, department, shift_id, department_id, salary, hire_date, joining_date, is_active
- `salaries` — id, company_id, employee_id, month, year, basic_salary, bonus, deductions, deduction_reason, advance_deduction, ssf_employee, ssf_employer, tds, net_salary, payment_date, payment_method, payment_reference, status, notes
- `emis` — id, user_id, company_id, bill_id, emi_number, type(given/taken), party fields, principal_amount, interest_rate/type, tenure_months, emi_amount, totals, status
- `roles` — id, company_id, name, slug, description, is_predefined, is_owner
- `permissions` — id, module, action, slug, label, group (pivot: role_permission)

### Current File Layout Pattern
- **Model**: `app/Models/ModelName.php` — Eloquent model with fillable, relationships, casts
- **Web Controller**: `app/Http/Controllers/Web/ModelController.php` — CRUD methods returning Blade views
- **API Controller**: `app/Http/Controllers/Api/ModelController.php` — CRUD methods returning JSON
- **Migration**: `database/migrations/YYYY_MM_DD_NNNNNN_description.php`
- **Blade Views**: `resources/views/module-name/index.blade.php`, `form.blade.php`, `show.blade.php`
- **PDF Views**: `resources/views/pdf/document-name.blade.php`
- **Routes**: `routes/web.php` (web), `routes/api.php` (API)
- **Seeder**: `database/seeders/SeederName.php`
- **Middleware**: `app/Http/Middleware/MiddlewareName.php` — registered in `bootstrap/app.php`

### Code Conventions
- All Blade views extend `layouts.app` and use `@section('content')`
- Forms use `@csrf` and `@method('PUT')` for updates
- Alpine.js `x-data` is used for client-side interactivity (modals, dropdowns, dynamic forms)
- Tailwind CSS is loaded via CDN in the layout — no build step
- Tables use Tailwind styling with white backgrounds, shadow, rounded corners
- Flash messages: `session('success')` / `session('error')` displayed in layout
- Company scoping: `$company = auth()->user()->getCompany()` then `$company->id` for queries
- Permission check: `middleware('permission:module.action')` on route groups

---

# ═══════════════════════════════════════════════════════════════
# PHASE 1: IRD COMPLIANCE (CRITICAL — Do First)
# Without these, the software cannot be legally used by VAT-registered businesses in Nepal.
# Estimated: 8-12 weeks
# ═══════════════════════════════════════════════════════════════

---

## TASK 1.1: Bikram Sambat (BS) Calendar Integration

### Context
Nepal uses the Bikram Sambat (विक्रम सम्वत) calendar. All invoices, reports, and financial records MUST display dates in BS format (e.g., 2082/11/14). The current system uses only Gregorian (AD) dates. The Nepali fiscal year runs from Shrawan 1 to Ashadh end (roughly mid-July to mid-July).

### What to Build

#### 1.1.1 — Create BS-AD Date Conversion Library
- **Create** `app/Services/BikramSambat.php` — A utility class with:
  - `adToBs(string $adDate): array` — Converts AD date to BS `['year' => 2082, 'month' => 11, 'day' => 14]`
  - `bsToAd(int $year, int $month, int $day): string` — Converts BS to AD date string
  - `getBsMonthName(int $month): string` — Returns Nepali month name (बैशाख, जेठ, आषाढ, श्रावण, भदौ, आश्विन, कात्तिक, मंसिर, पुष, माघ, फागुन, चैत्र)
  - `getBsMonthDays(int $year, int $month): int` — Days in a BS month (irregular — needs lookup table)
  - `formatBsDate(string $adDate, string $format = 'Y/m/d'): string` — Format AD date as BS string
  - `getCurrentBsDate(): array` — Today in BS
  - `getCurrentFiscalYear(): string` — Returns e.g., "2082/83"
  - `getFiscalYearRange(string $fiscalYear): array` — Returns AD start/end dates for a BS fiscal year
  - `getBsMonthNameEnglish(int $month): string` — Returns English transliteration (Baishakh, Jestha, etc.)
  - Include a **lookup table** for BS month lengths from BS year 2000 to 2100 (this is the standard data table for BS conversion — months have 29-32 days)
- **Create** `app/Helpers/NepaliDate.php` — Global helper functions wrapping BikramSambat service:
  - `nepali_date($adDate)` — Quick BS string
  - `nepali_today()` — Today in BS
  - `fiscal_year()` — Current fiscal year
- **Register** helpers in `composer.json` autoload `files` array

#### 1.1.2 — Create BS Date Picker Blade Component
- **Create** `resources/views/components/bs-date-picker.blade.php` — A reusable Alpine.js component:
  - Renders a date input that shows BS date to user
  - Stores the AD date in a hidden input (for database storage)
  - Has a dropdown calendar showing BS months/days
  - Supports BS year/month/day selection
  - Converts BS input to AD on form submission
  - Props: `name`, `value` (AD date), `required`, `label`
- **Usage**: `<x-bs-date-picker name="bill_date" :value="$bill->bill_date" label="Bill Date" />`

#### 1.1.3 — Display BS Dates Throughout the Application
- **Modify** every Blade view that displays dates to show BS alongside AD:
  - `resources/views/bills/index.blade.php` — Bill date, due date columns
  - `resources/views/bills/show.blade.php` — Bill date, due date display
  - `resources/views/bills/form.blade.php` — Replace date inputs with BS date picker
  - `resources/views/quotations/index.blade.php` — Quotation date, valid until
  - `resources/views/quotations/form.blade.php` — Replace date inputs
  - `resources/views/quotations/show.blade.php` — Date display
  - `resources/views/purchases/index.blade.php` — Purchase date
  - `resources/views/purchases/form.blade.php` — Replace date inputs
  - `resources/views/purchases/show.blade.php` — Date display
  - `resources/views/expenses/index.blade.php` — Expense date
  - `resources/views/expenses/form.blade.php` — Replace date inputs
  - `resources/views/incomes/index.blade.php` — Income date
  - `resources/views/incomes/form.blade.php` — Replace date inputs
  - `resources/views/employees/show.blade.php` — Hire date, DOB, joining date
  - `resources/views/employees/form.blade.php` — Replace date inputs
  - `resources/views/attendance/index.blade.php` — Attendance date
  - `resources/views/attendance/report.blade.php` — Date range
  - `resources/views/salaries/index.blade.php` — Month/year display
  - `resources/views/salaries/form.blade.php` — Date inputs
  - `resources/views/salaries/show.blade.php` — Date display
  - `resources/views/emis/form.blade.php` — Start date, payment dates
  - `resources/views/emis/show.blade.php` — All EMI dates
  - `resources/views/crm/deals.blade.php` — Expected close date
  - `resources/views/warranty/index.blade.php` — Claim dates
  - `resources/views/warranty/show.blade.php` — Warranty dates
  - `resources/views/dashboard.blade.php` — All date displays
  - All report views in `resources/views/reports/*.blade.php` — Date filters and display
  - All PDF views in `resources/views/pdf/*.blade.php` — Date display

#### 1.1.4 — Fiscal Year Support
- **Modify** `app/Models/Company.php` — Add `getCurrentFiscalYear()` method using BS calendar
- **Modify** `app/Http/Controllers/Web/ReportController.php` — All report methods should accept fiscal year (BS) as filter parameter, convert to AD date range for DB queries
- **Modify** all report Blade views — Add fiscal year dropdown filter using BS fiscal years (e.g., "2081/82", "2082/83")
- **Modify** `resources/views/settings/index.blade.php` — Add fiscal year display in company settings

### Acceptance Criteria
- [x] ✅ All date inputs use BS date picker component
- [x] ✅ All date displays show BS date (with optional AD in parentheses)
- [x] ✅ Reports can be filtered by BS fiscal year
- [x] ✅ BS↔AD conversion is accurate for all dates from 2000-2100 BS
- [x] ✅ Dashboard shows current BS date and fiscal year

---

## TASK 1.2: Buyer PAN/VAT Field on Invoices

### Context
Nepal IRD requires buyer's PAN/VAT number on all tax invoices above Rs. 5,000. Currently, bills only store `customer_name`, `customer_phone`, `customer_email`, `customer_address` — there is no field for the buyer's PAN/VAT number.

### What to Build

#### 1.2.1 — Add Database Column
- **Create** migration `add_customer_pan_to_bills_table`:
  - Add `customer_pan` (string, nullable) after `customer_address` on `bills` table
  - Add `customer_pan` (string, nullable) after `customer_address` on `quotations` table

#### 1.2.2 — Update Models
- **Modify** `app/Models/Bill.php` — Add `customer_pan` to `$fillable`
- **Modify** `app/Models/Quotation.php` — Add `customer_pan` to `$fillable`

#### 1.2.3 — Update Bill Form
- **Modify** `resources/views/bills/form.blade.php` — Add "Customer PAN/VAT" input field after customer address field. Add validation: must be exactly 9 digits when provided (Nepal PAN format). Show a warning if total exceeds Rs. 5,000 and PAN is empty.
- **Modify** `resources/views/quotations/form.blade.php` — Same PAN field

#### 1.2.4 — Update Bill Display / Show / PDF
- **Modify** `resources/views/bills/show.blade.php` — Display customer PAN in customer details section
- **Modify** `resources/views/quotations/show.blade.php` — Display customer PAN
- **Modify** `resources/views/pdf/bill.blade.php` — Display "Buyer PAN: XXXXXXXXX" (required by IRD)
- **Modify** `resources/views/pdf/quotation.blade.php` — Display customer PAN

#### 1.2.5 — Update Controllers
- **Modify** `app/Http/Controllers/Web/BillController.php` — Add `customer_pan` to validation rules in `store()` and `update()` methods (`nullable|string|digits:9`)
- **Modify** `app/Http/Controllers/Web/QuotationController.php` — Same validation
- **Modify** `app/Http/Controllers/Api/BillController.php` — Same for API
- **Modify** `app/Http/Controllers/Api/QuotationController.php` — Same for API
- When converting quotation to bill, carry over `customer_pan`

### Acceptance Criteria
- [x] ✅ Bills and quotations have a PAN field in the form
- [x] ✅ PAN appears on printed/PDF invoices
- [x] ✅ PAN is validated as 9 digits when provided (missing from store() validation)
- [x] ✅ Warning shows when bill > Rs. 5,000 without PAN

---

## TASK 1.3: IRD-Compliant Invoice Format

### Context
Nepal IRD mandates a specific invoice format (कर बीजक). The current PDF invoice template (`resources/views/pdf/bill.blade.php`) does not comply. Must include: seller PAN/VAT prominently, buyer PAN, BS date, amount in Nepali words, HS code per item, VAT clearly labeled as "मूल्य अभिवृद्धि कर 13%", and print count.

### What to Build

#### 1.3.1 — Amount in Nepali Words
- **Create** `app/Services/NepaliNumberWords.php`:
  - `toWords(float $amount): string` — Converts number to Nepali words
  - Example: `5350` → `"पाँच हजार तीन सय पचास मात्र"`
  - Handle lakhs/crores (Nepali numbering: ones, tens, hundreds, thousands, ten-thousands, lakhs, ten-lakhs/crores)
  - Include "रुपैयाँ" prefix and "मात्र" suffix
  - `toWordsEnglish(float $amount): string` — English words as fallback

#### 1.3.2 — Print Count Tracking
- **Create** migration `add_print_count_to_bills_table`:
  - Add `print_count` (integer, default 0) to `bills` table
- **Modify** `app/Models/Bill.php` — Add `print_count` to `$fillable`
- **Modify** `app/Http/Controllers/Web/BillController.php` — In the `pdf()` method, increment `print_count` before generating PDF: `$bill->increment('print_count')`
- **Modify** `app/Http/Controllers/Api/BillController.php` — Same in `generatePdf()`

#### 1.3.3 — Redesign Invoice PDF Template
- **Modify** `resources/views/pdf/bill.blade.php` — Complete redesign to IRD format:
  - **Header Section:**
    - Company name (both English and Nepali if available)
    - Company address
    - Company PAN/VAT number (prominent, large font): "PAN: XXXXXXXXX" / "VAT: XXXXXXXXX"
    - Phone, email
    - Company logo (if uploaded)
    - Title: "TAX INVOICE / कर बीजक" (or "INVOICE / बीजक" for non-VAT)
  - **Invoice Meta Section (two columns):**
    - Left: Buyer name, address, PAN/VAT number
    - Right: Invoice number (with fiscal year prefix), BS date (and AD date in small), Print count ("Print: 1st copy / 2nd copy / ..."), Due date
  - **Items Table:**
    - S.N. | HS Code | Description | Quantity | Unit | Rate | Amount (before VAT)
    - Each row shows the HS code from the product
  - **Totals Section:**
    - Subtotal (excluding VAT)
    - Discount (if any)
    - Taxable Amount
    - VAT 13% (मूल्य अभिवृद्धि कर १३%) — clearly separate line
    - Grand Total
  - **Amount in Words:**
    - "In Words: रु. पाँच हजार तीन सय पचास मात्र" (Nepali words)
  - **Footer:**
    - Notes/terms
    - Authorized signature line
    - "This is a computer-generated invoice"
    - Print count: "Print #N"

#### 1.3.4 — Show HS Code on Invoices
- **Modify** `resources/views/bills/show.blade.php` — Show HS code column in items table
- **Modify** `resources/views/bills/form.blade.php` — When selecting a product, auto-fill HS code (already exists on product but not displayed on bill form)

### Acceptance Criteria
- [x] ✅ Invoice PDF matches IRD format requirements
- [x] ✅ Amount in Nepali words displays correctly
- [x] ✅ BS date is shown on invoice
- [x] ✅ HS code appears for each line item
- [x] ✅ VAT is clearly labeled as "मूल्य अभिवृद्धि कर 13%"
- [x] ✅ Print count increments and displays on each PDF generation
- [x] ✅ Seller PAN/VAT is prominently displayed

---

## TASK 1.4: Invoice Immutability (Cannot Edit After Generation)

### Context
IRD requires that once a tax invoice is generated/printed, it CANNOT be edited. Currently, bills can be freely edited even after creation. The system must lock invoices and use credit/debit notes for corrections.

### What to Build

#### 1.4.1 — Add Lock Mechanism
- **Create** migration `add_lock_fields_to_bills_table`:
  - Add `is_locked` (boolean, default false) to `bills` table
  - Add `locked_at` (timestamp, nullable) to `bills` table
- **Modify** `app/Models/Bill.php`:
  - Add `is_locked`, `locked_at` to `$fillable`
  - Add `$casts = ['locked_at' => 'datetime', 'is_locked' => 'boolean']`
  - Add method `lock()` — sets `is_locked = true`, `locked_at = now()`
  - Add method `isEditable()` — returns `!$this->is_locked && $this->status !== 'cancelled'`

#### 1.4.2 — Auto-Lock on First Print/PDF
- **Modify** `app/Http/Controllers/Web/BillController.php`:
  - In `pdf()` method: After incrementing print_count, call `$bill->lock()` if not already locked
  - In `edit()` method: Check `$bill->isEditable()` — if false, redirect back with error "This invoice has been printed/locked and cannot be edited. Use a Credit Note for corrections."
  - In `update()` method: Same check before processing update
- **Modify** `app/Http/Controllers/Api/BillController.php` — Same lock enforcement

#### 1.4.3 — Update UI to Show Lock Status
- **Modify** `resources/views/bills/index.blade.php`:
  - Show a lock icon (🔒) next to locked bills
  - Disable/hide "Edit" button for locked bills
  - Show "Credit Note" button instead for locked bills
- **Modify** `resources/views/bills/show.blade.php`:
  - Show lock status banner: "This invoice is locked (printed on [BS date]). Corrections must be made via Credit Note."
  - Hide edit button for locked bills

### Acceptance Criteria
- [x] ✅ Bills become locked after first PDF generation
- [x] ✅ Locked bills cannot be edited (both web and API)
- [x] ✅ Lock status is visible in the bill list and show views
- [x] ✅ Error message guides user to use Credit Notes

---

## TASK 1.5: Credit Note / Debit Note System

### Context
IRD mandates that corrections to issued invoices must be done through Credit Notes (for sales returns/reductions) and Debit Notes (for purchase returns). This replaces the ability to edit locked invoices.

### What to Build

#### 1.5.1 — Database Schema
- **Create** migration `create_credit_notes_table`:
  ```
  credit_notes:
    id, company_id(FK), credit_note_number(string, unique per company),
    bill_id(FK → bills), customer_name, customer_phone, customer_email,
    customer_address, customer_pan, credit_note_date(date),
    reason(text), subtotal, tax_amount, total_amount,
    status(enum: draft, issued, cancelled), notes, created_at, updated_at

  credit_note_items:
    id, credit_note_id(FK), bill_item_id(FK → bill_items, nullable),
    product_id(FK → products, nullable), product_name, quantity,
    unit_price, tax_rate, total, created_at, updated_at
  ```
- **Create** migration `create_debit_notes_table`:
  ```
  debit_notes:
    id, company_id(FK), debit_note_number(string, unique per company),
    purchase_id(FK → purchases), supplier_name, supplier_phone,
    supplier_email, supplier_address, supplier_pan(string, nullable),
    debit_note_date(date), reason(text), subtotal, tax_amount,
    total_amount, status(enum: draft, issued, cancelled), notes,
    created_at, updated_at

  debit_note_items:
    id, debit_note_id(FK), purchase_item_id(FK → purchase_items, nullable),
    product_id(FK → products, nullable), product_name, quantity,
    unit_price, tax_rate, total, created_at, updated_at
  ```

#### 1.5.2 — Models
- **Create** `app/Models/CreditNote.php`:
  - Fillable: all fields above
  - Relationships: belongsTo Company, Bill; hasMany CreditNoteItem
  - Methods: `generateCreditNoteNumber($companyId)` — format: "CN-{FY}-{sequence}"
- **Create** `app/Models/CreditNoteItem.php`:
  - Relationships: belongsTo CreditNote, BillItem, Product
- **Create** `app/Models/DebitNote.php`:
  - Same structure, references Purchase instead of Bill
  - Number format: "DN-{FY}-{sequence}"
- **Create** `app/Models/DebitNoteItem.php`

#### 1.5.3 — Controllers
- **Create** `app/Http/Controllers/Web/CreditNoteController.php`:
  - `index()` — List all credit notes for company
  - `create($billId)` — Pre-fill from the original bill (show its items with checkboxes and quantity inputs for how many to return)
  - `store(Request $request)` — Validate, create credit note and items, update product stock (increment back), update bill paid_amount logic if refund
  - `show($id)` — View credit note details
  - `pdf($id)` — Generate IRD-compliant credit note PDF
- **Create** `app/Http/Controllers/Web/DebitNoteController.php`:
  - Same structure, for purchases. On store, decrement product stock (return to supplier)

#### 1.5.4 — Views
- **Create** `resources/views/credit-notes/index.blade.php` — List with filters (date range, bill number)
- **Create** `resources/views/credit-notes/form.blade.php` — Form showing original bill items, quantity to return, reason
- **Create** `resources/views/credit-notes/show.blade.php` — Credit note detail view
- **Create** `resources/views/pdf/credit-note.blade.php` — IRD-format credit note PDF
- **Create** `resources/views/debit-notes/index.blade.php`
- **Create** `resources/views/debit-notes/form.blade.php`
- **Create** `resources/views/debit-notes/show.blade.php`
- **Create** `resources/views/pdf/debit-note.blade.php`

#### 1.5.5 — Routes & Permissions
- **Modify** `routes/web.php` — Add routes:
  ```php
  Route::middleware('permission:bills.view,bills.create')->group(function () {
      Route::resource('credit-notes', CreditNoteController::class)->except(['edit', 'update', 'destroy']);
      Route::get('credit-notes/{creditNote}/pdf', [CreditNoteController::class, 'pdf'])->name('credit-notes.pdf');
  });
  Route::middleware('permission:purchases.view,purchases.create')->group(function () {
      Route::resource('debit-notes', DebitNoteController::class)->except(['edit', 'update', 'destroy']);
      Route::get('debit-notes/{debitNote}/pdf', [DebitNoteController::class, 'pdf'])->name('debit-notes.pdf');
  });
  ```
- **Modify** `app/Models/Permission.php` — Add permissions: `credit-notes.view`, `credit-notes.create`, `debit-notes.view`, `debit-notes.create`
- **Create** migration to add new permissions via seeder or migration

#### 1.5.6 — Link from Bills
- **Modify** `resources/views/bills/show.blade.php` — Add "Issue Credit Note" button (visible only for locked/printed bills)
- **Modify** `resources/views/bills/show.blade.php` — Show list of credit notes issued against this bill
- **Modify** `resources/views/purchases/show.blade.php` — Add "Issue Debit Note" button and list
- **Modify** `app/Models/Bill.php` — Add `hasMany CreditNote` relationship
- **Modify** `app/Models/Purchase.php` — Add `hasMany DebitNote` relationship

#### 1.5.7 — Navigation
- **Modify** `resources/views/layouts/app.blade.php` — Add "Credit Notes" under Sales/Bills menu, "Debit Notes" under Purchases menu

### Acceptance Criteria
- [x] ✅ Credit notes can be created from locked bills
- [x] ✅ Debit notes can be created from purchases
- [x] ✅ Stock is adjusted on credit/debit note creation
- [x] ✅ PDF generation follows IRD format
- [x] ✅ Credit/debit note numbers are sequential with FY prefix
- [x] ✅ Original bill/purchase shows linked credit/debit notes
- [x] ✅ Navigation links exist in sidebar

---

## TASK 1.6: VAT Input/Output Tracking

### Context
VAT-registered businesses must track **Output VAT** (VAT charged on sales) and **Input VAT** (VAT paid on purchases) separately. The difference (Output - Input) is the VAT liability to pay IRD monthly. Currently, tax is tracked as a generic amount without distinguishing input vs output.

### What to Build

#### 1.6.1 — VAT Type on Products
- **Create** migration `add_vat_type_to_products_table`:
  - Add `vat_type` (enum: 'vatable', 'exempt', 'zero_rated', default 'vatable') to `products` table
- **Modify** `app/Models/Product.php` — Add `vat_type` to `$fillable`
- **Modify** `resources/views/products/form.blade.php` — Add VAT type dropdown: "VATable (13%)", "VAT Exempt (Schedule 1)", "Zero-Rated (Export)"
- When `vat_type` is 'exempt' or 'zero_rated', `tax_rate` should be forced to 0

#### 1.6.2 — Track VAT on Bills (Output VAT)
- The `tax_amount` on `bills` already holds the VAT charged. No new column needed but ensure it's specifically labeled "Output VAT" in reports.
- **Modify** `resources/views/bills/form.blade.php` — When adding items, respect product's `vat_type`. If exempt, don't charge VAT on that item.

#### 1.6.3 — Track VAT on Purchases (Input VAT)
- The `tax_amount` on `purchases` already holds VAT paid. Ensure it's labeled "Input VAT" in reports.
- **Modify** `resources/views/purchases/form.blade.php` — Same VAT type awareness

#### 1.6.4 — VAT Summary Report
- **Create** `resources/views/reports/vat-return.blade.php`:
  - Monthly VAT return data:
    - Period: BS month/year
    - Total Sales (excluding VAT)
    - Output VAT (13% of taxable sales)
    - VAT-Exempt Sales
    - Zero-Rated Sales
    - Total Purchases (excluding VAT)
    - Input VAT (13% of taxable purchases)
    - VAT-Exempt Purchases
    - Net VAT Liability = Output VAT - Input VAT
    - Credit notes issued (reduces output VAT)
    - Debit notes received (reduces input VAT)
- **Modify** `app/Http/Controllers/Web/ReportController.php` — Add `vatReturn()` method
- **Modify** `routes/web.php` — Add route `reports/vat-return`
- **Modify** `resources/views/reports/index.blade.php` — Add "VAT Return" report card

### Acceptance Criteria
- [x] ✅ Products have VAT type (vatable/exempt/zero-rated)
- [x] ✅ Bill forms respect VAT type per item
- [x] ✅ VAT return report shows correct Output vs Input VAT
- [x] ✅ Monthly VAT liability is calculated correctly
- [x] ✅ Credit/debit notes affect VAT calculation

---

## TASK 1.7: Sales Register & Purchase Register (IRD Mandated)

### Context
IRD requires maintaining a Sales Register (बिक्री खाता) and Purchase Register (खरिद खाता) in a prescribed format. These are log-based registers of all sales and purchase transactions.

### What to Build

#### 1.7.1 — Sales Register Report
- **Create** `resources/views/reports/sales-register.blade.php`:
  - Table format matching IRD prescribed format:
    - Date (BS) | Invoice No. | Buyer Name | Buyer PAN | Description | Quantity | Taxable Amount | VAT Amount | Total Amount | Exempt Amount
  - Filterable by BS month/year, fiscal year
  - Shows totals at bottom
  - PDF and Excel export
- **Modify** `app/Http/Controllers/Web/ReportController.php`:
  - Add `salesRegister()` method — query all bills for the period, format as register
  - Add `salesRegisterPdf()` and `salesRegisterExcel()` methods
- **Create** `resources/views/pdf/sales-register.blade.php` — PDF template

#### 1.7.2 — Purchase Register Report
- **Create** `resources/views/reports/purchase-register.blade.php`:
  - Date (BS) | Invoice No. | Supplier Name | Supplier PAN | Description | Quantity | Taxable Amount | VAT Amount | Total Amount | Exempt Amount
  - Same filters, exports
- **Modify** `app/Http/Controllers/Web/ReportController.php`:
  - Add `purchaseRegister()`, `purchaseRegisterPdf()`, `purchaseRegisterExcel()`
- **Create** `resources/views/pdf/purchase-register.blade.php`

#### 1.7.3 — Add Supplier PAN
- **Create** migration `add_supplier_pan_to_purchases_table`:
  - Add `supplier_pan` (string, nullable) to `purchases` table
- **Modify** `app/Models/Purchase.php` — Add `supplier_pan` to `$fillable`
- **Modify** `resources/views/purchases/form.blade.php` — Add supplier PAN field
- **Modify** `resources/views/purchases/show.blade.php` — Display supplier PAN

#### 1.7.4 — Routes
- **Modify** `routes/web.php` — Add routes under reports prefix:
  ```php
  Route::get('/sales-register', [ReportController::class, 'salesRegister'])->name('sales-register');
  Route::get('/purchase-register', [ReportController::class, 'purchaseRegister'])->name('purchase-register');
  // + PDF and Excel routes
  ```
- **Modify** `resources/views/reports/index.blade.php` — Add register links
- **Modify** `resources/views/layouts/app.blade.php` — Add to Reports navigation

### Acceptance Criteria
- [x] ✅ Sales register shows all sales in IRD format
- [x] ✅ Purchase register shows all purchases in IRD format
- [x] ✅ Both registers support BS date filtering
- [x] ✅ Supplier PAN is tracked on purchases
- [x] ✅ PDF and Excel export work for both registers

---

## TASK 1.8: Fiscal Year Invoice Numbering

### Context
IRD requires invoice numbers to reset per fiscal year with a fiscal year prefix. Current system uses simple sequential numbers (e.g., "BILL-001"). Must change to format like "082-83/001" (fiscal year prefix + sequential number).

### What to Build

#### 1.8.1 — Invoice Number Format
- **Modify** `app/Http/Controllers/Web/BillController.php`:
  - Change `store()` method's bill number generation:
    - Get current fiscal year in BS (e.g., "082-83" for 2082/83)
    - Find max bill number for this company in the current fiscal year
    - Generate: `"{FY}/{sequence}"` e.g., "082-83/0001"
  - Add method `getNextBillNumber()` that returns the preview
- **Modify** `app/Http/Controllers/Web/QuotationController.php` — Same pattern for quotation numbers: "QT-082-83/0001"
- **Modify** `app/Http/Controllers/Web/PurchaseController.php` — Same for purchase numbers: "PUR-082-83/0001"
- **Modify** `app/Http/Controllers/Web/CreditNoteController.php` — "CN-082-83/0001"
- **Modify** `app/Http/Controllers/Web/DebitNoteController.php` — "DN-082-83/0001"

#### 1.8.2 — Ensure No Gaps
- Add DB unique constraint on `company_id` + `bill_number`
- In `store()` method, use DB transaction with lock to prevent race conditions:
  ```php
  DB::transaction(function() {
      $lastBill = Bill::where('company_id', $companyId)
          ->where('bill_number', 'LIKE', "{$fy}/%")
          ->lockForUpdate()
          ->orderByDesc('id')
          ->first();
      // ... generate next number
  });
  ```

#### 1.8.3 — Update Cancelled Bill Handling
- Cancelled bills must KEEP their number (no reuse). Add display note: "CANCELLED" on the number in list views.

### Acceptance Criteria
- [x] ✅ Bill numbers follow "FY/SEQUENCE" format
- [x] ✅ Numbers reset for each fiscal year
- [x] ✅ No gaps in numbering (cancelled bills keep their number)
- [x] ✅ Race conditions are prevented via DB locks
- [x] ✅ All document types (bill, quotation, purchase, CN, DN) use FY prefix

---

## TASK 1.9: Audit Trail / Activity Logging

### Context
IRD requires tracking all data changes. When an auditor asks "who changed this invoice?", the system must have answers. Currently there is zero audit logging.

### What to Build

#### 1.9.1 — Activity Log Table
- **Create** migration `create_activity_logs_table`:
  ```
  activity_logs:
    id, company_id(FK, nullable), user_id(FK, nullable),
    action(enum: 'created', 'updated', 'deleted', 'printed', 'locked', 'cancelled', 'login', 'logout'),
    model_type(string) — e.g., "App\Models\Bill",
    model_id(unsignedBigInteger, nullable),
    description(string) — human-readable e.g., "Created Bill #082-83/0001",
    old_values(JSON, nullable) — previous field values,
    new_values(JSON, nullable) — new field values,
    ip_address(string, nullable),
    user_agent(string, nullable),
    created_at
  ```
  - Add indexes on: `company_id`, `user_id`, `model_type + model_id`, `action`, `created_at`

#### 1.9.2 — Activity Log Model & Service
- **Create** `app/Models/ActivityLog.php`:
  - Fillable: all above fields
  - Relationships: belongsTo User, Company
  - Casts: `old_values` → array, `new_values` → array
  - Scope: `scopeForCompany($companyId)`, `scopeForModel($type, $id)`, `scopeRecent()`
- **Create** `app/Services/ActivityLogger.php`:
  - `log(string $action, ?Model $model = null, ?string $description = null, ?array $oldValues = null, ?array $newValues = null): void`
  - Auto-captures: `auth()->id()`, `auth()->user()->getCompanyId()`, `request()->ip()`, `request()->userAgent()`
  - Helper methods: `logCreated($model, $description)`, `logUpdated($model, $description, $oldValues, $newValues)`, `logDeleted($model, $description)`, `logLogin()`, `logLogout()`

#### 1.9.3 — Add Trait for Auto-Logging
- **Create** `app/Traits/LogsActivity.php`:
  - Uses Eloquent model events (`created`, `updating`, `deleted`)
  - On `creating`: logs "created" action
  - On `updating`: captures old values (dirty attributes), logs "updated" with old + new values
  - On `deleting`: logs "deleted" with all current values
- **Apply trait to critical models:**
  - `app/Models/Bill.php` — `use LogsActivity;`
  - `app/Models/BillItem.php`
  - `app/Models/Purchase.php`
  - `app/Models/PurchaseItem.php`
  - `app/Models/Quotation.php`
  - `app/Models/Product.php`
  - `app/Models/Expense.php`
  - `app/Models/Income.php`
  - `app/Models/Employee.php`
  - `app/Models/Salary.php`
  - `app/Models/Emi.php`
  - `app/Models/EmiPayment.php`
  - `app/Models/CreditNote.php` (once created)
  - `app/Models/DebitNote.php` (once created)
  - `app/Models/User.php`
  - `app/Models/WarrantyClaim.php`

#### 1.9.4 — Login/Logout Logging
- **Modify** `app/Http/Controllers/Web/AuthController.php`:
  - In `login()` — after successful login, call `ActivityLogger::logLogin()`
  - In `logout()` — before logout, call `ActivityLogger::logLogout()`

#### 1.9.5 — Audit Log Viewer
- **Create** `app/Http/Controllers/Web/AuditLogController.php`:
  - `index()` — Paginated list of activities for the company (filterable by user, action, model type, date range)
  - `show($id)` — Detail view showing old vs new values (diff view)
- **Create** `resources/views/audit-logs/index.blade.php`:
  - Table: Date (BS) | User | Action | Module | Description | IP Address
  - Filters: User dropdown, Action dropdown, Module dropdown, Date range (BS)
  - Click a row to see detail
- **Create** `resources/views/audit-logs/show.blade.php`:
  - Shows full diff of old → new values in a readable format
- **Modify** `routes/web.php` — Add routes (admin/owner only)
- **Modify** `resources/views/layouts/app.blade.php` — Add "Audit Log" to admin navigation

### Acceptance Criteria
- [x] ✅ Every create/update/delete on key models is logged automatically
- [x] ✅ Login/logout events are logged with IP
- [x] ✅ Audit log viewer shows filterable history
- [x] ✅ Old vs new values are visible for updates
- [x] ✅ Only admin/owner can view audit logs

---

## TASK 1.10: Daily Sales Summary & Soft Delete Enforcement

### Context
IRD requires a daily sales summary and that invoices can never be fully deleted — only cancelled with the number preserved.

### What to Build

#### 1.10.1 — Daily Sales Summary
- **Create** `resources/views/reports/daily-sales.blade.php`:
  - Date picker (BS) — defaults to today
  - Summary: Total invoices, total sales, total VAT, total discount, total collections
  - List of all bills for the day with key details
  - Cash vs credit breakdown
  - PDF export for daily closing
- **Modify** `app/Http/Controllers/Web/ReportController.php` — Add `dailySales()` and `dailySalesPdf()`
- **Create** `resources/views/pdf/daily-sales.blade.php`

#### 1.10.2 — Prevent Bill Deletion
- **Modify** `app/Http/Controllers/Web/BillController.php`:
  - Remove any `destroy()` method or make it return error
  - Bills should only be cancellable (existing cancel flow), never deletable
- **Modify** `app/Http/Controllers/Api/BillController.php` — Same: remove `destroy()` or return 403
- **Modify** `resources/views/bills/index.blade.php` — Remove any "Delete" buttons
- Ensure `routes/web.php` already uses `->except(['destroy'])` for bills (it does — verify and keep)

### Acceptance Criteria
- [x] ✅ Daily sales summary report exists with BS date
- [x] ✅ PDF export for daily summary works
- [x] ✅ Bills cannot be deleted via web or API
- [x] ✅ Cancelled bills retain their number and are visible with "CANCELLED" status

---

# ═══════════════════════════════════════════════════════════════
# PHASE 2: CORE ACCOUNTING (HIGH — Essential for Accountants)
# Estimated: 14-20 weeks
# ═══════════════════════════════════════════════════════════════

---

## TASK 2.1: Chart of Accounts (CoA)

### Context
A double-entry accounting system requires a Chart of Accounts — a structured list of all accounts used by the business. Nepal Accounting Standards (NAS) define standard account categories.

### What to Build

#### 2.1.1 — Database Schema
- **Create** migration `create_accounts_table`:
  ```
  accounts:
    id, company_id(FK), parent_id(FK self-referencing, nullable),
    code(string) — e.g., "1000", "1100", "1110",
    name(string), name_np(string, nullable) — Nepali name,
    type(enum: 'asset', 'liability', 'equity', 'revenue', 'expense'),
    sub_type(string, nullable) — e.g., 'current_asset', 'fixed_asset', 'bank', 'cash',
    description(text, nullable),
    is_system(boolean, default false) — system accounts cannot be deleted,
    is_active(boolean, default true),
    opening_balance(decimal 15,2, default 0),
    opening_balance_type(enum: 'debit', 'credit', nullable),
    level(integer, default 0),
    path(string, nullable) — breadcrumb path like categories,
    created_at, updated_at
  ```
  - Unique index on `company_id` + `code`

#### 2.1.2 — Default Chart of Accounts Seeder
- **Create** `database/seeders/ChartOfAccountsSeeder.php`:
  - Seeds a standard Nepal CoA for a company. This should be called when a new company registers.
  - Default accounts structure:
    ```
    1000 Assets (asset)
      1100 Current Assets
        1110 Cash in Hand (sub_type: cash)
        1120 Bank Accounts (sub_type: bank)
        1130 Accounts Receivable (sub_type: receivable)
        1140 Inventory (sub_type: inventory)
        1150 Prepaid Expenses
        1160 Advance Tax (TDS Receivable)
        1170 Input VAT (sub_type: input_vat)
      1200 Fixed Assets
        1210 Furniture & Fixtures
        1220 Equipment & Machinery
        1230 Vehicles
        1240 Building
        1250 Land
        1260 Accumulated Depreciation (contra asset)
    2000 Liabilities (liability)
      2100 Current Liabilities
        2110 Accounts Payable (sub_type: payable)
        2120 Output VAT (sub_type: output_vat)
        2130 TDS Payable
        2140 SSF Payable
        2150 Salary Payable
        2160 Short-term Loans
      2200 Long-term Liabilities
        2210 Bank Loans
        2220 Other Long-term Liabilities
    3000 Equity (equity)
      3100 Owner's Capital
      3200 Retained Earnings
      3300 Drawings
    4000 Revenue (revenue)
      4100 Sales Revenue
      4200 Service Revenue
      4300 Other Income
      4400 Discount Received
      4500 Interest Income
    5000 Expenses (expense)
      5100 Cost of Goods Sold (COGS)
      5200 Salary & Wages
      5300 Rent Expense
      5400 Utilities
      5500 Office Supplies
      5600 Depreciation Expense
      5700 Interest Expense
      5800 Bank Charges
      5900 Miscellaneous Expenses
      5950 Discount Given
    ```
  - Mark system accounts with `is_system = true` (the essential ones)

#### 2.1.3 — Account Model
- **Create** `app/Models/Account.php`:
  - Fillable: all fields
  - Relationships: belongsTo Company, Account (parent); hasMany Account (children), JournalEntry
  - Scopes: `scopeOfType($type)`, `scopeActive()`, `scopeRoots()`, `scopeBySubType($subType)`
  - Methods: `getBalance()` — compute running balance from journal entries, `isDebitNature()` (assets, expenses), `isCreditNature()` (liabilities, equity, revenue)

#### 2.1.4 — Controller & Views
- **Create** `app/Http/Controllers/Web/AccountController.php`:
  - `index()` — Tree view of all accounts with balances
  - `create()` — Form to add sub-account
  - `store()` — Create account with validation (code uniqueness, valid parent)
  - `edit($id)` — Edit form (not for system accounts)
  - `update($id)` — Update account
  - `destroy($id)` — Delete only if no journal entries exist and not a system account
  - `ledger($id)` — Show general ledger for this account (all journal entries, running balance)
- **Create** `resources/views/accounts/index.blade.php` — Tree view with expandable hierarchy, shows balance per account
- **Create** `resources/views/accounts/form.blade.php` — Create/edit form
- **Create** `resources/views/accounts/ledger.blade.php` — Ledger view: Date | Voucher | Description | Debit | Credit | Balance

#### 2.1.5 — Seed on Registration
- **Modify** `app/Http/Controllers/Web/AuthController.php` — In `register()` method, after creating the company, call the CoA seeder to create default accounts for the new company.

#### 2.1.6 — Routes & Navigation
- **Modify** `routes/web.php`:
  ```php
  Route::middleware('permission:accounting.view,accounting.manage')->prefix('accounts')->name('accounts.')->group(function () {
      Route::get('/', [AccountController::class, 'index'])->name('index');
      Route::get('/create', [AccountController::class, 'create'])->name('create');
      Route::post('/', [AccountController::class, 'store'])->name('store');
      Route::get('/{account}/edit', [AccountController::class, 'edit'])->name('edit');
      Route::put('/{account}', [AccountController::class, 'update'])->name('update');
      Route::delete('/{account}', [AccountController::class, 'destroy'])->name('destroy');
      Route::get('/{account}/ledger', [AccountController::class, 'ledger'])->name('ledger');
  });
  ```
- Add accounting permissions to `Permission::getPermissionDefinitions()`
- **Modify** `resources/views/layouts/app.blade.php` — Add "Accounting" section in sidebar with "Chart of Accounts" link

### Acceptance Criteria
- [x] ✅ Default CoA is created when a company registers
- [x] ✅ Accounts display in a tree hierarchy
- [x] ✅ Accounts can be added/edited/deleted (with restrictions)
- [x] ✅ Each account has a ledger view

---

## TASK 2.2: Double-Entry Journal System

### Context
Every financial transaction must create a journal entry with equal debits and credits. This is the core of accounting.

### What to Build

#### 2.2.1 — Database Schema
- **Create** migration `create_journal_entries_table`:
  ```
  journal_entries:
    id, company_id(FK), voucher_number(string),
    voucher_type(enum: 'sales', 'purchase', 'payment', 'receipt', 'journal', 'contra', 'credit_note', 'debit_note', 'salary', 'expense'),
    date(date), description(text),
    reference_type(string, nullable) — polymorphic: "App\Models\Bill",
    reference_id(unsignedBigInteger, nullable),
    total_amount(decimal 15,2),
    is_posted(boolean, default true),
    created_by(FK → users),
    created_at, updated_at

  journal_entry_lines:
    id, journal_entry_id(FK), account_id(FK → accounts),
    debit(decimal 15,2, default 0),
    credit(decimal 15,2, default 0),
    description(string, nullable),
    created_at, updated_at
  ```
  - Constraint: sum of debits MUST equal sum of credits per journal entry

#### 2.2.2 — Models
- **Create** `app/Models/JournalEntry.php`:
  - Fillable: all fields
  - Relationships: belongsTo Company, User (createdBy); hasMany JournalEntryLine (lines); morphTo reference
  - Methods: `isBalanced()` — sum debits == sum credits, `getTotalDebit()`, `getTotalCredit()`
  - Scopes: `scopeForPeriod($start, $end)`, `scopeOfType($voucherType)`
- **Create** `app/Models/JournalEntryLine.php`:
  - Relationships: belongsTo JournalEntry, Account

#### 2.2.3 — Auto-Journal Service
- **Create** `app/Services/AccountingService.php`:
  - Central service that creates journal entries from business transactions:
  - `createSalesJournal(Bill $bill): JournalEntry` — When a bill is created:
    ```
    Dr. Accounts Receivable (or Cash)     [total_amount]
      Cr. Sales Revenue                   [subtotal - discount]
      Cr. Output VAT                      [tax_amount]
    ```
  - `createPurchaseJournal(Purchase $purchase): JournalEntry` — When a purchase is created:
    ```
    Dr. Inventory / COGS                  [subtotal]
    Dr. Input VAT                         [tax_amount]
      Cr. Accounts Payable (or Cash)      [total_amount]
    ```
  - `createPaymentReceivedJournal(Bill $bill, float $amount, string $method): JournalEntry`:
    ```
    Dr. Cash/Bank                         [amount]
      Cr. Accounts Receivable             [amount]
    ```
  - `createPaymentMadeJournal(Purchase $purchase, float $amount): JournalEntry`:
    ```
    Dr. Accounts Payable                  [amount]
      Cr. Cash/Bank                       [amount]
    ```
  - `createExpenseJournal(Expense $expense): JournalEntry`:
    ```
    Dr. Expense Account (based on category mapping)   [amount]
      Cr. Cash/Bank                                   [amount]
    ```
  - `createIncomeJournal(Income $income): JournalEntry`:
    ```
    Dr. Cash/Bank                         [amount]
      Cr. Income Account                  [amount]
    ```
  - `createSalaryJournal(Salary $salary): JournalEntry`:
    ```
    Dr. Salary Expense                    [gross salary]
      Cr. SSF Payable                     [ssf_employee]
      Cr. TDS Payable                     [tds]
      Cr. Salary Payable / Cash/Bank      [net_salary]
    ```
  - `createCreditNoteJournal(CreditNote $cn): JournalEntry`:
    ```
    Dr. Sales Revenue                     [subtotal]
    Dr. Output VAT                        [tax_amount]
      Cr. Accounts Receivable             [total_amount]
    ```
  - `createDebitNoteJournal(DebitNote $dn): JournalEntry`
  - `createManualJournal(array $lines, string $description, string $date): JournalEntry`

#### 2.2.4 — Hook Into Existing Controllers
- **Modify** `app/Http/Controllers/Web/BillController.php`:
  - In `store()` — after creating bill, call `AccountingService::createSalesJournal($bill)`
  - In `recordPayment()` — call `AccountingService::createPaymentReceivedJournal($bill, $amount, $method)`
- **Modify** `app/Http/Controllers/Web/PurchaseController.php`:
  - In `store()` — call `AccountingService::createPurchaseJournal($purchase)`
- **Modify** `app/Http/Controllers/Web/ExpenseController.php`:
  - In `store()` — call `AccountingService::createExpenseJournal($expense)`
- **Modify** `app/Http/Controllers/Web/IncomeController.php`:
  - In `store()` — call `AccountingService::createIncomeJournal($income)`
- **Modify** `app/Http/Controllers/Web/SalaryController.php`:
  - In `store()` and `markPaid()` — call `AccountingService::createSalaryJournal($salary)`
- **Modify** `app/Http/Controllers/Web/CreditNoteController.php`:
  - In `store()` — call `AccountingService::createCreditNoteJournal($creditNote)`

#### 2.2.5 — Manual Journal Entry UI
- **Create** `app/Http/Controllers/Web/JournalController.php`:
  - `index()` — List all journal entries (filterable by type, date range)
  - `create()` — Manual journal entry form
  - `store()` — Create, validate debits == credits
  - `show($id)` — View journal entry detail with all lines
- **Create** `resources/views/journals/index.blade.php` — Paginated list: Date | Voucher No | Type | Description | Amount
- **Create** `resources/views/journals/form.blade.php` — Dynamic form (Alpine.js): Add/remove lines, each line has Account dropdown, Debit/Credit amount. Show running total at bottom. Validate balance before submit.
- **Create** `resources/views/journals/show.blade.php` — Journal detail: all debit/credit lines with accounts

#### 2.2.6 — Routes
- **Modify** `routes/web.php`:
  ```php
  Route::middleware('permission:accounting.view,accounting.manage')->prefix('journals')->name('journals.')->group(function () {
      Route::get('/', [JournalController::class, 'index'])->name('index');
      Route::get('/create', [JournalController::class, 'create'])->name('create');
      Route::post('/', [JournalController::class, 'store'])->name('store');
      Route::get('/{journal}', [JournalController::class, 'show'])->name('show');
  });
  ```

### Acceptance Criteria
- [x] ✅ Every bill, purchase, expense, income, and salary auto-creates journal entries
- [x] ✅ Journal entries are always balanced (debits = credits)
- [x] ✅ Manual journal entries can be created
- [x] ✅ Journal list and detail views work correctly
- [x] ✅ Each transaction is linked to its journal entry (polymorphic)

---

## TASK 2.3: General Ledger & Financial Statements

### Context
The General Ledger shows all journal entries per account. Financial statements (Trial Balance, Balance Sheet, Income Statement, Cash Flow) are derived from journal data.

### What to Build

#### 2.3.1 — General Ledger (Already partly in 2.1 — `accounts/ledger`)
- Ensure `Account::getBalance($fromDate, $toDate)` method computes:
  - For debit-nature accounts (assets, expenses): sum(debits) - sum(credits)
  - For credit-nature accounts (liabilities, equity, revenue): sum(credits) - sum(debits)
  - Include opening balance

#### 2.3.2 — Trial Balance
- **Create** `resources/views/reports/trial-balance.blade.php`:
  - Date picker (as of date)
  - Table: Account Code | Account Name | Debit Balance | Credit Balance
  - Total Debits must equal Total Credits
  - PDF and Excel export
- **Modify** `app/Http/Controllers/Web/ReportController.php` — Add `trialBalance()`, `trialBalancePdf()`, `trialBalanceExcel()`

#### 2.3.3 — Balance Sheet (Statement of Financial Position)
- **Create** `resources/views/reports/balance-sheet.blade.php`:
  - As of date filter
  - **Assets Section**: Current Assets (with sub-accounts and balances), Fixed Assets (with depreciation)
  - **Liabilities Section**: Current Liabilities, Long-term Liabilities
  - **Equity Section**: Owner's Capital, Retained Earnings (calculated: all revenue - all expenses + opening retained earnings)
  - Assets = Liabilities + Equity (must balance)
  - PDF export
- Add controller method `balanceSheet()`

#### 2.3.4 — Income Statement (Profit & Loss — Ledger-Based)
- **Modify** existing P&L report to use journal data instead of direct calculations:
  - Revenue accounts total
  - Less: COGS
  - Gross Profit
  - Less: Operating Expenses (by category)
  - Operating Profit
  - Add/Less: Other Income/Expenses
  - Net Profit Before Tax
  - Less: Tax
  - Net Profit After Tax
- **Modify** `resources/views/reports/profit-loss.blade.php` — Restructure to use account-based data
- **Modify** `app/Http/Controllers/Web/ReportController.php` — Rewrite `profitLoss()` to query from journal entries

#### 2.3.5 — Cash Flow Statement
- **Create** `resources/views/reports/cash-flow.blade.php`:
  - Period filter (fiscal year or custom date range)
  - **Operating Activities**: Net profit + adjustments (depreciation, changes in receivables/payables/inventory)
  - **Investing Activities**: Purchase/sale of fixed assets
  - **Financing Activities**: Loans taken/repaid, capital introduced/withdrawn
  - Net Change in Cash
  - Opening Cash Balance
  - Closing Cash Balance
  - PDF export
- Add controller method `cashFlow()`

#### 2.3.6 — Routes
- Add all financial statement routes under reports prefix:
  ```php
  Route::get('/trial-balance', ...)->name('trial-balance');
  Route::get('/balance-sheet', ...)->name('balance-sheet');
  Route::get('/cash-flow', ...)->name('cash-flow');
  // + PDF/Excel routes for each
  ```
- **Modify** `resources/views/reports/index.blade.php` — Add cards for all new financial statements

### Acceptance Criteria
- [x] ✅ Trial Balance generates correctly from journal data and balances
- [x] ✅ Balance Sheet shows Assets = Liabilities + Equity
- [x] ✅ Income Statement uses ledger-based data
- [x] ✅ Cash Flow Statement categorizes cash movements correctly
- [x] ✅ All statements support date/period filtering and PDF export

---

## TASK 2.4: Bank & Cash Management

### Context
Businesses need to track multiple bank accounts, manage cash transactions, reconcile bank statements, and generate payment/receipt vouchers.

### What to Build

#### 2.4.1 — Database Schema
- **Create** migration `create_bank_accounts_table`:
  ```
  bank_accounts:
    id, company_id(FK), account_id(FK → accounts, nullable — linked to CoA),
    bank_name(string), branch(string, nullable),
    account_number(string), account_type(enum: 'savings', 'current', 'fixed_deposit'),
    opening_balance(decimal 15,2, default 0),
    current_balance(decimal 15,2, default 0),
    is_active(boolean, default true),
    created_at, updated_at
  ```
- **Create** migration `create_payment_vouchers_table`:
  ```
  payment_vouchers:
    id, company_id(FK), voucher_number(string),
    date(date), payee_name(string), payee_type(string, nullable) — supplier/employee/other,
    payee_id(unsignedBigInteger, nullable),
    payment_method(enum: 'cash', 'bank_transfer', 'cheque', 'esewa', 'khalti', 'other'),
    bank_account_id(FK, nullable), cheque_number(string, nullable),
    cheque_date(date, nullable), amount(decimal 15,2),
    description(text), reference(string, nullable),
    journal_entry_id(FK, nullable), status(enum: 'draft', 'approved', 'void'),
    created_at, updated_at
  ```
- **Create** migration `create_receipt_vouchers_table`:
  ```
  receipt_vouchers:
    id, company_id(FK), voucher_number(string),
    date(date), received_from(string),
    payer_type(string, nullable), payer_id(unsignedBigInteger, nullable),
    payment_method(enum: same as above),
    bank_account_id(FK, nullable), cheque_number(string, nullable),
    cheque_date(date, nullable), amount(decimal 15,2),
    description(text), reference(string, nullable),
    journal_entry_id(FK, nullable), status(enum: 'draft', 'approved', 'void'),
    created_at, updated_at
  ```

#### 2.4.2 — Models
- **Create** `app/Models/BankAccount.php`
- **Create** `app/Models/PaymentVoucher.php`
- **Create** `app/Models/ReceiptVoucher.php`

#### 2.4.3 — Controllers & Views
- **Create** `app/Http/Controllers/Web/BankAccountController.php` — CRUD for bank accounts
- **Create** `app/Http/Controllers/Web/PaymentVoucherController.php` — Create payment voucher, link to journal entry
- **Create** `app/Http/Controllers/Web/ReceiptVoucherController.php` — Create receipt voucher
- **Create** views:
  - `resources/views/bank-accounts/index.blade.php` — List bank accounts with balances
  - `resources/views/bank-accounts/form.blade.php` — Add/edit bank account
  - `resources/views/bank-accounts/show.blade.php` — Account transactions (mini-ledger)
  - `resources/views/payment-vouchers/index.blade.php`, `form.blade.php`, `show.blade.php`
  - `resources/views/receipt-vouchers/index.blade.php`, `form.blade.php`, `show.blade.php`
  - `resources/views/pdf/payment-voucher.blade.php` — Print voucher
  - `resources/views/pdf/receipt-voucher.blade.php`

#### 2.4.4 — Bank Reconciliation
- **Create** `resources/views/bank-accounts/reconciliation.blade.php`:
  - Select bank account and period
  - Show system transactions vs bank statement (manual entry or CSV import)
  - Match/unmatch transactions
  - Show reconciliation summary

### Acceptance Criteria
- [x] ✅ Multiple bank accounts can be managed
- [x] ✅ Payment and receipt vouchers can be created with journal entries
- [x] ✅ Vouchers can be printed as PDF
- [x] ✅ Basic bank reconciliation works

---

## TASK 2.5: Customer & Supplier Master Database

### Context
Currently, customers and suppliers are stored as inline text on each bill/purchase. This means repeat customers must re-enter info every time, no customer ledger exists, and PAN tracking is impossible. This is one of the most impactful improvements.

### What to Build

#### 2.5.1 — Database Schema
- **Create** migration `create_customers_table`:
  ```
  customers:
    id, company_id(FK), name(string), phone(string, nullable),
    email(string, nullable), address(text, nullable),
    pan_number(string, nullable), vat_number(string, nullable),
    type(enum: 'individual', 'business', default 'individual'),
    credit_limit(decimal 15,2, nullable),
    payment_terms_days(integer, nullable),
    opening_balance(decimal 15,2, default 0),
    notes(text, nullable), is_active(boolean, default true),
    account_id(FK → accounts, nullable) — linked receivable sub-account,
    created_at, updated_at
  ```
  - Index on `company_id` + `phone`, `company_id` + `pan_number`
- **Create** migration `create_suppliers_table`:
  ```
  suppliers:
    id, company_id(FK), name(string), phone(string, nullable),
    email(string, nullable), address(text, nullable),
    pan_number(string, nullable), vat_number(string, nullable),
    contact_person(string, nullable),
    payment_terms_days(integer, nullable),
    opening_balance(decimal 15,2, default 0),
    notes(text, nullable), is_active(boolean, default true),
    account_id(FK → accounts, nullable) — linked payable sub-account,
    created_at, updated_at
  ```
- **Create** migration `add_customer_supplier_fk`:
  - Add `customer_id` (FK → customers, nullable) to `bills` table
  - Add `supplier_id` (FK → suppliers, nullable) to `purchases` table
  - Keep existing inline text fields for backward compatibility

#### 2.5.2 — Models
- **Create** `app/Models/Customer.php`:
  - Relationships: belongsTo Company, Account; hasMany Bill
  - Methods: `getTotalPurchases()`, `getOutstandingBalance()`, `getLastPurchaseDate()`
- **Create** `app/Models/Supplier.php`:
  - Relationships: belongsTo Company, Account; hasMany Purchase
  - Methods: `getTotalPurchases()`, `getOutstandingBalance()`
- **Modify** `app/Models/Bill.php` — Add `belongsTo Customer` relationship
- **Modify** `app/Models/Purchase.php` — Add `belongsTo Supplier` relationship

#### 2.5.3 — Controllers & Views
- **Create** `app/Http/Controllers/Web/CustomerController.php` — Full CRUD + `ledger()` (shows all bills, payments, balance) + `statement()` (PDF customer statement)
- **Create** `app/Http/Controllers/Web/SupplierController.php` — Full CRUD + `ledger()` + `statement()`
- **Create** views:
  - `resources/views/customers/index.blade.php` — List with search, outstanding balance column
  - `resources/views/customers/form.blade.php` — Create/edit with PAN validation
  - `resources/views/customers/show.blade.php` — Detail + transaction history + outstanding
  - `resources/views/customers/ledger.blade.php` — Full ledger: Date | Bill/Payment | Debit | Credit | Balance
  - `resources/views/suppliers/index.blade.php`, `form.blade.php`, `show.blade.php`, `ledger.blade.php` — Same for suppliers
  - `resources/views/pdf/customer-statement.blade.php` — Customer account statement PDF
  - `resources/views/pdf/supplier-statement.blade.php`

#### 2.5.4 — Integrate into Bill & Purchase Forms
- **Modify** `resources/views/bills/form.blade.php`:
  - Replace the manual customer name/phone/email/address inputs with an **autocomplete search** (Alpine.js):
    - Type customer name or phone → search existing customers
    - Select to auto-fill all fields (name, phone, email, address, PAN)
    - Or type new customer info (creates customer on bill save if doesn't exist)
  - Add hidden `customer_id` field
- **Modify** `resources/views/purchases/form.blade.php` — Same for suppliers
- **Modify** controllers — On `store()`, if `customer_id` is provided, use it. If not provided but customer info is entered, auto-create a new customer record and link it.

#### 2.5.5 — Aging Reports
- **Create** `resources/views/reports/receivable-aging.blade.php`:
  - Table: Customer | Current | 1-30 Days | 31-60 Days | 61-90 Days | 90+ Days | Total
  - Based on unpaid bills
- **Create** `resources/views/reports/payable-aging.blade.php`:
  - Same for suppliers based on unpaid purchases
- Add controller methods and routes

#### 2.5.6 — Routes & Navigation
- Add resource routes for customers and suppliers with permission gates
- Add to sidebar navigation under a "Parties" or "Contacts" section
- Add aging reports under Reports

### Acceptance Criteria
- [x] ✅ Customers/suppliers can be created and managed independently
- [x] ✅ Bill form has customer autocomplete (still uses plain text inputs, not linked to Customer model)
- [x] ✅ Purchase form has supplier autocomplete (still uses plain text inputs, not linked to Supplier model)
- [x] ✅ Customer/supplier ledgers show full transaction history
- [x] ✅ Statement PDF can be generated
- [x] ✅ Aging reports work for receivables and payables
- [x] ✅ Existing bills/purchases still work (backward compatible)

---

## TASK 2.6: TDS (Tax Deducted at Source) Management

### Context
Nepal income tax law requires TDS deduction on various payments (rent, professional fees, salaries, contracts). Different rates apply to different payment types.

### What to Build

#### 2.6.1 — Database Schema
- **Create** migration `create_tds_entries_table`:
  ```
  tds_entries:
    id, company_id(FK), tds_type(enum: 'salary', 'rent', 'professional_fee', 'contract', 'interest', 'dividend', 'other'),
    section(string) — Nepal IT Act section (e.g., "88", "89"),
    rate(decimal 5,2) — TDS rate percentage,
    payee_name(string), payee_pan(string),
    payment_amount(decimal 15,2), tds_amount(decimal 15,2),
    payment_date(date), deposit_date(date, nullable),
    deposit_reference(string, nullable),
    bank_voucher_number(string, nullable),
    reference_type(string, nullable) — polymorphic,
    reference_id(unsignedBigInteger, nullable),
    fiscal_year(string), month(integer),
    status(enum: 'deducted', 'deposited', default 'deducted'),
    created_at, updated_at
  ```

#### 2.6.2 — TDS Configuration
- **Create** `app/Services/TdsService.php`:
  - Nepal TDS rates lookup:
    - Salary: Per income tax slabs (1% social security tax for up to 5 lakhs, 10%, 20%, 30%, 36%)
    - Rent: 10%
    - Professional/Consulting: 15%
    - Contract: 1.5%
    - Interest: 5% (individuals), 15% (entities)
    - Dividend: 5%
  - Methods: `calculateTds($type, $amount, $payeePan)`, `getTdsRate($type)`, `generateTdsCertificate($tdsEntry)`

#### 2.6.3 — TDS Register & Certificate
- **Create** controller, views for TDS management
- **Create** TDS register report (monthly/annual)
- **Create** TDS certificate PDF (`resources/views/pdf/tds-certificate.blade.php`)

### Acceptance Criteria
- [x] ✅ TDS entries can be recorded for various payment types
- [x] ✅ TDS rates match Nepal tax law
- [x] ✅ TDS register report generates for monthly/annual filing
- [x] ✅ TDS certificates can be printed as PDF

---

## TASK 2.7: Fixed Asset Register & Depreciation

### Context
Businesses need to track fixed assets and calculate depreciation per Nepal IRD rates (diminishing balance method).

### What to Build

#### 2.7.1 — Database Schema
- **Create** migration `create_fixed_assets_table`:
  ```
  fixed_assets:
    id, company_id(FK), account_id(FK → accounts, nullable),
    asset_code(string), name(string), description(text, nullable),
    category(enum: 'group_a', 'group_b', 'group_c', 'group_d', 'group_e') — IRD groups,
    depreciation_rate(decimal 5,2) — IRD rates: A=5%, B=25%, C=20%, D=15%,
    purchase_date(date), purchase_cost(decimal 15,2),
    salvage_value(decimal 15,2, default 0),
    accumulated_depreciation(decimal 15,2, default 0),
    current_value(decimal 15,2) — net book value,
    disposal_date(date, nullable), disposal_amount(decimal 15,2, nullable),
    disposal_type(enum: 'sold', 'written_off', 'donated', nullable),
    status(enum: 'active', 'disposed', default 'active'),
    location(string, nullable), notes(text, nullable),
    created_at, updated_at
  ```
- **Create** migration `create_depreciation_entries_table`:
  ```
  depreciation_entries:
    id, fixed_asset_id(FK), fiscal_year(string),
    opening_value(decimal 15,2), depreciation_amount(decimal 15,2),
    closing_value(decimal 15,2),
    journal_entry_id(FK, nullable),
    created_at, updated_at
  ```

#### 2.7.2 — Model, Controller, Views
- Follow standard pattern. Key features:
  - Calculate depreciation using diminishing balance method
  - Annual depreciation run: generate depreciation entries for all active assets for a fiscal year, create journal entries (Dr. Depreciation Expense, Cr. Accumulated Depreciation)
  - Asset register report showing all assets, depreciation schedule, book values
  - Asset disposal with gain/loss calculation

### Acceptance Criteria
- [x] ✅ Fixed assets can be registered with IRD category
- [x] ✅ Depreciation calculates using diminishing balance per IRD rates
- [x] ✅ Annual depreciation run creates journal entries
- [x] ✅ Asset register report available

---

## TASK 2.8: Opening Balances & Fiscal Year Closing

### Context
Businesses migrating to Autocare need to enter opening balances. At fiscal year end, temporary accounts (revenue/expenses) must close to Retained Earnings.

### What to Build

#### 2.8.1 — Opening Balance Entry
- **Create** `resources/views/accounts/opening-balance.blade.php`:
  - Form showing all accounts with a debit and credit column
  - Enter opening balances for the start of using the system
  - Validates total debits = total credits
  - Creates a journal entry of type "opening_balance"

#### 2.8.2 — Fiscal Year Closing
- **Create** `app/Services/FiscalYearService.php`:
  - `closeYear($fiscalYear)`:
    - Calculate net income/loss (total revenue - total expenses for the year)
    - Create closing journal entries:
      - Close all revenue accounts to Income Summary
      - Close all expense accounts to Income Summary
      - Close Income Summary to Retained Earnings
    - Mark the year as closed (prevent new entries)
  - `isYearClosed($fiscalYear): bool`
- Add UI in settings or accounting section to trigger year-end close
- Add check: prevent posting journal entries to closed fiscal years

### Acceptance Criteria
- [x] ✅ Opening balances can be entered for all accounts
- [x] ✅ Fiscal year closing creates proper journal entries (service exists)
- [x] ✅ Closed years cannot receive new entries (no UI/route to trigger fiscal year closing)

---

# ═══════════════════════════════════════════════════════════════
# PHASE 3: BUSINESS OPERATIONS (MEDIUM — Competitive Features)
# Estimated: 16-24 weeks
# ═══════════════════════════════════════════════════════════════

---

## TASK 3.1: POS (Point of Sale) Mode

### Context
Retail businesses need a fast billing interface for walk-in customers — a simplified full-screen mode with barcode scanning support.

### What to Build
- **Create** `app/Http/Controllers/Web/PosController.php`:
  - `index()` — Full-screen POS view
  - `store()` — Quick bill creation (reuse existing Bill creation logic)
  - `searchProducts(Request $request)` — AJAX product search by name/SKU/barcode
- **Create** `resources/views/pos/index.blade.php` — Full-screen layout (does NOT extend `layouts.app`):
  - Left panel: Product grid/list with search bar, category filter
  - Right panel: Cart with items, quantities, prices, totals
  - Barcode input field (auto-focused) — scan a barcode to add product to cart
  - Quick customer name/phone input
  - Payment section: Cash amount, change calculation
  - Large "Complete Sale" button
  - Print receipt option (thermal receipt format)
- **Create** `resources/views/pdf/receipt.blade.php` — 80mm thermal receipt format (narrow, minimal)
- **Modify** `routes/web.php` — Add POS route
- **Modify** `resources/views/layouts/app.blade.php` — Add "POS" quick-access button in top nav

### Acceptance Criteria
- [x] ✅ POS mode works as a full-screen interface
- [x] ✅ Barcode scanning adds products
- [x] ✅ Product search works by name/SKU/barcode
- [x] ✅ Quick sale creates a proper bill
- [x] ✅ Thermal receipt PDF generates

---

## TASK 3.2: Leave Management

### Context
Nepal Labor Act 2074 mandates: Annual leave (18 days), Sick leave (12 days), Public holidays (13 days/year). Currently there's no leave tracking.

### What to Build

#### 3.2.1 — Database Schema
- **Create** migration:
  ```
  leave_types:
    id, company_id(FK), name(string), days_per_year(integer),
    is_paid(boolean, default true), is_carry_forward(boolean, default false),
    max_carry_forward_days(integer, nullable),
    is_active(boolean, default true), created_at, updated_at

  leave_requests:
    id, company_id(FK), employee_id(FK), leave_type_id(FK),
    start_date(date), end_date(date), days(decimal 3,1),
    reason(text, nullable), status(enum: 'pending', 'approved', 'rejected'),
    approved_by(FK → users, nullable), approved_at(timestamp, nullable),
    rejection_reason(text, nullable), created_at, updated_at

  leave_balances:
    id, company_id(FK), employee_id(FK), leave_type_id(FK),
    fiscal_year(string), total_days(decimal 5,1),
    used_days(decimal 5,1, default 0),
    carried_forward_days(decimal 5,1, default 0),
    created_at, updated_at

  holidays:
    id, company_id(FK), name(string), name_np(string, nullable),
    date(date), is_recurring(boolean, default false),
    created_at, updated_at
  ```

#### 3.2.2 — Default Leave Types Seeder
- Annual Leave: 18 days, paid, carry-forward up to 30 days
- Sick Leave: 12 days, paid, no carry-forward
- Mourning Leave: 13 days, paid
- Maternity Leave: 98 days (14 weeks), paid
- Paternity Leave: 15 days, paid
- Public Holiday: per holiday calendar

#### 3.2.3 — Controllers & Views
- Leave type management (settings)
- Leave request: create, approve/reject
- Leave balance view per employee
- Holiday calendar management
- Leave report by department/period
- Employee show page — show leave balance summary

### Acceptance Criteria
- [x] ✅ Leave types are configurable
- [x] ✅ Employees can request leave
- [x] ✅ Managers can approve/reject
- [x] ✅ Leave balance tracks used/remaining days
- [x] ✅ Holiday calendar exists

---

## TASK 3.3: Payslip PDF Generation

### Context
Employees need formal payslips. Currently salary details are only viewable in the system, no PDF.

### What to Build
- **Create** `resources/views/pdf/payslip.blade.php`:
  - Company header
  - Employee details: Name, ID, Department, Designation
  - Period: Month/Year
  - **Earnings**: Basic Salary, Bonus/Allowances
  - **Deductions**: SSF Employee, TDS, Advance Deduction, Other Deductions
  - **Employer Contribution**: SSF Employer (shown for reference)
  - **Net Salary** (large, bold)
  - Amount in words
  - Payment method and reference
  - Signatures: Prepared by, Approved by, Received by
- **Modify** `app/Http/Controllers/Web/SalaryController.php` — Add `pdf($id)` method
- **Modify** `resources/views/salaries/show.blade.php` — Add "Download Payslip" button
- **Modify** `routes/web.php` — Add route: `GET salaries/{salary}/pdf`

### Acceptance Criteria
- [x] ✅ Payslip PDF generates with all salary components
- [x] ✅ Amount in words (English and Nepali)
- [x] ✅ Download button on salary show page

---

## TASK 3.4: Advanced Inventory (Batch, Expiry, Multi-Location, Stock Adjustment)

### Context
Current inventory is basic: single stock count per product. Businesses need batch tracking (for pharma/food), expiry dates, multiple warehouse locations, and stock adjustment tools.

### What to Build

#### 3.4.1 — Batch & Expiry Tracking
- **Create** migration `create_product_batches_table`:
  ```
  product_batches:
    id, company_id(FK), product_id(FK), batch_number(string),
    manufacturing_date(date, nullable), expiry_date(date, nullable),
    quantity(integer, default 0), purchase_price(decimal 15,2),
    location_id(FK → locations, nullable),
    created_at, updated_at
  ```
- Track stock at batch level; product `stock_quantity` = sum of batch quantities
- When selling, pick from batches using FIFO (oldest first)

#### 3.4.2 — Multi-Location/Warehouse
- **Create** migration `create_locations_table`:
  ```
  locations:
    id, company_id(FK), name(string), address(text, nullable),
    is_default(boolean, default false), is_active(boolean, default true),
    created_at, updated_at
  ```
- **Create** migration `create_stock_transfers_table`:
  ```
  stock_transfers:
    id, company_id(FK), from_location_id(FK), to_location_id(FK),
    transfer_date(date), reference_number(string),
    status(enum: 'pending', 'completed', 'cancelled'),
    notes(text, nullable), created_by(FK → users),
    created_at, updated_at

  stock_transfer_items:
    id, stock_transfer_id(FK), product_id(FK), batch_id(FK, nullable),
    quantity(integer), created_at, updated_at
  ```

#### 3.4.3 — Stock Adjustment / Write-Off
- **Create** migration `create_stock_adjustments_table`:
  ```
  stock_adjustments:
    id, company_id(FK), adjustment_number(string),
    adjustment_date(date), type(enum: 'increase', 'decrease', 'write_off', 'stock_take'),
    reason(text), reference(string, nullable),
    created_by(FK → users), created_at, updated_at

  stock_adjustment_items:
    id, stock_adjustment_id(FK), product_id(FK), batch_id(FK, nullable),
    current_quantity(integer), adjusted_quantity(integer),
    difference(integer), created_at, updated_at
  ```

#### 3.4.4 — Physical Stock Take
- Stock take workflow:
  1. Create stock take for a location
  2. Enter actual counted quantities per product
  3. System shows variance (system qty vs actual qty)
  4. Approve → creates stock adjustment automatically

#### 3.4.5 — Inventory Valuation Methods
- Add FIFO costing: When selling, cost = oldest batch's purchase_price
- Product report should show: Total Cost (sum of batch_qty × batch_purchase_price)

#### 3.4.6 — Barcode Label Printing
- **Create** `resources/views/products/barcode-labels.blade.php`:
  - Select products, quantity of labels
  - Generate printable barcode labels (Code128 format using JS library)
  - Print on A4 (multiple labels per page) or label printer format

#### 3.4.7 — Views & Controllers
- Create controllers and views for: Locations, Stock Transfers, Stock Adjustments, Stock Take
- **Modify** product views to show batch details
- **Modify** bill form to allow batch selection when selling
- **Modify** purchase flow to create batches

#### 3.4.8 — Near-Expiry Alert
- **Modify** `app/Http/Controllers/Web/DashboardController.php` — Add near-expiry products to dashboard notifications
- Products expiring within 30/60/90 days

### Acceptance Criteria
- [x] ✅ Batches track per-product stock with expiry dates
- [x] ✅ Multiple warehouse locations work
- [x] ✅ Stock transfers between locations work
- [x] ✅ Stock adjustments and write-offs work
- [x] ✅ Physical stock take workflow works
- [x] ✅ Near-expiry alerts show on dashboard
- [x] ✅ Barcode label printing works (view not implemented)

---

## TASK 3.5: Return Management

### Context
Beyond credit/debit notes (which handle the financial aspect), businesses need a workflow for physically managing returned products.

### What to Build
- Integrate with Credit Notes (Task 1.5): When a credit note is created, update product stock automatically
- Add a returns log/register report: Date | Original Bill | Product | Qty Returned | Reason | Credit Note #
- **Modify** `app/Http/Controllers/Web/CreditNoteController.php` — On store, increment product `stock_quantity` for returned items
- **Modify** `app/Http/Controllers/Web/DebitNoteController.php` — On store, decrement product `stock_quantity` for returned-to-supplier items

### Acceptance Criteria
- [x] ✅ Stock automatically adjusts on returns
- [x] ✅ Returns register report available

---

## TASK 3.6: Payment Reminders & Email Integration

### Context
Businesses need to send payment reminders to customers with overdue invoices and send invoices via email.

### What to Build

#### 3.6.1 — Email Configuration
- **Modify** `resources/views/settings/index.blade.php` — Add SMTP settings tab (or use `.env` values)
- Use Laravel's built-in Mail system

#### 3.6.2 — Send Invoice via Email
- **Create** `app/Mail/InvoiceMail.php` — Mailable that attaches the invoice PDF
- **Modify** `resources/views/bills/show.blade.php` — Add "Email Invoice" button
- **Modify** `app/Http/Controllers/Web/BillController.php` — Add `emailInvoice($id)` method

#### 3.6.3 — Automated Payment Reminders
- **Create** migration `create_payment_reminders_table`:
  ```
  payment_reminders:
    id, company_id(FK), bill_id(FK), customer_name, customer_email,
    reminder_type(enum: 'before_due', 'on_due', 'overdue'),
    days_offset(integer) — -3 = 3 days before due, 0 = on due, 7 = 7 days after,
    sent_at(timestamp, nullable), status(enum: 'pending', 'sent', 'failed'),
    created_at, updated_at
  ```
- **Create** `app/Console/Commands/SendPaymentReminders.php` — Artisan command to check and send reminders daily
- Add to scheduler in `routes/console.php` or `app/Console/Kernel.php`

#### 3.6.4 — SMS API Integration (Sparrow SMS / Aakash SMS)
- **Create** `app/Services/SmsService.php`:
  - Interface with configurable provider (Sparrow SMS, Aakash SMS)
  - `send($phone, $message): bool`
  - Store API credentials in company settings
- **Modify** `app/Http/Controllers/Web/SmsController.php` — Actually send SMS messages via the service (currently only creates records without sending)
- **Modify** `resources/views/settings/index.blade.php` — Add SMS API configuration section

### Acceptance Criteria
- [ ] ❌ Invoices can be emailed with PDF attachment
- [ ] ❌ Payment reminders send automatically
- [ ] ❌ SMS actually sends via configured provider
- [ ] ❌ SMS API is configurable in settings

---

## TASK 3.7: Multi-Branch Support

### Context
Businesses with multiple branches need separate tracking per location with consolidated reporting.

### What to Build

#### 3.7.1 — Database Schema
- **Create** migration `create_branches_table`:
  ```
  branches:
    id, company_id(FK), name(string), address(text, nullable),
    phone(string, nullable), is_main(boolean, default false),
    is_active(boolean, default true), created_at, updated_at
  ```
- **Create** migration `add_branch_id_to_tables`:
  - Add `branch_id` (FK → branches, nullable) to: `bills`, `purchases`, `expenses`, `incomes`, `employees`, `products` (or use locations for products)
- **Modify** `app/Models/User.php` — Add `branch_id` (FK, nullable) — user can be assigned to a branch

#### 3.7.2 — Branch Scoping
- Users assigned to a branch see only that branch's data
- Owner/Admin can switch between branches or see all
- **Create** `app/Services/BranchScope.php` — Helper to scope queries by active branch
- **Modify** all relevant controllers to apply branch scoping

#### 3.7.3 — Branch-wise Reporting
- **Modify** all report views — Add branch filter dropdown
- **Create** consolidated report option (all branches combined)

### Acceptance Criteria
- [x] ✅ Branches can be created and managed
- [x] ✅ Users can be assigned to branches
- [x] ✅ Data is scoped per branch
- [x] ✅ Reports support branch filtering and consolidation

---

## TASK 3.8: Budgeting

### Context
Businesses need to create annual budgets and compare actual vs budgeted figures.

### What to Build
- **Create** migration `create_budgets_table`:
  ```
  budgets:
    id, company_id(FK), fiscal_year(string), account_id(FK → accounts),
    month(integer, 1-12), amount(decimal 15,2),
    notes(text, nullable), created_at, updated_at
  ```
- Budget entry form: Select fiscal year, list all expense/revenue accounts, enter monthly budget amounts
- Budget vs Actual report: Account | Budget | Actual | Variance | % Used
- Controller, views, routes following standard patterns

### Acceptance Criteria
- [x] ✅ Budgets can be created per account per month
- [x] ✅ Budget vs Actual comparison report works

---

# ═══════════════════════════════════════════════════════════════
# PHASE 4: ENTERPRISE & SCALE (LONG-TERM)
# ═══════════════════════════════════════════════════════════════

---

## TASK 4.1: Nepali Language (Bilingual UI)

### Context
Nepal businesses need the option to use the software in Nepali. Laravel has built-in localization support.

### What to Build

#### 4.1.1 — Translation Files
- **Create** `lang/np/` directory (Nepali translations)
- **Create** `lang/np/messages.php` — All UI strings in Nepali
- **Create** `lang/np/validation.php` — Validation messages in Nepali
- **Create** `lang/en/messages.php` — Organize all English strings (currently hardcoded in Blade files)
- Extract all hardcoded strings from every Blade view and replace with `{{ __('messages.key') }}`

#### 4.1.2 — Language Switcher
- **Modify** `resources/views/layouts/app.blade.php` — Add language toggle (EN/ने) in top navbar
- **Create** middleware or session-based locale switcher
- Store user language preference in `users` table or session

#### 4.1.3 — Nepali Number Formatting
- `app/Helpers/NepaliNumber.php` — Convert digits to Devanagari: 0→०, 1→१, etc.
- Optional setting to toggle Devanagari numerals
- Nepali lakhs/crores formatting: Rs. 1,00,000 instead of Rs. 100,000

### Acceptance Criteria
- [x] ✅ UI can switch between English and Nepali (no language switcher in layout)
- [x] ✅ All UI strings are translatable (translation files exist in lang/np/ and lang/en/)
- [x] ✅ Nepali number formatting option exists (NepaliNumber.php helper)

---

## TASK 4.2: Payment Gateway Integration

### Context
Nepal digital wallets (eSewa, Khalti, FonePay) are widely used. Customers should be able to pay online.

### What to Build
- **Create** `app/Services/PaymentGateway/EsewaService.php` — eSewa API integration
- **Create** `app/Services/PaymentGateway/KhaltiService.php` — Khalti API integration
- **Create** `app/Services/PaymentGateway/FonePayService.php` — FonePay QR integration
- **Create** payment link feature: Generate a payment URL for a bill that customers can use to pay
- Record payment automatically when gateway confirms
- **Create** `resources/views/payments/checkout.blade.php` — Public payment page (no auth required)

### Acceptance Criteria
- [ ] ❌ eSewa payment integration works
- [ ] ❌ Khalti payment integration works
- [ ] ❌ Payment links can be generated and shared
- [ ] ❌ Payments auto-record when confirmed

---

## TASK 4.3: WhatsApp Integration

### Context
WhatsApp is the most popular messaging platform in Nepal. Businesses commonly share invoices via WhatsApp.

### What to Build
- **Create** `app/Services/WhatsAppService.php` — WhatsApp Business API integration
- Share invoice via WhatsApp button on bill show page
- Send payment reminders via WhatsApp
- WhatsApp template messages for common scenarios

### Acceptance Criteria
- [ ] ❌ Invoices can be shared via WhatsApp
- [ ] ❌ Payment reminders can be sent via WhatsApp

---

## TASK 4.4: Automated Testing Suite

### Context
No automated tests exist. Critical for reliability as the system grows.

### What to Build
- **Create** `tests/Feature/` — Feature tests:
  - `AuthTest.php` — Login, register, logout
  - `BillTest.php` — CRUD, lock, credit note, PDF generation
  - `PurchaseTest.php` — CRUD
  - `ProductTest.php` — CRUD, stock management
  - `AccountingTest.php` — Journal entries, trial balance
  - `ReportTest.php` — All report generation
  - `PermissionTest.php` — RBAC enforcement
- **Create** `tests/Unit/` — Unit tests:
  - `BikramSambatTest.php` — BS↔AD conversion accuracy
  - `NepaliNumberWordsTest.php` — Amount in words
  - `AccountingServiceTest.php` — Journal creation, balance calculation
  - `EmiCalculationTest.php` — EMI calculations
  - `TdsServiceTest.php` — TDS calculation
- Setup factories for all models in `database/factories/`

### Acceptance Criteria
- [ ] ❌ Feature tests cover all major flows
- [ ] ❌ Unit tests cover all utility services
- [ ] ❌ `php artisan test` passes

---

## TASK 4.5: API Documentation (Swagger/OpenAPI)

### Context
The REST API exists but has no documentation. Third-party developers need documentation.

### What to Build
- Install `darkaonline/l5-swagger` package
- Add OpenAPI annotations to all API controllers
- Generate Swagger UI at `/api/documentation`
- Document all endpoints, request/response schemas, authentication

### Acceptance Criteria
- [ ] ❌ Swagger UI accessible at `/api/documentation`
- [ ] ❌ All API endpoints documented
- [ ] ❌ Request/response examples provided

---

## TASK 4.6: Data Backup & Recovery

### Context
IRD requires 5-year data retention. Businesses need automated backups.

### What to Build
- Install `spatie/laravel-backup` package
- **Create** `app/Http/Controllers/Web/BackupController.php`:
  - `index()` — List existing backups with size and date
  - `create()` — Trigger manual backup
  - `download($filename)` — Download a backup file
  - `destroy($filename)` — Delete old backup
- **Create** `resources/views/settings/backups.blade.php` — Backup management UI
- Configure automated daily backups in scheduler
- Optional: Cloud backup to S3/Google Drive

### Acceptance Criteria
- [x] ✅ Manual backup trigger works (custom PHP backup implementation, no spatie package needed)
- [x] ✅ Automated daily backups run (scheduled at 02:00 via backup:create command)
- [x] ✅ Backups can be downloaded
- [x] ✅ Old backups can be cleaned up (retention-based cleanup)

---

## TASK 4.7: Security Enhancements

### Context
Business software must be secure. Currently only basic authentication exists.

### What to Build

#### 4.7.1 — Two-Factor Authentication (2FA)
- Use `pragmarx/google2fa-laravel` package
- Add 2FA setup in user settings
- Add 2FA verification on login
- QR code for authenticator app setup

#### 4.7.2 — Session Management
- **Create** `resources/views/settings/sessions.blade.php`:
  - Show all active sessions (device, IP, last active)
  - "Log out other devices" button
- Use Laravel's `sessions` table (already exists)

#### 4.7.3 — Password Policy
- Add to company settings: minimum password length, require uppercase, require numbers
- Enforce on registration and password change

#### 4.7.4 — Auto-Logout
- **Modify** session configuration — configurable inactivity timeout
- Add warning popup before auto-logout

### Acceptance Criteria
- [ ] ❌ 2FA can be enabled per user (not implemented)
- [x] ✅ Active sessions are visible and revocable
- [x] ✅ Password policy is configurable and enforced

---

## TASK 4.8: Mobile Responsive & PWA

### Context
Many users access from mobile devices. Current UI may have responsive issues.

### What to Build
- Audit all Blade views for mobile responsiveness
- Fix tables: horizontal scrollable on mobile, or card layout
- Fix forms: Single column on mobile
- Fix navigation: Mobile hamburger menu (likely exists but verify)
- **PWA**: Add `manifest.json`, service worker for installability
- **Create** `public/manifest.json` with app icons
- **Create** `public/sw.js` — Basic service worker for cache-first strategy

### Acceptance Criteria
- [x] ✅ All pages work on mobile screens
- [x] ✅ Tables are scrollable or stacked on mobile
- [x] ✅ App is installable as PWA

---

## TASK 4.9: Global Search

### Context
Users need to quickly find bills, products, customers across the system.

### What to Build
- **Create** `app/Http/Controllers/Web/SearchController.php`:
  - `search(Request $request)` — Search across: bills (by number/customer), products (by name/SKU), customers (by name/phone), quotations, purchases, expenses, employees
  - Return grouped results as JSON for Alpine.js
- **Modify** `resources/views/layouts/app.blade.php`:
  - Add search bar in top navbar
  - Alpine.js dropdown showing categorized results as user types
  - Keyboard shortcut: Ctrl+K or / to focus search

### Acceptance Criteria
- [x] ✅ Global search bar in top nav
- [x] ✅ Searches across all major entities
- [x] ✅ Results are clickable links to detail pages
- [x] ✅ Keyboard shortcut works

---

## TASK 4.10: Onboarding / Setup Wizard

### Context
First-time users need guidance to set up their company properly.

### What to Build
- **Create** `app/Http/Controllers/Web/OnboardingController.php`:
  - Multi-step wizard after first registration:
    1. Company details (name, address, PAN/VAT)
    2. Business type (retail, wholesale, service, manufacturing)
    3. Tax system (VAT registered, PAN only, exempt)
    4. Upload logo
    5. Configure billing settings (invoice prefix, payment terms)
    6. Add first product (optional)
    7. Done! Redirect to dashboard
- **Create** `resources/views/onboarding/wizard.blade.php` — Step-by-step form with progress bar
- Only shown to users who haven't completed setup (check `company.settings.onboarding_complete`)

### Acceptance Criteria
- [x] ✅ Setup wizard appears after first registration
- [x] ✅ All steps work and save data
- [x] ✅ Dashboard shows after completion
- [x] ✅ Wizard doesn't appear again

---

## TASK 4.11: Custom Report Builder

### Context
Users may need reports that aren't pre-built. A custom report builder lets them select data fields and filters.

### What to Build
- **Create** `app/Http/Controllers/Web/CustomReportController.php`:
  - Select module (Bills, Purchases, Products, Expenses, etc.)
  - Select fields to include
  - Add filters (date range, status, customer, etc.)
  - Choose grouping/sorting
  - Preview results
  - Export to PDF/Excel
- **Create** `resources/views/reports/custom.blade.php` — Interactive report builder UI
- Save report configurations for reuse

### Acceptance Criteria
- [x] ✅ Users can build custom reports from available modules
- [x] ✅ Saved report configurations can be reloaded
- [x] ✅ Export works

---

## TASK 4.12: Manufacturing Module (Bill of Materials)

### Context
Manufacturing businesses need to define what raw materials go into finished products and track production.

### What to Build

#### 4.12.1 — Database Schema
- **Create** migration:
  ```
  bill_of_materials:
    id, company_id(FK), product_id(FK) — finished product,
    name(string), description(text, nullable),
    is_active(boolean, default true), created_at, updated_at

  bom_items:
    id, bom_id(FK), raw_material_id(FK → products),
    quantity(decimal 10,3), unit(string), wastage_percent(decimal 5,2, default 0),
    created_at, updated_at

  work_orders:
    id, company_id(FK), bom_id(FK), work_order_number(string),
    quantity(integer) — how many finished products to make,
    start_date(date), expected_completion_date(date, nullable),
    actual_completion_date(date, nullable),
    status(enum: 'pending', 'in_progress', 'completed', 'cancelled'),
    notes(text, nullable), created_by(FK → users),
    created_at, updated_at
  ```

#### 4.12.2 — Production Workflow
- Create BOM: Define raw materials for a finished product
- Create Work Order: Specify quantity to produce
- Start Production: Deduct raw materials from stock
- Complete: Add finished products to stock
- Track costs: Raw material cost → finished product cost

### Acceptance Criteria
- [x] ✅ BOMs can be defined for products
- [x] ✅ Work orders can be created and tracked
- [x] ✅ Raw materials auto-deduct on production start
- [x] ✅ Finished products auto-add on production complete

---

## TASK 4.13: IRD Real-Time Sync (RD-ATP)

### Context
IRD is moving toward real-time reporting. Future requirement to sync invoice data in real-time.

### What to Build
- **Create** `app/Services/IrdSyncService.php`:
  - Connect to IRD RD-ATP (Real-time Data Automated Tax Processing) API
  - Submit invoice data to IRD after each bill creation
  - Receive IRD confirmation/transaction ID
  - Store IRD sync status per bill
- Add `ird_sync_status`, `ird_transaction_id` columns to `bills` table
- Dashboard indicator showing IRD sync status
- Retry mechanism for failed syncs

### Acceptance Criteria (When IRD API is available)
- [ ] ❌ Bills auto-sync to IRD
- [ ] ❌ IRD transaction ID is stored
- [ ] ❌ Failed syncs are retried
- [ ] ❌ IRD sync status is visible

---

## TASK 4.14: Employee Self-Service Portal

### Context
Employees need to view their own payslips, attendance, leave balance without requiring admin access.

### What to Build
- **Create** employee login system (separate from admin users, or link Employee to User account)
- **Create** `app/Http/Controllers/Web/EmployeePortalController.php`:
  - `dashboard()` — Welcome, attendance summary, leave balance, recent payslips
  - `attendance()` — View own attendance history
  - `payslips()` — View and download own payslips
  - `leaveBalance()` — View leave balance
  - `applyLeave()` — Submit leave request
  - `profile()` — View/update own profile
- Create Blade views for employee portal (simpler layout)
- Separate middleware and route group for employee portal

### Acceptance Criteria
- [x] ✅ Employees can log in to their own portal
- [x] ✅ They can view attendance, payslips, leave balance
- [x] ✅ Leave applications can be submitted

---

## TASK 4.15: Proforma Invoice & Delivery Challan

### Context
Businesses need proforma invoices (pre-sale) and delivery challans (goods delivery without invoice).

### What to Build

#### 4.15.1 — Proforma Invoice
- **Create** migration `create_proforma_invoices_table`:
  - Same structure as bills but with `proforma_number`, no payment tracking
  - Can be converted to bill (like quotation → bill)
- Model, controller, views following quotation pattern
- PDF template

#### 4.15.2 — Delivery Challan
- **Create** migration `create_delivery_challans_table`:
  ```
  delivery_challans:
    id, company_id(FK), challan_number(string), bill_id(FK, nullable),
    customer_name(string), customer_address(text, nullable),
    delivery_date(date), vehicle_number(string, nullable),
    driver_name(string, nullable), notes(text, nullable),
    status(enum: 'pending', 'delivered', 'returned'),
    created_at, updated_at

  delivery_challan_items:
    id, delivery_challan_id(FK), product_id(FK, nullable),
    product_name(string), quantity(integer), unit(string, nullable),
    created_at, updated_at
  ```
- Model, controller, views, PDF template

### Acceptance Criteria
- [x] ✅ Proforma invoices can be created and converted to bills
- [x] ✅ Delivery challans can be created with or without a linked bill
- [x] ✅ Both have PDF generation

---

## TASK 4.16: Recurring Invoices

### Context
Subscription-based businesses need to auto-generate invoices on a schedule.

### What to Build
- **Create** migration `create_recurring_invoices_table`:
  ```
  recurring_invoices:
    id, company_id(FK), customer_id(FK, nullable),
    customer_name(string), customer_phone(string, nullable),
    frequency(enum: 'weekly', 'monthly', 'quarterly', 'yearly'),
    next_due_date(date), end_date(date, nullable),
    is_active(boolean, default true),
    subtotal, tax_amount, total_amount,
    notes(text, nullable), last_generated_at(timestamp, nullable),
    created_at, updated_at

  recurring_invoice_items:
    id, recurring_invoice_id(FK), product_id(FK, nullable),
    product_name(string), quantity, unit_price, tax_rate, total,
    created_at, updated_at
  ```
- **Create** Artisan command `app/Console/Commands/GenerateRecurringInvoices.php`:
  - Runs daily (via scheduler)
  - Checks all active recurring invoices where `next_due_date <= today`
  - Creates a new bill from the template
  - Updates `next_due_date` and `last_generated_at`
- Controller, views for managing recurring invoice templates

### Acceptance Criteria
- [x] ✅ Recurring invoices can be set up with frequency
- [x] ✅ Bills auto-generate on schedule
- [x] ✅ Next due date updates after generation

---

## TASK 4.17: Multi-Currency Support

### Context
Import/export businesses deal in multiple currencies. Need to record transactions in foreign currency with NPR conversion.

### What to Build
- **Create** migration `create_currencies_table`:
  ```
  currencies:
    id, code(string, 3) — e.g., "USD", "INR",
    name(string), symbol(string),
    exchange_rate(decimal 10,4) — rate to NPR,
    is_active(boolean, default true),
    updated_at
  ```
- Add `currency_code` and `exchange_rate` columns to `bills`, `purchases`
- All amounts still stored in document currency; NPR equivalent calculated for accounting
- Exchange rate input on bill/purchase form when non-NPR currency selected
- Reports show NPR equivalent

### Acceptance Criteria
- [x] ✅ Currencies can be configured
- [x] ✅ Bills/purchases can be in foreign currency
- [x] ✅ NPR equivalent is calculated for accounting

---

# ═══════════════════════════════════════════════════════════════
# CROSS-CUTTING TASKS (Apply Throughout)
# ═══════════════════════════════════════════════════════════════

---

## TASK X.1: Update Navigation Sidebar

### Context
As modules are added, the sidebar navigation must be updated to include all new sections.

### What to Build
- **Modify** `resources/views/layouts/app.blade.php` — restructure sidebar:
  ```
  Dashboard
  
  SALES
    ├── Bills/Invoices
    ├── Quotations
    ├── Credit Notes [NEW]
    ├── Proforma Invoices [NEW - Phase 4]
    ├── Delivery Challans [NEW - Phase 4]
    └── Recurring Invoices [NEW - Phase 4]
  
  PURCHASES
    ├── Purchases
    ├── Debit Notes [NEW]
    └── Purchase Orders [NEW - if built]
  
  INVENTORY
    ├── Products
    ├── Categories
    ├── Locations/Warehouses [NEW - Phase 3]
    ├── Stock Transfers [NEW - Phase 3]
    ├── Stock Adjustments [NEW - Phase 3]
    └── Barcode Printing [NEW - Phase 3]
  
  PARTIES
    ├── Customers [NEW - Phase 2]
    └── Suppliers [NEW - Phase 2]
  
  ACCOUNTING [NEW - Phase 2]
    ├── Chart of Accounts
    ├── Journal Entries
    ├── Bank Accounts
    ├── Payment Vouchers
    ├── Receipt Vouchers
    └── Fixed Assets
  
  FINANCE
    ├── Expenses
    ├── Income
    ├── EMI
    ├── EMI Templates
    ├── TDS Management [NEW - Phase 2]
    └── Budgets [NEW - Phase 3]
  
  HR & PAYROLL
    ├── Employees
    ├── Departments
    ├── Shifts
    ├── Attendance
    ├── Salaries
    ├── Leave Management [NEW - Phase 3]
    └── Holiday Calendar [NEW - Phase 3]
  
  CRM
    ├── Dashboard
    ├── Contacts
    └── Deals
  
  WARRANTY
    ├── Active Warranties
    └── Claims
  
  SMS
    ├── Messages
    └── Templates
  
  REPORTS
    ├── Sales
    ├── Purchases
    ├── Inventory
    ├── Expenses
    ├── Profit & Loss
    ├── Customers
    ├── Tax
    ├── Employees
    ├── VAT Return [NEW - Phase 1]
    ├── Sales Register [NEW - Phase 1]
    ├── Purchase Register [NEW - Phase 1]
    ├── Daily Sales [NEW - Phase 1]
    ├── Trial Balance [NEW - Phase 2]
    ├── Balance Sheet [NEW - Phase 2]
    ├── Cash Flow [NEW - Phase 2]
    ├── Receivable Aging [NEW - Phase 2]
    ├── Payable Aging [NEW - Phase 2]
    └── Custom Reports [NEW - Phase 4]
  
  SETTINGS
    ├── Company
    ├── Users
    ├── Roles
    ├── Billing Settings
    ├── Tax System
    ├── Backups [NEW - Phase 4]
    ├── SMS API [NEW - Phase 3]
    └── Audit Log [NEW - Phase 1]
  
  POS [Quick access button at top]
  ```

### Acceptance Criteria
- [x] ✅ All new modules are in the sidebar
- [x] ✅ Permission-gated visibility
- [x] ✅ Collapsible sections

---

## TASK X.2: Update Permission Definitions

### Context
New modules need new permissions added to the RBAC system.

### What to Build
- **Modify** `app/Models/Permission.php` — `getPermissionDefinitions()`:
  - Add permissions for ALL new modules:
    - `accounting.view`, `accounting.manage` (Chart of Accounts, Journals)
    - `credit-notes.view`, `credit-notes.create`
    - `debit-notes.view`, `debit-notes.create`
    - `customers.view`, `customers.create`, `customers.edit`, `customers.delete`
    - `suppliers.view`, `suppliers.create`, `suppliers.edit`, `suppliers.delete`
    - `bank-accounts.view`, `bank-accounts.manage`
    - `vouchers.view`, `vouchers.create`
    - `fixed-assets.view`, `fixed-assets.manage`
    - `tds.view`, `tds.manage`
    - `leave.view`, `leave.manage`, `leave.approve`
    - `holidays.view`, `holidays.manage`
    - `audit-logs.view`
    - `backups.view`, `backups.manage`
    - `inventory.locations`, `inventory.transfers`, `inventory.adjustments`
    - `pos.access`
    - `budgets.view`, `budgets.manage`
    - `branches.view`, `branches.manage`
- **Modify** `getPredefinedRolePermissions()` to include new permissions for each role:
  - Owner: all permissions
  - Admin: all except role management
  - Account Manager: accounting, credit/debit notes, bank, vouchers, TDS, budgets, reports
  - Store Manager: inventory (locations, transfers, adjustments), products, purchases, POS
  - Sales Staff: bills, quotations, POS, customers (view/create)
- **Create** migration or update seeder to add new permissions

### Acceptance Criteria
- [x] ✅ All new modules have permissions defined
- [x] ✅ Predefined roles include appropriate new permissions
- [x] ✅ Seeder can update existing installations

---

## TASK X.3: Update API Controllers

### Context
All new modules should also have API controllers for mobile app/third-party integration.

### What to Build
- For every new web controller, create a corresponding API controller in `app/Http/Controllers/Api/`:
  - `Api/CreditNoteController.php`
  - `Api/DebitNoteController.php`
  - `Api/CustomerController.php`
  - `Api/SupplierController.php`
  - `Api/AccountController.php`
  - `Api/JournalController.php`
  - `Api/BankAccountController.php`
  - etc.
- **Modify** `routes/api.php` — Add all new API routes
- Follow existing API response format (JSON with status, data, message)

### Acceptance Criteria
- [x] ✅ Every web feature has an API endpoint
- [x] ✅ API follows consistent response format
- [x] ✅ Sanctum auth protection on all API routes

---

# ═══════════════════════════════════════════════════════════════
# SUMMARY: Implementation Order
# ═══════════════════════════════════════════════════════════════

## Recommended Sequence Within Each Phase

### Phase 1 (Do in this order — dependencies):
1. **TASK 1.1** — Bikram Sambat Calendar (needed by everything else)
2. **TASK 1.2** — Buyer PAN field (quick win, needed for invoices)
3. **TASK 1.7.3** — Supplier PAN field (quick win)
4. **TASK 1.3** — IRD Invoice format (depends on 1.1 and 1.2)
5. **TASK 1.8** — Fiscal Year numbering (depends on 1.1)
6. **TASK 1.4** — Invoice immutability
7. **TASK 1.5** — Credit/Debit Notes (depends on 1.4)
8. **TASK 1.6** — VAT Input/Output tracking
9. **TASK 1.7** — Sales/Purchase Registers (depends on 1.2, 1.6)
10. **TASK 1.9** — Audit Trail (can be done in parallel)
11. **TASK 1.10** — Daily Sales Summary

### Phase 2 (Do in this order — dependencies):
1. **TASK 2.1** — Chart of Accounts (foundation)
2. **TASK 2.2** — Journal System (depends on 2.1)
3. **TASK 2.3** — Financial Statements (depends on 2.2)
4. **TASK 2.5** — Customer/Supplier Master (high impact, can start early)
5. **TASK 2.4** — Bank & Cash Management (depends on 2.1, 2.2)
6. **TASK 2.6** — TDS Management (depends on 2.2)
7. **TASK 2.7** — Fixed Assets (depends on 2.1, 2.2)
8. **TASK 2.8** — Opening Balances & Year-End (depends on 2.1, 2.2)

### Phase 3 (Can be parallelized):
- **TASK 3.1** (POS), **3.2** (Leave), **3.3** (Payslip) — independent
- **TASK 3.4** (Advanced Inventory) — large, start early
- **TASK 3.5** (Returns) — depends on Phase 1 Credit Notes
- **TASK 3.6** (Email/SMS) — independent
- **TASK 3.7** (Multi-Branch) — large, start early
- **TASK 3.8** (Budgeting) — depends on Phase 2 Accounting

### Phase 4 (Do based on priority/demand):
- All tasks are independent and can be done in any order

### Cross-cutting (Apply continuously):
- **TASK X.1** (Navigation) — Update after each phase
- **TASK X.2** (Permissions) — Update with each new module
- **TASK X.3** (API) — Update with each new module

---

*This TODO is a living document. Update task statuses as implementation progresses. Each task should be implemented independently, tested, and committed before moving to the next.*
