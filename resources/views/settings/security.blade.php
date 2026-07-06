@extends('layouts.app')

@section('title', 'Security Settings')

@section('content')
<div class="space-y-6" x-data="securitySettings()">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-white">
                <i class="fas fa-shield-alt text-primary-500 mr-2"></i>Security Settings
            </h1>
            <p class="text-gray-500 dark:text-gray-400 mt-1">Configure password policies, session timeout, and security options</p>
        </div>
        <div class="flex items-center gap-3">
            <a href="{{ route('sessions.index') }}" class="px-4 py-2 text-gray-600 dark:text-gray-400 hover:text-gray-800 dark:hover:text-gray-200 border border-gray-200 dark:border-gray-600 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition">
                <i class="fas fa-desktop mr-2"></i>Active Sessions
            </a>
            <a href="{{ route('backups.index') }}" class="px-4 py-2 text-gray-600 dark:text-gray-400 hover:text-gray-800 dark:hover:text-gray-200 border border-gray-200 dark:border-gray-600 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition">
                <i class="fas fa-database mr-2"></i>Backups
            </a>
        </div>
    </div>

    <form action="{{ route('security-settings.update') }}" method="POST">
        @csrf
        @method('PUT')

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- Password Policy -->
            <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-6">
                    <i class="fas fa-key text-primary-500 mr-2"></i>Password Policy
                </h3>

                <!-- Minimum Length Slider -->
                <div class="mb-6">
                    <div class="flex items-center justify-between mb-2">
                        <label class="text-sm font-medium text-gray-700 dark:text-gray-300">Minimum Password Length</label>
                        <span class="text-lg font-bold text-primary-500" x-text="minLength"></span>
                    </div>
                    <input type="range" name="min_length" min="6" max="20" x-model="minLength"
                           class="w-full h-2 bg-gray-200 dark:bg-gray-700 rounded-lg appearance-none cursor-pointer accent-primary-500">
                    <div class="flex justify-between text-xs text-gray-400 dark:text-gray-500 mt-1">
                        <span>6</span>
                        <span>10</span>
                        <span>14</span>
                        <span>18</span>
                        <span>20</span>
                    </div>
                </div>

                <!-- Require Uppercase -->
                <div class="flex items-center justify-between py-3 border-t border-gray-100 dark:border-gray-700">
                    <div>
                        <span class="text-sm font-medium text-gray-700 dark:text-gray-300">Require Uppercase Letters</span>
                        <p class="text-xs text-gray-400 dark:text-gray-500">At least one uppercase letter (A-Z)</p>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer">
                        <input type="hidden" name="require_uppercase" value="0">
                        <input type="checkbox" name="require_uppercase" value="1" x-model="requireUppercase"
                               class="sr-only peer">
                        <div class="w-11 h-6 bg-gray-200 dark:bg-gray-700 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-primary-300 dark:peer-focus:ring-primary-800 rounded-full peer peer-checked:after:translate-x-full rtl:peer-checked:after:-translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:start-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-primary-500"></div>
                    </label>
                </div>

                <!-- Require Numbers -->
                <div class="flex items-center justify-between py-3 border-t border-gray-100 dark:border-gray-700">
                    <div>
                        <span class="text-sm font-medium text-gray-700 dark:text-gray-300">Require Numbers</span>
                        <p class="text-xs text-gray-400 dark:text-gray-500">At least one numeric digit (0-9)</p>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer">
                        <input type="hidden" name="require_numbers" value="0">
                        <input type="checkbox" name="require_numbers" value="1" x-model="requireNumbers"
                               class="sr-only peer">
                        <div class="w-11 h-6 bg-gray-200 dark:bg-gray-700 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-primary-300 dark:peer-focus:ring-primary-800 rounded-full peer peer-checked:after:translate-x-full rtl:peer-checked:after:-translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:start-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-primary-500"></div>
                    </label>
                </div>

                <!-- Require Special Characters -->
                <div class="flex items-center justify-between py-3 border-t border-gray-100 dark:border-gray-700">
                    <div>
                        <span class="text-sm font-medium text-gray-700 dark:text-gray-300">Require Special Characters</span>
                        <p class="text-xs text-gray-400 dark:text-gray-500">At least one special character (!@#$%...)</p>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer">
                        <input type="hidden" name="require_special" value="0">
                        <input type="checkbox" name="require_special" value="1" x-model="requireSpecial"
                               class="sr-only peer">
                        <div class="w-11 h-6 bg-gray-200 dark:bg-gray-700 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-primary-300 dark:peer-focus:ring-primary-800 rounded-full peer peer-checked:after:translate-x-full rtl:peer-checked:after:-translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:start-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-primary-500"></div>
                    </label>
                </div>

                <!-- Password Strength Preview -->
                <div class="mt-4 p-4 bg-gray-50 dark:bg-gray-700/50 rounded-lg">
                    <p class="text-xs font-medium text-gray-500 dark:text-gray-400 mb-2">Policy Preview</p>
                    <div class="space-y-1 text-sm">
                        <p class="text-gray-600 dark:text-gray-300">
                            <i class="fas fa-check-circle text-green-500 mr-1"></i>
                            Minimum <span x-text="minLength" class="font-semibold"></span> characters
                        </p>
                        <p :class="requireUppercase ? 'text-gray-600 dark:text-gray-300' : 'text-gray-400 dark:text-gray-500 line-through'">
                            <i class="fas" :class="requireUppercase ? 'fa-check-circle text-green-500' : 'fa-times-circle text-gray-300 dark:text-gray-600'" class="mr-1"></i>
                            Uppercase letter required
                        </p>
                        <p :class="requireNumbers ? 'text-gray-600 dark:text-gray-300' : 'text-gray-400 dark:text-gray-500 line-through'">
                            <i class="fas" :class="requireNumbers ? 'fa-check-circle text-green-500' : 'fa-times-circle text-gray-300 dark:text-gray-600'" class="mr-1"></i>
                            Number required
                        </p>
                        <p :class="requireSpecial ? 'text-gray-600 dark:text-gray-300' : 'text-gray-400 dark:text-gray-500 line-through'">
                            <i class="fas" :class="requireSpecial ? 'fa-check-circle text-green-500' : 'fa-times-circle text-gray-300 dark:text-gray-600'" class="mr-1"></i>
                            Special character required
                        </p>
                    </div>
                </div>
            </div>

            <!-- Auto-Logout & Backup Settings -->
            <div class="space-y-6">
                <!-- Auto-Logout -->
                <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                    <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-6">
                        <i class="fas fa-clock text-primary-500 mr-2"></i>Auto-Logout
                    </h3>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Inactivity Timeout</label>
                        <select name="auto_logout_minutes"
                                class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                            <option value="15" {{ $autoLogoutMinutes == 15 ? 'selected' : '' }}>15 minutes</option>
                            <option value="30" {{ $autoLogoutMinutes == 30 ? 'selected' : '' }}>30 minutes</option>
                            <option value="60" {{ $autoLogoutMinutes == 60 ? 'selected' : '' }}>1 hour</option>
                            <option value="120" {{ $autoLogoutMinutes == 120 ? 'selected' : '' }}>2 hours</option>
                            <option value="480" {{ $autoLogoutMinutes == 480 ? 'selected' : '' }}>8 hours</option>
                        </select>
                        <p class="text-xs text-gray-400 dark:text-gray-500 mt-2">
                            Users will be automatically logged out after this period of inactivity. A warning will appear 2 minutes before timeout.
                        </p>
                    </div>
                </div>

                <!-- Backup Settings -->
                <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                    <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-6">
                        <i class="fas fa-database text-primary-500 mr-2"></i>Backup Schedule
                    </h3>
                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Backup Frequency</label>
                            <select name="backup_frequency"
                                    class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                                <option value="daily" {{ $backupFrequency === 'daily' ? 'selected' : '' }}>Daily</option>
                                <option value="weekly" {{ $backupFrequency === 'weekly' ? 'selected' : '' }}>Weekly</option>
                                <option value="biweekly" {{ $backupFrequency === 'biweekly' ? 'selected' : '' }}>Bi-Weekly</option>
                                <option value="monthly" {{ $backupFrequency === 'monthly' ? 'selected' : '' }}>Monthly</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Retention Period (days)</label>
                            <input type="number" name="backup_retention_days" value="{{ $backupRetentionDays }}" min="1" max="365"
                                   class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                            <p class="text-xs text-gray-400 dark:text-gray-500 mt-1">Old backups will be automatically deleted after this period</p>
                        </div>
                    </div>
                </div>

            </div>
        </div>

        <!-- Save Button -->
        <div class="mt-6 flex justify-end">
            <button type="submit" class="px-6 py-2.5 bg-primary-500 hover:bg-primary-600 text-white rounded-lg shadow transition font-medium">
                <i class="fas fa-save mr-2"></i>Save Security Settings
            </button>
        </div>
    </form>
</div>

@push('scripts')
<script>
    function securitySettings() {
        return {
            minLength: {{ $passwordPolicy['min_length'] ?? 8 }},
            requireUppercase: {{ !empty($passwordPolicy['require_uppercase']) ? 'true' : 'false' }},
            requireNumbers: {{ !empty($passwordPolicy['require_numbers']) ? 'true' : 'false' }},
            requireSpecial: {{ !empty($passwordPolicy['require_special']) ? 'true' : 'false' }},
        };
    }
</script>
@endpush
@endsection
