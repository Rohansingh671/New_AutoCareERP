# Accounting Compliance Testing Guide

Use this guide to verify the accounting compliance work implemented from `ACCOUNTING_COMPLIANCE_IMPLEMENTATION_PLAN.md`.

## Scope

This covers:

- Accounting report service refactor: trial balance, balance sheet, profit/loss.
- Cash flow statement: direct and indirect methods, PDF output, reconciliation.
- Ratio analysis: current ratio, interest coverage, DSCR, debt-equity.
- IRD sales and purchase registers: web views and Excel exports.
- Financial reporting frameworks: Full NFRS, NFRS for SMEs, NAS for MEs.
- Financial statement packs and editable notes.
- Permissions and company data isolation.

## Prerequisites

Run from the repository root:

```bash
composer install
php artisan key:generate
php artisan migrate:fresh --seed
```

If you are testing in an existing database, make sure these seeders or equivalent data have been applied:

```bash
php artisan db:seed --class=RolesAndPermissionsSeeder
php artisan db:seed --class=ChartOfAccountsSeeder
php artisan db:seed --class=TestDataSeeder
```

The account mappings depend heavily on `accounts.type` and `accounts.sub_type`, especially:

- Cash/bank: `cash`, `bank`
- Operating accounts: `sales`, `service`, `receivable`, `payable`, `inventory`, `salary`, `rent`, `utilities`, `interest`, `interest_expense`
- Investing accounts: `fixed_asset`, `accumulated_depreciation`
- Financing accounts: `capital`, `retained_earnings`, `drawings`, `short_term_loan`, `bank_loan`, `other_long_term`

## Automated Tests

Run the focused accounting compliance suite first:

```bash
php artisan test tests/Unit/Services/Reports/AccountingReportServiceTest.php
php artisan test tests/Unit/Services/Reports/IrdRegisterReportServiceTest.php
php artisan test tests/Unit/Services/Reports/FinancialReportPackServiceTest.php
php artisan test tests/Feature/Web/AccountingComplianceReportTest.php
php artisan test tests/Feature/Api/FinancialReportPackTest.php
```

Run all report-related tests:

```bash
php artisan test tests/Unit/Services/Reports tests/Feature/Web/AccountingComplianceReportTest.php tests/Feature/Api/FinancialReportPackTest.php tests/Feature/Api/ReportsSettingsTest.php
```

Run the full suite before release:

```bash
php artisan test
```

Expected result: all tests pass. The focused tests verify posted journal calculations, cash-flow reconciliation, ratio denominator handling, IRD export headers, credit/debit note effects, PDF/Excel responses, permissions, and API report-pack behavior.

## Manual Browser Testing

Start the app:

```bash
php artisan serve
```

Log in as an owner or an account manager role with report permissions. Confirm the sidebar shows:

- Reports > IRD Compliance > Sales Register
- Reports > IRD Compliance > Purchase Register
- Reports > Accounting Reports > Cash Flow
- Reports > Accounting Reports > Ratio Analysis
- Reports > Accounting Reports > Financial Reporting Framework
- Reports > Accounting Reports > Financial Statement Pack

### Cash Flow Statement

Open:

```text
/accounting-reports/cash-flow?from_date=2026-02-01&to_date=2026-02-28&method=direct
/accounting-reports/cash-flow?from_date=2026-02-01&to_date=2026-02-28&method=indirect
```

Check:

- Direct method shows operating, investing, and financing cash movements.
- Indirect method starts from net profit and shows depreciation/non-cash and working-capital adjustments.
- Opening cash + net cash change equals closing cash.
- `isReconciled`/reconciliation status is clean, with difference `0.00` or within `0.01`.
- PDF download works with:

```text
/accounting-reports/cash-flow?from_date=2026-02-01&to_date=2026-02-28&method=direct&pdf=1
/accounting-reports/cash-flow?from_date=2026-02-01&to_date=2026-02-28&method=indirect&pdf=1
```

### Ratio Analysis

Open:

