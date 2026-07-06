@extends('layouts.app')

@section('content')
<div class="space-y-6" x-data="{
    receiptMethod: '{{ old('payment_method', $receiptVoucher->payment_method ?? 'cash') }}',
    get showBankFields() { return this.receiptMethod !== 'cash' },
    get showChequeFields() { return this.receiptMethod === 'cheque' }
}">
    {{-- Header --}}
    <div class="flex items-center justify-between">
        <div class="flex items-center space-x-4">
            <a href="#" @click.prevent="openTab('{{ route('receipt-vouchers.index') }}', 'Receipt Vouchers', 'fa-file-invoice')"
               class="text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-200">
                <i class="fa fa-arrow-left"></i>
            </a>
            <h1 class="text-2xl font-bold text-gray-900 dark:text-white">
                {{ isset($receiptVoucher) ? 'Edit Receipt Voucher' : 'New Receipt Voucher' }}
            </h1>
        </div>
    </div>

    {{-- Form --}}
    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700 p-6">
        <form method="POST"
              action="{{ isset($receiptVoucher) ? route('receipt-vouchers.update', $receiptVoucher) : route('receipt-vouchers.store') }}">
            @csrf
            @if(isset($receiptVoucher))
                @method('PUT')
            @endif

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                {{-- Voucher Number (Read Only) --}}
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Voucher Number</label>
                    <input type="text" value="{{ $voucherNumber }}" readonly
                           class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-gray-100 dark:bg-gray-600 text-gray-800 dark:text-white cursor-not-allowed">
                </div>

                {{-- Date --}}
                <div>
                    <label for="date" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                        Date <span class="text-red-500">*</span>
                    </label>
                    <x-date-input name="date" :value="old('date', isset($receiptVoucher) ? $receiptVoucher->date : date('Y-m-d'))" required />
                    @error('date')
                        <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Received From --}}
                <div>
                    <label for="received_from" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                        Received From <span class="text-red-500">*</span>
                    </label>
                    <input type="text" name="received_from" id="received_from"
                           value="{{ old('received_from', $receiptVoucher->received_from ?? '') }}"
                           class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                           required>
                    @error('received_from')
                        <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Receipt Method --}}
                <div>
                    <label for="payment_method" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                        Receipt Method
                    </label>
                    <select name="payment_method" id="payment_method" x-model="receiptMethod"
                            class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                        <option value="cash">Cash</option>
                        <option value="cheque">Cheque</option>
                        <option value="bank_transfer">Bank Transfer</option>
                        <option value="esewa">eSewa</option>
                        <option value="khalti">Khalti</option>
                        <option value="other">Other</option>
                    </select>
                    @error('payment_method')
                        <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Bank Account (conditional) --}}
                <div x-show="showBankFields" x-transition>
                    <label for="bank_account_id" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                        Bank Account
                    </label>
                    <select name="bank_account_id" id="bank_account_id"
                            class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                        <option value="">-- Select Bank Account --</option>
                        @foreach($bankAccounts ?? [] as $bank)
                            <option value="{{ $bank->id }}" {{ old('bank_account_id', $receiptVoucher->bank_account_id ?? '') == $bank->id ? 'selected' : '' }}>
                                {{ $bank->bank_name }} - {{ $bank->account_number }}
                            </option>
                        @endforeach
                    </select>
                    @error('bank_account_id')
                        <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Cheque Number (conditional) --}}
                <div x-show="showChequeFields" x-transition>
                    <label for="cheque_number" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                        Cheque Number
                    </label>
                    <input type="text" name="cheque_number" id="cheque_number"
                           value="{{ old('cheque_number', $receiptVoucher->cheque_number ?? '') }}"
                           class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                    @error('cheque_number')
                        <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Cheque Date (conditional) --}}
                <div x-show="showChequeFields" x-transition>
                    <label for="cheque_date" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                        Cheque Date
                    </label>
                    <x-date-input name="cheque_date" :value="old('cheque_date', $receiptVoucher->cheque_date ?? '')" />
                    @error('cheque_date')
                        <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Amount --}}
                <div>
                    <label for="amount" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                        Amount <span class="text-red-500">*</span>
                    </label>
                    <input type="number" name="amount" id="amount" step="0.01"
                           value="{{ old('amount', $receiptVoucher->amount ?? '') }}"
                           class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                           required>
                    @error('amount')
                        <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Credit Account --}}
                <div>
                    <label for="credit_account_id" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                        Credit Account
                    </label>
                    <select name="credit_account_id" id="credit_account_id"
                            class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                        <option value="">-- Select Account --</option>
                        @foreach($accounts ?? [] as $account)
                            <option value="{{ $account->id }}" {{ old('credit_account_id', $receiptVoucher->credit_account_id ?? '') == $account->id ? 'selected' : '' }}>
                                {{ $account->code }} - {{ $account->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('credit_account_id')
                        <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Description --}}
                <div class="md:col-span-2">
                    <label for="description" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                        Description <span class="text-red-500">*</span>
                    </label>
                    <textarea name="description" id="description" rows="3" required
                              class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">{{ old('description', $receiptVoucher->description ?? '') }}</textarea>
                    @error('description')
                        <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            {{-- Actions --}}
            <div class="flex items-center justify-end space-x-4 mt-8 pt-6 border-t border-gray-200 dark:border-gray-700">
                <a href="#" @click.prevent="openTab('{{ route('receipt-vouchers.index') }}', 'Receipt Vouchers', 'fa-file-invoice')"
                   class="px-4 py-2 text-gray-600 dark:text-gray-400 hover:text-gray-800 dark:hover:text-gray-200 transition-colors">
                    Cancel
                </a>
                <button type="submit"
                        class="px-4 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors">
                    <i class="fa fa-save mr-2"></i>{{ isset($receiptVoucher) ? 'Update' : 'Save' }} Receipt
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
