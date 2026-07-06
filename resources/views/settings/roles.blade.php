@extends('layouts.app')

@section('title', 'Manage Roles & Permissions')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-white">Roles & Permissions</h1>
            <p class="text-gray-500 dark:text-gray-400">Define what each role can access in the system</p>
        </div>
        <div class="flex items-center gap-3">
            <a href="{{ route('settings.users.index') }}" 
               @if(!request()->get('_tab'))
               @click.prevent="if(window.parent !== window) { window.parent.postMessage({ type: 'openTab', url: '{{ route('settings.users.index') }}', title: 'Users', icon: 'fa-users' }, '*'); } else { window.location.href='{{ route('settings.users.index') }}'; }"
               @endif
               class="px-4 py-2 bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300 rounded-lg hover:bg-gray-200 dark:hover:bg-gray-600 transition-colors">
                <i class="fas fa-users mr-2"></i>Back to Users
            </a>
            <button onclick="document.getElementById('createRoleModal').classList.remove('hidden')" 
                    class="px-4 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors">
                <i class="fas fa-plus mr-2"></i>Create Custom Role
            </button>
        </div>
    </div>

    <!-- Roles List -->
    <div class="space-y-4">
        @foreach($roles as $role)
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden"
             x-data="{ expanded: false }">
            {{-- Role Header --}}
            <div class="flex items-center justify-between px-6 py-4 cursor-pointer hover:bg-gray-50 dark:hover:bg-gray-700/30 transition-colors"
                 @click="expanded = !expanded">
                <div class="flex items-center gap-4">
                    <div class="w-10 h-10 rounded-lg flex items-center justify-center
                        @if($role->is_owner) bg-primary-100 dark:bg-primary-900/30
                        @elseif($role->slug === 'admin') bg-purple-100 dark:bg-purple-900/30
                        @elseif($role->slug === 'account-manager') bg-blue-100 dark:bg-blue-900/30
                        @elseif($role->slug === 'store-manager') bg-green-100 dark:bg-green-900/30
                        @elseif($role->slug === 'sales-staff') bg-yellow-100 dark:bg-yellow-900/30
                        @else bg-gray-100 dark:bg-gray-600
                        @endif">
                        @if($role->is_owner)
                            <i class="fas fa-crown text-primary-600"></i>
                        @elseif($role->slug === 'admin')
                            <i class="fas fa-user-shield text-purple-600"></i>
                        @elseif($role->slug === 'account-manager')
                            <i class="fas fa-calculator text-blue-600"></i>
                        @elseif($role->slug === 'store-manager')
                            <i class="fas fa-store text-green-600"></i>
                        @elseif($role->slug === 'sales-staff')
                            <i class="fas fa-cash-register text-yellow-600"></i>
                        @else
                            <i class="fas fa-user-tag text-gray-600 dark:text-gray-300"></i>
                        @endif
                    </div>
                    <div>
                        <div class="flex items-center gap-2">
                            <h3 class="font-semibold text-gray-800 dark:text-white">{{ $role->name }}</h3>
                            @if($role->is_predefined)
                                <span class="text-[10px] bg-gray-100 dark:bg-gray-600 text-gray-500 dark:text-gray-300 px-1.5 py-0.5 rounded font-medium">BUILT-IN</span>
                            @else
                                <span class="text-[10px] bg-blue-100 dark:bg-blue-900/30 text-blue-600 dark:text-blue-400 px-1.5 py-0.5 rounded font-medium">CUSTOM</span>
                            @endif
                        </div>
                        <p class="text-sm text-gray-500 dark:text-gray-400">{{ $role->description }}</p>
                    </div>
                </div>
                <div class="flex items-center gap-4">
                    <span class="text-sm text-gray-500 dark:text-gray-400">
                        <i class="fas fa-users mr-1"></i>{{ $role->users_count }} {{ \Illuminate\Support\Str::plural('user', $role->users_count) }}
                    </span>
                    @if($role->is_owner)
                        <span class="text-xs text-primary-500 font-medium">All Permissions</span>
                    @else
                        <span class="text-xs text-gray-400">{{ $role->permissions->count() }} permissions</span>
                    @endif
                    <i class="fas fa-chevron-down text-gray-400 transition-transform duration-200" :class="{ 'rotate-180': expanded }"></i>
                </div>
            </div>

            {{-- Role Details (expandable) --}}
            <div x-show="expanded" x-transition class="border-t border-gray-100 dark:border-gray-700">
                @if($role->is_owner)
                    <div class="px-6 py-4 bg-primary-50 dark:bg-primary-900/10">
                        <p class="text-sm text-primary-700 dark:text-primary-400">
                            <i class="fas fa-crown mr-1"></i>
                            The Owner role has <strong>full access</strong> to all features. This cannot be modified.
                        </p>
                    </div>
                @else
                    <form action="{{ route('settings.roles.update', $role) }}" method="POST">
                        @csrf
                        @method('PUT')
                        
                        @if(!$role->is_predefined || $role->company_id)
                        <div class="px-6 pt-4 grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Role Name</label>
                                <input type="text" name="name" value="{{ $role->name }}" required
                                       class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Description</label>
                                <input type="text" name="description" value="{{ $role->description }}"
                                       class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                            </div>
                        </div>
                        @endif

                        <div class="px-6 py-4">
                            <h4 class="font-medium text-gray-800 dark:text-white mb-3">
                                <i class="fas fa-key text-primary-500 mr-1"></i>Permissions
                            </h4>

                            @php $rolePermIds = $role->permissions->pluck('id')->toArray(); @endphp

                            <div class="space-y-4">
                                @foreach($permissions as $group => $perms)
                                <div class="border border-gray-200 dark:border-gray-600 rounded-lg overflow-hidden">
                                    <div class="bg-gray-50 dark:bg-gray-700/50 px-4 py-2 flex items-center justify-between"
                                         x-data="{ 
                                            checkAll() { 
                                                const checkboxes = this.$el.parentElement.querySelectorAll('input[type=checkbox]');
                                                const allChecked = [...checkboxes].every(c => c.checked);
                                                checkboxes.forEach(c => c.checked = !allChecked);
                                            }
                                         }">
                                        <span class="text-sm font-semibold text-gray-700 dark:text-gray-300">{{ $group }}</span>
                                        <button type="button" @click="checkAll()" class="text-xs text-primary-500 hover:text-primary-600">Toggle All</button>
                                    </div>
                                    <div class="px-4 py-3 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2">
                                        @foreach($perms as $perm)
                                        <label class="flex items-center gap-2 p-1.5 rounded hover:bg-gray-50 dark:hover:bg-gray-700/30 cursor-pointer">
                                            <input type="checkbox" name="permissions[]" value="{{ $perm['id'] }}"
                                                   {{ in_array($perm['id'], $rolePermIds) ? 'checked' : '' }}
                                                   class="rounded border-gray-300 dark:border-gray-600 text-primary-500 focus:ring-primary-500">
                                            <span class="text-sm text-gray-700 dark:text-gray-300">{{ $perm['label'] }}</span>
                                        </label>
                                        @endforeach
                                    </div>
                                </div>
                                @endforeach
                            </div>
                        </div>

                        <div class="px-6 py-4 bg-gray-50 dark:bg-gray-700/30 border-t border-gray-100 dark:border-gray-700 flex items-center justify-between">
                            <div>
                                @if(!$role->is_predefined && $role->users_count === 0)
                                <form action="{{ route('settings.roles.destroy', $role) }}" method="POST" class="inline"
                                      onsubmit="return confirm('Delete this role? This cannot be undone.')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-sm text-red-500 hover:text-red-600">
                                        <i class="fas fa-trash mr-1"></i>Delete Role
                                    </button>
                                </form>
                                @elseif(!$role->is_predefined)
                                <span class="text-xs text-gray-400">Cannot delete: {{ $role->users_count }} users assigned</span>
                                @endif
                            </div>
                            <button type="submit" class="px-6 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors">
                                <i class="fas fa-save mr-1"></i>Save Permissions
                            </button>
                        </div>
                    </form>
                @endif
            </div>
        </div>
        @endforeach
    </div>
