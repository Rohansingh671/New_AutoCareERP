@extends('layouts.app')

@section('title', 'Active Sessions')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-white">
                <i class="fas fa-shield-alt text-primary-500 mr-2"></i>Session Management
            </h1>
            <p class="text-gray-500 dark:text-gray-400 mt-1">Monitor and control active login sessions for all users</p>
        </div>
        <a href="{{ route('security-settings.index') }}"
           @if(!request()->get('_tab'))
           @click.prevent="if(window.parent !== window) { window.parent.postMessage({ type: 'openTab', url: '{{ route('security-settings.index') }}', title: 'Security', icon: 'fa-shield-alt' }, '*'); } else { window.location.href='{{ route('security-settings.index') }}'; }"
           @endif
           class="px-4 py-2 text-gray-600 dark:text-gray-400 hover:text-gray-800 dark:hover:text-gray-200 border border-gray-200 dark:border-gray-600 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition">
            <i class="fas fa-arrow-left mr-2"></i>Security Settings
        </a>
    </div>

    <!-- Summary Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white dark:bg-gray-800 rounded-xl p-4 shadow-sm border border-gray-100 dark:border-gray-700">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 bg-blue-100 dark:bg-blue-900/30 rounded-lg flex items-center justify-center">
                    <i class="fas fa-desktop text-blue-500"></i>
                </div>
                <div>
                    <p class="text-2xl font-bold text-gray-800 dark:text-white">{{ $sessions->count() }}</p>
                    <p class="text-xs text-gray-500 dark:text-gray-400">Total Active Sessions</p>
                </div>
            </div>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl p-4 shadow-sm border border-gray-100 dark:border-gray-700">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 bg-green-100 dark:bg-green-900/30 rounded-lg flex items-center justify-center">
                    <i class="fas fa-users text-green-500"></i>
                </div>
                <div>
                    <p class="text-2xl font-bold text-gray-800 dark:text-white">{{ $groupedSessions->count() }}</p>
                    <p class="text-xs text-gray-500 dark:text-gray-400">Users Online</p>
                </div>
            </div>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl p-4 shadow-sm border border-gray-100 dark:border-gray-700">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 bg-purple-100 dark:bg-purple-900/30 rounded-lg flex items-center justify-center">
                    <i class="fas fa-user-check text-purple-500"></i>
                </div>
                <div>
                    <p class="text-2xl font-bold text-gray-800 dark:text-white">{{ $sessions->where('user_id', auth()->id())->count() }}</p>
                    <p class="text-xs text-gray-500 dark:text-gray-400">Your Sessions</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Log Out Own Other Devices -->
    <div class="bg-white dark:bg-gray-800 rounded-xl p-5 shadow-sm border border-gray-100 dark:border-gray-700" x-data="{ showLogoutModal: false }">
        <div class="flex items-center justify-between">
            <div>
                <h3 class="font-semibold text-gray-800 dark:text-white">Log Out Your Other Devices</h3>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">Keep only this session active for your account.</p>
            </div>
            <button @click="showLogoutModal = true" class="px-4 py-2 bg-red-500 hover:bg-red-600 text-white rounded-lg shadow transition text-sm">
                <i class="fas fa-sign-out-alt mr-1"></i>Log Out Others
            </button>
        </div>
        <template x-if="showLogoutModal">
            <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/50" @click.self="showLogoutModal = false">
                <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-2xl max-w-md w-full mx-4 border border-gray-200 dark:border-gray-700">
                    <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-2">Confirm Password</h3>
                    <p class="text-sm text-gray-500 dark:text-gray-400 mb-4">Enter your password to log out of all your other sessions.</p>
                    <form action="{{ route('sessions.destroy-others') }}" method="POST">
                        @csrf
                        @method('DELETE')
                        <div class="mb-4">
                            <input type="password" name="password" required placeholder="Enter your password"
                                   class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                        </div>
                        <div class="flex justify-end gap-3">
                            <button type="button" @click="showLogoutModal = false" class="px-4 py-2 text-gray-600 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg transition">Cancel</button>
                            <button type="submit" class="px-4 py-2 bg-red-500 hover:bg-red-600 text-white rounded-lg shadow transition">Log Out Other Sessions</button>
                        </div>
                    </form>
                </div>
            </div>
        </template>
    </div>

    <!-- Sessions by User -->
    <div class="space-y-4">
        @foreach($groupedSessions as $userId => $userSessions)
        @php $user = $users->get($userId); @endphp
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden"
             x-data="{ expanded: {{ (int)$userId === (int)auth()->id() ? 'true' : 'false' }} }">
            {{-- User Header --}}
            <div class="flex items-center justify-between px-6 py-4 cursor-pointer hover:bg-gray-50 dark:hover:bg-gray-700/30 transition"
                 @click="expanded = !expanded">
                <div class="flex items-center gap-4">
                    <div class="w-10 h-10 rounded-full flex items-center justify-center {{ (int)$userId === (int)auth()->id() ? 'bg-primary-100 dark:bg-primary-900/30' : 'bg-gray-100 dark:bg-gray-700' }}">
                        <i class="fas fa-user {{ (int)$userId === (int)auth()->id() ? 'text-primary-500' : 'text-gray-500 dark:text-gray-400' }}"></i>
                    </div>
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="font-semibold text-gray-800 dark:text-white">{{ $user ? $user->name : 'Unknown User' }}</span>
                            @if((int)$userId === (int)auth()->id())
                            <span class="px-2 py-0.5 text-[10px] font-medium bg-primary-100 dark:bg-primary-900/30 text-primary-600 dark:text-primary-400 rounded-full">YOU</span>
                            @endif
                        </div>
                        <p class="text-sm text-gray-500 dark:text-gray-400">{{ $user ? $user->email : '' }}</p>
                    </div>
                </div>
                <div class="flex items-center gap-4">
                    <div class="text-right">
                        <span class="text-sm font-medium text-gray-700 dark:text-gray-300">{{ $userSessions->count() }} {{ \Illuminate\Support\Str::plural('session', $userSessions->count()) }}</span>
                        <p class="text-xs text-gray-400 dark:text-gray-500">Last active {{ $userSessions->first()->last_activity_at->diffForHumans() }}</p>
                    </div>
                    @if((int)$userId !== (int)auth()->id())
                    <form action="{{ route('sessions.destroy-user', $userId) }}" method="POST"
                          onsubmit="return confirm('Force logout {{ $user ? addslashes($user->name) : 'this user' }} from all sessions?');" class="flex-shrink-0"
                          @click.stop>
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="px-3 py-1.5 text-xs text-red-600 dark:text-red-400 bg-red-50 dark:bg-red-900/20 hover:bg-red-100 dark:hover:bg-red-900/40 rounded-lg transition" title="Force logout all sessions">
                            <i class="fas fa-power-off mr-1"></i>Force Logout
                        </button>
                    </form>
                    @endif
                    <i class="fas fa-chevron-down text-gray-400 transition-transform duration-200" :class="{ 'rotate-180': expanded }"></i>
                </div>
            </div>

            {{-- User Sessions (expandable) --}}
            <div x-show="expanded" x-transition class="border-t border-gray-100 dark:border-gray-700 divide-y divide-gray-50 dark:divide-gray-700/50">
                @foreach($userSessions as $session)
                <div class="px-6 py-3 flex items-center justify-between hover:bg-gray-50 dark:hover:bg-gray-700/20 transition">
                    <div class="flex items-center gap-4">
                        <div class="w-10 h-10 rounded-full flex items-center justify-center {{ $session->is_current ? 'bg-green-100 dark:bg-green-900/30 text-green-600 dark:text-green-400' : 'bg-gray-100 dark:bg-gray-700 text-gray-500 dark:text-gray-400' }}">
                            <i class="fab {{ $session->device->icon }} text-lg"></i>
                        </div>
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="text-sm font-medium text-gray-800 dark:text-white">
                                    {{ $session->device->browser }} on {{ $session->device->os }}
                                </span>
                                @if($session->is_current)
                                <span class="px-2 py-0.5 text-[10px] font-medium bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400 rounded-full">CURRENT</span>
                                @endif
                            </div>
                            <div class="flex items-center gap-3 text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                                <span><i class="fas fa-map-marker-alt mr-1"></i>{{ $session->ip_address ?? 'Unknown IP' }}</span>
                                <span><i class="fas fa-{{ $session->device->device === 'Mobile' ? 'mobile-alt' : ($session->device->device === 'Tablet' ? 'tablet-alt' : 'desktop') }} mr-1"></i>{{ $session->device->device }}</span>
                                <span><i class="fas fa-clock mr-1"></i>{{ $session->last_activity_at->diffForHumans() }}</span>
                            </div>
                        </div>
                    </div>
                    <div>
                        @if($session->is_current)
                        <span class="text-xs text-green-500"><i class="fas fa-check-circle mr-1"></i>Active</span>
                        @else
                        <form action="{{ route('sessions.destroy', $session->id) }}" method="POST"
                              onsubmit="return confirm('Revoke this session?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="px-3 py-1.5 text-xs text-red-600 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-900/20 rounded-lg transition" title="Revoke">
                                <i class="fas fa-times mr-1"></i>Revoke
                            </button>
                        </form>
                        @endif
                    </div>
                </div>
                @endforeach
            </div>
        </div>
        @endforeach

        @if($groupedSessions->isEmpty())
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 px-6 py-12 text-center">
            <div class="w-16 h-16 bg-gray-100 dark:bg-gray-700 rounded-full flex items-center justify-center mx-auto mb-4">
                <i class="fas fa-shield-alt text-gray-400 text-2xl"></i>
            </div>
            <h4 class="text-gray-500 dark:text-gray-400 text-lg font-medium">No sessions found</h4>
            <p class="text-gray-400 dark:text-gray-500 text-sm mt-1">Session tracking requires database session driver.</p>
        </div>
        @endif
    </div>

    <!-- Info Box -->
    <div class="bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-800 rounded-xl p-4">
        <div class="flex items-start gap-3">
            <i class="fas fa-info-circle text-blue-500 mt-0.5"></i>
            <div class="text-sm text-blue-700 dark:text-blue-400">
                <p class="font-medium mb-1">About Session Management</p>
                <p>Sessions are tracked using the database driver. You can view all active sessions for users in your organization, revoke individual sessions, or force logout a user from all their devices.</p>
            </div>
        </div>
    </div>
</div>
@endsection
