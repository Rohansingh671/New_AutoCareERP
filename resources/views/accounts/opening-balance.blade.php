@extends('layouts.app')
@section('title', 'Opening Balance')
@section('content')
<div class="space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-white">Opening Balance</h1>
            <p class="text-gray-500 dark:text-gray-400 mt-1">Set opening balances for all accounts</p>
        </div>
        <a href="{{ route('accounts.index') }}" @click.prevent="openTab('{{ route('accounts.index') }}', 'Chart of Accounts', 'fa-sitemap')" class="text-gray-500 hover:text-gray-700 dark:text-gray-400">
            <i class="fas fa-arrow-left mr-2"></i>Back
        </a>
    </div>

    <form action="{{ route('accounts.save-opening-balance') }}" method="POST" x-data="openingBalance()">
        @csrf

        @if($errors->any())
        <div class="p-4 bg-red-100 dark:bg-red-900/30 border border-red-200 dark:border-red-800 text-red-700 dark:text-red-400 rounded-lg">
            @foreach($errors->all() as $error)
            <p>{{ $error }}</p>
            @endforeach
        </div>
        @endif

        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700">
            <div class="p-4 border-b border-gray-100 dark:border-gray-700 flex items-center justify-between">
                <h3 class="font-semibold text-gray-800 dark:text-white">Account Balances</h3>
                <div class="flex items-center gap-4">
                    <span class="text-sm">Total Debit: <strong class="text-green-600" x-text="'Rs. ' + totalDebit.toFixed(2)">Rs. 0.00</strong></span>
                    <span class="text-sm">Total Credit: <strong class="text-red-600" x-text="'Rs. ' + totalCredit.toFixed(2)">Rs. 0.00</strong></span>
                    <span class="text-sm" :class="Math.abs(totalDebit - totalCredit) < 0.01 ? 'text-green-600' : 'text-red-600'">
                        Difference: <strong x-text="'Rs. ' + Math.abs(totalDebit - totalCredit).toFixed(2)">Rs. 0.00</strong>
                    </span>
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="bg-gray-50 dark:bg-gray-700/50">
                            <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Code</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Account</th>
                            <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Type</th>
                            <th class="px-6 py-3 text-right text-xs font-semibold text-gray-500 uppercase">Debit (Rs.)</th>
                            <th class="px-6 py-3 text-right text-xs font-semibold text-gray-500 uppercase">Credit (Rs.)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                        @foreach($accounts as $index => $acct)
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/30">
                            <td class="px-6 py-2 text-sm font-mono text-gray-600 dark:text-gray-300">{{ $acct->code }}</td>
                            <td class="px-6 py-2 text-sm text-gray-800 dark:text-white">{{ $acct->name }}</td>
                            <td class="px-6 py-2 text-sm text-gray-500">{{ ucfirst($acct->type) }}</td>
                            <td class="px-6 py-2">
                                <input type="hidden" name="accounts[{{ $index }}][id]" value="{{ $acct->id }}">
                                <input type="number" name="accounts[{{ $index }}][debit]" step="0.01" min="0"
                                    value="{{ old("accounts.{$index}.debit", $acct->opening_balance_type === 'debit' ? $acct->opening_balance : '') }}"
                                    x-on:input="calcTotals()"
                                    class="debit-input w-full px-3 py-1.5 text-right border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white text-sm focus:ring-2 focus:ring-primary-500">
                            </td>
                            <td class="px-6 py-2">
                                <input type="number" name="accounts[{{ $index }}][credit]" step="0.01" min="0"
                                    value="{{ old("accounts.{$index}.credit", $acct->opening_balance_type === 'credit' ? $acct->opening_balance : '') }}"
                                    x-on:input="calcTotals()"
                                    class="credit-input w-full px-3 py-1.5 text-right border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white text-sm focus:ring-2 focus:ring-primary-500">
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="p-4 border-t border-gray-100 dark:border-gray-700">
                <button type="submit" class="px-6 py-3 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors"
                    :disabled="Math.abs(totalDebit - totalCredit) > 0.01">
                    <i class="fas fa-save mr-2"></i>Save Opening Balances
                </button>
            </div>
        </div>
    </form>
</div>

@push('scripts')
<script>
function openingBalance() {
    return {
        totalDebit: 0,
        totalCredit: 0,
        init() { this.calcTotals(); },
        calcTotals() {
            let d = 0, c = 0;
            document.querySelectorAll('.debit-input').forEach(i => d += parseFloat(i.value) || 0);
            document.querySelectorAll('.credit-input').forEach(i => c += parseFloat(i.value) || 0);
            this.totalDebit = d;
            this.totalCredit = c;
        }
    }
}
</script>
@endpush
@endsection
