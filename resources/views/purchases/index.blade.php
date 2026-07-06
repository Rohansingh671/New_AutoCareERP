@extends('layouts.app')

@section('title', 'Purchases')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-white">Purchases</h1>
            <p class="text-gray-500 dark:text-gray-400">Manage your inventory purchases</p>
        </div>
        <a href="{{ route('purchases.create') }}" class="inline-flex items-center px-4 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors">
            <i class="fas fa-plus mr-2"></i> New Purchase
        </a>
    </div>

    <!-- Stats -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div class="bg-white dark:bg-gray-800 rounded-xl p-4 shadow-sm border border-gray-100 dark:border-gray-700">
            <div class="flex items-center space-x-3">
                <div class="w-10 h-10 bg-blue-100 dark:bg-blue-900/30 rounded-lg flex items-center justify-center">
                    <i class="fas fa-shopping-cart text-blue-600"></i>
                </div>
                <div>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Total Purchases</p>
                    <p class="text-xl font-bold text-gray-800 dark:text-white">{{ $totalPurchases ?? 0 }}</p>
                </div>
            </div>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl p-4 shadow-sm border border-gray-100 dark:border-gray-700">
            <div class="flex items-center space-x-3">
                <div class="w-10 h-10 bg-green-100 dark:bg-green-900/30 rounded-lg flex items-center justify-center">
                    <i class="fas fa-indian-rupee-sign text-green-600"></i>
                </div>
                <div>
                    <p class="text-sm text-gray-500 dark:text-gray-400">This Month</p>
                    <p class="text-xl font-bold text-gray-800 dark:text-white">Rs. {{ number_format($monthTotal ?? 0, 2) }}</p>
                </div>
            </div>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl p-4 shadow-sm border border-gray-100 dark:border-gray-700">
            <div class="flex items-center space-x-3">
                <div class="w-10 h-10 bg-orange-100 dark:bg-orange-900/30 rounded-lg flex items-center justify-center">
                    <i class="fas fa-clock text-orange-600"></i>
                </div>
                <div>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Pending Payment</p>
                    <p class="text-xl font-bold text-gray-800 dark:text-white">Rs. {{ number_format($pendingPayment ?? 0, 2) }}</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters -->
    <div class="bg-white dark:bg-gray-800 rounded-xl p-4 shadow-sm border border-gray-100 dark:border-gray-700">
        <form action="{{ route('purchases.index') }}" method="GET" class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <div>
                <input type="text" name="search" value="{{ request('search') }}" 
                       placeholder="Search by supplier or reference..." 
                       class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
            </div>
            <div>
                <select name="status" class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                    <option value="">All Status</option>
                    <option value="paid" {{ request('status') === 'paid' ? 'selected' : '' }}>Paid</option>
                    <option value="partial" {{ request('status') === 'partial' ? 'selected' : '' }}>Partial</option>
                    <option value="unpaid" {{ request('status') === 'unpaid' ? 'selected' : '' }}>Unpaid</option>
                </select>
            </div>
            <div>
                <x-date-input name="date" :value="request('date')" />
            </div>
            <div class="flex gap-2">
                <button type="submit" class="flex-1 px-4 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600 dark:bg-primary-600 dark:hover:bg-primary-500 transition-colors shadow-sm">
                    <i class="fas fa-search mr-2"></i> Filter
                </button>
                <a href="{{ route('purchases.index') }}" class="px-4 py-2 text-gray-500 hover:text-gray-700 dark:text-gray-300">
                    <i class="fas fa-times"></i>
                </a>
            </div>
        </form>
    </div>

    <!-- Purchases Table -->
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden" x-data="purchaseBulkActions()">
        <!-- Bulk Actions Bar -->
        <div x-show="selectedIds.length > 0" x-cloak class="px-6 py-3 bg-primary-50 dark:bg-primary-900/20 border-b border-primary-100 dark:border-primary-800 flex items-center justify-between">
            <div class="flex items-center gap-4">
                <span class="text-sm font-medium text-primary-700 dark:text-primary-300">
                    <span x-text="selectedIds.length"></span> purchase(s) selected
                </span>
                <button type="button" @click="selectedIds = []; selectAll = false" class="text-sm text-gray-500 hover:text-gray-700 dark:text-gray-400">
                    Clear selection
                </button>
            </div>
            <div class="flex items-center gap-2">
                <button type="button" @click="bulkAction('mark_paid')" class="px-3 py-1.5 bg-green-500 text-white rounded-lg text-sm hover:bg-green-600">
                    <i class="fas fa-check-circle mr-1"></i> Mark Paid
                </button>
                <button type="button" @click="bulkAction('mark_partial')" class="px-3 py-1.5 bg-yellow-500 text-white rounded-lg text-sm hover:bg-yellow-600">
                    <i class="fas fa-adjust mr-1"></i> Mark Partial
                </button>
                <button type="button" @click="bulkAction('mark_unpaid')" class="px-3 py-1.5 bg-red-500 text-white rounded-lg text-sm hover:bg-red-600">
                    <i class="fas fa-times-circle mr-1"></i> Mark Unpaid
                </button>
                <button type="button" @click="bulkAction('delete')" class="px-3 py-1.5 bg-gray-500 text-white rounded-lg text-sm hover:bg-gray-600">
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
                        <th class="px-6 py-4 font-medium dark:text-white">Reference #</th>
                        <th class="px-6 py-4 font-medium dark:text-white">Date</th>
                        <th class="px-6 py-4 font-medium dark:text-white">Supplier</th>
                        <th class="px-6 py-4 font-medium dark:text-white">Items</th>
                        <th class="px-6 py-4 font-medium dark:text-white">Total</th>
                        <th class="px-6 py-4 font-medium dark:text-white">Status</th>
                        <th class="px-6 py-4 font-medium dark:text-white">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    @forelse($purchases as $purchase)
                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50" :class="{ 'bg-primary-50 dark:bg-primary-900/10': selectedIds.includes({{ $purchase->id }}) }">
                        <td class="px-4 py-4">
                            <input type="checkbox" value="{{ $purchase->id }}" :checked="selectedIds.includes({{ $purchase->id }})" @change="toggleSelect({{ $purchase->id }})" class="w-4 h-4 text-primary-500 border-gray-300 rounded focus:ring-primary-500">
                        </td>
                        <td class="px-6 py-4">
                            <span class="font-medium text-primary-500">{{ $purchase->purchase_number }}</span>
                        </td>
                        <td class="px-6 py-4 text-gray-600 dark:text-gray-400">{{ display_date($purchase->purchase_date) }}</td>
                        <td class="px-6 py-4">
                            <p class="font-medium text-gray-800 dark:text-white">{{ $purchase->supplier_name }}</p>
                            @if($purchase->supplier_phone)
                            <p class="text-sm text-gray-500 dark:text-gray-400">{{ $purchase->supplier_phone }}</p>
                            @endif
                        </td>
                        <td class="px-6 py-4 text-gray-600 dark:text-gray-400">{{ $purchase->items->count() }} items</td>
                        <td class="px-6 py-4 font-semibold text-gray-800 dark:text-white">Rs. {{ number_format($purchase->total_amount, 2) }}</td>
                        <td class="px-6 py-4">
                            @if($purchase->payment_status === 'paid')
                            <span class="px-3 py-1 bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400 rounded-full text-sm">Paid</span>
                            @elseif($purchase->payment_status === 'partial')
                            <span class="px-3 py-1 bg-yellow-100 dark:bg-yellow-900/30 text-yellow-700 dark:text-yellow-400 rounded-full text-sm">Partial</span>
                            @else
                            <span class="px-3 py-1 bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-400 rounded-full text-sm">Unpaid</span>
                            @endif
                        </td>
                        <td class="px-6 py-4">
                            <div class="flex items-center space-x-2">
                                <a href="{{ route('purchases.show', $purchase) }}" class="p-2 text-gray-500 hover:text-primary-500 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg" title="View">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <a href="{{ route('purchases.edit', $purchase) }}" class="p-2 text-gray-500 hover:text-blue-500 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg" title="Edit">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <form action="{{ route('purchases.destroy', $purchase) }}" method="POST" class="inline" 
                                      onsubmit="return confirm('Are you sure you want to delete this purchase?')">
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
                        <td colspan="8" class="px-6 py-12 text-center">
                            <div class="flex flex-col items-center">
                                <div class="w-16 h-16 bg-gray-100 dark:bg-gray-700 rounded-full flex items-center justify-center mb-4">
                                    <i class="fas fa-shopping-cart text-gray-400 dark:text-gray-500 text-2xl"></i>
                                </div>
                                <p class="text-gray-500 dark:text-gray-400 mb-4">No purchases found</p>
                                <a href="{{ route('purchases.create') }}" class="text-primary-500 hover:underline">Record your first purchase</a>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        
        @if($purchases->hasPages())
        <div class="px-6 py-4 border-t border-gray-100 dark:border-gray-700">
            {{ $purchases->links() }}
        </div>
        @endif
    </div>
</div>

<script>
function purchaseBulkActions() {
    return {
        selectedIds: [],
        selectAll: false,
        purchaseIds: [{{ $purchases->pluck('id')->implode(',') }}],

        toggleSelectAll() {
            if (this.selectAll) {
                this.selectedIds = [...this.purchaseIds];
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
            this.selectAll = this.selectedIds.length === this.purchaseIds.length;
        },

        async bulkAction(action) {
            if (this.selectedIds.length === 0) return;

            const actionMessages = {
                'delete': `Are you sure you want to delete ${this.selectedIds.length} purchase(s)? This action cannot be undone and will revert stock.`,
                'mark_paid': `Are you sure you want to mark ${this.selectedIds.length} purchase(s) as Paid?`,
                'mark_partial': `Are you sure you want to mark ${this.selectedIds.length} purchase(s) as Partial?`,
                'mark_unpaid': `Are you sure you want to mark ${this.selectedIds.length} purchase(s) as Unpaid?`
            };

            if (!confirm(actionMessages[action])) {
                return;
            }

            try {
                const response = await fetch('{{ route("purchases.bulk-action") }}', {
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