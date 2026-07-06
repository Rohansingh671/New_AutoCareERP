@extends('layouts.app')

@section('title', __('messages.ird_purchase_register'))

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="flex items-center space-x-4">
            @if(auth()->user()->hasPermission('reports.view'))
            <a href="{{ route('reports.index') }}" class="p-2 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg transition-colors">
                <i class="fas fa-arrow-left text-gray-600 dark:text-gray-400"></i>
            </a>
            @endif
            <div>
                <h1 class="text-2xl font-bold text-gray-800 dark:text-white">{{ __('messages.ird_purchase_register') }}</h1>
                <p class="text-gray-500 dark:text-gray-400">{{ display_date($fromDate) }} - {{ display_date($toDate) }} | {{ $version }}</p>
            </div>
        </div>
        <div class="flex items-center space-x-3">
            <button onclick="window.print()" class="px-4 py-2 border border-gray-200 dark:border-gray-600 text-gray-700 dark:text-gray-300 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                <i class="fas fa-print mr-2"></i> Print
            </button>
            @if(auth()->user()->hasAnyPermission(['ird-reports.export', 'reports.view', 'reports.export']))
                <a href="{{ route('reports.purchase-register.excel', ['from_date' => request('from_date'), 'to_date' => request('to_date')]) }}"
                   class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition-colors">
                    <i class="fas fa-file-excel mr-2"></i> Excel
                </a>
            @endif
        </div>
    </div>

    <!-- Date Filter -->
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6">
        <form action="{{ route('reports.purchase-register') }}" method="GET" class="flex flex-wrap items-end gap-4">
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
            <p class="text-sm text-gray-500 dark:text-gray-400">Total Purchases</p>
            <p class="text-2xl font-bold text-gray-800 dark:text-white">{{ $summary['row_count'] }}</p>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-4">
            <p class="text-sm text-gray-500 dark:text-gray-400">Total Taxable</p>
            <p class="text-2xl font-bold text-gray-800 dark:text-white">{{ number_format($summary['taxable_amount'], 2) }}</p>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-4">
            <p class="text-sm text-gray-500 dark:text-gray-400">Total VAT</p>
            <p class="text-2xl font-bold text-orange-600">{{ number_format($summary['vat_amount'], 2) }}</p>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-4">
            <p class="text-sm text-gray-500 dark:text-gray-400">Total Amount</p>
            <p class="text-2xl font-bold text-blue-600">{{ number_format($summary['total_amount'], 2) }}</p>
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
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Purchase No.</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Supplier Name</th>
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
                    @forelse($rows as $row)
                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                        <td class="px-4 py-3 text-gray-600 dark:text-gray-400 text-sm">{{ $row['sn'] }}</td>
                        <td class="px-4 py-3 text-gray-600 dark:text-gray-400 text-sm">{{ $row['entry_type'] }}</td>
                        <td class="px-4 py-3 text-gray-600 dark:text-gray-400 text-sm">{{ $row['ad_date'] }}</td>
                        <td class="px-4 py-3 text-gray-600 dark:text-gray-400 text-sm">{{ $row['bs_date'] }}</td>
                        <td class="px-4 py-3">
                            <span class="text-primary-500 font-medium text-sm">{{ $row['invoice_no'] }}</span>
                        </td>
                        <td class="px-4 py-3 text-gray-800 dark:text-white text-sm">{{ $row['party_name'] }}</td>
                        <td class="px-4 py-3 text-sm">
                            @if($row['party_pan'])
                            <span class="text-orange-600 font-medium">{{ $row['party_pan'] }}</span>
                            @else
                            <span class="text-gray-400">-</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-right text-gray-800 dark:text-white text-sm">{{ number_format($row['taxable_amount'], 2) }}</td>
                        <td class="px-4 py-3 text-right text-gray-800 dark:text-white text-sm">{{ number_format($row['exempt_zero_rated_amount'], 2) }}</td>
                        <td class="px-4 py-3 text-right text-gray-800 dark:text-white text-sm">{{ number_format($row['vat_amount'], 2) }}</td>
                        <td class="px-4 py-3 text-right font-medium text-gray-800 dark:text-white text-sm">{{ number_format($row['total_amount'], 2) }}</td>
                        <td class="px-4 py-3 text-right text-gray-800 dark:text-white text-sm">{{ number_format($row['note_effect'], 2) }}</td>
                        <td class="px-4 py-3 text-center">
                            <span class="px-2 py-1 text-xs font-medium rounded-full {{ $row['cancellation_status'] === 'Cancelled' ? 'bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-400' : 'bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400' }}">
                                {{ $row['cancellation_status'] }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-gray-600 dark:text-gray-400 text-sm">{{ $row['reference_no'] ?: '-' }}</td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="14" class="px-6 py-12 text-center text-gray-500 dark:text-gray-400">
                            <i class="fas fa-boxes text-4xl mb-3 text-gray-300 dark:text-gray-600"></i>
                            <p>No purchases found for this period</p>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
                @if($rows->count() > 0)
                <tfoot>
                    <tr class="bg-gray-50 dark:bg-gray-700 font-bold">
                        <td colspan="7" class="px-4 py-3 text-gray-800 dark:text-white">TOTAL</td>
                        <td class="px-4 py-3 text-right text-gray-800 dark:text-white">{{ number_format($summary['taxable_amount'], 2) }}</td>
                        <td class="px-4 py-3 text-right text-gray-800 dark:text-white">{{ number_format($summary['exempt_zero_rated_amount'], 2) }}</td>
                        <td class="px-4 py-3 text-right text-gray-800 dark:text-white">{{ number_format($summary['vat_amount'], 2) }}</td>
                        <td class="px-4 py-3 text-right text-gray-800 dark:text-white">{{ number_format($summary['total_amount'], 2) }}</td>
                        <td class="px-4 py-3 text-right text-gray-800 dark:text-white">{{ number_format($summary['note_effect_total'], 2) }}</td>
                        <td colspan="2"></td>
                    </tr>
                </tfoot>
                @endif
            </table>
        </div>
    </div>
</div>
@endsection