@extends('layouts.app')

@section('title', 'VAT Return Report')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="flex items-center space-x-4">
            <a href="{{ route('reports.index') }}" class="p-2 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg transition-colors">
                <i class="fas fa-arrow-left text-gray-600 dark:text-gray-400"></i>
            </a>
            <div>
                <h1 class="text-2xl font-bold text-gray-800 dark:text-white">VAT Return Report</h1>
                <p class="text-gray-500 dark:text-gray-400">{{ display_date($fromDate) }} - {{ display_date($toDate) }}</p>
            </div>
        </div>
        <div class="flex items-center space-x-3">
            <button onclick="window.print()" class="px-4 py-2 border border-gray-200 dark:border-gray-600 text-gray-700 dark:text-gray-300 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                <i class="fas fa-print mr-2"></i> Print
            </button>
        </div>
    </div>

    <!-- Date Filter -->
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6">
        <form action="{{ route('reports.vat-return') }}" method="GET" class="flex flex-wrap items-end gap-4">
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

    <!-- Company Info -->
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6">
        <div class="text-center mb-6">
            <h2 class="text-xl font-bold text-gray-800 dark:text-white">{{ $company->name ?? 'Company Name' }}</h2>
            @if($company->pan_number)
            <p class="text-gray-600 dark:text-gray-400">PAN: {{ $company->pan_number }}</p>
            @endif
            <p class="text-gray-500 dark:text-gray-400 text-sm">VAT Return for the period {{ display_date($fromDate, 'd M Y') }} to {{ display_date($toDate, 'd M Y') }}</p>
            <p class="text-gray-400 text-xs">BS: {{ nepali_date($fromDate) }} to {{ nepali_date($toDate) }}</p>
        </div>

        <!-- Output VAT (Sales) Section -->
        <div class="mb-8">
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4 flex items-center">
                <span class="w-8 h-8 bg-green-100 dark:bg-green-900/30 text-green-600 rounded-lg flex items-center justify-center mr-3 text-sm">A</span>
                Output VAT (On Sales)
            </h3>
            <div class="bg-gray-50 dark:bg-gray-700/50 rounded-lg overflow-hidden">
                <table class="w-full">
                    <thead>
                        <tr class="bg-green-50 dark:bg-green-900/20">
                            <th class="text-left px-6 py-3 text-sm font-medium text-gray-700 dark:text-gray-300">Particulars</th>
                            <th class="text-right px-6 py-3 text-sm font-medium text-gray-700 dark:text-gray-300">Amount (NPR)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-gray-600">
                        <tr>
                            <td class="px-6 py-3 text-gray-600 dark:text-gray-400">Total Invoices Issued</td>
                            <td class="px-6 py-3 text-right text-gray-800 dark:text-white font-medium">{{ number_format($salesData->total_invoices ?? 0) }}</td>
                        </tr>
                        <tr>
                            <td class="px-6 py-3 text-gray-600 dark:text-gray-400">Total Sales (Incl. Tax)</td>
                            <td class="px-6 py-3 text-right text-gray-800 dark:text-white font-medium">{{ number_format($salesData->total_sales ?? 0, 2) }}</td>
                        </tr>
                        <tr>
                            <td class="px-6 py-3 text-gray-600 dark:text-gray-400">Taxable Sales</td>
                            <td class="px-6 py-3 text-right text-gray-800 dark:text-white font-medium">{{ number_format($salesData->total_taxable_sales ?? 0, 2) }}</td>
                        </tr>
                        <tr>
                            <td class="px-6 py-3 text-gray-600 dark:text-gray-400">Exempt / Zero-Rated Sales</td>
                            <td class="px-6 py-3 text-right text-gray-800 dark:text-white font-medium">{{ number_format($exemptSales ?? 0, 2) }}</td>
                        </tr>
                        <tr>
                            <td class="px-6 py-3 text-gray-600 dark:text-gray-400">Less: Credit Notes (Sales Returns)</td>
                            <td class="px-6 py-3 text-right text-red-600 font-medium">({{ number_format($creditNoteTotal ?? 0, 2) }})</td>
                        </tr>
                        <tr class="bg-green-50 dark:bg-green-900/30">
                            <td class="px-6 py-3 font-semibold text-gray-800 dark:text-white">Output VAT (13%)</td>
                            <td class="px-6 py-3 text-right font-bold text-green-700 dark:text-green-400 text-lg">{{ number_format($netOutputVat, 2) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Input VAT (Purchases) Section -->
        <div class="mb-8">
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4 flex items-center">
                <span class="w-8 h-8 bg-blue-100 dark:bg-blue-900/30 text-blue-600 rounded-lg flex items-center justify-center mr-3 text-sm">B</span>
                Input VAT (On Purchases)
            </h3>
            <div class="bg-gray-50 dark:bg-gray-700/50 rounded-lg overflow-hidden">
                <table class="w-full">
                    <thead>
                        <tr class="bg-blue-50 dark:bg-blue-900/20">
                            <th class="text-left px-6 py-3 text-sm font-medium text-gray-700 dark:text-gray-300">Particulars</th>
                            <th class="text-right px-6 py-3 text-sm font-medium text-gray-700 dark:text-gray-300">Amount (NPR)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-gray-600">
                        <tr>
                            <td class="px-6 py-3 text-gray-600 dark:text-gray-400">Total Purchase Invoices</td>
                            <td class="px-6 py-3 text-right text-gray-800 dark:text-white font-medium">{{ number_format($purchaseData->total_purchases ?? 0) }}</td>
                        </tr>
                        <tr>
                            <td class="px-6 py-3 text-gray-600 dark:text-gray-400">Total Purchases (Incl. Tax)</td>
                            <td class="px-6 py-3 text-right text-gray-800 dark:text-white font-medium">{{ number_format($purchaseData->total_purchases_amount ?? 0, 2) }}</td>
                        </tr>
                        <tr>
                            <td class="px-6 py-3 text-gray-600 dark:text-gray-400">Taxable Purchases</td>
                            <td class="px-6 py-3 text-right text-gray-800 dark:text-white font-medium">{{ number_format($purchaseData->total_taxable_purchases ?? 0, 2) }}</td>
                        </tr>
                        <tr>
                            <td class="px-6 py-3 text-gray-600 dark:text-gray-400">Less: Debit Notes (Purchase Returns)</td>
                            <td class="px-6 py-3 text-right text-red-600 font-medium">({{ number_format($debitNoteTotal ?? 0, 2) }})</td>
                        </tr>
                        <tr class="bg-blue-50 dark:bg-blue-900/30">
                            <td class="px-6 py-3 font-semibold text-gray-800 dark:text-white">Input VAT (13%)</td>
                            <td class="px-6 py-3 text-right font-bold text-blue-700 dark:text-blue-400 text-lg">{{ number_format($netInputVat, 2) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- VAT Payable/Receivable -->
        <div class="border-t-2 border-gray-200 dark:border-gray-600 pt-6">
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4 flex items-center">
                <span class="w-8 h-8 bg-orange-100 dark:bg-orange-900/30 text-orange-600 rounded-lg flex items-center justify-center mr-3 text-sm">C</span>
                Net VAT (A - B)
            </h3>
            <div class="rounded-lg p-6 {{ $vatPayable >= 0 ? 'bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800' : 'bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-800' }}">
                <div class="flex justify-between items-center">
                    <div>
                        <p class="text-lg font-semibold {{ $vatPayable >= 0 ? 'text-red-700 dark:text-red-400' : 'text-green-700 dark:text-green-400' }}">
                            {{ $vatPayable >= 0 ? 'VAT Payable to IRD' : 'VAT Refundable / Credit' }}
                        </p>
                        <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Output VAT ({{ number_format($netOutputVat, 2) }}) - Input VAT ({{ number_format($netInputVat, 2) }})</p>
                    </div>
                    <p class="text-3xl font-bold {{ $vatPayable >= 0 ? 'text-red-700 dark:text-red-400' : 'text-green-700 dark:text-green-400' }}">
                        NPR {{ number_format(abs($vatPayable), 2) }}
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
