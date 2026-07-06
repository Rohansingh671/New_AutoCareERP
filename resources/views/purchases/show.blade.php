@extends('layouts.app')

@section('title', 'Purchase #' . $purchase->purchase_number)

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="flex items-center space-x-4">
            <a href="{{ route('purchases.index') }}" class="p-2 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg transition-colors">
                <i class="fas fa-arrow-left text-gray-600 dark:text-gray-400"></i>
            </a>
            <div>
                <h1 class="text-2xl font-bold text-gray-800 dark:text-white">Purchase #{{ $purchase->purchase_number }}</h1>
                <p class="text-gray-500 dark:text-gray-400">{{ $purchase->purchase_date->format('F d, Y') }} <span class="text-xs">({{ nepali_date($purchase->purchase_date) }})</span></p>
            </div>
        </div>
        <div class="flex items-center space-x-3">
            <span class="px-3 py-1 text-sm font-medium rounded-full
                {{ $purchase->payment_status === 'paid' ? 'bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400' : '' }}
                {{ $purchase->payment_status === 'partial' ? 'bg-yellow-100 dark:bg-yellow-900/30 text-yellow-700 dark:text-yellow-400' : '' }}
                {{ $purchase->payment_status === 'unpaid' ? 'bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-400' : '' }}">
                {{ ucfirst($purchase->payment_status) }}
            </span>
            <a href="{{ route('purchases.edit', $purchase) }}"
                class="px-4 py-2 border border-gray-200 dark:border-gray-600 text-gray-700 dark:text-gray-300 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                <i class="fas fa-edit mr-2"></i> Edit
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Left Column - Main Details -->
        <div class="lg:col-span-2 space-y-6">
            <!-- Supplier Info -->
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-semibold text-gray-800 dark:text-white">Supplier Details</h3>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="space-y-2">
                        <p class="font-bold text-gray-800 dark:text-white text-lg">{{ $purchase->supplier_name }}</p>
                        @if($purchase->supplier_phone)
                        <p class="text-gray-600 dark:text-gray-400"><i class="fas fa-phone mr-2 text-gray-400"></i>{{ $purchase->supplier_phone }}</p>
                        @endif
                        @if($purchase->supplier_email)
                        <p class="text-gray-600 dark:text-gray-400"><i class="fas fa-envelope mr-2 text-gray-400"></i>{{ $purchase->supplier_email }}</p>
                        @endif
                        @if($purchase->supplier_pan)
                        <p class="text-gray-600 dark:text-gray-400"><i class="fas fa-id-badge mr-2 text-orange-400"></i><span class="font-semibold text-orange-600">PAN:</span> {{ $purchase->supplier_pan }}</p>
                        @endif
                    </div>
                    <div class="space-y-2">
                        @if($purchase->supplier_address)
                        <p class="text-gray-600 dark:text-gray-400"><i class="fas fa-map-marker-alt mr-2 text-gray-400"></i>{{ $purchase->supplier_address }}</p>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Purchase Details -->
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-100 dark:border-gray-700">
                    <h3 class="font-semibold text-gray-800 dark:text-white">Purchase Details</h3>
                </div>
                <div class="divide-y divide-gray-100 dark:divide-gray-700">
                    <div class="flex justify-between items-center px-6 py-3">
                        <span class="text-gray-500 dark:text-gray-400">Purchase Number</span>
                        <span class="font-medium text-gray-800 dark:text-white">{{ $purchase->purchase_number }}</span>
                    </div>
                    <div class="flex justify-between items-center px-6 py-3">
                        <span class="text-gray-500 dark:text-gray-400">Purchase Date</span>
                        <span class="font-medium text-gray-800 dark:text-white">{{ display_date($purchase->purchase_date) }} <span class="text-xs text-gray-400">({{ nepali_date($purchase->purchase_date) }})</span></span>
                    </div>
                    @if($purchase->location)
                    <div class="flex justify-between items-center px-6 py-3">
                        <span class="text-gray-500 dark:text-gray-400">Location</span>
                        <span class="font-medium text-gray-800 dark:text-white">
                            <i class="fas fa-warehouse mr-2 text-primary-500"></i>{{ $purchase->location->name }}
                        </span>
                    </div>
                    @endif
                    <div class="flex justify-between items-center px-6 py-3">
                        <span class="text-gray-500 dark:text-gray-400">Payment Status</span>
                        <span class="px-3 py-1 text-sm font-medium rounded-full
                            {{ $purchase->payment_status === 'paid' ? 'bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400' : '' }}
                            {{ $purchase->payment_status === 'partial' ? 'bg-yellow-100 dark:bg-yellow-900/30 text-yellow-700 dark:text-yellow-400' : '' }}
                            {{ $purchase->payment_status === 'unpaid' ? 'bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-400' : '' }}">
                            {{ ucfirst($purchase->payment_status) }}
                        </span>
                    </div>
                </div>
            </div>

            <!-- Items Table -->
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-100 dark:border-gray-700">
                    <h3 class="font-semibold text-gray-800 dark:text-white">Purchase Items</h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-gray-50 dark:bg-gray-700">
                            <tr class="text-left text-sm text-gray-500 dark:text-gray-400">
                                <th class="px-6 py-3 font-medium dark:text-white">#</th>
                                <th class="px-6 py-3 font-medium dark:text-white">Product</th>
                                <th class="px-6 py-3 font-medium dark:text-white text-center">HS Code</th>
                                <th class="px-6 py-3 font-medium text-right">Qty</th>
                                <th class="px-6 py-3 font-medium text-right">Unit Price</th>
                                <th class="px-6 py-3 font-medium text-right">Tax</th>
                                <th class="px-6 py-3 font-medium text-right">Total</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                            @foreach($purchase->items as $index => $item)
                            <tr>
                                <td class="px-6 py-4 text-gray-500 dark:text-gray-400">{{ $index + 1 }}</td>
                                <td class="px-6 py-4">
                                    <p class="font-medium text-gray-800 dark:text-white">{{ $item->product->name ?? $item->product_name }}</p>
                                </td>
                                <td class="px-6 py-4 text-center text-gray-800 dark:text-white">{{ data_get($item, 'product.hs_code') ?: '—' }}</td>
                                <td class="px-6 py-4 text-right text-gray-800 dark:text-white">{{ $item->quantity }}</td>
                                <td class="px-6 py-4 text-right text-gray-800 dark:text-white">Rs. {{ number_format($item->unit_price, 2) }}</td>
                                <td class="px-6 py-4 text-right text-gray-500 dark:text-gray-400">{{ $item->tax_rate }}%</td>
                                <td class="px-6 py-4 text-right font-medium text-gray-800 dark:text-white">Rs. {{ number_format($item->total, 2) }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Notes -->
            @if($purchase->notes)
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6">
                <h4 class="text-sm font-medium text-gray-500 dark:text-gray-400 mb-2">Notes</h4>
                <p class="text-gray-600 dark:text-gray-400 whitespace-pre-line">{{ $purchase->notes }}</p>
            </div>
            @endif
        </div>

        <!-- Right Column - Summary -->
        <div class="space-y-6">
            <!-- Purchase Summary -->
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">Summary</h3>
                <div class="space-y-3">
                    <div class="flex justify-between text-gray-600 dark:text-gray-400">
                        <span>Subtotal</span>
                        <span>Rs. {{ number_format($purchase->subtotal, 2) }}</span>
                    </div>
                    <div class="flex justify-between text-gray-600 dark:text-gray-400">
                        <span>Tax</span>
                        <span>Rs. {{ number_format($purchase->tax_amount, 2) }}</span>
                    </div>
                    @if($purchase->discount_amount > 0)
                    <div class="flex justify-between text-gray-600 dark:text-gray-400">
                        <span>Discount</span>
                        <span class="text-red-500">-Rs. {{ number_format($purchase->discount_amount, 2) }}</span>
                    </div>
                    @endif
                    <hr class="border-gray-200">
                    <div class="flex justify-between text-lg font-bold text-gray-800 dark:text-white">
                        <span>Grand Total</span>
                        <span>Rs. {{ number_format($purchase->total_amount, 2) }}</span>
                    </div>
                    @if($purchase->paid_amount > 0)
                    <div class="flex justify-between text-gray-600 dark:text-gray-400">
                        <span>Amount Paid</span>
                        <span class="text-green-600">Rs. {{ number_format($purchase->paid_amount, 2) }}</span>
                    </div>
                    <div class="flex justify-between text-gray-600 dark:text-gray-400">
                        <span>Balance Due</span>
                        <span class="font-medium {{ $purchase->due_amount > 0 ? 'text-red-600' : 'text-green-600' }}">
                            Rs. {{ number_format($purchase->due_amount, 2) }}
                        </span>
                    </div>
                    @endif
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">Quick Actions</h3>
                <div class="space-y-3">
                    @if($purchase->payment_status !== 'paid')
                    <div x-data="{ showPayment: false }">
                        <button @click="showPayment = !showPayment"
                            class="w-full px-4 py-2 bg-blue-500 dark:bg-blue-600 text-white rounded-lg hover:bg-blue-600 dark:hover:bg-blue-700 transition-colors">
                            <i class="fas fa-money-bill mr-2"></i> Record Payment
                        </button>
                        <form x-show="showPayment" x-cloak action="{{ route('purchases.record-payment', $purchase) }}" method="POST" class="mt-3 space-y-2">
                            @csrf
                            <input type="number" name="payment_amount" placeholder="Amount" step="0.01" required
                                class="w-full px-3 py-2 border border-gray-200 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-primary-500">
                            <button type="submit" class="w-full px-4 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors">
                                Save Payment
                            </button>
                        </form>
                    </div>
                    @endif

                    <a href="{{ route('purchases.edit', $purchase) }}"
                        class="block w-full px-4 py-2 border border-gray-200 dark:border-gray-600 text-gray-700 dark:text-gray-300 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors text-center">
                        <i class="fas fa-edit mr-2"></i> Edit Purchase
                    </a>

                    @can('debit-notes.create')
                    <a href="{{ route('debit-notes.create', ['purchase_id' => $purchase->id]) }}"
                        class="block w-full px-4 py-2 border border-orange-200 dark:border-orange-800 text-orange-600 rounded-lg hover:bg-orange-50 dark:hover:bg-orange-900/20 transition-colors text-center">
                        <i class="fas fa-file-invoice-dollar mr-2"></i> Create Debit Note
                    </a>
                    @endcan

                    <form action="{{ route('purchases.destroy', $purchase) }}" method="POST">
                        @csrf
                        @method('DELETE')
                        <button type="submit"
                            onclick="return confirm('Are you sure you want to delete this purchase?')"
                            class="w-full px-4 py-2 border border-red-200 dark:border-red-800 text-red-600 rounded-lg hover:bg-red-50 dark:hover:bg-red-900/20 transition-colors">
                            <i class="fas fa-trash-alt mr-2"></i> Delete Purchase
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection