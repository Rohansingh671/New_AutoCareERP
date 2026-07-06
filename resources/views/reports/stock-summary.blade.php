@extends('layouts.app')

@section('title', __('messages.stock_summary'))

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="flex items-center space-x-4">
            <a href="{{ route('reports.index') }}" class="p-2 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg transition-colors">
                <i class="fas fa-arrow-left text-gray-600 dark:text-gray-400"></i>
            </a>
            <div>
                <h1 class="text-2xl font-bold text-gray-800 dark:text-white">{{ __('messages.stock_summary') }}</h1>
                <p class="text-gray-500 dark:text-gray-400">{{ display_date($fromDate) }} - {{ display_date($toDate) }}</p>
            </div>
        </div>
        <div class="flex items-center space-x-3">
            <button onclick="window.print()" class="px-4 py-2 border border-gray-200 dark:border-gray-600 text-gray-700 dark:text-gray-300 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                <i class="fas fa-print mr-2"></i> Print
            </button>
            <a href="{{ route('reports.stock-summary.pdf', ['from_date' => request('from_date'), 'to_date' => request('to_date'), 'category_id' => request('category_id')]) }}"
               class="px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700 transition-colors">
                <i class="fas fa-file-pdf mr-2"></i> PDF
            </a>
        </div>
    </div>

    <!-- Filters -->
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6">
        <form action="{{ route('reports.stock-summary') }}" method="GET" class="flex flex-wrap items-end gap-4">
            <div class="flex-1 min-w-[150px]">
                <x-date-input name="from_date" :value="$fromDate->toDateString()" label="From Date" />
            </div>
            <div class="flex-1 min-w-[150px]">
                <x-date-input name="to_date" :value="$toDate->toDateString()" label="To Date" />
            </div>
            <div class="flex-1 min-w-[200px]">
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Category</label>
                <select name="category_id"
                        class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                    <option value="">All Categories</option>
                    @foreach($categories as $category)
                        <option value="{{ $category->id }}" {{ $categoryId == $category->id ? 'selected' : '' }}>{{ $category->name }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="px-6 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors">
                <i class="fas fa-filter mr-2"></i> Filter
            </button>
        </form>
    </div>

    <!-- Summary Cards -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-4">
            <p class="text-sm text-gray-500 dark:text-gray-400">Total Items</p>
            <p class="text-2xl font-bold text-gray-800 dark:text-white">{{ number_format($totalItems) }}</p>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-4">
            <p class="text-sm text-gray-500 dark:text-gray-400">Total Stock Value</p>
            <p class="text-2xl font-bold text-green-600">Rs. {{ number_format($totalStockValue, 2) }}</p>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-4">
            <p class="text-sm text-gray-500 dark:text-gray-400">Low Stock Items</p>
            <p class="text-2xl font-bold {{ $lowStockCount > 0 ? 'text-yellow-600' : 'text-gray-800 dark:text-white' }}">{{ number_format($lowStockCount) }}</p>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-4">
            <p class="text-sm text-gray-500 dark:text-gray-400">Out of Stock</p>
            <p class="text-2xl font-bold {{ $outOfStockCount > 0 ? 'text-red-600' : 'text-gray-800 dark:text-white' }}">{{ number_format($outOfStockCount) }}</p>
        </div>
    </div>

    <!-- Stock Table -->
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr class="bg-gray-50 dark:bg-gray-700">
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Product</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">SKU</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Category</th>
                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Opening</th>
                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase text-green-600">+ Purchases</th>
                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase text-red-600">- Sales</th>
                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase text-blue-600">+/- Adj</th>
                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Closing</th>
                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Value (Rs.)</th>
                        <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    @forelse($stockData as $item)
                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                        <td class="px-4 py-3">
                            <a href="{{ route('reports.stock-detail', ['product' => $item['id'], 'from_date' => $fromDate->toDateString(), 'to_date' => $toDate->toDateString()]) }}"
                               class="text-primary-600 hover:text-primary-800 font-medium text-sm">
                                {{ $item['name'] }}
                            </a>
                        </td>
                        <td class="px-4 py-3 text-gray-600 dark:text-gray-400 text-sm font-mono">{{ $item['sku'] ?? '-' }}</td>
                        <td class="px-4 py-3 text-gray-600 dark:text-gray-400 text-sm">{{ $item['category'] }}</td>
                        <td class="px-4 py-3 text-right text-gray-800 dark:text-white text-sm">{{ number_format($item['opening']) }} {{ $item['unit'] }}</td>
                        <td class="px-4 py-3 text-right text-green-600 text-sm font-medium">+{{ number_format($item['purchases']) }}</td>
                        <td class="px-4 py-3 text-right text-red-600 text-sm font-medium">-{{ number_format($item['sales']) }}</td>
                        <td class="px-4 py-3 text-right text-blue-600 text-sm font-medium">
                            {{ $item['adjustments'] >= 0 ? '+' : '' }}{{ number_format($item['adjustments']) }}
                        </td>
                        <td class="px-4 py-3 text-right font-bold text-gray-800 dark:text-white text-sm">{{ number_format($item['closing']) }} {{ $item['unit'] }}</td>
                        <td class="px-4 py-3 text-right text-gray-800 dark:text-white text-sm">{{ number_format($item['closing_value'], 2) }}</td>
                        <td class="px-4 py-3 text-center">
                            @if($item['closing'] <= 0)
                                <span class="px-2 py-1 text-xs font-medium bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-400 rounded-full">Out of Stock</span>
                            @elseif($item['closing'] <= $item['min_stock'] && $item['min_stock'] > 0)
                                <span class="px-2 py-1 text-xs font-medium bg-yellow-100 text-yellow-700 dark:bg-yellow-900/30 dark:text-yellow-400 rounded-full">Low Stock</span>
                            @else
                                <span class="px-2 py-1 text-xs font-medium bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-400 rounded-full">In Stock</span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="10" class="px-6 py-12 text-center text-gray-500 dark:text-gray-400">
                            <i class="fas fa-warehouse text-4xl mb-3 text-gray-300 dark:text-gray-600"></i>
                            <p>No products found</p>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
                @if($stockData->count() > 0)
                <tfoot>
                    <tr class="bg-gray-100 dark:bg-gray-700 font-bold">
                        <td colspan="3" class="px-4 py-3 text-gray-800 dark:text-white">TOTAL</td>
                        <td class="px-4 py-3 text-right text-gray-800 dark:text-white">{{ number_format($stockData->sum('opening')) }}</td>
                        <td class="px-4 py-3 text-right text-green-600">+{{ number_format($stockData->sum('purchases')) }}</td>
                        <td class="px-4 py-3 text-right text-red-600">-{{ number_format($stockData->sum('sales')) }}</td>
                        <td class="px-4 py-3 text-right text-blue-600">{{ $stockData->sum('adjustments') >= 0 ? '+' : '' }}{{ number_format($stockData->sum('adjustments')) }}</td>
                        <td class="px-4 py-3 text-right text-gray-800 dark:text-white">{{ number_format($stockData->sum('closing')) }}</td>
                        <td class="px-4 py-3 text-right text-green-600">{{ number_format($totalStockValue, 2) }}</td>
                        <td></td>
                    </tr>
                </tfoot>
                @endif
            </table>
        </div>
    </div>

    <!-- Stock Movement Formula -->
    <div class="bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-800 rounded-xl p-4">
        <p class="text-sm text-blue-800 dark:text-blue-300">
            <i class="fas fa-info-circle mr-2"></i>
            <strong>Stock Movement Formula:</strong> Opening Stock + Purchases - Sales +/- Adjustments = Closing Stock
        </p>
    </div>
</div>
@endsection