```text
/accounting-reports/ratio-analysis?from_date=2026-03-01&as_of_date=2026-03-31
```

Check:

- Four ratio cards are visible: current ratio, interest coverage ratio, DSCR, debt-equity ratio.
- Each ratio shows formula, source components, and benchmark text.
- DSCR note explains that current debt uses short-term loan/current debt balances until a debt schedule exists.
- Zero denominator cases show `N/A` or equivalent, not a divide-by-zero error.
- PDF download works:

```text
/accounting-reports/ratio-analysis?from_date=2026-03-01&as_of_date=2026-03-31&pdf=1
```

### IRD Sales Register

Open:

```text
/reports/sales-register?from_date=2026-05-01&to_date=2026-05-31
```

Check the table includes:

- Entry Type
- Invoice No.
- AD Date
- BS Date
- Buyer/Supplier Name
- Buyer/Supplier PAN
- Taxable Amount
- Exempt/Zero-Rated Amount
- VAT Amount
- Total Amount
- Cancellation Status
- Credit/Debit Note Effect
- Reference No.
- Remarks

Export Excel:

```text
/reports/sales-register/excel?from_date=2026-05-01&to_date=2026-05-31
```

Open the workbook and verify:

- Header row matches the web table and `IrdRegisterReportService::HEADERS`.
- Cancelled invoices are listed but amounts are zero.
- Credit notes appear as separate rows with negative amount impact.
- Summary totals match the visible register.

### IRD Purchase Register

Open:

```text
/reports/purchase-register?from_date=2026-05-01&to_date=2026-05-31
```

Export Excel:

```text
/reports/purchase-register/excel?from_date=2026-05-01&to_date=2026-05-31
```

Check:

- Purchase invoices are listed by purchase date and number.
- Debit notes are separate rows with negative amount impact.
- Supplier PAN, taxable, exempt/zero-rated, VAT, total, and reference fields are populated correctly.

### Financial Reporting Framework Profile

Open:

```text
/accounting-reports/framework-profile
```

Test each framework:

- Full NFRS
- NFRS for SMEs
- NAS for MEs

Save the profile with a custom basis of preparation. Reopen the page and confirm the selected framework, currency, and basis text persisted.

Also verify validation:

- Blank framework should fail.
- Unsupported framework value should fail.
- Currency should be required and normalized to uppercase in API responses.

### Financial Statement Pack

Open:

```text
/accounting-reports/financial-report-pack?from_date=2026-01-01&to_date=2026-12-31
```

Check these sections:

- Statement of Financial Position
- Statement of Profit or Loss
- Statement of Cash Flows
- Statement of Changes in Equity or Statement of Equity / Retained Earnings
- Notes

Check:

- The framework label matches the saved profile.
- Cash flow inside the pack uses the indirect method.
- Notes are editable only for users with `financial-report-packs.manage` or broad `reports.view`.
- Saved note content appears after refresh.
- PDF download works:

```text
/accounting-reports/financial-report-pack?from_date=2026-01-01&to_date=2026-12-31&pdf=1
```

## API Testing

Use a valid Sanctum token or the existing test helper flow.

GET endpoints:

```text
GET /api/accounting-reports/cash-flow?from_date=2026-02-01&to_date=2026-02-28&method=direct
GET /api/accounting-reports/cash-flow?from_date=2026-02-01&to_date=2026-02-28&method=indirect
GET /api/accounting-reports/ratio-analysis?from_date=2026-03-01&as_of_date=2026-03-31
GET /api/accounting-reports/framework-profile
GET /api/accounting-reports/financial-report-pack?from_date=2026-01-01&to_date=2026-12-31
```

Update framework profile:

```json
PUT /api/accounting-reports/framework-profile
{
  "framework": "nas_for_mes",
  "presentation_currency": "NPR",
  "basis_of_preparation": "Prepared under NAS for MEs for QA testing."
}
```

Save notes:

