@extends('layouts.app')

@section('title', 'Tax Invoice Preview')

@section('content')
<div class="space-y-6">
    <!-- Header - Hide on print -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 no-print">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-white">Tax Invoice</h1>
            <p class="text-gray-500 dark:text-gray-400">
                {{ $invoiceNumber }}
                <span class="text-xs">| Ref: {{ $job->bill_number }}</span>
            </p>
        </div>
        <div class="flex items-center space-x-3">
            <button onclick="window.print()"
                class="px-4 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors">
                <i class="fas fa-print mr-2"></i> Print
            </button>
        </div>
    </div>

    <!-- Invoice Content -->
    @php
        // Collect all items
        $allItems = collect();
        foreach($job->items as $item) {
            $allItems->push((object)[
                'id' => $item->id,
                'hs_code' => $item->hs_code ?? '',
                'product_name' => $item->product_name,
                'quantity' => $item->quantity,
                'unit_price' => $item->unit_price,
                'total' => $item->total,
                'tax_rate' => $item->tax_rate ?? ($job->vat_rate ?? 0),
                'type' => 'product'
            ]);
        }
        foreach($job->customItems as $item) {
            $allItems->push((object)[
                'id' => $item->id,
                'hs_code' => $item->hs_code ?? '',
                'product_name' => $item->product_name,
                'quantity' => $item->quantity,
                'unit_price' => $item->unit_price,
                'total' => $item->total,
                'tax_rate' => $item->tax_rate ?? ($job->vat_rate ?? 0),
                'type' => 'custom'
            ]);
        }

        $itemsPerPage = 35;
        $totalItems = $allItems->count();
        $totalPages = ceil($totalItems / $itemsPerPage);
        $currentPage = 1;
        
        // Calculate VAT exempt and taxable amounts
        $vatExemptAmount = 0;
        $taxableAmount = 0;
        $subtotal = 0;
        $discount = $job->discount_amount ?? 0;
        $taxAmount = $job->tax_amount ?? 0;
        $totalAmount = $job->total_amount ?? 0;
        $vatRate = $job->vat_rate ?? 13;

        foreach($allItems as $item) {
            $lineTotal = (float) $item->quantity * (float) $item->unit_price;
            $subtotal += $lineTotal;
            $isExempt = ((float) $item->tax_rate) === 0.0;
            if ($isExempt) {
                $vatExemptAmount += $lineTotal;
            } else {
                $taxableAmount += $lineTotal;
            }
        }
    @endphp

    @for($page = 1; $page <= $totalPages; $page++)
        @php
            $startIndex = ($page - 1) * $itemsPerPage;
            $pageItems = $allItems->slice($startIndex, $itemsPerPage);
            $isFirstPage = $page == 1;
            $isLastPage = $page == $totalPages;
        @endphp

        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden max-w-4xl mx-auto page-break" id="invoice-wrapper-{{ $page }}">
            <div class="p-3 md:p-4" id="invoice-content-{{ $page }}">
                <!-- Header -->
                <div class="text-center border-b border-gray-200 dark:border-gray-700 pb-4">
                   <img src="{{ asset('image/logo.png') }}" alt="Company Logo" class="h-20 mx-auto mb-1">
                    <p class="text-xs text-gray-600 dark:text-gray-400">VAT No.: 620784748</p>
                    <h4 class="text-base font-bold text-gray-800 dark:text-white mt-2 uppercase tracking-wider">TAX INVOICE</h4>
                    @if($totalPages > 1)
                    <span class="inline-block px-3 py-0.5 text-xs font-medium rounded-full bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-400">
                        Page {{ $page }} of {{ $totalPages }}
                    </span>
                    @endif
                    <span class="inline-block px-3 py-0.5 text-xs font-medium rounded-full bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-400 ml-2">
                        TAX INVOICE
                    </span>
                </div>

                <!-- Info Section -->
                <div class="grid grid-cols-2 gap-4 py-3 text-sm border-b border-gray-100 dark:border-gray-700">
                    <div>
                        <p class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider mb-1">Customer Details</p>
                        <div class="space-y-0.5 text-xs">
                            <p><span class="font-medium">Name:</span> {{ $job->customer_name }}</p>
                            <p><span class="font-medium">Address:</span> {{ $job->customer_address ?? 'N/A' }}</p>
                            <p><span class="font-medium">Contact:</span> {{ $job->contact_number ?? 'N/A' }}</p>
                            <p><span class="font-medium">PAN/VAT:</span> {{ $job->customer_vat ?? 'N/A' }}</p>
                        </div>
                    </div>
                    <div class="text-right">
                        <p class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider mb-1">Invoice Details</p>
                        <div class="space-y-0.5 text-xs">
                            <p><span class="font-medium">Invoice No.:</span> {{ $invoiceNumber }}</p>
                            <p><span class="font-medium">Date:</span> {{ $job->bill_date ? date('Y-m-d', strtotime($job->bill_date)) : '-' }}</p>
                            <p><span class="font-medium">Vehicle No.:</span> {{ $job->register_number ?? 'N/A' }}</p>
                            <p><span class="font-medium">VIN:</span> {{ $job->vin_number ?? 'N/A' }}</p>
                            @if($totalPages > 1)
                            <p><span class="font-medium">Page:</span> {{ $page }} of {{ $totalPages }}</p>
                            @endif
                        </div>
                    </div>
                </div>

                <!-- Items Table -->
                <div class="overflow-x-auto py-3">
                    <table class="w-full text-xs border border-gray-200 dark:border-gray-700" id="invoice-table-{{ $page }}">
                        <thead>
                            <tr class="bg-gray-50 dark:bg-gray-700">
                                <th class="px-2 py-1.5 text-center font-medium text-gray-600 dark:text-gray-300 w-10">#</th>
                                <th class="px-2 py-1.5 text-left font-medium text-gray-600 dark:text-gray-300 w-20">H.S. Code</th>
                                <th class="px-2 py-1.5 text-left font-medium text-gray-600 dark:text-gray-300">Description</th>
                                <th class="px-2 py-1.5 text-center font-medium text-gray-600 dark:text-gray-300 w-12">Qty</th>
                                <th class="px-2 py-1.5 text-right font-medium text-gray-600 dark:text-gray-300 w-20">Unit Price</th>
                                <th class="px-2 py-1.5 text-right font-medium text-gray-600 dark:text-gray-300 w-20">Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            @php $counter = $startIndex + 1; @endphp
                            @foreach($pageItems as $item)
                            <tr class="border-t border-gray-100 dark:border-gray-700">
                                <td class="px-2 py-1 text-center">{{ $counter++ }}</td>
                                <td class="px-2 py-1">{{ $item->hs_code }}</td>
                                <td class="px-2 py-1">{{ $item->product_name }}</td>
                                <td class="px-2 py-1 text-center">{{ $item->quantity }}</td>
                                <td class="px-2 py-1 text-right">Rs. {{ number_format($item->unit_price, 2) }}</td>
                                <td class="px-2 py-1 text-right font-medium">Rs. {{ number_format($item->total, 2) }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                        @if($isLastPage)
                        <tfoot>
                            <tr class="border-t-2 border-gray-300 dark:border-gray-600 bg-gray-50 dark:bg-gray-700/50">
                                <td colspan="3" class="px-2 py-1 text-right font-bold text-gray-700 dark:text-gray-300">Subtotal</td>
                                <td colspan="2" class="px-2 py-1"></td>
                                <td class="px-2 py-1 text-right font-bold">Rs. {{ number_format($subtotal, 2) }}</td>
                            </tr>
                            @if($discount > 0)
                            <tr class="bg-gray-50 dark:bg-gray-700/50">
                                <td colspan="3" class="px-2 py-1 text-right text-gray-600 dark:text-gray-400">Less: Discount</td>
                                <td colspan="2" class="px-2 py-1"></td>
                                <td class="px-2 py-1 text-right text-red-600">- Rs. {{ number_format($discount, 2) }}</td>
                            </tr>
                            @endif
                            <tr class="bg-gray-50 dark:bg-gray-700/50">
                                <td colspan="3" class="px-2 py-1 text-right text-gray-600 dark:text-gray-400">VAT Exempt Amount</td>
                                <td colspan="2" class="px-2 py-1"></td>
                                <td class="px-2 py-1 text-right">Rs. {{ number_format($vatExemptAmount, 2) }}</td>
                            </tr>
                            <tr class="bg-gray-50 dark:bg-gray-700/50">
                                <td colspan="3" class="px-2 py-1 text-right text-gray-600 dark:text-gray-400">Taxable Amount</td>
                                <td colspan="2" class="px-2 py-1"></td>
                                <td class="px-2 py-1 text-right">Rs. {{ number_format($taxableAmount, 2) }}</td>
                            </tr>
                            <tr class="bg-gray-50 dark:bg-gray-700/50">
                                <td colspan="3" class="px-2 py-1 text-right text-gray-600 dark:text-gray-400">VAT ({{ $vatRate }}%)</td>
                                <td colspan="2" class="px-2 py-1"></td>
                                <td class="px-2 py-1 text-right">Rs. {{ number_format($taxAmount, 2) }}</td>
                            </tr>
                            <tr class="border-t-2 border-gray-300 dark:border-gray-600 bg-gray-100 dark:bg-gray-700">
                                <td colspan="3" class="px-2 py-1 text-right font-bold text-gray-800 dark:text-white">Grand Amount</td>
                                <td colspan="2" class="px-2 py-1"></td>
                                <td class="px-2 py-1 text-right font-bold text-primary-600">Rs. {{ number_format($totalAmount, 2) }}</td>
                            </tr>
                        </tfoot>
                        @endif
                    </table>
                </div>

                <!-- Footer - Only show on last page -->
                @if($isLastPage)
                <div class="grid grid-cols-2 gap-4 pt-3 border-t border-gray-200 dark:border-gray-700 text-xs">
                    <div>
                        <p><strong>Payment in words:</strong> {{ \App\Services\NepaliNumberWords::toWordsEnglish($job->total_amount) }}</p>
                        <p class="mt-1"><strong>Received By:</strong> ____________________</p>
                    </div>
                    <div class="text-right">
                        <p class="text-red-600 dark:text-red-400 font-semibold">For- {{ $company->name ?? 'Company' }}</p>
                        <p class="mt-3 font-medium">Accounts Department</p>
                    </div>
                </div>

                <!-- Note -->
                <div class="mt-3 pt-2 border-t border-gray-200 dark:border-gray-700 text-center">
                    <p class="text-[10px] text-gray-500 dark:text-gray-400">
                        <strong>Note:</strong> Unless claimed within seven days from the date of issue, the invoice shall be treated correct and final.
                        This invoice is issued by {{ $company->name ?? 'Company' }} with legal rights.
                    </p>
                </div>
                @endif
            </div>
        </div>
    @endfor
</div>

<style>
    /* Hide everything except invoice content when printing */
    @media print {
        /* Hide app layout elements */
        body * {
            visibility: hidden !important;
        }
        
        /* Show only invoice wrappers and their children */
        [id^="invoice-wrapper-"],
        [id^="invoice-wrapper-"] * {
            visibility: visible !important;
        }
        
        /* Position invoices at the top */
        [id^="invoice-wrapper-"] {
            position: relative !important;
            margin: 0 auto !important;
            padding: 5px !important;
            border: none !important;
            box-shadow: none !important;
            border-radius: 0 !important;
            max-width: 100% !important;
            background: white !important;
            page-break-after: always !important;
        }
        
        /* Last page should not have page break after */
        [id^="invoice-wrapper-"]:last-child {
            page-break-after: avoid !important;
        }
        
        /* Hide the print button and back button */
        .no-print {
            display: none !important;
        }
        
        /* Clean up invoice content padding */
        [id^="invoice-content-"] {
            padding: 8px 10px !important;
        }
        
        /* Remove background colors for print */
        .bg-white { background: white !important; }
        .dark\:bg-gray-800 { background: white !important; }
        .bg-gray-50 { background: #f9fafb !important; }
        .dark\:bg-gray-700 { background: #f9fafb !important; }
        
        .dark\:text-white { color: #1a202c !important; }
        .dark\:text-gray-300 { color: #4a5568 !important; }
        .dark\:text-gray-400 { color: #718096 !important; }
        
        /* Ensure table fits in page */
        table {
            page-break-inside: avoid !important;
        }
        tr {
            page-break-inside: avoid !important;
        }
        
        /* DYNAMIC PRINT STYLES - Shrink everything based on item count */
        @php
            $totalItems = $allItems->count();
        @endphp
        
        /* Adjust font sizes based on item count */
        [id^="invoice-content-"] {
            font-size: {{ $totalItems > 25 ? '7px' : ($totalItems > 15 ? '8px' : '9px') }} !important;
        }
        
        [id^="invoice-content-"] h2 {
            font-size: {{ $totalItems > 25 ? '12px' : ($totalItems > 15 ? '14px' : '16px') }} !important;
        }
        
        [id^="invoice-content-"] h4 {
            font-size: {{ $totalItems > 25 ? '10px' : ($totalItems > 15 ? '11px' : '12px') }} !important;
        }
        
        [id^="invoice-content-"] .text-xs {
            font-size: {{ $totalItems > 25 ? '7px' : ($totalItems > 15 ? '8px' : '9px') }} !important;
        }
        
        [id^="invoice-content-"] .text-sm {
            font-size: {{ $totalItems > 25 ? '8px' : ($totalItems > 15 ? '9px' : '10px') }} !important;
        }
        
        [id^="invoice-content-"] .text-base {
            font-size: {{ $totalItems > 25 ? '10px' : ($totalItems > 15 ? '11px' : '12px') }} !important;
        }
        
        [id^="invoice-content-"] .text-lg {
            font-size: {{ $totalItems > 25 ? '12px' : ($totalItems > 15 ? '14px' : '16px') }} !important;
        }
        
        /* Adjust table font size */
        [id^="invoice-content-"] table {
            font-size: {{ $totalItems > 25 ? '6.5px' : ($totalItems > 15 ? '7.5px' : '8.5px') }} !important;
        }
        
        /* Adjust padding for table cells */
        [id^="invoice-content-"] td,
        [id^="invoice-content-"] th {
            padding: {{ $totalItems > 25 ? '1px 3px' : ($totalItems > 15 ? '2px 4px' : '3px 6px') }} !important;
        }
        
        /* Adjust spacing between sections */
        [id^="invoice-content-"] .py-3 {
            padding-top: {{ $totalItems > 25 ? '2px' : ($totalItems > 15 ? '4px' : '6px') }} !important;
            padding-bottom: {{ $totalItems > 25 ? '2px' : ($totalItems > 15 ? '4px' : '6px') }} !important;
        }
        
        [id^="invoice-content-"] .py-2 {
            padding-top: {{ $totalItems > 25 ? '1px' : ($totalItems > 15 ? '2px' : '3px') }} !important;
            padding-bottom: {{ $totalItems > 25 ? '1px' : ($totalItems > 15 ? '2px' : '3px') }} !important;
        }
        
        [id^="invoice-content-"] .pb-4 {
            padding-bottom: {{ $totalItems > 25 ? '2px' : ($totalItems > 15 ? '4px' : '6px') }} !important;
        }
        
        [id^="invoice-content-"] .pt-3 {
            padding-top: {{ $totalItems > 25 ? '2px' : ($totalItems > 15 ? '4px' : '6px') }} !important;
        }
        
        [id^="invoice-content-"] .mt-3 {
            margin-top: {{ $totalItems > 25 ? '2px' : ($totalItems > 15 ? '4px' : '6px') }} !important;
        }
        
        [id^="invoice-content-"] .mt-1 {
            margin-top: {{ $totalItems > 25 ? '0px' : ($totalItems > 15 ? '1px' : '2px') }} !important;
        }
        
        [id^="invoice-content-"] .gap-4 {
            gap: {{ $totalItems > 25 ? '2px' : ($totalItems > 15 ? '4px' : '6px') }} !important;
        }
        
        /* Adjust logo size */
        [id^="invoice-content-"] img {
            height: {{ $totalItems > 25 ? '24px' : ($totalItems > 15 ? '30px' : '40px') }} !important;
        }
        
        /* Reduce line height */
        [id^="invoice-content-"] .leading-tight {
            line-height: 1 !important;
        }
        
        [id^="invoice-content-"] .space-y-0.5 > * + * {
            margin-top: {{ $totalItems > 25 ? '0px' : '1px' }} !important;
        }
    }
    
    /* Force single page for print */
    @page {
        size: A4;
        margin: 8mm 10mm 8mm 10mm;
    }
    
    /* Page break for multi-page invoices */
    .page-break {
        page-break-after: always;
    }
    .page-break:last-child {
        page-break-after: avoid;
    }
    
    /* Screen view spacing between pages */
    @media screen {
        .page-break {
            margin-bottom: 2rem;
        }
        .page-break:last-child {
            margin-bottom: 0;
        }
    }
</style>
@endsection