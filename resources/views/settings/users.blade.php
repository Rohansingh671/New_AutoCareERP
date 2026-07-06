@extends('layouts.app')

@section('title', 'User Management')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-white">User Management</h1>
            <p class="text-gray-500 dark:text-gray-400">Create and manage users who can access your account</p>
        </div>
        <div class="flex items-center gap-3">
            <a href="{{ route('settings.roles.index') }}" 
               @if(!request()->get('_tab'))
               @click.prevent="if(window.parent !== window) { window.parent.postMessage({ type: 'openTab', url: '{{ route('settings.roles.index') }}', title: 'Manage Roles', icon: 'fa-user-shield' }, '*'); } else { window.location.href='{{ route('settings.roles.index') }}'; }"
               @endif
               class="px-4 py-2 bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300 rounded-lg hover:bg-gray-200 dark:hover:bg-gray-600 transition-colors">
                <i class="fas fa-user-shield mr-2"></i>Manage Roles
            </a>
            <button onclick="document.getElementById('createUserModal').classList.remove('hidden')" 
                    class="px-4 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors">
                <i class="fas fa-plus mr-2"></i>Create User
            </button>
        </div>
    </div>

    <!-- Stats Cards -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
        <div class="bg-white dark:bg-gray-800 rounded-xl p-4 shadow-sm border border-gray-100 dark:border-gray-700">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 bg-blue-100 dark:bg-blue-900/30 rounded-lg flex items-center justify-center">
                    <i class="fas fa-users text-blue-600"></i>
                </div>
                <div>
                    <p class="text-2xl font-bold text-gray-800 dark:text-white">{{ $users->count() }}</p>
                    <p class="text-xs text-gray-500 dark:text-gray-400">Total Users</p>
                </div>
            </div>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl p-4 shadow-sm border border-gray-100 dark:border-gray-700">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 bg-green-100 dark:bg-green-900/30 rounded-lg flex items-center justify-center">
                    <i class="fas fa-check-circle text-green-600"></i>
                </div>
                <div>
                    <p class="text-2xl font-bold text-gray-800 dark:text-white">{{ $users->where('is_active', true)->count() }}</p>
                    <p class="text-xs text-gray-500 dark:text-gray-400">Active Users</p>
                </div>
            </div>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl p-4 shadow-sm border border-gray-100 dark:border-gray-700">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 bg-red-100 dark:bg-red-900/30 rounded-lg flex items-center justify-center">
                    <i class="fas fa-ban text-red-600"></i>
                </div>
                <div>
                    <p class="text-2xl font-bold text-gray-800 dark:text-white">{{ $users->where('is_active', false)->count() }}</p>
                    <p class="text-xs text-gray-500 dark:text-gray-400">Inactive Users</p>
                </div>
            </div>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl p-4 shadow-sm border border-gray-100 dark:border-gray-700">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 bg-purple-100 dark:bg-purple-900/30 rounded-lg flex items-center justify-center">
                    <i class="fas fa-user-shield text-purple-600"></i>
                </div>
                <div>
                    <p class="text-2xl font-bold text-gray-800 dark:text-white">{{ $roles->count() }}</p>
                    <p class="text-xs text-gray-500 dark:text-gray-400">Roles Available</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Users Table -->
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr class="bg-gray-50 dark:bg-gray-700/50">
                        <th class="text-left px-6 py-3 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">User</th>
                        <th class="text-left px-6 py-3 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">Role</th>
                        @if($branches->count() > 0)
                        <th class="text-left px-6 py-3 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">Branch</th>
                        @endif
                        <th class="text-left px-6 py-3 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">Status</th>
                        <th class="text-left px-6 py-3 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">Created</th>
                        <th class="text-right px-6 py-3 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    @forelse($users as $u)
                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/30 transition-colors">
                        <td class="px-6 py-4">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-full flex items-center justify-center text-white font-bold text-sm
                                    {{ $u->isOwner() ? 'bg-primary-500' : ($u->is_active ? 'bg-blue-500' : 'bg-gray-400') }}">
                                    {{ strtoupper(substr($u->name, 0, 2)) }}
                                </div>
                                <div>
                                    <p class="font-medium text-gray-800 dark:text-white">
                                        {{ $u->name }}
                                        @if($u->id === auth()->id())
                                            <span class="text-xs text-primary-500 ml-1">(You)</span>
                                        @endif
                                    </p>
                                    <p class="text-sm text-gray-500 dark:text-gray-400">{{ $u->email }}</p>
                                    @if($u->phone)
                                        <p class="text-xs text-gray-400 dark:text-gray-500">{{ $u->phone }}</p>
                                    @endif
                                </div>
                            </div>
                        </td>
                        <td class="px-6 py-4">
                            @if($u->role)
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium
                                    @if($u->role->is_owner) bg-primary-100 text-primary-700 dark:bg-primary-900/30 dark:text-primary-400
                                    @elseif($u->role->slug === 'admin') bg-purple-100 text-purple-700 dark:bg-purple-900/30 dark:text-purple-400
                                    @elseif($u->role->slug === 'account-manager') bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-400
                                    @elseif($u->role->slug === 'store-manager') bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-400
                                    @elseif($u->role->slug === 'sales-staff') bg-yellow-100 text-yellow-700 dark:bg-yellow-900/30 dark:text-yellow-400
                                    @else bg-gray-100 text-gray-700 dark:bg-gray-600 dark:text-gray-300
                                    @endif">
                                    <i class="fas {{ $u->role->is_owner ? 'fa-crown' : 'fa-user-tag' }} mr-1 text-[10px]"></i>
                                    {{ $u->role->name }}
                                </span>
                            @else
                                <span class="text-sm text-gray-400 italic">No role</span>
                            @endif
                        </td>
                        @if($branches->count() > 0)
                        <td class="px-6 py-4">
                            @if($u->branch)
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium bg-indigo-100 text-indigo-700 dark:bg-indigo-900/30 dark:text-indigo-400">
                                    <i class="fas fa-building mr-1 text-[10px]"></i>{{ $u->branch->name }}
                                </span>
                            @else
                                <span class="text-xs text-gray-400 italic">All Branches</span>
                            @endif
                        </td>
                        @endif
                        <td class="px-6 py-4">
                            @if($u->is_active !== false)
                                <span class="inline-flex items-center gap-1 text-green-600 dark:text-green-400 text-sm">
                                    <span class="w-2 h-2 bg-green-500 rounded-full"></span> Active
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1 text-red-500 dark:text-red-400 text-sm">
                                    <span class="w-2 h-2 bg-red-500 rounded-full"></span> Inactive
                                </span>
                            @endif
                        </td>
                        <td class="px-6 py-4 text-sm text-gray-500 dark:text-gray-400">
                            {{ display_date($u->created_at) }}
                        </td>
                        <td class="px-6 py-4">
                            <div class="flex items-center justify-end gap-2">
                                @if(!$u->isOwner() && $u->id !== auth()->id())
                                    {{-- Edit button --}}
                                    <button onclick="openEditModal({{ $u->id }}, '{{ addslashes($u->name) }}', '{{ $u->email }}', '{{ $u->phone }}', {{ $u->role_id ?? 'null' }}, {{ $u->is_active ? 'true' : 'false' }}, {{ $u->branch_id ?? 'null' }})"
                                            class="p-2 text-blue-500 hover:bg-blue-50 dark:hover:bg-blue-900/20 rounded-lg transition-colors" title="Edit">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    {{-- Toggle active --}}
                                    <form action="{{ route('settings.users.toggle', $u) }}" method="POST" class="inline">
                                        @csrf
                                        <button type="submit" class="p-2 {{ $u->is_active ? 'text-yellow-500 hover:bg-yellow-50 dark:hover:bg-yellow-900/20' : 'text-green-500 hover:bg-green-50 dark:hover:bg-green-900/20' }} rounded-lg transition-colors"
                                                title="{{ $u->is_active ? 'Deactivate' : 'Activate' }}">
                                            <i class="fas {{ $u->is_active ? 'fa-user-slash' : 'fa-user-check' }}"></i>
                                        </button>
                                    </form>
                                    {{-- Delete --}}
                                    <form action="{{ route('settings.users.destroy', $u) }}" method="POST" class="inline"
                                          onsubmit="return confirm('Are you sure you want to delete this user? This cannot be undone.')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="p-2 text-red-500 hover:bg-red-50 dark:hover:bg-red-900/20 rounded-lg transition-colors" title="Delete">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                @elseif($u->isOwner())
                                    <span class="text-xs text-gray-400 dark:text-gray-500 italic">Owner</span>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="px-6 py-12 text-center">
                            <div class="flex flex-col items-center">
                                <i class="fas fa-users text-4xl text-gray-300 dark:text-gray-600 mb-3"></i>
                                <p class="text-gray-500 dark:text-gray-400 font-medium">No users yet</p>
                                <p class="text-gray-400 dark:text-gray-500 text-sm">Create your first user to get started</p>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Predefined Roles Info -->
    <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
        <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">
            <i class="fas fa-info-circle text-blue-500 mr-2"></i>Predefined Roles
        </h3>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            @foreach($roles as $role)
            <div class="border border-gray-200 dark:border-gray-600 rounded-lg p-4 {{ $role->is_owner ? 'bg-primary-50 dark:bg-primary-900/10 border-primary-200 dark:border-primary-800' : '' }}">
                <div class="flex items-center gap-2 mb-2">
                    @if($role->is_owner)
                        <i class="fas fa-crown text-primary-500"></i>
                    @elseif($role->slug === 'admin')
                        <i class="fas fa-user-shield text-purple-500"></i>
                    @elseif($role->slug === 'account-manager')
                        <i class="fas fa-calculator text-blue-500"></i>
                    @elseif($role->slug === 'store-manager')
                        <i class="fas fa-store text-green-500"></i>
                    @elseif($role->slug === 'sales-staff')
                        <i class="fas fa-cash-register text-yellow-500"></i>
                    @else
                        <i class="fas fa-user-tag text-gray-500"></i>
                    @endif
                    <h4 class="font-semibold text-gray-800 dark:text-white">{{ $role->name }}</h4>
                    @if($role->is_predefined)
                        <span class="text-[10px] bg-gray-100 dark:bg-gray-600 text-gray-500 dark:text-gray-300 px-1.5 py-0.5 rounded">Built-in</span>
                    @else
                        <span class="text-[10px] bg-blue-100 dark:bg-blue-900/30 text-blue-600 dark:text-blue-400 px-1.5 py-0.5 rounded">Custom</span>
                    @endif
                </div>
                <p class="text-sm text-gray-500 dark:text-gray-400">{{ $role->description }}</p>
            </div>
            @endforeach
        </div>
    </div>
