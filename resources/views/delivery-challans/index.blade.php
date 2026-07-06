@extends('layouts.app')

@section('title', 'Delivery Challans')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-white">Delivery Challans</h1>
            <p class="text-gray-500 dark:text-gray-400">Manage delivery challans and shipment tracking</p>
        </div>
        <a href="{{ route('delivery-challans.create') }}" class="inline-flex items-center px-4 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors">
            <i class="fas fa-plus mr-2"></i> Create Challan
        </a>
    </div>

    <!-- Filters -->
    <div class="bg-white dark:bg-gray-800 rounded-xl p-4 shadow-sm border border-gray-100 dark:border-gray-700">
        <form action="{{ route('delivery-challans.index') }}" method="GET" class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <input type="text" name="search" value="{{ request('search') }}" 
                       placeholder="Search challans..." 
                       class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
            </div>
            <div>
                <select name="status" class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                    <option value="">All Status</option>
                    <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Pending</option>
                    <option value="in_transit" {{ request('status') === 'in_transit' ? 'selected' : '' }}>In Transit</option>
                    <option value="delivered" {{ request('status') === 'delivered' ? 'selected' : '' }}>Delivered</option>
                    <option value="returned" {{ request('status') === 'returned' ? 'selected' : '' }}>Returned</option>
                </select>
            </div>
            <div class="flex gap-2">
                <button type="submit" class="flex-1 px-4 py-2 bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300 rounded-lg hover:bg-gray-200 dark:hover:bg-gray-600 transition-colors">
                    <i class="fas fa-search mr-2"></i> Filter
                </button>
                <a href="{{ route('delivery-challans.index') }}" class="px-4 py-2 text-gray-500 hover:text-gray-700 dark:text-gray-300">
                    <i class="fas fa-times"></i>
                </a>
            </div>
        </form>
    </div>

    <!-- Table -->
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden" x-data="deliveryChallanBulkActions()">
        <!-- Bulk Actions Bar -->
        <div x-show="selectedIds.length > 0" x-cloak class="px-6 py-3 bg-primary-50 dark:bg-primary-900/20 border-b border-primary-100 dark:border-primary-800 flex items-center justify-between">
            <div class="flex items-center gap-4">
                <span class="text-sm font-medium text-primary-700 dark:text-primary-300">
                    <span x-text="selectedIds.length"></span> challan(s) selected
                </span>
                <button type="button" @click="selectedIds = []; selectAll = false" class="text-sm text-gray-500 hover:text-gray-700 dark:text-gray-400">
                    Clear selection
                </button>
            </div>
            <div class="flex items-center gap-2">
                <button type="button" @click="bulkAction('mark_pending')" class="px-3 py-1.5 bg-yellow-500 text-white rounded-lg text-sm hover:bg-yellow-600">
                    <i class="fas fa-clock mr-1"></i> Pending
                </button>
                <button type="button" @click="bulkAction('mark_in_transit')" class="px-3 py-1.5 bg-blue-500 text-white rounded-lg text-sm hover:bg-blue-600">
                    <i class="fas fa-truck mr-1"></i> In Transit
                </button>
                <button type="button" @click="bulkAction('mark_delivered')" class="px-3 py-1.5 bg-green-500 text-white rounded-lg text-sm hover:bg-green-600">
                    <i class="fas fa-check-circle mr-1"></i> Delivered
                </button>
                <button type="button" @click="bulkAction('mark_returned')" class="px-3 py-1.5 bg-orange-500 text-white rounded-lg text-sm hover:bg-orange-600">
                    <i class="fas fa-undo mr-1"></i> Returned
                </button>
                <button type="button" @click="bulkAction('delete')" class="px-3 py-1.5 bg-red-500 text-white rounded-lg text-sm hover:bg-red-600">
                    <i class="fas fa-trash mr-1"></i> Delete
                </button>
                <button type="button" @click="bulkExportPdf()" class="px-3 py-1.5 bg-red-500 text-white rounded-lg text-sm hover:bg-red-600">
                    <i class="fas fa-file-pdf mr-1"></i> Export PDF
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
                        <th class="px-6 py-4 font-medium dark:text-white">Challan #</th>
                        <th class="px-6 py-4 font-medium dark:text-white">Customer</th>
                        <th class="px-6 py-4 font-medium dark:text-white">Delivery Date</th>
                        <th class="px-6 py-4 font-medium dark:text-white">Items</th>
                        <th class="px-6 py-4 font-medium dark:text-white">Vehicle</th>
                        <th class="px-6 py-4 font-medium dark:text-white">Status</th>
                        <th class="px-6 py-4 font-medium dark:text-white">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    @forelse($challans as $challan)
                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50" :class="{ 'bg-primary-50 dark:bg-primary-900/10': selectedIds.includes({{ $challan->id }}) }">
                        <td class="px-4 py-4">
                            <input type="checkbox" value="{{ $challan->id }}" :checked="selectedIds.includes({{ $challan->id }})" @change="toggleSelect({{ $challan->id }})" class="w-4 h-4 text-primary-500 border-gray-300 rounded focus:ring-primary-500">
                        </td>
                        <td class="px-6 py-4">
                            <span class="font-medium text-primary-500">{{ $challan->challan_number }}</span>
                        </td>
                        <td class="px-6 py-4">
                            <p class="font-medium text-gray-800 dark:text-white">{{ $challan->customer_name }}</p>
                            @if($challan->customer_phone)
                            <p class="text-sm text-gray-500 dark:text-gray-400">{{ $challan->customer_phone }}</p>
                            @endif
                        </td>
                        <td class="px-6 py-4 text-gray-600 dark:text-gray-400">{{ display_date($challan->delivery_date) }}</td>
                        <td class="px-6 py-4 text-gray-600 dark:text-gray-400">{{ $challan->items->count() }} items</td>
                        <td class="px-6 py-4 text-gray-600 dark:text-gray-400">{{ $challan->vehicle_number ?: '-' }}</td>
                        <td class="px-6 py-4">
                            @if($challan->status === 'pending')
                            <span class="px-3 py-1 bg-yellow-100 dark:bg-yellow-900/30 text-yellow-700 dark:text-yellow-400 rounded-full text-sm">Pending</span>
                            @elseif($challan->status === 'in_transit')
                            <span class="px-3 py-1 bg-blue-100 dark:bg-blue-900/30 text-blue-700 dark:text-blue-400 rounded-full text-sm">In Transit</span>
                            @elseif($challan->status === 'delivered')
                            <span class="px-3 py-1 bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400 rounded-full text-sm">Delivered</span>
                            @elseif($challan->status === 'returned')
                            <span class="px-3 py-1 bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-400 rounded-full text-sm">Returned</span>
                            @endif
                        </td>
                        <td class="px-6 py-4">
                            <div class="flex items-center space-x-2">
                                <a href="{{ route('delivery-challans.show', $challan) }}" class="p-2 text-gray-500 hover:text-primary-500 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg" title="View">
                                    <i class="fas fa-eye"></i>
                                </a>
                                @if($challan->status !== 'delivered')
                                <a href="{{ route('delivery-challans.edit', $challan) }}" class="p-2 text-gray-500 hover:text-blue-500 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg" title="Edit">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <form action="{{ route('delivery-challans.destroy', $challan) }}" method="POST" class="inline" onsubmit="return confirm('Delete this delivery challan?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="p-2 text-gray-500 hover:text-red-500 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg" title="Delete">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="px-6 py-12 text-center text-gray-500 dark:text-gray-400">
                            <i class="fas fa-truck text-4xl mb-4 block"></i>
                            <p>No delivery challans found</p>
                            <a href="{{ route('delivery-challans.create') }}" class="text-primary-500 hover:underline mt-2 inline-block">Create your first delivery challan</a>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($challans->hasPages())
        <div class="px-6 py-4 border-t border-gray-100 dark:border-gray-700">
            {{ $challans->links() }}
        </div>
        @endif
    </div>
