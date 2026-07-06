@extends('layouts.app')

@section('content')
<div class="space-y-6">
    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Trial Balance</h1>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">As of {{ $as_of_date }}</p>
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
                <label for="as_of_date" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">As of Date</label>
                <x-date-input name="as_of_date" :value="request('as_of_date', $as_of_date)" />
            </div>
            <button type="submit" class="px-4 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors">
                Filter
            </button>
        </form> 
    </div>

    {{-- Trial Balance Table --}}
    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="bg-gray-50 dark:bg-gray-700/50">
                        <th class="px-6 py-3 text-left font-semibold text-gray-700 dark:text-gray-300">Code</th>
                        <th class="px-6 py-3 text-left font-semibold text-gray-700 dark:text-gray-300">Account Name</th>
                        <th class="px-6 py-3 text-right font-semibold text-gray-700 dark:text-gray-300">Debit (Rs.)</th>
                        <th class="px-6 py-3 text-right font-semibold text-gray-700 dark:text-gray-300">Credit (Rs.)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    @forelse($accounts as $account)
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/30 transition-colors">
                            <td class="px-6 py-3 text-gray-600 dark:text-gray-400 font-mono">{{ $account->code }}</td>
                            <td class="px-6 py-3 text-gray-800 dark:text-white">{{ $account->name }}</td>
                            <td class="px-6 py-3 text-right text-gray-800 dark:text-white">
                                {{ $account->balance_debit > 0 ? number_format($account->balance_debit, 2) : '-' }}
                            </td>
                            <td class="px-6 py-3 text-right text-gray-800 dark:text-white">
                                {{ $account->balance_credit > 0 ? number_format($account->balance_credit, 2) : '-' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-6 py-8 text-center text-gray-500 dark:text-gray-400">No accounts found.</td>
                        </tr>
                    @endforelse
                </tbody>
                <tfoot>
                    <tr class="bg-gray-50 dark:bg-gray-700/50 border-t-2 border-gray-200 dark:border-gray-600">
                        <td colspan="2" class="px-6 py-3 text-right font-bold text-gray-900 dark:text-white">Total</td>
                        <td class="px-6 py-3 text-right font-bold text-gray-900 dark:text-white">{{ number_format($totalDebit, 2) }}</td>
                        <td class="px-6 py-3 text-right font-bold text-gray-900 dark:text-white">{{ number_format($totalCredit, 2) }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    {{-- Difference Indicator --}}
    @if(abs($totalDebit - $totalCredit) > 0.01)
        <div class="bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 rounded-xl p-4 flex items-center gap-3">
            <svg class="w-5 h-5 text-red-500 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L4.082 16.5c-.77.833.192 2.5 1.732 2.5z"/>
            </svg>
            <div>
                <p class="font-semibold text-red-700 dark:text-red-400">Trial Balance does not tally!</p>
                <p class="text-sm text-red-600 dark:text-red-300">Difference: Rs. {{ number_format(abs($totalDebit - $totalCredit), 2) }}</p>
            </div>
        </div>
    @else
        <div class="bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-800 rounded-xl p-4 flex items-center gap-3">
            <svg class="w-5 h-5 text-green-500 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <p class="font-semibold text-green-700 dark:text-green-400">Trial Balance is balanced. Debit equals Credit.</p>
        </div>
    @endif
</div>
@endsection
