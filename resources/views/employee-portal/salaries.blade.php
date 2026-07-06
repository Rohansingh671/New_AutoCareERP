@extends('layouts.app')

@section('title', 'My Salaries')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-white">My Salaries</h1>
            <p class="text-gray-500 dark:text-gray-400">{{ $employee->name }} — Salary history</p>
        </div>
        <a href="{{ route('employee-portal.dashboard') }}" class="inline-flex items-center px-4 py-2 bg-gray-200 dark:bg-gray-600 text-gray-700 dark:text-gray-200 rounded-lg hover:bg-gray-300 dark:hover:bg-gray-500 transition-colors">
            <i class="fas fa-arrow-left mr-2"></i> Dashboard
        </a>
    </div>

    <!-- Salary Table -->
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 dark:bg-gray-700">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Month</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Year</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Basic Salary</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Allowances</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Deductions</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Net Salary</th>
                        <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Status</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Payment Date</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    @forelse($salaries as $salary)
                    @php
                        $statusColors = [
                            'paid' => 'bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400',
                            'pending' => 'bg-yellow-100 dark:bg-yellow-900/30 text-yellow-700 dark:text-yellow-400',
                            'processing' => 'bg-blue-100 dark:bg-blue-900/30 text-blue-700 dark:text-blue-400',
                        ];
                    @endphp
                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50 transition-colors">
                        <td class="px-6 py-4 text-gray-800 dark:text-white font-medium">{{ $salary->month_name }}</td>
                        <td class="px-6 py-4 text-gray-600 dark:text-gray-300">{{ $salary->year }}</td>
                        <td class="px-6 py-4 text-right text-gray-700 dark:text-gray-300">Rs. {{ number_format($salary->basic_salary, 2) }}</td>
                        <td class="px-6 py-4 text-right text-green-600 dark:text-green-400">
                            Rs. {{ number_format($salary->bonus, 2) }}
                        </td>
                        <td class="px-6 py-4 text-right text-red-600 dark:text-red-400">
                            Rs. {{ number_format($salary->total_deductions, 2) }}
                        </td>
                        <td class="px-6 py-4 text-right font-bold text-gray-800 dark:text-white">Rs. {{ number_format($salary->net_salary, 2) }}</td>
                        <td class="px-6 py-4 text-center">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {{ $statusColors[$salary->status] ?? $statusColors['pending'] }}">
                                {{ ucfirst($salary->status ?? 'pending') }}
                            </span>
                        </td>
                        <td class="px-6 py-4 text-gray-600 dark:text-gray-300">
                            {{ $salary->payment_date ? display_date($salary->payment_date) : '—' }}
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="px-6 py-12 text-center text-gray-500 dark:text-gray-400">
                            <i class="fas fa-money-bill-wave text-4xl mb-3 text-gray-300 dark:text-gray-600"></i>
                            <p>No salary records found.</p>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($salaries->hasPages())
        <div class="px-6 py-4 border-t border-gray-100 dark:border-gray-700">
            {{ $salaries->links() }}
        </div>
        @endif
    </div>
</div>
@endsection
