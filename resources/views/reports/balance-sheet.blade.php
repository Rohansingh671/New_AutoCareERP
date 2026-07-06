@extends('layouts.app')

@section('content')
<div class="space-y-6">
    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Balance Sheet</h1>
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

    {{-- Two-Column Layout --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        {{-- ASSETS --}}
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700 overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-100 dark:border-gray-700">
                <h2 class="text-lg font-bold text-gray-900 dark:text-white">ASSETS</h2>
            </div>
            <div class="divide-y divide-gray-100 dark:divide-gray-700">
                @forelse($assets as $account)
                    <div class="px-6 py-3 flex items-center justify-between hover:bg-gray-50 dark:hover:bg-gray-700/30 transition-colors">
                        <div>
                            <span class="text-xs font-mono text-gray-400 dark:text-gray-500 mr-2">{{ $account->code }}</span>
                            <span class="text-gray-800 dark:text-white">{{ $account->name }}</span>
                        </div>
                        <span class="text-gray-800 dark:text-white font-medium whitespace-nowrap">Rs. {{ number_format($account->balance, 2) }}</span>
                    </div>
                @empty
                    <div class="px-6 py-4 text-center text-gray-500 dark:text-gray-400">No asset accounts found.</div>
                @endforelse
            </div>
            <div class="px-6 py-4 border-t-2 border-gray-200 dark:border-gray-600 bg-gray-50 dark:bg-gray-700/50 flex items-center justify-between">
                <span class="font-bold text-gray-900 dark:text-white">Total Assets</span>
                <span class="font-bold text-gray-900 dark:text-white">Rs. {{ number_format($totalAssets, 2) }}</span>
            </div>
        </div>

        {{-- LIABILITIES & EQUITY --}}
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700 overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-100 dark:border-gray-700">
                <h2 class="text-lg font-bold text-gray-900 dark:text-white">LIABILITIES & EQUITY</h2>
            </div>

            {{-- Liabilities --}}
            <div class="px-6 py-3 border-b border-gray-100 dark:border-gray-700">
                <h3 class="text-sm font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide">Liabilities</h3>
            </div>
            <div class="divide-y divide-gray-100 dark:divide-gray-700">
                @forelse($liabilities as $account)
                    <div class="px-6 py-3 flex items-center justify-between hover:bg-gray-50 dark:hover:bg-gray-700/30 transition-colors">
                        <div>
                            <span class="text-xs font-mono text-gray-400 dark:text-gray-500 mr-2">{{ $account->code }}</span>
                            <span class="text-gray-800 dark:text-white">{{ $account->name }}</span>
                        </div>
                        <span class="text-gray-800 dark:text-white font-medium whitespace-nowrap">Rs. {{ number_format($account->balance, 2) }}</span>
                    </div>
                @empty
                    <div class="px-6 py-4 text-center text-gray-500 dark:text-gray-400">No liability accounts found.</div>
                @endforelse
            </div>
            <div class="px-6 py-3 border-t border-gray-200 dark:border-gray-600 bg-gray-50/50 dark:bg-gray-700/30 flex items-center justify-between">
                <span class="font-semibold text-gray-700 dark:text-gray-300">Total Liabilities</span>
                <span class="font-semibold text-gray-700 dark:text-gray-300">Rs. {{ number_format($totalLiabilities, 2) }}</span>
            </div>

            {{-- Equity --}}
            <div class="px-6 py-3 border-b border-gray-100 dark:border-gray-700 border-t border-gray-100 dark:border-gray-700">
                <h3 class="text-sm font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wide">Equity</h3>
            </div>
            <div class="divide-y divide-gray-100 dark:divide-gray-700">
                @forelse($equity as $account)
                    <div class="px-6 py-3 flex items-center justify-between hover:bg-gray-50 dark:hover:bg-gray-700/30 transition-colors">
                        <div>
                            <span class="text-xs font-mono text-gray-400 dark:text-gray-500 mr-2">{{ $account->code }}</span>
                            <span class="text-gray-800 dark:text-white">{{ $account->name }}</span>
                        </div>
                        <span class="text-gray-800 dark:text-white font-medium whitespace-nowrap">Rs. {{ number_format($account->balance, 2) }}</span>
                    </div>
                @empty
                    <div class="px-6 py-4 text-center text-gray-500 dark:text-gray-400">No equity accounts found.</div>
                @endforelse

                {{-- Net Profit/Loss --}}
                <div class="px-6 py-3 flex items-center justify-between hover:bg-gray-50 dark:hover:bg-gray-700/30 transition-colors">
                    <span class="text-gray-800 dark:text-white italic">Net {{ $netProfit >= 0 ? 'Profit' : 'Loss' }}</span>
                    <span class="font-medium whitespace-nowrap {{ $netProfit >= 0 ? 'text-green-600 dark:text-green-400' : 'text-red-600 dark:text-red-400' }}">
                        Rs. {{ number_format(abs($netProfit), 2) }}
                    </span>
                </div>
            </div>
            <div class="px-6 py-3 border-t border-gray-200 dark:border-gray-600 bg-gray-50/50 dark:bg-gray-700/30 flex items-center justify-between">
                <span class="font-semibold text-gray-700 dark:text-gray-300">Total Equity</span>
                <span class="font-semibold text-gray-700 dark:text-gray-300">Rs. {{ number_format($totalEquity, 2) }}</span>
            </div>

            {{-- Total Liabilities & Equity --}}
            <div class="px-6 py-4 border-t-2 border-gray-200 dark:border-gray-600 bg-gray-50 dark:bg-gray-700/50 flex items-center justify-between">
                <span class="font-bold text-gray-900 dark:text-white">Total Liabilities & Equity</span>
                <span class="font-bold text-gray-900 dark:text-white">Rs. {{ number_format($totalLiabilities + $totalEquity, 2) }}</span>
            </div>
        </div>
    </div>

    {{-- Verification Footer --}}
    @php
        $balanced = abs($totalAssets - ($totalLiabilities + $totalEquity)) < 0.01;
    @endphp
    @if($balanced)
        <div class="bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-800 rounded-xl p-4 flex items-center gap-3">
            <svg class="w-5 h-5 text-green-500 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <p class="font-semibold text-green-700 dark:text-green-400">
                Balanced — Total Assets (Rs. {{ number_format($totalAssets, 2) }}) = Total Liabilities + Equity (Rs. {{ number_format($totalLiabilities + $totalEquity, 2) }})
            </p>
        </div>
    @else
        <div class="bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 rounded-xl p-4 flex items-center gap-3">
            <svg class="w-5 h-5 text-red-500 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L4.082 16.5c-.77.833.192 2.5 1.732 2.5z"/>
            </svg>
            <div>
                <p class="font-semibold text-red-700 dark:text-red-400">Balance Sheet does not balance!</p>
                <p class="text-sm text-red-600 dark:text-red-300">
                    Total Assets: Rs. {{ number_format($totalAssets, 2) }} |
                    Total Liabilities + Equity: Rs. {{ number_format($totalLiabilities + $totalEquity, 2) }} |
                    Difference: Rs. {{ number_format(abs($totalAssets - ($totalLiabilities + $totalEquity)), 2) }}
                </p>
            </div>
        </div>
    @endif
</div>
@endsection
