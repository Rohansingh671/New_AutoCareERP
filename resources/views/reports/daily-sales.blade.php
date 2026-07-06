@extends('layouts.app')

@section('title', 'Daily Sales Summary')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="flex items-center space-x-4">
            <a href="{{ route('reports.index') }}" class="p-2 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg transition-colors">
                <i class="fas fa-arrow-left text-gray-600 dark:text-gray-400"></i>
            </a>
            <div>
                <h1 class="text-2xl font-bold text-gray-800 dark:text-white">Daily Sales Summary</h1>
                <p class="text-gray-500 dark:text-gray-400">{{ display_date($fromDate, 'M d, Y', 'Y/m/d') }} - {{ display_date($toDate, 'M d, Y', 'Y/m/d') }}</p>
            </div>
        </div>
        <div class="flex items-center space-x-3">
            <button onclick="window.print()" class="px-4 py-2 border border-gray-200 dark:border-gray-600 text-gray-700 dark:text-gray-300 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                <i class="fas fa-print mr-2"></i> Print
            </button>
            <a href="{{ route('reports.daily-sales.excel', ['from_date' => request('from_date'), 'to_date' => request('to_date')]) }}" 
               class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition-colors">
                <i class="fas fa-file-excel mr-2"></i> Excel
            </a>
        </div>
    </div>

    <!-- Date Filter -->
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6">
        <form action="{{ route('reports.daily-sales') }}" method="GET" class="flex flex-wrap items-end gap-4">
            <div class="flex-1 min-w-[150px]">
                <x-date-input name="from_date" :value="$fromDate->toDateString()" label="From Date" />
            </div>
            <div class="flex-1 min-w-[150px]">
                <x-date-input name="to_date" :value="$toDate->toDateString()" label="To Date" />
            </div>
            <button type="submit" class="px-6 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors">
                <i class="fas fa-filter mr-2"></i> Filter
            </button>
        </form>
    </div>

    <!-- Summary Cards -->
    <div class="grid grid-cols-1 md:grid-cols-5 gap-4">
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-4">
            <p class="text-sm text-gray-500 dark:text-gray-400">Days with Sales</p>
            <p class="text-2xl font-bold text-gray-800 dark:text-white">{{ $dailySummary->count() }}</p>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-4">
            <p class="text-sm text-gray-500 dark:text-gray-400">Main Bills</p>
            <p class="text-2xl font-bold text-blue-600">{{ number_format($dailySummary->sum('bill_count')) }}</p>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-4">
            <p class="text-sm text-gray-500 dark:text-gray-400">Job Bills</p>
            <p class="text-2xl font-bold text-purple-600">{{ number_format($dailySummary->sum('job_count')) }}</p>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-4">
            <p class="text-sm text-gray-500 dark:text-gray-400">Total Sales</p>
            <p class="text-2xl font-bold text-green-600">{{ number_format($dailySummary->sum('total_amount'), 2) }}</p>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-4">
            <p class="text-sm text-gray-500 dark:text-gray-400">Total Collected</p>
            <p class="text-2xl font-bold text-blue-600">{{ number_format($dailySummary->sum('total_collected'), 2) }}</p>
        </div>
    </div>

    <!-- Daily Table -->
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr class="bg-gray-50 dark:bg-gray-700">
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">S.N.</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Date</th>
                        <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Main Bills</th>
                        <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Job Bills</th>
                        <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Total Bills</th>
                        <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Regular Products</th>
                        <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">+ Custom Products</th>
                        <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Total Items</th>
                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Amount</th>
                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Tax</th>
                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Collected</th>
                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Outstanding</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    @forelse($dailySummary as $index => $day)
                    @php 
                        $date = \Carbon\Carbon::parse($day->bill_date); 
                        $dayOfWeek = $date->format('l');
                    @endphp
                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                        <td class="px-4 py-3 text-gray-600 dark:text-gray-400 text-sm">{{ $index + 1 }}</td>
                        <td class="px-4 py-3 text-gray-800 dark:text-white text-sm font-medium">
                            {{ display_date($date, 'Y-m-d', 'Y/m/d') }} 
                            <span class="text-xs text-gray-400">({{ $dayOfWeek }})</span>
                        </td>
                        <td class="px-4 py-3 text-center text-blue-600 font-medium">{{ $day->bill_count ?? 0 }}</td>
                        <td class="px-4 py-3 text-center text-purple-600 font-medium">{{ $day->job_count ?? 0 }}</td>
                        <td class="px-4 py-3 text-center text-gray-800 font-bold">{{ $day->total_bills }}</td>
                        <td class="px-4 py-3 text-center text-gray-800">{{ $day->regular_items_total ?? 0 }}</td>
                        <td class="px-4 py-3 text-center text-orange-600 font-medium">+ {{ $day->custom_items_total ?? 0 }}</td>
                        <td class="px-4 py-3 text-center text-gray-800 font-bold">{{ $day->total_items }}</td>
                        <td class="px-4 py-3 text-right font-bold text-green-600 text-sm">{{ number_format($day->total_amount, 2) }}</td>
                        <td class="px-4 py-3 text-right text-orange-600 text-sm">{{ number_format($day->total_tax, 2) }}</td>
                        <td class="px-4 py-3 text-right text-blue-600 text-sm">{{ number_format($day->total_collected, 2) }}</td>
                        <td class="px-4 py-3 text-right text-sm {{ $day->total_outstanding > 0 ? 'text-red-600 font-bold' : 'text-gray-400' }}">
                            {{ number_format($day->total_outstanding, 2) }}
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="12" class="px-6 py-12 text-center text-gray-500 dark:text-gray-400">
                            <i class="fas fa-calendar-day text-4xl mb-3 text-gray-300 dark:text-gray-600"></i>
                            <p>No sales data found for this period</p>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
                @if($dailySummary->count() > 0)
                <tfoot>
                    <tr class="bg-gray-100 dark:bg-gray-700 font-bold">
                        <td colspan="2" class="px-4 py-3 text-gray-800 dark:text-white">TOTAL</td>
                        <td class="px-4 py-3 text-center text-blue-600">{{ number_format($dailySummary->sum('bill_count')) }}</td>
                        <td class="px-4 py-3 text-center text-purple-600">{{ number_format($dailySummary->sum('job_count')) }}</td>
                        <td class="px-4 py-3 text-center text-gray-800">{{ number_format($dailySummary->sum('total_bills')) }}</td>
                        <td class="px-4 py-3 text-center text-gray-800">{{ number_format($dailySummary->sum('regular_items_total')) }}</td>
                        <td class="px-4 py-3 text-center text-orange-600">+ {{ number_format($dailySummary->sum('custom_items_total')) }}</td>
                        <td class="px-4 py-3 text-center text-gray-800">{{ number_format($dailySummary->sum('total_items')) }}</td>
                        <td class="px-4 py-3 text-right text-green-600">{{ number_format($dailySummary->sum('total_amount'), 2) }}</td>
                        <td class="px-4 py-3 text-right text-orange-600">{{ number_format($dailySummary->sum('total_tax'), 2) }}</td>
                        <td class="px-4 py-3 text-right text-blue-600">{{ number_format($dailySummary->sum('total_collected'), 2) }}</td>
                        <td class="px-4 py-3 text-right text-red-600">{{ number_format($dailySummary->sum('total_outstanding'), 2) }}</td>
                    </tr>
                </tfoot>
                @endif
            </table>
        </div>
    </div>
</div>
@endsection