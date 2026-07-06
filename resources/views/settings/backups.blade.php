@extends('layouts.app')

@section('title', 'Backups')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-white">
                <i class="fas fa-database text-primary-500 mr-2"></i>Backup & Recovery
            </h1>
            <p class="text-gray-500 dark:text-gray-400 mt-1">Manage database backups</p>
        </div>
        <div class="flex items-center gap-3">
            <a href="{{ route('security-settings.index') }}" class="px-4 py-2 text-gray-600 dark:text-gray-400 hover:text-gray-800 dark:hover:text-gray-200 border border-gray-200 dark:border-gray-600 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition">
                <i class="fas fa-shield-alt mr-2"></i>Security Settings
            </a>
            <form action="{{ route('backups.create') }}" method="POST" class="inline">
                @csrf
                <button type="submit" class="px-4 py-2 bg-primary-500 hover:bg-primary-600 text-white rounded-lg shadow transition flex items-center gap-2"
                        onclick="this.disabled=true; this.innerHTML='<i class=\'fas fa-spinner fa-spin mr-2\'></i>Creating...'; this.form.submit();">
                    <i class="fas fa-plus mr-1"></i>Create Backup Now
                </button>
            </form>
        </div>
    </div>

    <!-- Backup Settings Card -->
    <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
        <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">
            <i class="fas fa-cog text-gray-400 mr-2"></i>Backup Schedule Settings
        </h3>
        <form action="{{ route('security-settings.update') }}" method="POST">
            @csrf
            @method('PUT')
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Backup Frequency</label>
                    <select name="backup_frequency" class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                        @php
                            $settings = $company->settings ?? [];
                            $freq = $settings['backup_frequency'] ?? 'weekly';
                            $retention = $settings['backup_retention_days'] ?? 30;
                        @endphp
                        <option value="daily" {{ $freq === 'daily' ? 'selected' : '' }}>Daily</option>
                        <option value="weekly" {{ $freq === 'weekly' ? 'selected' : '' }}>Weekly</option>
                        <option value="biweekly" {{ $freq === 'biweekly' ? 'selected' : '' }}>Bi-Weekly</option>
                        <option value="monthly" {{ $freq === 'monthly' ? 'selected' : '' }}>Monthly</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Retention Period (days)</label>
                    <input type="number" name="backup_retention_days" value="{{ $retention }}" min="1" max="365"
                           class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                    <p class="text-xs text-gray-400 dark:text-gray-500 mt-1">Backups older than this will be automatically deleted</p>
                </div>
            </div>
            {{-- Hidden fields for required security settings validation --}}
            @php
                $policy = $settings['password_policy'] ?? ['min_length' => 8, 'require_uppercase' => false, 'require_numbers' => false, 'require_special' => false];
            @endphp
            <input type="hidden" name="min_length" value="{{ $policy['min_length'] ?? 8 }}">
            <input type="hidden" name="require_uppercase" value="{{ $policy['require_uppercase'] ?? 0 }}">
            <input type="hidden" name="require_numbers" value="{{ $policy['require_numbers'] ?? 0 }}">
            <input type="hidden" name="require_special" value="{{ $policy['require_special'] ?? 0 }}">
            <input type="hidden" name="auto_logout_minutes" value="{{ $settings['auto_logout_minutes'] ?? 30 }}">
            <div class="mt-4">
                <button type="submit" class="px-4 py-2 bg-primary-500 hover:bg-primary-600 text-white rounded-lg shadow transition">
                    <i class="fas fa-save mr-1"></i>Save Schedule Settings
                </button>
            </div>
        </form>
    </div>

    <!-- Backups List -->
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700">
        <div class="px-6 py-4 border-b border-gray-100 dark:border-gray-700">
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white">
                <i class="fas fa-list text-gray-400 mr-2"></i>Existing Backups
            </h3>
        </div>

        @if(count($backups) === 0)
        <div class="px-6 py-12 text-center">
            <div class="w-16 h-16 bg-gray-100 dark:bg-gray-700 rounded-full flex items-center justify-center mx-auto mb-4">
                <i class="fas fa-database text-gray-400 text-2xl"></i>
            </div>
            <h4 class="text-gray-500 dark:text-gray-400 text-lg font-medium">No backups yet</h4>
            <p class="text-gray-400 dark:text-gray-500 text-sm mt-1">Click "Create Backup Now" to create your first backup.</p>
        </div>
        @else
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50 dark:bg-gray-700/50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Filename</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Size</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Created</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    @foreach($backups as $backup)
                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/30 transition">
                        <td class="px-6 py-4">
                            <div class="flex items-center">
                                <i class="fas fa-file-code text-primary-500 mr-3"></i>
                                <span class="text-sm font-medium text-gray-800 dark:text-white">{{ $backup->filename }}</span>
                            </div>
                        </td>
                        <td class="px-6 py-4 text-sm text-gray-600 dark:text-gray-400">
                            @if($backup->size >= 1048576)
                                {{ number_format($backup->size / 1048576, 2) }} MB
                            @elseif($backup->size >= 1024)
                                {{ number_format($backup->size / 1024, 2) }} KB
                            @else
                                {{ $backup->size }} B
                            @endif
                        </td>
                        <td class="px-6 py-4 text-sm text-gray-600 dark:text-gray-400">
                            {{ \Carbon\Carbon::createFromTimestamp($backup->date)->format('Y-m-d H:i:s') }}
                            <span class="text-xs text-gray-400 dark:text-gray-500 block">
                                {{ \Carbon\Carbon::createFromTimestamp($backup->date)->diffForHumans() }}
                            </span>
                        </td>
                        <td class="px-6 py-4 text-right">
                            <div class="flex items-center justify-end gap-2">
                                <a href="{{ route('backups.download', $backup->filename) }}"
                                   class="px-3 py-1.5 text-sm text-blue-600 dark:text-blue-400 hover:bg-blue-50 dark:hover:bg-blue-900/20 rounded-lg transition"
                                   title="Download">
                                    <i class="fas fa-download"></i>
                                </a>
                                <form action="{{ route('backups.destroy', $backup->filename) }}" method="POST" class="inline"
                                      onsubmit="return confirm('Are you sure you want to delete this backup?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-3 py-1.5 text-sm text-red-600 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-900/20 rounded-lg transition"
                                            title="Delete">
                                        <i class="fas fa-trash-alt"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @endif
    </div>
</div>
@endsection
