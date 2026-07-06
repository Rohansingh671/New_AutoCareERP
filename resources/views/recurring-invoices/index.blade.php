@extends('layouts.app')

@section('title', 'Recurring Invoices')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-white">Recurring Invoices</h1>
            <p class="text-gray-500 dark:text-gray-400">Manage automated recurring billing schedules</p>
        </div>
        <a href="{{ route('recurring-invoices.create') }}" class="inline-flex items-center px-4 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors">
            <i class="fas fa-plus mr-2"></i> Create Recurring Invoice
        </a>
    </div>

    <!-- Filters -->
    <div class="bg-white dark:bg-gray-800 rounded-xl p-4 shadow-sm border border-gray-100 dark:border-gray-700">
        <form action="{{ route('recurring-invoices.index') }}" method="GET" class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <div>
                <input type="text" name="search" value="{{ request('search') }}" 
                       placeholder="Search by customer..." 
                       class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
            </div>
            <div>
                <select name="frequency" class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                    <option value="">All Frequencies</option>
                    <option value="weekly" {{ request('frequency') === 'weekly' ? 'selected' : '' }}>Weekly</option>
                    <option value="monthly" {{ request('frequency') === 'monthly' ? 'selected' : '' }}>Monthly</option>
                    <option value="quarterly" {{ request('frequency') === 'quarterly' ? 'selected' : '' }}>Quarterly</option>
                    <option value="yearly" {{ request('frequency') === 'yearly' ? 'selected' : '' }}>Yearly</option>
                </select>
            </div>
            <div>
                <select name="active" class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                    <option value="">All</option>
                    <option value="1" {{ request('active') === '1' ? 'selected' : '' }}>Active</option>
                    <option value="0" {{ request('active') === '0' ? 'selected' : '' }}>Inactive</option>
                </select>
            </div>
            <div class="flex gap-2">
                <button type="submit" class="flex-1 px-4 py-2 bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300 rounded-lg hover:bg-gray-200 dark:hover:bg-gray-600 transition-colors">
                    <i class="fas fa-search mr-2"></i> Filter
                </button>
                <a href="{{ route('recurring-invoices.index') }}" class="px-4 py-2 text-gray-500 hover:text-gray-700 dark:text-gray-300">
                    <i class="fas fa-times"></i>
                </a>
            </div>
        </form>
    </div>

    <!-- Table -->
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden" x-data="recurringBulkActions()">
        <!-- Bulk Actions Bar -->
        <div x-show="selectedIds.length > 0" x-cloak class="px-6 py-3 bg-primary-50 dark:bg-primary-900/20 border-b border-primary-100 dark:border-primary-800 flex items-center justify-between">
            <div class="flex items-center gap-4">
                <span class="text-sm font-medium text-primary-700 dark:text-primary-300">
                    <span x-text="selectedIds.length"></span> invoice(s) selected
                </span>
                <button type="button" @click="selectedIds = []; selectAll = false" class="text-sm text-gray-500 hover:text-gray-700 dark:text-gray-400">
                    Clear selection
                </button>
            </div>
            <div class="flex items-center gap-2">
                <button type="button" @click="bulkAction('activate')" class="px-3 py-1.5 bg-green-500 text-white rounded-lg text-sm hover:bg-green-600">
                    <i class="fas fa-play mr-1"></i> Activate
                </button>
                <button type="button" @click="bulkAction('deactivate')" class="px-3 py-1.5 bg-yellow-500 text-white rounded-lg text-sm hover:bg-yellow-600">
                    <i class="fas fa-pause mr-1"></i> Deactivate
                </button>
                <button type="button" @click="bulkAction('delete')" class="px-3 py-1.5 bg-red-500 text-white rounded-lg text-sm hover:bg-red-600">
                    <i class="fas fa-trash mr-1"></i> Delete
                </button>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50 dark:bg-gray-700">
                    <tr class="text-left text-sm text-gray-500 dark:text-gray-400">
                        <th class="px-4 py-4 w-10">
                            <input type="checkbox" x-model="selectAll" @change="toggleSelectAll()" class="w-4 h-4 text-primary-500 border-gray-300 rounded focus:ring-primary-500">
                        </th>
                        <th class="px-6 py-4 font-medium dark:text-white">Customer</th>
                        <th class="px-6 py-4 font-medium dark:text-white">Frequency</th>
                        <th class="px-6 py-4 font-medium dark:text-white">Next Invoice</th>
                        <th class="px-6 py-4 font-medium dark:text-white">Total</th>
                        <th class="px-6 py-4 font-medium dark:text-white">Last Generated</th>
                        <th class="px-6 py-4 font-medium dark:text-white">Active</th>
                        <th class="px-6 py-4 font-medium dark:text-white">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    @forelse($recurringInvoices as $recurring)
                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50" :class="{ 'bg-primary-50 dark:bg-primary-900/10': selectedIds.includes({{ $recurring->id }}) }">
                        <td class="px-4 py-4">
                            <input type="checkbox" value="{{ $recurring->id }}" :checked="selectedIds.includes({{ $recurring->id }})" @change="toggleSelect({{ $recurring->id }})" class="w-4 h-4 text-primary-500 border-gray-300 rounded focus:ring-primary-500">
                        </td>
                        <td class="px-6 py-4">
                            <p class="font-medium text-gray-800 dark:text-white">{{ $recurring->customer_name }}</p>
                            @if($recurring->customer_phone)
                            <p class="text-sm text-gray-500 dark:text-gray-400">{{ $recurring->customer_phone }}</p>
                            @endif
                        </td>
                        <td class="px-6 py-4">
                            <span class="px-3 py-1 bg-primary-100 dark:bg-primary-900/30 text-primary-700 dark:text-primary-400 rounded-full text-sm capitalize">{{ $recurring->frequency }}</span>
                        </td>
                        <td class="px-6 py-4 text-gray-600 dark:text-gray-400">
                            {{ $recurring->next_invoice_date ? display_date($recurring->next_invoice_date) : 'N/A' }}
                            @if($recurring->next_invoice_date && $recurring->next_invoice_date->isPast() && $recurring->is_active)
                            <span class="text-red-500 text-xs block">Overdue</span>
                            @endif
                        </td>
                        <td class="px-6 py-4 font-semibold text-gray-800 dark:text-white">Rs. {{ number_format($recurring->total_amount, 2) }}</td>
                        <td class="px-6 py-4 text-gray-600 dark:text-gray-400">{{ $recurring->last_generated_date ? display_date($recurring->last_generated_date) : 'Never' }}</td>
                        <td class="px-6 py-4">
                            <form action="{{ route('recurring-invoices.toggle', $recurring->id) }}" method="POST" class="inline">
                                @csrf
                                @method('PUT')
                                <button type="submit" class="relative inline-flex h-6 w-11 items-center rounded-full transition-colors {{ $recurring->is_active ? 'bg-green-500' : 'bg-gray-300 dark:bg-gray-600' }}" title="{{ $recurring->is_active ? 'Active - Click to deactivate' : 'Inactive - Click to activate' }}">
                                    <span class="inline-block h-4 w-4 transform rounded-full bg-white transition-transform {{ $recurring->is_active ? 'translate-x-6' : 'translate-x-1' }}"></span>
                                </button>
                            </form>
                        </td>
                        <td class="px-6 py-4">
                            <div class="flex items-center space-x-2">
                                <a href="{{ route('recurring-invoices.show', $recurring) }}" class="p-2 text-gray-500 hover:text-primary-500 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg" title="View">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <a href="{{ route('recurring-invoices.edit', $recurring) }}" class="p-2 text-gray-500 hover:text-blue-500 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg" title="Edit">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <form action="{{ route('recurring-invoices.destroy', $recurring) }}" method="POST" class="inline" onsubmit="return confirm('Delete this recurring invoice?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="p-2 text-gray-500 hover:text-red-500 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg" title="Delete">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="px-6 py-12 text-center text-gray-500 dark:text-gray-400">
                            <i class="fas fa-redo text-4xl mb-4 block"></i>
                            <p>No recurring invoices found</p>
                            <a href="{{ route('recurring-invoices.create') }}" class="text-primary-500 hover:underline mt-2 inline-block">Create your first recurring invoice</a>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($recurringInvoices->hasPages())
        <div class="px-6 py-4 border-t border-gray-100 dark:border-gray-700">
            {{ $recurringInvoices->links() }}
        </div>
        @endif
    </div>
