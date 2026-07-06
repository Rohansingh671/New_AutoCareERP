<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Permission extends Model
{
    use HasFactory;

    protected $fillable = [
        'module',
        'action',
        'slug',
        'label',
        'group',
    ];

    public function roles()
    {
        return $this->belongsToMany(Role::class, 'role_permission')->withTimestamps();
    }

    /**
     * Get all permissions grouped by their group (Sales, Inventory, etc.)
     */
    public static function getAllGrouped(): array
    {
        return static::orderBy('group')->orderBy('module')->orderBy('action')
            ->get()
            ->groupBy('group')
            ->toArray();
    }

    /**
     * Get predefined permissions list
     */
    public static function getPermissionDefinitions(): array
    {
        return [
            // Dashboard
            ['module' => 'dashboard', 'action' => 'view', 'slug' => 'dashboard.view', 'label' => 'View Dashboard', 'group' => 'General'],

            // Bills
            ['module' => 'bills', 'action' => 'view', 'slug' => 'bills.view', 'label' => 'View Bills', 'group' => 'Sales'],
            ['module' => 'bills', 'action' => 'create', 'slug' => 'bills.create', 'label' => 'Create Bills', 'group' => 'Sales'],
            ['module' => 'bills', 'action' => 'edit', 'slug' => 'bills.edit', 'label' => 'Edit Bills', 'group' => 'Sales'],
            ['module' => 'bills', 'action' => 'delete', 'slug' => 'bills.delete', 'label' => 'Cancel/Delete Bills', 'group' => 'Sales'],
            ['module' => 'bills', 'action' => 'pdf', 'slug' => 'bills.pdf', 'label' => 'Generate Bill PDF', 'group' => 'Sales'],
            ['module' => 'bills', 'action' => 'payment', 'slug' => 'bills.payment', 'label' => 'Record Bill Payments', 'group' => 'Sales'],

            // Quotations
            ['module' => 'quotations', 'action' => 'view', 'slug' => 'quotations.view', 'label' => 'View Quotations', 'group' => 'Sales'],
            ['module' => 'quotations', 'action' => 'create', 'slug' => 'quotations.create', 'label' => 'Create Quotations', 'group' => 'Sales'],
            ['module' => 'quotations', 'action' => 'edit', 'slug' => 'quotations.edit', 'label' => 'Edit Quotations', 'group' => 'Sales'],
            ['module' => 'quotations', 'action' => 'delete', 'slug' => 'quotations.delete', 'label' => 'Delete Quotations', 'group' => 'Sales'],
            ['module' => 'quotations', 'action' => 'convert', 'slug' => 'quotations.convert', 'label' => 'Convert Quotation to Bill', 'group' => 'Sales'],

            // Products
            ['module' => 'products', 'action' => 'view', 'slug' => 'products.view', 'label' => 'View Products', 'group' => 'Inventory'],
            ['module' => 'products', 'action' => 'create', 'slug' => 'products.create', 'label' => 'Create Products', 'group' => 'Inventory'],
            ['module' => 'products', 'action' => 'edit', 'slug' => 'products.edit', 'label' => 'Edit Products', 'group' => 'Inventory'],
            ['module' => 'products', 'action' => 'delete', 'slug' => 'products.delete', 'label' => 'Delete Products', 'group' => 'Inventory'],

            // Categories
            ['module' => 'categories', 'action' => 'view', 'slug' => 'categories.view', 'label' => 'View Categories', 'group' => 'Inventory'],
            ['module' => 'categories', 'action' => 'manage', 'slug' => 'categories.manage', 'label' => 'Manage Categories', 'group' => 'Inventory'],

            // Purchases
            ['module' => 'purchases', 'action' => 'view', 'slug' => 'purchases.view', 'label' => 'View Purchases', 'group' => 'Inventory'],
            ['module' => 'purchases', 'action' => 'create', 'slug' => 'purchases.create', 'label' => 'Create Purchases', 'group' => 'Inventory'],
            ['module' => 'purchases', 'action' => 'edit', 'slug' => 'purchases.edit', 'label' => 'Edit Purchases', 'group' => 'Inventory'],
            ['module' => 'purchases', 'action' => 'delete', 'slug' => 'purchases.delete', 'label' => 'Delete Purchases', 'group' => 'Inventory'],

            // Expenses
            ['module' => 'expenses', 'action' => 'view', 'slug' => 'expenses.view', 'label' => 'View Expenses', 'group' => 'Finance'],
            ['module' => 'expenses', 'action' => 'create', 'slug' => 'expenses.create', 'label' => 'Create Expenses', 'group' => 'Finance'],
            ['module' => 'expenses', 'action' => 'edit', 'slug' => 'expenses.edit', 'label' => 'Edit Expenses', 'group' => 'Finance'],
            ['module' => 'expenses', 'action' => 'delete', 'slug' => 'expenses.delete', 'label' => 'Delete Expenses', 'group' => 'Finance'],

            // Income
            ['module' => 'incomes', 'action' => 'view', 'slug' => 'incomes.view', 'label' => 'View Income', 'group' => 'Finance'],
            ['module' => 'incomes', 'action' => 'create', 'slug' => 'incomes.create', 'label' => 'Create Income', 'group' => 'Finance'],
            ['module' => 'incomes', 'action' => 'edit', 'slug' => 'incomes.edit', 'label' => 'Edit Income', 'group' => 'Finance'],
            ['module' => 'incomes', 'action' => 'delete', 'slug' => 'incomes.delete', 'label' => 'Delete Income', 'group' => 'Finance'],

            // EMI
            ['module' => 'emis', 'action' => 'view', 'slug' => 'emis.view', 'label' => 'View EMI', 'group' => 'Finance'],
            ['module' => 'emis', 'action' => 'create', 'slug' => 'emis.create', 'label' => 'Create EMI', 'group' => 'Finance'],
            ['module' => 'emis', 'action' => 'edit', 'slug' => 'emis.edit', 'label' => 'Edit EMI', 'group' => 'Finance'],
            ['module' => 'emis', 'action' => 'payment', 'slug' => 'emis.payment', 'label' => 'Record EMI Payments', 'group' => 'Finance'],

            // Employees
            ['module' => 'employees', 'action' => 'view', 'slug' => 'employees.view', 'label' => 'View Employees', 'group' => 'HR'],
            ['module' => 'employees', 'action' => 'create', 'slug' => 'employees.create', 'label' => 'Create Employees', 'group' => 'HR'],
            ['module' => 'employees', 'action' => 'edit', 'slug' => 'employees.edit', 'label' => 'Edit Employees', 'group' => 'HR'],
            ['module' => 'employees', 'action' => 'delete', 'slug' => 'employees.delete', 'label' => 'Delete Employees', 'group' => 'HR'],

            // Salaries
            ['module' => 'salaries', 'action' => 'view', 'slug' => 'salaries.view', 'label' => 'View Salaries', 'group' => 'HR'],
            ['module' => 'salaries', 'action' => 'create', 'slug' => 'salaries.create', 'label' => 'Create/Generate Salaries', 'group' => 'HR'],
            ['module' => 'salaries', 'action' => 'edit', 'slug' => 'salaries.edit', 'label' => 'Edit Salaries', 'group' => 'HR'],
            ['module' => 'salaries', 'action' => 'pay', 'slug' => 'salaries.pay', 'label' => 'Mark Salaries as Paid', 'group' => 'HR'],

            // Attendance
            ['module' => 'attendance', 'action' => 'view', 'slug' => 'attendance.view', 'label' => 'View Attendance', 'group' => 'HR'],
            ['module' => 'attendance', 'action' => 'manage', 'slug' => 'attendance.manage', 'label' => 'Manage Attendance', 'group' => 'HR'],

            // Departments
            ['module' => 'departments', 'action' => 'view', 'slug' => 'departments.view', 'label' => 'View Departments', 'group' => 'HR'],
            ['module' => 'departments', 'action' => 'manage', 'slug' => 'departments.manage', 'label' => 'Manage Departments', 'group' => 'HR'],

            // Shifts
            ['module' => 'shifts', 'action' => 'view', 'slug' => 'shifts.view', 'label' => 'View Shifts', 'group' => 'HR'],
            ['module' => 'shifts', 'action' => 'manage', 'slug' => 'shifts.manage', 'label' => 'Manage Shifts', 'group' => 'HR'],

            // Reports
            ['module' => 'reports', 'action' => 'view', 'slug' => 'reports.view', 'label' => 'View Reports', 'group' => 'Reports'],
            ['module' => 'reports', 'action' => 'export', 'slug' => 'reports.export', 'label' => 'Export Reports (PDF/Excel)', 'group' => 'Reports'],
            ['module' => 'cash-flow', 'action' => 'view', 'slug' => 'cash-flow.view', 'label' => 'View Cash Flow Statement', 'group' => 'Reports'],
            ['module' => 'ratio-analysis', 'action' => 'view', 'slug' => 'ratio-analysis.view', 'label' => 'View Ratio Analysis', 'group' => 'Reports'],
            ['module' => 'financial-report-packs', 'action' => 'view', 'slug' => 'financial-report-packs.view', 'label' => 'View Financial Statement Packs', 'group' => 'Reports'],
            ['module' => 'financial-report-packs', 'action' => 'manage', 'slug' => 'financial-report-packs.manage', 'label' => 'Manage Financial Reporting Frameworks and Notes', 'group' => 'Reports'],

            // SMS
            ['module' => 'sms', 'action' => 'view', 'slug' => 'sms.view', 'label' => 'View SMS Messages', 'group' => 'Communication'],
            ['module' => 'sms', 'action' => 'send', 'slug' => 'sms.send', 'label' => 'Send SMS', 'group' => 'Communication'],
            ['module' => 'sms', 'action' => 'templates', 'slug' => 'sms.templates', 'label' => 'Manage SMS Templates', 'group' => 'Communication'],

            // CRM
            ['module' => 'crm', 'action' => 'view', 'slug' => 'crm.view', 'label' => 'View CRM', 'group' => 'Communication'],
            ['module' => 'crm', 'action' => 'manage', 'slug' => 'crm.manage', 'label' => 'Manage CRM (Contacts/Deals)', 'group' => 'Communication'],

            // Credit Notes
            ['module' => 'credit-notes', 'action' => 'view', 'slug' => 'credit-notes.view', 'label' => 'View Credit Notes', 'group' => 'IRD Compliance'],
            ['module' => 'credit-notes', 'action' => 'create', 'slug' => 'credit-notes.create', 'label' => 'Create Credit Notes', 'group' => 'IRD Compliance'],

            // Debit Notes
            ['module' => 'debit-notes', 'action' => 'view', 'slug' => 'debit-notes.view', 'label' => 'View Debit Notes', 'group' => 'IRD Compliance'],
            ['module' => 'debit-notes', 'action' => 'create', 'slug' => 'debit-notes.create', 'label' => 'Create Debit Notes', 'group' => 'IRD Compliance'],

            // Audit Logs
            ['module' => 'audit-logs', 'action' => 'view', 'slug' => 'audit-logs.view', 'label' => 'View Audit Logs', 'group' => 'IRD Compliance'],
            ['module' => 'ird-reports', 'action' => 'view', 'slug' => 'ird-reports.view', 'label' => 'View IRD Reports', 'group' => 'IRD Compliance'],
            ['module' => 'ird-reports', 'action' => 'export', 'slug' => 'ird-reports.export', 'label' => 'Export IRD Reports', 'group' => 'IRD Compliance'],

            // Accounting
            ['module' => 'accounting', 'action' => 'view', 'slug' => 'accounting.view', 'label' => 'View Chart of Accounts & Journals', 'group' => 'Accounting'],
            ['module' => 'accounting', 'action' => 'manage', 'slug' => 'accounting.manage', 'label' => 'Manage Accounts & Journal Entries', 'group' => 'Accounting'],
            

            // Customers
            ['module' => 'customers', 'action' => 'view', 'slug' => 'customers.view', 'label' => 'View Customers', 'group' => 'Accounting'],
            ['module' => 'customers', 'action' => 'create', 'slug' => 'customers.create', 'label' => 'Create Customers', 'group' => 'Accounting'],
            ['module' => 'customers', 'action' => 'edit', 'slug' => 'customers.edit', 'label' => 'Edit Customers', 'group' => 'Accounting'],
            ['module' => 'customers', 'action' => 'delete', 'slug' => 'customers.delete', 'label' => 'Delete Customers', 'group' => 'Accounting'],

            // Suppliers
            ['module' => 'suppliers', 'action' => 'view', 'slug' => 'suppliers.view', 'label' => 'View Suppliers', 'group' => 'Accounting'],
            ['module' => 'suppliers', 'action' => 'create', 'slug' => 'suppliers.create', 'label' => 'Create Suppliers', 'group' => 'Accounting'],
            ['module' => 'suppliers', 'action' => 'edit', 'slug' => 'suppliers.edit', 'label' => 'Edit Suppliers', 'group' => 'Accounting'],
            ['module' => 'suppliers', 'action' => 'delete', 'slug' => 'suppliers.delete', 'label' => 'Delete Suppliers', 'group' => 'Accounting'],

            // Bank Accounts
            ['module' => 'bank-accounts', 'action' => 'view', 'slug' => 'bank-accounts.view', 'label' => 'View Bank Accounts', 'group' => 'Accounting'],
            ['module' => 'bank-accounts', 'action' => 'manage', 'slug' => 'bank-accounts.manage', 'label' => 'Manage Bank Accounts', 'group' => 'Accounting'],

            // TDS
            ['module' => 'tds', 'action' => 'view', 'slug' => 'tds.view', 'label' => 'View TDS Entries', 'group' => 'Accounting'],
            ['module' => 'tds', 'action' => 'manage', 'slug' => 'tds.manage', 'label' => 'Manage TDS Entries', 'group' => 'Accounting'],

            // Fixed Assets
            ['module' => 'fixed-assets', 'action' => 'view', 'slug' => 'fixed-assets.view', 'label' => 'View Fixed Assets', 'group' => 'Accounting'],
            ['module' => 'fixed-assets', 'action' => 'manage', 'slug' => 'fixed-assets.manage', 'label' => 'Manage Fixed Assets & Depreciation', 'group' => 'Accounting'],

            // POS
            ['module' => 'pos', 'action' => 'view', 'slug' => 'pos.view', 'label' => 'Access POS Mode', 'group' => 'Sales'],

            // Leave Management
            ['module' => 'leaves', 'action' => 'view', 'slug' => 'leaves.view', 'label' => 'View Leave Requests', 'group' => 'HR'],
            ['module' => 'leaves', 'action' => 'create', 'slug' => 'leaves.create', 'label' => 'Apply for Leave', 'group' => 'HR'],
            ['module' => 'leaves', 'action' => 'approve', 'slug' => 'leaves.approve', 'label' => 'Approve/Reject Leaves', 'group' => 'HR'],
            ['module' => 'leaves', 'action' => 'manage', 'slug' => 'leaves.manage', 'label' => 'Manage Leave Types & Holidays', 'group' => 'HR'],

            // Inventory Management
            ['module' => 'inventory', 'action' => 'view', 'slug' => 'inventory.view', 'label' => 'View Inventory (Locations/Batches)', 'group' => 'Inventory'],
            ['module' => 'inventory', 'action' => 'manage', 'slug' => 'inventory.manage', 'label' => 'Manage Transfers & Adjustments', 'group' => 'Inventory'],

            // Branches
            ['module' => 'branches', 'action' => 'view', 'slug' => 'branches.view', 'label' => 'View Branches', 'group' => 'Administration'],
            ['module' => 'branches', 'action' => 'manage', 'slug' => 'branches.manage', 'label' => 'Manage Branches', 'group' => 'Administration'],

            // Branch Access
            ['module' => 'branch-access', 'action' => 'view', 'slug' => 'branch-access.view', 'label' => 'View Branch Access', 'group' => 'Administration'],
            ['module' => 'branch-access', 'action' => 'manage', 'slug' => 'branch-access.manage', 'label' => 'Manage Branch Access', 'group' => 'Administration'],

            // Budgets
            ['module' => 'budgets', 'action' => 'view', 'slug' => 'budgets.view', 'label' => 'View Budgets', 'group' => 'Accounting'],
            ['module' => 'budgets', 'action' => 'manage', 'slug' => 'budgets.manage', 'label' => 'Manage Budgets', 'group' => 'Accounting'],

            // Settings
            ['module' => 'settings', 'action' => 'view', 'slug' => 'settings.view', 'label' => 'View Settings', 'group' => 'Administration'],
            ['module' => 'settings', 'action' => 'manage', 'slug' => 'settings.manage', 'label' => 'Manage Settings', 'group' => 'Administration'],

            // User Management
            ['module' => 'users', 'action' => 'view', 'slug' => 'users.view', 'label' => 'View Users', 'group' => 'Administration'],
            ['module' => 'users', 'action' => 'create', 'slug' => 'users.create', 'label' => 'Create Users', 'group' => 'Administration'],
            ['module' => 'users', 'action' => 'edit', 'slug' => 'users.edit', 'label' => 'Edit Users', 'group' => 'Administration'],
            ['module' => 'users', 'action' => 'delete', 'slug' => 'users.delete', 'label' => 'Delete/Deactivate Users', 'group' => 'Administration'],
            ['module' => 'roles', 'action' => 'manage', 'slug' => 'roles.manage', 'label' => 'Manage Roles & Permissions', 'group' => 'Administration'],

            // Manufacturing
            ['module' => 'manufacturing', 'action' => 'view', 'slug' => 'manufacturing.view', 'label' => 'View Manufacturing (BOM/Work Orders)', 'group' => 'Manufacturing'],
            ['module' => 'manufacturing', 'action' => 'manage', 'slug' => 'manufacturing.manage', 'label' => 'Manage Manufacturing', 'group' => 'Manufacturing'],

            // Proforma Invoices
            ['module' => 'proforma', 'action' => 'view', 'slug' => 'proforma.view', 'label' => 'View Proforma Invoices', 'group' => 'Sales'],
            ['module' => 'proforma', 'action' => 'create', 'slug' => 'proforma.create', 'label' => 'Create Proforma Invoices', 'group' => 'Sales'],
            ['module' => 'proforma', 'action' => 'edit', 'slug' => 'proforma.edit', 'label' => 'Edit Proforma Invoices', 'group' => 'Sales'],
            ['module' => 'proforma', 'action' => 'delete', 'slug' => 'proforma.delete', 'label' => 'Delete Proforma Invoices', 'group' => 'Sales'],
            ['module' => 'proforma', 'action' => 'convert', 'slug' => 'proforma.convert', 'label' => 'Convert Proforma to Bill', 'group' => 'Sales'],

            // Delivery Challans
            ['module' => 'challans', 'action' => 'view', 'slug' => 'challans.view', 'label' => 'View Delivery Challans', 'group' => 'Sales'],
            ['module' => 'challans', 'action' => 'create', 'slug' => 'challans.create', 'label' => 'Create Delivery Challans', 'group' => 'Sales'],
            ['module' => 'challans', 'action' => 'edit', 'slug' => 'challans.edit', 'label' => 'Edit Delivery Challans', 'group' => 'Sales'],
            ['module' => 'challans', 'action' => 'delete', 'slug' => 'challans.delete', 'label' => 'Delete Delivery Challans', 'group' => 'Sales'],

            // Recurring Invoices
            ['module' => 'recurring', 'action' => 'view', 'slug' => 'recurring.view', 'label' => 'View Recurring Invoices', 'group' => 'Sales'],
            ['module' => 'recurring', 'action' => 'manage', 'slug' => 'recurring.manage', 'label' => 'Manage Recurring Invoices', 'group' => 'Sales'],

            // Currencies
            ['module' => 'currencies', 'action' => 'view', 'slug' => 'currencies.view', 'label' => 'View Currencies', 'group' => 'Administration'],
            ['module' => 'currencies', 'action' => 'manage', 'slug' => 'currencies.manage', 'label' => 'Manage Currencies', 'group' => 'Administration'],

            // Custom Reports
            ['module' => 'custom-reports', 'action' => 'view', 'slug' => 'custom-reports.view', 'label' => 'View Custom Reports', 'group' => 'Reports'],
            ['module' => 'custom-reports', 'action' => 'manage', 'slug' => 'custom-reports.manage', 'label' => 'Manage Custom Reports', 'group' => 'Reports'],

            // Backups
            ['module' => 'backups', 'action' => 'view', 'slug' => 'backups.view', 'label' => 'View Backups', 'group' => 'Administration'],
            ['module' => 'backups', 'action' => 'manage', 'slug' => 'backups.manage', 'label' => 'Manage Backups', 'group' => 'Administration'],

            // Employee Portal
            ['module' => 'employee-portal', 'action' => 'view', 'slug' => 'employee-portal.view', 'label' => 'Access Employee Portal', 'group' => 'HR'],
            ['module' => 'employee-portal', 'action' => 'leaves', 'slug' => 'employee-portal.leaves', 'label' => 'Request Leave via Portal', 'group' => 'HR'],
            ['module' => 'employee-portal', 'action' => 'breaks', 'slug' => 'employee-portal.breaks', 'label' => 'Track Breaks via Portal', 'group' => 'HR'],

            // Transportation Management
            ['module' => 'vehicles', 'action' => 'view', 'slug' => 'vehicles.view', 'label' => 'View Vehicles', 'group' => 'Transportation'],
            ['module' => 'vehicles', 'action' => 'create', 'slug' => 'vehicles.create', 'label' => 'Create Vehicles', 'group' => 'Transportation'],
            ['module' => 'vehicles', 'action' => 'edit', 'slug' => 'vehicles.edit', 'label' => 'Edit Vehicles', 'group' => 'Transportation'],
            ['module' => 'vehicles', 'action' => 'delete', 'slug' => 'vehicles.delete', 'label' => 'Delete Vehicles', 'group' => 'Transportation'],

            ['module' => 'drivers', 'action' => 'view', 'slug' => 'drivers.view', 'label' => 'View Drivers', 'group' => 'Transportation'],
            ['module' => 'drivers', 'action' => 'create', 'slug' => 'drivers.create', 'label' => 'Create Drivers', 'group' => 'Transportation'],
            ['module' => 'drivers', 'action' => 'edit', 'slug' => 'drivers.edit', 'label' => 'Edit Drivers', 'group' => 'Transportation'],
            ['module' => 'drivers', 'action' => 'delete', 'slug' => 'drivers.delete', 'label' => 'Delete Drivers', 'group' => 'Transportation'],

            ['module' => 'transport-routes', 'action' => 'view', 'slug' => 'transport-routes.view', 'label' => 'View Transport Routes', 'group' => 'Transportation'],
            ['module' => 'transport-routes', 'action' => 'create', 'slug' => 'transport-routes.create', 'label' => 'Create Transport Routes', 'group' => 'Transportation'],
            ['module' => 'transport-routes', 'action' => 'edit', 'slug' => 'transport-routes.edit', 'label' => 'Edit Transport Routes', 'group' => 'Transportation'],
            ['module' => 'transport-routes', 'action' => 'delete', 'slug' => 'transport-routes.delete', 'label' => 'Delete Transport Routes', 'group' => 'Transportation'],

            ['module' => 'delivery-trips', 'action' => 'view', 'slug' => 'delivery-trips.view', 'label' => 'View Delivery Trips', 'group' => 'Transportation'],
            ['module' => 'delivery-trips', 'action' => 'create', 'slug' => 'delivery-trips.create', 'label' => 'Create Delivery Trips', 'group' => 'Transportation'],
            ['module' => 'delivery-trips', 'action' => 'edit', 'slug' => 'delivery-trips.edit', 'label' => 'Edit Delivery Trips', 'group' => 'Transportation'],
            ['module' => 'delivery-trips', 'action' => 'delete', 'slug' => 'delivery-trips.delete', 'label' => 'Delete Delivery Trips', 'group' => 'Transportation'],

            ['module' => 'vehicle-expenses', 'action' => 'view', 'slug' => 'vehicle-expenses.view', 'label' => 'View Vehicle Expenses', 'group' => 'Transportation'],
            ['module' => 'vehicle-expenses', 'action' => 'create', 'slug' => 'vehicle-expenses.create', 'label' => 'Create Vehicle Expenses', 'group' => 'Transportation'],
            ['module' => 'vehicle-expenses', 'action' => 'edit', 'slug' => 'vehicle-expenses.edit', 'label' => 'Edit Vehicle Expenses', 'group' => 'Transportation'],
            ['module' => 'vehicle-expenses', 'action' => 'delete', 'slug' => 'vehicle-expenses.delete', 'label' => 'Delete Vehicle Expenses', 'group' => 'Transportation'],

            ['module' => 'transportation-reports', 'action' => 'view', 'slug' => 'transportation-reports.view', 'label' => 'View Transportation Reports', 'group' => 'Transportation'],

            ['module' => 'job-reports', 'action' => 'view', 'slug' => 'job-reports.view', 'label' => 'View Job Reports', 'group' => 'Reports'],
            ['module' => 'job-reports', 'action' => 'tickets', 'slug' => 'job-reports.tickets', 'label' => 'Ticket Report', 'group' => 'Reports'],
            ['module' => 'job-reports', 'action' => 'jobs', 'slug' => 'job-reports.jobs', 'label' => 'Jobs Report', 'group' => 'Reports'],
            ['module' => 'job-reports', 'action' => 'proforma', 'slug' => 'job-reports.proforma', 'label' => 'Proforma Invoice Report', 'group' => 'Reports'],
            ['module' => 'job-reports', 'action' => 'invoice', 'slug' => 'job-reports.invoice', 'label' => 'Invoice Report', 'group' => 'Reports'],
            ['module' => 'job-reports', 'action' => 'export', 'slug' => 'job-reports.export', 'label' => 'Export Job Reports', 'group' => 'Reports'],
        ];
    }

    /**
     * Get predefined role permission mappings
     */
    public static function getPredefinedRolePermissions(): array
    {
        $all = array_column(self::getPermissionDefinitions(), 'slug');

        return [
            // Owner gets everything (handled via is_owner flag, but listed for reference)
            'owner' => $all,

            // Admin: everything except user/role management
            'admin' => array_filter($all, fn($p) => !in_array($p, ['users.delete', 'roles.manage'])),

            // Account Manager: Finance, bills, reports, some inventory
            'account-manager' => [
                'dashboard.view',
                'bills.view', 'bills.create', 'bills.edit', 'bills.pdf', 'bills.payment',
                'pos.view',
                'quotations.view', 'quotations.create', 'quotations.edit', 'quotations.convert',
                'products.view',
                'categories.view',
                'purchases.view', 'purchases.create', 'purchases.edit',
                'expenses.view', 'expenses.create', 'expenses.edit',
                'incomes.view', 'incomes.create', 'incomes.edit',
                'emis.view', 'emis.create', 'emis.edit', 'emis.payment',
                'salaries.view',
                'reports.view', 'reports.export',
                'cash-flow.view', 'ratio-analysis.view',
                'financial-report-packs.view', 'financial-report-packs.manage',
                'ird-reports.view', 'ird-reports.export',
                'credit-notes.view', 'credit-notes.create',
                'debit-notes.view', 'debit-notes.create',
                'audit-logs.view',
                'settings.view',
                'accounting.view', 'accounting.manage',
                'customers.view', 'customers.create', 'customers.edit', 'customers.delete',
                'suppliers.view', 'suppliers.create', 'suppliers.edit', 'suppliers.delete',
                'bank-accounts.view', 'bank-accounts.manage',
                'tds.view', 'tds.manage',
                'fixed-assets.view', 'fixed-assets.manage',
                'budgets.view', 'budgets.manage',
                'proforma.view', 'proforma.create', 'proforma.edit', 'proforma.convert',
                'challans.view',
                'recurring.view', 'recurring.manage',
                'currencies.view',
                'custom-reports.view', 'custom-reports.manage',
            ],

            // Store Manager: Inventory focused
            'store-manager' => [
                'dashboard.view',
                'bills.view', 'bills.create', 'bills.edit', 'bills.pdf', 'bills.payment',
                'pos.view',
                'quotations.view', 'quotations.create',
                'products.view', 'products.create', 'products.edit',
                'categories.view', 'categories.manage',
                'purchases.view', 'purchases.create', 'purchases.edit', 'purchases.delete',
                'expenses.view', 'expenses.create',
                'employees.view',
                'attendance.view', 'attendance.manage',
                'reports.view',
                'settings.view',
                'customers.view', 'customers.create',
                'suppliers.view',
                'credit-notes.view',
                'debit-notes.view', 'debit-notes.create',
                'inventory.view', 'inventory.manage',
                'leaves.view', 'leaves.create',
                'proforma.view',
                'challans.view', 'challans.create', 'challans.edit',
                'manufacturing.view', 'manufacturing.manage',
            ],

            // Sales Staff: Only sales operations
            'sales-staff' => [
                'dashboard.view',
                'bills.view', 'bills.create', 'bills.edit', 'bills.pdf', 'bills.payment',
                'pos.view',
                'quotations.view', 'quotations.create', 'quotations.edit', 'quotations.convert',
                'products.view',
                'categories.view',
                'customers.view', 'customers.create',
                'credit-notes.view',
                'settings.view',
                'leaves.view', 'leaves.create',
                'proforma.view', 'proforma.create',
                'challans.view', 'challans.create',
                'recurring.view',
                'employee-portal.view',
            ],

            // Employee: Self-service portal access only
            'employee' => [
                'employee-portal.view',
                'employee-portal.leaves',
                'employee-portal.breaks',
            ],
        ];
    }
}
