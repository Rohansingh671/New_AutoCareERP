@extends('layouts.app')

@section('title', 'Jobs Report')

@php use Illuminate\Support\Str; @endphp

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-white">Jobs Report</h1>
            <p class="text-gray-500 dark:text-gray-400">Comprehensive job billing analysis and reporting</p>
        </div>
        <div class="flex items-center gap-3">
            <form action="{{ route('job-reports.jobs.export') }}" method="POST" class="inline">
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
                    <p class="text-xs text-gray-500 dark:text-gray-400 uppercase tracking-wide">Total Jobs</p>
                    <p class="text-2xl font-bold text-gray-800 dark:text-white mt-1">{{ number_format($totalJobs ?? 0) }}</p>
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
    </div>

    <!-- Filters -->
    <div class="bg-white dark:bg-gray-800 rounded-xl p-4 shadow-sm border border-gray-100 dark:border-gray-700">
        <form action="{{ route('job-reports.jobs') }}" method="GET" class="grid grid-cols-1 md:grid-cols-5 gap-4">
            <div>
                <input type="text" name="search" value="{{ request('search') }}"
                    placeholder="Search jobs..."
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
            <div class="flex gap-2 col-span-full md:col-span-1">
                <button type="submit" class="flex-1 px-4 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors">
                    <i class="fas fa-search mr-2"></i> Filter
                </button>
                <a href="{{ route('job-reports.jobs') }}" class="px-4 py-2 text-gray-500 hover:text-gray-700 dark:text-gray-300 flex items-center">
                    <i class="fas fa-times mr-1"></i> Clear
                </a>
            </div>
        </form>
    </div>

    <!-- Jobs Table - ALL details displayed -->
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50 dark:bg-gray-700 sticky top-0 z-10">
                    <tr class="text-left text-sm text-gray-500 dark:text-gray-400">
                        <th class="px-4 py-4 w-10">
                            <input type="checkbox" x-model="selectAll" @change="toggleSelectAll()" class="w-4 h-4 text-primary-500 border-gray-300 rounded focus:ring-primary-500">
                        </th>
                        <th class="px-3 py-3 font-medium dark:text-white whitespace-nowrap">Bill #</th>
                        <th class="px-3 py-3 font-medium dark:text-white whitespace-nowrap">Date</th>
                        <th class="px-3 py-3 font-medium dark:text-white whitespace-nowrap">Customer</th>
                        <th class="px-3 py-3 font-medium dark:text-white whitespace-nowrap">Contact</th>
                        <th class="px-3 py-3 font-medium dark:text-white whitespace-nowrap">Address</th>
                        <th class="px-3 py-3 font-medium dark:text-white whitespace-nowrap">PAN/VAT</th>
                        <th class="px-3 py-3 font-medium dark:text-white whitespace-nowrap">Reg No.</th>
                        <th class="px-3 py-3 font-medium dark:text-white whitespace-nowrap">Vehicle</th>
                        <th class="px-3 py-3 font-medium dark:text-white whitespace-nowrap">Model</th>
                        <th class="px-3 py-3 font-medium dark:text-white whitespace-nowrap">VIN</th>
                        <th class="px-3 py-3 font-medium dark:text-white whitespace-nowrap">Engine</th>
                        <th class="px-3 py-3 font-medium dark:text-white whitespace-nowrap">Type</th>
                        <th class="px-3 py-3 font-medium dark:text-white whitespace-nowrap">Power</th>
                        <th class="px-3 py-3 font-medium dark:text-white whitespace-nowrap">Millage</th>
                        <th class="px-3 py-3 font-medium dark:text-white whitespace-nowrap">Technician</th>
                        <th class="px-3 py-3 font-medium dark:text-white whitespace-nowrap">Supervisor</th>
                        <th class="px-3 py-3 font-medium dark:text-white whitespace-nowrap">Contact Person</th>
                        <th class="px-3 py-3 font-medium dark:text-white whitespace-nowrap">Person Contact</th>
                        <th class="px-3 py-3 font-medium dark:text-white whitespace-nowrap text-right">Subtotal</th>
                        <th class="px-3 py-3 font-medium dark:text-white whitespace-nowrap text-right">Discount</th>
                        <th class="px-3 py-3 font-medium dark:text-white whitespace-nowrap text-right">Tax</th>
                        <th class="px-3 py-3 font-medium dark:text-white whitespace-nowrap text-center">VAT Rate</th>
                        <th class="px-3 py-3 font-medium dark:text-white whitespace-nowrap text-right">Total</th>
                        <th class="px-3 py-3 font-medium dark:text-white whitespace-nowrap text-right">Paid</th>
                        <th class="px-3 py-3 font-medium dark:text-white whitespace-nowrap text-right">Due</th>
                        <th class="px-3 py-3 font-medium dark:text-white whitespace-nowrap">Payment</th>
                        <th class="px-3 py-3 font-medium dark:text-white whitespace-nowrap">Status</th>
                        <th class="px-3 py-3 font-medium dark:text-white whitespace-nowrap">Purpose</th>
                        <th class="px-3 py-3 font-medium dark:text-white whitespace-nowrap">Reported Defects</th>
                        <th class="px-3 py-3 font-medium dark:text-white whitespace-nowrap">Completed Actions</th>
                        <th class="px-3 py-3 font-medium dark:text-white whitespace-nowrap">Pending Defects</th>
                        <th class="px-3 py-3 font-medium dark:text-white whitespace-nowrap">Inspection Report</th>
                        <th class="px-3 py-3 font-medium dark:text-white whitespace-nowrap">Notes</th>
                        <th class="px-3 py-3 font-medium dark:text-white whitespace-nowrap">Created At</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    @forelse($jobs as $job)
                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                        <td class="px-4 py-4">
                            <input type="checkbox" class="w-4 h-4 text-primary-500 border-gray-300 rounded focus:ring-primary-500">
                        </td>
                        <td class="px-3 py-3 whitespace-nowrap">
                            <span class="font-medium text-primary-500">{{ $job->bill_number }}</span>
                            @if($job->is_locked)<i class="fas fa-lock text-xs text-orange-500 ml-1"></i>@endif
                        </td>
                        <td class="px-3 py-3 text-gray-600 dark:text-gray-400 whitespace-nowrap">
                            {{ display_date($job->bill_date) }}
                        </td>
                        <td class="px-3 py-3 font-medium text-gray-800 dark:text-white whitespace-nowrap">{{ $job->customer_name }}</td>
                        <td class="px-3 py-3 text-gray-600 dark:text-gray-400 whitespace-nowrap">{{ $job->contact_number ?? '-' }}</td>
                        <td class="px-3 py-3 text-gray-600 dark:text-gray-400 whitespace-nowrap">{{ $job->customer_address ?? '-' }}</td>
                        <td class="px-3 py-3 text-gray-600 dark:text-gray-400 whitespace-nowrap">{{ $job->customer_vat ?? '-' }}</td>
                        <td class="px-3 py-3 font-medium text-gray-800 dark:text-white whitespace-nowrap">{{ $job->register_number ?? '-' }}</td>
                        <td class="px-3 py-3 text-gray-800 dark:text-white whitespace-nowrap">{{ $job->vehicle_brand ?? '-' }}</td>
                        <td class="px-3 py-3 text-gray-800 dark:text-white whitespace-nowrap">{{ $job->vehicle_model ?? '-' }}</td>
                        <td class="px-3 py-3 text-gray-600 dark:text-gray-400 whitespace-nowrap">{{ $job->vin_number ?? '-' }}</td>
                        <td class="px-3 py-3 text-gray-600 dark:text-gray-400 whitespace-nowrap">{{ $job->engine_number ?? '-' }}</td>
                        <td class="px-3 py-3 whitespace-nowrap">
                            <span class="px-2 py-1 rounded-full text-xs font-medium 
                                {{ $job->fuel_battery_type === 'Battery' ? 'bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-300' : 'bg-orange-100 text-orange-800 dark:bg-orange-900/30 dark:text-orange-300' }}">
                                {{ $job->fuel_battery_type ?? '-' }}
                            </span>
                        </td>
                        <td class="px-3 py-3 text-gray-600 dark:text-gray-400 whitespace-nowrap">{{ $job->power_value ?? '-' }}</td>
                        <td class="px-3 py-3 text-gray-600 dark:text-gray-400 whitespace-nowrap">{{ $job->millage ?? '-' }}</td>
                        <td class="px-3 py-3 text-gray-600 dark:text-gray-400 whitespace-nowrap">{{ $job->technician_name ?? '-' }}</td>
                        <td class="px-3 py-3 text-gray-600 dark:text-gray-400 whitespace-nowrap">{{ $job->supervisor ?? '-' }}</td>
                        <td class="px-3 py-3 text-gray-600 dark:text-gray-400 whitespace-nowrap">{{ $job->contact_person ?? '-' }}</td>
                        <td class="px-3 py-3 text-gray-600 dark:text-gray-400 whitespace-nowrap">{{ $job->person_contact_number ?? '-' }}</td>
                        <td class="px-3 py-3 text-gray-600 dark:text-gray-400 whitespace-nowrap">Rs. {{ number_format($job->subtotal, 2) }}</td>
                        <td class="px-3 py-3 text-gray-600 dark:text-gray-400 whitespace-nowrap">Rs. {{ number_format($job->discount_amount ?? 0, 2) }}</td>
                        <td class="px-3 py-3 text-gray-600 dark:text-gray-400 whitespace-nowrap">Rs. {{ number_format($job->tax_amount, 2) }}</td>
                        <td class="px-3 py-3 text-gray-600 dark:text-gray-400 whitespace-nowrap">{{ $job->vat_rate ?? 0 }}%</td>
                        <td class="px-3 py-3 font-bold text-gray-800 dark:text-white whitespace-nowrap">Rs. {{ number_format($job->total_amount, 2) }}</td>
                        <td class="px-3 py-3 text-green-600 dark:text-green-400 whitespace-nowrap">Rs. {{ number_format($job->paid_amount, 2) }}</td>
                        <td class="px-3 py-3 text-red-600 dark:text-red-400 whitespace-nowrap">Rs. {{ number_format($job->total_amount - $job->paid_amount, 2) }}</td>
                        <td class="px-3 py-3 whitespace-nowrap">
                            @if($job->status === 'cancelled')
                            <span class="px-2 py-1 rounded-full text-xs font-medium bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-400">N/A</span>
                            @elseif($job->payment_status === 'paid')
                            <span class="px-2 py-1 rounded-full text-xs font-medium bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-300">Paid</span>
                            @elseif($job->payment_status === 'partial')
                            <span class="px-2 py-1 rounded-full text-xs font-medium bg-yellow-100 text-yellow-800 dark:bg-yellow-900/30 dark:text-yellow-300">Partial</span>
                            @else
                            <span class="px-2 py-1 rounded-full text-xs font-medium bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-300">Unpaid</span>
                            @endif
                        </td>
                        <td class="px-3 py-3 whitespace-nowrap">
                            @if($job->status === 'cancelled')
                            <span class="px-2 py-1 rounded-full text-xs font-medium bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-300">Cancelled</span>
                            @else
                            <span class="px-2 py-1 rounded-full text-xs font-medium bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-300">Active</span>
                            @endif
                        </td>
                        <td class="px-3 py-3 text-gray-600 dark:text-gray-400 max-w-[150px]">
                            @if($job->purpose)
                            @php
                            $purposes = is_array($job->purpose) ? $job->purpose : json_decode($job->purpose, true);
                            @endphp
                            @if(is_array($purposes))
                            {{ Str::limit(implode(', ', $purposes), 50) }}
                            @else
                            {{ Str::limit($job->purpose, 50) }}
                            @endif
                            @else
                            -
                            @endif
                        </td>
                        <td class="px-3 py-3 text-gray-600 dark:text-gray-400 max-w-[200px]">
                            {{ $job->reported_defects ? Str::limit($job->reported_defects, 50) : '-' }}
                        </td>
                        <td class="px-3 py-3 text-gray-600 dark:text-gray-400 max-w-[200px]">
                            {{ $job->completed_actions ? Str::limit($job->completed_actions, 50) : '-' }}
                        </td>
                        <td class="px-3 py-3 text-gray-600 dark:text-gray-400 max-w-[200px]">
                            {{ $job->pending_defects ? Str::limit($job->pending_defects, 50) : '-' }}
                        </td>
                        <td class="px-3 py-3 text-gray-600 dark:text-gray-400 max-w-[200px]">
                            {{ $job->inspection_report ? Str::limit($job->inspection_report, 50) : '-' }}
                        </td>
                        <td class="px-3 py-3 text-gray-600 dark:text-gray-400 max-w-[200px]">
                            {{ $job->notes ? Str::limit($job->notes, 50) : '-' }}
                        </td>
                        <td class="px-3 py-3 text-gray-600 dark:text-gray-400 whitespace-nowrap">
                            {{ $job->created_at ? date('Y-m-d H:i', strtotime($job->created_at)) : '-' }}
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="35" class="px-6 py-12 text-center">
                            <div class="flex flex-col items-center">
                                <div class="w-16 h-16 bg-gray-100 dark:bg-gray-700 rounded-full flex items-center justify-center mb-4">
                                    <i class="fas fa-file-invoice text-gray-400 dark:text-gray-500 text-2xl"></i>
                                </div>
                                <p class="text-gray-500 dark:text-gray-400">No jobs found</p>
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
</div>
@endsection