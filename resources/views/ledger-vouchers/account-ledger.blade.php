@extends('layouts.app')

@section('title', 'Account Ledger - ' . $account->name)

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="flex items-center space-x-4">
            <a href="{{ route('ledger-vouchers.index') }}" class="p-2 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg transition-colors">
                <i class="fas fa-arrow-left text-gray-600 dark:text-gray-400"></i>
            </a>
            <div>
                <h1 class="text-2xl font-bold text-gray-800 dark:text-white">Account Ledger</h1>
                <p class="text-gray-500 dark:text-gray-400">
                    <span class="font-mono">{{ $account->code }}</span> - {{ $account->name }}
                </p>
            </div>
        </div>
        <button onclick="window.print()" class="px-4 py-2 border border-gray-200 dark:border-gray-600 text-gray-700 dark:text-gray-300 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
            <i class="fas fa-print mr-2"></i> Print
        </button>
    </div>

    <!-- Date Filter -->
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6">
        <form action="{{ route('ledger-vouchers.account-ledger', $account) }}" method="GET" class="flex flex-wrap items-end gap-4">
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
            <p class="text-sm text-gray-500 dark:text-gray-400">Opening Balance</p>
            <p class="text-xl font-bold {{ $openingBalance >= 0 ? 'text-green-600' : 'text-red-600' }}">
                Rs. {{ number_format(abs($openingBalance), 2) }}
                <span class="text-sm font-normal">{{ $openingBalance >= 0 ? 'Dr' : 'Cr' }}</span>
            </p>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-4">
            <p class="text-sm text-gray-500 dark:text-gray-400">Total Debit</p>
            <p class="text-xl font-bold text-green-600">Rs. {{ number_format($totalDebit, 2) }}</p>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-4">
            <p class="text-sm text-gray-500 dark:text-gray-400">Total Credit</p>
            <p class="text-xl font-bold text-blue-600">Rs. {{ number_format($totalCredit, 2) }}</p>
        </div>
        <div class="bg-primary-50 dark:bg-primary-900/20 rounded-xl shadow-sm border border-primary-200 dark:border-primary-800 p-4">
            <p class="text-sm text-primary-600 dark:text-primary-400">Closing Balance</p>
            <p class="text-xl font-bold text-primary-700 dark:text-primary-300">
                Rs. {{ number_format(abs($closingBalance), 2) }}
                <span class="text-sm font-normal">{{ $closingBalance >= 0 ? 'Dr' : 'Cr' }}</span>
            </p>
        </div>
    </div>

    <!-- Ledger Table -->
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr class="bg-gray-50 dark:bg-gray-700">
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Date</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Voucher #</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Type</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Description</th>
                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Debit</th>
                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Credit</th>
                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Balance</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    <!-- Opening Balance Row -->
                    <tr class="bg-gray-50 dark:bg-gray-700/50">
                        <td class="px-4 py-3 text-gray-600 dark:text-gray-400 text-sm">{{ display_date_short($fromDate) }}</td>
                        <td class="px-4 py-3 text-gray-800 dark:text-white font-medium text-sm" colspan="3">Opening Balance</td>
                        <td class="px-4 py-3 text-right text-gray-400 text-sm">-</td>
                        <td class="px-4 py-3 text-right text-gray-400 text-sm">-</td>
                        <td class="px-4 py-3 text-right font-bold text-sm {{ $openingBalance >= 0 ? 'text-green-600' : 'text-red-600' }}">
                            {{ number_format(abs($openingBalance), 2) }} {{ $openingBalance >= 0 ? 'Dr' : 'Cr' }}
                        </td>
                    </tr>

                    @forelse($transactions as $txn)
                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                        <td class="px-4 py-3 text-gray-600 dark:text-gray-400 text-sm">
                            {{ display_date_short(\Carbon\Carbon::parse($txn['date'])) }}
                        </td>
                        <td class="px-4 py-3 text-primary-600 font-medium text-sm">{{ $txn['voucher_number'] }}</td>
                        <td class="px-4 py-3">
                            @php
                                $typeClass = $txn['type'] === 'Ledger'
                                    ? 'bg-purple-100 text-purple-700 dark:bg-purple-900/30 dark:text-purple-400'
                                    : 'bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-400';
                            @endphp
                            <span class="px-2 py-1 text-xs font-medium {{ $typeClass }} rounded-full">
                                {{ $txn['type'] }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-gray-600 dark:text-gray-400 text-sm max-w-xs truncate">
                            {{ $txn['description'] ?? '-' }}
                        </td>
                        <td class="px-4 py-3 text-right text-sm {{ $txn['debit'] > 0 ? 'text-green-600 font-medium' : 'text-gray-400' }}">
                            {{ $txn['debit'] > 0 ? number_format($txn['debit'], 2) : '-' }}
                        </td>
                        <td class="px-4 py-3 text-right text-sm {{ $txn['credit'] > 0 ? 'text-blue-600 font-medium' : 'text-gray-400' }}">
                            {{ $txn['credit'] > 0 ? number_format($txn['credit'], 2) : '-' }}
                        </td>
                        <td class="px-4 py-3 text-right font-medium text-sm {{ $txn['balance'] >= 0 ? 'text-green-600' : 'text-red-600' }}">
                            {{ number_format(abs($txn['balance']), 2) }} {{ $txn['balance'] >= 0 ? 'Dr' : 'Cr' }}
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="px-6 py-8 text-center text-gray-500 dark:text-gray-400">
                            No transactions found for this period
                        </td>
                    </tr>
                    @endforelse
                </tbody>
                <tfoot>
                    <tr class="bg-gray-100 dark:bg-gray-700">
                        <td colspan="4" class="px-4 py-3 font-bold text-gray-800 dark:text-white text-right">TOTAL</td>
                        <td class="px-4 py-3 text-right font-bold text-green-600">{{ number_format($totalDebit, 2) }}</td>
                        <td class="px-4 py-3 text-right font-bold text-blue-600">{{ number_format($totalCredit, 2) }}</td>
                        <td></td>
                    </tr>
                    <tr class="bg-primary-50 dark:bg-primary-900/20">
                        <td colspan="6" class="px-4 py-3 font-bold text-gray-800 dark:text-white text-right">Closing Balance</td>
                        <td class="px-4 py-3 text-right font-bold text-lg {{ $closingBalance >= 0 ? 'text-green-600' : 'text-red-600' }}">
                            {{ number_format(abs($closingBalance), 2) }} {{ $closingBalance >= 0 ? 'Dr' : 'Cr' }}
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>
@endsection
