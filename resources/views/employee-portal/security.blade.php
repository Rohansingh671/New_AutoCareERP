@extends('layouts.app')

@section('title', __('messages.security'))

@section('content')
<div class="space-y-6" x-data="{ showLogoutModal: false }">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-white">{{ __('messages.security') }}</h1>
            <p class="text-gray-500 dark:text-gray-400">{{ __('messages.manage_password_sessions') }}</p>
        </div>
        <a href="{{ route('employee-portal.dashboard') }}" class="inline-flex items-center px-4 py-2 bg-gray-200 dark:bg-gray-600 text-gray-700 dark:text-gray-200 rounded-lg hover:bg-gray-300 dark:hover:bg-gray-500 transition-colors">
            <i class="fas fa-arrow-left mr-2"></i> {{ __('messages.dashboard') }}
        </a>
    </div>

    @if(session('success'))
    <div class="bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-800 text-green-700 dark:text-green-400 px-4 py-3 rounded-lg">
        {{ session('success') }}
    </div>
    @endif

    @if(session('error'))
    <div class="bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 text-red-700 dark:text-red-400 px-4 py-3 rounded-lg">
        {{ session('error') }}
    </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Change Password -->
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6">
            <h2 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">
                <i class="fas fa-key mr-2 text-primary-500"></i> {{ __('messages.change_password') }}
            </h2>

            <form action="{{ route('employee-portal.update-password') }}" method="POST">
                @csrf
                @method('PUT')

                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">{{ __('messages.current_password') }}</label>
                        <input type="password" name="current_password" required
                            class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500"
                            placeholder="{{ __('messages.enter_current_password') }}">
                        @error('current_password')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">{{ __('messages.new_password') }}</label>
                        <input type="password" name="password" required
                            class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500"
                            placeholder="{{ __('messages.enter_new_password') }}">
                        @error('password')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">{{ __('messages.confirm_password') }}</label>
                        <input type="password" name="password_confirmation" required
                            class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500"
                            placeholder="{{ __('messages.confirm_new_password') }}">
                    </div>

                    <div class="bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-800 rounded-lg p-3">
                        <div class="flex items-start gap-2">
                            <i class="fas fa-info-circle text-blue-500 mt-0.5"></i>
                            <div class="text-xs text-blue-700 dark:text-blue-400">
                                <p class="font-medium mb-1">{{ __('messages.password_requirements') }}</p>
                                <ul class="list-disc list-inside space-y-0.5">
                                    <li>{{ __('messages.min_8_characters') }}</li>
                                </ul>
                            </div>
                        </div>
                    </div>

                    <div class="pt-2">
                        <button type="submit" class="w-full px-6 py-2.5 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors font-medium">
                            <i class="fas fa-save mr-2"></i> {{ __('messages.update_password') }}
                        </button>
                    </div>
                </div>
            </form>
        </div>

        <!-- Active Sessions -->
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-lg font-semibold text-gray-800 dark:text-white">
                    <i class="fas fa-desktop mr-2 text-primary-500"></i> {{ __('messages.active_sessions') }}
                </h2>
                @if($sessions->count() > 1)
                <button @click="showLogoutModal = true" class="px-3 py-1.5 text-sm bg-red-50 dark:bg-red-900/20 text-red-600 dark:text-red-400 rounded-lg hover:bg-red-100 dark:hover:bg-red-900/30 transition-colors">
                    <i class="fas fa-sign-out-alt mr-1"></i> {{ __('messages.logout_other_devices') }}
                </button>
                @endif
            </div>

            <p class="text-sm text-gray-500 dark:text-gray-400 mb-4">
                {{ __('messages.sessions_description') }}
            </p>

            <div class="space-y-3">
                @forelse($sessions as $session)
                <div class="flex items-center justify-between p-3 rounded-lg {{ $session->is_current ? 'bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-800' : 'bg-gray-50 dark:bg-gray-700/50' }}">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-full {{ $session->is_current ? 'bg-green-100 dark:bg-green-900/30' : 'bg-gray-200 dark:bg-gray-600' }} flex items-center justify-center">
                            <i class="fab {{ $session->device->icon }} {{ $session->is_current ? 'text-green-600 dark:text-green-400' : 'text-gray-500 dark:text-gray-400' }}"></i>
                        </div>
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="font-medium text-gray-800 dark:text-white text-sm">{{ $session->device->browser }}</span>
                                @if($session->is_current)
                                <span class="px-2 py-0.5 text-[10px] font-medium bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400 rounded-full">{{ __('messages.this_device') }}</span>
                                @endif
                            </div>
                            <div class="text-xs text-gray-500 dark:text-gray-400">
                                {{ $session->device->os }} &bull; {{ $session->ip_address ?? 'Unknown IP' }}
                            </div>
                            <div class="text-xs text-gray-400 dark:text-gray-500">
                                {{ $session->is_current ? __('messages.active_now') : $session->last_activity_at->diffForHumans() }}
                            </div>
                        </div>
                    </div>
                </div>
                @empty
                <div class="text-center py-6 text-gray-500 dark:text-gray-400">
                    <i class="fas fa-desktop text-2xl mb-2"></i>
                    <p>{{ __('messages.no_sessions_found') }}</p>
                </div>
                @endforelse
            </div>
        </div>
    </div>

    <!-- Logout Other Devices Modal -->
    <template x-if="showLogoutModal">
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/50" @click.self="showLogoutModal = false">
            <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-2xl max-w-md w-full mx-4 border border-gray-200 dark:border-gray-700">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-2">
                    <i class="fas fa-sign-out-alt text-red-500 mr-2"></i> {{ __('messages.logout_other_devices') }}
                </h3>
                <p class="text-sm text-gray-500 dark:text-gray-400 mb-4">
                    {{ __('messages.logout_confirm_description') }}
                </p>

                <form action="{{ route('employee-portal.destroy-sessions') }}" method="POST">
                    @csrf
                    @method('DELETE')

                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">{{ __('messages.confirm_with_password') }}</label>
                        <input type="password" name="password" required placeholder="{{ __('messages.enter_your_password') }}"
                            class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                    </div>

                    <div class="flex gap-3">
                        <button type="button" @click="showLogoutModal = false" class="flex-1 px-4 py-2 text-gray-600 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg transition">
                            {{ __('messages.cancel') }}
                        </button>
                        <button type="submit" class="flex-1 px-4 py-2 bg-red-500 hover:bg-red-600 text-white rounded-lg shadow transition">
                            <i class="fas fa-sign-out-alt mr-1"></i> {{ __('messages.logout_others') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </template>
</div>
@endsection
