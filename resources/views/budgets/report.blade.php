@extends('layouts.app')

@section('title', 'Budget vs Actual Report')

@section('content')
<div class="space-y-6">
    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-white">
                <i class="fas fa-chart-bar text-indigo-500 mr-2"></i> Budget vs Actual Report
            </h1>
            <p class="text-gray-500 dark:text-gray-400">Fiscal Year {{ $fiscalYear }}</p>
        </div>
        <div class="flex items-center gap-3">
            <form method="GET" action="{{ route('budgets.report') }}" class="flex items-center gap-2">
                <select name="fiscal_year" onchange="this.form.submit()"
                        class="px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 text-sm">
                    @foreach($availableFiscalYears as $fy)
                        <option value="{{ $fy }}" {{ $fy == $fiscalYear ? 'selected' : '' }}>FY {{ $fy }}</option>
                    @endforeach
                </select>
            </form>
            <a href="{{ route('budgets.index', ['fiscal_year' => $fiscalYear]) }}"
               class="inline-flex items-center px-4 py-2 bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300 rounded-lg hover:bg-gray-200 dark:hover:bg-gray-600 transition-colors">
                <i class="fas fa-arrow-left mr-2"></i> Back to Budget
            </a>
        </div>
    </div>

    {{-- Revenue Section --}}
    @if(count($revenueReport) > 0)
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100 dark:border-gray-700 bg-green-50 dark:bg-green-900/20">
            <h2 class="text-lg font-semibold text-gray-800 dark:text-white">
                <i class="fas fa-arrow-trend-up text-green-500 mr-2"></i> Revenue
            </h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 dark:bg-gray-700">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">Account</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">Code</th>
                        <th class="px-4 py-3 text-right text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">Budget</th>
                        <th class="px-4 py-3 text-right text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">Actual</th>
                        <th class="px-4 py-3 text-right text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">Variance</th>
                        <th class="px-4 py-3 text-right text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">% Used</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase min-w-[180px]">Progress</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    @foreach($revenueReport as $row)
                    @php
                        $pct = min($row['percent_used'], 150);
                        $barColor = $row['variance'] >= 0 ? 'bg-green-500' : 'bg-red-500';
                    @endphp
                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                        <td class="px-6 py-3 font-medium text-gray-800 dark:text-white">{{ $row['account']->name }}</td>
                        <td class="px-4 py-3 text-gray-500 dark:text-gray-400 font-mono text-xs">{{ $row['account']->code }}</td>
                        <td class="px-4 py-3 text-right text-gray-800 dark:text-white">{{ number_format($row['budget'], 2) }}</td>
                        <td class="px-4 py-3 text-right text-gray-800 dark:text-white">{{ number_format($row['actual'], 2) }}</td>
                        <td class="px-4 py-3 text-right font-semibold {{ $row['variance'] >= 0 ? 'text-green-600 dark:text-green-400' : 'text-red-600 dark:text-red-400' }}">
                            {{ $row['variance'] >= 0 ? '' : '-' }}{{ number_format(abs($row['variance']), 2) }}
                        </td>
                        <td class="px-4 py-3 text-right text-gray-800 dark:text-white">{{ number_format($row['percent_used'], 1) }}%</td>
                        <td class="px-6 py-3">
                            <div class="w-full bg-gray-200 dark:bg-gray-600 rounded-full h-3 overflow-hidden">
                                <div class="{{ $barColor }} h-3 rounded-full transition-all duration-500"
                                     style="width: {{ min($pct, 100) }}%"></div>
                            </div>
                        </td>
                    </tr>
                    @endforeach
                    {{-- Revenue total --}}
                    @php
                        $revVariance = $totalRevenueBudget - $totalRevenueActual;
                        $revPct = $totalRevenueBudget > 0 ? ($totalRevenueActual / $totalRevenueBudget) * 100 : 0;
                    @endphp
                    <tr class="bg-green-50 dark:bg-green-900/20 font-bold">
                        <td class="px-6 py-3 text-gray-800 dark:text-white" colspan="2">Total Revenue</td>
                        <td class="px-4 py-3 text-right text-gray-800 dark:text-white">{{ number_format($totalRevenueBudget, 2) }}</td>
                        <td class="px-4 py-3 text-right text-gray-800 dark:text-white">{{ number_format($totalRevenueActual, 2) }}</td>
                        <td class="px-4 py-3 text-right {{ $revVariance >= 0 ? 'text-green-600 dark:text-green-400' : 'text-red-600 dark:text-red-400' }}">
                            {{ $revVariance >= 0 ? '' : '-' }}{{ number_format(abs($revVariance), 2) }}
                        </td>
                        <td class="px-4 py-3 text-right text-gray-800 dark:text-white">{{ number_format($revPct, 1) }}%</td>
                        <td class="px-6 py-3">
                            <div class="w-full bg-gray-200 dark:bg-gray-600 rounded-full h-3 overflow-hidden">
                                <div class="{{ $revVariance >= 0 ? 'bg-green-500' : 'bg-red-500' }} h-3 rounded-full transition-all duration-500"
                                     style="width: {{ min($revPct, 100) }}%"></div>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
    @endif

    {{-- Expense Section --}}
    @if(count($expenseReport) > 0)
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100 dark:border-gray-700 bg-red-50 dark:bg-red-900/20">
            <h2 class="text-lg font-semibold text-gray-800 dark:text-white">
                <i class="fas fa-arrow-trend-down text-red-500 mr-2"></i> Expenses
            </h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 dark:bg-gray-700">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">Account</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">Code</th>
                        <th class="px-4 py-3 text-right text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">Budget</th>
                        <th class="px-4 py-3 text-right text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">Actual</th>
                        <th class="px-4 py-3 text-right text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">Variance</th>
                        <th class="px-4 py-3 text-right text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">% Used</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase min-w-[180px]">Progress</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    @foreach($expenseReport as $row)
                    @php
                        $pct = min($row['percent_used'], 150);
                        $barColor = $row['variance'] >= 0 ? 'bg-green-500' : 'bg-red-500';
                    @endphp
                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                        <td class="px-6 py-3 font-medium text-gray-800 dark:text-white">{{ $row['account']->name }}</td>
                        <td class="px-4 py-3 text-gray-500 dark:text-gray-400 font-mono text-xs">{{ $row['account']->code }}</td>
                        <td class="px-4 py-3 text-right text-gray-800 dark:text-white">{{ number_format($row['budget'], 2) }}</td>
                        <td class="px-4 py-3 text-right text-gray-800 dark:text-white">{{ number_format($row['actual'], 2) }}</td>
                        <td class="px-4 py-3 text-right font-semibold {{ $row['variance'] >= 0 ? 'text-green-600 dark:text-green-400' : 'text-red-600 dark:text-red-400' }}">
                            {{ $row['variance'] >= 0 ? '' : '-' }}{{ number_format(abs($row['variance']), 2) }}
                        </td>
                        <td class="px-4 py-3 text-right text-gray-800 dark:text-white">{{ number_format($row['percent_used'], 1) }}%</td>
                        <td class="px-6 py-3">
                            <div class="w-full bg-gray-200 dark:bg-gray-600 rounded-full h-3 overflow-hidden">
                                <div class="{{ $barColor }} h-3 rounded-full transition-all duration-500"
                                     style="width: {{ min($pct, 100) }}%"></div>
                            </div>
                        </td>
                    </tr>
                    @endforeach
                    {{-- Expense total --}}
                    @php
                        $expVariance = $totalExpenseBudget - $totalExpenseActual;
                        $expPct = $totalExpenseBudget > 0 ? ($totalExpenseActual / $totalExpenseBudget) * 100 : 0;
                    @endphp
                    <tr class="bg-red-50 dark:bg-red-900/20 font-bold">
                        <td class="px-6 py-3 text-gray-800 dark:text-white" colspan="2">Total Expenses</td>
                        <td class="px-4 py-3 text-right text-gray-800 dark:text-white">{{ number_format($totalExpenseBudget, 2) }}</td>
                        <td class="px-4 py-3 text-right text-gray-800 dark:text-white">{{ number_format($totalExpenseActual, 2) }}</td>
                        <td class="px-4 py-3 text-right {{ $expVariance >= 0 ? 'text-green-600 dark:text-green-400' : 'text-red-600 dark:text-red-400' }}">
                            {{ $expVariance >= 0 ? '' : '-' }}{{ number_format(abs($expVariance), 2) }}
                        </td>
                        <td class="px-4 py-3 text-right text-gray-800 dark:text-white">{{ number_format($expPct, 1) }}%</td>
                        <td class="px-6 py-3">
                            <div class="w-full bg-gray-200 dark:bg-gray-600 rounded-full h-3 overflow-hidden">
                                <div class="{{ $expVariance >= 0 ? 'bg-green-500' : 'bg-red-500' }} h-3 rounded-full transition-all duration-500"
                                     style="width: {{ min($expPct, 100) }}%"></div>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
    @endif

    {{-- Grand Summary --}}
    @php
        $netBudget = $totalRevenueBudget - $totalExpenseBudget;
        $netActual = $totalRevenueActual - $totalExpenseActual;
        $netVariance = $netBudget - $netActual;
    @endphp
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100 dark:border-gray-700 bg-blue-50 dark:bg-blue-900/20">
            <h2 class="text-lg font-semibold text-gray-800 dark:text-white">
                <i class="fas fa-scale-balanced text-blue-500 mr-2"></i> Grand Summary
            </h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 dark:bg-gray-700">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">Category</th>
                        <th class="px-6 py-3 text-right text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">Budget</th>
                        <th class="px-6 py-3 text-right text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">Actual</th>
                        <th class="px-6 py-3 text-right text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">Variance</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                        <td class="px-6 py-4 font-medium text-gray-800 dark:text-white">
                            <i class="fas fa-arrow-trend-up text-green-500 mr-2"></i> Total Revenue
                        </td>
                        <td class="px-6 py-4 text-right text-gray-800 dark:text-white">{{ number_format($totalRevenueBudget, 2) }}</td>
                        <td class="px-6 py-4 text-right text-gray-800 dark:text-white">{{ number_format($totalRevenueActual, 2) }}</td>
                        <td class="px-6 py-4 text-right font-semibold {{ ($totalRevenueBudget - $totalRevenueActual) >= 0 ? 'text-green-600 dark:text-green-400' : 'text-red-600 dark:text-red-400' }}">
                            {{ number_format($totalRevenueBudget - $totalRevenueActual, 2) }}
                        </td>
                    </tr>
                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                        <td class="px-6 py-4 font-medium text-gray-800 dark:text-white">
                            <i class="fas fa-arrow-trend-down text-red-500 mr-2"></i> Total Expenses
                        </td>
                        <td class="px-6 py-4 text-right text-gray-800 dark:text-white">{{ number_format($totalExpenseBudget, 2) }}</td>
                        <td class="px-6 py-4 text-right text-gray-800 dark:text-white">{{ number_format($totalExpenseActual, 2) }}</td>
                        <td class="px-6 py-4 text-right font-semibold {{ ($totalExpenseBudget - $totalExpenseActual) >= 0 ? 'text-green-600 dark:text-green-400' : 'text-red-600 dark:text-red-400' }}">
                            {{ number_format($totalExpenseBudget - $totalExpenseActual, 2) }}
                        </td>
                    </tr>
                    <tr class="bg-blue-50 dark:bg-blue-900/20 font-bold text-base">
                        <td class="px-6 py-4 text-gray-800 dark:text-white">
                            <i class="fas fa-scale-balanced text-blue-500 mr-2"></i> Net (Revenue - Expenses)
                        </td>
                        <td class="px-6 py-4 text-right {{ $netBudget >= 0 ? 'text-green-700 dark:text-green-400' : 'text-red-700 dark:text-red-400' }}">
                            {{ number_format($netBudget, 2) }}
                        </td>
                        <td class="px-6 py-4 text-right {{ $netActual >= 0 ? 'text-green-700 dark:text-green-400' : 'text-red-700 dark:text-red-400' }}">
                            {{ number_format($netActual, 2) }}
                        </td>
                        <td class="px-6 py-4 text-right {{ $netVariance >= 0 ? 'text-green-700 dark:text-green-400' : 'text-red-700 dark:text-red-400' }}">
                            {{ number_format($netVariance, 2) }}
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
