@extends('layouts.app')

@section('title', 'Debit Note - ' . $debitNote->debit_note_number)

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-white">{{ $debitNote->debit_note_number }}</h1>
            <p class="text-gray-500 dark:text-gray-400">Debit Note Details</p>
        </div>
        <div class="flex items-center gap-3">
            <a href="{{ route('debit-notes.pdf', $debitNote) }}" class="inline-flex items-center px-4 py-2 bg-red-500 text-white rounded-lg hover:bg-red-600 transition-colors">
                <i class="fas fa-file-pdf mr-2"></i> Download PDF
            </a>
            <a href="{{ route('debit-notes.index') }}" class="px-4 py-2 text-gray-600 hover:text-gray-800 dark:text-white">
                <i class="fas fa-arrow-left mr-2"></i> Back
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Main Info -->
        <div class="lg:col-span-2 space-y-6">
            <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">Debit Note Information</h3>
                <div class="grid grid-cols-2 md:grid-cols-3 gap-4 text-sm">
                    <div>
                        <p class="text-gray-500 dark:text-gray-400">DN Number</p>
                        <p class="font-semibold text-gray-800 dark:text-white">{{ $debitNote->debit_note_number }}</p>
                    </div>
                    <div>
                        <p class="text-gray-500 dark:text-gray-400">Date (AD)</p>
                        <p class="font-semibold text-gray-800 dark:text-white">{{ display_date(\Carbon\Carbon::parse($debitNote->debit_note_date)) }}</p>
                    </div>
                    <div>
                        <p class="text-gray-500 dark:text-gray-400">Date (BS)</p>
                        <p class="font-semibold text-gray-800 dark:text-white">{{ nepali_date($debitNote->debit_note_date) }}</p>
                    </div>
                    <div>
                        <p class="text-gray-500 dark:text-gray-400">Status</p>
                        <span class="px-2 py-1 text-xs font-medium rounded-full 
                            {{ $debitNote->status === 'issued' ? 'bg-blue-100 text-blue-700' : 'bg-green-100 text-green-700' }}">
                            {{ ucfirst($debitNote->status) }}
                        </span>
                    </div>
                    @if($debitNote->purchase)
                    <div>
                        <p class="text-gray-500 dark:text-gray-400">Original Purchase</p>
                        <a href="{{ route('purchases.show', $debitNote->purchase) }}" class="font-semibold text-primary-500 hover:underline">{{ $debitNote->purchase->purchase_number }}</a>
                    </div>
                    @endif
                    <div>
                        <p class="text-gray-500 dark:text-gray-400">Reason</p>
                        <p class="font-semibold text-gray-800 dark:text-white">{{ $debitNote->reason }}</p>
                    </div>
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
                                <th class="px-4 py-3 text-right text-gray-600 dark:text-gray-300">Qty</th>
                                <th class="px-4 py-3 text-right text-gray-600 dark:text-gray-300">Unit Price</th>
                                <th class="px-4 py-3 text-right text-gray-600 dark:text-gray-300">Tax %</th>
                                <th class="px-4 py-3 text-right text-gray-600 dark:text-gray-300">Total</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                            @foreach($debitNote->items as $index => $item)
                            <tr>
                                <td class="px-4 py-3 text-gray-600 dark:text-gray-400">{{ $index + 1 }}</td>
                                <td class="px-4 py-3 text-gray-800 dark:text-white font-medium">{{ $item->product_name }}</td>
                                <td class="px-4 py-3 text-right text-gray-600 dark:text-gray-400">{{ $item->quantity }}</td>
                                <td class="px-4 py-3 text-right text-gray-600 dark:text-gray-400">Rs. {{ number_format($item->unit_price, 2) }}</td>
                                <td class="px-4 py-3 text-right text-gray-600 dark:text-gray-400">{{ $item->tax_rate }}%</td>
                                <td class="px-4 py-3 text-right font-medium text-gray-800 dark:text-white">Rs. {{ number_format($item->total, 2) }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="bg-gray-50 dark:bg-gray-700">
                            <tr>
                                <td colspan="5" class="px-4 py-2 text-right text-gray-600 dark:text-gray-300">Subtotal:</td>
                                <td class="px-4 py-2 text-right font-medium text-gray-800 dark:text-white">Rs. {{ number_format($debitNote->subtotal, 2) }}</td>
                            </tr>
                            <tr>
                                <td colspan="5" class="px-4 py-2 text-right text-gray-600 dark:text-gray-300">Tax:</td>
                                <td class="px-4 py-2 text-right font-medium text-gray-800 dark:text-white">Rs. {{ number_format($debitNote->tax_amount, 2) }}</td>
                            </tr>
                            <tr class="font-bold">
                                <td colspan="5" class="px-4 py-3 text-right text-gray-800 dark:text-white">Total:</td>
                                <td class="px-4 py-3 text-right text-primary-500">Rs. {{ number_format($debitNote->total_amount, 2) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>

        <!-- Sidebar -->
        <div class="space-y-6">
            <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">Supplier</h3>
                <div class="space-y-3 text-sm">
                    <div>
                        <p class="text-gray-500 dark:text-gray-400">Name</p>
                        <p class="font-medium text-gray-800 dark:text-white">{{ $debitNote->supplier_name }}</p>
                    </div>
                    @if($debitNote->supplier_pan)
                    <div>
                        <p class="text-gray-500 dark:text-gray-400">PAN Number</p>
                        <p class="font-medium text-gray-800 dark:text-white">{{ $debitNote->supplier_pan }}</p>
                    </div>
                    @endif
                    @if($debitNote->supplier_phone)
                    <div>
                        <p class="text-gray-500 dark:text-gray-400">Phone</p>
                        <p class="font-medium text-gray-800 dark:text-white">{{ $debitNote->supplier_phone }}</p>
                    </div>
                    @endif
                </div>
            </div>

            @if($debitNote->notes)
            <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-2">Notes</h3>
                <p class="text-sm text-gray-600 dark:text-gray-400">{{ $debitNote->notes }}</p>
            </div>
            @endif
        </div>
    </div>
</div>
@endsection
