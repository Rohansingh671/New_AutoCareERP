@extends('layouts.app')

@section('title', __('messages.vat_summary'))

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="flex items-center space-x-4">
            <a href="{{ route('reports.index') }}" class="p-2 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg transition-colors">
                <i class="fas fa-arrow-left text-gray-600 dark:text-gray-400"></i>
            </a>
            <div>
                <h1 class="text-2xl font-bold text-gray-800 dark:text-white">{{ __('messages.vat_summary') }}</h1>
                <p class="text-gray-500 dark:text-gray-400">{{ display_date($fromDate) }} - {{ display_date($toDate) }}</p>
            </div>
        </div>
        <div class="flex items-center space-x-3">
            <button onclick="window.print()" class="px-4 py-2 border border-gray-200 dark:border-gray-600 text-gray-700 dark:text-gray-300 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                <i class="fas fa-print mr-2"></i> Print
            </button>
            <a href="{{ route('reports.vat-summary.pdf', ['from_date' => request('from_date'), 'to_date' => request('to_date')]) }}"
               class="px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700 transition-colors">
                <i class="fas fa-file-pdf mr-2"></i> PDF
            </a>
        </div>
    </div>

    <!-- Date Filter -->
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6">
        <form action="{{ route('reports.vat-summary') }}" method="GET" class="flex flex-wrap items-end gap-4">
            <div class="flex-1 min-w-[150px]">
                <x-date-input name="from_date" :value="$fromDate->toDateString()" label="From Date" />
            </div>
            <div class="flex-1 min-w-[150px]">
                <x-date-input name="to_date" :value="$toDate->toDateString()" label="To Date" />
            </div>
            <button type="submit" class="px-6 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors">
                <i class="fas fa-filter mr-2"></i> Generate
            </button>
        </form>
    </div>

    <!-- Summary Cards -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Output VAT</p>
                    <p class="text-2xl font-bold text-green-600">Rs. {{ number_format($netOutputVat, 2) }}</p>
                </div>
                <div class="w-12 h-12 bg-green-100 dark:bg-green-900/30 rounded-full flex items-center justify-center">
                    <i class="fas fa-arrow-up text-green-600"></i>
                </div>
            </div>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Input VAT</p>
                    <p class="text-2xl font-bold text-blue-600">Rs. {{ number_format($netInputVat, 2) }}</p>
                </div>
                <div class="w-12 h-12 bg-blue-100 dark:bg-blue-900/30 rounded-full flex items-center justify-center">
                    <i class="fas fa-arrow-down text-blue-600"></i>
                </div>
            </div>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6 {{ $netVat >= 0 ? 'border-red-200 dark:border-red-800' : 'border-green-200 dark:border-green-800' }}">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-gray-500 dark:text-gray-400">{{ $netVat >= 0 ? 'VAT Payable' : 'VAT Refundable' }}</p>
                    <p class="text-2xl font-bold {{ $netVat >= 0 ? 'text-red-600' : 'text-green-600' }}">Rs. {{ number_format(abs($netVat), 2) }}</p>
                </div>
                <div class="w-12 h-12 {{ $netVat >= 0 ? 'bg-red-100 dark:bg-red-900/30' : 'bg-green-100 dark:bg-green-900/30' }} rounded-full flex items-center justify-center">
                    <i class="fas {{ $netVat >= 0 ? 'fa-file-invoice-dollar text-red-600' : 'fa-hand-holding-usd text-green-600' }}"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Output VAT Section -->
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700">
            <div class="px-6 py-4 border-b border-gray-100 dark:border-gray-700">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white flex items-center">
                    <span class="w-8 h-8 bg-green-100 dark:bg-green-900/30 text-green-600 rounded-lg flex items-center justify-center mr-3 text-sm">A</span>
                    Output VAT (On Sales)
                </h3>
            </div>
            <div class="p-6">
                <table class="w-full">
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                        <tr>
                            <td class="py-3 text-gray-600 dark:text-gray-400">Total Invoices</td>
                            <td class="py-3 text-right font-medium text-gray-800 dark:text-white">{{ number_format($salesSummary->total_invoices ?? 0) }}</td>
                        </tr>
                        <tr>
                            <td class="py-3 text-gray-600 dark:text-gray-400">Total Sales (Taxable)</td>
                            <td class="py-3 text-right font-medium text-gray-800 dark:text-white">Rs. {{ number_format($salesSummary->total_taxable ?? 0, 2) }}</td>
                        </tr>
                        @if($salesByCategory->has('vatable'))
                        <tr>
                            <td class="py-3 text-gray-600 dark:text-gray-400 pl-4">- Vatable Sales (13%)</td>
                            <td class="py-3 text-right text-gray-600 dark:text-gray-400">Rs. {{ number_format($salesByCategory['vatable']->taxable_amount ?? 0, 2) }}</td>
                        </tr>
                        @endif
                        @if($salesByCategory->has('exempt'))
                        <tr>
                            <td class="py-3 text-gray-600 dark:text-gray-400 pl-4">- Exempt Sales</td>
                            <td class="py-3 text-right text-gray-600 dark:text-gray-400">Rs. {{ number_format($salesByCategory['exempt']->taxable_amount ?? 0, 2) }}</td>
                        </tr>
                        @endif
                        @if($salesByCategory->has('zero_rated'))
                        <tr>
                            <td class="py-3 text-gray-600 dark:text-gray-400 pl-4">- Zero-Rated Sales</td>
                            <td class="py-3 text-right text-gray-600 dark:text-gray-400">Rs. {{ number_format($salesByCategory['zero_rated']->taxable_amount ?? 0, 2) }}</td>
                        </tr>
                        @endif
                        <tr>
                            <td class="py-3 text-gray-600 dark:text-gray-400">Output VAT Collected</td>
                            <td class="py-3 text-right font-medium text-green-600">Rs. {{ number_format($salesSummary->total_vat ?? 0, 2) }}</td>
                        </tr>
                        <tr>
                            <td class="py-3 text-red-600">Less: Credit Notes ({{ $creditNotes->count ?? 0 }})</td>
                            <td class="py-3 text-right text-red-600">(Rs. {{ number_format($creditNotes->vat_amount ?? 0, 2) }})</td>
                        </tr>
                        <tr class="bg-green-50 dark:bg-green-900/20">
                            <td class="py-3 font-semibold text-gray-800 dark:text-white">Net Output VAT</td>
                            <td class="py-3 text-right font-bold text-green-600 text-lg">Rs. {{ number_format($netOutputVat, 2) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Input VAT Section -->
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700">
            <div class="px-6 py-4 border-b border-gray-100 dark:border-gray-700">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white flex items-center">
                    <span class="w-8 h-8 bg-blue-100 dark:bg-blue-900/30 text-blue-600 rounded-lg flex items-center justify-center mr-3 text-sm">B</span>
                    Input VAT (On Purchases)
                </h3>
            </div>
            <div class="p-6">
                <table class="w-full">
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                        <tr>
                            <td class="py-3 text-gray-600 dark:text-gray-400">Total Purchase Invoices</td>
                            <td class="py-3 text-right font-medium text-gray-800 dark:text-white">{{ number_format($purchaseSummary->total_invoices ?? 0) }}</td>
                        </tr>
                        <tr>
                            <td class="py-3 text-gray-600 dark:text-gray-400">Total Purchases (Taxable)</td>
                            <td class="py-3 text-right font-medium text-gray-800 dark:text-white">Rs. {{ number_format($purchaseSummary->total_taxable ?? 0, 2) }}</td>
                        </tr>
                        @if($purchasesByCategory->has('vatable'))
                        <tr>
                            <td class="py-3 text-gray-600 dark:text-gray-400 pl-4">- Vatable Purchases (13%)</td>
                            <td class="py-3 text-right text-gray-600 dark:text-gray-400">Rs. {{ number_format($purchasesByCategory['vatable']->taxable_amount ?? 0, 2) }}</td>
                        </tr>
                        @endif
                        @if($purchasesByCategory->has('exempt'))
                        <tr>
                            <td class="py-3 text-gray-600 dark:text-gray-400 pl-4">- Exempt Purchases</td>
                            <td class="py-3 text-right text-gray-600 dark:text-gray-400">Rs. {{ number_format($purchasesByCategory['exempt']->taxable_amount ?? 0, 2) }}</td>
                        </tr>
                        @endif
                        <tr>
                            <td class="py-3 text-gray-600 dark:text-gray-400">Input VAT Paid</td>
                            <td class="py-3 text-right font-medium text-blue-600">Rs. {{ number_format($purchaseSummary->total_vat ?? 0, 2) }}</td>
                        </tr>
                        <tr>
                            <td class="py-3 text-red-600">Less: Debit Notes ({{ $debitNotes->count ?? 0 }})</td>
                            <td class="py-3 text-right text-red-600">(Rs. {{ number_format($debitNotes->vat_amount ?? 0, 2) }})</td>
                        </tr>
                        <tr class="bg-blue-50 dark:bg-blue-900/20">
                            <td class="py-3 font-semibold text-gray-800 dark:text-white">Net Input VAT</td>
                            <td class="py-3 text-right font-bold text-blue-600 text-lg">Rs. {{ number_format($netInputVat, 2) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Monthly Breakdown -->
    @if($monthlyBreakdown->count() > 1)
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700">
        <div class="px-6 py-4 border-b border-gray-100 dark:border-gray-700">
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white">Monthly VAT Breakdown</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr class="bg-gray-50 dark:bg-gray-700">
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Month</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Output VAT</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Input VAT</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Net VAT</th>
                        <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    @foreach($monthlyBreakdown as $month)
                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                        <td class="px-6 py-4 font-medium text-gray-800 dark:text-white">{{ $month['month'] }}</td>
                        <td class="px-6 py-4 text-right text-green-600">Rs. {{ number_format($month['output_vat'], 2) }}</td>
                        <td class="px-6 py-4 text-right text-blue-600">Rs. {{ number_format($month['input_vat'], 2) }}</td>
                        <td class="px-6 py-4 text-right font-semibold {{ $month['net_vat'] >= 0 ? 'text-red-600' : 'text-green-600' }}">
                            Rs. {{ number_format(abs($month['net_vat']), 2) }}
                        </td>
                        <td class="px-6 py-4 text-center">
                            @if($month['net_vat'] >= 0)
                                <span class="px-2 py-1 text-xs font-medium bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-400 rounded-full">Payable</span>
                            @else
                                <span class="px-2 py-1 text-xs font-medium bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-400 rounded-full">Credit</span>
                            @endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr class="bg-gray-100 dark:bg-gray-700 font-bold">
                        <td class="px-6 py-4 text-gray-800 dark:text-white">TOTAL</td>
                        <td class="px-6 py-4 text-right text-green-600">Rs. {{ number_format($monthlyBreakdown->sum('output_vat'), 2) }}</td>
                        <td class="px-6 py-4 text-right text-blue-600">Rs. {{ number_format($monthlyBreakdown->sum('input_vat'), 2) }}</td>
                        <td class="px-6 py-4 text-right {{ $netVat >= 0 ? 'text-red-600' : 'text-green-600' }}">
                            Rs. {{ number_format(abs($netVat), 2) }}
                        </td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
    @endif

    <!-- Net VAT Summary -->
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6">
        <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4 flex items-center">
            <span class="w-8 h-8 bg-orange-100 dark:bg-orange-900/30 text-orange-600 rounded-lg flex items-center justify-center mr-3 text-sm">C</span>
            Net VAT Summary (A - B)
        </h3>
        <div class="rounded-lg p-6 {{ $netVat >= 0 ? 'bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800' : 'bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-800' }}">
            <div class="flex justify-between items-center">
                <div>
                    <p class="text-lg font-semibold {{ $netVat >= 0 ? 'text-red-700 dark:text-red-400' : 'text-green-700 dark:text-green-400' }}">
                        {{ $netVat >= 0 ? 'VAT Payable to IRD' : 'VAT Refundable / Credit Balance' }}
                    </p>
                    <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
                        Output VAT (Rs. {{ number_format($netOutputVat, 2) }}) - Input VAT (Rs. {{ number_format($netInputVat, 2) }})
                    </p>
                </div>
                <p class="text-3xl font-bold {{ $netVat >= 0 ? 'text-red-700 dark:text-red-400' : 'text-green-700 dark:text-green-400' }}">
                    Rs. {{ number_format(abs($netVat), 2) }}
                </p>
            </div>
        </div>
    </div>
</div>
@endsection
