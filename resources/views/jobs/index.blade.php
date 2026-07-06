@extends('layouts.app')

@section('title', 'Job Bills')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-white">Job Bills</h1>
            <p class="text-gray-500 dark:text-gray-400">Manage your job sales invoices</p>
        </div>
        <div class="flex items-center gap-3">
            <a href="{{ route('jobs.create') }}" class="inline-flex items-center px-4 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors">
                <i class="fas fa-plus mr-2"></i> Create Bill
            </a>
        </div>
    </div>

    <!-- Stats Cards -->
    <!-- <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white dark:bg-gray-800 rounded-xl p-4 shadow-sm border border-gray-100 dark:border-gray-700">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs text-gray-500 dark:text-gray-400 uppercase tracking-wide">Total Bills</p>
                    <p class="text-2xl font-bold text-gray-800 dark:text-white mt-1">{{ number_format($totalBills ?? 0) }}</p>
                </div>
                <div class="w-10 h-10 bg-blue-100 dark:bg-blue-900/30 rounded-full flex items-center justify-center">
                    <i class="fas fa-file-invoice text-blue-600 dark:text-blue-400"></i>
                </div>
            </div>
        </div>
        
        <div class="bg-white dark:bg-gray-800 rounded-xl p-4 shadow-sm border border-gray-100 dark:border-gray-700">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs text-gray-500 dark:text-gray-400 uppercase tracking-wide">Total Amount</p>
                    <p class="text-2xl font-bold text-gray-800 dark:text-white mt-1">Rs. {{ number_format($totalAmount ?? 0, 2) }}</p>
                </div>
                <div class="w-10 h-10 bg-purple-100 dark:bg-purple-900/30 rounded-full flex items-center justify-center">
                    <i class="fas fa-chart-line text-purple-600 dark:text-purple-400"></i>
                </div>
            </div>
        </div>
        
        <div class="bg-white dark:bg-gray-800 rounded-xl p-4 shadow-sm border border-gray-100 dark:border-gray-700">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs text-gray-500 dark:text-gray-400 uppercase tracking-wide">Paid Amount</p>
                    <p class="text-2xl font-bold text-green-600 dark:text-green-400 mt-1">Rs. {{ number_format($paidAmount ?? 0, 2) }}</p>
                </div>
                <div class="w-10 h-10 bg-green-100 dark:bg-green-900/30 rounded-full flex items-center justify-center">
                    <i class="fas fa-check-circle text-green-600 dark:text-green-400"></i>
                </div>
            </div>
        </div>
        
        <div class="bg-white dark:bg-gray-800 rounded-xl p-4 shadow-sm border border-gray-100 dark:border-gray-700">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs text-gray-500 dark:text-gray-400 uppercase tracking-wide">Pending Amount</p>
                    <p class="text-2xl font-bold text-red-600 dark:text-red-400 mt-1">Rs. {{ number_format($pendingAmount ?? 0, 2) }}</p>
                </div>
                <div class="w-10 h-10 bg-red-100 dark:bg-red-900/30 rounded-full flex items-center justify-center">
                    <i class="fas fa-clock text-red-600 dark:text-red-400"></i>
                </div>
            </div>
        </div>
    </div> -->

    <!-- Filters -->
    <div class="bg-white dark:bg-gray-800 rounded-xl p-4 shadow-sm border border-gray-100 dark:border-gray-700">
        <form action="{{ route('jobs.index') }}" method="GET" class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <div>
                <input type="text" name="search" value="{{ request('search') }}" 
                       placeholder="Search by bill #, customer, reg no..." 
                       class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
            </div>
            <div>
                <select name="payment_status" class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                    <option value="">All Payment Status</option>
                    <option value="paid" {{ request('payment_status') === 'paid' ? 'selected' : '' }}>Paid</option>
                    <option value="partial" {{ request('payment_status') === 'partial' ? 'selected' : '' }}>Partial</option>
                    <option value="unpaid" {{ request('payment_status') === 'unpaid' ? 'selected' : '' }}>Unpaid</option>
                </select>
            </div>
            <div>
                <select name="status" class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                    <option value="">All Bill Status</option>
                    <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
                    <option value="cancelled" {{ request('status') === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                </select>
            </div>
            <div class="flex gap-2">
                <button type="submit" class="flex-1 px-4 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors">
                    <i class="fas fa-search mr-2"></i> Filter
                </button>
                @if(request('search') || request('payment_status') || request('status') || request('date'))
                <a href="{{ route('jobs.index') }}" class="px-4 py-2 text-gray-500 hover:text-gray-700 dark:text-gray-300 flex items-center">
                    <i class="fas fa-times mr-1"></i> Clear
                </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Jobs Table -->
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden" x-data="jobBulkActions()">
        <!-- Bulk Actions Bar -->
        <div x-show="selectedIds.length > 0" x-cloak class="px-6 py-3 bg-primary-50 dark:bg-primary-900/20 border-b border-primary-100 dark:border-primary-800 flex items-center justify-between">
            <div class="flex items-center gap-4">
                <span class="text-sm font-medium text-primary-700 dark:text-primary-300">
                    <span x-text="selectedIds.length"></span> job bill(s) selected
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
                        <th class="px-6 py-4 font-medium dark:text-white">Reg. No.</th>
                        <th class="px-6 py-4 font-medium dark:text-white text-right">Amount</th>
                        <th class="px-6 py-4 font-medium dark:text-white">Payment Status</th>
                        <th class="px-6 py-4 font-medium dark:text-white">Bill Status</th>
                        <th class="px-6 py-4 font-medium dark:text-white text-center">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    @forelse($jobs as $job)
                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50" :class="{ 'bg-primary-50 dark:bg-primary-900/10': selectedIds.includes({{ $job->id }}) }">
                        <td class="px-4 py-4">
                            <input type="checkbox" value="{{ $job->id }}" :checked="selectedIds.includes({{ $job->id }})" @change="toggleSelect({{ $job->id }})" class="w-4 h-4 text-primary-500 border-gray-300 rounded focus:ring-primary-500">
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="flex items-center space-x-2">
                                <span class="font-medium text-primary-600 dark:text-primary-400">
                                    <a href="{{ route('jobs.show', $job) }}" class="hover:underline">{{ $job->bill_number }}</a>
                                </span>
                                @if($job->is_locked)
                                <i class="fas fa-lock text-xs text-orange-500" title="Locked - Cannot be edited"></i>
                                @endif
                            </div>
                        </td>
                        <td class="px-6 py-4 text-gray-600 dark:text-gray-400 whitespace-nowrap">
                            {{ $job->bill_date ? \Carbon\Carbon::parse($job->bill_date)->format('Y-m-d') : '-' }}
                            <span class="text-xs text-gray-400 block">{{ $job->bill_date ? nepali_date($job->bill_date) : '' }}</span>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div>
                                <p class="font-medium text-gray-800 dark:text-white">{{ $job->customer_name }}</p>
                                @if($job->contact_number)
                                <p class="text-xs text-gray-500 dark:text-gray-400">{{ $job->contact_number }}</p>
                                @endif
                                @if($job->customer_vat)
                                <p class="text-xs text-gray-400">PAN: {{ $job->customer_vat }}</p>
                                @endif
                            </div>
                        </td>
                        <td class="px-6 py-4 text-gray-600 dark:text-gray-400 whitespace-nowrap">
                            {{ $job->register_number ?? '-' }}
                        </td>
                        <td class="px-6 py-4 font-semibold text-gray-800 dark:text-white whitespace-nowrap">
                            Rs. {{ number_format($job->total_amount, 2) }}
                            @if($job->discount_amount > 0)
                            <p class="text-xs text-green-600">(-{{ number_format($job->discount_amount, 2) }})</p>
                            @endif
                        </td>
                        <td class="px-6 py-4">
                            @if($job->status === 'cancelled')
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-400">
                                    <i class="fas fa-ban mr-1 text-xs"></i> N/A
                                </span>
                            @elseif($job->payment_status === 'paid')
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 dark:bg-green-900/30 text-green-800 dark:text-green-300">
                                    <i class="fas fa-check-circle mr-1 text-xs"></i> Paid
                                </span>
                            @elseif($job->payment_status === 'partial')
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-yellow-100 dark:bg-yellow-900/30 text-yellow-800 dark:text-yellow-300">
                                    <i class="fas fa-clock mr-1 text-xs"></i> Partial
                                </span>
                            @else
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-red-100 dark:bg-red-900/30 text-red-800 dark:text-red-300">
                                    <i class="fas fa-times-circle mr-1 text-xs"></i> Unpaid
                                </span>
                            @endif
                            @if($job->payment_status !== 'paid' && $job->status !== 'cancelled')
                            <div class="text-xs text-gray-500 mt-1">
                                Due: Rs. {{ number_format($job->total_amount - $job->paid_amount, 2) }}
                            </div>
                            @endif
                        </td>
                        <td class="px-6 py-4">
                            @if($job->status === 'cancelled')
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-red-100 dark:bg-red-900/30 text-red-800 dark:text-red-300">
                                    <i class="fas fa-ban mr-1 text-xs"></i> Cancelled
                                </span>
                            @else
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 dark:bg-blue-900/30 text-blue-800 dark:text-blue-300">
                                    <i class="fas fa-check mr-1 text-xs"></i> Active
                                </span>
                            @endif
                        </td>
                        <td class="px-6 py-4">
                            <div class="flex items-center justify-center space-x-1">
                                <a href="{{ route('jobs.show', $job) }}" 
                                   class="p-2 text-gray-500 hover:text-primary-500 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg transition-colors" 
                                   title="View Details">
                                    <i class="fas fa-eye"></i>
                                </a>
                                @if($job->isEditable())
                                <a href="{{ route('jobs.edit', $job) }}" 
                                   class="p-2 text-gray-500 hover:text-blue-500 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg transition-colors" 
                                   title="Edit Bill">
                                    <i class="fas fa-edit"></i>
                                </a>
                                @endif
                                <a href="{{ route('jobs.pdf', $job) }}" 
                                   target="_blank"
                                   class="p-2 text-gray-500 hover:text-green-500 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg transition-colors" 
                                   title="Download PDF">
                                    <i class="fas fa-file-pdf"></i>
                                </a>
                                @if($job->isEditable() && !$job->is_locked)
                                <a href="{{ route('jobs.duplicate', $job) }}" 
                                   class="p-2 text-gray-500 hover:text-purple-500 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg transition-colors" 
                                   title="Duplicate Bill">
                                    <i class="fas fa-copy"></i>
                                </a>
                                @endif
                                @if($job->status !== 'cancelled')
                                <button 
                                    type="button"
                                    @click="window.dispatchEvent(new CustomEvent('open-cancel-modal', { detail: { jobId: {{ $job->id }}, jobNumber: '{{ $job->bill_number }}' } }))"
                                    class="p-2 text-gray-500 hover:text-orange-500 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg transition-colors" 
                                    title="Cancel Bill">
                                    <i class="fas fa-ban"></i>
                                </button>
                                @else
                                <span class="p-2 text-gray-400" title="Cancelled">
                                    <i class="fas fa-ban"></i>
                                </span>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="9" class="px-6 py-12 text-center">
                            <div class="flex flex-col items-center">
                                <div class="w-20 h-20 bg-gray-100 dark:bg-gray-700 rounded-full flex items-center justify-center mb-4">
                                    <i class="fas fa-file-invoice text-gray-400 dark:text-gray-500 text-3xl"></i>
                                </div>
                                <h3 class="text-lg font-medium text-gray-900 dark:text-white mb-1">No bills found</h3>
                                <p class="text-gray-500 dark:text-gray-400 mb-4">
                                    @if(request('search') || request('payment_status') || request('status') || request('date'))
                                    Try adjusting your search or filter criteria.
                                    @else
                                    Get started by creating your first job bill.
                                    @endif
                                </p>
                                @if(request('search') || request('payment_status') || request('status') || request('date'))
                                <a href="{{ route('jobs.index') }}" class="text-primary-500 hover:underline">
                                    <i class="fas fa-times mr-1"></i> Clear all filters
                                </a>
                                @else
                                <a href="{{ route('jobs.create') }}" class="inline-flex items-center px-4 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors">
                                    <i class="fas fa-plus mr-2"></i> Create Bill
                                </a>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        
        @if($jobs->hasPages())
        <div class="px-6 py-4 border-t border-gray-100 dark:border-gray-700 bg-gray-50 dark:bg-gray-700/30">
            {{ $jobs->appends(request()->query())->links() }}
        </div>
        @endif
    </div>

    <!-- Cancel Bill Modal -->
    @include('components.cancel-job-modal')
</div>

<script>
function jobBulkActions() {
    return {
        selectedIds: [],
        selectAll: false,
        jobIds: [{{ $jobs->pluck('id')->implode(',') }}],

        toggleSelectAll() {
            if (this.selectAll) {
                this.selectedIds = [...this.jobIds];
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
            this.selectAll = this.selectedIds.length === this.jobIds.length;
        },

        async bulkExportPdf() {
            if (this.selectedIds.length === 0) {
                return;
            }

            try {
                const response = await fetch('{{ route("jobs.bulk-export") }}', {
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
                let filename = 'job-bills-export.pdf';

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
            if (!confirm(`Are you sure you want to mark ${this.selectedIds.length} job bill(s) as paid via ${method.replace('_', ' ')}?`)) {
                return;
            }
            await this.sendBulkAction('mark_paid', { payment_method: method });
        },

        async bulkCancel() {
            const reason = prompt(`Enter cancellation reason for ${this.selectedIds.length} job bill(s):`);
            if (reason === null) return;
            if (reason.trim().length < 10) {
                alert('Cancellation reason must be at least 10 characters.');
                return;
            }
            await this.sendBulkAction('cancel', { cancellation_reason: reason.trim() });
        },

        async sendBulkAction(action, data) {
            try {
                const response = await fetch('{{ route("jobs.bulk-action") }}', {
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

@push('scripts')
<script>
    // Auto-submit form when select filters change
    document.querySelectorAll('select[name="payment_status"], select[name="status"]').forEach(el => {
        el.addEventListener('change', () => {
            el.closest('form').submit();
        });
    });
</script>
@endpush
@endsection