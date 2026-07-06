@extends('layouts.app')

@section('title', 'Proforma Report')

@php use Illuminate\Support\Str; @endphp

@section('content')
<div class="space-y-6" x-data="proformaReport()">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-white">Proforma Report</h1>
            <p class="text-gray-500 dark:text-gray-400">List of all proforma invoices generated</p>
        </div>
        <div class="flex items-center gap-3">
            <form action="{{ route('job-reports.proforma.export') }}" method="POST" class="inline">
                @csrf
                @foreach(request()->query() as $key => $value)
                @if($key !== 'page')
                <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                @endif
                @endforeach
                <button type="submit" class="inline-flex items-center px-4 py-2 bg-emerald-500 text-white rounded-lg hover:bg-emerald-600 transition-colors">
                    <i class="fas fa-file-csv mr-2"></i> Export CSV
                </button>
            </form>
        </div>
    </div>

    <!-- Stats Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white dark:bg-gray-800 rounded-xl p-4 shadow-sm border border-gray-100 dark:border-gray-700">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs text-gray-500 dark:text-gray-400 uppercase tracking-wide">Total Proformas</p>
                    <p class="text-2xl font-bold text-gray-800 dark:text-white mt-1">{{ number_format($totalProformas ?? 0) }}</p>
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
                    <p class="text-xs text-gray-500 dark:text-gray-400 uppercase tracking-wide">Paid</p>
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
                    <p class="text-xs text-gray-500 dark:text-gray-400 uppercase tracking-wide">Pending</p>
                    <p class="text-2xl font-bold text-red-600 dark:text-red-400 mt-1">Rs. {{ number_format($pendingAmount ?? 0, 2) }}</p>
                </div>
                <div class="w-10 h-10 bg-red-100 dark:bg-red-900/30 rounded-full flex items-center justify-center">
                    <i class="fas fa-clock text-red-600 dark:text-red-400"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters -->
    <div class="bg-white dark:bg-gray-800 rounded-xl p-4 shadow-sm border border-gray-100 dark:border-gray-700">
        <form action="{{ route('job-reports.proforma') }}" method="GET" class="grid grid-cols-1 md:grid-cols-5 gap-4">
            <div>
                <input type="text" name="search" value="{{ request('search') }}"
                    placeholder="Search by proforma #, job #, customer..."
                    class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
            </div>
            <div>
                <x-date-input name="date_from" :value="request('date_from')" />
            </div>
            <div>
                <x-date-input name="date_to" :value="request('date_to')" />
            </div>
            <div>
                <select name="payment_status" class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                    <option value="">All Payment</option>
                    <option value="paid" {{ request('payment_status') === 'paid' ? 'selected' : '' }}>Paid</option>
                    <option value="partial" {{ request('payment_status') === 'partial' ? 'selected' : '' }}>Partial</option>
                    <option value="unpaid" {{ request('payment_status') === 'unpaid' ? 'selected' : '' }}>Unpaid</option>
                </select>
            </div>
            <div class="flex gap-2">
                <button type="submit" class="flex-1 px-4 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors">
                    <i class="fas fa-search mr-2"></i> Filter
                </button>
                <a href="{{ route('job-reports.proforma') }}" class="px-4 py-2 text-gray-500 hover:text-gray-700 dark:text-gray-300 flex items-center">
                    <i class="fas fa-times mr-1"></i> Clear
                </a>
            </div>
        </form>
    </div>

    <!-- Proformas Table -->
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50 dark:bg-gray-700 sticky top-0 z-10">
                    <tr class="text-left text-sm text-gray-500 dark:text-gray-400">
                        <th class="px-4 py-4 w-10">
                            <input type="checkbox" x-model="selectAll" @change="toggleSelectAll()" class="w-4 h-4 text-primary-500 border-gray-300 rounded focus:ring-primary-500">
                        </th>
                        <th class="px-3 py-3 font-medium dark:text-white whitespace-nowrap">Proforma No.</th>
                        <th class="px-3 py-3 font-medium dark:text-white whitespace-nowrap">Job No.</th>
                        <th class="px-3 py-3 font-medium dark:text-white whitespace-nowrap">Date</th>
                        <th class="px-3 py-3 font-medium dark:text-white whitespace-nowrap">Customer</th>
                        <th class="px-3 py-3 font-medium dark:text-white whitespace-nowrap">Contact</th>
                        <th class="px-3 py-3 font-medium dark:text-white whitespace-nowrap">Reg No.</th>
                        <th class="px-3 py-3 font-medium dark:text-white whitespace-nowrap">Vehicle</th>
                        <th class="px-3 py-3 font-medium dark:text-white whitespace-nowrap text-right">Total</th>
                        <th class="px-3 py-3 font-medium dark:text-white whitespace-nowrap text-right">Paid</th>
                        <th class="px-3 py-3 font-medium dark:text-white whitespace-nowrap text-right">Due</th>
                        <th class="px-3 py-3 font-medium dark:text-white whitespace-nowrap">Payment</th>
                        <th class="px-3 py-3 font-medium dark:text-white whitespace-nowrap">Status</th>
                        <th class="px-3 py-3 font-medium dark:text-white whitespace-nowrap">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    @forelse($proformas as $proforma)
                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                        <td class="px-4 py-4">
                            <input type="checkbox" class="w-4 h-4 text-primary-500 border-gray-300 rounded focus:ring-primary-500">
                        </td>
                        <td class="px-3 py-3 whitespace-nowrap">
                            <span class="font-medium text-blue-600 dark:text-blue-400">{{ $proforma->proforma_number }}</span>
                        </td>
                        <td class="px-3 py-3 whitespace-nowrap">
                            <span class="font-medium text-primary-500">{{ $proforma->bill_number }}</span>
                        </td>
                        <td class="px-3 py-3 text-gray-600 dark:text-gray-400 whitespace-nowrap">
                            {{ display_date($proforma->bill_date) }}
                        </td>
                        <td class="px-3 py-3 font-medium text-gray-800 dark:text-white whitespace-nowrap">{{ $proforma->customer_name }}</td>
                        <td class="px-3 py-3 text-gray-600 dark:text-gray-400 whitespace-nowrap">{{ $proforma->contact_number ?? '-' }}</td>
                        <td class="px-3 py-3 font-medium text-gray-800 dark:text-white whitespace-nowrap">{{ $proforma->register_number ?? '-' }}</td>
                        <td class="px-3 py-3 text-gray-800 dark:text-white whitespace-nowrap">
                            {{ $proforma->vehicle_brand ?? '' }} {{ $proforma->vehicle_model ?? '' }}
                        </td>
                        <td class="px-3 py-3 text-right font-bold text-gray-800 dark:text-white whitespace-nowrap">
                            Rs. {{ number_format($proforma->total_amount, 2) }}
                        </td>
                        <td class="px-3 py-3 text-right text-green-600 dark:text-green-400 whitespace-nowrap">
                            Rs. {{ number_format($proforma->paid_amount, 2) }}
                        </td>
                        <td class="px-3 py-3 text-right text-red-600 dark:text-red-400 whitespace-nowrap">
                            Rs. {{ number_format($proforma->total_amount - $proforma->paid_amount, 2) }}
                        </td>
                        <td class="px-3 py-3 whitespace-nowrap">
                            @if($proforma->status === 'cancelled')
                            <span class="px-2 py-1 rounded-full text-xs font-medium bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-400">N/A</span>
                            @elseif($proforma->payment_status === 'paid')
                            <span class="px-2 py-1 rounded-full text-xs font-medium bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-300">Paid</span>
                            @elseif($proforma->payment_status === 'partial')
                            <span class="px-2 py-1 rounded-full text-xs font-medium bg-yellow-100 text-yellow-800 dark:bg-yellow-900/30 dark:text-yellow-300">Partial</span>
                            @else
                            <span class="px-2 py-1 rounded-full text-xs font-medium bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-300">Unpaid</span>
                            @endif
                        </td>
                        <td class="px-3 py-3 whitespace-nowrap">
                            @if($proforma->status === 'cancelled')
                            <span class="px-2 py-1 rounded-full text-xs font-medium bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-300">Cancelled</span>
                            @else
                            <span class="px-2 py-1 rounded-full text-xs font-medium bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-300">Active</span>
                            @endif
                        </td>
                        <td class="px-3 py-3 whitespace-nowrap">
                            <div class="flex items-center gap-1">
                                <button type="button"
                                    @click.prevent="openTab('{{ route('jobs.proforma', $proforma) }}', 'Proforma Invoice #{{ $proforma->bill_number }}', 'fa-file-invoice')"
                                    class="p-2 text-gray-500 hover:text-blue-500 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg transition-colors"
                                    title="View Proforma">
                                    <i class="fas fa-file-invoice"></i>
                                </button>
                                <a href="{{ route('jobs.show', $proforma) }}"
                                    class="p-2 text-gray-500 hover:text-primary-500 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg transition-colors"
                                    title="View Job">
                                    <i class="fas fa-eye"></i>
                                </a>
                                @if($proforma->proforma_number)
                                <button type="button"
                                    @click="openDeleteModal({{ $proforma->id }}, '{{ $proforma->proforma_number }}')"
                                    class="p-2 text-gray-500 hover:text-red-500 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg transition-colors"
                                    title="Delete Proforma Number">
                                    <i class="fas fa-trash"></i>
                                </button>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="14" class="px-6 py-12 text-center">
                            <div class="flex flex-col items-center">
                                <div class="w-16 h-16 bg-gray-100 dark:bg-gray-700 rounded-full flex items-center justify-center mb-4">
                                    <i class="fas fa-file-invoice text-gray-400 dark:text-gray-500 text-2xl"></i>
                                </div>
                                <p class="text-gray-500 dark:text-gray-400">No proforma invoices found</p>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($proformas->hasPages())
        <div class="px-6 py-4 border-t border-gray-100 dark:border-gray-700 bg-gray-50 dark:bg-gray-700/30">
            {{ $proformas->appends(request()->query())->links() }}
        </div>
        @endif
    </div>

    <!-- Delete Confirmation Modal -->
    <div x-show="showDeleteModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto">
        <div class="flex items-center justify-center min-h-screen px-4">
            <div x-show="showDeleteModal" x-transition class="fixed inset-0 bg-gray-500 bg-opacity-75" @click="showDeleteModal = false"></div>
            <div x-show="showDeleteModal" x-transition class="relative w-full max-w-md p-6 bg-white dark:bg-gray-800 rounded-2xl shadow-xl">
                <div class="text-center mb-4">
                    <div class="w-12 h-12 bg-red-100 dark:bg-red-900/30 rounded-full flex items-center justify-center mx-auto mb-3">
                        <i class="fas fa-exclamation-triangle text-red-500 text-xl"></i>
                    </div>
                    <h3 class="text-lg font-semibold text-gray-800 dark:text-white">Delete Proforma Number</h3>
                    <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
                        Are you sure you want to delete <span class="font-semibold" x-text="deleteLabel"></span>?
                    </p>
                    <p class="text-xs text-red-500 mt-1">This action cannot be undone.</p>
                </div>

                <div class="flex justify-end space-x-3">
                    <button type="button" @click="showDeleteModal = false"
                        class="px-4 py-2 text-gray-600 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg transition-colors">
                        Cancel
                    </button>
                    <button type="button" @click="confirmDelete()" :disabled="deleting"
                        class="px-4 py-2 bg-red-500 hover:bg-red-600 disabled:bg-red-300 text-white rounded-lg transition-colors flex items-center gap-2">
                        <svg x-show="deleting" class="w-4 h-4 animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                        </svg>
                        <span x-text="deleting ? 'Deleting...' : 'Delete'"></span>
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    function proformaReport() {
        return {
            showDeleteModal: false,
            deleteId: null,
            deleteLabel: '',
            deleting: false,

            openDeleteModal(id, label) {
                this.deleteId = id;
                this.deleteLabel = label;
                this.showDeleteModal = true;
                this.deleting = false;
            },

            async confirmDelete() {
                this.deleting = true;

                try {
                    // ✅ FIX: Use placeholder replacement instead of concatenation
                    const url = '{{ route("job-reports.proforma.delete", ["job" => ":id"]) }}'.replace(':id', this.deleteId);

                    const response = await fetch(url, {
                        method: 'DELETE',
                        headers: {
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                            'Accept': 'application/json'
                        }
                    });

                    const data = await response.json();

                    if (data.success) {
                        this.showDeleteModal = false;
                        this.showToast('success', data.message || 'Deleted successfully');
                        setTimeout(() => window.location.reload(), 800);
                    } else {
                        this.deleting = false;
                        this.showToast('error', data.message || 'Failed to delete');
                    }
                } catch (error) {
                    this.deleting = false;
                    this.showToast('error', 'An error occurred. Please try again.');
                }
            },

            showToast(type, message) {
                let container = document.getElementById('toast-container');
                if (!container) {
                    container = document.createElement('div');
                    container.id = 'toast-container';
                    container.className = 'fixed top-4 right-4 z-[9999] space-y-2 max-w-sm';
                    document.body.appendChild(container);
                }

                const toast = document.createElement('div');
                const bgColor = type === 'success' ? 'bg-green-500' : 'bg-red-500';
                const icon = type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle';

                toast.className = `${bgColor} text-white px-4 py-3 rounded-lg shadow-lg flex items-center gap-3 animate-slide-in`;
                toast.innerHTML = `
                <i class="fas ${icon}"></i>
                <span class="text-sm font-medium">${message}</span>
                <button onclick="this.parentElement.remove()" class="ml-auto text-white/80 hover:text-white">
                    <i class="fas fa-times"></i>
                </button>
            `;

                container.appendChild(toast);

                setTimeout(() => {
                    if (toast.parentNode) {
                        toast.remove();
                    }
                }, 4000);
            }
        };
    }
</script>

<style>
    .animate-slide-in {
        animation: slideInRight 0.3s ease-out;
    }

    @keyframes slideInRight {
        from {
            transform: translateX(100%);
            opacity: 0;
        }

        to {
            transform: translateX(0);
            opacity: 1;
        }
    }
</style>
@endsection