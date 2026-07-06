@extends('layouts.app')

@section('title', 'Proforma Invoice Details')

@push('styles')
<style>
@media print {
    /* Hide non-printable elements */
    .no-print, nav, .sidebar, header, footer, .print\\:hidden {
        display: none !important;
    }

    /* Reset body styles */
    body {
        background: white !important;
        color: black !important;
        font-size: 12pt !important;
        line-height: 1.4 !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }

    /* Full width content */
    .print-content, main, .space-y-6 {
        width: 100% !important;
        max-width: 100% !important;
        margin: 0 !important;
        padding: 0 !important;
    }

    /* Make grid single column */
    .grid {
        display: block !important;
    }

    .lg\\:col-span-2 {
        width: 100% !important;
    }

    /* Card styling for print */
    .bg-white, .dark\\:bg-gray-800 {
        background: white !important;
        border: 1px solid #e5e7eb !important;
        box-shadow: none !important;
        margin-bottom: 15px !important;
        page-break-inside: avoid !important;
    }

    /* Text colors for print */
    .text-gray-800, .dark\\:text-white, .font-semibold, .font-bold, .font-medium {
        color: black !important;
    }

    .text-gray-500, .text-gray-600, .dark\\:text-gray-400, .dark\\:text-gray-300 {
        color: #4b5563 !important;
    }

    /* Table styling */
    table {
        width: 100% !important;
        border-collapse: collapse !important;
    }

    th, td {
        border: 1px solid #d1d5db !important;
        padding: 8px !important;
    }

    thead {
        background: #f3f4f6 !important;
    }

    tfoot {
        background: #f9fafb !important;
    }

    /* Primary color to black for print */
    .text-primary-500, .text-primary-600 {
        color: #1f2937 !important;
        font-weight: bold !important;
    }

    /* Hide sidebar on print */
    .space-y-6 > div:last-child {
        display: none !important;
    }

    /* Header styling for print */
    h1 {
        font-size: 18pt !important;
        margin-bottom: 5px !important;
    }

    /* Add proforma watermark */
    .print-watermark {
        display: block !important;
        position: fixed;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%) rotate(-45deg);
        font-size: 80pt;
        color: rgba(0, 0, 0, 0.05);
        z-index: -1;
        pointer-events: none;
    }
}

/* Hide watermark on screen */
.print-watermark {
    display: none;
}
</style>
@endpush

