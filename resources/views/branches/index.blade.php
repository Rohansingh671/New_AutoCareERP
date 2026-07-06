@extends('layouts.app')
@section('title', 'Branch Management')

@section('content')
<div x-data="branchManager()" class="space-y-6">
    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-white">Branch Management</h1>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Manage your company branches and locations</p>
        </div>
        <button @click="openAddModal()"
                class="inline-flex items-center gap-2 px-4 py-2.5 bg-primary-600 hover:bg-primary-700 text-white rounded-lg transition-colors shadow-sm">
            <i class="fas fa-plus"></i>
            <span>Add Branch</span>
        </button>
    </div>

    {{-- Stats Summary --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-lg bg-blue-100 dark:bg-blue-900/30 flex items-center justify-center">
                    <i class="fas fa-building text-blue-600 dark:text-blue-400"></i>
                </div>
                <div>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Total Branches</p>
                    <p class="text-xl font-bold text-gray-800 dark:text-white">{{ $totalBranches }}</p>
                </div>
            </div>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-lg bg-green-100 dark:bg-green-900/30 flex items-center justify-center">
                    <i class="fas fa-check-circle text-green-600 dark:text-green-400"></i>
                </div>
                <div>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Active Branches</p>
                    <p class="text-xl font-bold text-gray-800 dark:text-white">{{ $activeBranches }}</p>
                </div>
            </div>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-lg bg-yellow-100 dark:bg-yellow-900/30 flex items-center justify-center">
                    <i class="fas fa-star text-yellow-600 dark:text-yellow-400"></i>
                </div>
                <div>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Main Branch</p>
                    <p class="text-xl font-bold text-gray-800 dark:text-white">{{ $mainBranch?->name ?? 'Not Set' }}</p>
                </div>
            </div>
        </div>
    </div>

    {{-- Branches Table --}}
    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="bg-gray-50 dark:bg-gray-900/50 border-b border-gray-200 dark:border-gray-700">
                        <th class="px-6 py-3 text-left font-semibold text-gray-600 dark:text-gray-300">Name</th>
                        <th class="px-6 py-3 text-left font-semibold text-gray-600 dark:text-gray-300">Address</th>
                        <th class="px-6 py-3 text-left font-semibold text-gray-600 dark:text-gray-300">Phone</th>
                        <th class="px-6 py-3 text-left font-semibold text-gray-600 dark:text-gray-300">Email</th>
                        <th class="px-6 py-3 text-center font-semibold text-gray-600 dark:text-gray-300">Main</th>
                        <th class="px-6 py-3 text-center font-semibold text-gray-600 dark:text-gray-300">Active</th>
                        <th class="px-6 py-3 text-center font-semibold text-gray-600 dark:text-gray-300">Employees</th>
                        <th class="px-6 py-3 text-center font-semibold text-gray-600 dark:text-gray-300">Bills</th>
                        <th class="px-6 py-3 text-center font-semibold text-gray-600 dark:text-gray-300">Monthly Expenses</th>
                        <th class="px-6 py-3 text-right font-semibold text-gray-600 dark:text-gray-300">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                    @forelse($branches as $branch)
                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50 transition-colors">
                        <td class="px-6 py-4">
                            <span class="font-medium text-gray-800 dark:text-white">{{ $branch->name }}</span>
                        </td>
                        <td class="px-6 py-4 text-gray-600 dark:text-gray-300">{{ $branch->address ?? '-' }}</td>
                        <td class="px-6 py-4 text-gray-600 dark:text-gray-300">{{ $branch->phone ?? '-' }}</td>
                        <td class="px-6 py-4 text-gray-600 dark:text-gray-300">{{ $branch->email ?? '-' }}</td>
                        <td class="px-6 py-4 text-center">
                            @if($branch->is_main)
                                <span class="inline-flex items-center gap-1 px-2 py-1 bg-yellow-100 dark:bg-yellow-900/30 text-yellow-700 dark:text-yellow-400 rounded-full text-xs font-medium">
                                    <i class="fas fa-star text-xs"></i> Main
                                </span>
                            @else
                                <span class="text-gray-400">-</span>
                            @endif
                        </td>
                        <td class="px-6 py-4 text-center">
                            @if($branch->is_active)
                                <span class="inline-flex items-center gap-1 px-2 py-1 bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400 rounded-full text-xs font-medium">
                                    <i class="fas fa-check-circle text-xs"></i> Active
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1 px-2 py-1 bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-400 rounded-full text-xs font-medium">
                                    <i class="fas fa-times-circle text-xs"></i> Inactive
                                </span>
                            @endif
                        </td>
                        <td class="px-6 py-4 text-center">
                            <span class="inline-flex items-center justify-center min-w-[28px] h-7 bg-blue-100 dark:bg-blue-900/30 text-blue-700 dark:text-blue-400 rounded-full text-xs font-medium px-2">
                                {{ $branch->employees_count }}
                            </span>
                        </td>
                        <td class="px-6 py-4 text-center">
                            <span class="inline-flex items-center justify-center min-w-[28px] h-7 bg-purple-100 dark:bg-purple-900/30 text-purple-700 dark:text-purple-400 rounded-full text-xs font-medium px-2">
                                {{ $branch->bills_count }}
                            </span>
                        </td>
                        <td class="px-6 py-4 text-center">
                            <span class="font-medium text-gray-800 dark:text-white">Rs. {{ number_format($branch->monthly_expense_total, 2) }}</span>
                        </td>
                        <td class="px-6 py-4 text-right">
                            <div class="flex items-center justify-end gap-2">
                                <button @click="openEditModal({{ $branch->toJson() }})"
                                        class="p-2 text-blue-600 dark:text-blue-400 hover:bg-blue-50 dark:hover:bg-blue-900/20 rounded-lg transition-colors"
                                        title="Edit">
                                    <i class="fas fa-edit"></i>
                                </button>
                                @if(!$branch->is_main)
                                <form action="{{ route('branches.destroy', $branch) }}" method="POST"
                                      onsubmit="return confirm('Are you sure you want to delete this branch?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                            class="p-2 text-red-600 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-900/20 rounded-lg transition-colors"
                                            title="Delete">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                                @else
                                <button disabled
                                        class="p-2 text-gray-300 dark:text-gray-600 rounded-lg cursor-not-allowed"
                                        title="Cannot delete main branch">
                                    <i class="fas fa-trash"></i>
                                </button>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="10" class="px-6 py-12 text-center">
                            <div class="flex flex-col items-center">
                                <div class="w-16 h-16 bg-gray-100 dark:bg-gray-700 rounded-full flex items-center justify-center mb-4">
                                    <i class="fas fa-building text-2xl text-gray-400"></i>
                                </div>
                                <p class="text-gray-500 dark:text-gray-400 font-medium">No branches yet</p>
                                <p class="text-sm text-gray-400 dark:text-gray-500 mt-1">Create your first branch to get started</p>
                                <button @click="openAddModal()"
                                        class="mt-4 inline-flex items-center gap-2 px-4 py-2 bg-primary-600 hover:bg-primary-700 text-white rounded-lg transition-colors text-sm">
                                    <i class="fas fa-plus"></i>
                                    <span>Add Branch</span>
                                </button>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Add/Edit Modal --}}
    <div x-show="showModal" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4"
         x-transition:enter="ease-out duration-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
         x-transition:leave="ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0">
        {{-- Overlay --}}
        <div class="fixed inset-0 bg-black/50" @click="showModal = false"></div>

        {{-- Modal Content --}}
        <div class="relative bg-white dark:bg-gray-800 rounded-xl shadow-xl w-full max-w-lg border border-gray-200 dark:border-gray-700"
             x-transition:enter="ease-out duration-200" x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
             x-transition:leave="ease-in duration-150" x-transition:leave-start="opacity-100 scale-100" x-transition:leave-end="opacity-0 scale-95">
            <div class="flex items-center justify-between px-6 py-4 border-b border-gray-200 dark:border-gray-700">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white" x-text="editingBranch ? 'Edit Branch' : 'Add Branch'"></h3>
                <button @click="showModal = false" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-300">
                    <i class="fas fa-times"></i>
                </button>
            </div>

            <form :action="editingBranch ? '{{ url('branches') }}/' + editingBranch.id : '{{ route('branches.store') }}'" method="POST" class="p-6 space-y-4">
                @csrf
                <template x-if="editingBranch">
                    <input type="hidden" name="_method" value="PUT">
                </template>

                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Branch Name <span class="text-red-500">*</span></label>
                    <input type="text" name="name" x-model="form.name" required
                           class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                           placeholder="e.g., Main Office">
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Address</label>
                    <textarea name="address" x-model="form.address" rows="2"
                              class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                              placeholder="Branch address"></textarea>
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Phone</label>
                        <input type="text" name="phone" x-model="form.phone"
                               class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                               placeholder="Phone number">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Email</label>
                        <input type="email" name="email" x-model="form.email"
                               class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                               placeholder="branch@example.com">
                    </div>
                </div>

                <div class="flex items-center gap-6">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="hidden" name="is_main" value="0">
                        <input type="checkbox" name="is_main" value="1" x-model="form.is_main"
                               class="w-4 h-4 text-primary-600 border-gray-300 dark:border-gray-600 rounded focus:ring-primary-500">
                        <span class="text-sm text-gray-700 dark:text-gray-300">Set as Main Branch</span>
                    </label>
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="hidden" name="is_active" value="0">
                        <input type="checkbox" name="is_active" value="1" x-model="form.is_active"
                               class="w-4 h-4 text-primary-600 border-gray-300 dark:border-gray-600 rounded focus:ring-primary-500">
                        <span class="text-sm text-gray-700 dark:text-gray-300">Active</span>
                    </label>
                </div>

                <div class="flex justify-end gap-3 pt-4 border-t border-gray-200 dark:border-gray-700">
                    <button type="button" @click="showModal = false"
                            class="px-4 py-2 text-gray-700 dark:text-gray-300 bg-gray-100 dark:bg-gray-700 hover:bg-gray-200 dark:hover:bg-gray-600 rounded-lg transition-colors">
                        Cancel
                    </button>
                    <button type="submit"
                            class="px-4 py-2 bg-primary-600 hover:bg-primary-700 text-white rounded-lg transition-colors">
                        <span x-text="editingBranch ? 'Update Branch' : 'Create Branch'"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
function branchManager() {
    return {
        showModal: false,
        editingBranch: null,
        form: {
            name: '',
            address: '',
            phone: '',
            email: '',
            is_main: false,
            is_active: true,
        },

        openAddModal() {
            this.editingBranch = null;
            this.form = {
                name: '',
                address: '',
                phone: '',
                email: '',
                is_main: false,
                is_active: true,
            };
            this.showModal = true;
        },

        openEditModal(branch) {
            this.editingBranch = branch;
            this.form = {
                name: branch.name || '',
                address: branch.address || '',
                phone: branch.phone || '',
                email: branch.email || '',
                is_main: branch.is_main ? true : false,
                is_active: branch.is_active ? true : false,
            };
            this.showModal = true;
        },
    };
}
</script>
@endpush
@endsection
