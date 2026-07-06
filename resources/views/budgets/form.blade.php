@extends('layouts.app')

@section('title', 'Create / Edit Budget')

@section('content')
<div class="space-y-6" x-data="budgetForm()">
    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-white">
                <i class="fas fa-edit text-primary-500 mr-2"></i> Create / Edit Budget
            </h1>
            <p class="text-gray-500 dark:text-gray-400">Fiscal Year {{ $fiscalYear }} — Enter monthly budget amounts for each account</p>
        </div>
        <div class="flex items-center gap-3">
            <a href="{{ route('budgets.index', ['fiscal_year' => $fiscalYear]) }}"
               class="inline-flex items-center px-4 py-2 bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300 rounded-lg hover:bg-gray-200 dark:hover:bg-gray-600 transition-colors">
                <i class="fas fa-arrow-left mr-2"></i> Back to Overview
            </a>
        </div>
    </div>

    @if($errors->any())
    <div class="bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 text-red-700 dark:text-red-400 px-4 py-3 rounded-lg">
        <ul class="list-disc pl-5 space-y-1">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
    @endif

    <form method="POST" action="{{ route('budgets.store') }}" @submit="submitting = true">
        @csrf
        <input type="hidden" name="fiscal_year" value="{{ $fiscalYear }}">

        {{-- Revenue Section --}}
        @php $revenueAccounts = $accounts->where('type', 'revenue'); @endphp
        @if($revenueAccounts->count())
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden mb-6">
            <div class="px-6 py-4 border-b border-gray-100 dark:border-gray-700 bg-green-50 dark:bg-green-900/20">
                <h2 class="text-lg font-semibold text-gray-800 dark:text-white">
                    <i class="fas fa-arrow-trend-up text-green-500 mr-2"></i> Revenue Accounts
                </h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 dark:bg-gray-700">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase sticky left-0 bg-gray-50 dark:bg-gray-700 z-10 min-w-[220px]">Account</th>
                            @for($m = 1; $m <= 12; $m++)
                            <th class="px-1 py-3 text-center text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase min-w-[90px]">{{ $monthNames[$m] }}</th>
                            @endfor
                            <th class="px-3 py-3 text-right text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase min-w-[110px]">Annual Total</th>
                            <th class="px-2 py-3 text-center text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase min-w-[70px]">Copy</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                        @foreach($revenueAccounts as $idx => $account)
                        @php
                            $rowIdx = 'rev_' . $account->id;
                            $existingMonths = $existingBudgets->get($account->id, collect())->keyBy('month');
                        @endphp
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50" x-ref="row_{{ $rowIdx }}">
                            <td class="px-4 py-2 sticky left-0 bg-white dark:bg-gray-800 z-10">
                                <div class="font-medium text-gray-800 dark:text-white text-sm">{{ $account->name }}</div>
                                <div class="text-xs text-gray-400 font-mono">{{ $account->code }}</div>
                                <input type="hidden" name="budgets[{{ $rowIdx }}][account_id]" value="{{ $account->id }}">
                            </td>
                            @for($m = 0; $m < 12; $m++)
                            @php $existing = $existingMonths->get($m + 1); @endphp
                            <td class="px-1 py-2">
                                <input type="number" step="0.01" min="0"
                                       name="budgets[{{ $rowIdx }}][months][{{ $m }}]"
                                       x-model.number="rows['{{ $rowIdx }}'][{{ $m }}]"
                                       class="w-full px-2 py-1.5 text-right border border-gray-200 dark:border-gray-600 rounded bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-primary-500 text-sm"
                                       placeholder="0">
                            </td>
                            @endfor
                            <td class="px-3 py-2 text-right font-semibold text-gray-800 dark:text-white text-sm">
                                <span x-text="formatNumber(rowTotal('{{ $rowIdx }}'))"></span>
                            </td>
                            <td class="px-2 py-2 text-center">
                                <button type="button" @click="copyMonthly('{{ $rowIdx }}')"
                                        class="px-2 py-1 text-xs bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-400 rounded hover:bg-gray-200 dark:hover:bg-gray-600 transition-colors"
                                        title="Copy first month value to all months">
                                    <i class="fas fa-copy"></i>
                                </button>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @endif

        {{-- Expense Section --}}
        @php $expenseAccounts = $accounts->where('type', 'expense'); @endphp
        @if($expenseAccounts->count())
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden mb-6">
            <div class="px-6 py-4 border-b border-gray-100 dark:border-gray-700 bg-red-50 dark:bg-red-900/20">
                <h2 class="text-lg font-semibold text-gray-800 dark:text-white">
                    <i class="fas fa-arrow-trend-down text-red-500 mr-2"></i> Expense Accounts
                </h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 dark:bg-gray-700">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase sticky left-0 bg-gray-50 dark:bg-gray-700 z-10 min-w-[220px]">Account</th>
                            @for($m = 1; $m <= 12; $m++)
                            <th class="px-1 py-3 text-center text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase min-w-[90px]">{{ $monthNames[$m] }}</th>
                            @endfor
                            <th class="px-3 py-3 text-right text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase min-w-[110px]">Annual Total</th>
                            <th class="px-2 py-3 text-center text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase min-w-[70px]">Copy</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                        @foreach($expenseAccounts as $idx => $account)
                        @php
                            $rowIdx = 'exp_' . $account->id;
                            $existingMonths = $existingBudgets->get($account->id, collect())->keyBy('month');
                        @endphp
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50" x-ref="row_{{ $rowIdx }}">
                            <td class="px-4 py-2 sticky left-0 bg-white dark:bg-gray-800 z-10">
                                <div class="font-medium text-gray-800 dark:text-white text-sm">{{ $account->name }}</div>
                                <div class="text-xs text-gray-400 font-mono">{{ $account->code }}</div>
                                <input type="hidden" name="budgets[{{ $rowIdx }}][account_id]" value="{{ $account->id }}">
                            </td>
                            @for($m = 0; $m < 12; $m++)
                            @php $existing = $existingMonths->get($m + 1); @endphp
                            <td class="px-1 py-2">
                                <input type="number" step="0.01" min="0"
                                       name="budgets[{{ $rowIdx }}][months][{{ $m }}]"
                                       x-model.number="rows['{{ $rowIdx }}'][{{ $m }}]"
                                       class="w-full px-2 py-1.5 text-right border border-gray-200 dark:border-gray-600 rounded bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-primary-500 text-sm"
                                       placeholder="0">
                            </td>
                            @endfor
                            <td class="px-3 py-2 text-right font-semibold text-gray-800 dark:text-white text-sm">
                                <span x-text="formatNumber(rowTotal('{{ $rowIdx }}'))"></span>
                            </td>
                            <td class="px-2 py-2 text-center">
                                <button type="button" @click="copyMonthly('{{ $rowIdx }}')"
                                        class="px-2 py-1 text-xs bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-400 rounded hover:bg-gray-200 dark:hover:bg-gray-600 transition-colors"
                                        title="Copy first month value to all months">
                                    <i class="fas fa-copy"></i>
                                </button>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @endif

        {{-- Submit --}}
        <div class="flex items-center justify-end gap-3">
            <a href="{{ route('budgets.index', ['fiscal_year' => $fiscalYear]) }}"
               class="px-6 py-2.5 bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300 rounded-lg hover:bg-gray-200 dark:hover:bg-gray-600 transition-colors">
                Cancel
            </a>
            <button type="submit" :disabled="submitting"
                    class="px-6 py-2.5 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors disabled:opacity-50 inline-flex items-center">
                <i class="fas fa-save mr-2"></i>
                <span x-show="!submitting">Save Budget</span>
                <span x-show="submitting">Saving...</span>
            </button>
        </div>
    </form>
</div>

<script>
function budgetForm() {
    // Build initial row data from existing budgets
    const rows = {};

    @foreach($accounts as $account)
        @php
            $prefix = $account->type === 'revenue' ? 'rev_' : 'exp_';
            $rowIdx = $prefix . $account->id;
            $existingMonths = $existingBudgets->get($account->id, collect())->keyBy('month');
        @endphp
        rows['{{ $rowIdx }}'] = [
            @for($m = 0; $m < 12; $m++)
                {{ $existingMonths->get($m + 1)?->amount ?? 0 }},
            @endfor
        ];
    @endforeach

    return {
        rows: rows,
        submitting: false,

        rowTotal(key) {
            if (!this.rows[key]) return 0;
            return this.rows[key].reduce((sum, val) => sum + (parseFloat(val) || 0), 0);
        },

        copyMonthly(key) {
            if (!this.rows[key]) return;
            const firstVal = parseFloat(this.rows[key][0]) || 0;
            if (firstVal === 0) {
                const val = prompt('Enter the monthly budget amount to copy to all 12 months:');
                if (val === null) return;
                const num = parseFloat(val) || 0;
                for (let i = 0; i < 12; i++) {
                    this.rows[key][i] = num;
                }
            } else {
                for (let i = 1; i < 12; i++) {
                    this.rows[key][i] = firstVal;
                }
            }
        },

        formatNumber(num) {
            return new Intl.NumberFormat('en-NP', { minimumFractionDigits: 0, maximumFractionDigits: 2 }).format(num);
        },
    };
}
</script>
@endsection
