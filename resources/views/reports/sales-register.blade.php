@extends('layouts.app')

@section('title', __('messages.ird_sales_register'))

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="flex items-center space-x-4">
            <a href="{{ route('reports.index') }}" class="p-2 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg transition-colors">
                <i class="fas fa-arrow-left text-gray-600 dark:text-gray-400"></i>
            </a>
            <div>
                <h1 class="text-2xl font-bold text-gray-800 dark:text-white">{{ __('messages.ird_sales_register') }}</h1>
                <p class="text-gray-500 dark:text-gray-400">{{ display_date($fromDate) }} - {{ display_date($toDate) }} | {{ $version ?? 'IRD-NP-VAT-REGISTER-V1' }}</p>
            </div>
        </div>
        <div class="flex items-center space-x-3">
            <button onclick="window.print()" class="px-4 py-2 border border-gray-200 dark:border-gray-600 text-gray-700 dark:text-gray-300 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                <i class="fas fa-print mr-2"></i> Print
            </button>
            <a href="{{ route('reports.sales-register.excel', ['from_date' => request('from_date'), 'to_date' => request('to_date')]) }}"
                class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition-colors">
                <i class="fas fa-file-excel mr-2"></i> Excel
            </a>
        </div>
    </div>

    <!-- Date Filter -->
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6">
        <form action="{{ route('reports.sales-register') }}" method="GET" class="flex flex-wrap items-end gap-4">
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

    <!-- Summary Cards -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-4">
            <p class="text-sm text-gray-500 dark:text-gray-400">Total Invoices</p>
            <p class="text-2xl font-bold text-gray-800 dark:text-white">{{ $summary['row_count'] ?? $allSales->count() }}</p>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-4">
            <p class="text-sm text-gray-500 dark:text-gray-400">Total Taxable</p>
            <p class="text-2xl font-bold text-gray-800 dark:text-white">{{ number_format($summary['taxable_amount'] ?? $allSales->sum('taxable_amount'), 2) }}</p>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-4">
            <p class="text-sm text-gray-500 dark:text-gray-400">Total VAT</p>
            <p class="text-2xl font-bold text-orange-600">{{ number_format($summary['vat_amount'] ?? $allSales->sum('tax_amount'), 2) }}</p>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-4">
            <p class="text-sm text-gray-500 dark:text-gray-400">Total Sales</p>
            <p class="text-2xl font-bold text-green-600">{{ number_format($summary['total_amount'] ?? $allSales->sum('total_amount'), 2) }}</p>
        </div>
    </div>

    <!-- Register Table -->
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr class="bg-gray-50 dark:bg-gray-700">
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">S.N.</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Type</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Date (AD)</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Date (BS)</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Invoice No.</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Customer Name</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">PAN No.</th>
                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Taxable Amt</th>
                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Exempt/Zero</th>
                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">VAT</th>
                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Total</th>
                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Note Effect</th>
                        <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Cancel Status</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Reference</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    @forelse($rows ?? $allSales as $index => $row)
                    @php
                    // Support both service-based rows and collection-based rows
                    $isServiceRow = isset($row['sn']);
                    $sn = $isServiceRow ? $row['sn'] : $index + 1;
                    $entryType = $isServiceRow ? $row['entry_type'] : ($row->register_type ?? 'Invoice');
                    $adDate = $isServiceRow ? $row['ad_date'] : ($row->sale_date ? $row->sale_date->toDateString() : '');
                    $bsDate = $isServiceRow ? $row['bs_date'] : (function_exists('nepali_date') && isset($row->sale_date) ? nepali_date($row->sale_date) : '');
                    $invoiceNo = $isServiceRow ? $row['invoice_no'] : ($row->reference_number ?? '');
                    $partyName = $isServiceRow ? $row['party_name'] : ($row->party_name ?? '');
                    $partyPan = $isServiceRow ? $row['party_pan'] : ($row->party_pan ?? '');
                    $taxableAmount = $isServiceRow ? $row['taxable_amount'] : ($row->taxable_amount ?? 0);
                    $exemptAmount = $isServiceRow ? $row['exempt_zero_rated_amount'] : 0;
                    $vatAmount = $isServiceRow ? $row['vat_amount'] : ($row->tax_amount ?? 0);
                    $totalAmount = $isServiceRow ? $row['total_amount'] : ($row->total_amount ?? 0);
                    $noteEffect = $isServiceRow ? $row['note_effect'] : 0;
                    $cancelStatus = $isServiceRow ? $row['cancellation_status'] : 'Active';
                    $referenceNo = $isServiceRow ? $row['reference_no'] : '';
                    @endphp
                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                        <td class="px-4 py-3 text-gray-600 dark:text-gray-400 text-sm">{{ $sn }}</td>
                        <td class="px-4 py-3 text-gray-600 dark:text-gray-400 text-sm">
                            @if($entryType === 'Service')
                            <span class="px-2 py-1 text-xs font-medium rounded-full bg-purple-100 text-purple-700 dark:bg-purple-900/30 dark:text-purple-400">
                                Service
                            </span>
                            @else
                            <span class="px-2 py-1 text-xs font-medium rounded-full bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-400">
                                {{ $entryType }}
                            </span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-gray-600 dark:text-gray-400 text-sm">{{ $adDate }}</td>
                        <td class="px-4 py-3 text-gray-600 dark:text-gray-400 text-sm">{{ $bsDate }}</td>
                        <td class="px-4 py-3">
                            <span class="text-primary-500 font-medium text-sm">{{ $invoiceNo }}</span>
                        </td>
                        <td class="px-4 py-3 text-gray-800 dark:text-white text-sm">{{ $partyName }}</td>
                        <td class="px-4 py-3 text-sm">
                            @if($partyPan)
                            <span class="text-orange-600 font-medium">{{ $partyPan }}</span>
                            @else
                            <span class="text-gray-400">-</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-right text-gray-800 dark:text-white text-sm">{{ number_format($taxableAmount, 2) }}</td>
                        <td class="px-4 py-3 text-right text-gray-800 dark:text-white text-sm">{{ number_format($exemptAmount, 2) }}</td>
                        <td class="px-4 py-3 text-right text-gray-800 dark:text-white text-sm">{{ number_format($vatAmount, 2) }}</td>
                        <td class="px-4 py-3 text-right font-medium text-gray-800 dark:text-white text-sm">{{ number_format($totalAmount, 2) }}</td>
                        <td class="px-4 py-3 text-right text-gray-800 dark:text-white text-sm">{{ number_format($noteEffect, 2) }}</td>
                        <td class="px-4 py-3 text-center">
                            <span class="px-2 py-1 text-xs font-medium rounded-full {{ $cancelStatus === 'Cancelled' ? 'bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-400' : 'bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400' }}">
                                {{ $cancelStatus }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-gray-600 dark:text-gray-400 text-sm">{{ $referenceNo ?: '-' }}</td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="14" class="px-6 py-12 text-center text-gray-500 dark:text-gray-400">
                            <i class="fas fa-file-invoice text-4xl mb-3 text-gray-300 dark:text-gray-600"></i>
                            <p>No sales found for this period</p>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
                @if(($rows ?? $allSales)->count() > 0)
                <tfoot>
                    <tr class="bg-gray-50 dark:bg-gray-700 font-bold">
                        <td colspan="7" class="px-4 py-3 text-gray-800 dark:text-white">TOTAL</td>
                        <td class="px-4 py-3 text-right text-gray-800 dark:text-white">
                            {{ number_format($summary['taxable_amount'] ?? ($allSales->sum('taxable_amount') ?? 0), 2) }}
                        </td>
                        <td class="px-4 py-3 text-right text-gray-800 dark:text-white">
                            {{ number_format($summary['exempt_zero_rated_amount'] ?? 0, 2) }}
                        </td>
                        <td class="px-4 py-3 text-right text-gray-800 dark:text-white">
                            {{ number_format($summary['vat_amount'] ?? ($allSales->sum('tax_amount') ?? 0), 2) }}
                        </td>
                        <td class="px-4 py-3 text-right text-gray-800 dark:text-white">
                            {{ number_format($summary['total_amount'] ?? ($allSales->sum('total_amount') ?? 0), 2) }}
                        </td>
                        <td class="px-4 py-3 text-right text-gray-800 dark:text-white">
                            {{ number_format($summary['note_effect_total'] ?? 0, 2) }}
                        </td>
                        <td colspan="2"></td>
                    </tr>
                </tfoot>
                @endif
            </table>
        </div>
    </div>
</div>
@endsection