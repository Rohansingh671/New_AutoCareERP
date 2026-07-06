@extends('layouts.app')

@section('title', 'Apply Leave')

@section('content')
<div class="space-y-6" x-data="leaveForm()">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-white">Apply Leave</h1>
            <p class="text-gray-500 dark:text-gray-400">Submit a new leave request</p>
        </div>
        <a href="{{ route('leaves.index') }}" class="inline-flex items-center px-4 py-2 border border-gray-200 dark:border-gray-600 text-gray-700 dark:text-gray-300 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
            <i class="fas fa-arrow-left mr-2"></i> Back to Leave List
        </a>
    </div>

    <!-- Form -->
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6">
        <form action="{{ route('leaves.store') }}" method="POST">
            @csrf

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Employee Select -->
                <div>
                    <label class="block text-sm font-medium text-gray-600 dark:text-gray-400 mb-1">Employee <span class="text-red-500">*</span></label>
                    <select name="employee_id" x-model="selectedEmployee" @change="updateBalances()"
                            class="w-full px-3 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white text-sm focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                            required>
                        <option value="">Select Employee</option>
                        @foreach($employees as $emp)
                            <option value="{{ $emp->id }}" {{ old('employee_id') == $emp->id ? 'selected' : '' }}>{{ $emp->name }} ({{ $emp->employee_id }})</option>
                        @endforeach
                    </select>
                    @error('employee_id') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <!-- Leave Type Select -->
                <div>
                    <label class="block text-sm font-medium text-gray-600 dark:text-gray-400 mb-1">Leave Type <span class="text-red-500">*</span></label>
                    <select name="leave_type_id" x-model="selectedLeaveType" @change="updateBalances()"
                            class="w-full px-3 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white text-sm focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                            required>
                        <option value="">Select Leave Type</option>
                        @foreach($leaveTypes as $lt)
                            <option value="{{ $lt->id }}" {{ old('leave_type_id') == $lt->id ? 'selected' : '' }}>{{ $lt->name }} ({{ $lt->days_per_year }} days/year)</option>
                        @endforeach
                    </select>
                    @error('leave_type_id') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <!-- Start Date -->
                <div>
                    <label class="block text-sm font-medium text-gray-600 dark:text-gray-400 mb-1">Start Date <span class="text-red-500">*</span></label>
                    <x-date-input name="start_date" x-model="startDate" @change="calculateDays()" required />
                    @error('start_date') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <!-- End Date -->
                <div>
                    <label class="block text-sm font-medium text-gray-600 dark:text-gray-400 mb-1">End Date <span class="text-red-500">*</span></label>
                    <x-date-input name="end_date" x-model="endDate" @change="calculateDays()" required />
                    @error('end_date') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <!-- Days Count (Auto-calculated) -->
                <div>
                    <label class="block text-sm font-medium text-gray-600 dark:text-gray-400 mb-1">Working Days</label>
                    <div class="w-full px-3 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-gray-50 dark:bg-gray-700/50 text-gray-800 dark:text-white text-sm">
                        <span x-text="calculatedDays > 0 ? calculatedDays + ' day(s)' : 'Select dates to calculate'" class="font-medium"></span>
                    </div>
                    <p class="text-xs text-gray-400 dark:text-gray-500 mt-1">Excludes Saturdays and holidays</p>
                </div>

                <!-- Balance Info -->
                <div>
                    <label class="block text-sm font-medium text-gray-600 dark:text-gray-400 mb-1">Remaining Balance</label>
                    <div class="w-full px-3 py-2 border border-gray-200 dark:border-gray-600 rounded-lg text-sm"
                         :class="remainingBalance !== null ? (remainingBalance <= 0 ? 'bg-red-50 dark:bg-red-900/20 text-red-700 dark:text-red-400' : (remainingBalance < 3 ? 'bg-yellow-50 dark:bg-yellow-900/20 text-yellow-700 dark:text-yellow-400' : 'bg-green-50 dark:bg-green-900/20 text-green-700 dark:text-green-400')) : 'bg-gray-50 dark:bg-gray-700/50 text-gray-600 dark:text-gray-400'">
                        <span x-text="remainingBalance !== null ? remainingBalance + ' day(s) remaining' : 'Select employee & leave type'" class="font-medium"></span>
                    </div>
                </div>
            </div>

            <!-- Reason -->
            <div class="mt-6">
                <label class="block text-sm font-medium text-gray-600 dark:text-gray-400 mb-1">Reason <span class="text-red-500">*</span></label>
                <textarea name="reason" rows="4" required
                          class="w-full px-3 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white text-sm focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                          placeholder="Enter reason for leave...">{{ old('reason') }}</textarea>
                @error('reason') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
            </div>

            <!-- Employee Balance Summary -->
            <div x-show="selectedEmployee && employeeBalances.length > 0" x-cloak class="mt-6">
                <h3 class="text-sm font-medium text-gray-600 dark:text-gray-400 mb-3">Employee Leave Balances</h3>
                <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-5 gap-3">
                    <template x-for="bal in employeeBalances" :key="bal.leave_type_id">
                        <div class="bg-gray-50 dark:bg-gray-700/50 rounded-lg p-3 border border-gray-100 dark:border-gray-600">
                            <p class="text-xs text-gray-500 dark:text-gray-400" x-text="bal.leave_type_name"></p>
                            <p class="text-lg font-bold" :class="bal.remaining <= 0 ? 'text-red-600' : (bal.remaining < 3 ? 'text-yellow-600' : 'text-green-600')" x-text="bal.remaining"></p>
                            <p class="text-xs text-gray-400 dark:text-gray-500">of <span x-text="bal.total"></span> days</p>
                        </div>
                    </template>
                </div>
            </div>

            <!-- Submit -->
            <div class="mt-6 flex justify-end space-x-3">
                <a href="{{ route('leaves.index') }}" class="px-6 py-2.5 border border-gray-200 dark:border-gray-600 text-gray-700 dark:text-gray-300 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors text-sm">
                    Cancel
                </a>
                <button type="submit" class="px-6 py-2.5 bg-primary-600 text-white rounded-lg hover:bg-primary-700 transition-colors shadow-sm text-sm"
                        :disabled="calculatedDays <= 0"
                        :class="calculatedDays <= 0 ? 'opacity-50 cursor-not-allowed' : ''">
                    <i class="fas fa-paper-plane mr-2"></i> Submit Leave Request
                </button>
            </div>
        </form>
    </div>
