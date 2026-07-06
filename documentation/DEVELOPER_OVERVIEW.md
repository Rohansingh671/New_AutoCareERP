# Autocare Developer Overview

Last updated: May 22, 2026

This document explains the code structure, request lifecycle, and how modules connect. It is intended for onboarding a developer who will extend or maintain Autocare.

## 1) Big-picture architecture

Autocare is a Laravel 11 monolith with a Blade-based web UI and a REST API. The typical flow is:

1. HTTP request hits the app (web or API).
2. Middleware handles setup, onboarding, locale, and access control.
3. Route maps to a controller action (Web or Api).
4. Controller uses models and services to read/write data.
5. Response returns Blade views (web) or JSON (API). PDF responses use Blade templates under resources/views/pdf.

Key entry points:
- Web routes: routes/web.php
- API routes: routes/api.php
- App bootstrap + middleware: bootstrap/app.php
- Scheduler: bootstrap/app.php (commands are registered there)

## 2) Directory guide (what each folder does)

This section is the fastest way to find where a feature lives and what kind of code belongs there.

### 2.1 Root files
- artisan: Laravel CLI entry point for commands, queue jobs, and maintenance tasks.
- composer.json: PHP dependencies, autoloading, and scripts.
- phpunit.xml: test configuration.
- README.md: setup and project summary.

### 2.2 app/
- app/Console: custom Artisan commands and scheduled jobs. This is where background tasks such as recurring invoice generation belong.
- app/Helpers: small reusable helper classes used from controllers, views, or services. In this project these include branding, Nepali date formatting, and Nepali number formatting.
- app/Http/Controllers/Web: Blade-driven controllers for the browser UI.
- app/Http/Controllers/Api: JSON controllers for Sanctum-protected endpoints.
- app/Http/Middleware: request guards for setup, onboarding, locale, employee portal isolation, and permission checks.
- app/Models: Eloquent models for every business object such as bills, products, customers, accounts, employees, and journals.
- app/Providers: service providers that register bindings, boot application services, and hook framework features into Laravel.
- app/Rules: custom validation rules used when built-in Laravel rules are not enough.
- app/Services: business logic that should not live in controllers, such as accounting posting, activity logging, branch scope, fiscal year handling, and related workflows.
- app/Traits: reusable model behavior, such as activity logging support.

### 2.3 bootstrap/
- bootstrap/app.php: framework bootstrap, middleware registration, exception handling, and command registration.
- bootstrap/cache: generated framework cache files.

### 2.4 config/
- config files define application settings for auth, database, filesystem, CORS, branches, and Sanctum.
- These files are the main place to look for feature flags and environment-driven behavior.

### 2.5 database/
- database/migrations: schema definitions and schema changes.
- database/seeders: default records such as permissions, reference data, or company setup data.

