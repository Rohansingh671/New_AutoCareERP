# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project

Autocare is a multi-tenant billing & business-management platform (invoicing, inventory, accounting, HR/payroll, CRM, transport) built on **Laravel 11 / PHP 8.2+** with MySQL. It is Nepal-focused: bilingual (English/Nepali) with Bikram Sambat (BS) date support throughout.

## Commands

```bash
# Setup (see README for full first-run steps)
composer install
php artisan migrate
php artisan db:seed --class=RolesAndPermissionsSeeder
php artisan storage:link
php artisan serve                         # http://localhost:8000

# Testing — see "Testing" section below for important caveats
php artisan test:suite                    # full: migrate -> seed -> phpunit -> report
php artisan test:suite --fresh            # migrate:fresh first
php artisan test:suite --skip-setup --skip-seed   # tests only (DB already prepared)
php artisan test:suite --suite=Feature    # one suite (Unit | Feature)
php artisan test:suite --filter=BillTest  # filter by test/class name
php artisan test                          # plain PHPUnit
php artisan test --filter test_can_create_account   # single test
php artisan test:report                   # regenerate report from last JUnit XML

# Code style (Laravel Pint, PSR-12)
vendor/bin/pint                           # format
vendor/bin/pint --test                    # check only

# Domain / scheduled commands (also wired into the scheduler in bootstrap/app.php)
php artisan invoices:generate-recurring   # generate bills from recurring templates (hourly)
php artisan backup:create                 # DB backup (daily 02:00)
```

**No Node/JS build step.** The frontend is Blade + Tailwind (loaded via CDN) + Alpine.js + Chart.js. There is no `package.json`, Vite, or `npm` build at the project root — edit Blade views directly.

## Architecture

This is a fairly standard Laravel MVC app, but several cross-cutting concerns are NOT enforced by the framework and must be handled manually in every new piece of code:

### Multi-tenancy by `company_id` (manual, no global scope)
Every business record belongs to a `Company`. There is **no Eloquent global scope** enforcing tenant isolation — controllers scope queries by hand:
```php
$companyId = auth()->user()->company_id;
Bill::where('company_id', $companyId)->...
```
**When adding any query, create, or route-model lookup, you MUST filter/assign `company_id` yourself.** Route-model-bound records (`{bill}`) are not auto-scoped — verify `$model->company_id === auth()->user()->company_id` (see `routes/web.php` for the inline-API examples that abort(403) on mismatch). Use `$user->getCompanyId()` / `$user->getCompany()` helpers (`app/Models/User.php`) which work for both owners and sub-users.

### Branch sub-scoping
Within a company, records may be further scoped to a `Branch`. Use `App\Services\BranchScope`:
- `BranchScope::getActiveBranchId()` — user's assigned branch, or the owner/admin's session-selected branch (null = all branches).
- `BranchScope::apply($query)` — adds the `branch_id` filter when a branch is active.

### Roles & permissions (custom, not a package)
Custom `Role` + `Permission` models (not spatie/laravel-permission). Authorization is via the `permission` middleware alias (`App\Http\Middleware\CheckPermission`), applied per route group:
```php
Route::middleware('permission:bills.view,bills.create,bills.edit')->group(...);  // user needs ANY one slug
```
- **Owner bypasses all checks** (`User::isOwner()` — has the owner role, or is the original `created_by === null` user). The first registered user becomes the Owner.
- Check in code with `$user->hasPermission('slug')` / `$user->hasAnyPermission([...])`.
- Predefined roles (Owner, Admin, Account Manager, Store Manager, Sales Staff) are created by `RolesAndPermissionsSeeder`.

### Web vs API controllers (parallel, do not share)
Two parallel controller trees with matching names:
- `app/Http/Controllers/Web/*` — Blade views, **session auth**, protected by the `permission:` middleware in `routes/web.php`.
- `app/Http/Controllers/Api/*` — JSON, **Sanctum bearer tokens**, all under `Route::middleware('auth:sanctum')` in `routes/api.php`.

A change to a feature usually needs updating in **both** trees. Don't assume the Api controller calls the Web one (they don't).

### Activity logging
Models that `use App\Traits\LogsActivity` automatically write create/update/delete records (with field-level diffs) to `ActivityLog` via `App\Services\ActivityLogger`. Add the trait to a model to make it auditable; no manual logging calls needed.

### Accounting (double-entry)
`App\Services\AccountingService` produces balanced `JournalEntry` + `JournalEntryLine` records from business events (sales, purchases, payments, expenses, income, salary, credit/debit notes) — e.g. `AccountingService::createSalesJournal($bill)`. The chart of accounts is per-company (`ChartOfAccountsSeeder::seedForCompany($companyId)`). Related: `TdsService` (Nepal TDS withholding rates/calcs), `FiscalYearService` (year-end closing).

### Nepali localization & dates
- Date system is per-company (`company.settings['date_system']` = `'ad'` or `'bs'`) and shared to all views as `$dateSystem` via a `View::composer` in `AppServiceProvider`.
- Globally-autoloaded helpers (registered in `composer.json` `autoload.files`): `app/Helpers/NepaliDate.php`, `NepaliNumber.php`, `Branding.php`. Plus services `BikramSambat` (AD↔BS conversion) and `NepaliNumberWords`.
- UI strings live in `lang/en` and `lang/np`. The `SetLocale` middleware resolves locale; users switch via `POST /locale/{en|np}`.

### Setup & onboarding flow
First-run is gated by middleware (registered in `bootstrap/app.php`): `CheckSetup` (no users yet → setup wizard at `/setup`), `CheckOnboarding`, and `EmployeeRedirect` (employee-portal users get redirected). New environments go through the multi-step `SetupController` wizard before the app is usable.

## Testing

**Important: tests run against the real configured MySQL database** named in `phpunit.xml` (`DB_DATABASE=autocare`) — there is **no separate test database**. Isolation relies on:
- Feature tests extend `Tests\AutocareTestCase`, which uses the `DatabaseTransactions` trait — each test runs in a transaction that is rolled back. (It does **not** use `RefreshDatabase`, so it won't wipe/migrate your DB, but a fatal mid-test error can leave stray rows.)
- `setUp()` creates a fresh owner User + Company + chart of accounts and a Sanctum token per test.

Feature tests are almost all **API tests**. Use the helpers on `AutocareTestCase` rather than raw HTTP calls — they prepend `/api` and attach the bearer token:
```php
$this->apiGet('/bills');
$this->apiPost('/accounts', $data);   // also apiPut / apiPatch / apiDelete
```
`test:suite --fresh` runs `migrate:fresh` and **will drop all tables** in the `autocare` database — only use it against a throwaway/dev DB.

## Deployment

`master` auto-deploys to cPanel via SSH (`.github/workflows/deploy.yml`): maintenance mode → `git pull` → `composer install --no-dev` → migrate → cache config/routes/views → bring back up. The scheduler must be wired as a per-minute cron on the server (`php artisan schedule:run`) for recurring invoices and backups to fire.
