@extends('layouts.app')

@section('content')
<div class="space-y-6">
    {{-- Header --}}
    <div class="flex items-center justify-between">
        <div class="flex items-center space-x-4">
            <a href="#" @click.prevent="openTab('{{ route('bank-accounts.index') }}', 'Bank Accounts', 'fa-university')"
               class="text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-200">
                <i class="fa fa-arrow-left"></i>
            </a>
            <h1 class="text-2xl font-bold text-gray-900 dark:text-white">{{ $bankAccount->bank_name }}</h1>
        </div>
        <a href="#" @click.prevent="openTab('{{ route('bank-accounts.edit', $bankAccount) }}', 'Edit Bank Account', 'fa-edit')"
           class="px-4 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors">
            <i class="fa fa-edit mr-2"></i>Edit
        </a>
    </div>

    {{-- Info Card --}}
    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700 p-6">
        <h2 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Account Details</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            <div>
                <p class="text-sm text-gray-500 dark:text-gray-400">Bank Name</p>
                <p class="text-gray-900 dark:text-white font-medium">{{ $bankAccount->bank_name }}</p>
            </div>
            <div>
                <p class="text-sm text-gray-500 dark:text-gray-400">Branch</p>
                <p class="text-gray-900 dark:text-white font-medium">{{ $bankAccount->branch }}</p>
            </div>
            <div>
                <p class="text-sm text-gray-500 dark:text-gray-400">Account Number</p>
                <p class="text-gray-900 dark:text-white font-medium font-mono">{{ $bankAccount->account_number }}</p>
            </div>
            <div>
                <p class="text-sm text-gray-500 dark:text-gray-400">Account Type</p>
                <span class="inline-block mt-1 px-2 py-1 text-xs font-medium rounded-full
                    {{ $bankAccount->account_type === 'savings' ? 'bg-blue-100 text-blue-700 dark:bg-blue-800 dark:text-blue-300' : '' }}
                    {{ $bankAccount->account_type === 'current' ? 'bg-purple-100 text-purple-700 dark:bg-purple-800 dark:text-purple-300' : '' }}
                    {{ $bankAccount->account_type === 'fixed_deposit' ? 'bg-orange-100 text-orange-700 dark:bg-orange-800 dark:text-orange-300' : '' }}">
                    {{ ucfirst(str_replace('_', ' ', $bankAccount->account_type)) }}
                </span>
            </div>
            <div>
                <p class="text-sm text-gray-500 dark:text-gray-400">Opening Balance</p>
                <p class="text-gray-900 dark:text-white font-medium">Rs. {{ number_format($bankAccount->opening_balance, 2) }}</p>
            </div>
            <div>
                <p class="text-sm text-gray-500 dark:text-gray-400">Current Balance</p>
                <p class="text-xl font-bold text-gray-900 dark:text-white">Rs. {{ number_format($bankAccount->current_balance, 2) }}</p>
            </div>
            <div>
                <p class="text-sm text-gray-500 dark:text-gray-400">Status</p>
                <span class="inline-block mt-1 px-2 py-1 text-xs font-medium rounded-full
                    {{ $bankAccount->is_active ? 'bg-green-100 text-green-700 dark:bg-green-800 dark:text-green-300' : 'bg-gray-100 text-gray-700 dark:bg-gray-600 dark:text-gray-300' }}">
                    {{ $bankAccount->is_active ? 'Active' : 'Inactive' }}
                </span>
            </div>
        </div>
    </div>

    {{-- Transactions Table --}}
    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700">
        <div class="p-6 border-b border-gray-100 dark:border-gray-700">
            <h2 class="text-lg font-semibold text-gray-900 dark:text-white">Transactions</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 dark:bg-gray-700">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Date</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Voucher No.</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Description</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Debit</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Credit</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Balance</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    @forelse($transactions as $transaction)
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-700">
                            <td class="px-6 py-4 text-gray-700 dark:text-gray-300">{{ display_date_short($transaction->date) }}</td>
                            <td class="px-6 py-4 text-gray-700 dark:text-gray-300 font-mono">{{ $transaction->voucher_number }}</td>
                            <td class="px-6 py-4 text-gray-700 dark:text-gray-300">{{ $transaction->description }}</td>
                            <td class="px-6 py-4 text-right text-gray-700 dark:text-gray-300">
                                {{ $transaction->debit > 0 ? 'Rs. ' . number_format($transaction->debit, 2) : '-' }}
                            </td>
                            <td class="px-6 py-4 text-right text-gray-700 dark:text-gray-300">
                                {{ $transaction->credit > 0 ? 'Rs. ' . number_format($transaction->credit, 2) : '-' }}
                            </td>
                            <td class="px-6 py-4 text-right font-medium text-gray-900 dark:text-white">
                                Rs. {{ number_format($transaction->running_balance, 2) }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center text-gray-500 dark:text-gray-400">
                                <i class="fa fa-exchange-alt text-3xl mb-3 block"></i>
                                No transactions found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if(method_exists($transactions, 'hasPages') && $transactions->hasPages())
            <div class="p-4 border-t border-gray-100 dark:border-gray-700">
                {{ $transactions->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
