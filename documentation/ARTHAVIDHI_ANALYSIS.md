# Autocare (अर्थविधि) — Comprehensive Gap Analysis & Roadmap

## Making Autocare an Industry-Ready, IRD-Compliant Business Software for Nepal

**Analysis Date:** February 26, 2026  
**Software Version:** Current state analysis  
**Target Market:** Small, Medium & Large Scale Businesses in Nepal  
**Regulatory Body:** Inland Revenue Department (IRD / आन्तरिक राजस्व विभाग), Nepal

---

## Table of Contents

1. [Executive Summary](#1-executive-summary)
2. [Current Module Inventory](#2-current-module-inventory)
3. [Nepal IRD Compliance — Critical Requirements](#3-nepal-ird-compliance--critical-requirements)
4. [Missing Modules — Core Business Needs](#4-missing-modules--core-business-needs)
5. [Missing Modules — Accounting & Finance](#5-missing-modules--accounting--finance)
6. [Missing Modules — Inventory & Supply Chain](#6-missing-modules--inventory--supply-chain)
7. [Missing Modules — HR & Payroll Compliance](#7-missing-modules--hr--payroll-compliance)
8. [Missing Modules — Enterprise & Scaling](#8-missing-modules--enterprise--scaling)
9. [Existing Module Gaps — What Needs Improvement](#9-existing-module-gaps--what-needs-improvement)
10. [Nepal-Specific Localization Needs](#10-nepal-specific-localization-needs)
11. [Security, Audit & Data Integrity](#11-security-audit--data-integrity)
12. [Technical Infrastructure Gaps](#12-technical-infrastructure-gaps)
13. [Priority Roadmap](#13-priority-roadmap)
14. [Competitive Landscape in Nepal](#14-competitive-landscape-in-nepal)
15. [Summary Scorecard](#15-summary-scorecard)

---

## 1. Executive Summary

Autocare is a multi-tenant business management software built with Laravel 11, featuring billing, inventory, HR, CRM, EMI management, warranty tracking, and reporting. It has a solid foundation with **23 functional modules**, **55 RBAC permissions**, full REST API, and PDF/Excel exports.

However, to become a **world-class, industry-ready** product suitable for businesses across Nepal (compliant with IRD regulations), the software has significant gaps in:

| Area | Current State | Gap Severity |
|------|--------------|--------------|
| **IRD/VAT Compliance** | Basic PAN/VAT fields only | 🔴 CRITICAL |
| **Double-Entry Accounting** | No accounting module | 🔴 CRITICAL |
| **Nepali Calendar (Bikram Sambat)** | Not implemented | 🔴 CRITICAL |
| **Tax Invoice Format (IRD)** | Non-compliant invoice format | 🔴 CRITICAL |
| **Fiscal Year (Shrawan-Ashadh)** | Uses Gregorian calendar | 🔴 CRITICAL |
| **Audit Trail** | No audit logging | 🟠 HIGH |
| **Bank Reconciliation** | Not available | 🟠 HIGH |
| **Chart of Accounts** | Not available | 🟠 HIGH |
| **Multi-Currency** | NPR only, hardcoded | 🟡 MEDIUM |
| **Barcode/QR Billing** | QR code support missing | 🟡 MEDIUM |
| **Data Backup & Recovery** | Not implemented | 🟠 HIGH |
| **Localization (Nepali Language)** | English only | 🟡 MEDIUM |

---

## 2. Current Module Inventory

### What Autocare Already Has (23 Modules)

| # | Module | Status | Maturity |
|---|--------|--------|----------|
| 1 | **User Authentication** (Login/Register/Logout) | ✅ Built | Good |
| 2 | **Multi-Tenant Company Management** | ✅ Built | Good |
| 3 | **Dashboard** (KPIs, Charts, Notifications) | ✅ Built | Good |
| 4 | **Billing & Invoicing** (Create/Edit/Cancel/PDF/Payments) | ✅ Built | Good |
| 5 | **Quotation Management** (CRUD + Convert to Bill) | ✅ Built | Good |
| 6 | **Product Management** (SKU, Barcode, Stock, Images) | ✅ Built | Good |
| 7 | **Hierarchical Category System** (Unlimited depth) | ✅ Built | Excellent |
| 8 | **Purchase Management** (Supplier, Stock auto-increment) | ✅ Built | Good |
| 9 | **Expense Tracking** (Categories, Receipt upload) | ✅ Built | Good |
| 10 | **Income Tracking** (Categories, Receipt upload) | ✅ Built | Good |
| 11 | **EMI/Loan Management** (Flat/Reducing, Amortization) | ✅ Built | Excellent |
| 12 | **EMI Templates** (Reusable financing plans) | ✅ Built | Good |
| 13 | **Warranty Management** (Claims, Active tracking) | ✅ Built | Good |
| 14 | **Employee Management** (Profile, Documents, Photo) | ✅ Built | Good |
| 15 | **Attendance Tracking** (Daily marking, Reports) | ✅ Built | Basic |
| 16 | **Salary Management** (SSF, TDS, Advances) | ✅ Built | Good |
| 17 | **Shift Management** | ✅ Built | Basic |
| 18 | **Department Management** | ✅ Built | Basic |
| 19 | **CRM** (Contacts, Deals, Notes, Tasks) | ✅ Built | Good |
| 20 | **SMS Messaging** (Individual, Bulk, Templates) | ✅ Built | Basic* |
| 21 | **Reporting Engine** (9 reports + PDF + Excel) | ✅ Built | Good |
| 22 | **RBAC** (55 permissions, 5 predefined roles) | ✅ Built | Good |
| 23 | **REST API** (Sanctum auth, full CRUD) | ✅ Built | Good |

*SMS: API integration pending — message records are created but not actually sent.

---

## 3. Nepal IRD Compliance — Critical Requirements

### 3.1 Tax Invoice Format (कर बीजक / Tax Bijak)

Nepal's IRD mandates a specific format for **Tax Invoices** issued by VAT-registered businesses. Autocare's current invoice **does NOT comply** with IRD requirements.

#### Mandatory Fields Required by IRD (VAT Act 2052, Rule 17)

| # | Required Field | Autocare Status | Action Needed |
|---|---------------|-------------------|---------------|
| 1 | **Seller's Name** (कारोबारीको नाम) | ✅ Company name exists | Already available |
| 2 | **Seller's PAN/VAT Number** | ✅ PAN/VAT in company settings | Already available |
| 3 | **Seller's Address** | ✅ Company address exists | Already available |
| 4 | **Invoice Serial Number** (बीजक क्रमसंख्या) | ⚠️ Bill number exists but not in IRD format | Must follow IRD sequential numbering rules |
| 5 | **Date of Issue — Bikram Sambat** | ❌ Missing | Must show date in BS (e.g., 2082/11/14) |
| 6 | **Buyer's Name** | ✅ Customer name exists | Already available |
| 7 | **Buyer's PAN/VAT Number** | ❌ Missing | **CRITICAL — Must add buyer PAN field** |
| 8 | **Buyer's Address** | ✅ Customer address exists | Already available |
| 9 | **Description of Goods/Services** | ✅ Product name exists | Already available |
| 10 | **Quantity** | ✅ Exists | Already available |
| 11 | **Unit Price (excluding VAT)** | ⚠️ Partial | Must clearly separate pre-VAT price |
| 12 | **Total Amount (excluding VAT)** | ⚠️ Partial | Must clearly show subtotal before VAT |
| 13 | **VAT Amount (13%)** | ⚠️ Generic tax rate | Must specifically label as "VAT 13%" |
| 14 | **Total Amount (including VAT)** | ✅ Grand total exists | Already available |
| 15 | **Amount in Words (Nepali)** | ❌ Missing | **Must add amount in words in Nepali** |
| 16 | **HS Code** (Harmonized System Code) | ⚠️ Field exists in product but not on invoice | Must display on invoice |
| 17 | **Transaction ID / CBMS Print Count** | ❌ Missing | Needed for CBMS compliance |

### 3.2 CBMS (Computerized Billing Management System) Compliance

Nepal's IRD requires all VAT-registered businesses to use **IRD-approved billing software**. The software must comply with CBMS rules:

| Requirement | Status | Details |
|-------------|--------|---------|
| **Sequential Invoice Numbering** | ⚠️ Partial | Numbers exist but no fiscal-year prefixing, no prevention of gaps |
| **Invoice Number Cannot Be Reused** | ⚠️ Not enforced | Cancelled bills don't reserve the number properly |
| **Cannot Edit Invoice After Printing** | ❌ Not enforced | Bills can be freely edited — IRD prohibits this |
| **Credit Note / Debit Note System** | ❌ Missing | Instead of editing invoices, must issue credit/debit notes |
| **Fiscal Year Numbering Reset** | ❌ Missing | Invoice numbers should reset per fiscal year with FY prefix |
| **Print Count Tracking** | ❌ Missing | Must track how many times an invoice was printed |
| **Real-Time Sync with IRD (RD-ATP)** | ❌ Missing | Future requirement — real-time reporting to IRD system |
| **Daily Sales Summary** | ❌ Missing | Must maintain summarized daily sales register |
| **Cannot Delete Invoices** | ⚠️ Partial | Bills can be cancelled but soft-delete isn't enforced |
| **Backup Requirements** | ❌ Missing | Must maintain 5-year data backup as per IRD rules |
| **Abbreviation-Free Invoice** | ⚠️ Check needed | Invoice must not use abbreviations in product descriptions |

### 3.3 VAT Rules & Regulations (मूल्य अभिवृद्धि कर ऐन, 2052)

| Rule | Status | What's Needed |
|------|--------|---------------|
| **Standard VAT Rate: 13%** | ⚠️ Configurable but not preset | Must default to 13% for VAT-registered businesses |
| **VAT-Exempt Items (Schedule 1)** | ❌ Missing | Must support marking products as VAT-exempt per IRD Schedule 1 |
| **Zero-Rated Supplies (Exports)** | ❌ Missing | Export invoices must show 0% VAT |
| **Input VAT Credit Tracking** | ❌ Missing | Must track VAT paid on purchases for input credit |
| **VAT Return Filing Data (Monthly)** | ❌ Missing | Must generate data for monthly VAT returns |
| **Sales Register (बिक्री खाता)** | ❌ Missing | Mandatory register of all sales in prescribed format |
| **Purchase Register (खरिद खाता)** | ❌ Missing | Mandatory register of all purchases in prescribed format |
| **VAT Return Format** | ❌ Missing | Must generate data matching IRD VAT return forms |
| **Reverse Charge Mechanism** | ❌ Missing | For certain B2B transactions |

### 3.4 Income Tax Compliance (आयकर ऐन, 2058)

| Requirement | Status | What's Needed |
|-------------|--------|---------------|
| **TDS (Tax Deducted at Source)** | ⚠️ Basic in salary | Must support TDS on rent, professional fees, contract payments |
| **TDS Rates per Section** | ❌ Missing | Different TDS rates for different payment types (1.5%, 5%, 10%, 15%, 25%) |
| **TDS Certificate Generation** | ❌ Missing | Must generate TDS certificates for vendors/employees |
| **Annual Income Tax Return Data** | ❌ Missing | Generate data for annual returns |
| **Advance Tax (अग्रिम कर)** | ❌ Missing | Quarterly advance tax installment tracking |
| **Depreciation Schedule** | ❌ Missing | Fixed asset depreciation per Nepal tax law rates |
| **Capital Gains Tracking** | ❌ Missing | For asset disposals |

### 3.5 PAN (Permanent Account Number) Rules

| Requirement | Status | What's Needed |
|-------------|--------|---------------|
| **PAN Validation Format** | ❌ Not validated | Must validate 9-digit PAN format |
| **PAN on All Invoices > Rs. 5,000** | ❌ Not enforced | Buyers PAN mandatory on invoices above threshold |
| **PAN Verification via IRD API** | ❌ Not integrated | IRD provides PAN search API — should integrate |

---

## 4. Missing Modules — Core Business Needs

### 4.1 🔴 Double-Entry Accounting System (CRITICAL)

**This is the single biggest gap.** No business software can be considered industry-ready without proper accounting.

| Feature | Priority | Description |
|---------|----------|-------------|
| **Chart of Accounts (CoA)** | 🔴 Critical | Customizable account tree (Assets, Liabilities, Equity, Revenue, Expenses) following Nepal Accounting Standards |
| **Journal Entries** | 🔴 Critical | Manual and automatic journal entries with debit/credit |
| **General Ledger** | 🔴 Critical | Complete ledger for every account |
| **Trial Balance** | 🔴 Critical | Auto-generated trial balance |
| **Balance Sheet** | 🔴 Critical | Statement of financial position |
| **Income Statement (P&L)** | ⚠️ Basic exists | Current P&L report is calculation-based, not ledger-based |
| **Cash Flow Statement** | ❌ Missing | Required by Nepal Accounting Standards (NAS) |
| **Auto Journal from Transactions** | 🔴 Critical | Every bill, purchase, expense, payment must auto-create journal entries |
| **Accounts Receivable Ledger** | 🔴 Critical | Per-customer outstanding tracking with aging |
| **Accounts Payable Ledger** | 🔴 Critical | Per-supplier outstanding tracking with aging |
| **Opening Balance Entry** | 🔴 Critical | For migrating existing businesses |
| **Closing Entries (Year-End)** | 🔴 Critical | Fiscal year closing with retained earnings |
| **Cost Center Tracking** | 🟡 Medium | For departmental accounting |
| **Multi-Currency Accounting** | 🟡 Medium | For import/export businesses |

### 4.2 🔴 Credit Note / Debit Note System (CRITICAL for IRD)

IRD mandates that **invoices cannot be edited after issuance**. Returns, corrections, and adjustments must use:

| Document | Purpose | Status |
|----------|---------|--------|
| **Credit Note** | Sales return / price reduction / discount after sale | ❌ Missing |
| **Debit Note** | Purchase return / price increase notification | ❌ Missing |
| **Return Management** | Track product returns, restocking, refunds | ❌ Missing |

### 4.3 🔴 Bank & Cash Management

| Feature | Priority | Description |
|---------|----------|-------------|
| **Bank Accounts Register** | 🔴 Critical | Multiple bank accounts per company |
| **Cash Book** | 🔴 Critical | Day-to-day cash transactions |
| **Bank Reconciliation** | 🟠 High | Match bank statements with system records |
| **Cheque Management** | 🟠 High | Issue/receive cheque tracking, post-dated cheques |
| **Payment Voucher** | 🔴 Critical | Standard payment voucher generation |
| **Receipt Voucher** | 🔴 Critical | Standard receipt voucher generation |
| **Bank Statement Import** | 🟡 Medium | CSV/Excel import of bank statements |
| **Petty Cash Management** | 🟡 Medium | Small expense tracking with limits |

### 4.4 🟠 Customer & Supplier Master

Current system stores customer/supplier info as inline text on each bill/purchase. This is a major limitation.

| Feature | Priority | Description |
|---------|----------|-------------|
| **Customer Master Database** | 🟠 High | Dedicated customer entity with PAN, address, credit limit, payment terms |
| **Supplier/Vendor Master** | 🟠 High | Dedicated supplier entity with PAN, address, payment terms |
| **Customer Ledger** | 🟠 High | Complete transaction history per customer |
| **Supplier Ledger** | 🟠 High | Complete transaction history per supplier |
| **Credit Limit Management** | 🟡 Medium | Set and enforce credit limits per customer |
| **Customer Groups/Categories** | 🟡 Medium | Wholesale, retail, government, etc. |
| **Customer/Supplier Statements** | 🟠 High | Generate account statements to send |
| **Aging Reports** | 🟠 High | 30/60/90/120 day outstanding reports |

### 4.5 🟠 Payment Methods & Tracking

| Feature | Priority | Description |
|---------|----------|-------------|
| **Payment Method Master** | 🟠 High | Cash, Bank Transfer, eSewa, Khalti, IME Pay, Cheque, etc. |
| **Payment Gateway Integration** | 🟡 Medium | eSewa, Khalti, FonePay for online payments |
| **Payment Reference Tracking** | 🟠 High | Track transaction IDs for each payment |
| **Advance Payment Management** | 🟠 High | Track customer advances/deposits |
| **Payment Allocation** | 🟠 High | Allocate one payment across multiple invoices |

---

## 5. Missing Modules — Accounting & Finance

### 5.1 🔴 Financial Statements (Nepal Accounting Standards)

| Statement | Required By | Status |
|-----------|-------------|--------|
| **Balance Sheet (Statement of Financial Position)** | NAS, IRD, Companies Act | ❌ Missing |
| **Income Statement (Profit & Loss)** | NAS, IRD | ⚠️ Basic calculation exists (not ledger-based) |
| **Cash Flow Statement** | NAS (for companies with turnover > Rs. 30 lakhs) | ❌ Missing |
| **Statement of Changes in Equity** | NAS (for larger companies) | ❌ Missing |
| **Notes to Financial Statements** | NAS | ❌ Missing |

### 5.2 🔴 Tax Management

| Feature | Priority | Description |
|---------|----------|-------------|
| **VAT Computation** | 🔴 Critical | Automated monthly VAT liability calculation (Output VAT - Input VAT) |
| **VAT Return Data Export** | 🔴 Critical | Generate data matching IRD monthly VAT return form |
| **TDS Register** | 🔴 Critical | Track all TDS deducted and deposited |
| **TDS Return Data** | 🔴 Critical | Generate data for TDS returns (Section 88, 89, 95Ka) |
| **Tax Calendar Alerts** | 🟠 High | Remind filing deadlines (VAT: 25th of next month, TDS: 25th of next month) |
| **Estimated Tax Installments** | 🟡 Medium | Track quarterly advance income tax payments |
| **Tax Audit Support** | 🟡 Medium | Generate data packets for tax audits |

### 5.3 🟠 Fixed Asset Management

| Feature | Priority | Description |
|---------|----------|-------------|
| **Asset Register** | 🟠 High | Track all fixed assets (furniture, equipment, vehicles, etc.) |
| **Depreciation Calculation** | 🟠 High | Per Nepal tax law: Diminishing balance method, rates as per IRD schedule |
| **Asset Categories** | 🟠 High | Group A (5%), B (25%), C (20%), D (15%), E (Class-wise per IRD) |
| **Asset Disposal** | 🟡 Medium | Track sale/write-off of assets with gain/loss calculation |
| **Asset Maintenance Log** | 🟡 Medium | Track maintenance history |

### 5.4 🟠 Budgeting & Forecasting

| Feature | Priority | Description |
|---------|----------|-------------|
| **Annual Budget Creation** | 🟡 Medium | Set budgets per account/department |
| **Budget vs Actual Comparison** | 🟡 Medium | Monthly/quarterly comparisons |
| **Variance Analysis** | 🟡 Medium | Identify over/under-spending |
| **Cash Flow Forecasting** | 🟡 Medium | Predict future cash position |

---

## 6. Missing Modules — Inventory & Supply Chain

### 6.1 🟠 Advanced Inventory Management

| Feature | Priority | Current Status |
|---------|----------|---------------|
| **Batch/Lot Tracking** | 🟠 High | ❌ Missing — essential for pharma, food, electronics |
| **Expiry Date Tracking** | 🟠 High | ❌ Missing — mandatory for perishables |
| **Serial Number Management** | ⚠️ Partial | Only on warranty items, not general |
| **Multiple Warehouse/Location** | 🟠 High | ❌ Missing — only single stock per product |
| **Stock Transfer Between Locations** | 🟠 High | ❌ Not available |
| **Stock Adjustment/Write-Off** | 🟠 High | ❌ No manual stock adjustment mechanism |
| **Physical Stock Count / Stock Take** | 🟠 High | ❌ No stock take feature |
| **Reorder Level Automation** | 🟡 Medium | Low stock alert exists but no auto-reorder |
| **FIFO/LIFO/Weighted Avg Costing** | 🟠 High | ❌ No inventory valuation method |
| **Goods Received Note (GRN)** | 🟡 Medium | ❌ Purchases directly update stock |
| **Delivery Challan** | 🟡 Medium | ❌ Not available |
| **Stock Aging Report** | 🟡 Medium | ❌ How long products have been in stock |
| **Barcode Label Printing** | 🟡 Medium | ❌ Barcode field exists but no label printing |

### 6.2 🟡 Manufacturing / Assembly (For Medium-Large Scale)

| Feature | Priority | Description |
|---------|----------|-------------|
| **Bill of Materials (BOM)** | 🟡 Medium | Define raw materials needed for a product |
| **Work Orders** | 🟡 Medium | Track manufacturing orders |
| **Production Tracking** | 🟡 Medium | Track production progress |
| **Raw Material Consumption** | 🟡 Medium | Auto-deduct raw materials on production |

---

## 7. Missing Modules — HR & Payroll Compliance

### 7.1 Nepal Labor Law Compliance (श्रम ऐन, 2074)

| Requirement | Current Status | What's Needed |
|-------------|---------------|---------------|
| **SSF (Social Security Fund) Integration** | ⚠️ Basic calculation | Must calculate per current SSF rates: Employee 11%, Employer 20% of basic |
| **SSF Contribution Reporting** | ❌ Missing | Monthly SSF contribution report for submission |
| **Minimum Wage Enforcement** | ❌ Missing | Government sets minimum wage (Rs. 17,300 basic + Rs. 4,000 dearness as of 2081/82) |
| **Overtime Calculation** | ❌ Missing | 1.5x rate per Labor Act |
| **Leave Management** | ❌ Missing | Annual leave (18 days), sick leave (12 days), public holidays (13 days per year) |
| **Leave Encashment** | ❌ Missing | Unused leave payout |
| **Provident Fund (PF)** | ❌ Missing | For businesses with 10+ employees |
| **Gratuity Calculation** | ❌ Missing | For employees serving 3+ years |
| **Festival Bonus (Dashain Bonus)** | ⚠️ Via bonus field | Must be one-month basic salary per Labor Act |
| **Employee Contract Management** | ❌ Missing | Contract types: permanent, contract, daily-wage |
| **Termination Process** | ❌ Missing | Termination benefits calculation per Labor Act |
| **Payslip Generation (PDF)** | ❌ Missing | Formal payslip for employees |
| **Annual Salary Certificate** | ❌ Missing | For employee tax filing |

### 7.2 Advanced HR Needs

| Feature | Priority | Description |
|---------|----------|-------------|
| **Leave Application & Approval** | 🟠 High | Employee self-service leave requests |
| **Holiday Calendar** | 🟠 High | Nepal public holidays per year |
| **Employee Self-Service Portal** | 🟡 Medium | Employees can view payslips, attendance, apply leave |
| **Document Expiry Tracking** | 🟡 Medium | Track when employee documents expire |
| **Performance Review** | 🟡 Medium | Periodic performance evaluation system |
| **Overtime Policy Configuration** | 🟠 High | Configure OT rules, auto-calculate |
| **Biometric/GPS Attendance Integration** | 🟡 Medium | Import from biometric devices |
| **Branch-wise Attendance** | 🟡 Medium | For multi-location businesses |

---

## 8. Missing Modules — Enterprise & Scaling

### 8.1 Multi-Branch / Multi-Location

| Feature | Priority | Description |
|---------|----------|-------------|
| **Branch Management** | 🟠 High | Define multiple branches/locations |
| **Branch-wise Reporting** | 🟠 High | P&L, sales, expenses per branch |
| **Inter-Branch Transfer** | 🟡 Medium | Transfer stock/funds between branches |
| **Consolidated Reporting** | 🟡 Medium | Company-wide consolidated reports |

### 8.2 E-Commerce & POS Integration

| Feature | Priority | Description |
|---------|----------|-------------|
| **Point of Sale (POS) Mode** | 🟠 High | Quick billing interface for retail |
| **Receipt Printing (Thermal)** | 🟠 High | 80mm/58mm thermal receipt printing |
| **Barcode Scanner Support** | 🟠 High | Scan-to-add-item in billing |
| **Customer Display** | 🟡 Medium | Show running total on customer-facing screen |
| **Cash Drawer Integration** | 🟡 Medium | Trigger cash drawer open |
| **Daily POS Summary** | 🟠 High | End-of-day cash/card reconciliation |

### 8.3 Document Management

| Feature | Priority | Description |
|---------|----------|-------------|
| **Purchase Order (PO)** | 🟡 Medium | Formal POs to suppliers |
| **Delivery Challan** | 🟡 Medium | Goods delivery document |
| **Proforma Invoice** | 🟡 Medium | Pre-sale invoice for quotation purposes |
| **Goods Received Note** | 🟡 Medium | Document goods received from supplier |
| **Return Note** | 🟠 High | Document for sales/purchase returns |

### 8.4 Communication & Notifications

| Feature | Priority | Description |
|---------|----------|-------------|
| **Email Notifications** | 🟠 High | Invoice emails, payment reminders |
| **WhatsApp Integration** | 🟡 Medium | Send invoices via WhatsApp (popular in Nepal) |
| **SMS API Integration** | 🟠 High | Actual SMS sending (Sparrow SMS, Aakash SMS) |
| **In-App Notifications** | ✅ Basic exists | Enhance with more triggers |
| **Payment Reminder Automation** | 🟠 High | Auto-send reminders before/after due date |

---

## 9. Existing Module Gaps — What Needs Improvement

### 9.1 Billing Module Improvements

| Gap | Severity | Details |
|-----|----------|---------|
| Customer is inline text, not a linked entity | 🟠 High | Repeat customers must re-enter info every time |
| No buyer PAN/VAT field | 🔴 Critical | Mandatory for IRD tax invoices |
| No invoice locking after generation | 🔴 Critical | IRD requires invoices to be immutable |
| No credit note support | 🔴 Critical | Must issue credit notes instead of editing |
| No Bikram Sambat date display | 🔴 Critical | IRD requires BS dates |
| No amount in words (Nepali) | 🔴 Critical | IRD requires amount in Devanagari words |
| No QR code on invoice | 🟡 Medium | Becoming standard practice |
| No multiple tax rate support per item | 🟡 Medium | Some items VAT-exempt, some 13% |
| No discount reasons/authorization | 🟡 Medium | For audit trail |
| No proforma invoice type | 🟡 Medium | Common business need |
| No recurring invoice support | 🟡 Medium | For subscription businesses |
| No multi-currency invoice | 🟡 Medium | For export businesses |

### 9.2 Purchase Module Improvements

| Gap | Severity | Details |
|-----|----------|---------|
| Supplier is inline text, not linked entity | 🟠 High | Same problem as billing |
| No supplier PAN for input VAT credit | 🔴 Critical | Must track supplier PAN for VAT returns |
| No purchase order workflow | 🟡 Medium | PO → GRN → Purchase Invoice flow |
| No purchase return / debit note | 🔴 Critical | For returning goods to supplier |
| No input VAT tracking | 🔴 Critical | For VAT credit claims |

### 9.3 Reporting Module Improvements

| Gap | Severity | Details |
|-----|----------|---------|
| Reports are calculation-based, not ledger-based | 🔴 Critical | Will not match proper accounting standards |
| No VAT return report | 🔴 Critical | Monthly VAT filing data |
| No TDS return report | 🔴 Critical | Monthly TDS filing data |
| No aging report (receivables/payables) | 🟠 High | Critical for cash flow management |
| No balance sheet | 🔴 Critical | Fundamental financial statement |
| No cash flow statement | 🟠 High | Required by NAS for larger businesses |
| No party-wise reports | 🟠 High | Customer-wise, supplier-wise analysis |
| No comparison reports (YoY, MoM) | 🟡 Medium | For trend analysis |
| No custom report builder | 🟡 Medium | Let users create custom reports |
| No Nepali fiscal year (Shrawan-Ashadh) filtering | 🔴 Critical | Must support BS fiscal year |

### 9.4 Salary/HR Module Improvements

| Gap | Severity | Details |
|-----|----------|---------|
| No payslip PDF generation | 🟠 High | Standard HR requirement |
| No leave management | 🟠 High | Tracking leave balance is essential |
| No overtime calculation | 🟡 Medium | Need for manufacturing/retail |
| SSF rates hardcoded | 🟡 Medium | Should be configurable |
| No annual salary summary for tax filing | 🟠 High | Employees need this for personal tax returns |
| TDS calculation is basic | 🟠 High | Must follow Nepal income tax slabs correctly |

### 9.5 CRM Module Improvements

| Gap | Severity | Details |
|-----|----------|---------|
| No email integration | 🟡 Medium | Send/receive emails within CRM |
| No activity timeline | 🟡 Medium | Log all interactions chronologically |
| No quotation linking | 🟡 Medium | Link CRM deals to quotations/bills |
| No lead scoring | 🟡 Medium | Auto-prioritize leads |
| No follow-up reminders | 🟠 High | Scheduled reminders for follow-ups |

---

## 10. Nepal-Specific Localization Needs

### 10.1 Bikram Sambat Calendar (विक्रम सम्वत)

This is **non-negotiable** for any Nepal business software.

| Feature | Priority | Description |
|---------|----------|-------------|
| **BS Date Picker** | 🔴 Critical | All date fields must support BS date input |
| **BS-AD Conversion** | 🔴 Critical | Convert between Bikram Sambat and Gregorian |
| **BS Date Display** | 🔴 Critical | Display dates in BS format (2082/11/14) throughout |
| **Nepali Fiscal Year** | 🔴 Critical | Shrawan 1 to Ashadh 31 (e.g., 2082/83) |
| **Fiscal Year-based Reporting** | 🔴 Critical | All financial reports must align to Nepal FY |
| **Nepali Month Names** | 🔴 Critical | बैशाख, जेठ, आषाढ, श्रावण, भदौ, आश्विन, कात्तिक, मंसिर, पुष, माघ, फागुन, चैत्र |

### 10.2 Nepali Language Support

| Feature | Priority | Description |
|---------|----------|-------------|
| **Bilingual UI (Nepali/English)** | 🟠 High | Toggle between English and Nepali interface |
| **Nepali Number Formatting** | 🟡 Medium | Option to display in Devanagari numerals (१,२,३) |
| **Amount in Nepali Words** | 🔴 Critical | "रु. पाँच हजार तीन सय पचास मात्र" |
| **Nepali Invoice Template** | 🟠 High | IRD-compliant invoice in Nepali |
| **Unicode/Devanagari Input Support** | 🟡 Medium | Preeti/Traditional keyboard support |

### 10.3 Nepal Payment Ecosystem

| Feature | Priority | Description |
|---------|----------|-------------|
| **eSewa Integration** | 🟡 Medium | Most popular digital wallet in Nepal |
| **Khalti Integration** | 🟡 Medium | Second most popular |
| **FonePay Integration** | 🟡 Medium | Bank-linked QR payment |
| **ConnectIPS** | 🟡 Medium | NRB's interbank transfer system |
| **IME Pay Integration** | 🟡 Medium | Popular remittance-linked wallet |

### 10.4 Nepal-Specific Business Rules

| Feature | Priority | Description |
|---------|----------|-------------|
| **Public Holiday Calendar** | 🟠 High | Dashain, Tihar, Holi, etc. — affects HR & billing |
| **Saturday as Weekly Holiday** | ⚠️ Should default | Nepal work week is Sun-Fri |
| **Number Format: Rs. 1,00,000** | 🟡 Medium | Nepali lakhs/crore formatting (Indian system) |
| **Government Tender/Contract Support** | 🟡 Medium | Common business type in Nepal |

---

## 11. Security, Audit & Data Integrity

### 11.1 Audit Trail (🔴 CRITICAL for compliance)

| Feature | Priority | Description |
|---------|----------|-------------|
| **Activity Log** | 🔴 Critical | Log every create/update/delete with who, when, what changed |
| **Invoice Change Log** | 🔴 Critical | IRD requires tracking all invoice modifications |
| **Login History** | 🟠 High | Track login/logout with IP address |
| **Failed Login Tracking** | 🟠 High | Security audit requirement |
| **Data Export Log** | 🟡 Medium | Track who exported what data |
| **Report Access Log** | 🟡 Medium | Track report generation |

### 11.2 Data Security

| Feature | Priority | Description |
|---------|----------|-------------|
| **Two-Factor Authentication (2FA)** | 🟠 High | OTP or authenticator app |
| **Session Management** | 🟠 High | View/revoke active sessions |
| **IP Whitelisting** | 🟡 Medium | Restrict access by IP |
| **Data Encryption at Rest** | 🟡 Medium | Encrypt sensitive data in DB |
| **Password Policy Configuration** | 🟡 Medium | Minimum length, complexity rules |
| **Auto-Logout on Inactivity** | 🟡 Medium | Configurable timeout |

### 11.3 Backup & Recovery

| Feature | Priority | Description |
|---------|----------|-------------|
| **Automated Database Backup** | 🟠 High | Daily/weekly automated backups |
| **Manual Backup Trigger** | 🟠 High | Admin can trigger manual backup |
| **Cloud Backup Support** | 🟡 Medium | Store backups in cloud storage |
| **Data Restore Mechanism** | 🟠 High | Restore from backup point |
| **Data Retention Policy** | 🟠 High | IRD requires 5-year data retention |

---

## 12. Technical Infrastructure Gaps

### 12.1 Performance & Scalability

| Gap | Priority | Description |
|-----|----------|-------------|
| **No Caching Layer** | 🟡 Medium | Redis/Memcached for frequently accessed data |
| **No Queue System** | 🟡 Medium | Background job processing for PDF generation, emails |
| **No Database Indexing Strategy** | 🟡 Medium | Need compound indexes for common queries |
| **No API Rate Limiting** | 🟡 Medium | Prevent API abuse |
| **No CDN for Assets** | 🟡 Low | For production performance |

### 12.2 Testing & Quality

| Gap | Priority | Description |
|-----|----------|-------------|
| **No Automated Tests** | 🟠 High | Unit, feature, and integration tests |
| **No API Documentation** | 🟠 High | Swagger/OpenAPI documentation |
| **No Error Monitoring** | 🟡 Medium | Sentry or similar for production error tracking |
| **No CI/CD Pipeline** | 🟡 Medium | Automated testing and deployment |

### 12.3 User Experience

| Gap | Priority | Description |
|-----|----------|-------------|
| **No Mobile Responsive Optimization** | 🟡 Medium | Verify all views work on mobile |
| **No PWA Support** | 🟡 Medium | Installable as mobile app |
| **No Offline Mode** | 🟡 Low | Work without internet |
| **No Dark Mode Toggle** | 🟡 Low | Already partially supported |
| **No Onboarding/Tutorial** | 🟡 Medium | First-time user guidance |
| **No Keyboard Shortcuts** | 🟡 Low | Power user productivity |
| **No Global Search** | 🟡 Medium | Search across all modules |

---

## 13. Priority Roadmap

### Phase 1: IRD Compliance (CRITICAL — Do First) 🔴

*Without these, the software cannot be legally used by VAT-registered businesses in Nepal.*

| # | Task | Effort | Impact |
|---|------|--------|--------|
| 1 | **Bikram Sambat Calendar Integration** | 2-3 weeks | All date fields, reports, fiscal year |
| 2 | **Buyer PAN Field on Invoices** | 2-3 days | Mandatory for tax invoices |
| 3 | **IRD-Compliant Invoice Format** | 1 week | All mandatory fields, amount in words |
| 4 | **Invoice Immutability** | 1 week | Lock invoices after generation, add print counter |
| 5 | **Credit Note / Debit Note System** | 2 weeks | Replace invoice editing with CN/DN |
| 6 | **VAT Input/Output Tracking** | 1-2 weeks | Track VAT on purchases and sales separately |
| 7 | **Sales Register / Purchase Register** | 1 week | IRD-mandated registers |
| 8 | **Fiscal Year Invoice Numbering** | 3-4 days | Reset numbering per fiscal year with FY prefix |
| 9 | **VAT Return Data Generation** | 1 week | Monthly VAT return data in IRD format |
| 10 | **Audit Trail / Activity Logging** | 1 week | Log all data changes |

**Estimated Time: 8-12 weeks**

### Phase 2: Core Accounting (HIGH — Essential for Accountants) 🟠

| # | Task | Effort | Impact |
|---|------|--------|--------|
| 1 | **Chart of Accounts** | 1-2 weeks | Foundation of accounting |
| 2 | **Double-Entry Journal System** | 2-3 weeks | Auto-journal from all transactions |
| 3 | **General Ledger** | 1 week | Ledger view per account |
| 4 | **Trial Balance** | 3-4 days | Auto-generated from journals |
| 5 | **Balance Sheet** | 1 week | Statement of financial position |
| 6 | **Cash Flow Statement** | 1 week | Cash flow from operations/investing/financing |
| 7 | **Bank & Cash Management** | 2 weeks | Bank accounts, reconciliation, vouchers |
| 8 | **Customer Master Database** | 1 week | Dedicated customer entity with PAN, ledger |
| 9 | **Supplier Master Database** | 1 week | Dedicated supplier entity with PAN, ledger |
| 10 | **TDS Management** | 1-2 weeks | Track all TDS deductions, certificates |
| 11 | **Fixed Asset Register + Depreciation** | 1-2 weeks | Asset tracking per IRD depreciation rates |

**Estimated Time: 14-20 weeks**

### Phase 3: Business Operations (MEDIUM — Competitive Features) 🟡

| # | Task | Effort | Impact |
|---|------|--------|--------|
| 1 | **POS Mode** | 2-3 weeks | Quick retail billing |
| 2 | **Leave Management** | 1-2 weeks | Leave types, balances, approvals |
| 3 | **Payslip PDF Generation** | 3-4 days | Formal payslips |
| 4 | **Advanced Inventory** (Batch, Expiry, Multi-location) | 3-4 weeks | For larger businesses |
| 5 | **Return Management** | 1-2 weeks | Sales and purchase returns |
| 6 | **Stock Adjustment & Stock Take** | 1 week | Manual adjustments, physical count |
| 7 | **Payment Reminders** | 1 week | Automated payment reminder system |
| 8 | **Email Integration** | 1 week | Send invoices via email |
| 9 | **SMS API Integration** | 3-5 days | Sparrow SMS / Aakash SMS |
| 10 | **Aging Reports** | 3-4 days | Receivable & payable aging |
| 11 | **Budgeting** | 2 weeks | Budget creation & comparison |
| 12 | **Multi-Branch Support** | 3-4 weeks | For businesses with multiple locations |

**Estimated Time: 16-24 weeks**

### Phase 4: Enterprise & Scale (LONG-TERM — For Growth) 🔵

| # | Task | Effort |
|---|------|--------|
| 1 | Nepali Language (Bilingual UI) | 3-4 weeks |
| 2 | Payment Gateway Integration (eSewa, Khalti) | 2-3 weeks |
| 3 | WhatsApp Business Integration | 1-2 weeks |
| 4 | Automated Testing Suite | 4-6 weeks |
| 5 | API Documentation (Swagger) | 1 week |
| 6 | Mobile App (React Native/Flutter) | 8-12 weeks |
| 7 | Custom Report Builder | 3-4 weeks |
| 8 | Manufacturing Module (BOM) | 4-6 weeks |
| 9 | IRD Real-Time Sync (RD-ATP) | 4-6 weeks |
| 10 | PWA Support | 1-2 weeks |

---

## 14. Competitive Landscape in Nepal

### Existing Software in Nepal Market

| Software | Type | Strengths | Autocare Must Match |
|----------|------|-----------|----------------------|
| **Vyapar (India/Nepal)** | Billing + Inventory | Simple UI, GST/VAT support, offline mode, thermal print | POS mode, thermal receipt, offline |
| **Swastik Billing** | Nepal-specific billing | IRD-approved CBMS, BS dates, Nepali invoice | CBMS compliance, BS calendar |
| **Mero Billing (Nepal)** | Cloud billing | BS dates, VAT return, IRD compliance | All IRD features |
| **Tally (India)** | Full accounting | Double-entry, taxation, payroll, inventory | Complete accounting module |
| **ERPNext** | Open-source ERP | Manufacturing, HR, accounting, CRM | Enterprise features |
| **FAMAS (Nepal)** | Government-approved | IRD-compliant, used by banks | Banking integration |

### Autocare's Competitive Advantages

1. Modern tech stack (Laravel 11, Alpine.js, Tailwind)
2. Multi-tenant SaaS architecture from day one
3. REST API ready for mobile/integrations
4. EMI management (unique differentiator)
5. Warranty management (unique differentiator)
6. CRM built-in (most Nepal billing software lacks this)
7. Beautiful modern UI vs. legacy competitors

### Autocare's Competitive Disadvantages

1. No IRD compliance (biggest blocker)
2. No real accounting (no double-entry, no ledger)
3. No Bikram Sambat calendar
4. No POS mode for retail
5. English-only interface
6. No IRD approval/certification

---

## 15. Summary Scorecard

### Current Readiness Assessment

| Category | Score | Max | Status |
|----------|-------|-----|--------|
| **Billing & Invoicing** | 6/10 | 10 | Good base, missing IRD compliance |
| **IRD/Tax Compliance** | 1/10 | 10 | 🔴 Critical — Nearly zero compliance |
| **Accounting** | 1/10 | 10 | 🔴 Critical — No accounting module |
| **Inventory Management** | 5/10 | 10 | Basic stock tracking only |
| **HR & Payroll** | 4/10 | 10 | Fair, missing leave & labor law compliance |
| **Nepal Localization** | 2/10 | 10 | Timezone OK, everything else missing |
| **Reporting** | 5/10 | 10 | Good variety, not ledger-based |
| **Security & Audit** | 3/10 | 10 | RBAC OK, no audit trail |
| **CRM & Communication** | 5/10 | 10 | Good CRM, SMS pending |
| **Enterprise Readiness** | 3/10 | 10 | Multi-tenant OK, no multi-branch |
| **User Experience** | 7/10 | 10 | Nice UI, needs POS & mobile |
| **API & Integration** | 6/10 | 10 | Good API, no 3rd party integrations |
| **OVERALL** | **48/120** | **120** | **40% — Not yet industry-ready** |

### What Would Make It Industry-Ready

To reach **80%+ (industry-ready)** score:

1. ✅ Complete Phase 1 (IRD Compliance) → **+18 points**
2. ✅ Complete Phase 2 (Accounting) → **+20 points**
3. ✅ Complete Phase 3 (Operations) → **+12 points**
4. Result: **98/120 = 82%** = Industry-Ready

### The Critical Path

```
Current (40%) → Phase 1: IRD Compliance (55%) → Phase 2: Accounting (72%) → Phase 3: Operations (82%) → Phase 4: Enterprise (90%+)
```

---

## 16. Quick Reference: IRD Compliance Checklist

Use this as a development checklist. Every item must be YES before launching for VAT-registered businesses:

- [ ] Bikram Sambat dates on all invoices
- [ ] Buyer PAN/VAT number field
- [ ] Seller PAN/VAT on invoice header
- [ ] HS Code for each product on invoice
- [ ] Invoice amount in Nepali words
- [ ] Sequential invoice numbers (no gaps)
- [ ] Fiscal year-based invoice numbering
- [ ] Invoice print count tracking
- [ ] Invoice immutability after generation
- [ ] Credit Note for returns/corrections
- [ ] Debit Note for purchase returns
- [ ] VAT clearly shown as "मूल्य अभिवृद्धि कर 13%"
- [ ] Sales Register (बिक्री खाता)
- [ ] Purchase Register (खरिद खाता)
- [ ] VAT Return data export
- [ ] TDS deduction tracking
- [ ] TDS deposit tracking
- [ ] Daily sales summary
- [ ] 5-year data retention
- [ ] Audit trail for all changes
- [ ] Cannot delete any posted invoice
- [ ] Cancelled invoices preserve number

---

*This document should be treated as a living roadmap. Priorities may shift based on market feedback, regulatory changes, and business strategy. The Phase 1 (IRD Compliance) items are non-negotiable and should be the immediate focus.*
