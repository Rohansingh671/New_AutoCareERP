@extends('layouts.app')

@section('content')
@php
    $totalOutstanding = $suppliers->sum('total_outstanding');
    $overdueAmount = $suppliers->sum(fn($s) => $s->aging['days_30'] + $s->aging['days_60'] + $s->aging['days_90'] + $s->aging['over_90']);
    $supplierCount = $suppliers->count();
    $criticalCount = $suppliers->filter(fn($s) => $s->aging['over_90'] > 0)->count();
@endphp
<div class="space-y-6">
    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Accounts Payable Aging Report</h1>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Outstanding supplier balances grouped by aging period</p>
        </div>
        <button onclick="window.print()" class="inline-flex items-center px-4 py-2 bg-red-600 hover:bg-red-700 text-white rounded-lg text-sm font-medium transition-colors">
            <i class="fas fa-print mr-2"></i> Print Report
        </button>
    </div>

    {{-- Stats Cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-5">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Total Payable</p>
                    <p class="text-xl font-bold text-gray-900 dark:text-white mt-1">Rs. {{ number_format($totalOutstanding, 2) }}</p>
                </div>
                <div class="w-10 h-10 bg-blue-100 dark:bg-blue-900/30 rounded-lg flex items-center justify-center">
                    <i class="fas fa-file-invoice text-blue-600 dark:text-blue-400"></i>
                </div>
            </div>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-5">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Overdue Amount</p>
                    <p class="text-xl font-bold text-red-600 dark:text-red-400 mt-1">Rs. {{ number_format($overdueAmount, 2) }}</p>
                </div>
                <div class="w-10 h-10 bg-red-100 dark:bg-red-900/30 rounded-lg flex items-center justify-center">
                    <i class="fas fa-exclamation-triangle text-red-600 dark:text-red-400"></i>
                </div>
            </div>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-5">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Suppliers</p>
                    <p class="text-xl font-bold text-gray-900 dark:text-white mt-1">{{ $supplierCount }}</p>
                </div>
                <div class="w-10 h-10 bg-green-100 dark:bg-green-900/30 rounded-lg flex items-center justify-center">
                    <i class="fas fa-truck text-green-600 dark:text-green-400"></i>
                </div>
            </div>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-5">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Critical (120+ Days)</p>
                    <p class="text-xl font-bold {{ $criticalCount > 0 ? 'text-red-600 dark:text-red-400' : 'text-gray-900 dark:text-white' }} mt-1">{{ $criticalCount }}</p>
                </div>
                <div class="w-10 h-10 bg-orange-100 dark:bg-orange-900/30 rounded-lg flex items-center justify-center">
                    <i class="fas fa-clock text-orange-600 dark:text-orange-400"></i>
                </div>
            </div>
        </div>
    </div>

    {{-- Table --}}
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="bg-gray-50 dark:bg-gray-700/50">
                        <th class="px-4 py-3 text-left font-semibold text-gray-700 dark:text-gray-300">Supplier Name</th>
                        <th class="px-4 py-3 text-right font-semibold text-gray-700 dark:text-gray-300">Current<br><span class="text-xs font-normal">(0-30 days)</span></th>
                        <th class="px-4 py-3 text-right font-semibold text-gray-700 dark:text-gray-300">31-60<br><span class="text-xs font-normal">Days</span></th>
                        <th class="px-4 py-3 text-right font-semibold text-gray-700 dark:text-gray-300">61-90<br><span class="text-xs font-normal">Days</span></th>
                        <th class="px-4 py-3 text-right font-semibold text-gray-700 dark:text-gray-300">91-120<br><span class="text-xs font-normal">Days</span></th>
                        <th class="px-4 py-3 text-right font-semibold text-red-600 dark:text-red-400">Over 120<br><span class="text-xs font-normal">Days</span></th>
                        <th class="px-4 py-3 text-right font-semibold text-gray-700 dark:text-gray-300">Total</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    @forelse($suppliers as $supplier)
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/30 transition-colors">
                            <td class="px-4 py-3 text-gray-800 dark:text-white font-medium">{{ $supplier->name }}</td>
                            <td class="px-4 py-3 text-right text-gray-800 dark:text-white">
                                Rs. {{ number_format($supplier->aging['current'], 2) }}
                            </td>
                            <td class="px-4 py-3 text-right text-gray-800 dark:text-white">
                                Rs. {{ number_format($supplier->aging['days_30'], 2) }}
                            </td>
                            <td class="px-4 py-3 text-right text-gray-800 dark:text-white">
                                Rs. {{ number_format($supplier->aging['days_60'], 2) }}
                            </td>
                            <td class="px-4 py-3 text-right {{ $supplier->aging['days_90'] > 0 ? 'text-red-600 dark:text-red-400 font-semibold' : 'text-gray-800 dark:text-white' }}">
                                Rs. {{ number_format($supplier->aging['days_90'], 2) }}
                            </td>
                            <td class="px-4 py-3 text-right {{ $supplier->aging['over_90'] > 0 ? 'text-red-600 dark:text-red-400 font-semibold' : 'text-gray-800 dark:text-white' }}">
                                Rs. {{ number_format($supplier->aging['over_90'], 2) }}
                            </td>
                            <td class="px-4 py-3 text-right text-gray-900 dark:text-white font-bold">
                                Rs. {{ number_format($supplier->total_outstanding, 2) }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-8 text-center text-gray-500 dark:text-gray-400">
                                <div class="flex flex-col items-center gap-2">
                                    <svg class="w-10 h-10 text-gray-300 dark:text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                    </svg>
                                    <p>No outstanding payables found.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                @if($suppliers->count() > 0)
                    <tfoot>
                        @php
                            $totCurrent = $suppliers->sum(fn($s) => $s->aging['current']);
                            $tot30 = $suppliers->sum(fn($s) => $s->aging['days_30']);
                            $tot60 = $suppliers->sum(fn($s) => $s->aging['days_60']);
                            $tot90 = $suppliers->sum(fn($s) => $s->aging['days_90']);
                            $totOver90 = $suppliers->sum(fn($s) => $s->aging['over_90']);
                            $totAll = $suppliers->sum('total_outstanding');
                        @endphp
                        <tr class="bg-gray-50 dark:bg-gray-700/50 border-t-2 border-gray-200 dark:border-gray-600">
                            <td class="px-4 py-3 font-bold text-gray-900 dark:text-white">Total</td>
                            <td class="px-4 py-3 text-right font-bold text-gray-900 dark:text-white">Rs. {{ number_format($totCurrent, 2) }}</td>
                            <td class="px-4 py-3 text-right font-bold text-gray-900 dark:text-white">Rs. {{ number_format($tot30, 2) }}</td>
                            <td class="px-4 py-3 text-right font-bold text-gray-900 dark:text-white">Rs. {{ number_format($tot60, 2) }}</td>
                            <td class="px-4 py-3 text-right font-bold {{ $tot90 > 0 ? 'text-red-600 dark:text-red-400' : 'text-gray-900 dark:text-white' }}">Rs. {{ number_format($tot90, 2) }}</td>
                            <td class="px-4 py-3 text-right font-bold {{ $totOver90 > 0 ? 'text-red-600 dark:text-red-400' : 'text-gray-900 dark:text-white' }}">Rs. {{ number_format($totOver90, 2) }}</td>
                            <td class="px-4 py-3 text-right font-bold text-gray-900 dark:text-white">Rs. {{ number_format($totAll, 2) }}</td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </div>
</div>
@endsection
