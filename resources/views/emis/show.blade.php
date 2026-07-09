@extends('layouts.app')

@section('title', 'EMI - ' . $emi->emi_number)

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="flex items-center space-x-4">
            <a href="{{ route('emis.index') }}" class="p-2 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg transition-colors">
                <i class="fas fa-arrow-left text-gray-600 dark:text-gray-400"></i>
            </a>
            <div>
                <h1 class="text-2xl font-bold text-gray-800 dark:text-white">{{ $emi->emi_number }}</h1>
                <p class="text-gray-500 dark:text-gray-400">{{ $emi->party_name }} &mdash; {{ ucfirst($emi->type) }}</p>
            </div>
        </div>
        <div class="flex items-center space-x-3">
            @php
                $statusColors = [
                    'active' => 'bg-blue-100 text-blue-700',
                    'completed' => 'bg-green-100 text-green-700',
                    'overdue' => 'bg-yellow-100 text-yellow-700',
                    'defaulted' => 'bg-red-100 text-red-700',
                    'cancelled' => 'bg-gray-100 text-gray-600',
                ];
                $typeColors = [
                    'given' => 'bg-green-100 text-green-700 dark:bg-green-900/40 dark:text-green-200',
                    'taken' => 'bg-blue-100 text-blue-700 dark:bg-blue-900/40 dark:text-blue-200',
                ];
            @endphp
            <span class="px-3 py-1 text-sm font-medium rounded-full {{ $statusColors[$emi->status] ?? 'bg-gray-100 text-gray-600' }}">
                {{ ucfirst($emi->status) }}
            </span>
            <a href="{{ route('emis.edit', $emi) }}" class="px-4 py-2 border border-gray-200 dark:border-gray-600 text-gray-700 dark:text-gray-300 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                <i class="fas fa-edit mr-2"></i> Edit
            </a>
            @if($emi->status !== 'completed' && $emi->status !== 'cancelled')
            <button type="button" 
                    @click="window.dispatchEvent(new CustomEvent('open-settle-modal'))"
                    class="px-4 py-2 bg-green-500 text-white rounded-lg hover:bg-green-600 transition-colors">
                <i class="fas fa-check-double mr-2"></i> Settle EMI
            </button>
            @endif
        </div>
    </div>

    <!-- Summary Cards -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="bg-white dark:bg-gray-800 rounded-xl p-4 shadow-sm border border-gray-100 dark:border-gray-700 text-center">
            <p class="text-sm text-gray-500 dark:text-gray-400">Principal</p>
            <p class="text-xl font-bold text-gray-800 dark:text-white">Rs. {{ number_format($emi->principal_amount, 2) }}</p>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl p-4 shadow-sm border border-gray-100 dark:border-gray-700 text-center">
            <p class="text-sm text-gray-500 dark:text-gray-400">Monthly EMI</p>
            <p class="text-xl font-bold text-primary-500">Rs. {{ number_format($emi->emi_amount, 2) }}</p>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl p-4 shadow-sm border border-gray-100 dark:border-gray-700 text-center">
            <p class="text-sm text-gray-500 dark:text-gray-400">Total Paid</p>
            <p class="text-xl font-bold text-green-600">Rs. {{ number_format($emi->total_paid, 2) }}</p>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl p-4 shadow-sm border border-gray-100 dark:border-gray-700 text-center">
            <p class="text-sm text-gray-500 dark:text-gray-400">Remaining</p>
            <p class="text-xl font-bold text-red-600">Rs. {{ number_format($emi->total_remaining, 2) }}</p>
        </div>
    </div>

    <!-- Progress -->
    <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
        <div class="flex items-center justify-between mb-2">
            <span class="text-sm font-medium text-gray-700 dark:text-gray-300">Payment Progress</span>
            <span class="text-sm text-gray-500 dark:text-gray-400">{{ $emi->paid_installments }} of {{ $emi->tenure_months }} installments ({{ $emi->progress_percentage }}%)</span>
        </div>
        <div class="w-full bg-gray-200 dark:bg-gray-600 rounded-full h-3">
            <div class="bg-primary-500 h-3 rounded-full transition-all" style="width: {{ $emi->progress_percentage }}%"></div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Left - Details -->
        <div class="space-y-6">
            <!-- Loan Info -->
            <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">Loan Details</h3>
                <div class="space-y-3">
                    <div class="flex justify-between">
                        <span class="text-gray-500 dark:text-gray-400">Type</span>
                        <span class="font-medium px-2 py-0.5 text-sm rounded-full {{ $typeColors[$emi->type] ?? 'bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-200' }}">{{ ucfirst($emi->type) }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-500 dark:text-gray-400">Interest Rate</span>
                        <span class="font-medium text-gray-800 dark:text-white">{{ $emi->interest_rate }}% p.a.</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-500 dark:text-gray-400">Interest Type</span>
                        <span class="font-medium text-gray-800 dark:text-white">{{ ucfirst($emi->interest_type) }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-500 dark:text-gray-400">Tenure</span>
                        <span class="font-medium text-gray-800 dark:text-white">{{ $emi->tenure_months }} months</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-500 dark:text-gray-400">Total Interest</span>
                        <span class="font-medium text-gray-800 dark:text-white">Rs. {{ number_format($emi->total_interest, 2) }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-500 dark:text-gray-400">Total Amount</span>
                        <span class="font-medium text-gray-800 dark:text-white">Rs. {{ number_format($emi->total_amount, 2) }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-500 dark:text-gray-400">Start Date</span>
                        <span class="font-medium text-gray-800 dark:text-white">{{ display_date($emi->start_date, 'Y/m/d') }}</span>
                    </div>
                    @if($emi->end_date)
                    <div class="flex justify-between">
                        <span class="text-gray-500 dark:text-gray-400">End Date</span>
                        <span class="font-medium text-gray-800 dark:text-white">{{ display_date($emi->end_date, 'Y/m/d') }}</span>
                    </div>
                    @endif
                    @if($emi->loan_purpose)
                    <div class="flex justify-between">
                        <span class="text-gray-500 dark:text-gray-400">Purpose</span>
                        <span class="font-medium text-gray-800 dark:text-white">{{ $emi->loan_purpose }}</span>
                    </div>
                    @endif
                    @if($emi->collateral)
                    <div class="flex justify-between">
                        <span class="text-gray-500 dark:text-gray-400">Collateral</span>
                        <span class="font-medium text-gray-800 dark:text-white">{{ $emi->collateral }}</span>
                    </div>
                    @endif
                </div>
            </div>

            <!-- Party Info -->
            <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">Party Details</h3>
                <div class="space-y-3">
                    <div class="flex justify-between">
                        <span class="text-gray-500 dark:text-gray-400">Name</span>
                        <span class="font-medium text-gray-800 dark:text-white">{{ $emi->party_name }}</span>
                    </div>
                    @if($emi->party_phone)
                    <div class="flex justify-between">
                        <span class="text-gray-500 dark:text-gray-400">Phone</span>
                        <span class="font-medium text-gray-800 dark:text-white">{{ $emi->party_phone }}</span>
                    </div>
                    @endif
                    @if($emi->party_email)
                    <div class="flex justify-between">
                        <span class="text-gray-500 dark:text-gray-400">Email</span>
                        <span class="font-medium text-gray-800 dark:text-white">{{ $emi->party_email }}</span>
                    </div>
                    @endif
                    @if($emi->party_address)
                    <div class="flex justify-between">
                        <span class="text-gray-500 dark:text-gray-400">Address</span>
                        <span class="text-gray-800 dark:text-white text-right max-w-[180px]">{{ $emi->party_address }}</span>
                    </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- Right - Payment Schedule -->
        <div class="lg:col-span-2">
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-100 dark:border-gray-700 flex items-center justify-between">
                    <h3 class="font-semibold text-gray-800 dark:text-white">Payment Schedule</h3>
                    <span class="text-sm text-gray-500 dark:text-gray-400">{{ $emi->paid_installments }} paid of {{ $emi->tenure_months }}</span>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-gray-50 dark:bg-gray-700">
                            <tr class="text-left text-sm text-gray-500 dark:text-gray-400">
                                <th class="px-4 py-3 font-medium">#</th>
                                <th class="px-4 py-3 font-medium">Due Date</th>
                                <th class="px-4 py-3 font-medium text-right">Amount Due</th>
                                <th class="px-4 py-3 font-medium text-right">Paid</th>
                                <th class="px-4 py-3 font-medium text-center">Status</th>
                                <th class="px-4 py-3 font-medium">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-700" x-data="{ openPayment: null }">
                            @foreach($emi->payments as $payment)
                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                                <td class="px-4 py-3 text-gray-800 dark:text-white">{{ $payment->installment_number }}</td>
                                <td class="px-4 py-3 text-gray-600 dark:text-gray-400">{{ display_date($payment->due_date) }}</td>
                                <td class="px-4 py-3 text-right text-gray-800 dark:text-white">
                                    <span class="font-medium">Rs. {{ number_format($payment->amount_due, 2) }}</span>
                                    @if($payment->arrears_amount > 0 || $payment->arrears_penalty_amount > 0 || $payment->overdue_interest_amount > 0 || $payment->penalty_amount > 0)
                                    <span class="block text-xs text-gray-500 dark:text-gray-400">
                                        EMI {{ number_format($payment->emi_amount, 2) }}
                                        @if($payment->arrears_amount > 0)
                                            + dues {{ number_format($payment->arrears_amount, 2) }}
                                        @endif
                                        @if($payment->overdue_interest_amount > 0)
                                            + interest {{ number_format($payment->overdue_interest_amount, 2) }}
                                        @endif
                                        @if($payment->arrears_penalty_amount + $payment->penalty_amount > 0)
                                            + fine {{ number_format($payment->arrears_penalty_amount + $payment->penalty_amount, 2) }}
                                        @endif
                                    </span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right">
                                    @if($payment->status === 'paid' || $payment->status === 'partially_paid')
                                    <span class="text-green-600 font-medium">Rs. {{ number_format($payment->paid_amount, 2) }}</span>
                                    @else
                                    <span class="text-gray-400">-</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-center">
                                    @php
                                        $paymentStatusColors = [
                                            'pending' => 'bg-gray-100 dark:bg-gray-700 text-gray-600',
                                            'paid' => 'bg-green-100 dark:bg-green-900/30 text-green-700',
                                            'overdue' => 'bg-red-100 dark:bg-red-900/30 text-red-700',
                                            'partially_paid' => 'bg-yellow-100 dark:bg-yellow-900/30 text-yellow-700',
                                            'skipped' => 'bg-gray-100 dark:bg-gray-700 text-gray-500',
                                        ];
                                    @endphp
                                    <span class="px-2 py-1 text-xs font-medium rounded-full {{ $paymentStatusColors[$payment->status] ?? 'bg-gray-100 text-gray-600' }}">
                                        {{ ucfirst(str_replace('_', ' ', $payment->status)) }}
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    @if($payment->status !== 'paid')
                                    <button @click="openPayment = openPayment === {{ $payment->id }} ? null : {{ $payment->id }}" 
                                            class="px-3 py-1 text-sm bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors">
                                        <i class="fas fa-money-bill-wave mr-1"></i> Pay
                                    </button>
                                    @else
                                    <span class="text-sm text-gray-400">
                                        <i class="fas fa-check-circle text-green-500"></i>
                                        {{ $payment->paid_date ? display_date($payment->paid_date) : '' }}
                                    </span>
                                    <a href="{{ route('emis.payment.receipt', [$emi, $payment]) }}" target="_blank" 
                                       class="ml-2 text-xs text-primary-500 hover:underline" title="Download Receipt">
                                        <i class="fas fa-file-pdf"></i>
                                    </a>
                                    @endif
                                </td>
                            </tr>
                            @if($payment->status !== 'paid')
                            <tr x-show="openPayment === {{ $payment->id }}" x-cloak>
                                <td colspan="6" class="px-4 py-4 bg-gray-50 dark:bg-gray-700/50">
                                    <form action="{{ route('emis.payment', [$emi, $payment]) }}" method="POST" class="grid grid-cols-2 md:grid-cols-4 gap-3">
                                        @csrf
                                        <div>
                                            <label class="block text-xs font-medium text-gray-600 dark:text-gray-400 mb-1">Amount</label>
                                            <input type="number" name="paid_amount" value="{{ $payment->balance_due }}" step="0.01" min="0.01" required
                                                   class="w-full px-3 py-2 text-sm border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                                        </div>
                                        <div>
                                            <label class="block text-xs font-medium text-gray-600 dark:text-gray-400 mb-1">Date</label>
                                            <x-date-input name="paid_date" :value="date('Y-m-d')" required />
                                        </div>
                                        <div>
                                            <label class="block text-xs font-medium text-gray-600 dark:text-gray-400 mb-1">New Fine / Penalty</label>
                                            <input type="number" name="penalty_amount" value="{{ $payment->penalty_amount }}" step="0.01" min="0"
                                                   class="w-full px-3 py-2 text-sm border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                                            @if($payment->arrears_penalty_amount > 0)
                                                <span class="mt-1 block text-xs text-amber-600 dark:text-amber-400">
                                                    Rs. {{ number_format($payment->arrears_penalty_amount, 2) }} carried fine already included
                                                </span>
                                            @endif
                                        </div>
                                        <div>
                                            <label class="block text-xs font-medium text-gray-600 dark:text-gray-400 mb-1">Method</label>
                                            <select name="payment_method" class="w-full px-3 py-2 text-sm border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                                                <option value="cash">Cash</option>
                                                <option value="bank_transfer">Bank Transfer</option>
                                                <option value="upi">UPI</option>
                                                <option value="cheque">Cheque</option>
                                                <option value="online">Online</option>
                                            </select>
                                        </div>
                                        <div class="flex items-end md:col-span-2">
                                            <button type="submit" class="w-full px-4 py-2 bg-green-600 text-white text-sm rounded-lg hover:bg-green-700 transition-colors">
                                                <i class="fas fa-check mr-1"></i> Record Payment
                                            </button>
                                        </div>
                                    </form>
                                </td>
                            </tr>
                            @endif
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            @if($emi->notes)
            <div class="mt-6 bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                <h3 class="font-semibold text-gray-800 dark:text-white mb-2">Notes</h3>
                <p class="text-gray-600 dark:text-gray-400">{{ $emi->notes }}</p>
            </div>
            @endif
        </div>
    </div>
</div>

<!-- Settle EMI Modal -->
@if($emi->status !== 'completed' && $emi->status !== 'cancelled')
<div x-data="{ open: false }" 
     @open-settle-modal.window="open = true"
     x-show="open" x-cloak
     class="fixed inset-0 z-50 overflow-y-auto" 
     style="display: none;">
    <div class="flex items-center justify-center min-h-screen px-4">
        <div class="fixed inset-0 bg-black bg-opacity-50" @click="open = false"></div>
        <div class="relative bg-white dark:bg-gray-800 rounded-xl shadow-xl max-w-md w-full p-6 z-10">
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">
                <i class="fas fa-check-double mr-2 text-green-500"></i>Settle EMI - Pay Off Remaining
            </h3>
            <div class="mb-4 p-4 bg-yellow-50 dark:bg-yellow-900/20 rounded-lg border border-yellow-200 dark:border-yellow-800">
                <p class="text-sm text-yellow-700 dark:text-yellow-300">
                    This will mark all remaining <strong>{{ $emi->remaining_installments }}</strong> installments as paid.
                </p>
                <p class="text-lg font-bold text-yellow-800 dark:text-yellow-200 mt-2">
                    Total remaining: Rs. {{ number_format($emi->total_remaining, 2) }}
                </p>
            </div>
            <form action="{{ route('emis.settle', $emi) }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Payment Date</label>
                    <x-date-input name="paid_date" :value="date('Y-m-d')" required />
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Payment Method</label>
                    <select name="payment_method" class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                        <option value="cash">Cash</option>
                        <option value="bank_transfer">Bank Transfer</option>
                        <option value="upi">UPI</option>
                        <option value="cheque">Cheque</option>
                        <option value="online">Online</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Notes (optional)</label>
                    <textarea name="notes" rows="2" placeholder="Settlement notes..."
                              class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"></textarea>
                </div>
                <div class="flex justify-end space-x-3">
                    <button type="button" @click="open = false" class="px-4 py-2 border border-gray-200 dark:border-gray-600 text-gray-600 dark:text-gray-300 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700">
                        Cancel
                    </button>
                    <button type="submit" class="px-4 py-2 bg-green-500 text-white rounded-lg hover:bg-green-600 transition-colors">
                        <i class="fas fa-check-double mr-1"></i> Confirm Settlement
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif
@endsection