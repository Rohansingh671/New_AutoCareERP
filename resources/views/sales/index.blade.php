@extends('layouts.app')

@section('title', 'Sales Profile')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-white">Sales Profile</h1>
            <p class="text-gray-500 dark:text-gray-400">Complete sales overview with customer, product, warranty and insurance details</p>
        </div>
        <a href="{{ route('bills.create') }}" class="inline-flex items-center px-4 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors">
            <i class="fas fa-plus mr-2"></i> Create Bill
        </a>
    </div>

    <!-- Filters -->
    <div class="bg-white dark:bg-gray-800 rounded-xl p-4 shadow-sm border border-gray-100 dark:border-gray-700">
        <form action="{{ route('sales.index') }}" method="GET" class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <div>
                <input type="text" name="search" value="{{ request('search') }}" 
                       placeholder="Search by Bill #, Customer, Vehicle #, Chassis #..." 
                       class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
            </div>
            <div>
                <x-date-input name="date_from" :value="request('date_from')" />
            </div>
            <div>
                <x-date-input name="date_to" :value="request('date_to')" />
            </div>
            <div class="flex gap-2">
                <button type="submit" class="flex-1 px-4 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600 dark:bg-primary-600 dark:hover:bg-primary-500 transition-colors shadow-sm">
                    <i class="fas fa-search mr-2"></i> Filter
                </button>
                <a href="{{ route('sales.index') }}" class="px-4 py-2 text-gray-500 hover:text-gray-700 dark:text-gray-300">
                    <i class="fas fa-times"></i>
                </a>
            </div>
        </form>
    </div>

    <!-- Sales Table -->
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden" x-data="salesBulkActions()">
        <!-- Bulk Actions Bar -->
        <div x-show="selectedIds.length > 0" x-cloak class="px-6 py-3 bg-primary-50 dark:bg-primary-900/20 border-b border-primary-100 dark:border-primary-800 flex items-center justify-between">
            <div class="flex items-center gap-4">
                <span class="text-sm font-medium text-primary-700 dark:text-primary-300">
                    <span x-text="selectedIds.length"></span> sale(s) selected
                </span>
                <button type="button" @click="selectedIds = []; selectAll = false" class="text-sm text-gray-500 hover:text-gray-700 dark:text-gray-400">
                    Clear selection
                </button>
            </div>
            <div class="flex items-center gap-2">
                <!-- Mark as Paid -->
                <div class="relative" x-data="{ open: false }">
                    <button type="button" @click="open = !open" class="px-3 py-1.5 bg-green-500 text-white rounded-lg text-sm hover:bg-green-600">
                        <i class="fas fa-check-circle mr-1"></i> Mark as Paid
                    </button>
                    <div x-show="open" @click.away="open = false" x-cloak class="absolute right-0 mt-1 w-48 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-lg shadow-lg z-50 py-1">
                        <div class="px-4 py-2 text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider bg-gray-50 dark:bg-gray-700/50">Payment Method</div>
                        <button type="button" @click="bulkMarkPaid('cash'); open = false" class="w-full text-left px-4 py-2 text-sm text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700">Cash</button>
                        <button type="button" @click="bulkMarkPaid('bank_transfer'); open = false" class="w-full text-left px-4 py-2 text-sm text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700">Bank Transfer</button>
                        <button type="button" @click="bulkMarkPaid('card'); open = false" class="w-full text-left px-4 py-2 text-sm text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700">Card</button>
                        <button type="button" @click="bulkMarkPaid('esewa'); open = false" class="w-full text-left px-4 py-2 text-sm text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700">eSewa</button>
                        <button type="button" @click="bulkMarkPaid('khalti'); open = false" class="w-full text-left px-4 py-2 text-sm text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700">Khalti</button>
                        <button type="button" @click="bulkMarkPaid('cheque'); open = false" class="w-full text-left px-4 py-2 text-sm text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700">Cheque</button>
                    </div>
                </div>

                <!-- Cancel Bills -->
                <button type="button" @click="bulkCancel()" class="px-3 py-1.5 bg-orange-500 text-white rounded-lg text-sm hover:bg-orange-600">
                    <i class="fas fa-ban mr-1"></i> Cancel Bills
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
                        <th class="px-6 py-4 font-medium dark:text-white">Bill #</th>
                        <th class="px-6 py-4 font-medium dark:text-white">Date</th>
                        <th class="px-6 py-4 font-medium dark:text-white">Customer</th>
                        <th class="px-6 py-4 font-medium dark:text-white">Product</th>
                        <th class="px-6 py-4 font-medium dark:text-white">Chasis No.</th>
                        <th class="px-6 py-4 font-medium dark:text-white">Vehicle No.</th>
                        <th class="px-6 py-4 font-medium dark:text-white text-center">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    @forelse($bills as $bill)
                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50" :class="{ 'bg-primary-50 dark:bg-primary-900/10': selectedIds.includes({{ $bill->id }}) }">
                        <td class="px-4 py-4">
                            <input type="checkbox" value="{{ $bill->id }}" :checked="selectedIds.includes({{ $bill->id }})" @change="toggleSelect({{ $bill->id }})" class="w-4 h-4 text-primary-500 border-gray-300 rounded focus:ring-primary-500">
                        </td>
                        <td class="px-6 py-4">
                            <span class="font-medium text-primary-500">{{ $bill->bill_number }}</span>
                            @if(isset($bill->is_locked) && $bill->is_locked)<i class="fas fa-lock text-xs text-orange-500 ml-1" title="Locked"></i>@endif
                        </td>
                        <td class="px-6 py-4 text-gray-600 dark:text-gray-400">
                            {{ display_date($bill->bill_date) }}
                            <br><span class="text-xs text-gray-400">{{ nepali_date($bill->bill_date) }}</span>
                        </td>
                        <td class="px-6 py-4">
                            <div>
                                <p class="font-medium text-gray-800 dark:text-white">{{ $bill->customer_name }}</p>
                                @if($bill->customer_phone)
                                <p class="text-sm text-gray-500 dark:text-gray-400">{{ $bill->customer_phone }}</p>
                                @endif
                            </div>
                        </td>
                        <td class="px-6 py-4">
                            <p class="text-gray-800 dark:text-white">{{ $bill->primary_product }}</p>
                            @if($bill->additional_items_count > 0)
                            <p class="text-xs text-gray-500">+{{ $bill->additional_items_count }} more</p>
                            @endif
                        </td>
                        <td class="px-6 py-4">
                            <code class="text-xs font-mono text-gray-600 dark:text-gray-400">{{ $bill->chassis_number }}</code>
                        </td>
                        <td class="px-6 py-4">
                            <code class="text-xs font-mono font-medium text-gray-800 dark:text-gray-200">{{ $bill->vehicle_number }}</code>
                        </td>
                        <td class="px-6 py-4 text-center">
                            <a href="{{ route('sales.show', $bill->id) }}" 
                               class="p-2 text-gray-500 hover:text-blue-500 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg"
                               title="View Sale Details">
                                <i class="fas fa-eye"></i>
                            </a>
                             <a href="{{ route('bills.edit', $bill) }}" class="p-2 text-gray-500 hover:text-blue-500 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg" title="Edit">
                                <i class="fas fa-edit"></i>
                            </a>
                            <a href="{{ route('bills.pdf', $bill) }}" class="p-2 text-gray-500 hover:text-green-500 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg" title="Download PDF" target="_blank">
                                <i class="fas fa-file-pdf"></i>
                            </a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="px-6 py-12 text-center">
                            <div class="flex flex-col items-center">
                                <div class="w-16 h-16 bg-gray-100 dark:bg-gray-700 rounded-full flex items-center justify-center mb-4">
                                    <i class="fas fa-chart-line text-gray-400 dark:text-gray-500 text-2xl"></i>
                                </div>
                                <p class="text-gray-500 dark:text-gray-400">No sales records found</p>
                                <p class="text-sm text-gray-400 dark:text-gray-500 mt-1">Try adjusting your search filters</p>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        
        @if($bills->hasPages())
        <div class="px-6 py-4 border-t border-gray-100 dark:border-gray-700">
            {{ $bills->links() }}
        </div>
        @endif
    </div>
