@extends('layouts.app')

@section('content')
<div class="space-y-6">
    {{-- Header --}}
    <div class="flex items-center justify-between">
        <div class="flex items-center space-x-4">
            <a href="#" @click.prevent="openTab('{{ route('fixed-assets.index') }}', 'Fixed Assets', 'fa-building')"
               class="text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-200">
                <i class="fa fa-arrow-left"></i>
            </a>
            <h1 class="text-2xl font-bold text-gray-900 dark:text-white">
                {{ isset($fixedAsset) ? 'Edit Fixed Asset' : 'Add Fixed Asset' }}
            </h1>
        </div>
    </div>

    {{-- Form --}}
    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700 p-6">
        <form method="POST"
              action="{{ isset($fixedAsset) ? route('fixed-assets.update', $fixedAsset) : route('fixed-assets.store') }}">
            @csrf
            @if(isset($fixedAsset))
                @method('PUT')
            @endif

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                {{-- Name --}}
                <div>
                    <label for="name" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                        Asset Name <span class="text-red-500">*</span>
                    </label>
                    <input type="text" name="name" id="name"
                           value="{{ old('name', $fixedAsset->name ?? '') }}"
                           class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                           required>
                    @error('name')
                        <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Category --}}
                <div>
                    <label for="category" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                        Category <span class="text-red-500">*</span>
                    </label>
                    <select name="category" id="category"
                            class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                            required>
                        <option value="">-- Select Category --</option>
                        <option value="group_a" {{ old('category', $fixedAsset->category ?? '') === 'group_a' ? 'selected' : '' }}>Group A - Buildings (5%)</option>
                        <option value="group_b" {{ old('category', $fixedAsset->category ?? '') === 'group_b' ? 'selected' : '' }}>Group B - Furniture & Fixtures (25%)</option>
                        <option value="group_c" {{ old('category', $fixedAsset->category ?? '') === 'group_c' ? 'selected' : '' }}>Group C - Vehicles (20%)</option>
                        <option value="group_d" {{ old('category', $fixedAsset->category ?? '') === 'group_d' ? 'selected' : '' }}>Group D - Machinery & Equipment (15%)</option>
                        <option value="group_e" {{ old('category', $fixedAsset->category ?? '') === 'group_e' ? 'selected' : '' }}>Group E - Intangible Assets (10%)</option>
                    </select>
                    @error('category')
                        <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Purchase Date --}}
                <div>
                    <label for="purchase_date" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                        Purchase Date <span class="text-red-500">*</span>
                    </label>
                    <x-date-input name="purchase_date" :value="old('purchase_date', isset($fixedAsset) ? $fixedAsset->purchase_date : date('Y-m-d'))" required />
                    @error('purchase_date')
                        <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Purchase Cost --}}
                <div>
                    <label for="purchase_cost" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                        Purchase Cost <span class="text-red-500">*</span>
                    </label>
                    <input type="number" name="purchase_cost" id="purchase_cost" step="0.01"
                           value="{{ old('purchase_cost', $fixedAsset->purchase_cost ?? '') }}"
                           class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                           required>
                    @error('purchase_cost')
                        <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Salvage Value --}}
                <div>
                    <label for="salvage_value" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                        Salvage Value
                    </label>
                    <input type="number" name="salvage_value" id="salvage_value" step="0.01"
                           value="{{ old('salvage_value', $fixedAsset->salvage_value ?? '0.00') }}"
                           class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                    @error('salvage_value')
                        <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Linked Account --}}
                <div>
                    <label for="account_id" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                        Linked Account
                    </label>
                    <select name="account_id" id="account_id"
                            class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                        <option value="">-- Select Account --</option>
                        @foreach($accounts ?? [] as $account)
                            <option value="{{ $account->id }}" {{ old('account_id', $fixedAsset->account_id ?? '') == $account->id ? 'selected' : '' }}>
                                {{ $account->code }} - {{ $account->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('account_id')
                        <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Description --}}
                <div class="md:col-span-2">
                    <label for="description" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                        Description
                    </label>
                    <textarea name="description" id="description" rows="3"
                              class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">{{ old('description', $fixedAsset->description ?? '') }}</textarea>
                    @error('description')
                        <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            {{-- Actions --}}
            <div class="flex items-center justify-end space-x-4 mt-8 pt-6 border-t border-gray-200 dark:border-gray-700">
                <a href="#" @click.prevent="openTab('{{ route('fixed-assets.index') }}', 'Fixed Assets', 'fa-building')"
                   class="px-4 py-2 text-gray-600 dark:text-gray-400 hover:text-gray-800 dark:hover:text-gray-200 transition-colors">
                    Cancel
                </a>
                <button type="submit"
                        class="px-4 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors">
                    <i class="fa fa-save mr-2"></i>{{ isset($fixedAsset) ? 'Update' : 'Save' }} Asset
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
