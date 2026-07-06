{{-- Stat Card Widget --}}
@php
    $statConfigs = [
        // Sales Stats
        'today_sales' => ['value' => 'Rs. ' . number_format(($widgetData['today_sales'] ?? 0) + ($widgetData['today_service_sales'] ?? 0), 2), 'icon' => 'fa-indian-rupee-sign', 'iconBg' => 'bg-green-100 dark:bg-green-900/30', 'iconColor' => 'text-green-600 dark:text-green-400', 'sub' => 'Product: Rs. ' . number_format($widgetData['today_sales'] ?? 0, 2) . ' | Service: Rs. ' . number_format($widgetData['today_service_sales'] ?? 0, 2)],
        'monthly_sales' => ['value' => 'Rs. ' . number_format(($widgetData['monthly_sales'] ?? 0) + ($widgetData['monthly_service_sales'] ?? 0), 2), 'icon' => 'fa-chart-bar', 'iconBg' => 'bg-green-100 dark:bg-green-900/30', 'iconColor' => 'text-green-600 dark:text-green-400', 'sub' => 'Product: Rs. ' . number_format($widgetData['monthly_sales'] ?? 0, 2) . ' | Service: Rs. ' . number_format($widgetData['monthly_service_sales'] ?? 0, 2)],
        'total_bills' => ['value' => number_format(($widgetData['total_bills'] ?? 0) + ($widgetData['total_jobs'] ?? 0)), 'icon' => 'fa-file-invoice', 'iconBg' => 'bg-blue-100 dark:bg-blue-900/30', 'iconColor' => 'text-blue-600 dark:text-blue-400', 'sub' => 'Bills: ' . number_format($widgetData['total_bills'] ?? 0) . ' | Jobs: ' . number_format($widgetData['total_jobs'] ?? 0)],
        
        // Product Stats
        'total_products' => ['value' => number_format($widgetData['total_products'] ?? 0), 'icon' => 'fa-box', 'iconBg' => 'bg-purple-100 dark:bg-purple-900/30', 'iconColor' => 'text-purple-600 dark:text-purple-400', 'sub' => ($widgetData['low_stock'] ?? 0) . ' low stock'],
        'pending_amount' => ['value' => 'Rs. ' . number_format(($widgetData['pending_amount'] ?? 0) + ($widgetData['pending_job_amount'] ?? 0), 2), 'icon' => 'fa-clock', 'iconBg' => 'bg-orange-100 dark:bg-orange-900/30', 'iconColor' => 'text-orange-600 dark:text-orange-400', 'sub' => 'Bills: ' . ($widgetData['pending_bills'] ?? 0) . ' | Jobs: ' . ($widgetData['pending_jobs'] ?? 0)],
        
        // Customer Stats
        'total_customers' => ['value' => number_format($widgetData['total_customers'] ?? 0), 'icon' => 'fa-users', 'iconBg' => 'bg-cyan-100 dark:bg-cyan-900/30', 'iconColor' => 'text-cyan-600 dark:text-cyan-400'],
        
        // Stock Stats
        'low_stock' => ['value' => number_format($widgetData['low_stock'] ?? 0), 'icon' => 'fa-exclamation-triangle', 'iconBg' => 'bg-yellow-100 dark:bg-yellow-900/30', 'iconColor' => 'text-yellow-600 dark:text-yellow-400'],
        'out_of_stock' => ['value' => number_format($widgetData['out_of_stock'] ?? 0), 'icon' => 'fa-box-open', 'iconBg' => 'bg-red-100 dark:bg-red-900/30', 'iconColor' => 'text-red-600 dark:text-red-400'],
        'stock_value' => ['value' => 'Rs. ' . number_format($widgetData['stock_value'] ?? 0, 2), 'icon' => 'fa-warehouse', 'iconBg' => 'bg-indigo-100 dark:bg-indigo-900/30', 'iconColor' => 'text-indigo-600 dark:text-indigo-400'],
        
        // Financial Stats
        'total_income' => ['value' => 'Rs. ' . number_format($widgetData['total_income'] ?? 0, 2), 'icon' => 'fa-arrow-up', 'iconBg' => 'bg-green-100 dark:bg-green-900/30', 'iconColor' => 'text-green-600 dark:text-green-400'],
        'total_expenses' => ['value' => 'Rs. ' . number_format($widgetData['total_expenses'] ?? 0, 2), 'icon' => 'fa-arrow-down', 'iconBg' => 'bg-red-100 dark:bg-red-900/30', 'iconColor' => 'text-red-600 dark:text-red-400'],
        'net_profit' => ['value' => 'Rs. ' . number_format($widgetData['net_profit'] ?? 0, 2), 'icon' => 'fa-chart-pie', 'iconBg' => ($widgetData['net_profit'] ?? 0) >= 0 ? 'bg-green-100 dark:bg-green-900/30' : 'bg-red-100 dark:bg-red-900/30', 'iconColor' => ($widgetData['net_profit'] ?? 0) >= 0 ? 'text-green-600 dark:text-green-400' : 'text-red-600 dark:text-red-400'],
        'bank_balance' => ['value' => 'Rs. ' . number_format($widgetData['bank_balance'] ?? 0, 2), 'icon' => 'fa-university', 'iconBg' => 'bg-blue-100 dark:bg-blue-900/30', 'iconColor' => 'text-blue-600 dark:text-blue-400'],
        
        // Employee Stats
        'total_employees' => ['value' => number_format($widgetData['total_employees'] ?? 0), 'icon' => 'fa-id-card', 'iconBg' => 'bg-teal-100 dark:bg-teal-900/30', 'iconColor' => 'text-teal-600 dark:text-teal-400'],
        'present_today' => ['value' => number_format($widgetData['present_today'] ?? 0), 'icon' => 'fa-user-check', 'iconBg' => 'bg-green-100 dark:bg-green-900/30', 'iconColor' => 'text-green-600 dark:text-green-400'],
        'pending_leaves' => ['value' => number_format($widgetData['pending_leaves'] ?? 0), 'icon' => 'fa-calendar-minus', 'iconBg' => 'bg-amber-100 dark:bg-amber-900/30', 'iconColor' => 'text-amber-600 dark:text-amber-400'],
        'monthly_payroll' => ['value' => 'Rs. ' . number_format($widgetData['monthly_payroll'] ?? 0, 2), 'icon' => 'fa-money-check', 'iconBg' => 'bg-violet-100 dark:bg-violet-900/30', 'iconColor' => 'text-violet-600 dark:text-violet-400'],
    ];
    $cfg = $statConfigs[$wId] ?? ['value' => '0', 'icon' => 'fa-circle', 'iconBg' => 'bg-gray-100', 'iconColor' => 'text-gray-500'];
@endphp

<div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
    <div class="flex items-center justify-between">
        <div>
            <p class="text-sm text-gray-500 dark:text-gray-400">{{ $wTitle }}</p>
            <p class="text-2xl font-bold text-gray-800 dark:text-white mt-1">{{ $cfg['value'] }}</p>
        </div>
        <div class="w-12 h-12 {{ $cfg['iconBg'] }} rounded-lg flex items-center justify-center">
            <i class="fas {{ $cfg['icon'] }} {{ $cfg['iconColor'] }} text-xl"></i>
        </div>
    </div>
    @if(!empty($cfg['sub']))
    <div class="mt-3 text-sm text-gray-400">
        {{ $cfg['sub'] }}
    </div>
    @endif
</div>