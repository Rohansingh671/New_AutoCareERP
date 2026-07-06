@extends('layouts.app')

@section('content')
<div class="space-y-6">
    {{-- Header --}}
    <div class="flex items-center justify-between">
        <div class="flex items-center space-x-4">
            <a href="#" @click.prevent="openTab('{{ route('tds.index') }}', 'TDS Entries', 'fa-file-alt')"
               class="text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-200">
                <i class="fa fa-arrow-left"></i>
            </a>
            <h1 class="text-2xl font-bold text-gray-900 dark:text-white">
                {{ isset($tdsEntry) ? 'Edit TDS Entry' : 'Add TDS Entry' }}
            </h1>
        </div>
    </div>

    {{-- Form --}}
    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700 p-6">
        <form method="POST"
              action="{{ isset($tdsEntry) ? route('tds.update', $tdsEntry) : route('tds.store') }}">
            @csrf
            @if(isset($tdsEntry))
                @method('PUT')
            @endif

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                {{-- TDS Type --}}
                <div>
                    <label for="tds_type" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                        TDS Type <span class="text-red-500">*</span>
                    </label>
                    <select name="tds_type" id="tds_type"
                            class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                            required>
                        <option value="">-- Select TDS Type --</option>
                        @foreach($tdsTypes as $key => $label)
                            <option value="{{ $key }}" {{ old('tds_type', $tdsEntry->tds_type ?? '') === $key ? 'selected' : '' }}>
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>
                    @error('tds_type')
                        <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Payee Name --}}
                <div>
                    <label for="payee_name" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                        Payee Name <span class="text-red-500">*</span>
                    </label>
                    <input type="text" name="payee_name" id="payee_name"
                           value="{{ old('payee_name', $tdsEntry->payee_name ?? '') }}"
                           class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                           required>
                    @error('payee_name')
                        <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Payee PAN --}}
                <div>
                    <label for="payee_pan" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                        Payee PAN <span class="text-red-500">*</span>
                    </label>
                    <input type="text" name="payee_pan" id="payee_pan"
                           value="{{ old('payee_pan', $tdsEntry->payee_pan ?? '') }}"
                           class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                           required>
                    @error('payee_pan')
                        <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Payment Amount --}}
                <div>
                    <label for="payment_amount" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                        Payment Amount <span class="text-red-500">*</span>
                    </label>
                    <input type="number" name="payment_amount" id="payment_amount" step="0.01"
                           value="{{ old('payment_amount', $tdsEntry->payment_amount ?? '') }}"
                           class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                           required>
                    @error('payment_amount')
                        <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Payment Date --}}
                <div>
                    <label for="payment_date" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                        Payment Date <span class="text-red-500">*</span>
                    </label>
                    <x-date-input name="payment_date" :value="old('payment_date', isset($tdsEntry) ? $tdsEntry->payment_date : date('Y-m-d'))" required />
                    @error('payment_date')
                        <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Rate --}}
                <div>
                    <label for="rate" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                        Rate (%)
                    </label>
                    <input type="number" name="rate" id="rate" step="0.01"
                           value="{{ old('rate', $tdsEntry->rate ?? '') }}"
                           placeholder="Auto-filled based on TDS type"
                           class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                    @error('rate')
                        <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            {{-- Actions --}}
            <div class="flex items-center justify-end space-x-4 mt-8 pt-6 border-t border-gray-200 dark:border-gray-700">
                <a href="#" @click.prevent="openTab('{{ route('tds.index') }}', 'TDS Entries', 'fa-file-alt')"
                   class="px-4 py-2 text-gray-600 dark:text-gray-400 hover:text-gray-800 dark:hover:text-gray-200 transition-colors">
                    Cancel
                </a>
                <button type="submit"
                        class="px-4 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors">
                    <i class="fa fa-save mr-2"></i>Record TDS
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
