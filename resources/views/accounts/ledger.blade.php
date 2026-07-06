@extends('layouts.app')
@section('title', 'Ledger: ' . $account->name)
@section('content')
<div class="space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-white">{{ $account->code }} - {{ $account->name }}</h1>
            <p class="text-gray-500 dark:text-gray-400 mt-1">Account Ledger</p>
        </div>
        <a href="{{ route('accounts.index') }}" @click.prevent="openTab('{{ route('accounts.index') }}', 'Chart of Accounts', 'fa-sitemap')" class="text-gray-500 hover:text-gray-700 dark:text-gray-400">
            <i class="fas fa-arrow-left mr-2"></i>Back
        </a>
    </div>

    {{-- Date Filter --}}
    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700 p-4">
        <form method="GET" action="{{ route('accounts.ledger', $account) }}" class="flex items-end gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">From Date</label>
                <x-date-input name="from_date" :value="request('from_date', $fromDate)" />
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">To Date</label>
                <x-date-input name="to_date" :value="request('to_date', $toDate)" />
            </div>
            <button type="submit" class="px-4 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600">
                <i class="fas fa-filter mr-1"></i>Filter
            </button>
        </form>
    </div>

    {{-- Summary Cards --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700 p-4">
            <p class="text-xs text-gray-500 uppercase">Total Debit</p>
            <p class="text-xl font-bold text-green-600">Rs. {{ number_format($totalDebit ?? 0, 2) }}</p>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700 p-4">
            <p class="text-xs text-gray-500 uppercase">Total Credit</p>
            <p class="text-xl font-bold text-red-600">Rs. {{ number_format($totalCredit ?? 0, 2) }}</p>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700 p-4">
            <p class="text-xs text-gray-500 uppercase">Closing Balance</p>
            <p class="text-xl font-bold text-gray-800 dark:text-white">Rs. {{ number_format(abs($closingBalance ?? 0), 2) }} {{ ($closingBalance ?? 0) >= 0 ? 'Dr' : 'Cr' }}</p>
        </div>
    </div>

    {{-- Ledger Table --}}
    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700">
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr class="bg-gray-50 dark:bg-gray-700/50">
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Date</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Voucher</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Description</th>
                        <th class="px-6 py-3 text-right text-xs font-semibold text-gray-500 uppercase">Debit</th>
                        <th class="px-6 py-3 text-right text-xs font-semibold text-gray-500 uppercase">Credit</th>
                        <th class="px-6 py-3 text-right text-xs font-semibold text-gray-500 uppercase">Balance</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    @forelse($ledgerData as $entry)
                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/30">
                        <td class="px-6 py-3 text-sm text-gray-600 dark:text-gray-300">{{ display_date_short(\Carbon\Carbon::parse($entry['date'])) }}</td>
                        <td class="px-6 py-3 text-sm">
                            @if(!empty($entry['journal_entry_id']))
                            <a href="{{ route('journals.show', $entry['journal_entry_id']) }}" @click.prevent="openTab('{{ route('journals.show', $entry['journal_entry_id']) }}', 'Journal', 'fa-book')" class="text-primary-500 hover:underline">
                                {{ $entry['voucher_number'] }}
                            </a>
                            @else
                            {{ $entry['voucher_number'] }}
                            @endif
                        </td>
                        <td class="px-6 py-3 text-sm text-gray-600 dark:text-gray-300">{{ $entry['description'] ?? '' }}</td>
                        <td class="px-6 py-3 text-sm text-right {{ $entry['debit'] > 0 ? 'text-green-600 font-medium' : 'text-gray-400' }}">{{ $entry['debit'] > 0 ? number_format($entry['debit'], 2) : '-' }}</td>
                        <td class="px-6 py-3 text-sm text-right {{ $entry['credit'] > 0 ? 'text-red-600 font-medium' : 'text-gray-400' }}">{{ $entry['credit'] > 0 ? number_format($entry['credit'], 2) : '-' }}</td>
                        <td class="px-6 py-3 text-sm text-right font-medium text-gray-800 dark:text-white">
                            {{ number_format(abs($entry['balance']), 2) }} {{ $entry['balance'] >= 0 ? 'Dr' : 'Cr' }}
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="px-6 py-12 text-center text-gray-400">
                            <i class="fas fa-book-open text-4xl mb-3 block"></i>
                            No transactions found for this period.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
