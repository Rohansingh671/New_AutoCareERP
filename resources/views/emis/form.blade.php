@extends('layouts.app')

@section('title', isset($emi) ? 'Edit EMI' : 'New EMI')

@section('content')
<div class="space-y-6" x-data="emiForm()">
    <!-- Header -->
    <div class="flex items-center justify-between">
        <div class="flex items-center space-x-4">
            <a href="{{ route('emis.index') }}" class="p-2 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg transition-colors">
                <i class="fas fa-arrow-left text-gray-600 dark:text-gray-400"></i>
            </a>
            <div>
                <h1 class="text-2xl font-bold text-gray-800 dark:text-white">{{ isset($emi) ? 'Edit EMI' : 'Create New EMI' }}</h1>
                <p class="text-gray-500 dark:text-gray-400">{{ isset($emi) ? 'Update EMI details' : 'Set up a new loan EMI' }}</p>
            </div>
        </div>
    </div>

    <form action="{{ isset($emi) ? route('emis.update', $emi) : route('emis.store') }}" method="POST" class="space-y-6">
        @csrf
        @if(isset($emi))
        @method('PUT')
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Left Column -->
            <div class="lg:col-span-2 space-y-6">
                <!-- Party Details -->
                <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                    <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">Party Details</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Loan Type <span class="text-red-500">*</span></label>
                            <select name="type" x-model="type" @change="calculate()"
                                    class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                                    {{ isset($hasPayments) && $hasPayments ? 'disabled' : '' }}>
                                <option value="given">Loan Given (Lending)</option>
                                <option value="taken">Loan Taken (Borrowing)</option>
                            </select>
                            @error('type') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Party Name <span class="text-red-500">*</span></label>
                            <input type="text" name="party_name" value="{{ old('party_name', $emi->party_name ?? '') }}" required
                                   class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                                   placeholder="Enter party name">
                            @error('party_name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Phone</label>
                            <input type="text" name="party_phone" value="{{ old('party_phone', $emi->party_phone ?? '') }}"
                                   class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                                   placeholder="Phone number">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Email</label>
                            <input type="email" name="party_email" value="{{ old('party_email', $emi->party_email ?? '') }}"
                                   class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                                   placeholder="Email address">
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Address</label>
                            <textarea name="party_address" rows="2"
                                      class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                                      placeholder="Address">{{ old('party_address', $emi->party_address ?? '') }}</textarea>
                        </div>
                    </div>
                </div>

                <!-- Loan Details -->
                <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                    <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">Loan Details</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Principal Amount <span class="text-red-500">*</span></label>
                            <div class="relative">
                                <span class="absolute left-3 top-2 text-gray-500 dark:text-gray-400">Rs</span>
                                <input type="number" name="principal_amount" x-model="principal" @input="calculate()" step="0.01" min="1" required
                                       class="w-full pl-10 pr-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                                       placeholder="0.00" {{ isset($hasPayments) && $hasPayments ? 'disabled' : '' }}>
                            </div>
                            @error('principal_amount') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Interest Rate (% p.a.) <span class="text-red-500">*</span></label>
                            <input type="number" name="interest_rate" x-model="rate" @input="calculate()" step="0.01" min="0" max="100" required
                                   class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                                   placeholder="0.00" {{ isset($hasPayments) && $hasPayments ? 'disabled' : '' }}>
                            @error('interest_rate') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Interest Type <span class="text-red-500">*</span></label>
                            <select name="interest_type" x-model="interestType" @change="calculate()"
                                    class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                                    {{ isset($hasPayments) && $hasPayments ? 'disabled' : '' }}>
                                <option value="flat">Flat Rate</option>
                                <option value="reducing">Reducing Balance</option>
                            </select>
                            @error('interest_type') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Tenure (Months) <span class="text-red-500">*</span></label>
                            <input type="number" name="tenure_months" x-model="tenure" @input="calculate()" min="1" max="360" required
                                   class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                                   placeholder="12" {{ isset($hasPayments) && $hasPayments ? 'disabled' : '' }}>
                            @error('tenure_months') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Start Date <span class="text-red-500">*</span></label>
                            <x-date-input name="start_date" :value="old('start_date', isset($emi) ? $emi->start_date->toDateString() : date('Y-m-d'))" required />
                            @error('start_date') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Loan Purpose</label>
                            <input type="text" name="loan_purpose" value="{{ old('loan_purpose', $emi->loan_purpose ?? '') }}"
                                   class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                                   placeholder="Purpose of loan">
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Collateral / Security</label>
                            <input type="text" name="collateral" value="{{ old('collateral', $emi->collateral ?? '') }}"
                                   class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                                   placeholder="Any collateral or security details">
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Notes</label>
                            <textarea name="notes" rows="2"
                                      class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                                      placeholder="Additional notes...">{{ old('notes', $emi->notes ?? '') }}</textarea>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Column - Summary -->
            <div class="space-y-6">
                <!-- EMI Calculation -->
                <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                    <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">EMI Summary</h3>
                    <div class="space-y-4">
                        <div class="p-4 bg-primary-50 dark:bg-primary-900/20 rounded-lg text-center">
                            <p class="text-sm text-gray-600 dark:text-gray-400">Monthly EMI</p>
                            <p class="text-3xl font-bold text-primary-600" x-text="'Rs. ' + emiAmount.toFixed(2)"></p>
                        </div>
                        <div class="space-y-3">
                            <div class="flex justify-between">
                                <span class="text-gray-600 dark:text-gray-400">Principal</span>
                                <span class="font-medium text-gray-800 dark:text-white" x-text="'Rs. ' + parseFloat(principal || 0).toFixed(2)"></span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-600 dark:text-gray-400">Total Interest</span>
                                <span class="font-medium text-gray-800 dark:text-white" x-text="'Rs. ' + totalInterest.toFixed(2)"></span>
                            </div>
                            <hr class="border-gray-200 dark:border-gray-600">
                            <div class="flex justify-between">
                                <span class="text-lg font-semibold text-gray-800 dark:text-white">Total Amount</span>
                                <span class="text-lg font-bold text-primary-500" x-text="'Rs. ' + totalAmount.toFixed(2)"></span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Actions -->
                <div class="space-y-3">
                    <button type="submit" class="w-full px-6 py-3 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors font-medium">
                        <i class="fas fa-save mr-2"></i> {{ isset($emi) ? 'Update EMI' : 'Create EMI' }}
                    </button>
                    <a href="{{ route('emis.index') }}" class="block w-full text-center px-6 py-3 border border-gray-200 dark:border-gray-600 text-gray-700 dark:text-gray-300 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors font-medium">
                        Cancel
                    </a>
                </div>
            </div>
        </div>
    </form>
</div>

@push('scripts')
<script>
function emiForm() {
    return {
        type: '{{ old('type', $emi->type ?? 'given') }}',
        principal: {{ old('principal_amount', $emi->principal_amount ?? 0) }},
        rate: {{ old('interest_rate', $emi->interest_rate ?? 0) }},
        interestType: '{{ old('interest_type', $emi->interest_type ?? 'flat') }}',
        tenure: {{ old('tenure_months', $emi->tenure_months ?? 12) }},
        emiAmount: 0,
        totalInterest: 0,
        totalAmount: 0,

        init() {
            this.calculate();
        },

        calculate() {
            const p = parseFloat(this.principal) || 0;
            const r = parseFloat(this.rate) || 0;
            const n = parseInt(this.tenure) || 1;

            if (p <= 0 || n <= 0) {
                this.emiAmount = 0;
                this.totalInterest = 0;
                this.totalAmount = 0;
                return;
            }

            if (this.interestType === 'reducing') {
                if (r === 0) {
                    this.emiAmount = p / n;
                    this.totalInterest = 0;
                    this.totalAmount = p;
                } else {
                    const monthlyRate = r / (12 * 100);
                    const power = Math.pow(1 + monthlyRate, n);
                    this.emiAmount = (p * monthlyRate * power) / (power - 1);
                    this.totalAmount = this.emiAmount * n;
                    this.totalInterest = this.totalAmount - p;
                }
            } else {
                // Flat rate
                this.totalInterest = (p * r * n) / (12 * 100);
                this.totalAmount = p + this.totalInterest;
                this.emiAmount = this.totalAmount / n;
            }
        }
    }
}
</script>
@endpush
@endsection
