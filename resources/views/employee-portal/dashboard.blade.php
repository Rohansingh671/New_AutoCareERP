@extends('layouts.app')

@section('title', 'Employee Dashboard')

@section('content')
<div class="space-y-6">
    <!-- Welcome Card -->
    <div class="bg-gradient-to-r from-primary-500 to-primary-600 rounded-xl shadow-lg p-6 text-white">
        <div class="flex items-center gap-4">
            <div class="w-16 h-16 bg-white/20 rounded-full flex items-center justify-center">
                <i class="fas fa-user text-3xl"></i>
            </div>
            <div>
                <h1 class="text-2xl font-bold">Dashboard</h1>
                <div class="flex items-center gap-4 mt-1 text-primary-100">
                    @if($employee->position)
                    <span><i class="fas fa-briefcase mr-1"></i> {{ $employee->position }}</span>
                    @endif
                    @if($employee->department)
                    <span><i class="fas fa-building mr-1"></i> {{ $employee->department }}</span>
                    @endif
                    @if($employee->departmentModel)
                    <span><i class="fas fa-building mr-1"></i> {{ $employee->departmentModel->name }}</span>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Stats Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-4">
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Present Days</p>
                    <p class="text-3xl font-bold text-green-600 dark:text-green-400">{{ $presentDays }}</p>
                    <p class="text-xs text-gray-400 dark:text-gray-500 mt-1">This month</p>
                </div>
                <div class="w-12 h-12 bg-green-100 dark:bg-green-900/30 rounded-lg flex items-center justify-center">
                    <i class="fas fa-check-circle text-green-500 text-xl"></i>
                </div>
            </div>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Absent Days</p>
                    <p class="text-3xl font-bold text-red-600 dark:text-red-400">{{ $absentDays }}</p>
                    <p class="text-xs text-gray-400 dark:text-gray-500 mt-1">This month</p>
                </div>
                <div class="w-12 h-12 bg-red-100 dark:bg-red-900/30 rounded-lg flex items-center justify-center">
                    <i class="fas fa-times-circle text-red-500 text-xl"></i>
                </div>
            </div>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Late Days</p>
                    <p class="text-3xl font-bold text-yellow-600 dark:text-yellow-400">{{ $lateDays }}</p>
                    <p class="text-xs text-gray-400 dark:text-gray-500 mt-1">This month</p>
                </div>
                <div class="w-12 h-12 bg-yellow-100 dark:bg-yellow-900/30 rounded-lg flex items-center justify-center">
                    <i class="fas fa-clock text-yellow-500 text-xl"></i>
                </div>
            </div>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Overtime</p>
                    <p class="text-3xl font-bold text-blue-600 dark:text-blue-400">{{ $overtimeHours ?? 0 }}h</p>
                    <p class="text-xs text-gray-400 dark:text-gray-500 mt-1">This month</p>
                </div>
                <div class="w-12 h-12 bg-blue-100 dark:bg-blue-900/30 rounded-lg flex items-center justify-center">
                    <i class="fas fa-business-time text-blue-500 text-xl"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Today's Status Card -->
    @if($todayAttendance)
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6">
        <div class="flex items-center justify-between">
            <div>
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white">Today's Status</h3>
                <p class="text-sm text-gray-500 dark:text-gray-400">{{ now()->format('l, M d, Y') }}</p>
            </div>
            <a href="{{ route('employee-portal.today') }}" class="text-sm text-primary-500 hover:underline">View Details</a>
        </div>
        <div class="mt-4 grid grid-cols-2 sm:grid-cols-4 gap-4">
            <div>
                <p class="text-xs text-gray-500 dark:text-gray-400">Check In</p>
                <p class="text-lg font-semibold text-gray-800 dark:text-white">
                    {{ $todayAttendance->entryTime ? \Carbon\Carbon::parse($todayAttendance->entryTime)->format('h:i A') : '—' }}
                </p>
            </div>
            <div>
                <p class="text-xs text-gray-500 dark:text-gray-400">Check Out</p>
                <p class="text-lg font-semibold text-gray-800 dark:text-white">
                    {{ $todayAttendance->exitTime ? \Carbon\Carbon::parse($todayAttendance->exitTime)->format('h:i A') : '—' }}
                </p>
            </div>
            <div>
                <p class="text-xs text-gray-500 dark:text-gray-400">Status</p>
                @php
                    $statusColors = [
                        'present' => 'text-green-600 dark:text-green-400',
                        'absent' => 'text-red-600 dark:text-red-400',
                        'half_day' => 'text-orange-600 dark:text-orange-400',
                        'leave' => 'text-blue-600 dark:text-blue-400',
                    ];
                @endphp
                <p class="text-lg font-semibold {{ $statusColors[$todayAttendance->status] ?? 'text-gray-800' }}">
                    {{ ucfirst(str_replace('_', ' ', $todayAttendance->status)) }}
                    @if($todayAttendance->is_late)
                    <span class="text-xs text-yellow-500">(Late)</span>
                    @endif
                </p>
            </div>
            <div>
                <p class="text-xs text-gray-500 dark:text-gray-400">Break Time</p>
                <p class="text-lg font-semibold text-gray-800 dark:text-white">{{ $todayAttendance->total_break_minutes ?? 0 }} min</p>
            </div>
        </div>
    </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Recent Attendance -->
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-100 dark:border-gray-700 flex items-center justify-between">
                <h2 class="text-lg font-semibold text-gray-800 dark:text-white">Recent Attendance</h2>
                <a href="{{ route('employee-portal.attendance') }}" class="text-sm text-primary-500 hover:underline">View All</a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 dark:bg-gray-700">
                        <tr>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Date</th>
                            <th class="px-4 py-2 text-center text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Status</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Entry</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Exit</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                        @forelse($attendance->take(10) as $record)
                        @php
                            $colors = [
                                'present' => 'bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400',
                                'absent' => 'bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-400',
                                'late' => 'bg-yellow-100 dark:bg-yellow-900/30 text-yellow-700 dark:text-yellow-400',
                                'leave' => 'bg-blue-100 dark:bg-blue-900/30 text-blue-700 dark:text-blue-400',
                                'holiday' => 'bg-gray-100 dark:bg-gray-600 text-gray-700 dark:text-gray-300',
                            ];
                        @endphp
                        <tr>
                            <td class="px-4 py-2 text-gray-800 dark:text-white">{{ display_date($record->date) }}</td>
                            <td class="px-4 py-2 text-center">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium {{ $colors[$record->status] ?? $colors['present'] }}">
                                    {{ ucfirst($record->status) }}
                                </span>
                            </td>
                            <td class="px-4 py-2 text-gray-600 dark:text-gray-300">{{ $record->entryTime ? \Carbon\Carbon::parse($record->entryTime)->format('H:i') : '—' }}</td>
                            <td class="px-4 py-2 text-gray-600 dark:text-gray-300">{{ $record->exitTime ? \Carbon\Carbon::parse($record->exitTime)->format('H:i') : '—' }}</td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="4" class="px-4 py-6 text-center text-gray-500 dark:text-gray-400">No attendance records this month.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Salary History -->
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-100 dark:border-gray-700 flex items-center justify-between">
                <h2 class="text-lg font-semibold text-gray-800 dark:text-white">Salary History</h2>
                <a href="{{ route('employee-portal.salaries') }}" class="text-sm text-primary-500 hover:underline">View All</a>
            </div>
            @if($salaries->count() > 0)
            <div class="divide-y divide-gray-100 dark:divide-gray-700">
                @foreach($salaries as $salary)
                <div class="px-6 py-4 flex items-center justify-between">
                    <div>
                        <div class="font-medium text-gray-800 dark:text-white">{{ $salary->month_name }} {{ $salary->year }}</div>
                        <div class="text-xs text-gray-500 dark:text-gray-400">
                            Basic: {{ number_format($salary->basic_salary, 2) }}
                            @if($salary->bonus > 0) + Bonus: {{ number_format($salary->bonus, 2) }} @endif
                        </div>
                    </div>
                    <div class="text-right">
                        <div class="font-bold text-gray-800 dark:text-white">Rs. {{ number_format($salary->net_salary, 2) }}</div>
                        @php
                            $payColors = [
                                'paid' => 'text-green-600 dark:text-green-400',
                                'pending' => 'text-yellow-600 dark:text-yellow-400',
                                'processing' => 'text-blue-600 dark:text-blue-400',
                            ];
                        @endphp
                        <span class="text-xs {{ $payColors[$salary->status] ?? 'text-gray-500' }}">{{ ucfirst($salary->status ?? 'pending') }}</span>
                    </div>
                </div>
                @endforeach
            </div>
            @else
            <div class="px-6 py-8 text-center text-gray-500 dark:text-gray-400">
                <i class="fas fa-money-bill-wave text-3xl mb-2 text-gray-300 dark:text-gray-600"></i>
                <p>No salary records found.</p>
            </div>
            @endif
        </div>
    </div>

    <!-- Quick Links -->
    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-6 gap-4">
        <a href="{{ route('employee-portal.today') }}" class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-4 text-center hover:border-primary-300 dark:hover:border-primary-600 transition-colors group">
            <i class="fas fa-clock text-2xl text-primary-500 group-hover:scale-110 transition-transform"></i>
            <p class="mt-2 text-sm font-medium text-gray-700 dark:text-gray-300">Today</p>
        </a>
        <a href="{{ route('employee-portal.attendance') }}" class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-4 text-center hover:border-primary-300 dark:hover:border-primary-600 transition-colors group">
            <i class="fas fa-calendar-check text-2xl text-primary-500 group-hover:scale-110 transition-transform"></i>
            <p class="mt-2 text-sm font-medium text-gray-700 dark:text-gray-300">Attendance</p>
        </a>
        <a href="{{ route('employee-portal.leaves') }}" class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-4 text-center hover:border-primary-300 dark:hover:border-primary-600 transition-colors group relative">
            <i class="fas fa-calendar-times text-2xl text-primary-500 group-hover:scale-110 transition-transform"></i>
            <p class="mt-2 text-sm font-medium text-gray-700 dark:text-gray-300">Leaves</p>
            @if(($pendingLeaves ?? 0) > 0)
            <span class="absolute top-2 right-2 w-5 h-5 bg-yellow-500 text-white text-xs rounded-full flex items-center justify-center">{{ $pendingLeaves }}</span>
            @endif
        </a>
        <a href="{{ route('employee-portal.salaries') }}" class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-4 text-center hover:border-primary-300 dark:hover:border-primary-600 transition-colors group">
            <i class="fas fa-money-bill-wave text-2xl text-primary-500 group-hover:scale-110 transition-transform"></i>
            <p class="mt-2 text-sm font-medium text-gray-700 dark:text-gray-300">Salaries</p>
        </a>
        <a href="{{ route('employee-portal.profile') }}" class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-4 text-center hover:border-primary-300 dark:hover:border-primary-600 transition-colors group">
            <i class="fas fa-user-edit text-2xl text-primary-500 group-hover:scale-110 transition-transform"></i>
            <p class="mt-2 text-sm font-medium text-gray-700 dark:text-gray-300">Profile</p>
        </a>
        <form action="{{ route('logout') }}" method="POST" class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-4 text-center hover:border-red-300 dark:hover:border-red-600 transition-colors group">
            @csrf
            <button type="submit" class="w-full">
                <i class="fas fa-sign-out-alt text-2xl text-red-500 group-hover:scale-110 transition-transform"></i>
                <p class="mt-2 text-sm font-medium text-gray-700 dark:text-gray-300">Logout</p>
            </button>
        </form>
    </div>
</div>
@endsection
