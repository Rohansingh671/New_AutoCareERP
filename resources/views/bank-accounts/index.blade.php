@extends('layouts.app')

@section('content')
<div class="space-y-6">
    {{-- Header --}}
    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Bank Accounts</h1>
        <a href="#" @click.prevent="openTab('{{ route('bank-accounts.create') }}', 'Add Bank Account', 'fa-plus')"
           class="px-4 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors">
            <i class="fa fa-plus mr-2"></i>Add Bank Account
        </a>
    </div>

    {{-- Stats --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700 p-6">
            <div class="flex items-center space-x-4">
                <div class="p-3 bg-green-100 dark:bg-green-800 rounded-lg">
                    <i class="fa fa-wallet text-green-600 dark:text-green-300 text-xl"></i>
                </div>
                <div>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Total Balance</p>
                    <p class="text-2xl font-bold text-gray-900 dark:text-white">Rs. {{ number_format($totalBalance, 2) }}</p>
                </div>
            </div>
        </div>
    </div>

    {{-- Bank Account Cards --}}
    @if($bankAccounts->count() > 0)
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            @foreach($bankAccounts as $bankAccount)
                <a href="#" @click.prevent="openTab('{{ route('bank-accounts.show', $bankAccount) }}', '{{ $bankAccount->bank_name }}', 'fa-university')"
                   class="bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700 p-6 hover:shadow-lg transition-shadow">
                    <div class="flex items-start justify-between mb-4">
                        <div class="flex items-center space-x-3">
                            <div class="p-2 bg-blue-100 dark:bg-blue-800 rounded-lg">
                                <i class="fa fa-university text-blue-600 dark:text-blue-300"></i>
                            </div>
                            <div>
                                <h3 class="font-semibold text-gray-900 dark:text-white">{{ $bankAccount->bank_name }}</h3>
                                <p class="text-sm text-gray-500 dark:text-gray-400">{{ $bankAccount->branch }}</p>
                            </div>
                        </div>
                        <span class="px-2 py-1 text-xs font-medium rounded-full
                            {{ $bankAccount->account_type === 'savings' ? 'bg-blue-100 text-blue-700 dark:bg-blue-800 dark:text-blue-300' : '' }}
                            {{ $bankAccount->account_type === 'current' ? 'bg-purple-100 text-purple-700 dark:bg-purple-800 dark:text-purple-300' : '' }}
                            {{ $bankAccount->account_type === 'fixed_deposit' ? 'bg-orange-100 text-orange-700 dark:bg-orange-800 dark:text-orange-300' : '' }}">
                            {{ ucfirst(str_replace('_', ' ', $bankAccount->account_type)) }}
                        </span>
                    </div>

                    <div class="space-y-2">
                        <div class="flex justify-between text-sm">
                            <span class="text-gray-500 dark:text-gray-400">Account No.</span>
                            <span class="text-gray-700 dark:text-gray-300 font-mono">
                                {{ str_repeat('*', max(0, strlen($bankAccount->account_number) - 4)) . substr($bankAccount->account_number, -4) }}
                            </span>
                        </div>
                        <div class="flex justify-between text-sm">
                            <span class="text-gray-500 dark:text-gray-400">Balance</span>
                            <span class="text-lg font-bold text-gray-900 dark:text-white">Rs. {{ number_format($bankAccount->current_balance, 2) }}</span>
                        </div>
                    </div>
                </a>
            @endforeach
        </div>
    @else
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700 p-12 text-center">
            <i class="fa fa-university text-4xl text-gray-300 dark:text-gray-600 mb-4"></i>
            <h3 class="text-lg font-medium text-gray-900 dark:text-white mb-2">No Bank Accounts</h3>
            <p class="text-gray-500 dark:text-gray-400 mb-4">Get started by adding your first bank account.</p>
            <a href="#" @click.prevent="openTab('{{ route('bank-accounts.create') }}', 'Add Bank Account', 'fa-plus')"
               class="px-4 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors">
                <i class="fa fa-plus mr-2"></i>Add Bank Account
            </a>
        </div>
    @endif
</div>
@endsection
