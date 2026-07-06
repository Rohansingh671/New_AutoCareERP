{{-- Table Widget --}}
<div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
    <div class="flex items-center justify-between mb-4">
        <h3 class="text-lg font-semibold text-gray-800 dark:text-white">{{ $wTitle }}</h3>
    </div>
    <div class="overflow-x-auto">
        @switch($wId)
            @case('recent_bills')
                <table class="w-full">
                    <thead>
                        <tr class="text-left text-sm text-gray-500 dark:text-gray-400 border-b dark:border-gray-700">
                            <th class="pb-3 font-medium">Bill #</th>
                            <th class="pb-3 font-medium">Customer</th>
                            <th class="pb-3 font-medium">Amount</th>
                            <th class="pb-3 font-medium">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y dark:divide-gray-700">
                        @forelse($widgetData['recent_bills'] ?? [] as $bill)
                        <tr class="text-sm">
                            <td class="py-3"><a href="{{ route('bills.show', $bill) }}" class="text-primary-500 hover:underline">{{ $bill->bill_number }}</a></td>
                            <td class="py-3 text-gray-600 dark:text-gray-300">{{ $bill->customer_name }}</td>
                            <td class="py-3 font-medium dark:text-white">Rs. {{ number_format($bill->total_amount, 2) }}</td>
                            <td class="py-3">
                                @if($bill->status === 'cancelled')
                                <span class="px-2 py-1 bg-gray-100 dark:bg-gray-600 text-gray-700 dark:text-gray-300 rounded-full text-xs">Cancelled</span>
                                @elseif($bill->payment_status === 'paid')
                                <span class="px-2 py-1 bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400 rounded-full text-xs">Paid</span>
                                @elseif($bill->payment_status === 'partial')
                                <span class="px-2 py-1 bg-yellow-100 dark:bg-yellow-900/30 text-yellow-700 dark:text-yellow-400 rounded-full text-xs">Partial</span>
                                @else
                                <span class="px-2 py-1 bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-400 rounded-full text-xs">Unpaid</span>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="4" class="py-4 text-center text-gray-500 dark:text-gray-400">No bills yet</td></tr>
                        @endforelse
                    </tbody>
                </table>
                @break

            @case('recent_jobs')
                <table class="w-full">
                    <thead>
                        <tr class="text-left text-sm text-gray-500 dark:text-gray-400 border-b dark:border-gray-700">
                            <th class="pb-3 font-medium">Job #</th>
                            <th class="pb-3 font-medium">Customer</th>
                            <th class="pb-3 font-medium">Vehicle</th>
                            <th class="pb-3 font-medium">Amount</th>
                            <th class="pb-3 font-medium">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y dark:divide-gray-700">
                        @forelse($widgetData['recent_jobs'] ?? [] as $job)
                        <tr class="text-sm">
                            <td class="py-3"><a href="{{ route('jobs.show', $job) }}" class="text-purple-500 hover:underline">{{ $job->bill_number }}</a></td>
                            <td class="py-3 text-gray-600 dark:text-gray-300">{{ $job->customer_name }}</td>
                            <td class="py-3 text-gray-600 dark:text-gray-300">{{ $job->register_number ?? '-' }}</td>
                            <td class="py-3 font-medium dark:text-white">Rs. {{ number_format($job->total_amount, 2) }}</td>
                            <td class="py-3">
                                @if($job->status === 'cancelled')
                                <span class="px-2 py-1 bg-gray-100 dark:bg-gray-600 text-gray-700 dark:text-gray-300 rounded-full text-xs">Cancelled</span>
                                @elseif($job->payment_status === 'paid')
                                <span class="px-2 py-1 bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400 rounded-full text-xs">Paid</span>
                                @elseif($job->payment_status === 'partial')
                                <span class="px-2 py-1 bg-yellow-100 dark:bg-yellow-900/30 text-yellow-700 dark:text-yellow-400 rounded-full text-xs">Partial</span>
                                @else
                                <span class="px-2 py-1 bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-400 rounded-full text-xs">Unpaid</span>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="5" class="py-4 text-center text-gray-500 dark:text-gray-400">No job bills yet</td></tr>
                        @endforelse
                    </tbody>
                </table>
                @break

            @case('overdue_bills')
                <table class="w-full">
                    <thead>
                        <tr class="text-left text-sm text-gray-500 dark:text-gray-400 border-b dark:border-gray-700">
                            <th class="pb-3 font-medium">Bill #</th>
                            <th class="pb-3 font-medium">Customer</th>
                            <th class="pb-3 font-medium">Due</th>
                            <th class="pb-3 font-medium">Outstanding</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y dark:divide-gray-700">
                        @forelse($widgetData['overdue_bills'] ?? [] as $bill)
                        <tr class="text-sm">
                            <td class="py-3"><a href="{{ route('bills.show', $bill) }}" class="text-primary-500 hover:underline">{{ $bill->bill_number }}</a></td>
                            <td class="py-3 text-gray-600 dark:text-gray-300">{{ $bill->customer_name }}</td>
                            <td class="py-3 text-red-500 text-xs">{{ $bill->due_date ? \Carbon\Carbon::parse($bill->due_date)->diffForHumans() : '-' }}</td>
                            <td class="py-3 font-medium text-red-600 dark:text-red-400">Rs. {{ number_format($bill->total_amount - $bill->paid_amount, 2) }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="4" class="py-4 text-center text-gray-500 dark:text-gray-400">No overdue bills</td></tr>
                        @endforelse
                    </tbody>
                </table>
                @break

            @case('low_stock_list')
                <table class="w-full">
                    <thead>
                        <tr class="text-left text-sm text-gray-500 dark:text-gray-400 border-b dark:border-gray-700">
                            <th class="pb-3 font-medium">Product</th>
                            <th class="pb-3 font-medium">Stock</th>
                            <th class="pb-3 font-medium">Min Level</th>
                            <th class="pb-3 font-medium">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y dark:divide-gray-700">
                        @forelse($widgetData['low_stock_products'] ?? [] as $product)
                        <tr class="text-sm">
                            <td class="py-3 text-gray-800 dark:text-white">{{ $product->name }}</td>
                            <td class="py-3 font-medium text-red-600 dark:text-red-400">{{ $product->stock_quantity }}</td>
                            <td class="py-3 text-gray-500">{{ $product->min_stock_level }}</td>
                            <td class="py-3">
                                @if($product->stock_quantity <= 0)
                                <span class="px-2 py-1 bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-400 rounded-full text-xs">Out of Stock</span>
                                @else
                                <span class="px-2 py-1 bg-yellow-100 dark:bg-yellow-900/30 text-yellow-700 dark:text-yellow-400 rounded-full text-xs">Low</span>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="4" class="py-4 text-center text-gray-500 dark:text-gray-400">All stock levels OK</td></tr>
                        @endforelse
                    </tbody>
                </table>
                @break

            @case('recent_purchases')
                <table class="w-full">
                    <thead>
                        <tr class="text-left text-sm text-gray-500 dark:text-gray-400 border-b dark:border-gray-700">
                            <th class="pb-3 font-medium">Reference</th>
                            <th class="pb-3 font-medium">Supplier</th>
                            <th class="pb-3 font-medium">Amount</th>
                            <th class="pb-3 font-medium">Date</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y dark:divide-gray-700">
                        @forelse($widgetData['recent_purchases'] ?? [] as $purchase)
                        <tr class="text-sm">
                            <td class="py-3 text-primary-500">{{ $purchase->reference_number ?? $purchase->id }}</td>
                            <td class="py-3 text-gray-600 dark:text-gray-300">{{ $purchase->supplier_name ?? '-' }}</td>
                            <td class="py-3 font-medium dark:text-white">Rs. {{ number_format($purchase->total_amount ?? 0, 2) }}</td>
                            <td class="py-3 text-gray-500 text-xs">{{ $purchase->purchase_date ? display_date($purchase->purchase_date) : '-' }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="4" class="py-4 text-center text-gray-500 dark:text-gray-400">No purchases yet</td></tr>
                        @endforelse
                    </tbody>
                </table>
                @break

            @case('recent_leaves')
                <table class="w-full">
                    <thead>
                        <tr class="text-left text-sm text-gray-500 dark:text-gray-400 border-b dark:border-gray-700">
                            <th class="pb-3 font-medium">Employee</th>
                            <th class="pb-3 font-medium">Type</th>
                            <th class="pb-3 font-medium">Days</th>
                            <th class="pb-3 font-medium">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y dark:divide-gray-700">
                        @forelse($widgetData['recent_leaves'] ?? [] as $leave)
                        <tr class="text-sm">
                            <td class="py-3 text-gray-800 dark:text-white">{{ $leave->employee->name ?? '-' }}</td>
                            <td class="py-3 text-gray-600 dark:text-gray-300">{{ $leave->leave_type ?? '-' }}</td>
                            <td class="py-3 text-gray-600 dark:text-gray-300">{{ $leave->total_days ?? '-' }}</td>
                            <td class="py-3">
                                @if(($leave->status ?? '') === 'approved')
                                <span class="px-2 py-1 bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400 rounded-full text-xs">Approved</span>
                                @elseif(($leave->status ?? '') === 'rejected')
                                <span class="px-2 py-1 bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-400 rounded-full text-xs">Rejected</span>
                                @else
                                <span class="px-2 py-1 bg-yellow-100 dark:bg-yellow-900/30 text-yellow-700 dark:text-yellow-400 rounded-full text-xs">Pending</span>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="4" class="py-4 text-center text-gray-500 dark:text-gray-400">No leave requests</td></tr>
                        @endforelse
                    </tbody>
                </table>
                @break

            @default
                <p class="text-gray-500 dark:text-gray-400 text-center py-4">No data available</p>
        @endswitch
    </div>
</div>