@extends('layouts.app')

@section('content')
<div class="space-y-6">
    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Profit & Loss Statement</h1>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Period: {{ $from_date }} to {{ $to_date }}</p>
        </div>
        <a href="{{ request()->fullUrlWithQuery(['pdf' => 1]) }}"
           class="px-4 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors inline-flex items-center gap-2">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
            </svg>
            Download PDF
        </a>
    </div>

    {{-- Filter Form --}}
    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700 p-4">
        <form method="GET" action="" class="flex flex-col sm:flex-row items-end gap-4">
            <div class="w-full sm:w-auto">
                <label for="from_date" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">From Date</label>
                <x-date-input name="from_date" :value="request('from_date', $from_date)" />
            </div>
            <div class="w-full sm:w-auto">
                <label for="to_date" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">To Date</label>
                <x-date-input name="to_date" :value="request('to_date', $to_date)" />
            </div>
            <button type="submit" class="px-4 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors">
                Filter
            </button>
        </form>
    </div>

    {{-- Revenue Section --}}
    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100 dark:border-gray-700">
            <h2 class="text-lg font-bold text-gray-900 dark:text-white">Revenue</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="bg-gray-50 dark:bg-gray-700/50">
                        <th class="px-6 py-3 text-left font-semibold text-gray-700 dark:text-gray-300">Account</th>
                        <th class="px-6 py-3 text-right font-semibold text-gray-700 dark:text-gray-300">Amount (Rs.)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    @forelse($revenueAccounts as $account)
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/30 transition-colors">
                            <td class="px-6 py-3 text-gray-800 dark:text-white">{{ $account->name }}</td>
                            <td class="px-6 py-3 text-right text-gray-800 dark:text-white">Rs. {{ number_format($account->balance, 2) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="2" class="px-6 py-4 text-center text-gray-500 dark:text-gray-400">No revenue accounts found.</td>
                        </tr>
                    @endforelse
                </tbody>
                <tfoot>
                    <tr class="bg-gray-50 dark:bg-gray-700/50 border-t-2 border-gray-200 dark:border-gray-600">
                        <td class="px-6 py-3 font-bold text-gray-900 dark:text-white">Total Revenue</td>
                        <td class="px-6 py-3 text-right font-bold text-gray-900 dark:text-white">Rs. {{ number_format($totalRevenue, 2) }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    {{-- Expenses Section --}}
    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100 dark:border-gray-700">
            <h2 class="text-lg font-bold text-gray-900 dark:text-white">Expenses</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="bg-gray-50 dark:bg-gray-700/50">
                        <th class="px-6 py-3 text-left font-semibold text-gray-700 dark:text-gray-300">Account</th>
                        <th class="px-6 py-3 text-right font-semibold text-gray-700 dark:text-gray-300">Amount (Rs.)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    @forelse($expenseAccounts as $account)
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/30 transition-colors">
                            <td class="px-6 py-3 text-gray-800 dark:text-white">{{ $account->name }}</td>
                            <td class="px-6 py-3 text-right text-gray-800 dark:text-white">Rs. {{ number_format($account->balance, 2) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="2" class="px-6 py-4 text-center text-gray-500 dark:text-gray-400">No expense accounts found.</td>
                        </tr>
                    @endforelse
                </tbody>
                <tfoot>
                    <tr class="bg-gray-50 dark:bg-gray-700/50 border-t-2 border-gray-200 dark:border-gray-600">
                        <td class="px-6 py-3 font-bold text-gray-900 dark:text-white">Total Expenses</td>
                        <td class="px-6 py-3 text-right font-bold text-gray-900 dark:text-white">Rs. {{ number_format($totalExpenses, 2) }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    {{-- Net Profit/Loss --}}
    @php
        $netProfit = $totalRevenue - $totalExpenses;
    @endphp
    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700 p-6 flex flex-col sm:flex-row items-center justify-between gap-4">
        <h2 class="text-xl font-bold text-gray-900 dark:text-white">Net {{ $netProfit >= 0 ? 'Profit' : 'Loss' }}</h2>
        <span class="text-3xl font-bold {{ $netProfit >= 0 ? 'text-green-600 dark:text-green-400' : 'text-red-600 dark:text-red-400' }}">
            Rs. {{ number_format(abs($netProfit), 2) }}
        </span>
    </div>
</div>
@endsection
