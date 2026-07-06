@extends('layouts.app')

@section('title', 'Category Transfer - ' . $categoryStockTransfer->transfer_number)

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-white">{{ $categoryStockTransfer->transfer_number }}</h1>
            <p class="text-gray-500 dark:text-gray-400">Category Stock Transfer Details</p>
        </div>
        <a href="{{ route('category-stock-transfers.index') }}" class="px-4 py-2 text-gray-600 hover:text-gray-800 dark:text-white">
            <i class="fas fa-arrow-left mr-2"></i> Back
        </a>
    </div>

    @if(session('success'))
    <div class="bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-800 text-green-700 dark:text-green-400 px-4 py-3 rounded-lg">
        {{ session('success') }}
    </div>
    @endif

    <!-- Transfer Info -->
    <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
        <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">Transfer Information</h3>
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 text-sm">
            <div>
                <p class="text-gray-500 dark:text-gray-400">Transfer Number</p>
                <p class="font-semibold text-gray-800 dark:text-white">{{ $categoryStockTransfer->transfer_number }}</p>
            </div>
            <div>
                <p class="text-gray-500 dark:text-gray-400">Date</p>
                <p class="font-semibold text-gray-800 dark:text-white">{{ display_date($categoryStockTransfer->transfer_date) }}</p>
            </div>
            <div>
                <p class="text-gray-500 dark:text-gray-400">Major Category</p>
                <p class="font-semibold text-gray-800 dark:text-white">{{ $categoryStockTransfer->majorCategory->name ?? '-' }}</p>
            </div>
            <div>
                <p class="text-gray-500 dark:text-gray-400">Subgroups</p>
                <p class="font-semibold text-gray-800 dark:text-white">
                    {{ $categoryStockTransfer->fromCategory->name ?? '-' }} <i class="fas fa-arrow-right text-gray-400 mx-1"></i> {{ $categoryStockTransfer->toCategory->name ?? '-' }}
                </p>
            </div>
            <div>
                <p class="text-gray-500 dark:text-gray-400">Locations</p>
                <p class="font-semibold text-gray-800 dark:text-white">
                    {{ $categoryStockTransfer->fromLocation->name ?? '-' }} <i class="fas fa-arrow-right text-gray-400 mx-1"></i> {{ $categoryStockTransfer->toLocation->name ?? '-' }}
                </p>
            </div>
            <div>
                <p class="text-gray-500 dark:text-gray-400">Created By</p>
                <p class="font-semibold text-gray-800 dark:text-white">{{ $categoryStockTransfer->creator->name ?? '-' }}</p>
            </div>
            @if($categoryStockTransfer->notes)
            <div class="col-span-2 md:col-span-4">
                <p class="text-gray-500 dark:text-gray-400">Notes</p>
                <p class="font-semibold text-gray-800 dark:text-white">{{ $categoryStockTransfer->notes }}</p>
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
                        <th class="px-4 py-3 text-left text-gray-600 dark:text-gray-300">SKU</th>
                        <th class="px-4 py-3 text-left text-gray-600 dark:text-gray-300">Batch</th>
                        <th class="px-4 py-3 text-right text-gray-600 dark:text-gray-300">Quantity</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    @foreach($categoryStockTransfer->items as $index => $item)
                    <tr>
                        <td class="px-4 py-3 text-gray-600 dark:text-gray-400">{{ $index + 1 }}</td>
                        <td class="px-4 py-3 text-gray-800 dark:text-white font-medium">{{ $item->product->name ?? '-' }}</td>
                        <td class="px-4 py-3 text-gray-600 dark:text-gray-400">{{ $item->product->sku ?? '-' }}</td>
                        <td class="px-4 py-3 text-gray-600 dark:text-gray-400">{{ $item->batch->batch_number ?? '-' }}</td>
                        <td class="px-4 py-3 text-right font-medium text-gray-800 dark:text-white">{{ $item->quantity }}</td>
                    </tr>
                    @endforeach
                </tbody>
                <tfoot class="bg-gray-50 dark:bg-gray-700">
                    <tr class="font-bold">
                        <td colspan="4" class="px-4 py-3 text-right text-gray-600 dark:text-gray-300">Total Quantity:</td>
                        <td class="px-4 py-3 text-right text-gray-800 dark:text-white">{{ $categoryStockTransfer->items->sum('quantity') }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>
@endsection
