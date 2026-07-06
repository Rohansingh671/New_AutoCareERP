@extends('layouts.app')
@section('title', 'Branch Access')

@section('content')
<div x-data="branchAccessManager()" class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-white">Branch Access</h1>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Manage branch URLs and open any branch with one-click login</p>
        </div>
        <button @click="openAddModal()"
                class="inline-flex items-center gap-2 px-4 py-2.5 bg-primary-600 hover:bg-primary-700 text-white rounded-lg transition-colors shadow-sm">
            <i class="fas fa-plus"></i>
            <span>Add Branch</span>
        </button>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
        @forelse($branchAccesses as $access)
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5 shadow-sm">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h3 class="text-lg font-semibold text-gray-800 dark:text-white">{{ $access->name }}</h3>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">URL</p>
                    <a href="{{ $access->url }}" target="_blank" rel="noopener"
                       class="text-sm text-primary-600 dark:text-primary-400 break-all">
                        {{ $access->url }}
                    </a>
                </div>
                <span class="inline-flex items-center gap-1 px-2 py-1 bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400 rounded-full text-xs font-medium">
                    <i class="fas fa-bolt text-xs"></i> Auto Login
                </span>
            </div>

            <div class="mt-4 space-y-2 text-sm text-gray-600 dark:text-gray-300">
                <div>
                    <span class="text-gray-500 dark:text-gray-400">Login ID:</span>
                    <span class="font-medium text-gray-800 dark:text-white">{{ $access->username }}</span>
                </div>
                <div>
                    <span class="text-gray-500 dark:text-gray-400">Remarks:</span>
                    <span class="font-medium text-gray-800 dark:text-white">{{ $access->remarks ?: '-' }}</span>
                </div>
            </div>

            <div class="mt-4 flex items-center gap-2">
                <a href="{{ route('branch-access.open', $access) }}" target="_blank" rel="noopener"
                   class="inline-flex items-center gap-2 px-3 py-2 bg-primary-600 hover:bg-primary-700 text-white rounded-lg text-sm transition-colors">
                    <i class="fas fa-external-link-alt text-xs"></i>
                    <span>Open</span>
                </a>
                <button @click="openEditModal({{ $access->toJson() }})"
                        class="inline-flex items-center gap-2 px-3 py-2 bg-blue-50 dark:bg-blue-900/20 text-blue-600 dark:text-blue-400 rounded-lg text-sm transition-colors hover:bg-blue-100 dark:hover:bg-blue-900/30">
                    <i class="fas fa-edit text-xs"></i>
                    <span>Edit</span>
                </button>
                <form action="{{ route('branch-access.destroy', $access) }}" method="POST"
                      onsubmit="return confirm('Are you sure you want to delete this branch access?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit"
                            class="inline-flex items-center gap-2 px-3 py-2 bg-red-50 dark:bg-red-900/20 text-red-600 dark:text-red-400 rounded-lg text-sm transition-colors hover:bg-red-100 dark:hover:bg-red-900/30">
                        <i class="fas fa-trash text-xs"></i>
                        <span>Delete</span>
                    </button>
                </form>
            </div>
        </div>
        @empty
        <div class="col-span-full">
            <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-10 text-center">
                <div class="w-16 h-16 bg-gray-100 dark:bg-gray-700 rounded-full flex items-center justify-center mx-auto mb-4">
                    <i class="fas fa-link text-2xl text-gray-400"></i>
                </div>
                <p class="text-gray-600 dark:text-gray-300 font-medium">No branch access records yet</p>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Add your first branch to enable one-click access</p>
                <button @click="openAddModal()"
                        class="mt-4 inline-flex items-center gap-2 px-4 py-2 bg-primary-600 hover:bg-primary-700 text-white rounded-lg transition-colors text-sm">
                    <i class="fas fa-plus"></i>
                    <span>Add Branch</span>
                </button>
            </div>
        </div>
        @endforelse
    </div>

    <div x-show="showModal" x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4"
         x-transition:enter="ease-out duration-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
         x-transition:leave="ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0">
        <div class="fixed inset-0 bg-black/50" @click="showModal = false"></div>

        <div class="relative bg-white dark:bg-gray-800 rounded-xl shadow-xl w-full max-w-lg border border-gray-200 dark:border-gray-700"
             x-transition:enter="ease-out duration-200" x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
             x-transition:leave="ease-in duration-150" x-transition:leave-start="opacity-100 scale-100" x-transition:leave-end="opacity-0 scale-95">
            <div class="flex items-center justify-between px-6 py-4 border-b border-gray-200 dark:border-gray-700">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white" x-text="editingAccess ? 'Edit Branch Access' : 'Add Branch Access'"></h3>
                <button @click="showModal = false" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-300">
                    <i class="fas fa-times"></i>
                </button>
            </div>

            <form :action="editingAccess ? '{{ url('branch-access') }}/' + editingAccess.id : '{{ route('branch-access.store') }}'" method="POST" class="p-6 space-y-4">
                @csrf
                <template x-if="editingAccess">
                    <input type="hidden" name="_method" value="PUT">
                </template>

                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Branch Name <span class="text-red-500">*</span></label>
                    <input type="text" name="name" x-model="form.name" required
                           class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                           placeholder="e.g., Kathmandu HQ">
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">URL <span class="text-red-500">*</span></label>
                    <input type="url" name="url" x-model="form.url" required
                           class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                           placeholder="https://branch.example.com">
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Must use HTTPS.</p>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Username (Email) <span class="text-red-500">*</span></label>
                    <input type="email" name="username" x-model="form.username" required
                           class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                           placeholder="admin@company.com">
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Password <span class="text-red-500" x-show="!editingAccess">*</span></label>
                    <input type="password" name="password" x-model="form.password"
                           :required="!editingAccess"
                           class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                           placeholder="" :placeholder="editingAccess ? 'Leave blank to keep existing password' : 'Enter password'">
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Remarks</label>
                    <textarea name="remarks" x-model="form.remarks" rows="2"
                              class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                              placeholder="Optional notes about this branch"></textarea>
                </div>

                <div class="flex justify-end gap-3 pt-4 border-t border-gray-200 dark:border-gray-700">
                    <button type="button" @click="showModal = false"
                            class="px-4 py-2 text-gray-700 dark:text-gray-300 bg-gray-100 dark:bg-gray-700 hover:bg-gray-200 dark:hover:bg-gray-600 rounded-lg transition-colors">
                        Cancel
                    </button>
                    <button type="submit"
                            class="px-4 py-2 bg-primary-600 hover:bg-primary-700 text-white rounded-lg transition-colors">
                        <span x-text="editingAccess ? 'Update Branch' : 'Create Branch'"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
function branchAccessManager() {
    return {
        showModal: false,
        editingAccess: null,
        form: {
            name: '',
            url: '',
            username: '',
            password: '',
            remarks: ''
        },
        openAddModal() {
            this.editingAccess = null;
            this.form = { name: '', url: '', username: '', password: '', remarks: '' };
            this.showModal = true;
        },
        openEditModal(access) {
            this.editingAccess = access;
            this.form = {
                name: access.name || '',
                url: access.url || '',
                username: access.username || '',
                password: '',
                remarks: access.remarks || ''
            };
            this.showModal = true;
        }
    };
}
</script>
@endpush
@endsection
