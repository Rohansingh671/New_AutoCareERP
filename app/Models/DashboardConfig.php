<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DashboardConfig extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'company_id',
        'name',
        'template',
        'is_active',
        'widgets',
        'layout',
    ];

    protected $casts = [
        'widgets' => 'array',
        'layout' => 'array',
        'is_active' => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    /**
     * Get pre-defined dashboard templates
     */
    public static function getTemplates(): array
    {
        return [
            'default' => [
                'name' => 'Default Overview',
                'description' => 'Complete business overview with sales, inventory, and expenses',
                'icon' => 'fa-tachometer-alt',
                'widgets' => [
                    ['id' => 'date_banner', 'type' => 'date_banner', 'title' => 'Date & Fiscal Year', 'size' => 'full', 'order' => 0, 'visible' => true],
                    ['id' => 'today_sales', 'type' => 'stat_card', 'title' => "Today's Sales", 'size' => 'quarter', 'order' => 1, 'visible' => true],
                    ['id' => 'total_bills', 'type' => 'stat_card', 'title' => 'Total Bills', 'size' => 'quarter', 'order' => 2, 'visible' => true],
                    ['id' => 'total_products', 'type' => 'stat_card', 'title' => 'Total Products', 'size' => 'quarter', 'order' => 3, 'visible' => true],
                    ['id' => 'pending_amount', 'type' => 'stat_card', 'title' => 'Pending Amount', 'size' => 'quarter', 'order' => 4, 'visible' => true],
                    ['id' => 'sales_chart', 'type' => 'chart', 'title' => 'Sales Overview', 'size' => 'half', 'order' => 5, 'visible' => true],
                    ['id' => 'top_products', 'type' => 'list', 'title' => 'Top Selling Products', 'size' => 'half', 'order' => 6, 'visible' => true],
                    ['id' => 'recent_bills', 'type' => 'table', 'title' => 'Recent Bills', 'size' => 'half', 'order' => 7, 'visible' => true],
                    ['id' => 'recent_jobs', 'type' => 'table', 'title' => 'Recent Jobs', 'size' => 'half', 'order' => 7.1, 'visible' => true], // ✅ ADDED
                    ['id' => 'recent_expenses', 'type' => 'list', 'title' => 'Recent Expenses', 'size' => 'half', 'order' => 8, 'visible' => true],
                ],
            ],
            'sales_focused' => [
                'name' => 'Sales Focus',
                'description' => 'Sales-centric dashboard for sales teams',
                'icon' => 'fa-chart-line',
                'widgets' => [
                    ['id' => 'date_banner', 'type' => 'date_banner', 'title' => 'Date & Fiscal Year', 'size' => 'full', 'order' => 0, 'visible' => true],
                    ['id' => 'today_sales', 'type' => 'stat_card', 'title' => "Today's Sales", 'size' => 'quarter', 'order' => 1, 'visible' => true],
                    ['id' => 'monthly_sales', 'type' => 'stat_card', 'title' => 'Monthly Sales', 'size' => 'quarter', 'order' => 2, 'visible' => true],
                    ['id' => 'pending_amount', 'type' => 'stat_card', 'title' => 'Pending Amount', 'size' => 'quarter', 'order' => 3, 'visible' => true],
                    ['id' => 'total_customers', 'type' => 'stat_card', 'title' => 'Total Customers', 'size' => 'quarter', 'order' => 4, 'visible' => true],
                    ['id' => 'sales_chart', 'type' => 'chart', 'title' => 'Sales Overview', 'size' => 'full', 'order' => 5, 'visible' => true],
                    ['id' => 'top_products', 'type' => 'list', 'title' => 'Top Selling Products', 'size' => 'half', 'order' => 6, 'visible' => true],
                    ['id' => 'recent_bills', 'type' => 'table', 'title' => 'Recent Bills', 'size' => 'half', 'order' => 7, 'visible' => true],
                    ['id' => 'recent_jobs', 'type' => 'table', 'title' => 'Recent Jobs', 'size' => 'half', 'order' => 7.1, 'visible' => true], // ✅ ADDED
                    ['id' => 'top_customers', 'type' => 'list', 'title' => 'Top Customers', 'size' => 'half', 'order' => 8, 'visible' => true],
                    ['id' => 'overdue_bills', 'type' => 'table', 'title' => 'Overdue Bills', 'size' => 'half', 'order' => 9, 'visible' => true],
                ],
            ],
            'finance' => [
                'name' => 'Finance & Accounting',
                'description' => 'Financial overview with expenses, income, and budgets',
                'icon' => 'fa-calculator',
                'widgets' => [
                    ['id' => 'date_banner', 'type' => 'date_banner', 'title' => 'Date & Fiscal Year', 'size' => 'full', 'order' => 0, 'visible' => true],
                    ['id' => 'total_income', 'type' => 'stat_card', 'title' => 'Total Income', 'size' => 'quarter', 'order' => 1, 'visible' => true],
                    ['id' => 'total_expenses', 'type' => 'stat_card', 'title' => 'Total Expenses', 'size' => 'quarter', 'order' => 2, 'visible' => true],
                    ['id' => 'net_profit', 'type' => 'stat_card', 'title' => 'Net Profit', 'size' => 'quarter', 'order' => 3, 'visible' => true],
                    ['id' => 'bank_balance', 'type' => 'stat_card', 'title' => 'Bank Balance', 'size' => 'quarter', 'order' => 4, 'visible' => true],
                    ['id' => 'income_expense_chart', 'type' => 'chart', 'title' => 'Income vs Expenses', 'size' => 'half', 'order' => 5, 'visible' => true],
                    ['id' => 'expense_category_chart', 'type' => 'chart', 'title' => 'Expense Categories', 'size' => 'half', 'order' => 6, 'visible' => true],
                    ['id' => 'recent_expenses', 'type' => 'list', 'title' => 'Recent Expenses', 'size' => 'half', 'order' => 7, 'visible' => true],
                    ['id' => 'recent_payments', 'type' => 'list', 'title' => 'Recent Payments', 'size' => 'half', 'order' => 8, 'visible' => true],
                ],
            ],
            'inventory' => [
                'name' => 'Inventory & Stock',
                'description' => 'Inventory management focused dashboard',
                'icon' => 'fa-boxes-stacked',
                'widgets' => [
                    ['id' => 'date_banner', 'type' => 'date_banner', 'title' => 'Date & Fiscal Year', 'size' => 'full', 'order' => 0, 'visible' => true],
                    ['id' => 'total_products', 'type' => 'stat_card', 'title' => 'Total Products', 'size' => 'quarter', 'order' => 1, 'visible' => true],
                    ['id' => 'low_stock', 'type' => 'stat_card', 'title' => 'Low Stock Items', 'size' => 'quarter', 'order' => 2, 'visible' => true],
                    ['id' => 'out_of_stock', 'type' => 'stat_card', 'title' => 'Out of Stock', 'size' => 'quarter', 'order' => 3, 'visible' => true],
                    ['id' => 'stock_value', 'type' => 'stat_card', 'title' => 'Stock Value', 'size' => 'quarter', 'order' => 4, 'visible' => true],
                    ['id' => 'low_stock_list', 'type' => 'table', 'title' => 'Low Stock Products', 'size' => 'half', 'order' => 5, 'visible' => true],
                    ['id' => 'top_products', 'type' => 'list', 'title' => 'Top Selling Products', 'size' => 'half', 'order' => 6, 'visible' => true],
                    ['id' => 'recent_purchases', 'type' => 'table', 'title' => 'Recent Purchases', 'size' => 'full', 'order' => 7, 'visible' => true],
                ],
            ],
            'hr' => [
                'name' => 'HR & Payroll',
                'description' => 'Employee management and payroll overview',
                'icon' => 'fa-users',
                'widgets' => [
                    ['id' => 'date_banner', 'type' => 'date_banner', 'title' => 'Date & Fiscal Year', 'size' => 'full', 'order' => 0, 'visible' => true],
                    ['id' => 'total_employees', 'type' => 'stat_card', 'title' => 'Total Employees', 'size' => 'quarter', 'order' => 1, 'visible' => true],
                    ['id' => 'present_today', 'type' => 'stat_card', 'title' => 'Present Today', 'size' => 'quarter', 'order' => 2, 'visible' => true],
                    ['id' => 'pending_leaves', 'type' => 'stat_card', 'title' => 'Pending Leaves', 'size' => 'quarter', 'order' => 3, 'visible' => true],
                    ['id' => 'monthly_payroll', 'type' => 'stat_card', 'title' => 'Monthly Payroll', 'size' => 'quarter', 'order' => 4, 'visible' => true],
                    ['id' => 'attendance_chart', 'type' => 'chart', 'title' => 'Attendance Overview', 'size' => 'half', 'order' => 5, 'visible' => true],
                    ['id' => 'department_chart', 'type' => 'chart', 'title' => 'Employees by Department', 'size' => 'half', 'order' => 6, 'visible' => true],
                    ['id' => 'recent_leaves', 'type' => 'table', 'title' => 'Recent Leave Requests', 'size' => 'half', 'order' => 7, 'visible' => true],
                    ['id' => 'upcoming_holidays', 'type' => 'list', 'title' => 'Upcoming Holidays', 'size' => 'half', 'order' => 8, 'visible' => true],
                ],
            ],
            'minimal' => [
                'name' => 'Minimal',
                'description' => 'Clean, minimal dashboard with only essential metrics',
                'icon' => 'fa-minus',
                'widgets' => [
                    ['id' => 'date_banner', 'type' => 'date_banner', 'title' => 'Date & Fiscal Year', 'size' => 'full', 'order' => 0, 'visible' => true],
                    ['id' => 'today_sales', 'type' => 'stat_card', 'title' => "Today's Sales", 'size' => 'quarter', 'order' => 1, 'visible' => true],
                    ['id' => 'pending_amount', 'type' => 'stat_card', 'title' => 'Pending Amount', 'size' => 'quarter', 'order' => 2, 'visible' => true],
                    ['id' => 'total_products', 'type' => 'stat_card', 'title' => 'Total Products', 'size' => 'quarter', 'order' => 3, 'visible' => true],
                    ['id' => 'low_stock', 'type' => 'stat_card', 'title' => 'Low Stock Items', 'size' => 'quarter', 'order' => 4, 'visible' => true],
                    ['id' => 'sales_chart', 'type' => 'chart', 'title' => 'Sales Overview', 'size' => 'full', 'order' => 5, 'visible' => true],
                ],
            ],
        ];
    }

    /**
     * Get all available widgets that can be added to dashboard
     */
    public static function getAvailableWidgets(): array
    {
        return [
            // Stat Cards
            ['id' => 'today_sales', 'type' => 'stat_card', 'title' => "Today's Sales", 'group' => 'Sales', 'icon' => 'fa-indian-rupee-sign', 'description' => "Today's total sales amount (Products + Services)"],
            ['id' => 'monthly_sales', 'type' => 'stat_card', 'title' => 'Monthly Sales', 'group' => 'Sales', 'icon' => 'fa-chart-bar', 'description' => 'Current month total sales (Products + Services)'],
            ['id' => 'total_bills', 'type' => 'stat_card', 'title' => 'Total Bills', 'group' => 'Sales', 'icon' => 'fa-file-invoice', 'description' => 'Total bills (Products + Services)'],
            ['id' => 'pending_amount', 'type' => 'stat_card', 'title' => 'Pending Amount', 'group' => 'Sales', 'icon' => 'fa-clock', 'description' => 'Total unpaid/partial amount (Products + Services)'],
            ['id' => 'total_customers', 'type' => 'stat_card', 'title' => 'Total Customers', 'group' => 'Sales', 'icon' => 'fa-users', 'description' => 'Total registered customers'],
            
            ['id' => 'total_products', 'type' => 'stat_card', 'title' => 'Total Products', 'group' => 'Inventory', 'icon' => 'fa-box', 'description' => 'Total number of products'],
            ['id' => 'low_stock', 'type' => 'stat_card', 'title' => 'Low Stock Items', 'group' => 'Inventory', 'icon' => 'fa-exclamation-triangle', 'description' => 'Products below min stock level'],
            ['id' => 'out_of_stock', 'type' => 'stat_card', 'title' => 'Out of Stock', 'group' => 'Inventory', 'icon' => 'fa-box-open', 'description' => 'Products with zero stock'],
            ['id' => 'stock_value', 'type' => 'stat_card', 'title' => 'Stock Value', 'group' => 'Inventory', 'icon' => 'fa-warehouse', 'description' => 'Total inventory value'],
            
            ['id' => 'total_income', 'type' => 'stat_card', 'title' => 'Total Income', 'group' => 'Finance', 'icon' => 'fa-arrow-up', 'description' => 'Total income this period'],
            ['id' => 'total_expenses', 'type' => 'stat_card', 'title' => 'Total Expenses', 'group' => 'Finance', 'icon' => 'fa-arrow-down', 'description' => 'Total expenses this period'],
            ['id' => 'net_profit', 'type' => 'stat_card', 'title' => 'Net Profit', 'group' => 'Finance', 'icon' => 'fa-chart-pie', 'description' => 'Income minus expenses'],
            ['id' => 'bank_balance', 'type' => 'stat_card', 'title' => 'Bank Balance', 'group' => 'Finance', 'icon' => 'fa-university', 'description' => 'Total bank account balance'],
            
            ['id' => 'total_employees', 'type' => 'stat_card', 'title' => 'Total Employees', 'group' => 'HR', 'icon' => 'fa-id-card', 'description' => 'Number of active employees'],
            ['id' => 'present_today', 'type' => 'stat_card', 'title' => 'Present Today', 'group' => 'HR', 'icon' => 'fa-user-check', 'description' => 'Employees present today'],
            ['id' => 'pending_leaves', 'type' => 'stat_card', 'title' => 'Pending Leaves', 'group' => 'HR', 'icon' => 'fa-calendar-minus', 'description' => 'Leave requests awaiting approval'],
            ['id' => 'monthly_payroll', 'type' => 'stat_card', 'title' => 'Monthly Payroll', 'group' => 'HR', 'icon' => 'fa-money-check', 'description' => 'Current month payroll amount'],

            // Charts
            ['id' => 'sales_chart', 'type' => 'chart', 'title' => 'Sales Overview', 'group' => 'Sales', 'icon' => 'fa-chart-line', 'description' => '7-day sales trend (Products vs Services)'],
            ['id' => 'monthly_trend', 'type' => 'chart', 'title' => 'Monthly Sales Trend', 'group' => 'Sales', 'icon' => 'fa-chart-line', 'description' => '6-month sales trend (Products vs Services)'],
            ['id' => 'category_distribution', 'type' => 'chart', 'title' => 'Category Distribution', 'group' => 'Sales', 'icon' => 'fa-chart-pie', 'description' => 'Sales by category (Products + Services)'],
            ['id' => 'revenue_expense', 'type' => 'chart', 'title' => 'Revenue vs Expenses', 'group' => 'Finance', 'icon' => 'fa-chart-bar', 'description' => 'Monthly revenue vs expenses comparison'],
            ['id' => 'expense_category_chart', 'type' => 'chart', 'title' => 'Expense Categories', 'group' => 'Finance', 'icon' => 'fa-chart-pie', 'description' => 'Expenses breakdown by category'],
            ['id' => 'profit_trend', 'type' => 'chart', 'title' => 'Profit Trend', 'group' => 'Finance', 'icon' => 'fa-chart-line', 'description' => 'Monthly profit trend'],
            ['id' => 'attendance_chart', 'type' => 'chart', 'title' => 'Attendance Overview', 'group' => 'HR', 'icon' => 'fa-chart-bar', 'description' => 'Weekly attendance trend'],
            ['id' => 'department_chart', 'type' => 'chart', 'title' => 'Employees by Department', 'group' => 'HR', 'icon' => 'fa-chart-pie', 'description' => 'Department-wise employee distribution'],

            // Tables / Lists
            ['id' => 'recent_bills', 'type' => 'table', 'title' => 'Recent Bills', 'group' => 'Sales', 'icon' => 'fa-file-invoice', 'description' => 'Latest 5 product bills'],
            ['id' => 'recent_jobs', 'type' => 'table', 'title' => 'Recent Jobs', 'group' => 'Sales', 'icon' => 'fa-wrench', 'description' => 'Latest 5 job bills'], // ✅ ADDED
            ['id' => 'overdue_bills', 'type' => 'table', 'title' => 'Overdue Bills', 'group' => 'Sales', 'icon' => 'fa-exclamation-circle', 'description' => 'Bills past their due date'],
            ['id' => 'top_customers', 'type' => 'list', 'title' => 'Top Customers', 'group' => 'Sales', 'icon' => 'fa-star', 'description' => 'Highest revenue customers'],
            ['id' => 'top_products', 'type' => 'list', 'title' => 'Top Selling Products', 'group' => 'Inventory', 'icon' => 'fa-trophy', 'description' => 'Best selling products'],
            ['id' => 'low_stock_list', 'type' => 'table', 'title' => 'Low Stock Products', 'group' => 'Inventory', 'icon' => 'fa-exclamation-triangle', 'description' => 'Products needing reorder'],
            ['id' => 'recent_purchases', 'type' => 'table', 'title' => 'Recent Purchases', 'group' => 'Inventory', 'icon' => 'fa-shopping-cart', 'description' => 'Latest purchase orders'],
            ['id' => 'recent_expenses', 'type' => 'list', 'title' => 'Recent Expenses', 'group' => 'Finance', 'icon' => 'fa-receipt', 'description' => 'Latest recorded expenses'],
            ['id' => 'recent_payments', 'type' => 'list', 'title' => 'Recent Payments', 'group' => 'Finance', 'icon' => 'fa-credit-card', 'description' => 'Latest payment vouchers'],
            ['id' => 'recent_leaves', 'type' => 'table', 'title' => 'Recent Leave Requests', 'group' => 'HR', 'icon' => 'fa-calendar', 'description' => 'Latest leave requests'],
            ['id' => 'upcoming_holidays', 'type' => 'list', 'title' => 'Upcoming Holidays', 'group' => 'HR', 'icon' => 'fa-umbrella-beach', 'description' => 'Upcoming public holidays'],

            // Special
            ['id' => 'date_banner', 'type' => 'date_banner', 'title' => 'Date & Fiscal Year', 'group' => 'General', 'icon' => 'fa-calendar-alt', 'description' => 'BS date and fiscal year banner'],
            ['id' => 'quick_actions', 'type' => 'quick_actions', 'title' => 'Quick Actions', 'group' => 'General', 'icon' => 'fa-bolt', 'description' => 'Quick action buttons'],
        ];
    }
}