```json
PUT /api/accounting-reports/financial-report-pack/notes
{
  "from_date": "2026-01-01",
  "to_date": "2026-12-31",
  "notes": [
    {
      "section_key": "basis",
      "note_key": "compliance_statement",
      "title": "Statement of compliance",
      "content": "QA disclosure note."
    }
  ]
}
```

Check API responses:

- Cash flow returns `method`, `opening_cash`, `net_cash_change`, `closing_cash`, `actual_closing_cash`, `reconciliation_difference`, and `is_reconciled`.
- Ratio analysis returns `ratios.current_ratio`, `ratios.interest_coverage`, `ratios.dscr`, `ratios.debt_equity`, and `account_mappings`.
- Financial report pack returns `statements.statement_of_financial_position`, `profit_loss`, `cash_flow`, `equity`, and `notes`.

## Permission Matrix

Create users with only the listed permission and verify access:

| Permission set | Should allow | Should deny |
| --- | --- | --- |
| `cash-flow.view` | `/accounting-reports/cash-flow` | ratio analysis, IRD registers |
| `ratio-analysis.view` | `/accounting-reports/ratio-analysis` | cash flow, IRD registers |
| `ird-reports.view` | sales/purchase register pages | sales/purchase register Excel exports |
| `ird-reports.export` | sales/purchase register Excel exports | unrelated accounting pack management |
| `financial-report-packs.view` | financial statement pack view | framework profile, note editing |
| `financial-report-packs.manage` | framework profile and note editing | unrelated IRD exports |
| `reports.view` | broad report pages | only where export-specific permission is required |
| `reports.export` | broad report export routes | management-only actions if no manage permission |

Expected result: unauthorized routes return `403`, and unauthorized sidebar links/buttons are hidden.

## Company Isolation Checks

Use two companies with different posted journal entries.

Check:

- A user from Company A cannot see Company B journal-derived cash-flow values.
- API cash flow, ratio analysis, framework profile, report pack, and IRD registers are scoped to `auth()->user()->company_id`.
- Excel and PDF exports are also scoped to the authenticated company.
- Company B data does not appear in Company A totals, rows, notes, or exported files.

The existing feature test `test_api_report_data_is_limited_to_authenticated_users_company` covers the API cash-flow path. Manually repeat the same idea for IRD exports and report-pack notes if you are doing release QA.

## Accounting Calculation Checklist

For cash flow:

- Posted entries only are included.
- Unposted journal entries do not affect reports.
- Cash/bank debit increases cash; cash/bank credit decreases cash.
- Counterpart account sub-types classify rows into operating, investing, or financing.
- Direct and indirect methods reconcile to the same closing cash when all journals are classified correctly.
- Non-cash depreciation affects indirect operating cash flow but not direct cash movement.

For ratios:

- Current ratio = current assets divided by current liabilities.
- Interest coverage = EBIT divided by interest expense.
- DSCR = EBIT divided by interest expense plus current debt due.
- Debt-equity = total debt divided by total equity including period net profit.
- Zero denominators return null/`N/A`, not exceptions.

For IRD registers:

- Header order does not change unless the compliance format is intentionally versioned.
- AD and BS dates are present.
- PAN fields are present.
- Taxable and exempt/zero-rated amounts are separated.
- Cancelled invoices remain auditable but do not contribute amounts.
- Credit/debit notes reduce totals and reference their original invoice/purchase where available.

For financial statement packs:

- Selected framework changes labels and note templates.
- Report pack derives statements from the same accounting report service.
- Editable notes persist by company, period, framework, section key, and note key.
- PDF output matches the web pack content.

## Release Sign-Off

Before calling the implementation tested, confirm:

- Focused accounting compliance tests pass.
- Full `php artisan test` passes or known unrelated failures are documented.
- Cash flow direct and indirect reports reconcile for a non-trivial period.
- Ratio analysis handles normal and zero-denominator data.
- Sales and purchase register Excel files open correctly and preserve stable headers.
- Framework profile can be updated and affects the statement pack.
- Financial report notes can be saved and reloaded.
- Permission gates behave as expected.
- Cross-company data does not leak in web, API, PDF, or Excel paths.