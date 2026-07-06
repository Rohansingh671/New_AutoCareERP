@extends('layouts.app')

@section('title', 'Audit Log Detail')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-white">Audit Log Detail</h1>
            <p class="text-gray-500 dark:text-gray-400">{{ $activityLog->created_at->format('M d, Y H:i:s') }}</p>
        </div>
        <a href="{{ route('audit-logs.index') }}" class="px-4 py-2 text-gray-600 hover:text-gray-800 dark:text-white">
            <i class="fas fa-arrow-left mr-2"></i> Back
        </a>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Basic Info -->
        <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">Event Details</h3>
            <div class="space-y-4 text-sm">
                <div class="flex justify-between">
                    <span class="text-gray-500 dark:text-gray-400">Action</span>
                    <span class="px-2 py-1 text-xs font-medium rounded-full bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-400">{{ ucfirst($activityLog->action) }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-500 dark:text-gray-400">User</span>
                    <span class="font-medium text-gray-800 dark:text-white">{{ $activityLog->user->name ?? 'System' }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-500 dark:text-gray-400">Model Type</span>
                    <span class="font-medium text-gray-800 dark:text-white">{{ class_basename($activityLog->model_type ?? '-') }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-500 dark:text-gray-400">Model ID</span>
                    <span class="font-medium text-gray-800 dark:text-white">{{ $activityLog->model_id ?? '-' }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-500 dark:text-gray-400">IP Address</span>
                    <span class="font-mono text-gray-800 dark:text-white">{{ $activityLog->ip_address }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-500 dark:text-gray-400">Timestamp</span>
                    <span class="font-medium text-gray-800 dark:text-white">{{ $activityLog->created_at->format('Y-m-d H:i:s') }}</span>
                </div>
                @if($activityLog->description)
                <div>
                    <span class="text-gray-500 dark:text-gray-400 block mb-1">Description</span>
                    <p class="font-medium text-gray-800 dark:text-white">{{ $activityLog->description }}</p>
                </div>
                @endif
                @if($activityLog->user_agent)
                <div>
                    <span class="text-gray-500 dark:text-gray-400 block mb-1">User Agent</span>
                    <p class="text-xs text-gray-600 dark:text-gray-400 break-all">{{ $activityLog->user_agent }}</p>
                </div>
                @endif
            </div>
        </div>

        <!-- Changes -->
        <div class="space-y-6">
            @if($activityLog->old_values && count($activityLog->old_values) > 0)
            <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">
                    <i class="fas fa-minus-circle text-red-500 mr-2"></i> Old Values
                </h3>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-red-50 dark:bg-red-900/20">
                            <tr>
                                <th class="px-3 py-2 text-left text-gray-600 dark:text-gray-300">Field</th>
                                <th class="px-3 py-2 text-left text-gray-600 dark:text-gray-300">Value</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                            @foreach($activityLog->old_values as $key => $value)
                            <tr>
                                <td class="px-3 py-2 font-medium text-gray-700 dark:text-gray-300">{{ $key }}</td>
                                <td class="px-3 py-2 text-gray-600 dark:text-gray-400 font-mono text-xs break-all">{{ is_array($value) ? json_encode($value) : $value }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
            @endif

            @if($activityLog->new_values && count($activityLog->new_values) > 0)
            <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">
                    <i class="fas fa-plus-circle text-green-500 mr-2"></i> New Values
                </h3>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-green-50 dark:bg-green-900/20">
                            <tr>
                                <th class="px-3 py-2 text-left text-gray-600 dark:text-gray-300">Field</th>
                                <th class="px-3 py-2 text-left text-gray-600 dark:text-gray-300">Value</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                            @foreach($activityLog->new_values as $key => $value)
                            <tr>
                                <td class="px-3 py-2 font-medium text-gray-700 dark:text-gray-300">{{ $key }}</td>
                                <td class="px-3 py-2 text-gray-600 dark:text-gray-400 font-mono text-xs break-all">{{ is_array($value) ? json_encode($value) : $value }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
            @endif
        </div>
    </div>
</div>
@endsection
