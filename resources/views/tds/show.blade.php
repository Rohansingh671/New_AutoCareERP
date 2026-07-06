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
            <h1 class="text-2xl font-bold text-gray-900 dark:text-white">TDS Entry Details</h1>
            <span class="px-3 py-1 text-sm font-medium rounded-full
                {{ $tdsEntry->status === 'deposited' ? 'bg-green-100 text-green-700 dark:bg-green-800 dark:text-green-300' : '' }}
                {{ $tdsEntry->status === 'deducted' ? 'bg-yellow-100 text-yellow-700 dark:bg-yellow-800 dark:text-yellow-300' : '' }}">
                {{ ucfirst($tdsEntry->status) }}
            </span>
        </div>
        <a href="{{ route('tds.certificate', $tdsEntry) }}" target="_blank"
           class="px-4 py-2 bg-gray-500 text-white rounded-lg hover:bg-gray-600 transition-colors">
            <i class="fa fa-certificate mr-2"></i>Download Certificate
        </a>
    </div>

    {{-- Info Card --}}
    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700 p-6">
        <h2 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">TDS Information</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            <div>
                <p class="text-sm text-gray-500 dark:text-gray-400">Payee Name</p>
                <p class="text-gray-900 dark:text-white font-medium">{{ $tdsEntry->payee_name }}</p>
            </div>
            <div>
                <p class="text-sm text-gray-500 dark:text-gray-400">Payee PAN</p>
                <p class="text-gray-900 dark:text-white font-medium font-mono">{{ $tdsEntry->payee_pan }}</p>
            </div>
            <div>
                <p class="text-sm text-gray-500 dark:text-gray-400">TDS Type</p>
                <p class="text-gray-900 dark:text-white font-medium">{{ $tdsEntry->tds_type }}</p>
            </div>
            <div>
                <p class="text-sm text-gray-500 dark:text-gray-400">Payment Amount</p>
                <p class="text-gray-900 dark:text-white font-medium">Rs. {{ number_format($tdsEntry->payment_amount, 2) }}</p>
            </div>
            <div>
                <p class="text-sm text-gray-500 dark:text-gray-400">TDS Amount</p>
                <p class="text-xl font-bold text-gray-900 dark:text-white">Rs. {{ number_format($tdsEntry->tds_amount, 2) }}</p>
            </div>
            <div>
                <p class="text-sm text-gray-500 dark:text-gray-400">Rate</p>
                <p class="text-gray-900 dark:text-white font-medium">{{ $tdsEntry->rate }}%</p>
            </div>
            <div>
                <p class="text-sm text-gray-500 dark:text-gray-400">Payment Date</p>
                <p class="text-gray-900 dark:text-white font-medium">{{ $tdsEntry->payment_date }}</p>
            </div>
            <div>
                <p class="text-sm text-gray-500 dark:text-gray-400">Fiscal Year</p>
                <p class="text-gray-900 dark:text-white font-medium">{{ $tdsEntry->fiscal_year ?? '-' }}</p>
            </div>
            @if($tdsEntry->deposit_date)
                <div>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Deposit Date</p>
                    <p class="text-gray-900 dark:text-white font-medium">{{ $tdsEntry->deposit_date }}</p>
                </div>
                <div>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Deposit Reference</p>
                    <p class="text-gray-900 dark:text-white font-medium">{{ $tdsEntry->deposit_reference }}</p>
                </div>
                <div>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Bank Voucher Number</p>
                    <p class="text-gray-900 dark:text-white font-medium">{{ $tdsEntry->bank_voucher_number }}</p>
                </div>
            @endif
        </div>
    </div>

    {{-- Mark as Deposited Form --}}
    @if($tdsEntry->status === 'deducted')
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700 p-6">
            <h2 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Mark as Deposited</h2>
            <form method="POST" action="{{ route('tds.mark-deposited', $tdsEntry) }}">
                @csrf
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    <div>
                        <label for="deposit_date" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                            Deposit Date <span class="text-red-500">*</span>
                        </label>
                        <x-date-input name="deposit_date" :value="old('deposit_date', date('Y-m-d'))" required />
                        @error('deposit_date')
                            <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label for="deposit_reference" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                            Deposit Reference
                        </label>
                        <input type="text" name="deposit_reference" id="deposit_reference"
                               value="{{ old('deposit_reference') }}"
                               class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                        @error('deposit_reference')
                            <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label for="bank_voucher_number" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                            Bank Voucher Number
                        </label>
                        <input type="text" name="bank_voucher_number" id="bank_voucher_number"
                               value="{{ old('bank_voucher_number') }}"
                               class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                        @error('bank_voucher_number')
                            <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
                <div class="mt-6">
                    <button type="submit"
                            class="px-4 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors">
                        <i class="fa fa-check mr-2"></i>Mark as Deposited
                    </button>
                </div>
            </form>
        </div>
    @endif
</div>
@endsection
