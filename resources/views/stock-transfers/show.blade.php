@extends('layouts.app')

@section('title', 'Transfer - ' . $stockTransfer->transfer_number)

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-white">{{ $stockTransfer->transfer_number }}</h1>
            <p class="text-gray-500 dark:text-gray-400">Stock Transfer Details</p>
        </div>
        <div class="flex items-center gap-3">
            @if($stockTransfer->status === 'pending')
            <form action="{{ route('stock-transfers.complete', $stockTransfer) }}" method="POST" class="inline">
                @csrf
                <button type="submit" onclick="return confirm('Complete this transfer? Stock quantities will be updated.')"
                        class="inline-flex items-center px-4 py-2 bg-green-500 text-white rounded-lg hover:bg-green-600 transition-colors">
                    <i class="fas fa-check mr-2"></i> Complete Transfer
                </button>
            </form>
            <form action="{{ route('stock-transfers.cancel', $stockTransfer) }}" method="POST" class="inline">
                @csrf
                <button type="submit" onclick="return confirm('Cancel this transfer?')"
                        class="inline-flex items-center px-4 py-2 bg-red-500 text-white rounded-lg hover:bg-red-600 transition-colors">
                    <i class="fas fa-times mr-2"></i> Cancel Transfer
                </button>
            </form>
            @endif
            <a href="{{ route('stock-transfers.index') }}" class="px-4 py-2 text-gray-600 hover:text-gray-800 dark:text-white">
                <i class="fas fa-arrow-left mr-2"></i> Back
            </a>
        </div>
    </div>

    @if(session('success'))
    <div class="bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-800 text-green-700 dark:text-green-400 px-4 py-3 rounded-lg">
        {{ session('success') }}
    </div>
    @endif

    @if(session('error'))
    <div class="bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 text-red-700 dark:text-red-400 px-4 py-3 rounded-lg">
        {{ session('error') }}
    </div>
    @endif

    <!-- Transfer Info -->
    <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
        <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">Transfer Information</h3>
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 text-sm">
            <div>
                <p class="text-gray-500 dark:text-gray-400">Transfer Number</p>
                <p class="font-semibold text-gray-800 dark:text-white">{{ $stockTransfer->transfer_number }}</p>
            </div>
            <div>
                <p class="text-gray-500 dark:text-gray-400">Date</p>
                <p class="font-semibold text-gray-800 dark:text-white">{{ display_date($stockTransfer->transfer_date) }}</p>
            </div>
            <div>
                <p class="text-gray-500 dark:text-gray-400">From → To</p>
                <p class="font-semibold text-gray-800 dark:text-white">
                    {{ $stockTransfer->fromLocation->name ?? '-' }} <i class="fas fa-arrow-right text-gray-400 mx-1"></i> {{ $stockTransfer->toLocation->name ?? '-' }}
                </p>
            </div>
            <div>
                <p class="text-gray-500 dark:text-gray-400">Status</p>
                @php
                    $statusClasses = [
                        'pending' => 'bg-yellow-100 dark:bg-yellow-900/30 text-yellow-700 dark:text-yellow-400',
                        'completed' => 'bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400',
                        'cancelled' => 'bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-400',
                    ];
                @endphp
                <span class="px-2 py-1 text-xs font-medium rounded-full {{ $statusClasses[$stockTransfer->status] ?? 'bg-gray-100 text-gray-700' }}">
                    {{ ucfirst($stockTransfer->status) }}
                </span>
            </div>
            <div>
                <p class="text-gray-500 dark:text-gray-400">Created By</p>
                <p class="font-semibold text-gray-800 dark:text-white">{{ $stockTransfer->creator->name ?? '-' }}</p>
            </div>
            @if($stockTransfer->notes)
            <div class="col-span-2 md:col-span-3">
                <p class="text-gray-500 dark:text-gray-400">Notes</p>
                <p class="font-semibold text-gray-800 dark:text-white">{{ $stockTransfer->notes }}</p>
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
                        <th class="px-4 py-3 text-right text-gray-600 dark:text-gray-300">Quantity</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    @foreach($stockTransfer->items as $index => $item)
                    <tr>
                        <td class="px-4 py-3 text-gray-600 dark:text-gray-400">{{ $index + 1 }}</td>
                        <td class="px-4 py-3 text-gray-800 dark:text-white font-medium">{{ $item->product->name ?? '-' }}</td>
                        <td class="px-4 py-3 text-gray-600 dark:text-gray-400">{{ $item->product->sku ?? '-' }}</td>
                        <td class="px-4 py-3 text-right font-medium text-gray-800 dark:text-white">{{ $item->quantity }}</td>
                    </tr>
                    @endforeach
                </tbody>
                <tfoot class="bg-gray-50 dark:bg-gray-700">
                    <tr class="font-bold">
                        <td colspan="3" class="px-4 py-3 text-right text-gray-600 dark:text-gray-300">Total Quantity:</td>
                        <td class="px-4 py-3 text-right text-gray-800 dark:text-white">{{ $stockTransfer->items->sum('quantity') }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>
@endsection