</div>

{{-- ============== CREATE ROLE MODAL ============== --}}
<div id="createRoleModal" class="hidden fixed inset-0 z-50 overflow-y-auto">
    <div class="flex items-center justify-center min-h-screen px-4 py-8">
        <div class="fixed inset-0 bg-black/50" onclick="document.getElementById('createRoleModal').classList.add('hidden')"></div>
        <div class="relative bg-white dark:bg-gray-800 rounded-2xl shadow-xl max-w-2xl w-full p-6 z-10 max-h-[90vh] overflow-y-auto">
            <div class="flex items-center justify-between mb-6">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white">
                    <i class="fas fa-user-shield text-primary-500 mr-2"></i>Create Custom Role
                </h3>
                <button onclick="document.getElementById('createRoleModal').classList.add('hidden')" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-300">
                    <i class="fas fa-times text-xl"></i>
                </button>
            </div>
            <form action="{{ route('settings.roles.store') }}" method="POST" class="space-y-4">
                @csrf
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Role Name *</label>
                        <input type="text" name="name" required placeholder="e.g., Cashier"
                               class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Description</label>
                        <input type="text" name="description" placeholder="What this role does..."
                               class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                    </div>
                </div>

                <div>
                    <h4 class="font-medium text-gray-800 dark:text-white mb-3">
                        <i class="fas fa-key text-primary-500 mr-1"></i>Select Permissions
                    </h4>
                    <div class="space-y-3">
                        @foreach($permissions as $group => $perms)
                        <div class="border border-gray-200 dark:border-gray-600 rounded-lg overflow-hidden">
                            <div class="bg-gray-50 dark:bg-gray-700/50 px-4 py-2 flex items-center justify-between"
                                 x-data="{
                                    checkAll() {
                                        const checkboxes = this.$el.parentElement.querySelectorAll('input[type=checkbox]');
                                        const allChecked = [...checkboxes].every(c => c.checked);
                                        checkboxes.forEach(c => c.checked = !allChecked);
                                    }
                                 }">
                                <span class="text-sm font-semibold text-gray-700 dark:text-gray-300">{{ $group }}</span>
                                <button type="button" @click="checkAll()" class="text-xs text-primary-500 hover:text-primary-600">Toggle All</button>
                            </div>
                            <div class="px-4 py-3 grid grid-cols-1 sm:grid-cols-2 gap-2">
                                @foreach($perms as $perm)
                                <label class="flex items-center gap-2 p-1.5 rounded hover:bg-gray-50 dark:hover:bg-gray-700/30 cursor-pointer">
                                    <input type="checkbox" name="permissions[]" value="{{ $perm['id'] }}"
                                           class="rounded border-gray-300 dark:border-gray-600 text-primary-500 focus:ring-primary-500">
                                    <span class="text-sm text-gray-700 dark:text-gray-300">{{ $perm['label'] }}</span>
                                </label>
                                @endforeach
                            </div>
                        </div>
                        @endforeach
                    </div>
                </div>

                <div class="flex justify-end gap-3 pt-2">
                    <button type="button" onclick="document.getElementById('createRoleModal').classList.add('hidden')"
                            class="px-4 py-2 border border-gray-200 dark:border-gray-600 text-gray-700 dark:text-gray-300 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                        Cancel
                    </button>
                    <button type="submit" class="px-6 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors">
                        <i class="fas fa-plus mr-1"></i>Create Role
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
