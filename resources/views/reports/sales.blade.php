@extends('layouts.app')

@section('title', 'Sales Report') 

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="flex items-center space-x-4">
            <a href="{{ route('reports.index') }}" class="p-2 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg transition-colors">
                <i class="fas fa-arrow-left text-gray-600 dark:text-gray-400"></i>
            </a>
            <div>
                <h1 class="text-2xl font-bold text-gray-800 dark:text-white">Sales Report</h1>
                <p class="text-gray-500 dark:text-gray-400">{{ display_date($startDate) }} - {{ display_date($endDate) }}</p>
            </div>
        </div>
        <div class="flex items-center space-x-3">
            <button onclick="window.print()" class="px-4 py-2 border border-gray-200 dark:border-gray-600 text-gray-700 dark:text-gray-300 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                <i class="fas fa-print mr-2"></i> Print
            </button>
            <a href="{{ route('reports.sales.excel', ['start_date' => request('start_date'), 'end_date' => request('end_date')]) }}" 
               class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition-colors">
                <i class="fas fa-file-excel mr-2"></i> Excel
            </a>
            <a href="{{ route('reports.sales.pdf', ['start_date' => request('start_date'), 'end_date' => request('end_date')]) }}" 
               class="px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700 transition-colors">
                <i class="fas fa-file-pdf mr-2"></i> PDF
            </a>
        </div>
    </div>

    <!-- Filters -->
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6">
        <form action="{{ route('reports.sales') }}" method="GET" class="flex flex-wrap items-end gap-4">
            <div class="flex-1 min-w-[150px]">
                <x-date-input name="start_date" :value="$startDate->toDateString()" label="Start Date" />
            </div>
            <div class="flex-1 min-w-[150px]">
                <x-date-input name="end_date" :value="$endDate->toDateString()" label="End Date" />
            </div>
            <button type="submit" class="px-6 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors">
                <i class="fas fa-filter mr-2"></i> Filter
            </button>
        </form>
    </div>

    <!-- Summary Cards -->
<div class="grid grid-cols-1 md:grid-cols-5 gap-4">
    <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-sm text-gray-500 dark:text-gray-400">Total Sales</p>
                <p class="text-2xl font-bold text-gray-800 dark:text-white">Rs. {{ number_format($summary['total_sales'], 2) }}</p>
            </div>
            <div class="w-12 h-12 bg-green-100 dark:bg-green-900/30 rounded-lg flex items-center justify-center">
                <i class="fas fa-rupee-sign text-green-600 text-xl"></i>
            </div>
        </div>
    </div>
    <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-sm text-gray-500 dark:text-gray-400">Standalone Product Sales</p>
                <p class="text-2xl font-bold text-blue-600">Rs. {{ number_format($summary['standalone_product_sales'], 2) }}</p>
            </div>
            <div class="w-12 h-12 bg-blue-100 dark:bg-blue-900/30 rounded-lg flex items-center justify-center">
                <i class="fas fa-file-invoice text-blue-600 text-xl"></i>
            </div>
        </div>
    </div>
    <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-sm text-gray-500 dark:text-gray-400">Products in Jobs</p>
                <p class="text-2xl font-bold text-orange-600">Rs. {{ number_format($summary['job_product_sales'], 2) }}</p>
            </div>
            <div class="w-12 h-12 bg-orange-100 dark:bg-orange-900/30 rounded-lg flex items-center justify-center">
                <i class="fas fa-box text-orange-600 text-xl"></i>
            </div>
        </div>
    </div>
    <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-sm text-gray-500 dark:text-gray-400">Custom Job Sales</p>
                <p class="text-2xl font-bold text-purple-600">Rs. {{ number_format($summary['service_sales'], 2) }}</p>
            </div>
            <div class="w-12 h-12 bg-purple-100 dark:bg-purple-900/30 rounded-lg flex items-center justify-center">
                <i class="fas fa-wrench text-purple-600 text-xl"></i>
            </div>
        </div>
    </div>
    <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-sm text-gray-500 dark:text-gray-400">Total Invoices</p>
                <p class="text-2xl font-bold text-gray-800 dark:text-white">{{ $summary['total_bills'] }}</p>
            </div>
            <div class="w-12 h-12 bg-green-100 dark:bg-green-900/30 rounded-lg flex items-center justify-center">
                <i class="fas fa-file-invoice text-green-600 text-xl"></i>
            </div>
        </div>
    </div>
