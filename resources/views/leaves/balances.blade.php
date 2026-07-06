@extends('layouts.app')

@section('title', 'Leave Balances')

@section('content')
<div class="space-y-6" x-data="{ showInitModal: false }">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-white">Leave Balances</h1>
            <p class="text-gray-500 dark:text-gray-400">Employee leave balance overview for fiscal year {{ $fiscalYear }}</p>
        </div>
        <div class="flex items-center space-x-3">
            <a href="{{ route('leaves.index') }}" class="px-4 py-2 border border-gray-200 dark:border-gray-600 text-gray-700 dark:text-gray-300 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                <i class="fas fa-arrow-left mr-2"></i> Leave Requests
            </a>
            <button @click="showInitModal = true" class="px-4 py-2 bg-primary-600 text-white rounded-lg hover:bg-primary-700 transition-colors shadow-sm">
                <i class="fas fa-sync-alt mr-2"></i> Initialize Balances
            </button>
        </div>
    </div>

    <!-- Fiscal Year Filter -->
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-4">
        <form action="{{ route('leaves.balances') }}" method="GET" class="flex flex-col sm:flex-row items-start sm:items-end gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-600 dark:text-gray-400 mb-1">Fiscal Year</label>
                <select name="fiscal_year" class="px-3 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white text-sm focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                    @foreach($fiscalYears as $fy)
                        <option value="{{ $fy }}" {{ $fiscalYear == $fy ? 'selected' : '' }}>{{ $fy }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-600 dark:text-gray-400 mb-1">Employee</label>
                <select name="employee_id" class="px-3 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white text-sm focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                    <option value="">All Employees</option>
                    @foreach($employees as $emp)
                        <option value="{{ $emp->id }}" {{ request('employee_id') == $emp->id ? 'selected' : '' }}>{{ $emp->name }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="px-4 py-2 bg-primary-600 text-white rounded-lg hover:bg-primary-700 transition-colors text-sm">
                <i class="fas fa-filter mr-1"></i> Filter
            </button>
        </form>
    </div>

    <!-- Balances Table Grouped by Employee -->
    @forelse($balances as $employeeId => $employeeBalances)
        @php $employee = $employeeBalances->first()->employee ?? null; @endphp
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden">
            <!-- Employee Header -->
            <div class="px-6 py-4 bg-gray-50 dark:bg-gray-700 border-b border-gray-100 dark:border-gray-600">
                <div class="flex items-center space-x-3">
                    <div class="w-10 h-10 bg-gradient-to-br from-primary-400 to-primary-600 rounded-full flex items-center justify-center text-white font-bold">
                        {{ strtoupper(substr($employee->name ?? '?', 0, 1)) }}
                    </div>
                    <div>
                        <p class="text-sm font-semibold text-gray-800 dark:text-white">{{ $employee->name ?? 'Unknown' }}</p>
                        <p class="text-xs text-gray-500 dark:text-gray-400">{{ $employee->employee_id ?? '' }} &middot; {{ $employee->department ?? '' }}</p>
                    </div>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="text-left text-sm text-gray-500 dark:text-gray-400 border-b border-gray-100 dark:border-gray-700">
                            <th class="px-6 py-3 font-medium">Leave Type</th>
                            <th class="px-6 py-3 font-medium text-center">Total Days</th>
                            <th class="px-6 py-3 font-medium text-center">Carried Forward</th>
                            <th class="px-6 py-3 font-medium text-center">Used</th>
                            <th class="px-6 py-3 font-medium text-center">Remaining</th>
                            <th class="px-6 py-3 font-medium text-center">Usage</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                        @foreach($employeeBalances as $bal)
                        @php
                            $remaining = $bal->total_days + $bal->carried_forward_days - $bal->used_days;
                            $totalAvailable = $bal->total_days + $bal->carried_forward_days;
                            $usagePercent = $totalAvailable > 0 ? round(($bal->used_days / $totalAvailable) * 100) : 0;
                        @endphp
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                            <td class="px-6 py-3 text-sm font-medium text-gray-800 dark:text-white">
                                {{ $bal->leaveType->name ?? 'N/A' }}
                            </td>
                            <td class="px-6 py-3 text-sm text-center text-gray-700 dark:text-gray-300">{{ number_format($bal->total_days, 1) }}</td>
                            <td class="px-6 py-3 text-sm text-center text-gray-700 dark:text-gray-300">
                                @if($bal->carried_forward_days > 0)
                                    <span class="text-blue-600 dark:text-blue-400">+{{ number_format($bal->carried_forward_days, 1) }}</span>
                                @else
                                    <span class="text-gray-400">0</span>
                                @endif
                            </td>
                            <td class="px-6 py-3 text-sm text-center text-gray-700 dark:text-gray-300">{{ number_format($bal->used_days, 1) }}</td>
                            <td class="px-6 py-3 text-sm text-center font-bold">
                                <span class="@if($remaining <= 0) text-red-600 dark:text-red-400 @elseif($remaining < 3) text-yellow-600 dark:text-yellow-400 @else text-green-600 dark:text-green-400 @endif">
                                    {{ number_format($remaining, 1) }}
                                </span>
                            </td>
                            <td class="px-6 py-3">
                                <div class="flex items-center space-x-2">
                                    <div class="flex-1 h-2 bg-gray-200 dark:bg-gray-600 rounded-full overflow-hidden">
                                        <div class="h-full rounded-full @if($usagePercent >= 90) bg-red-500 @elseif($usagePercent >= 70) bg-yellow-500 @else bg-green-500 @endif"
                                             style="width: {{ min($usagePercent, 100) }}%"></div>
                                    </div>
                                    <span class="text-xs text-gray-500 dark:text-gray-400 w-10 text-right">{{ $usagePercent }}%</span>
                                </div>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @empty
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-12 text-center">
            <i class="fas fa-inbox text-4xl text-gray-300 dark:text-gray-600 mb-3"></i>
            <p class="text-gray-500 dark:text-gray-400">No leave balances found for fiscal year {{ $fiscalYear }}</p>
            <p class="text-sm text-gray-400 dark:text-gray-500 mt-1">Click "Initialize Balances" to set up balances for active employees.</p>
        </div>
    @endforelse

    <!-- Initialize Balances Modal -->
    <div x-show="showInitModal" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center bg-black/50"
         @keydown.escape.window="showInitModal = false">
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-xl w-full max-w-md mx-4 p-6" @click.outside="showInitModal = false">
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">
                <i class="fas fa-sync-alt mr-2 text-primary-600"></i> Initialize Leave Balances
            </h3>
            <p class="text-sm text-gray-500 dark:text-gray-400 mb-4">
                This will create leave balance records for all active employees for the selected fiscal year. Existing balances will not be overwritten.
            </p>
            <form action="{{ route('leaves.initialize-balances') }}" method="POST">
                @csrf
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-600 dark:text-gray-400 mb-1">Fiscal Year</label>
                    <select name="fiscal_year" class="w-full px-3 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white text-sm focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                        @foreach($fiscalYears as $fy)
                            <option value="{{ $fy }}" {{ $fiscalYear == $fy ? 'selected' : '' }}>{{ $fy }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex justify-end space-x-3">
                    <button type="button" @click="showInitModal = false"
                            class="px-4 py-2 border border-gray-200 dark:border-gray-600 text-gray-700 dark:text-gray-300 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors text-sm">
                        Cancel
                    </button>
                    <button type="submit"
                            class="px-4 py-2 bg-primary-600 text-white rounded-lg hover:bg-primary-700 transition-colors text-sm">
                        <i class="fas fa-check mr-1"></i> Initialize
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
