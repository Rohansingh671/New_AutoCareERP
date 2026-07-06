@extends('layouts.app')

@section('title', 'Stock Detail - ' . $product->name)

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="flex items-center space-x-4">
            <a href="{{ route('reports.stock-summary', ['from_date' => $fromDate->toDateString(), 'to_date' => $toDate->toDateString()]) }}"
               class="p-2 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg transition-colors">
                <i class="fas fa-arrow-left text-gray-600 dark:text-gray-400"></i>
            </a>
            <div>
                <h1 class="text-2xl font-bold text-gray-800 dark:text-white">Stock Detail</h1>
                <p class="text-gray-500 dark:text-gray-400">{{ $product->name }} ({{ $product->sku ?? 'No SKU' }})</p>
            </div>
        </div>
        <button onclick="window.print()" class="px-4 py-2 border border-gray-200 dark:border-gray-600 text-gray-700 dark:text-gray-300 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
            <i class="fas fa-print mr-2"></i> Print
        </button>
    </div>

    <!-- Date Filter -->
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6">
        <form action="{{ route('reports.stock-detail', $product) }}" method="GET" class="flex flex-wrap items-end gap-4">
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

    <!-- Product Summary -->
    <div class="grid grid-cols-1 md:grid-cols-5 gap-4">
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-4">
            <p class="text-sm text-gray-500 dark:text-gray-400">Opening Stock</p>
            <p class="text-2xl font-bold text-gray-800 dark:text-white">{{ number_format($summary['opening']) }}</p>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-4">
            <p class="text-sm text-gray-500 dark:text-gray-400">Purchases</p>
            <p class="text-2xl font-bold text-green-600">+{{ number_format($summary['purchases']) }}</p>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-4">
            <p class="text-sm text-gray-500 dark:text-gray-400">Sales</p>
            <p class="text-2xl font-bold text-red-600">-{{ number_format($summary['sales']) }}</p>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-4">
            <p class="text-sm text-gray-500 dark:text-gray-400">Adjustments</p>
            <p class="text-2xl font-bold text-blue-600">{{ $summary['adjustments'] >= 0 ? '+' : '' }}{{ number_format($summary['adjustments']) }}</p>
        </div>
        <div class="bg-primary-50 dark:bg-primary-900/20 rounded-xl shadow-sm border border-primary-200 dark:border-primary-800 p-4">
            <p class="text-sm text-primary-600 dark:text-primary-400">Closing Stock</p>
            <p class="text-2xl font-bold text-primary-700 dark:text-primary-300">{{ number_format($summary['closing']) }}</p>
        </div>
    </div>

    <!-- Movement Table -->
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100 dark:border-gray-700">
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white">Stock Movements</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr class="bg-gray-50 dark:bg-gray-700">
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Date</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Reference</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Type</th>
                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Qty In</th>
                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Qty Out</th>
                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Rate</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    <!-- Opening Balance Row -->
                    <tr class="bg-gray-50 dark:bg-gray-700/50">
                        <td class="px-4 py-3 text-gray-600 dark:text-gray-400 text-sm">{{ display_date_short($fromDate) }}</td>
                        <td class="px-4 py-3 text-gray-800 dark:text-white font-medium text-sm">Opening Balance</td>
                        <td class="px-4 py-3">
                            <span class="px-2 py-1 text-xs font-medium bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-300 rounded-full">Opening</span>
                        </td>
                        <td class="px-4 py-3 text-right text-gray-800 dark:text-white text-sm font-bold">{{ number_format($summary['opening']) }}</td>
                        <td class="px-4 py-3 text-right text-gray-400 text-sm">-</td>
                        <td class="px-4 py-3 text-right text-gray-400 text-sm">-</td>
                    </tr>
                    @forelse($movements as $movement)
                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                        <td class="px-4 py-3 text-gray-600 dark:text-gray-400 text-sm">{{ display_date_short(\Carbon\Carbon::parse($movement->date)) }}</td>
                        <td class="px-4 py-3 text-gray-800 dark:text-white font-medium text-sm">{{ $movement->reference }}</td>
                        <td class="px-4 py-3">
                            @php
                                $typeClass = match($movement->type) {
                                    'Purchase' => 'bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-400',
                                    'Sale' => 'bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-400',
                                    default => 'bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-400',
                                };
                            @endphp
                            <span class="px-2 py-1 text-xs font-medium {{ $typeClass }} rounded-full">{{ ucfirst($movement->type) }}</span>
                        </td>
                        <td class="px-4 py-3 text-right text-sm {{ $movement->qty_in > 0 ? 'text-green-600 font-medium' : 'text-gray-400' }}">
                            {{ $movement->qty_in > 0 ? '+' . number_format($movement->qty_in) : '-' }}
                        </td>
                        <td class="px-4 py-3 text-right text-sm {{ $movement->qty_out > 0 ? 'text-red-600 font-medium' : 'text-gray-400' }}">
                            {{ $movement->qty_out > 0 ? '-' . number_format($movement->qty_out) : '-' }}
                        </td>
                        <td class="px-4 py-3 text-right text-gray-800 dark:text-white text-sm">
                            {{ $movement->rate > 0 ? 'Rs. ' . number_format($movement->rate, 2) : '-' }}
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="px-6 py-8 text-center text-gray-500 dark:text-gray-400">
                            <p>No movements recorded during this period</p>
                        </td>
                    </tr>
                    @endforelse
                    <!-- Closing Balance Row -->
                    <tr class="bg-primary-50 dark:bg-primary-900/20 font-bold">
                        <td class="px-4 py-3 text-gray-600 dark:text-gray-300 text-sm">{{ display_date_short($toDate) }}</td>
                        <td class="px-4 py-3 text-primary-700 dark:text-primary-300 text-sm">Closing Balance</td>
                        <td class="px-4 py-3">
                            <span class="px-2 py-1 text-xs font-medium bg-primary-100 text-primary-700 dark:bg-primary-900/30 dark:text-primary-400 rounded-full">Closing</span>
                        </td>
                        <td colspan="3" class="px-4 py-3 text-right text-primary-700 dark:text-primary-300 text-lg">
                            {{ number_format($summary['closing']) }} {{ $summary['unit'] }}
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