</div>

<script>
function recurringBulkActions() {
    return {
        selectedIds: [],
        selectAll: false,
        invoiceIds: [{{ $recurringInvoices->pluck('id')->implode(',') }}],

        toggleSelectAll() {
            if (this.selectAll) {
                this.selectedIds = [...this.invoiceIds];
            } else {
                this.selectedIds = [];
            }
        },

        toggleSelect(id) {
            const index = this.selectedIds.indexOf(id);
            if (index > -1) {
                this.selectedIds.splice(index, 1);
            } else {
                this.selectedIds.push(id);
            }
            this.selectAll = this.selectedIds.length === this.invoiceIds.length;
        },

        async bulkAction(action) {
            if (this.selectedIds.length === 0) return;

            const actionMessages = {
                'delete': `Are you sure you want to delete ${this.selectedIds.length} invoice(s)? This action cannot be undone.`,
                'activate': `Are you sure you want to activate ${this.selectedIds.length} invoice(s)?`,
                'deactivate': `Are you sure you want to deactivate ${this.selectedIds.length} invoice(s)?`
            };

            if (!confirm(actionMessages[action])) {
                return;
            }

            try {
                const response = await fetch('{{ route("recurring-invoices.bulk-action") }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        action: action,
                        ids: this.selectedIds
                    })
                });

                const result = await response.json();
                if (response.ok && result.success) {
                    window.location.reload();
                } else {
                    alert(result.message || 'An error occurred');
                }
            } catch (e) {
                console.error('Bulk action failed:', e);
                alert('Failed to perform bulk action');
            }
        }
    }
}
</script>
@endsection