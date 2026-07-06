@extends('layouts.app')

@section('title', 'My Attendance')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-white">My Attendance</h1>
            <p class="text-gray-500 dark:text-gray-400">{{ $employee->name }} — Attendance records</p>
        </div>
        <a href="{{ route('employee-portal.dashboard') }}" class="inline-flex items-center px-4 py-2 bg-gray-200 dark:bg-gray-600 text-gray-700 dark:text-gray-200 rounded-lg hover:bg-gray-300 dark:hover:bg-gray-500 transition-colors">
            <i class="fas fa-arrow-left mr-2"></i> Dashboard
        </a>
    </div>

    <!-- Month/Year Selector -->
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-4">
        <form method="GET" class="flex flex-wrap items-center gap-3">
            <select name="month" class="px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500">
                @for($m = 1; $m <= 12; $m++)
                <option value="{{ $m }}" {{ $month == $m ? 'selected' : '' }}>{{ date('F', mktime(0, 0, 0, $m, 1)) }}</option>
                @endfor
            </select>
            <select name="year" class="px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500">
                @for($y = now()->year; $y >= now()->year - 5; $y--)
                <option value="{{ $y }}" {{ $year == $y ? 'selected' : '' }}>{{ $y }}</option>
                @endfor
            </select>
            <button type="submit" class="px-4 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors">
                <i class="fas fa-search mr-1"></i> View
            </button>
        </form>
    </div>

    <!-- Summary Stats -->
    @php
        $present = $attendance->where('status', 'present')->count();
        $absent = $attendance->where('status', 'absent')->count();
        $late = $attendance->where('status', 'late')->count();
        $leave = $attendance->where('status', 'leave')->count();
        $holiday = $attendance->where('status', 'holiday')->count();
    @endphp
    <div class="grid grid-cols-2 sm:grid-cols-5 gap-3">
        <div class="bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-800 rounded-lg p-3 text-center">
            <div class="text-2xl font-bold text-green-600 dark:text-green-400">{{ $present }}</div>
            <div class="text-xs text-green-700 dark:text-green-500">Present</div>
        </div>
        <div class="bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 rounded-lg p-3 text-center">
            <div class="text-2xl font-bold text-red-600 dark:text-red-400">{{ $absent }}</div>
            <div class="text-xs text-red-700 dark:text-red-500">Absent</div>
        </div>
        <div class="bg-yellow-50 dark:bg-yellow-900/20 border border-yellow-200 dark:border-yellow-800 rounded-lg p-3 text-center">
            <div class="text-2xl font-bold text-yellow-600 dark:text-yellow-400">{{ $late }}</div>
            <div class="text-xs text-yellow-700 dark:text-yellow-500">Late</div>
        </div>
        <div class="bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-800 rounded-lg p-3 text-center">
            <div class="text-2xl font-bold text-blue-600 dark:text-blue-400">{{ $leave }}</div>
            <div class="text-xs text-blue-700 dark:text-blue-500">Leave</div>
        </div>
        <div class="bg-gray-50 dark:bg-gray-700 border border-gray-200 dark:border-gray-600 rounded-lg p-3 text-center">
            <div class="text-2xl font-bold text-gray-600 dark:text-gray-300">{{ $holiday }}</div>
            <div class="text-xs text-gray-500 dark:text-gray-400">Holiday</div>
        </div>
    </div>

    <!-- Attendance Table -->
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 dark:bg-gray-700">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Date</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Day</th>
                        <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Status</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Entry Time</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Exit Time</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Remarks</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    @forelse($attendance as $record)
                    @php
                        $statusColors = [
                            'present' => 'bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400',
                            'absent' => 'bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-400',
                            'late' => 'bg-yellow-100 dark:bg-yellow-900/30 text-yellow-700 dark:text-yellow-400',
                            'leave' => 'bg-blue-100 dark:bg-blue-900/30 text-blue-700 dark:text-blue-400',
                            'holiday' => 'bg-gray-100 dark:bg-gray-600 text-gray-700 dark:text-gray-300',
                        ];
                        $rowBg = [
                            'present' => '',
                            'absent' => 'bg-red-50/50 dark:bg-red-900/10',
                            'late' => 'bg-yellow-50/50 dark:bg-yellow-900/10',
                            'leave' => 'bg-blue-50/50 dark:bg-blue-900/10',
                            'holiday' => 'bg-gray-50/50 dark:bg-gray-800/50',
                        ];
                    @endphp
                    <tr class="{{ $rowBg[$record->status] ?? '' }}">
                        <td class="px-6 py-3 text-gray-800 dark:text-white font-medium">{{ display_date($record->date) }}</td>
                        <td class="px-6 py-3 text-gray-600 dark:text-gray-300">{{ $record->date->format('l') }}</td>
                        <td class="px-6 py-3 text-center">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {{ $statusColors[$record->status] ?? $statusColors['present'] }}">
                                {{ ucfirst($record->status) }}
                            </span>
                        </td>
                        <td class="px-6 py-3 text-gray-600 dark:text-gray-300">{{ $record->entryTime ? \Carbon\Carbon::parse($record->entryTime)->format('H:i') : '—' }}</td>
                        <td class="px-6 py-3 text-gray-600 dark:text-gray-300">{{ $record->exitTime ? \Carbon\Carbon::parse($record->exitTime)->format('H:i') : '—' }}</td>
                        <td class="px-6 py-3 text-gray-500 dark:text-gray-400">{{ $record->remarks ?? '—' }}</td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="px-6 py-12 text-center text-gray-500 dark:text-gray-400">
                            <i class="fas fa-calendar-times text-4xl mb-3 text-gray-300 dark:text-gray-600"></i>
                            <p>No attendance records found for this period.</p>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
