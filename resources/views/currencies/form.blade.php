@extends('layouts.app')

@section('title', isset($currency) ? 'Edit Currency' : 'Add Currency')

@section('content')
<div class="space-y-6" x-data="currencyForm()">
    <!-- Header -->
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-white">{{ isset($currency) ? 'Edit Currency' : 'Add Currency' }}</h1>
            <p class="text-gray-500 dark:text-gray-400">{{ isset($currency) ? 'Update currency details and exchange rate' : 'Add a new currency for multi-currency support' }}</p>
        </div>
        <a href="{{ route('currencies.index') }}" class="px-4 py-2 text-gray-600 hover:text-gray-800 dark:text-white">
            <i class="fas fa-arrow-left mr-2"></i> Back
        </a>
    </div>

    <form action="{{ isset($currency) ? route('currencies.update', $currency) : route('currencies.store') }}" method="POST" class="space-y-6">
        @csrf
        @if(isset($currency))
        @method('PUT')
        @endif

        <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">Currency Details</h3>

            <!-- Quick Select -->
            @if(!isset($currency))
            <div class="mb-6">
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Quick Select Common Currency</label>
                <div class="flex flex-wrap gap-2">
                    <button type="button" @click="selectPreset('NPR', 'Nepalese Rupee', 'Rs.', 1)" class="px-3 py-1 border border-gray-300 dark:border-gray-600 rounded-lg text-sm hover:bg-primary-50 dark:hover:bg-primary-900/20 transition-colors">NPR</button>
                    <button type="button" @click="selectPreset('USD', 'US Dollar', '$', 0.007519)" class="px-3 py-1 border border-gray-300 dark:border-gray-600 rounded-lg text-sm hover:bg-primary-50 dark:hover:bg-primary-900/20 transition-colors">USD</button>
                    <button type="button" @click="selectPreset('INR', 'Indian Rupee', '₹', 0.625)" class="px-3 py-1 border border-gray-300 dark:border-gray-600 rounded-lg text-sm hover:bg-primary-50 dark:hover:bg-primary-900/20 transition-colors">INR</button>
                    <button type="button" @click="selectPreset('EUR', 'Euro', '€', 0.006912)" class="px-3 py-1 border border-gray-300 dark:border-gray-600 rounded-lg text-sm hover:bg-primary-50 dark:hover:bg-primary-900/20 transition-colors">EUR</button>
                    <button type="button" @click="selectPreset('GBP', 'British Pound', '£', 0.005936)" class="px-3 py-1 border border-gray-300 dark:border-gray-600 rounded-lg text-sm hover:bg-primary-50 dark:hover:bg-primary-900/20 transition-colors">GBP</button>
                    <button type="button" @click="selectPreset('CNY', 'Chinese Yuan', '¥', 0.054706)" class="px-3 py-1 border border-gray-300 dark:border-gray-600 rounded-lg text-sm hover:bg-primary-50 dark:hover:bg-primary-900/20 transition-colors">CNY</button>
                    <button type="button" @click="selectPreset('JPY', 'Japanese Yen', '¥', 1.124358)" class="px-3 py-1 border border-gray-300 dark:border-gray-600 rounded-lg text-sm hover:bg-primary-50 dark:hover:bg-primary-900/20 transition-colors">JPY</button>
                </div>
            </div>
            @endif

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Currency Code * (3 letters)</label>
                    <input type="text" name="code" x-model="code" maxlength="3" required pattern="[A-Za-z]{3}"
                           class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent uppercase"
                           placeholder="e.g. USD">
                    @error('code')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Currency Name *</label>
                    <input type="text" name="name" x-model="currName" required
                           class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                           placeholder="e.g. US Dollar">
                    @error('name')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Symbol *</label>
                    <input type="text" name="symbol" x-model="symbol" required maxlength="10"
                           class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                           placeholder="e.g. $">
                    @error('symbol')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Exchange Rate * (relative to base)</label>
                    <input type="number" name="exchange_rate" x-model="exchangeRate" step="0.000001" min="0.000001" required
                           class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                           placeholder="1.000000">
                    @error('exchange_rate')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
                <div class="flex items-center gap-6 pt-6">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="is_default" value="1" x-model="isDefault"
                               class="w-4 h-4 text-primary-500 border-gray-300 rounded focus:ring-primary-500">
                        <span class="text-sm text-gray-700 dark:text-gray-300">Set as Default</span>
                    </label>
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="is_active" value="1" x-model="isActive"
                               class="w-4 h-4 text-primary-500 border-gray-300 rounded focus:ring-primary-500">
                        <span class="text-sm text-gray-700 dark:text-gray-300">Active</span>
                    </label>
                </div>
            </div>
        </div>

        <!-- Submit -->
        <div class="flex justify-end gap-3">
            <a href="{{ route('currencies.index') }}" class="px-6 py-2 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">Cancel</a>
            <button type="submit" class="px-6 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors">
                <i class="fas fa-save mr-2"></i> {{ isset($currency) ? 'Update' : 'Add' }} Currency
            </button>
        </div>
    </form>
</div>

<script>
function currencyForm() {
    return {
        code: '{{ old('code', $currency->code ?? '') }}',
        currName: '{{ old('name', $currency->name ?? '') }}',
        symbol: '{{ old('symbol', $currency->symbol ?? '') }}',
        exchangeRate: {{ old('exchange_rate', $currency->exchange_rate ?? 1) }},
        isDefault: {{ old('is_default', isset($currency) && $currency->is_default ? 'true' : 'false') }},
        isActive: {{ old('is_active', isset($currency) ? ($currency->is_active ? 'true' : 'false') : 'true') }},

        selectPreset(code, name, symbol, rate) {
            this.code = code;
            this.currName = name;
            this.symbol = symbol;
            this.exchangeRate = rate;
        }
    };
}
</script>
@endsection