</div>

{{-- ============== CREATE USER MODAL ============== --}}
<div id="createUserModal" class="hidden fixed inset-0 z-50 overflow-y-auto" x-data>
    <div class="flex items-center justify-center min-h-screen px-4">
        <div class="fixed inset-0 bg-black/50" onclick="document.getElementById('createUserModal').classList.add('hidden')"></div>
        <div class="relative bg-white dark:bg-gray-800 rounded-2xl shadow-xl max-w-lg w-full p-6 z-10">
            <div class="flex items-center justify-between mb-6">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white">
                    <i class="fas fa-user-plus text-primary-500 mr-2"></i>Create New User
                </h3>
                <button onclick="document.getElementById('createUserModal').classList.add('hidden')" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-300">
                    <i class="fas fa-times text-xl"></i>
                </button>
            </div>
            <form action="{{ route('settings.users.store') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Full Name *</label>
                    <input type="text" name="name" required placeholder="e.g., Ram Sharma"
                           class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Email Address *</label>
                    <input type="email" name="email" required placeholder="e.g., ram@company.com"
                           class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                    <p class="text-xs text-gray-400 mt-1">This will be their login email</p>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Phone</label>
                    <input type="text" name="phone" placeholder="e.g., 9800000000"
                           class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Role *</label>
                    <select name="role_id" required
                            class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                        <option value="">Select a role...</option>
                        @foreach($roles->where('is_owner', false) as $role)
                            <option value="{{ $role->id }}">{{ $role->name }} — {{ $role->description }}</option>
                        @endforeach
                    </select>
                </div>
                @if($branches->count() > 1)
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Branch</label>
                    <select name="branch_id"
                            class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                        <option value="">All Branches (No restriction)</option>
                        @foreach($branches as $branch)
                            <option value="{{ $branch->id }}">{{ $branch->name }}</option>
                        @endforeach
                    </select>
                    <p class="text-xs text-gray-400 mt-1">Restrict this user to a specific branch</p>
                </div>
                @endif
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Password *</label>
                        <input type="password" name="password" required minlength="8"
                               class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Confirm Password *</label>
                        <input type="password" name="password_confirmation" required minlength="8"
                               class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                    </div>
                </div>
                <div class="bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-800 rounded-lg p-3">
                    <p class="text-sm text-blue-700 dark:text-blue-400">
                        <i class="fas fa-info-circle mr-1"></i>
                        The user will be able to login at the same URL with their email and password. They will only see modules their role allows.
                    </p>
                </div>
                <div class="flex justify-end gap-3 pt-2">
                    <button type="button" onclick="document.getElementById('createUserModal').classList.add('hidden')"
                            class="px-4 py-2 border border-gray-200 dark:border-gray-600 text-gray-700 dark:text-gray-300 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                        Cancel
                    </button>
                    <button type="submit" class="px-6 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors">
                        <i class="fas fa-user-plus mr-1"></i>Create User
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- ============== EDIT USER MODAL ============== --}}
<div id="editUserModal" class="hidden fixed inset-0 z-50 overflow-y-auto">
    <div class="flex items-center justify-center min-h-screen px-4">
        <div class="fixed inset-0 bg-black/50" onclick="document.getElementById('editUserModal').classList.add('hidden')"></div>
        <div class="relative bg-white dark:bg-gray-800 rounded-2xl shadow-xl max-w-lg w-full p-6 z-10">
            <div class="flex items-center justify-between mb-6">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white">
                    <i class="fas fa-user-edit text-blue-500 mr-2"></i>Edit User
                </h3>
                <button onclick="document.getElementById('editUserModal').classList.add('hidden')" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-300">
                    <i class="fas fa-times text-xl"></i>
                </button>
            </div>
            <form id="editUserForm" method="POST" class="space-y-4">
                @csrf
                @method('PUT')
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Full Name *</label>
                    <input type="text" name="name" id="editName" required
                           class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Email Address *</label>
                    <input type="email" name="email" id="editEmail" required
                           class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Phone</label>
                    <input type="text" name="phone" id="editPhone"
                           class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Role *</label>
                    <select name="role_id" id="editRoleId" required
                            class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                        @foreach($roles->where('is_owner', false) as $role)
                            <option value="{{ $role->id }}">{{ $role->name }}</option>
                        @endforeach
                    </select>
                </div>
                @if($branches->count() > 1)
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Branch</label>
                    <select name="branch_id" id="editBranchId"
                            class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                        <option value="">All Branches (No restriction)</option>
                        @foreach($branches as $branch)
                            <option value="{{ $branch->id }}">{{ $branch->name }}</option>
                        @endforeach
                    </select>
                </div>
                @endif
                <div>
                    <label class="flex items-center gap-2">
                        <input type="checkbox" name="is_active" id="editIsActive" value="1"
                               class="rounded border-gray-300 dark:border-gray-600 text-primary-500 focus:ring-primary-500">
                        <span class="text-sm font-medium text-gray-700 dark:text-gray-300">Account is active</span>
                    </label>
                </div>
                <div class="border-t border-gray-200 dark:border-gray-600 pt-4">
                    <p class="text-sm text-gray-500 dark:text-gray-400 mb-3">
                        <i class="fas fa-key mr-1"></i>Change password (leave blank to keep current)
                    </p>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">New Password</label>
                            <input type="password" name="password" minlength="8"
                                   class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Confirm Password</label>
                            <input type="password" name="password_confirmation" minlength="8"
                                   class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                        </div>
                    </div>
                </div>
                <div class="flex justify-end gap-3 pt-2">
                    <button type="button" onclick="document.getElementById('editUserModal').classList.add('hidden')"
                            class="px-4 py-2 border border-gray-200 dark:border-gray-600 text-gray-700 dark:text-gray-300 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                        Cancel
                    </button>
                    <button type="submit" class="px-6 py-2 bg-blue-500 text-white rounded-lg hover:bg-blue-600 transition-colors">
                        <i class="fas fa-save mr-1"></i>Update User
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function openEditModal(id, name, email, phone, roleId, isActive, branchId) {
    const form = document.getElementById('editUserForm');
    form.action = '{{ route("settings.users.update", ":id") }}'.replace(':id', id);
    
    document.getElementById('editName').value = name;
    document.getElementById('editEmail').value = email;
    document.getElementById('editPhone').value = phone || '';
    document.getElementById('editRoleId').value = roleId;
    document.getElementById('editIsActive').checked = isActive;
    
    const branchSelect = document.getElementById('editBranchId');
    if (branchSelect) {
        branchSelect.value = branchId || '';
    }
    
    document.getElementById('editUserModal').classList.remove('hidden');
}
</script>
@endpush
