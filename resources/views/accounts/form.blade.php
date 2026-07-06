@extends('layouts.app')
@section('title', isset($account) ? 'Edit Account' : 'Add Account')
@section('content')
<div class="space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-white">{{ isset($account) ? 'Edit Account' : 'Add Account' }}</h1>
            <p class="text-gray-500 dark:text-gray-400 mt-1">{{ isset($account) ? 'Update account details' : 'Add a new account to your chart' }}</p>
        </div>
        <a href="{{ route('accounts.index') }}" @click.prevent="openTab('{{ route('accounts.index') }}', 'Chart of Accounts', 'fa-sitemap')" class="text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200">
            <i class="fas fa-arrow-left mr-2"></i>Back
        </a>
    </div>

    <form action="{{ isset($account) ? route('accounts.update', $account) : route('accounts.store') }}" method="POST">
        @csrf
        @if(isset($account)) @method('PUT') @endif

        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700 p-6">
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-6">Account Details</h3>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Account Code <span class="text-red-500">*</span></label>
                    <input type="text" name="code" value="{{ old('code', $account->code ?? '') }}" required
                        class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                        placeholder="e.g. 1010">
                    @error('code') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Account Name <span class="text-red-500">*</span></label>
                    <input type="text" name="name" value="{{ old('name', $account->name ?? '') }}" required
                        class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                        placeholder="Account name">
                    @error('name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Name (Nepali)</label>
                    <input type="text" name="name_np" value="{{ old('name_np', $account->name_np ?? '') }}"
                        class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                        placeholder="नेपाली नाम">
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Account Type <span class="text-red-500">*</span></label>
                    <select name="type" required
                        class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                        <option value="">Select Type</option>
                        @foreach(['asset', 'liability', 'equity', 'revenue', 'expense'] as $type)
                        <option value="{{ $type }}" {{ old('type', $account->type ?? '') === $type ? 'selected' : '' }}>{{ ucfirst($type) }}</option>
                        @endforeach
                    </select>
                    @error('type') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Sub Type</label>
                    <input type="text" name="sub_type" value="{{ old('sub_type', $account->sub_type ?? '') }}"
                        class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                        placeholder="e.g. cash, bank, receivable">
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Parent Account</label>
                    <select name="parent_id"
                        class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                        <option value="">-- Root Account --</option>
                        @foreach($parentAccounts as $parent)
                        <option value="{{ $parent->id }}" {{ old('parent_id', $account->parent_id ?? '') == $parent->id ? 'selected' : '' }}>
                            {{ str_repeat('— ', max(0, $parent->level)) }}{{ $parent->code }} - {{ $parent->name }}
                        </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Status</label>
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="is_active" value="1" {{ old('is_active', $account->is_active ?? true) ? 'checked' : '' }}
                            class="w-4 h-4 text-primary-500 border-gray-300 rounded focus:ring-primary-500">
                        <span class="text-sm text-gray-600 dark:text-gray-400">Active</span>
                    </label>
                </div>
            </div>

            <div class="mt-8 flex items-center gap-4">
                <button type="submit" class="px-6 py-3 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors">
                    <i class="fas fa-save mr-2"></i>{{ isset($account) ? 'Update Account' : 'Create Account' }}
                </button>
                <a href="{{ route('accounts.index') }}" @click.prevent="openTab('{{ route('accounts.index') }}', 'Chart of Accounts', 'fa-sitemap')" class="px-6 py-3 border border-gray-200 dark:border-gray-600 text-gray-600 dark:text-gray-300 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700">
                    Cancel
                </a>
            </div>
        </div>
    </form>
</div>
@endsection
