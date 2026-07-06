@extends('layouts.app')

@section('title', __('messages.ledger_vouchers'))

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-white">{{ __('messages.ledger_vouchers') }}</h1>
            <p class="text-gray-500 dark:text-gray-400">Manage ledger voucher entries</p>
        </div>
        <a href="{{ route('ledger-vouchers.create') }}"
           class="inline-flex items-center px-4 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors">
            <i class="fas fa-plus mr-2"></i> Create Voucher
        </a>
    </div>

    <!-- Filters -->
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6">
        <form action="{{ route('ledger-vouchers.index') }}" method="GET" class="flex flex-wrap items-end gap-4">
            <div class="flex-1 min-w-[150px]">
                <x-date-input name="from_date" :value="$fromDate->toDateString()" label="From Date" />
            </div>
            <div class="flex-1 min-w-[150px]">
                <x-date-input name="to_date" :value="$toDate->toDateString()" label="To Date" />
            </div>
            <div class="flex-1 min-w-[200px]">
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Account</label>
                <select name="account_id"
                        class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                    <option value="">All Accounts</option>
                    @foreach($accounts as $account)
                        <option value="{{ $account->id }}" {{ $accountId == $account->id ? 'selected' : '' }}>
                            {{ $account->code }} - {{ $account->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="px-6 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors">
                <i class="fas fa-filter mr-2"></i> Filter
            </button>
        </form>
    </div>

    <!-- Summary Cards -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-4">
            <p class="text-sm text-gray-500 dark:text-gray-400">Total Vouchers</p>
            <p class="text-2xl font-bold text-gray-800 dark:text-white">{{ number_format($vouchers->total()) }}</p>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-4">
            <p class="text-sm text-gray-500 dark:text-gray-400">Total Debit</p>
            <p class="text-2xl font-bold text-green-600">Rs. {{ number_format($totalDebit, 2) }}</p>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-4">
            <p class="text-sm text-gray-500 dark:text-gray-400">Total Credit</p>
            <p class="text-2xl font-bold text-blue-600">Rs. {{ number_format($totalCredit, 2) }}</p>
        </div>
    </div>

    <!-- Account Ledger Links -->
    @if($accounts->count() > 0)
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6">
        <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">View Account Ledger</h3>
        <div class="flex flex-wrap gap-2">
            @foreach($accounts->take(10) as $account)
                <a href="{{ route('ledger-vouchers.account-ledger', ['account' => $account->id, 'from_date' => $fromDate->toDateString(), 'to_date' => $toDate->toDateString()]) }}"
                   class="px-3 py-1 text-sm bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300 rounded-full hover:bg-primary-100 hover:text-primary-700 dark:hover:bg-primary-900/30 dark:hover:text-primary-400 transition-colors">
                    {{ $account->code }} - {{ $account->name }}
                </a>
            @endforeach
            @if($accounts->count() > 10)
                <span class="px-3 py-1 text-sm text-gray-500 dark:text-gray-400">+{{ $accounts->count() - 10 }} more...</span>
            @endif
        </div>
    </div>
    @endif

    <!-- Vouchers Table -->
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr class="bg-gray-50 dark:bg-gray-700">
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Date</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Voucher #</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Account</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Description</th>
                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Debit</th>
                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Credit</th>
                        <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    @forelse($vouchers as $voucher)
                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                        <td class="px-4 py-3 text-gray-600 dark:text-gray-400 text-sm">{{ display_date_short($voucher->date) }}</td>
                        <td class="px-4 py-3">
                            <a href="{{ route('ledger-vouchers.show', $voucher) }}" class="text-primary-500 hover:text-primary-700 font-medium text-sm">
                                {{ $voucher->voucher_number }}
                            </a>
                        </td>
                        <td class="px-4 py-3 text-gray-800 dark:text-white text-sm">
                            <span class="font-mono text-xs text-gray-500 mr-2">{{ $voucher->account->code }}</span>
                            {{ $voucher->account->name }}
                        </td>
                        <td class="px-4 py-3 text-gray-600 dark:text-gray-400 text-sm max-w-xs truncate">
                            {{ $voucher->description ?? '-' }}
                        </td>
                        <td class="px-4 py-3 text-right {{ $voucher->debit > 0 ? 'text-green-600 font-medium' : 'text-gray-400' }} text-sm">
                            {{ $voucher->debit > 0 ? number_format($voucher->debit, 2) : '-' }}
                        </td>
                        <td class="px-4 py-3 text-right {{ $voucher->credit > 0 ? 'text-blue-600 font-medium' : 'text-gray-400' }} text-sm">
                            {{ $voucher->credit > 0 ? number_format($voucher->credit, 2) : '-' }}
                        </td>
                        <td class="px-4 py-3 text-center">
                            <div class="flex items-center justify-center space-x-1">
                                <a href="{{ route('ledger-vouchers.show', $voucher) }}"
                                   class="p-2 text-gray-500 hover:text-primary-500 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg"
                                   title="View">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <a href="{{ route('ledger-vouchers.edit', $voucher) }}"
                                   class="p-2 text-gray-500 hover:text-yellow-500 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg"
                                   title="Edit">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <a href="{{ route('ledger-vouchers.pdf', $voucher) }}"
                                   class="p-2 text-gray-500 hover:text-red-500 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg"
                                   title="PDF">
                                    <i class="fas fa-file-pdf"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="px-6 py-12 text-center text-gray-500 dark:text-gray-400">
                            <i class="fas fa-file-invoice text-4xl mb-3 text-gray-300 dark:text-gray-600"></i>
                            <p>No ledger vouchers found</p>
                            <a href="{{ route('ledger-vouchers.create') }}" class="text-primary-500 hover:text-primary-700 mt-2 inline-block">
                                Create your first voucher
                            </a>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($vouchers->hasPages())
        <div class="px-6 py-4 border-t border-gray-100 dark:border-gray-700">
            {{ $vouchers->links() }}
        </div>
        @endif
    </div>
</div>
@endsection
