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
            <h1 class="text-2xl font-bold text-gray-900 dark:text-white">
                {{ isset($bankAccount) ? 'Edit Bank Account' : 'Add Bank Account' }}
            </h1>
        </div>
    </div>

    {{-- Form --}}
    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700 p-6">
        <form method="POST"
              action="{{ isset($bankAccount) ? route('bank-accounts.update', $bankAccount) : route('bank-accounts.store') }}">
            @csrf
            @if(isset($bankAccount))
                @method('PUT')
            @endif

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                {{-- Bank Name --}}
                <div>
                    <label for="bank_name" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                        Bank Name <span class="text-red-500">*</span>
                    </label>
                    <input type="text" name="bank_name" id="bank_name"
                           value="{{ old('bank_name', $bankAccount->bank_name ?? '') }}"
                           class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                           required>
                    @error('bank_name')
                        <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Branch --}}
                <div>
                    <label for="branch" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                        Branch <span class="text-red-500">*</span>
                    </label>
                    <input type="text" name="branch" id="branch"
                           value="{{ old('branch', $bankAccount->branch ?? '') }}"
                           class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                           required>
                    @error('branch')
                        <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Account Number --}}
                <div>
                    <label for="account_number" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                        Account Number <span class="text-red-500">*</span>
                    </label>
                    <input type="text" name="account_number" id="account_number"
                           value="{{ old('account_number', $bankAccount->account_number ?? '') }}"
                           class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                           required>
                    @error('account_number')
                        <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Account Type --}}
                <div>
                    <label for="account_type" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                        Account Type
                    </label>
                    <select name="account_type" id="account_type"
                            class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                        <option value="savings" {{ old('account_type', $bankAccount->account_type ?? '') === 'savings' ? 'selected' : '' }}>Savings</option>
                        <option value="current" {{ old('account_type', $bankAccount->account_type ?? '') === 'current' ? 'selected' : '' }}>Current</option>
                        <option value="fixed_deposit" {{ old('account_type', $bankAccount->account_type ?? '') === 'fixed_deposit' ? 'selected' : '' }}>Fixed Deposit</option>
                    </select>
                    @error('account_type')
                        <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Opening Balance --}}
                <div>
                    <label for="opening_balance" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                        Opening Balance
                    </label>
                    <input type="number" name="opening_balance" id="opening_balance" step="0.01"
                           value="{{ old('opening_balance', $bankAccount->opening_balance ?? '0.00') }}"
                           class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                    @error('opening_balance')
                        <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Chart Account --}}
                <div>
                    <label for="account_id" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                        Linked Account
                    </label>
                    <select name="account_id" id="account_id"
                            class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                        <option value="">-- Select Account --</option>
                        @foreach($chartAccounts as $account)
                            <option value="{{ $account->id }}" {{ old('account_id', $bankAccount->account_id ?? '') == $account->id ? 'selected' : '' }}>
                                {{ $account->code }} - {{ $account->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('account_id')
                        <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Is Active --}}
                <div class="md:col-span-2">
                    <label class="flex items-center space-x-3 cursor-pointer">
                        <input type="checkbox" name="is_active" value="1"
                               {{ old('is_active', $bankAccount->is_active ?? true) ? 'checked' : '' }}
                               class="w-4 h-4 text-primary-500 border-gray-300 dark:border-gray-600 rounded focus:ring-primary-500">
                        <span class="text-sm font-medium text-gray-700 dark:text-gray-300">Active</span>
                    </label>
                </div>
            </div>

            {{-- Actions --}}
            <div class="flex items-center justify-end space-x-4 mt-8 pt-6 border-t border-gray-200 dark:border-gray-700">
                <a href="#" @click.prevent="openTab('{{ route('bank-accounts.index') }}', 'Bank Accounts', 'fa-university')"
                   class="px-4 py-2 text-gray-600 dark:text-gray-400 hover:text-gray-800 dark:hover:text-gray-200 transition-colors">
                    Cancel
                </a>
                <button type="submit"
                        class="px-4 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors">
                    <i class="fa fa-save mr-2"></i>{{ isset($bankAccount) ? 'Update' : 'Save' }} Bank Account
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
