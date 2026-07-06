@extends('layouts.app')

@section('title', "Today's Attendance")

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-white">Today's Attendance</h1>
            <p class="text-gray-500 dark:text-gray-400">{{ now()->format('l, F d, Y') }}</p>
        </div>
        <a href="{{ route('employee-portal.dashboard') }}" class="inline-flex items-center px-4 py-2 bg-gray-200 dark:bg-gray-600 text-gray-700 dark:text-gray-200 rounded-lg hover:bg-gray-300 dark:hover:bg-gray-500 transition-colors">
            <i class="fas fa-arrow-left mr-2"></i> Dashboard
        </a>
    </div>

    @if(session('error'))
    <div class="bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 text-red-700 dark:text-red-400 px-4 py-3 rounded-lg">
        {{ session('error') }}
    </div>
    @endif

    @if($todayAttendance)
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Today's Summary -->
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6">
            <h2 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">
                <i class="fas fa-calendar-day mr-2 text-primary-500"></i> Today's Summary
            </h2>

            <div class="grid grid-cols-2 gap-4">
                <div class="bg-gray-50 dark:bg-gray-700/50 rounded-lg p-4">
                    <p class="text-xs text-gray-500 dark:text-gray-400 uppercase">Check In</p>
                    <p class="text-2xl font-bold text-gray-800 dark:text-white">
                        {{ $todayAttendance->entryTime ? \Carbon\Carbon::parse($todayAttendance->entryTime)->format('h:i A') : '—' }}
                    </p>
                    @if($todayAttendance->is_late)
                    <p class="text-xs text-yellow-500 mt-1">
                        <i class="fas fa-exclamation-triangle mr-1"></i>
                        Late by {{ $todayAttendance->late_minutes }} min
                    </p>
                    @endif
                </div>

                <div class="bg-gray-50 dark:bg-gray-700/50 rounded-lg p-4">
                    <p class="text-xs text-gray-500 dark:text-gray-400 uppercase">Check Out</p>
                    <p class="text-2xl font-bold text-gray-800 dark:text-white">
                        {{ $todayAttendance->exitTime ? \Carbon\Carbon::parse($todayAttendance->exitTime)->format('h:i A') : '—' }}
                    </p>
                    @if($todayAttendance->overtime_minutes > 0)
                    <p class="text-xs text-blue-500 mt-1">
                        <i class="fas fa-clock mr-1"></i>
                        Overtime: {{ $todayAttendance->overtime_minutes }} min
                    </p>
                    @endif
                </div>

                <div class="bg-gray-50 dark:bg-gray-700/50 rounded-lg p-4">
                    <p class="text-xs text-gray-500 dark:text-gray-400 uppercase">Status</p>
                    @php
                        $statusColors = [
                            'present' => 'text-green-600 dark:text-green-400',
                            'absent' => 'text-red-600 dark:text-red-400',
                            'half_day' => 'text-orange-600 dark:text-orange-400',
                            'leave' => 'text-blue-600 dark:text-blue-400',
                        ];
                    @endphp
                    <p class="text-2xl font-bold {{ $statusColors[$todayAttendance->status] ?? 'text-gray-800' }}">
                        {{ ucfirst(str_replace('_', ' ', $todayAttendance->status)) }}
                    </p>
                </div>

                <div class="bg-gray-50 dark:bg-gray-700/50 rounded-lg p-4">
                    <p class="text-xs text-gray-500 dark:text-gray-400 uppercase">Worked Hours</p>
                    <p class="text-2xl font-bold text-gray-800 dark:text-white">
                        {{ $todayAttendance->worked_hours ?? '—' }}
                    </p>
                    <p class="text-xs text-gray-500 mt-1">
                        Break: {{ $todayAttendance->total_break_minutes ?? 0 }} min
                    </p>
                </div>
            </div>

            <!-- Shift Info -->
            @if($employee->shift)
            <div class="mt-4 pt-4 border-t border-gray-100 dark:border-gray-700">
                <p class="text-sm text-gray-600 dark:text-gray-400">
                    <i class="fas fa-business-time mr-1 text-primary-500"></i>
                    <strong>Shift:</strong> {{ $employee->shift->name }}
                    ({{ \Carbon\Carbon::parse($employee->shift->start_time)->format('h:i A') }} - {{ \Carbon\Carbon::parse($employee->shift->end_time)->format('h:i A') }})
                </p>
            </div>
            @endif
        </div>

        <!-- Break Tracking -->
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6">
            <h2 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">
                <i class="fas fa-coffee mr-2 text-primary-500"></i> Break Tracking
            </h2>

            <!-- Break Actions -->
            <div class="mb-6">
                @if($activeBreak)
                <div class="bg-yellow-50 dark:bg-yellow-900/20 border border-yellow-200 dark:border-yellow-800 rounded-lg p-4 mb-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="font-medium text-yellow-800 dark:text-yellow-200">
                                <i class="fas fa-pause-circle mr-1"></i> On Break
                            </p>
                            <p class="text-sm text-yellow-600 dark:text-yellow-400">
                                Started at {{ \Carbon\Carbon::parse($activeBreak->break_start)->format('h:i A') }}
                                ({{ ucfirst($activeBreak->break_type) }})
                            </p>
                        </div>
                        <form action="{{ route('employee-portal.break-end') }}" method="POST">
                            @csrf
                            <button type="submit" class="px-4 py-2 bg-yellow-500 text-white rounded-lg hover:bg-yellow-600 transition-colors">
                                <i class="fas fa-stop mr-1"></i> End Break
                            </button>
                        </form>
                    </div>
                </div>
                @else
                <div class="flex flex-wrap gap-2">
                    <form action="{{ route('employee-portal.break-start') }}" method="POST" class="inline">
                        @csrf
                        <input type="hidden" name="break_type" value="lunch">
                        <button type="submit" class="px-4 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors">
                            <i class="fas fa-utensils mr-1"></i> Lunch Break
                        </button>
                    </form>
                    <form action="{{ route('employee-portal.break-start') }}" method="POST" class="inline">
                        @csrf
                        <input type="hidden" name="break_type" value="short">
                        <button type="submit" class="px-4 py-2 bg-gray-200 dark:bg-gray-600 text-gray-700 dark:text-gray-200 rounded-lg hover:bg-gray-300 dark:hover:bg-gray-500 transition-colors">
                            <i class="fas fa-mug-hot mr-1"></i> Short Break
                        </button>
                    </form>
                    <form action="{{ route('employee-portal.break-start') }}" method="POST" class="inline">
                        @csrf
                        <input type="hidden" name="break_type" value="other">
                        <button type="submit" class="px-4 py-2 bg-gray-200 dark:bg-gray-600 text-gray-700 dark:text-gray-200 rounded-lg hover:bg-gray-300 dark:hover:bg-gray-500 transition-colors">
                            <i class="fas fa-door-open mr-1"></i> Other
                        </button>
                    </form>
                </div>
                @endif
            </div>

            <!-- Break History -->
            <h3 class="text-sm font-medium text-gray-700 dark:text-gray-300 mb-3">Today's Breaks</h3>
            @if($todayAttendance->breaks->count() > 0)
            <div class="space-y-2">
                @foreach($todayAttendance->breaks as $break)
                <div class="flex items-center justify-between bg-gray-50 dark:bg-gray-700/50 rounded-lg px-4 py-2">
                    <div class="flex items-center gap-3">
                        @php
                            $breakIcons = [
                                'lunch' => 'fa-utensils text-orange-500',
                                'short' => 'fa-mug-hot text-blue-500',
                                'other' => 'fa-door-open text-gray-500',
                            ];
                        @endphp
                        <i class="fas {{ $breakIcons[$break->break_type] ?? 'fa-pause' }}"></i>
                        <div>
                            <p class="text-sm font-medium text-gray-800 dark:text-white">{{ ucfirst($break->break_type) }} Break</p>
                            <p class="text-xs text-gray-500 dark:text-gray-400">
                                {{ \Carbon\Carbon::parse($break->break_start)->format('h:i A') }}
                                @if($break->break_end)
                                - {{ \Carbon\Carbon::parse($break->break_end)->format('h:i A') }}
                                @else
                                - <span class="text-yellow-500">In Progress</span>
                                @endif
                            </p>
                        </div>
                    </div>
                    <div class="text-right">
                        @if($break->duration_minutes)
                        <span class="text-sm font-medium text-gray-800 dark:text-white">{{ $break->duration_minutes }} min</span>
                        @else
                        <span class="text-sm text-yellow-500">Active</span>
                        @endif
                    </div>
                </div>
                @endforeach
            </div>

            <div class="mt-4 pt-4 border-t border-gray-100 dark:border-gray-700">
                <div class="flex items-center justify-between">
                    <span class="text-sm text-gray-600 dark:text-gray-400">Total Break Time</span>
                    <span class="text-lg font-bold text-gray-800 dark:text-white">{{ $todayAttendance->total_break_minutes ?? 0 }} min</span>
                </div>
            </div>
            @else
            <div class="text-center py-6 text-gray-500 dark:text-gray-400">
                <i class="fas fa-coffee text-3xl mb-2 text-gray-300 dark:text-gray-600"></i>
                <p>No breaks taken yet today.</p>
            </div>
            @endif
        </div>
    </div>
    @else
    <!-- No Attendance Record -->
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-12 text-center">
        <i class="fas fa-calendar-times text-5xl mb-4 text-gray-300 dark:text-gray-600"></i>
        <h3 class="text-xl font-semibold text-gray-800 dark:text-white mb-2">No Attendance Record</h3>
        <p class="text-gray-500 dark:text-gray-400 mb-4">
            You don't have an attendance record for today yet. Please check in first.
        </p>
        <p class="text-sm text-gray-400 dark:text-gray-500">
            Contact your manager or HR if you need assistance.
        </p>
    </div>
    @endif
</div>
@endsection