</div>

    <!-- Sales Chart -->
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6">
        <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">Daily Sales Trend</h3>
        <canvas id="salesChart" height="100"></canvas>
    </div>

    <!-- Sales Table -->
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100 dark:border-gray-700 flex justify-between items-center">
            <h3 class="font-semibold text-gray-800 dark:text-white">Sales Details</h3>
            <span class="text-sm text-gray-500 dark:text-gray-400">Total: {{ $paginatedSales->count() }} entries</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50 dark:bg-gray-700">
                    <tr class="text-left text-sm text-gray-500 dark:text-gray-400">
                        <th class="px-6 py-4 font-medium dark:text-white">Type</th>
                        <th class="px-6 py-4 font-medium dark:text-white">Invoice #</th>
                        <th class="px-6 py-4 font-medium dark:text-white">Date</th>
                        <th class="px-6 py-4 font-medium dark:text-white">Customer</th>
                        <th class="px-6 py-4 font-medium text-right">Subtotal</th>
                        <th class="px-6 py-4 font-medium text-right">Tax</th>
                        <th class="px-6 py-4 font-medium text-right">Total</th>
                        <th class="px-6 py-4 font-medium dark:text-white">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    @forelse($paginatedSales as $sale)
                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                        <td class="px-6 py-4">
                            <span class="px-2 py-1 text-xs font-medium rounded-full 
                                {{ $sale->sale_type === 'Product Sale' ? 'bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-400' : 'bg-purple-100 text-purple-700 dark:bg-purple-900/30 dark:text-purple-400' }}">
                                {{ $sale->sale_type }}
                            </span>
                        </td>
                        <td class="px-6 py-4">
                            <a href="{{ $sale->sale_type === 'Product Sale' ? route('bills.show', $sale) : route('jobs.show', $sale) }}" 
                               class="text-primary-500 hover:underline">
                                {{ $sale->bill_number }}
                            </a>
                        </td>
                        <td class="px-6 py-4 text-gray-500 dark:text-gray-400">{{ display_date($sale->bill_date) }}</td>
                        <td class="px-6 py-4 text-gray-800 dark:text-white">{{ $sale->customer_name }}</td>
                        <td class="px-6 py-4 text-right text-gray-800 dark:text-white">Rs. {{ number_format($sale->subtotal, 2) }}</td>
                        <td class="px-6 py-4 text-right text-gray-500 dark:text-gray-400">Rs. {{ number_format($sale->tax_amount, 2) }}</td>
                        <td class="px-6 py-4 text-right font-medium text-gray-800 dark:text-white">Rs. {{ number_format($sale->total_amount, 2) }}</td>
                        <td class="px-6 py-4">
                            <span class="px-2 py-1 text-xs font-medium rounded-full 
                                {{ $sale->payment_status === 'paid' ? 'bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400' : '' }}
                                {{ $sale->payment_status === 'partial' ? 'bg-yellow-100 dark:bg-yellow-900/30 text-yellow-700 dark:text-yellow-400' : '' }}
                                {{ $sale->payment_status === 'unpaid' ? 'bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-400' : '' }}">
                                {{ ucfirst($sale->payment_status) }}
                            </span>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="px-6 py-12 text-center text-gray-500 dark:text-gray-400">
                            No sales found for this period
                        </td>
                    </tr>
                    @endforelse
                </tbody>
                @if($paginatedSales->count() > 0)
                <tfoot class="bg-gray-50 dark:bg-gray-700 font-medium dark:text-white">
                    <tr>
                        <td colspan="4" class="px-6 py-4 text-gray-800 dark:text-white">Total</td>
                        <td class="px-6 py-4 text-right text-gray-800 dark:text-white">Rs. {{ number_format($paginatedSales->sum('subtotal'), 2) }}</td>
                        <td class="px-6 py-4 text-right text-gray-800 dark:text-white">Rs. {{ number_format($paginatedSales->sum('tax_amount'), 2) }}</td>
                        <td class="px-6 py-4 text-right text-gray-800 dark:text-white">Rs. {{ number_format($paginatedSales->sum('total_amount'), 2) }}</td>
                        <td></td>
                    </tr>
                </tfoot>
                @endif
            </table>
        </div>
        <!-- Pagination -->
        <div class="px-6 py-4 border-t border-gray-100 dark:border-gray-700">
            {{ $paginatedSales->links() }}
        </div>
    </div>
</div>

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const ctx = document.getElementById('salesChart').getContext('2d');
    new Chart(ctx, {
        type: 'line',
        data: {
            labels: @json($chartData['labels']),
            datasets: [{
                label: 'Sales',
                data: @json($chartData['values']),
                borderColor: '#f97316',
                backgroundColor: 'rgba(249, 115, 22, 0.1)',
                fill: true,
                tension: 0.4
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: {
                    display: false
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: function(value) {
                            return 'Rs. ' + value.toLocaleString();
                        }
                    }
                }
            }
        }
    });
});
</script>
@endpush
@endsection