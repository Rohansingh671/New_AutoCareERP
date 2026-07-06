@extends('layouts.app')

@section('title', 'Recurring Invoice Details')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-white">Recurring Invoice</h1>
            <p class="text-gray-500 dark:text-gray-400">{{ $recurring->customer_name }} — {{ ucfirst($recurring->frequency) }} billing</p>
        </div>
        <div class="flex items-center space-x-3">
            <a href="{{ route('recurring-invoices.edit', $recurring) }}" class="px-4 py-2 bg-blue-500 dark:bg-blue-600 text-white rounded-lg hover:bg-blue-600 dark:hover:bg-blue-700 transition-colors">
                <i class="fas fa-edit mr-2"></i> Edit
            </a>
            <form action="{{ route('recurring-invoices.toggle', $recurring->id) }}" method="POST" class="inline">
                @csrf
                @method('PUT')
                <button type="submit" class="px-4 py-2 {{ $recurring->is_active ? 'bg-red-500 hover:bg-red-600 dark:bg-red-600 dark:hover:bg-red-700' : 'bg-green-500 hover:bg-green-600 dark:bg-green-600 dark:hover:bg-green-700' }} text-white rounded-lg transition-colors">
                    <i class="fas {{ $recurring->is_active ? 'fa-pause' : 'fa-play' }} mr-2"></i> {{ $recurring->is_active ? 'Deactivate' : 'Activate' }}
                </button>
            </form>
            <a href="{{ route('recurring-invoices.index') }}" class="px-4 py-2 text-gray-600 hover:text-gray-800 dark:text-white">
                <i class="fas fa-arrow-left mr-2"></i> Back
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Main Content -->
        <div class="lg:col-span-2 space-y-6">
            <!-- Customer Info -->
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden">
                <div class="p-6 border-b border-gray-100 dark:border-gray-700">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-lg font-semibold text-gray-800 dark:text-white">{{ $recurring->customer_name }}</h3>
                            @if($recurring->customer_phone)
                            <p class="text-gray-500 dark:text-gray-400">{{ $recurring->customer_phone }}</p>
                            @endif
                            @if($recurring->customer_pan)
                            <p class="text-sm text-gray-500 dark:text-gray-400"><span class="font-medium">PAN:</span> {{ $recurring->customer_pan }}</p>
                            @endif
                            @if($recurring->customer_address)
                            <p class="mt-1 text-gray-600 dark:text-gray-400">{{ $recurring->customer_address }}</p>
                            @endif
                        </div>
                        @if($recurring->is_active)
                        <span class="px-4 py-2 bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400 rounded-full font-medium">Active</span>
                        @else
                        <span class="px-4 py-2 bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-400 rounded-full font-medium">Inactive</span>
                        @endif
                    </div>
                </div>

                <!-- Items Table -->
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-gray-50 dark:bg-gray-700">
                            <tr class="text-left text-sm text-gray-500 dark:text-gray-400">
                                <th class="px-6 py-3 font-medium dark:text-white">#</th>
                                <th class="px-6 py-3 font-medium dark:text-white">Product</th>
                                <th class="px-6 py-3 font-medium text-right dark:text-white">Qty</th>
                                <th class="px-6 py-3 font-medium text-right dark:text-white">Rate</th>
                                <th class="px-6 py-3 font-medium text-right dark:text-white">Amount</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                            @foreach($recurring->items as $index => $item)
                            <tr>
                                <td class="px-6 py-4 text-gray-500 dark:text-gray-400">{{ $index + 1 }}</td>
                                <td class="px-6 py-4">
                                    <p class="font-medium text-gray-800 dark:text-white">{{ $item->product->name ?? $item->description }}</p>
                                </td>
                                <td class="px-6 py-4 text-right text-gray-600 dark:text-gray-400">{{ $item->quantity }}</td>
                                <td class="px-6 py-4 text-right text-gray-600 dark:text-gray-400">Rs. {{ number_format($item->rate, 2) }}</td>
                                <td class="px-6 py-4 text-right font-medium text-gray-800 dark:text-white">Rs. {{ number_format($item->quantity * $item->rate, 2) }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="bg-gray-50 dark:bg-gray-700">
                            <tr>
                                <td colspan="4" class="px-6 py-3 text-right font-medium text-gray-600 dark:text-gray-400">Subtotal</td>
                                <td class="px-6 py-3 text-right font-medium text-gray-800 dark:text-white">Rs. {{ number_format($recurring->subtotal, 2) }}</td>
                            </tr>
                            @if($recurring->tax_amount > 0)
                            <tr>
                                <td colspan="4" class="px-6 py-3 text-right font-medium text-gray-600 dark:text-gray-400">VAT</td>
                                <td class="px-6 py-3 text-right font-medium text-gray-800 dark:text-white">Rs. {{ number_format($recurring->tax_amount, 2) }}</td>
                            </tr>
                            @endif
                            @if($recurring->discount_amount > 0)
                            <tr>
                                <td colspan="4" class="px-6 py-3 text-right font-medium text-gray-600 dark:text-gray-400">Discount</td>
                                <td class="px-6 py-3 text-right font-medium text-red-600">-Rs. {{ number_format($recurring->discount_amount, 2) }}</td>
                            </tr>
                            @endif
                            <tr class="border-t-2 border-gray-300 dark:border-gray-500">
                                <td colspan="4" class="px-6 py-3 text-right font-bold text-gray-800 dark:text-white">Total per Invoice</td>
                                <td class="px-6 py-3 text-right font-bold text-primary-500 text-lg">Rs. {{ number_format($recurring->total_amount, 2) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>

            <!-- Notes -->
            @if($recurring->notes)
            <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                <h4 class="font-semibold text-gray-800 dark:text-white mb-2">Notes</h4>
                <p class="text-gray-600 dark:text-gray-400">{{ $recurring->notes }}</p>
            </div>
            @endif
        </div>

        <!-- Sidebar -->
        <div class="space-y-6">
            <!-- Schedule Info -->
            <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                <h4 class="font-semibold text-gray-800 dark:text-white mb-4">Schedule</h4>
                <div class="space-y-3 text-sm">
                    <div class="flex justify-between">
                        <span class="text-gray-500 dark:text-gray-400">Frequency</span>
                        <span class="px-3 py-1 bg-primary-100 dark:bg-primary-900/30 text-primary-700 dark:text-primary-400 rounded-full capitalize">{{ $recurring->frequency }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-500 dark:text-gray-400">Next Invoice</span>
                        <span class="text-gray-800 dark:text-white font-medium">{{ display_date($recurring->next_invoice_date) }}</span>
                    </div>
                    @if($recurring->next_invoice_date->isPast() && $recurring->is_active)
                    <div class="p-3 bg-red-50 dark:bg-red-900/20 rounded-lg">
                        <p class="text-red-600 dark:text-red-400 text-sm"><i class="fas fa-exclamation-triangle mr-1"></i> Invoice generation is overdue</p>
                    </div>
                    @endif
                    <div class="flex justify-between">
                        <span class="text-gray-500 dark:text-gray-400">Last Generated</span>
                        <span class="text-gray-800 dark:text-white">{{ $recurring->last_generated_date ? display_date($recurring->last_generated_date) : 'Never' }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-500 dark:text-gray-400">Items</span>
                        <span class="text-gray-800 dark:text-white">{{ $recurring->items->count() }}</span>
                    </div>
                    @if($recurring->creator)
                    <div class="flex justify-between">
                        <span class="text-gray-500 dark:text-gray-400">Created By</span>
                        <span class="text-gray-800 dark:text-white">{{ $recurring->creator->name }}</span>
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
