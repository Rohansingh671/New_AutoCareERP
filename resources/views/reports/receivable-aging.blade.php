@extends('layouts.app')

@section('content')
@php
$totalOutstanding = $customers->sum('total_outstanding');
$overdueAmount = $customers->sum(fn($c) => $c->aging['days_30'] + $c->aging['days_60'] + $c->aging['days_90'] + $c->aging['over_90']);
$customerCount = $customers->count();
$criticalCount = $customers->filter(fn($c) => $c->aging['over_90'] > 0)->count();

// Calculate product vs service breakdown
$totalProductOutstanding = $customers->sum(fn($c) => $c->product_outstanding ?? 0);
$totalJobOutstanding = $customers->sum(fn($c) => $c->job_outstanding ?? 0);
@endphp
<div class="space-y-6">
    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Accounts Receivable Aging Report</h1>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
                Outstanding customer balances grouped by aging period (Product + Service Sales)
            </p>
            <p class="text-xs text-gray-400 mt-0.5">
                As of {{ isset($asOfDate) ? \Carbon\Carbon::parse($asOfDate)->format('M d, Y') : now()->format('M d, Y') }}
            </p>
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
                    <p class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Total Receivable</p>
                    <p class="text-xl font-bold text-gray-900 dark:text-white mt-1">Rs. {{ number_format($totalOutstanding, 2) }}</p>
                </div>
                <div class="w-10 h-10 bg-blue-100 dark:bg-blue-900/30 rounded-lg flex items-center justify-center">
                    <i class="fas fa-file-invoice-dollar text-blue-600 dark:text-blue-400"></i>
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
                    <p class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Customers</p>
                    <p class="text-xl font-bold text-gray-900 dark:text-white mt-1">{{ $customerCount }}</p>
                </div>
                <div class="w-10 h-10 bg-green-100 dark:bg-green-900/30 rounded-lg flex items-center justify-center">
                    <i class="fas fa-users text-green-600 dark:text-green-400"></i>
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

    {{-- Source Breakdown --}}
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-4">
            <div class="flex items-center gap-2 text-sm text-gray-600 dark:text-gray-400">
                <span class="w-3 h-3 bg-green-500 rounded-full inline-block"></span>
                Product Bills:
                <span class="font-semibold text-gray-800 dark:text-white">Rs. {{ number_format($totalProductOutstanding, 2) }}</span>
            </div>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-4">
            <div class="flex items-center gap-2 text-sm text-gray-600 dark:text-gray-400">
                <span class="w-3 h-3 bg-purple-500 rounded-full inline-block"></span>
                Service Jobs:
                <span class="font-semibold text-gray-800 dark:text-white">Rs. {{ number_format($totalJobOutstanding, 2) }}</span>
            </div>
        </div>
    </div>

    {{-- Table --}}
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="bg-gray-50 dark:bg-gray-700/50">
                        <th class="px-4 py-3 text-left font-semibold text-gray-700 dark:text-gray-300">Customer Name</th>
                        <th class="px-4 py-3 text-center font-semibold text-gray-700 dark:text-gray-300">Type</th>
                        <th class="px-4 py-3 text-right font-semibold text-gray-700 dark:text-gray-300">Current<br><span class="text-xs font-normal">(0-30 days)</span></th>
                        <th class="px-4 py-3 text-right font-semibold text-gray-700 dark:text-gray-300">31-60<br><span class="text-xs font-normal">Days</span></th>
                        <th class="px-4 py-3 text-right font-semibold text-gray-700 dark:text-gray-300">61-90<br><span class="text-xs font-normal">Days</span></th>
                        <th class="px-4 py-3 text-right font-semibold text-gray-700 dark:text-gray-300">91-120<br><span class="text-xs font-normal">Days</span></th>
                        <th class="px-4 py-3 text-right font-semibold text-red-600 dark:text-red-400">Over 120<br><span class="text-xs font-normal">Days</span></th>
                        <th class="px-4 py-3 text-right font-semibold text-gray-700 dark:text-gray-300">Total</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    @forelse($customers as $customer)
                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/30 transition-colors">
                        <td class="px-4 py-3 text-gray-800 dark:text-white font-medium">{{ $customer->name }}</td>
                        <td class="px-4 py-3 text-center">
                            @php
                            $source = $customer->source ?? 'product';
                            @endphp
                            @if($source === 'both')
                            <span class="px-2 py-1 text-xs font-medium rounded-full bg-purple-100 text-purple-700 dark:bg-purple-900/30 dark:text-purple-400">
                                <i class="fas fa-box mr-1"></i><i class="fas fa-wrench mr-1"></i> Both
                            </span>
                            @elseif($source === 'service')
                            <span class="px-2 py-1 text-xs font-medium rounded-full bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-400">
                                <i class="fas fa-wrench mr-1"></i> Service
                            </span>
                            @else
                            <span class="px-2 py-1 text-xs font-medium rounded-full bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-400">
                                <i class="fas fa-box mr-1"></i> Product
                            </span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-right text-gray-800 dark:text-white">
                            Rs. {{ number_format($customer->aging['current'], 2) }}
                        </td>
                        <td class="px-4 py-3 text-right text-gray-800 dark:text-white">
                            Rs. {{ number_format($customer->aging['days_30'], 2) }}
                        </td>
                        <td class="px-4 py-3 text-right text-gray-800 dark:text-white">
                            Rs. {{ number_format($customer->aging['days_60'], 2) }}
                        </td>
                        <td class="px-4 py-3 text-right {{ $customer->aging['days_90'] > 0 ? 'text-red-600 dark:text-red-400 font-semibold' : 'text-gray-800 dark:text-white' }}">
                            Rs. {{ number_format($customer->aging['days_90'], 2) }}
                        </td>
                        <td class="px-4 py-3 text-right {{ $customer->aging['over_90'] > 0 ? 'text-red-600 dark:text-red-400 font-semibold' : 'text-gray-800 dark:text-white' }}">
                            Rs. {{ number_format($customer->aging['over_90'], 2) }}
                        </td>
                        <td class="px-4 py-3 text-right text-gray-900 dark:text-white font-bold">
                            Rs. {{ number_format($customer->total_outstanding, 2) }}
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="px-4 py-8 text-center text-gray-500 dark:text-gray-400">
                            <div class="flex flex-col items-center gap-2">
                                <svg class="w-10 h-10 text-gray-300 dark:text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                </svg>
                                <p>No outstanding receivables found.</p>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
                @if($customers->count() > 0)
                <tfoot>
                    @php
                    $totCurrent = $customers->sum(fn($c) => $c->aging['current']);
                    $tot30 = $customers->sum(fn($c) => $c->aging['days_30']);
                    $tot60 = $customers->sum(fn($c) => $c->aging['days_60']);
                    $tot90 = $customers->sum(fn($c) => $c->aging['days_90']);
                    $totOver90 = $customers->sum(fn($c) => $c->aging['over_90']);
                    $totAll = $customers->sum('total_outstanding');
                    @endphp
                    <tr class="bg-gray-50 dark:bg-gray-700/50 border-t-2 border-gray-200 dark:border-gray-600">
                        <td colspan="2" class="px-4 py-3 font-bold text-gray-900 dark:text-white">Total</td>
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