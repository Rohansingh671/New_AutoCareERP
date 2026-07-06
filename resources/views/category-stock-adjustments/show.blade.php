@extends('layouts.app')

@section('title', 'Adjustment - ' . $categoryStockAdjustment->adjustment_number)

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-white">{{ $categoryStockAdjustment->adjustment_number }}</h1>
            <p class="text-gray-500 dark:text-gray-400">Category Stock Adjustment Details</p>
        </div>
        <a href="{{ route('category-stock-adjustments.index') }}" class="px-4 py-2 text-gray-600 hover:text-gray-800 dark:text-white">
            <i class="fas fa-arrow-left mr-2"></i> Back
        </a>
    </div>

    @if(session('success'))
    <div class="bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-800 text-green-700 dark:text-green-400 px-4 py-3 rounded-lg">
        {{ session('success') }}
    </div>
    @endif

    <!-- Adjustment Info -->
    <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
        <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">Adjustment Information</h3>
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 text-sm">
            <div>
                <p class="text-gray-500 dark:text-gray-400">Adjustment Number</p>
                <p class="font-semibold text-gray-800 dark:text-white">{{ $categoryStockAdjustment->adjustment_number }}</p>
            </div>
            <div>
                <p class="text-gray-500 dark:text-gray-400">Date</p>
                <p class="font-semibold text-gray-800 dark:text-white">{{ display_date($categoryStockAdjustment->adjustment_date) }}</p>
            </div>
            <div>
                <p class="text-gray-500 dark:text-gray-400">Type</p>
                @php
                    $typeClasses = [
                        'increase' => 'bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400',
                        'decrease' => 'bg-orange-100 dark:bg-orange-900/30 text-orange-700 dark:text-orange-400',
                        'write_off' => 'bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-400',
                        'stock_take' => 'bg-blue-100 dark:bg-blue-900/30 text-blue-700 dark:text-blue-400',
                    ];
                    $typeLabels = [
                        'increase' => 'Increase',
                        'decrease' => 'Decrease',
                        'write_off' => 'Write Off',
                        'stock_take' => 'Stock Take',
                    ];
                @endphp
                <span class="px-2 py-1 text-xs font-medium rounded-full {{ $typeClasses[$categoryStockAdjustment->type] ?? 'bg-gray-100 text-gray-700' }}">
                    {{ $typeLabels[$categoryStockAdjustment->type] ?? ucfirst($categoryStockAdjustment->type) }}
                </span>
            </div>
            <div>
                <p class="text-gray-500 dark:text-gray-400">Subgroup</p>
                <p class="font-semibold text-gray-800 dark:text-white">{{ $categoryStockAdjustment->category->name ?? '-' }}</p>
            </div>
            <div>
                <p class="text-gray-500 dark:text-gray-400">Location</p>
                <p class="font-semibold text-gray-800 dark:text-white">{{ $categoryStockAdjustment->location->name ?? '-' }}</p>
            </div>
            <div>
                <p class="text-gray-500 dark:text-gray-400">Created By</p>
                <p class="font-semibold text-gray-800 dark:text-white">{{ $categoryStockAdjustment->creator->name ?? '-' }}</p>
            </div>
            <div class="col-span-2">
                <p class="text-gray-500 dark:text-gray-400">Reason</p>
                <p class="font-semibold text-gray-800 dark:text-white">{{ $categoryStockAdjustment->reason }}</p>
            </div>
            @if($categoryStockAdjustment->reference)
            <div class="col-span-2">
                <p class="text-gray-500 dark:text-gray-400">Reference</p>
                <p class="font-semibold text-gray-800 dark:text-white">{{ $categoryStockAdjustment->reference }}</p>
            </div>
            @endif
        </div>
    </div>

    <!-- Items Table -->
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden">
        <div class="p-4 border-b border-gray-100 dark:border-gray-700">
            <h3 class="font-semibold text-gray-800 dark:text-white">Items</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 dark:bg-gray-700">
                    <tr>
                        <th class="px-4 py-3 text-left text-gray-600 dark:text-gray-300">#</th>
                        <th class="px-4 py-3 text-left text-gray-600 dark:text-gray-300">Product</th>
                        <th class="px-4 py-3 text-right text-gray-600 dark:text-gray-300">Current Qty</th>
                        <th class="px-4 py-3 text-right text-gray-600 dark:text-gray-300">Adjusted Qty</th>
                        <th class="px-4 py-3 text-right text-gray-600 dark:text-gray-300">Difference</th>
                        <th class="px-4 py-3 text-left text-gray-600 dark:text-gray-300">Batch</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    @foreach($categoryStockAdjustment->items as $index => $item)
                    <tr>
                        <td class="px-4 py-3 text-gray-600 dark:text-gray-400">{{ $index + 1 }}</td>
                        <td class="px-4 py-3 text-gray-800 dark:text-white font-medium">{{ $item->product->name ?? '-' }}</td>
                        <td class="px-4 py-3 text-right text-gray-600 dark:text-gray-400">{{ $item->current_quantity }}</td>
                        <td class="px-4 py-3 text-right text-gray-600 dark:text-gray-400">{{ $item->adjusted_quantity }}</td>
                        <td class="px-4 py-3 text-right font-medium {{ $item->difference > 0 ? 'text-green-600' : ($item->difference < 0 ? 'text-red-600' : 'text-gray-600 dark:text-gray-400') }}">
                            {{ $item->difference > 0 ? '+' : '' }}{{ $item->difference }}
                        </td>
                        <td class="px-4 py-3 text-gray-600 dark:text-gray-400">{{ $item->batch->batch_number ?? '-' }}</td>
                    </tr>
                    @endforeach
                </tbody>
                <tfoot class="bg-gray-50 dark:bg-gray-700">
                    <tr class="font-bold">
                        <td colspan="4" class="px-4 py-3 text-right text-gray-600 dark:text-gray-300">Total Difference:</td>
                        <td class="px-4 py-3 text-right {{ $categoryStockAdjustment->items->sum('difference') > 0 ? 'text-green-600' : ($categoryStockAdjustment->items->sum('difference') < 0 ? 'text-red-600' : 'text-gray-800 dark:text-white') }}">
                            {{ $categoryStockAdjustment->items->sum('difference') > 0 ? '+' : '' }}{{ $categoryStockAdjustment->items->sum('difference') }}
                        </td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>
@endsection