</div>

<script>
function salesBulkActions() {
    return {
        selectedIds: [],
        selectAll: false,
        billIds: @json($bills->pluck('id')->toArray()),

        toggleSelectAll() {
            if (this.selectAll) {
                this.selectedIds = [...this.billIds];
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
            this.selectAll = this.selectedIds.length === this.billIds.length;
        },

        async bulkExportPdf() {
            if (this.selectedIds.length === 0) {
                return;
            }

            try {
                const response = await fetch('{{ route("sales.bulk-export") }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        ids: this.selectedIds
                    })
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
                const disposition = response.headers.get('Content-Disposition') || '';
                let filename = 'sales-export.pdf';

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

        async bulkMarkPaid(method) {
            if (!confirm(`Are you sure you want to mark ${this.selectedIds.length} bill(s) as paid via ${method.replace('_', ' ')}?`)) {
                return;
            }
            await this.sendBulkAction('mark_paid', { payment_method: method });
        },

        async bulkCancel() {
            const reason = prompt(`Enter cancellation reason for ${this.selectedIds.length} bill(s):`);
            if (reason === null) return;
            if (reason.trim().length < 10) {
                alert('Cancellation reason must be at least 10 characters.');
                return;
            }
            await this.sendBulkAction('cancel', { cancellation_reason: reason.trim() });
        },

        async sendBulkAction(action, data) {
            try {
                const response = await fetch('{{ route("bills.bulk-action") }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        action: action,
                        ids: this.selectedIds,
                        ...data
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