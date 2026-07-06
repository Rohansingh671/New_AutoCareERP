@extends('layouts.app')

@section('title', 'My Leave Requests')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-white">Leave Requests</h1>
            <p class="text-gray-500 dark:text-gray-400">View your leave balance and request time off</p>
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

    <!-- Leave Balances -->
    @if($leaveBalances->count() > 0)
    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-4">
        @foreach($leaveBalances as $balance)
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-4">
            <div class="flex items-center justify-between mb-2">
                <span class="text-xs font-medium text-gray-500 dark:text-gray-400">{{ $balance->leaveType->name ?? 'Unknown' }}</span>
                @if($balance->leaveType->is_paid ?? false)
                <span class="text-xs bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400 px-2 py-0.5 rounded">Paid</span>
                @endif
            </div>
            <div class="flex items-end gap-1">
                <span class="text-2xl font-bold text-gray-800 dark:text-white">{{ $balance->total_days - $balance->used_days }}</span>
                <span class="text-sm text-gray-500 dark:text-gray-400 mb-0.5">/ {{ $balance->total_days }} days</span>
            </div>
            <div class="mt-2 w-full bg-gray-200 dark:bg-gray-700 rounded-full h-2">
                @php $percentage = $balance->total_days > 0 ? (($balance->total_days - $balance->used_days) / $balance->total_days) * 100 : 0; @endphp
                <div class="bg-primary-500 h-2 rounded-full" style="width: {{ $percentage }}%"></div>
            </div>
        </div>
        @endforeach
    </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Request Leave Form -->
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6">
            <h2 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">
                <i class="fas fa-plus-circle mr-2 text-primary-500"></i> Request Leave
            </h2>

            <form action="{{ route('employee-portal.request-leave') }}" method="POST">
                @csrf
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Leave Type *</label>
                        <select name="leave_type_id" required
                            class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500">
                            <option value="">Select leave type</option>
                            @foreach($leaveTypes as $type)
                            <option value="{{ $type->id }}" {{ old('leave_type_id') == $type->id ? 'selected' : '' }}>
                                {{ $type->name }} {{ $type->is_paid ? '(Paid)' : '(Unpaid)' }}
                            </option>
                            @endforeach
                        </select>
                        @error('leave_type_id')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Start Date *</label>
                            <x-date-input name="start_date" :value="old('start_date')" required />
                            @error('start_date')
                            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">End Date *</label>
                            <x-date-input name="end_date" :value="old('end_date')" required />
                            @error('end_date')
                            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Reason *</label>
                        <textarea name="reason" rows="3" required
                            class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500"
                            placeholder="Explain the reason for your leave request">{{ old('reason') }}</textarea>
                        @error('reason')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <button type="submit" class="w-full px-6 py-2.5 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors font-medium">
                        <i class="fas fa-paper-plane mr-2"></i> Submit Request
                    </button>
                </div>
            </form>
        </div>

        <!-- Leave Requests List -->
        <div class="lg:col-span-2 bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-100 dark:border-gray-700">
                <h2 class="text-lg font-semibold text-gray-800 dark:text-white">My Requests</h2>
            </div>

            @if($leaveRequests->count() > 0)
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 dark:bg-gray-700">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Type</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Dates</th>
                            <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Days</th>
                            <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Status</th>
                            <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                        @foreach($leaveRequests as $request)
                        @php
                            $statusColors = [
                                'pending' => 'bg-yellow-100 dark:bg-yellow-900/30 text-yellow-700 dark:text-yellow-400',
                                'approved' => 'bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400',
                                'rejected' => 'bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-400',
                            ];
                        @endphp
                        <tr>
                            <td class="px-4 py-3">
                                <div class="font-medium text-gray-800 dark:text-white">{{ $request->leaveType->name ?? 'Unknown' }}</div>
                                <div class="text-xs text-gray-500 dark:text-gray-400 truncate max-w-xs" title="{{ $request->reason }}">{{ \Illuminate\Support\Str::limit($request->reason, 30) }}</div>
                            </td>
                            <td class="px-4 py-3 text-gray-600 dark:text-gray-300">
                                {{ $request->start_date->format('M d') }} - {{ display_date($request->end_date) }}
                            </td>
                            <td class="px-4 py-3 text-center text-gray-800 dark:text-white font-medium">{{ $request->days }}</td>
                            <td class="px-4 py-3 text-center">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium {{ $statusColors[$request->status] ?? '' }}">
                                    {{ ucfirst($request->status) }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-center">
                                @if($request->status === 'pending')
                                <form action="{{ route('employee-portal.cancel-leave', $request) }}" method="POST"
                                      onsubmit="return confirm('Are you sure you want to cancel this request?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-red-500 hover:text-red-700 text-sm">
                                        <i class="fas fa-times"></i> Cancel
                                    </button>
                                </form>
                                @else
                                <span class="text-gray-400">—</span>
                                @endif
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="px-6 py-4 border-t border-gray-100 dark:border-gray-700">
                {{ $leaveRequests->links() }}
            </div>
            @else
            <div class="px-6 py-12 text-center text-gray-500 dark:text-gray-400">
                <i class="fas fa-calendar-times text-4xl mb-3 text-gray-300 dark:text-gray-600"></i>
                <p>No leave requests found.</p>
            </div>
            @endif
        </div>
    </div>
</div>
@endsection