</div>

@php
    $balancesJson = $balances->map(function($group, $employeeId) {
        return $group->map(function($b) {
            return [
                'employee_id' => $b->employee_id,
                'leave_type_id' => $b->leave_type_id,
                'leave_type_name' => $b->leaveType->name ?? '',
                'total' => round($b->total_days + $b->carried_forward_days, 1),
                'used' => round($b->used_days, 1),
                'remaining' => round($b->total_days + $b->carried_forward_days - $b->used_days, 1),
            ];
        });
    });
@endphp
<script>
function leaveForm() {
    // Prepare balances data from server
    const allBalances = @json($balancesJson);

    const holidays = @json($holidays);

    return {
        selectedEmployee: '{{ old("employee_id", "") }}',
        selectedLeaveType: '{{ old("leave_type_id", "") }}',
        startDate: '{{ old("start_date", "") }}',
        endDate: '{{ old("end_date", "") }}',
        calculatedDays: 0,
        remainingBalance: null,
        employeeBalances: [],

        init() {
            this.updateBalances();
            this.calculateDays();
        },

        updateBalances() {
            this.employeeBalances = [];
            this.remainingBalance = null;

            if (this.selectedEmployee && allBalances[this.selectedEmployee]) {
                this.employeeBalances = allBalances[this.selectedEmployee];

                if (this.selectedLeaveType) {
                    const bal = this.employeeBalances.find(b => b.leave_type_id == this.selectedLeaveType);
                    this.remainingBalance = bal ? bal.remaining : null;
                }
            }
        },

        calculateDays() {
            if (!this.startDate || !this.endDate) {
                this.calculatedDays = 0;
                return;
            }

            const start = new Date(this.startDate);
            const end = new Date(this.endDate);

            if (end < start) {
                this.calculatedDays = 0;
                return;
            }

            let days = 0;
            let current = new Date(start);

            while (current <= end) {
                const day = current.getDay();
                const dateStr = current.toISOString().split('T')[0];
                // Saturday = 6 (Nepal weekly holiday)
                if (day !== 6 && !holidays.includes(dateStr)) {
                    days++;
                }
                current.setDate(current.getDate() + 1);
            }

            this.calculatedDays = days;
        }
    }
}
</script>
@endsection
