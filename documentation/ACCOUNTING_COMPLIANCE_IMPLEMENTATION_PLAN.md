# Accounting Compliance Implementation Plan

## Summary

Create this file as a standalone roadmap for implementing the requested accounting features in stages. Do not append this plan to `documentation/IMPLEMENTATION_TODO.md` because that document is already large and covers broader backlog work.

The implementation should reuse the existing Laravel accounting foundation:

- `Account`
- `JournalEntry`
- `JournalEntryLine`
- `AccountingService`
- `AccountingReportController`
- IRD register routes
- PDF views
- permissions
- branch/company access patterns

## Staged Implementation

### Stage 1 - Reporting Core Refactor

- Create a dedicated report service layer for accounting reports instead of keeping calculations inside web/API controllers.
- Move trial balance, balance sheet, profit/loss, cash flow, and ratio logic into reusable services.
- Keep web controllers responsible for Blade/PDF rendering and API controllers responsible for JSON responses.
- Preserve existing report routes and UI links.

### Stage 2 - Cash Flow Statement

- Implement direct and indirect cash flow methods from journal data.
- Direct method should classify actual cash/bank journal movements into operating, investing, and financing activities.
- Indirect method should reconcile net profit with depreciation, working-capital changes, and non-cash adjustments.
- Add PDF and web output consistency checks.
- Add reconciliation: opening cash + net change = closing cash.

### Stage 3 - Ratio Analysis

- Implement current ratio, interest coverage ratio, debt service coverage ratio, and debt-equity ratio.
- Use chart of account `type` and `sub_type` mappings for current assets, current liabilities, debt, equity, revenue, expenses, and interest.
- Add a clear note that DSCR initially uses short-term loan/current debt account balances until a proper loan repayment schedule exists.
- Later add debt schedule support for principal due within the selected period.

### Stage 4 - IRD Sales/Purchase Reports

- Upgrade existing sales and purchase register reports to a versioned IRD-compatible format.
- Include invoice number, AD/BS date, buyer/supplier PAN, taxable amount, exempt/zero-rated amount, VAT, total amount, cancellation status, and credit/debit note effects.
- Keep Excel export as the primary compliance export and add CSV/PDF if needed.
- Create a service for IRD report generation so controller logic stays thin.

### Stage 5 - Financial Reporting Frameworks

- Add reporting framework selection at company level:
  - Full NFRS
  - NFRS for SMEs
  - NAS for MEs
- Build report packs that define statement layouts, account mappings, notes, and disclosure sections.
- Start with core generated statements: statement of financial position, profit/loss, cash flow, equity/retained earnings, and notes.
- Add editable disclosure/note fields because standards reporting cannot be fully automated from ledger data alone.

### Stage 6 - Multi-Company Access

- Implement true multi-company access separately from the current branch access feature.
- Add a company-user membership model so one user can access multiple companies with different roles.
- Add active company context in session/API requests.
- Add a company switcher in the layout.
- Ensure all company-scoped queries use the active company, not only `users.company_id`.
- Keep existing `BranchAccessController` for external branch/instance SSO unless intentionally replaced later.

### Stage 7 - Permissions, Navigation, and Localization

- Add permissions for new reporting/framework features.
- Add sidebar links for cash flow, ratio analysis, IRD reports, and financial statement packs.
- Add translation keys in English and Nepali for new report labels.
- Ensure PDF and Excel labels are consistent with existing report language patterns.

### Stage 8 - Testing and Verification

- Add unit tests for accounting report service calculations.
- Add feature tests for web report pages, API report endpoints, PDF generation, and Excel exports.
- Add multi-company isolation tests to confirm users cannot access unauthorized company data.
- Add IRD export snapshot/header tests to prevent accidental column changes.
- Add reconciliation tests for cash flow and zero-denominator tests for ratios.

## Public Interfaces and Data Changes

- New folder: `docs/`
- New plan file: `docs/ACCOUNTING_COMPLIANCE_IMPLEMENTATION_PLAN.md`
- New service layer under `app/Services/Reports/`
- Possible new tables:
  - `company_reporting_profiles`
  - `financial_report_notes`
  - `company_user`
  - later `debt_schedules`
- Existing routes should remain backward compatible unless intentionally versioned.

## Acceptance Criteria

- Cash flow supports both direct and indirect methods with PDF output.
- Ratio analysis shows all four requested ratios with formulas and source components.
- IRD sales and purchase reports export in a stable compliance-oriented format.
- Company can select Full NFRS, NFRS for SMEs, or NAS for MEs reporting mode.
- One login can switch between authorized companies without leaking data.
- All new behavior has feature or unit test coverage.

## Assumptions

- "docs folder" means create a new `docs/` directory at repository root, as selected.
- Existing uncommitted cash flow and ratio analysis work should be preserved and refactored, not discarded.
- Official ASB Nepal and IRD formats should be checked again immediately before implementation because standards and reporting formats can change.