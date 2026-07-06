@extends('layouts.app')

@section('title', 'Audit Logs')

@section('content')
<div x-data="auditExport()" class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-white">Audit Logs</h1>
            <p class="text-gray-500 dark:text-gray-400">Activity trail for IRD compliance</p>
        </div>
        <div class="flex items-center gap-2">
            <button @click="showExportModal = true" class="inline-flex items-center px-4 py-2 bg-green-600 hover:bg-green-700 text-white rounded-lg text-sm font-medium transition-colors">
                <i class="fas fa-download mr-2"></i> Export
            </button>
        </div>
    </div>

    {{-- Export Modal --}}
    <template x-if="showExportModal">
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/50" @click.self="showExportModal = false">
            <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-2xl max-w-lg w-full mx-4 border border-gray-200 dark:border-gray-700 max-h-[90vh] overflow-y-auto">
                <div class="p-6 border-b border-gray-100 dark:border-gray-700 flex items-center justify-between">
                    <h3 class="text-lg font-bold text-gray-900 dark:text-white">
                        <i class="fas fa-download text-green-500 mr-2"></i>Export Audit Logs
                    </h3>
                    <button @click="showExportModal = false" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-300">
                        <i class="fas fa-times text-xl"></i>
                    </button>
                </div>
                <div class="p-6 space-y-5">
                    {{-- Filter by User --}}
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                            <i class="fas fa-user text-gray-400 mr-1"></i> Filter by User
                        </label>
                        <select x-model="exportUserFilter" class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-green-500 focus:border-transparent text-sm">
                            <option value="">All Users</option>
                            @foreach($users as $user)
                            <option value="{{ $user->id }}">{{ $user->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Filter by Action Type --}}
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                            <i class="fas fa-bolt text-gray-400 mr-1"></i> Filter by Action Type
                        </label>
                        <select x-model="exportActionFilter" class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-green-500 focus:border-transparent text-sm">
                            <option value="">All Actions</option>
                            @foreach($actions as $action)
                            <option value="{{ $action }}">{{ ucfirst($action) }}</option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Date Range --}}
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                                <i class="fas fa-calendar text-gray-400 mr-1"></i> From Date
                            </label>
                            <x-date-input name="export_date_from" x-model="exportDateFrom" />
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                                <i class="fas fa-calendar text-gray-400 mr-1"></i> To Date
                            </label>
                            <x-date-input name="export_date_to" x-model="exportDateTo" />
                        </div>
                    </div>

                    {{-- Filter by IP --}}
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                            <i class="fas fa-network-wired text-gray-400 mr-1"></i> Filter by IP Address
                        </label>
                        <input type="text" x-model="exportIpFilter" placeholder="e.g., 192.168.1.1" class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-green-500 focus:border-transparent text-sm">
                    </div>

                    {{-- Select Columns --}}
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            <i class="fas fa-columns text-gray-400 mr-1"></i> Columns to Export
                        </label>
                        <div class="grid grid-cols-2 gap-1">
                            <template x-for="(label, key) in fieldOptions" :key="key">
                                <label class="flex items-center gap-2 cursor-pointer hover:bg-gray-50 dark:hover:bg-gray-700 rounded px-2 py-1.5">
                                    <input type="checkbox" :value="key" x-model="exportFields" class="rounded border-gray-300 dark:border-gray-600 text-green-500 focus:ring-green-500">
                                    <span class="text-sm text-gray-700 dark:text-gray-300" x-text="label"></span>
                                </label>
                            </template>
                        </div>
                    </div>
                </div>

                {{-- Export Buttons --}}
                <div class="p-6 bg-gray-50 dark:bg-gray-700/30 border-t border-gray-100 dark:border-gray-700 flex justify-end gap-3">
                    <button @click="showExportModal = false" class="px-4 py-2 text-sm font-medium text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg transition">
                        Cancel
                    </button>
                    <a :href="exportUrl('excel')" @click="showExportModal = false" class="inline-flex items-center px-4 py-2 bg-green-600 hover:bg-green-700 text-white rounded-lg text-sm font-medium transition-colors">
                        <i class="fas fa-file-excel mr-2"></i> Export Excel
                    </a>
                    <a :href="exportUrl('pdf')" @click="showExportModal = false" class="inline-flex items-center px-4 py-2 bg-red-600 hover:bg-red-700 text-white rounded-lg text-sm font-medium transition-colors">
                        <i class="fas fa-file-pdf mr-2"></i> Export PDF
                    </a>
                </div>
            </div>
        </div>
    </template>

    <!-- Filters -->
    <div class="bg-white dark:bg-gray-800 rounded-xl p-4 shadow-sm border border-gray-100 dark:border-gray-700">
        <form action="{{ route('audit-logs.index') }}" method="GET" class="grid grid-cols-1 md:grid-cols-6 gap-4">
            <div>
                <input type="text" name="search" value="{{ request('search') }}" 
                       placeholder="Search..." 
                       class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
            </div>
            <div>
                <select name="action" class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                    <option value="">All Actions</option>
                    @foreach($actions as $action)
                    <option value="{{ $action }}" {{ request('action') === $action ? 'selected' : '' }}>{{ ucfirst($action) }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <select name="user_id" class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                    <option value="">All Users</option>
                    @foreach($users as $user)
                    <option value="{{ $user->id }}" {{ request('user_id') == $user->id ? 'selected' : '' }}>{{ $user->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <x-date-input name="date_from" :value="request('date_from')" placeholder="From" />
            </div>
            <div>
                <x-date-input name="date_to" :value="request('date_to')" placeholder="To" />
            </div>
            <div class="flex gap-2">
                <button type="submit" class="flex-1 px-4 py-2 bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-300 rounded-lg hover:bg-gray-200 dark:hover:bg-gray-600 transition-colors">
                    <i class="fas fa-search mr-2"></i> Filter
                </button>
                <a href="{{ route('audit-logs.index') }}" class="px-4 py-2 text-gray-500 hover:text-gray-700 dark:text-gray-300">
                    <i class="fas fa-times"></i>
                </a>
            </div>
        </form>
    </div>

    <!-- Logs Table -->
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50 dark:bg-gray-700">
                    <tr class="text-left text-sm text-gray-500 dark:text-gray-400">
                        <th class="px-6 py-4 font-medium dark:text-white">Time</th>
                        <th class="px-6 py-4 font-medium dark:text-white">User</th>
                        <th class="px-6 py-4 font-medium dark:text-white">Action</th>
                        <th class="px-6 py-4 font-medium dark:text-white">Model</th>
                        <th class="px-6 py-4 font-medium dark:text-white">Description</th>
                        <th class="px-6 py-4 font-medium dark:text-white">IP</th>
                        <th class="px-6 py-4 font-medium dark:text-white"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    @forelse($logs as $log)
                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                        <td class="px-6 py-4 text-sm text-gray-600 dark:text-gray-400 whitespace-nowrap">
                            {{ $log->created_at->format('M d, Y H:i:s') }}
                            <br><span class="text-xs text-gray-400">{{ $log->created_at->diffForHumans() }}</span>
                        </td>
                        <td class="px-6 py-4 text-sm">
                            @if($log->user)
                            <span class="font-medium text-gray-800 dark:text-white">{{ $log->user->name }}</span>
                            @else
                            <span class="text-gray-400">System</span>
                            @endif
                        </td>
                        <td class="px-6 py-4">
                            @php
                                $actionColors = [
                                    'created' => 'bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-400',
                                    'updated' => 'bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-400',
                                    'deleted' => 'bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-400',
                                    'login' => 'bg-purple-100 text-purple-700 dark:bg-purple-900/30 dark:text-purple-400',
                                    'logout' => 'bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-400',
                                    'printed' => 'bg-yellow-100 text-yellow-700 dark:bg-yellow-900/30 dark:text-yellow-400',
                                    'locked' => 'bg-orange-100 text-orange-700 dark:bg-orange-900/30 dark:text-orange-400',
                                    'cancelled' => 'bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-400',
                                ];
                                $color = $actionColors[$log->action] ?? 'bg-gray-100 text-gray-700';
                            @endphp
                            <span class="px-2 py-1 text-xs font-medium rounded-full {{ $color }}">
                                {{ ucfirst($log->action) }}
                            </span>
                        </td>
                        <td class="px-6 py-4 text-sm text-gray-600 dark:text-gray-400">
                            {{ class_basename($log->model_type ?? '-') }}
                            @if($log->model_id)
                            <span class="text-xs text-gray-400">#{{ $log->model_id }}</span>
                            @endif
                        </td>
                        <td class="px-6 py-4 text-sm text-gray-600 dark:text-gray-400 max-w-xs truncate">
                            {{ $log->description ?? '-' }}
                        </td>
                        <td class="px-6 py-4 text-xs text-gray-500 dark:text-gray-400 font-mono">
                            {{ $log->ip_address }}
                        </td>
                        <td class="px-6 py-4">
                            <a href="{{ route('audit-logs.show', $log) }}" class="p-2 text-gray-500 hover:text-primary-500" title="Details">
                                <i class="fas fa-eye"></i>
                            </a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="px-6 py-12 text-center text-gray-500 dark:text-gray-400">
                            <i class="fas fa-history text-4xl mb-4 block"></i>
                            <p>No audit logs found</p>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($logs->hasPages())
        <div class="px-6 py-4 border-t border-gray-100 dark:border-gray-700">
            {{ $logs->links() }}
        </div>
        @endif
    </div>
</div>

<script>
function auditExport() {
    return {
        showExportModal: false,
        exportFields: ['time', 'user', 'action', 'model', 'description', 'ip'],
        exportUserFilter: '',
        exportActionFilter: '',
        exportDateFrom: '',
        exportDateTo: '',
        exportIpFilter: '',
        fieldOptions: {
            time: 'Date & Time',
            user: 'User',
            action: 'Action',
            model: 'Model',
            model_id: 'Record ID',
            description: 'Description',
            ip: 'IP Address'
        },
        exportUrl(type) {
            const params = new URLSearchParams();
            if (this.exportUserFilter) params.set('user_id', this.exportUserFilter);
            if (this.exportActionFilter) params.set('action', this.exportActionFilter);
            if (this.exportDateFrom) params.set('date_from', this.exportDateFrom);
            if (this.exportDateTo) params.set('date_to', this.exportDateTo);
            if (this.exportIpFilter) params.set('ip', this.exportIpFilter);
            this.exportFields.forEach(f => params.append('fields[]', f));
            const route = type === 'pdf'
                ? '{{ route("audit-logs.export-pdf") }}'
                : '{{ route("audit-logs.export-excel") }}';
            return route + '?' + params.toString();
        }
    };
}
</script>
@endsection