### 2.6 documentation/
- documentation/*.md: internal developer and deployment documentation.
- These files explain architecture, implementation notes, backlog items, and operator guides.

### 2.7 lang/
- lang/en and lang/np: translation strings for the English and Nepali UI.
- Any user-facing text that needs localization should be wired through these files.

### 2.8 public/
- public/index.php: HTTP entry point for the app.
- public/manifest.json and public/sw.js: PWA assets.
- public/storage: public access point for uploaded files when the storage symlink is available.

### 2.9 resources/
- resources/views: Blade templates for pages, forms, tables, PDFs, and shared UI partials.
- resources/views/pdf: printable document templates such as bill PDFs and quotation PDFs.

### 2.10 routes/
- routes/web.php: browser routes, page rendering, and form submissions.
- routes/api.php: JSON API routes for mobile, SPA, and external integrations.
- routes/console.php: console-only route definitions if used.

### 2.11 storage/
- storage/app: file uploads and private file storage.
- storage/framework: compiled views, cached data, and framework runtime files.
- storage/logs: application logs.

### 2.12 tests/
- tests/Feature: end-to-end HTTP and workflow tests.
- tests/Unit: isolated model, service, and helper tests.
- tests/AutocareTestCase.php and tests/TestCase.php: shared test bootstrap.

### 2.13 vendor/
- vendor/: Composer-installed third-party packages.
- This folder is generated and normally not edited directly.

## 3) Cross-cutting concerns

### 3.1 Setup and onboarding
- CheckSetup middleware redirects to setup wizard if no users exist.
- CheckOnboarding middleware enforces onboarding until the company completes it.
- Setup flow is under /setup routes.
- Onboarding flow is under /onboarding routes.

### 3.2 Authentication and authorization
- Web auth uses standard Laravel sessions.
- API auth uses Sanctum (auth:sanctum middleware).
- Permissions are enforced via the CheckPermission middleware and role/permission models.
- Owners bypass permission checks; inactive users are blocked.

### 3.3 Employee portal isolation
- EmployeeRedirect middleware routes employees to employee-portal.* except for chat, notifications, and logout.
- This keeps employee users focused on the employee portal and prevents them from accessing admin modules.

### 3.4 Localization
- SetLocale middleware chooses locale from user preferences or session.
- Web and API both support language switching (en, np) via routes.

### 3.5 Branch and location scoping
- BranchScope service provides the active branch filter (from assigned branch or session).
- Branch switching endpoints exist in both web and API routes.
- Inventory locations are managed separately via Location and ProductBatch for stock by location.

### 3.6 Audit logging
- ActivityLogger logs create/update/delete/print/lock actions into ActivityLog.
- Audit logs are accessible via AuditLogController and related routes.

### 3.7 Accounting postings
- AccountingService creates journal entries for sales, purchases, payments, etc.
- FiscalYearService handles year-end closing into retained earnings.

## 4) Module map and connections

Below is a module-level map showing the primary models and how modules depend on each other.

### 4.1 Sales and billing
Primary models:
- Bill, BillItem, Quotation, CreditNote, ProformaInvoice, RecurringInvoice, DeliveryChallan
Connections:
- Products and inventory: bill items reference products and influence stock
- Parties: bills connect to Customer; purchases connect to Supplier
- Accounting: AccountingService posts sales and receipts
- Finance: EMI (Emi, EmiPayment) can be tied to bills
- Warranty: WarrantyClaim is created from bill items
- Reports: sales, tax, daily sales, VAT summary
Key routes:
- bills.*, quotations.*, credit-notes.*, proforma-invoices.*, recurring-invoices.*, delivery-challans.*, pos.*

### 4.2 Purchases
Primary models:
- Purchase, PurchaseItem, DebitNote
Connections:
- Products and inventory: purchase items update stock
- Parties: Supplier
- Accounting: AccountingService posts purchase and payment journals
- Reports: purchases, tax, VAT registers
Key routes:
- purchases.*, debit-notes.*

### 4.3 Inventory
Primary models:
- Product, ProductCategory, ProductBatch
- Location, StockTransfer, StockAdjustment
- CategoryStockTransfer, CategoryStockAdjustment
Connections:
- Sales and purchases consume/produce stock
- Reports: inventory, stock summary
Key routes:
- products.*, categories.*, locations.*, stock-transfers.*, stock-adjustments.*, category-stock-transfers.*, category-stock-adjustments.*

### 4.4 Parties (customers and suppliers)
Primary models:
- Customer, Supplier
Connections:
- Sales, purchases, accounting ledgers
Key routes:
- customers.*, suppliers.*

### 4.5 Accounting and finance
Primary models:
- Account, JournalEntry, JournalEntryLine
- PaymentVoucher, ReceiptVoucher, LedgerVoucher
- BankAccount, TdsEntry, FixedAsset, DepreciationEntry
- Budget
Connections:
- Sales, purchases, expenses, income, salaries
- Reports: trial balance, balance sheet, P&L, day book, cash flow
Key routes:
- accounts.*, journals.*, payment-vouchers.*, receipt-vouchers.*, ledger-vouchers.*, bank-accounts.*, tds.*, fixed-assets.*, budgets.*, accounting-reports.*

### 4.6 HR and payroll
Primary models:
- Employee, Department, Shift
- Attendance, Salary, LeaveRequest, LeaveType, LeaveBalance, Holiday
Connections:
- Accounting: salary payments can flow into vouchers and journals
- Employee portal uses the same data with restricted access
Key routes:
- employees.*, departments.*, shifts.*, attendance.*, salaries.*, leaves.*, employee-portal.*

### 4.7 CRM and communication
Primary models:
- CrmContact, CrmDeal, CrmNote, CrmTask
- SmsTemplate, SmsMessage
- Conversation, Message (chat)
Connections:
- CRM can be used alongside sales and customer management
Key routes:
- crm.*, sms.*, chat.*

### 4.8 Manufacturing
Primary models:
- BillOfMaterial, BomItem, WorkOrder
Connections:
- Products and inventory (raw materials, finished goods)
Key routes:
- manufacturing.*

### 4.9 Transportation and delivery
Primary models:
- Vehicle, Driver, TransportRoute, DeliveryTrip, DeliveryTripItem, VehicleExpense
Connections:
- Delivery challans and delivery trips for goods movement
Key routes:
- vehicles.*, drivers.*, transport-routes.*, delivery-trips.*, vehicle-expenses.*

### 4.10 Reports
Primary controllers:
- ReportController (sales, inventory, tax, purchases, employees)
- AccountingReportController (trial balance, balance sheet, P&L, cash flow)
- CustomReportController (user-defined reports)
- DayBookController, VatSummaryController, StockSummaryController
Connections:
- All transactional modules feed reports
Key routes:
- reports.*, accounting-reports.*, custom-reports.*

### 4.11 Settings and admin
Primary models:
- Company, User, Role, Permission, Branch, BranchAccess, Currency
Connections:
- All modules are company-scoped and permission-gated
Key routes:
- settings.*, branches.*, branch-access.*, currencies.*, security-settings.*, sessions.*, backups.*

## 5) Request lifecycle (web vs API)

### Web (Blade UI)
- Entry: public/index.php -> bootstrap/app.php
- Middleware: CheckSetup, SetLocale, CheckOnboarding, EmployeeRedirect
- Route: routes/web.php
- Controller: app/Http/Controllers/Web
- View: resources/views (PDFs under resources/views/pdf)

### API (JSON)
- Entry: public/index.php -> bootstrap/app.php
- Middleware: Sanctum + SetLocale
- Route: routes/api.php
- Controller: app/Http/Controllers/Api
- Response: JSON, with PDF endpoints for bills and quotations

## 6) Bill creation workflow

This is the most important end-to-end flow for a simple bill.

### 6.1 Web bill flow
1. The user opens the bill screen through the protected bills routes in routes/web.php.
2. Route::resource('bills', BillController::class) maps the create and store actions to app/Http/Controllers/Web/BillController.php.
3. BillController@create loads the next bill number, active products, active EMI templates, and the company default terms before rendering resources/views/bills/form.blade.php.
4. The form submits back to BillController@store with customer data, bill dates, totals, and one or more line items.
5. BillController@store validates the request, generates a bill number, and creates the Bill model record.
6. Each submitted line item becomes a BillItem row through the bill relationship.
7. If a line item references a product, stock is reduced immediately by decrementing products.stock_quantity.
8. If EMI is enabled, the controller creates the linked EMI record after the bill exists.
9. AccountingService::createSalesJournal($bill) posts the accounting entry so receivables, revenue, and VAT stay in sync.
10. The request redirects to bills.show, where BillController@show reloads the bill with items, EMI, and template relations.

### 6.2 Files involved in a simple bill
- routes/web.php: registers the bills resource routes, PDF route, payment route, duplicate route, and cancel route.
- app/Http/Controllers/Web/BillController.php: owns form loading, validation, bill creation, item creation, stock update, EMI creation, and accounting posting.
- app/Models/Bill.php: stores the bill header data and exposes relationships to items, EMI, customer, credit notes, and warranty claims.
- app/Models/BillItem.php: stores the item rows attached to the bill.
- app/Models/Product.php: provides the stock_quantity field that gets decremented when a billed product is selected.
- app/Services/AccountingService.php: creates the sales journal entry after the bill is stored.
- resources/views/bills/form.blade.php: the bill entry screen.
- resources/views/bills/show.blade.php: the bill detail screen after save.
- resources/views/pdf/bill.blade.php: the printable PDF template.

### 6.3 What happens in the database
- Bill::create(...) inserts the bill header with company, customer, totals, payment status, and date fields.
- $bill->items()->create(...) inserts each line item.
- Product::where(...)->decrement('stock_quantity', ...) updates inventory for billed products.
- AccountingService writes journal entry and journal lines in the accounting tables.

### 6.4 PDF and print behavior
- BillController@pdf generates the bill PDF using resources/views/pdf/bill.blade.php.
- The first print can lock the bill so later edits are restricted.
- Locked bills are treated as finalized and are no longer editable in the normal edit flow.

### 6.5 API bill flow
- routes/api.php exposes the same bill resource through auth:sanctum.
- app/Http/Controllers/Api/BillController.php stores a simpler JSON-driven bill with items and returns JSON instead of Blade views.
- The API version is useful for mobile or SPA clients, but the underlying business concept is the same: create the bill header, create the items, then return the saved bill.

## 7) How the most common flows connect

### Create a bill (sales)
1. The bills route resolves to BillController.
2. The controller stores the bill header and bill items.
3. Stock is reduced for any billed product.
4. AccountingService posts a sales journal (accounts receivable, sales, VAT).
5. The show or PDF flow loads the stored bill for viewing or printing.
6. Reports pick up bill data for sales and tax reports.

### Record a purchase
1. PurchaseController stores purchase + items.
2. Stock increases for purchased items.
3. AccountingService posts purchase journal (inventory/COGS, input VAT, accounts payable).
4. Reports reflect purchases and VAT input.

### Issue credit/debit notes
1. CreditNote or DebitNote created with item adjustments.
2. Inventory is adjusted accordingly.
3. AccountingService posts reversal/adjustment journals.
4. Return register and reports reflect adjustments.

### Payroll
1. Salary records are created and marked paid.
2. Optional accounting vouchers/journals reflect payment.
3. Employee portal displays salary and attendance.

## 8) Where to add or extend a module

When adding a new module, follow the existing conventions:
1. Create model(s) under app/Models.
2. Create migration(s) under database/migrations.
3. Add Web controller in app/Http/Controllers/Web and API controller in app/Http/Controllers/Api (if needed).
4. Add routes in routes/web.php and routes/api.php.
5. Create views in resources/views and PDFs in resources/views/pdf (if required).
6. Add permissions in Permission model + seeder, and wire middleware in routes.
7. Add navigation links in the sidebar layout.

## 9) Starting point for new developers

If you are new to this codebase, the best way to begin is to follow one feature end to end instead of jumping across the whole project.

### 9.1 What to read first
1. README.md for setup and the high-level app shape.
2. This document for the folder map and request flow.
3. routes/web.php and routes/api.php to see how requests enter the app.
4. The controller for the feature you want to change.
5. The model, service, and view files that controller uses.

### 9.2 How to start working on a feature
1. Find the route name or URL for the feature.
2. Open the controller method that route points to.
3. Check which models it reads or writes.
4. Check which Blade view or JSON response it returns.
5. Follow any service calls for business logic that should not stay in the controller.
6. Trace any related migrations if the feature needs new columns or tables.

### 9.3 Where to put new code
- Put request handling in app/Http/Controllers/Web or app/Http/Controllers/Api.
- Put reusable business logic in app/Services.
- Put data structure and relationships in app/Models.
- Put validation rules in app/Rules when the standard validator is not enough.
- Put reusable presentation helpers in app/Helpers.
- Put UI changes in resources/views and printable output in resources/views/pdf.
- Put new routes in routes/web.php or routes/api.php.
- Put schema changes in database/migrations.
- Put default data in database/seeders.

### 9.4 How files are included and connected
- PHP classes are loaded through Composer autoloading, so a class becomes available once it has the correct namespace and file path.
- Controllers include models and services with use statements at the top of the file.
- Routes point to controller classes or closures, which is how the request reaches the right code.
- Eloquent relationships connect related models such as Bill and BillItem.
- Blade views are returned from controllers with view('...') and receive data through compact() or an array.
- Shared helpers and services should be reused instead of copying the same logic into multiple controllers.

### 9.5 A safe first task for a new developer
- Start with a small read-only change such as a label, table column, or report heading.
- Trace the route, controller, model, and view for that one screen.
- Make one change at a time so it is easy to verify.
- If the change affects data, add or update a test in tests/Feature or tests/Unit.

## 10) Related docs

- README.md (setup and high-level project structure)
- documentation/USER_GUIDE.md (end-user flows)
- documentation/IMPLEMENTATION_TODO.md (architecture notes and backlog)
- documentation/Autocare_ANALYSIS.md (gap analysis and roadmap)
- documentation/COMPLETE_DEPLOYMENT_GUIDE.md (deployment and operations)