@section('content')
<div class="space-y-6" x-data="{ showConvertModal: false }">
    <!-- Print Watermark -->
    <div class="print-watermark">PROFORMA</div>

    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 print:hidden">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-white">Proforma #{{ $proforma->proforma_number }}</h1>
            <p class="text-gray-500 dark:text-gray-400">Created on {{ display_date($proforma->created_at) }}</p>
        </div>
        <div class="flex items-center space-x-3">
            @if(in_array($proforma->status, ['draft', 'sent']))
            <a href="{{ route('proforma-invoices.edit', $proforma) }}" class="px-4 py-2 bg-blue-500 dark:bg-blue-600 text-white rounded-lg hover:bg-blue-600 dark:hover:bg-blue-700 transition-colors">
                <i class="fas fa-edit mr-2"></i> Edit
            </a>
            @endif
            @if($proforma->status !== 'converted')
            <button @click="showConvertModal = true" type="button" class="px-4 py-2 bg-green-500 dark:bg-green-600 text-white rounded-lg hover:bg-green-600 dark:hover:bg-green-700 transition-colors">
                <i class="fas fa-file-invoice mr-2"></i> Convert to Bill
            </button>
            @endif
            <a href="{{ route('proforma-invoices.pdf', $proforma) }}" class="px-4 py-2 bg-red-500 dark:bg-red-600 text-white rounded-lg hover:bg-red-600 dark:hover:bg-red-700 transition-colors" download>
                <i class="fas fa-file-pdf mr-2"></i> Download PDF
            </a>
            <a href="{{ route('proforma-invoices.index') }}" class="px-4 py-2 text-gray-600 hover:text-gray-800 dark:text-white">
                <i class="fas fa-arrow-left mr-2"></i> Back
            </a>
        </div>
    </div>

    <!-- Print Header (visible only in print) -->
    <div class="hidden print:block mb-6">
        <div class="text-center mb-4">
            <h1 class="text-2xl font-bold">PROFORMA INVOICE</h1>
            <p class="text-lg font-semibold mt-1">#{{ $proforma->proforma_number }}</p>
        </div>
        <div class="flex justify-between mb-4">
            <div>
                <p class="font-semibold">Issue Date: {{ display_date($proforma->issue_date) }}</p>
                @if($proforma->valid_until)
                <p>Valid Until: {{ display_date($proforma->valid_until) }}</p>
                @endif
            </div>
            <div class="text-right">
                <span class="px-3 py-1 border rounded font-medium">{{ ucfirst($proforma->status) }}</span>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Main Content -->
        <div class="lg:col-span-2 space-y-6">
            <!-- Customer & Proforma Info -->
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden">
                <div class="p-6 border-b border-gray-100 dark:border-gray-700">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-lg font-semibold text-gray-800 dark:text-white">{{ $proforma->customer_name }}</h3>
                            @if($proforma->customer_phone)
                            <p class="text-gray-500 dark:text-gray-400">{{ $proforma->customer_phone }}</p>
                            @endif
                            @if($proforma->customer_pan)
                            <p class="text-sm text-gray-500 dark:text-gray-400"><span class="font-medium">PAN:</span> {{ $proforma->customer_pan }}</p>
                            @endif
                        </div>
                        @if($proforma->status === 'draft')
                        <span class="px-4 py-2 bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-400 rounded-full font-medium">Draft</span>
                        @elseif($proforma->status === 'sent')
                        <span class="px-4 py-2 bg-blue-100 dark:bg-blue-900/30 text-blue-700 dark:text-blue-400 rounded-full font-medium">Sent</span>
                        @elseif($proforma->status === 'accepted')
                        <span class="px-4 py-2 bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400 rounded-full font-medium">Accepted</span>
                        @elseif($proforma->status === 'rejected')
                        <span class="px-4 py-2 bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-400 rounded-full font-medium">Rejected</span>
                        @elseif($proforma->status === 'converted')
                        <span class="px-4 py-2 bg-purple-100 dark:bg-purple-900/30 text-purple-700 dark:text-purple-400 rounded-full font-medium">Converted</span>
                        @endif
                    </div>
                    @if($proforma->customer_address)
                    <p class="mt-2 text-gray-600 dark:text-gray-400">{{ $proforma->customer_address }}</p>
                    @endif
                </div>

                <!-- Items Table -->
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-gray-50 dark:bg-gray-700">
                            <tr class="text-left text-sm text-gray-500 dark:text-gray-400">
                                <th class="px-6 py-3 font-medium dark:text-white">#</th>
                                <th class="px-6 py-3 font-medium dark:text-white">Product</th>
                                <th class="px-6 py-3 font-medium text-center dark:text-white">HS Code</th>
                                <th class="px-6 py-3 font-medium text-right dark:text-white">Qty</th>
                                <th class="px-6 py-3 font-medium text-right dark:text-white">Rate</th>
                                <th class="px-6 py-3 font-medium text-right dark:text-white">Amount</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                            @foreach($proforma->items as $index => $item)
                            <tr>
                                <td class="px-6 py-4 text-gray-500 dark:text-gray-400">{{ $index + 1 }}</td>
                                <td class="px-6 py-4">
                                    <p class="font-medium text-gray-800 dark:text-white">{{ $item->product->name ?? $item->product_name }}</p>
                                </td>
                                <td class="px-6 py-4 text-center text-gray-800 dark:text-white">{{ data_get($item, 'product.hs_code') ?: '—' }}</td>
                                <td class="px-6 py-4 text-right text-gray-600 dark:text-gray-400">{{ $item->quantity }}</td>
                                <td class="px-6 py-4 text-right text-gray-600 dark:text-gray-400">Rs. {{ number_format($item->rate, 2) }}</td>
                                <td class="px-6 py-4 text-right font-medium text-gray-800 dark:text-white">Rs. {{ number_format($item->quantity * $item->rate, 2) }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="bg-gray-50 dark:bg-gray-700">
                            <tr>
                                <td colspan="5" class="px-6 py-3 text-right font-medium text-gray-600 dark:text-gray-400">Subtotal</td>
                                <td class="px-6 py-3 text-right font-medium text-gray-800 dark:text-white">Rs. {{ number_format($proforma->subtotal, 2) }}</td>
                            </tr>
                            @if($proforma->tax_amount > 0)
                            <tr>
                                <td colspan="5" class="px-6 py-3 text-right font-medium text-gray-600 dark:text-gray-400">VAT</td>
                                <td class="px-6 py-3 text-right font-medium text-gray-800 dark:text-white">Rs. {{ number_format($proforma->tax_amount, 2) }}</td>
                            </tr>
                            @endif
                            @if($proforma->discount_amount > 0)
                            <tr>
                                <td colspan="5" class="px-6 py-3 text-right font-medium text-gray-600 dark:text-gray-400">Discount</td>
                                <td class="px-6 py-3 text-right font-medium text-red-600">-Rs. {{ number_format($proforma->discount_amount, 2) }}</td>
                            </tr>
                            @endif
                            <tr class="border-t-2 border-gray-300 dark:border-gray-500">
                                <td colspan="5" class="px-6 py-3 text-right font-bold text-gray-800 dark:text-white">Grand Total</td>
                                <td class="px-6 py-3 text-right font-bold text-primary-500 text-lg">Rs. {{ number_format($proforma->total_amount, 2) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>

            <!-- Notes & Terms -->
            @if($proforma->notes || $proforma->terms)
            <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    @if($proforma->notes)
                    <div>
                        <h4 class="font-semibold text-gray-800 dark:text-white mb-2">Notes</h4>
                        <p class="text-gray-600 dark:text-gray-400">{{ $proforma->notes }}</p>
                    </div>
                    @endif
                    @if($proforma->terms)
                    <div>
                        <h4 class="font-semibold text-gray-800 dark:text-white mb-2">Terms & Conditions</h4>
                        <p class="text-gray-600 dark:text-gray-400">{{ $proforma->terms }}</p>
                    </div>
                    @endif
                </div>
            </div>
            @endif
        </div>

        <!-- Sidebar -->
        <div class="space-y-6">
            <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                <h4 class="font-semibold text-gray-800 dark:text-white mb-4">Details</h4>
                <div class="space-y-3 text-sm">
                    <div class="flex justify-between">
                        <span class="text-gray-500 dark:text-gray-400">Issue Date</span>
                        <span class="text-gray-800 dark:text-white">{{ display_date($proforma->issue_date) }}</span>
                    </div>
                    @if($proforma->valid_until)
                    <div class="flex justify-between">
                        <span class="text-gray-500 dark:text-gray-400">Valid Until</span>
                        <span class="text-gray-800 dark:text-white">{{ display_date($proforma->valid_until) }}</span>
                    </div>
                    @endif
                    <div class="flex justify-between">
                        <span class="text-gray-500 dark:text-gray-400">Items</span>
                        <span class="text-gray-800 dark:text-white">{{ $proforma->items->count() }}</span>
                    </div>
                    @if($proforma->creator)
                    <div class="flex justify-between">
                        <span class="text-gray-500 dark:text-gray-400">Created By</span>
                        <span class="text-gray-800 dark:text-white">{{ $proforma->creator->name }}</span>
                    </div>
                    @endif
                    @if($proforma->convertedBill)
                    <div class="flex justify-between">
                        <span class="text-gray-500 dark:text-gray-400">Converted Bill</span>
                        <a href="{{ route('bills.show', $proforma->converted_bill_id) }}" class="text-primary-500 hover:underline">
                            {{ $proforma->convertedBill->bill_number }}
                        </a>
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Convert to Bill Confirmation Modal -->
    <div x-show="showConvertModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto print:hidden" aria-labelledby="modal-title" role="dialog" aria-modal="true">
        <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:p-0">
            <div x-show="showConvertModal" x-transition:enter="ease-out duration-300" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
                 x-transition:leave="ease-in duration-200" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
                 class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity" @click="showConvertModal = false"></div>
            <div x-show="showConvertModal" x-transition:enter="ease-out duration-300" x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                 x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100" x-transition:leave="ease-in duration-200"
                 x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100" x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                 class="relative inline-block bg-white dark:bg-gray-800 rounded-xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:max-w-lg sm:w-full">
                <div class="p-6">
                    <div class="flex items-center gap-4 mb-4">
                        <div class="flex-shrink-0 w-12 h-12 rounded-full bg-green-100 dark:bg-green-900/30 flex items-center justify-center">
                            <i class="fas fa-file-invoice text-green-600 dark:text-green-400 text-xl"></i>
                        </div>
                        <div>
                            <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Convert to Bill</h3>
                            <p class="text-sm text-gray-500 dark:text-gray-400">Proforma #{{ $proforma->proforma_number }}</p>
                        </div>
                    </div>
                    <p class="text-sm text-gray-600 dark:text-gray-300 mb-2">Are you sure you want to convert this proforma invoice to a bill? This will:</p>
                    <ul class="text-sm text-gray-600 dark:text-gray-300 list-disc list-inside space-y-1 mb-6">
                        <li>Create a new bill with all proforma details</li>
                        <li>Copy all items to the new bill</li>
                        <li>Mark this proforma as "Converted"</li>
                    </ul>
                    <div class="flex justify-end gap-3">
                        <button @click="showConvertModal = false" type="button"
                                class="px-4 py-2 border border-gray-200 dark:border-gray-600 text-gray-700 dark:text-gray-300 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                            Cancel
                        </button>
                        <form action="{{ route('proforma-invoices.convert', $proforma->id) }}" method="POST" class="inline">
                            @csrf
                            <button type="submit" class="px-4 py-2 bg-green-500 dark:bg-green-600 text-white rounded-lg hover:bg-green-600 dark:hover:bg-green-700 transition-colors">
                                <i class="fas fa-check mr-2"></i> Yes, Convert
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection