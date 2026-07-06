@extends('layouts.app')

@section('title', 'Budget Management')

@section('content')
<div class="space-y-6" x-data="budgetIndex()">
    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-white">Budget Management</h1>
            <p class="text-gray-500 dark:text-gray-400">Budget overview for fiscal year {{ $fiscalYear }}</p>
        </div>
        <div class="flex items-center gap-3">
            <form method="GET" action="{{ route('budgets.index') }}" class="flex items-center gap-2">
                <select name="fiscal_year" onchange="this.form.submit()"
                        class="px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 text-sm">
                    @foreach($availableFiscalYears as $fy)
                        <option value="{{ $fy }}" {{ $fy == $fiscalYear ? 'selected' : '' }}>FY {{ $fy }}</option>
                    @endforeach
                </select>
            </form>
            <a href="{{ route('budgets.create', ['fiscal_year' => $fiscalYear]) }}"
               class="inline-flex items-center px-4 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors">
                <i class="fas fa-edit mr-2"></i> Create / Edit Budget
            </a>
            <a href="{{ route('budgets.report', ['fiscal_year' => $fiscalYear]) }}"
               class="inline-flex items-center px-4 py-2 bg-indigo-500 text-white rounded-lg hover:bg-indigo-600 transition-colors">
                <i class="fas fa-chart-bar mr-2"></i> Budget vs Actual Report
            </a>
        </div>
    </div>

    @if(session('success'))
    <div class="bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-800 text-green-700 dark:text-green-400 px-4 py-3 rounded-lg">
        {{ session('success') }}
    </div>
    @endif

    {{-- Summary Cards --}}
    @php
        $totalRevenueBudget = 0;
        $totalExpenseBudget = 0;
        foreach ($accounts as $account) {
            $accountBudgets = $budgets->get($account->id, collect());
            $total = $accountBudgets->sum('amount');
            if ($account->type === 'revenue') $totalRevenueBudget += $total;
            else $totalExpenseBudget += $total;
        }
        $netBudget = $totalRevenueBudget - $totalExpenseBudget;
    @endphp
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-5">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Total Revenue Budget</p>
                    <p class="text-2xl font-bold text-green-600 dark:text-green-400 mt-1">Rs. {{ number_format($totalRevenueBudget, 2) }}</p>
                </div>
                <div class="w-12 h-12 bg-green-100 dark:bg-green-900/30 rounded-xl flex items-center justify-center">
                    <i class="fas fa-arrow-trend-up text-green-600 dark:text-green-400 text-xl"></i>
                </div>
            </div>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-5">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Total Expense Budget</p>
                    <p class="text-2xl font-bold text-red-600 dark:text-red-400 mt-1">Rs. {{ number_format($totalExpenseBudget, 2) }}</p>
                </div>
                <div class="w-12 h-12 bg-red-100 dark:bg-red-900/30 rounded-xl flex items-center justify-center">
                    <i class="fas fa-arrow-trend-down text-red-600 dark:text-red-400 text-xl"></i>
                </div>
            </div>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-5">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Net Budget</p>
                    <p class="text-2xl font-bold {{ $netBudget >= 0 ? 'text-blue-600 dark:text-blue-400' : 'text-red-600 dark:text-red-400' }} mt-1">
                        Rs. {{ number_format($netBudget, 2) }}
                    </p>
                </div>
                <div class="w-12 h-12 bg-blue-100 dark:bg-blue-900/30 rounded-xl flex items-center justify-center">
                    <i class="fas fa-scale-balanced text-blue-600 dark:text-blue-400 text-xl"></i>
                </div>
            </div>
        </div>
    </div>

    {{-- Revenue Accounts Section --}}
    @php $revenueAccounts = $accounts->where('type', 'revenue'); @endphp
    @if($revenueAccounts->count())
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100 dark:border-gray-700 cursor-pointer flex items-center justify-between"
             @click="showRevenue = !showRevenue">
            <h2 class="text-lg font-semibold text-gray-800 dark:text-white">
                <i class="fas fa-arrow-trend-up text-green-500 mr-2"></i> Revenue Accounts
            </h2>
            <i :class="showRevenue ? 'fas fa-chevron-up' : 'fas fa-chevron-down'" class="text-gray-400"></i>
        </div>
        <div x-show="showRevenue" x-collapse>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 dark:bg-gray-700">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase sticky left-0 bg-gray-50 dark:bg-gray-700 z-10 min-w-[200px]">Account</th>
                            <th class="px-2 py-3 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase min-w-[60px]">Code</th>
                            @for($m = 1; $m <= 12; $m++)
                            <th class="px-2 py-3 text-right text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase min-w-[100px]">{{ $monthNames[$m] }}</th>
                            @endfor
                            <th class="px-4 py-3 text-right text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase min-w-[120px]">Annual Total</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                        @foreach($revenueAccounts as $account)
                        @php
                            $accountBudgets = $budgets->get($account->id, collect())->keyBy('month');
                            $annualBudget = $budgets->get($account->id, collect())->sum('amount');
                            $annualActual = array_sum($actuals[$account->id] ?? []);
                        @endphp
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                            <td class="px-4 py-3 font-medium text-gray-800 dark:text-white sticky left-0 bg-white dark:bg-gray-800">{{ $account->name }}</td>
                            <td class="px-2 py-3 text-gray-500 dark:text-gray-400 font-mono text-xs">{{ $account->code }}</td>
                            @for($m = 1; $m <= 12; $m++)
                            @php
                                $budgetAmt = $accountBudgets->get($m)?->amount ?? 0;
                                $actualAmt = $actuals[$account->id][$m] ?? 0;
                                $diff = $budgetAmt - abs($actualAmt);
                            @endphp
                            <td class="px-2 py-3 text-right">
                                <div class="text-gray-800 dark:text-white">{{ $budgetAmt > 0 ? number_format($budgetAmt, 0) : '-' }}</div>
                                @if(abs($actualAmt) > 0.01)
                                <div class="text-xs {{ $diff >= 0 ? 'text-green-600 dark:text-green-400' : 'text-red-600 dark:text-red-400' }}">
                                    {{ number_format(abs($actualAmt), 0) }}
                                </div>
                                @endif
                            </td>
                            @endfor
                            <td class="px-4 py-3 text-right font-semibold">
                                <div class="text-gray-800 dark:text-white">{{ number_format($annualBudget, 0) }}</div>
                                @if(abs($annualActual) > 0.01)
                                <div class="text-xs {{ ($annualBudget - abs($annualActual)) >= 0 ? 'text-green-600 dark:text-green-400' : 'text-red-600 dark:text-red-400' }}">
                                    {{ number_format(abs($annualActual), 0) }}
                                </div>
                                @endif
                            </td>
                        </tr>
                        @endforeach
                        {{-- Revenue totals row --}}
                        @php
                            $revTotalBudgets = [];
                            $revTotalActuals = [];
                            for ($m = 1; $m <= 12; $m++) {
                                $revTotalBudgets[$m] = 0;
                                $revTotalActuals[$m] = 0;
                                foreach ($revenueAccounts as $acc) {
                                    $revTotalBudgets[$m] += $budgets->get($acc->id, collect())->where('month', $m)->sum('amount');
                                    $revTotalActuals[$m] += abs($actuals[$acc->id][$m] ?? 0);
                                }
                            }
                        @endphp
                        <tr class="bg-green-50 dark:bg-green-900/20 font-bold">
                            <td class="px-4 py-3 text-gray-800 dark:text-white sticky left-0 bg-green-50 dark:bg-green-900/20" colspan="2">Total Revenue</td>
                            @for($m = 1; $m <= 12; $m++)
                            <td class="px-2 py-3 text-right text-gray-800 dark:text-white">
                                <div>{{ number_format($revTotalBudgets[$m], 0) }}</div>
                                @if($revTotalActuals[$m] > 0.01)
                                <div class="text-xs font-normal {{ ($revTotalBudgets[$m] - $revTotalActuals[$m]) >= 0 ? 'text-green-600 dark:text-green-400' : 'text-red-600 dark:text-red-400' }}">
                                    {{ number_format($revTotalActuals[$m], 0) }}
                                </div>
                                @endif
                            </td>
                            @endfor
                            <td class="px-4 py-3 text-right text-gray-800 dark:text-white">
                                <div>{{ number_format($totalRevenueBudget, 0) }}</div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    @endif

    {{-- Expense Accounts Section --}}
    @php $expenseAccounts = $accounts->where('type', 'expense'); @endphp
    @if($expenseAccounts->count())
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100 dark:border-gray-700 cursor-pointer flex items-center justify-between"
             @click="showExpense = !showExpense">
            <h2 class="text-lg font-semibold text-gray-800 dark:text-white">
                <i class="fas fa-arrow-trend-down text-red-500 mr-2"></i> Expense Accounts
            </h2>
            <i :class="showExpense ? 'fas fa-chevron-up' : 'fas fa-chevron-down'" class="text-gray-400"></i>
        </div>
        <div x-show="showExpense" x-collapse>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 dark:bg-gray-700">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase sticky left-0 bg-gray-50 dark:bg-gray-700 z-10 min-w-[200px]">Account</th>
                            <th class="px-2 py-3 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase min-w-[60px]">Code</th>
                            @for($m = 1; $m <= 12; $m++)
                            <th class="px-2 py-3 text-right text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase min-w-[100px]">{{ $monthNames[$m] }}</th>
                            @endfor
                            <th class="px-4 py-3 text-right text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase min-w-[120px]">Annual Total</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                        @foreach($expenseAccounts as $account)
                        @php
                            $accountBudgets = $budgets->get($account->id, collect())->keyBy('month');
                            $annualBudget = $budgets->get($account->id, collect())->sum('amount');
                            $annualActual = array_sum(array_map('abs', $actuals[$account->id] ?? []));
                        @endphp
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                            <td class="px-4 py-3 font-medium text-gray-800 dark:text-white sticky left-0 bg-white dark:bg-gray-800">{{ $account->name }}</td>
                            <td class="px-2 py-3 text-gray-500 dark:text-gray-400 font-mono text-xs">{{ $account->code }}</td>
                            @for($m = 1; $m <= 12; $m++)
                            @php
                                $budgetAmt = $accountBudgets->get($m)?->amount ?? 0;
                                $actualAmt = $actuals[$account->id][$m] ?? 0;
                                $overBudget = abs($actualAmt) > $budgetAmt && $budgetAmt > 0;
                            @endphp
                            <td class="px-2 py-3 text-right">
                                <div class="text-gray-800 dark:text-white">{{ $budgetAmt > 0 ? number_format($budgetAmt, 0) : '-' }}</div>
                                @if(abs($actualAmt) > 0.01)
                                <div class="text-xs {{ $overBudget ? 'text-red-600 dark:text-red-400' : 'text-green-600 dark:text-green-400' }}">
                                    {{ number_format(abs($actualAmt), 0) }}
                                </div>
                                @endif
                            </td>
                            @endfor
                            <td class="px-4 py-3 text-right font-semibold">
                                <div class="text-gray-800 dark:text-white">{{ number_format($annualBudget, 0) }}</div>
                                @if($annualActual > 0.01)
                                <div class="text-xs {{ $annualActual > $annualBudget && $annualBudget > 0 ? 'text-red-600 dark:text-red-400' : 'text-green-600 dark:text-green-400' }}">
                                    {{ number_format($annualActual, 0) }}
                                </div>
                                @endif
                            </td>
                        </tr>
                        @endforeach
                        {{-- Expense totals row --}}
                        @php
                            $expTotalBudgets = [];
                            $expTotalActuals = [];
                            for ($m = 1; $m <= 12; $m++) {
                                $expTotalBudgets[$m] = 0;
                                $expTotalActuals[$m] = 0;
                                foreach ($expenseAccounts as $acc) {
                                    $expTotalBudgets[$m] += $budgets->get($acc->id, collect())->where('month', $m)->sum('amount');
                                    $expTotalActuals[$m] += abs($actuals[$acc->id][$m] ?? 0);
                                }
                            }
                        @endphp
                        <tr class="bg-red-50 dark:bg-red-900/20 font-bold">
                            <td class="px-4 py-3 text-gray-800 dark:text-white sticky left-0 bg-red-50 dark:bg-red-900/20" colspan="2">Total Expenses</td>
                            @for($m = 1; $m <= 12; $m++)
                            <td class="px-2 py-3 text-right text-gray-800 dark:text-white">
                                <div>{{ number_format($expTotalBudgets[$m], 0) }}</div>
                                @if($expTotalActuals[$m] > 0.01)
                                <div class="text-xs font-normal {{ $expTotalActuals[$m] > $expTotalBudgets[$m] && $expTotalBudgets[$m] > 0 ? 'text-red-600 dark:text-red-400' : 'text-green-600 dark:text-green-400' }}">
                                    {{ number_format($expTotalActuals[$m], 0) }}
                                </div>
                                @endif
                            </td>
                            @endfor
                            <td class="px-4 py-3 text-right text-gray-800 dark:text-white">
                                <div>{{ number_format($totalExpenseBudget, 0) }}</div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    @endif

    {{-- Legend --}}
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-4">
        <div class="flex items-center gap-6 text-sm text-gray-600 dark:text-gray-400">
            <span><strong>Top number:</strong> Budget amount</span>
            <span class="text-green-600 dark:text-green-400"><i class="fas fa-circle text-xs mr-1"></i> Actual (within budget)</span>
            <span class="text-red-600 dark:text-red-400"><i class="fas fa-circle text-xs mr-1"></i> Actual (over budget)</span>
        </div>
    </div>
</div>

<script>
function budgetIndex() {
    return {
        showRevenue: true,
        showExpense: true,
    };
}
</script>
@endsection