</div>

<script>
function deliveryChallanBulkActions() {
    return {
        selectedIds: [],
        selectAll: false,
        challanIds: [{{ $challans->pluck('id')->implode(',') }}],

        toggleSelectAll() {
            if (this.selectAll) {
                this.selectedIds = [...this.challanIds];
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
            this.selectAll = this.selectedIds.length === this.challanIds.length;
        },

        async bulkExportPdf() {
            if (this.selectedIds.length === 0) return;

            try {
                const response = await fetch('{{ route("delivery-challans.bulk-export") }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ ids: this.selectedIds })
                });

                if (!response.ok) {
                    let message = 'Failed to export PDFs';
                    const contentType = response.headers.get('Content-Type') || '';
                    if (contentType.includes('application/json')) {
                        const data = await response.json();
                        message = data.message || message;
                    }
                    alert(message);
                    return;
                }

                const blob = await response.blob();
                const url = window.URL.createObjectURL(blob);
                const link = document.createElement('a');
                let filename = 'delivery-challans-export.pdf';
                const disposition = response.headers.get('Content-Disposition') || '';
                if (disposition.includes('filename=')) {
                    filename = disposition.split('filename=')[1].trim().replace(/"/g, '');
                }

                link.href = url;
                link.download = filename;
                document.body.appendChild(link);
                link.click();
                link.remove();
                window.URL.revokeObjectURL(url);
            } catch (e) {
                console.error('Bulk export failed:', e);
                alert('Failed to export PDFs');
            }
        },

        async bulkAction(action) {
            if (this.selectedIds.length === 0) return;

            const actionMessages = {
                'delete': `Are you sure you want to delete ${this.selectedIds.length} challan(s)? This action cannot be undone.`,
                'mark_pending': `Are you sure you want to mark ${this.selectedIds.length} challan(s) as Pending?`,
                'mark_in_transit': `Are you sure you want to mark ${this.selectedIds.length} challan(s) as In Transit?`,
                'mark_delivered': `Are you sure you want to mark ${this.selectedIds.length} challan(s) as Delivered?`,
                'mark_returned': `Are you sure you want to mark ${this.selectedIds.length} challan(s) as Returned?`
            };

            if (!confirm(actionMessages[action])) {
                return;
            }

            try {
                const response = await fetch('{{ route("delivery-challans.bulk-action") }}', {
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