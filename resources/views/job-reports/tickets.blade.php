@extends('layouts.app')

@section('title', 'Ticket Report')

@php use Illuminate\Support\Str; @endphp

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-white">Ticket Report</h1>
            <p class="text-gray-500 dark:text-gray-400">Comprehensive ticket analysis and reporting</p>
        </div>
        <div class="flex items-center gap-3">
            <form action="{{ route('job-reports.tickets.export') }}" method="POST" class="inline">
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
                    <p class="text-xs text-gray-500 dark:text-gray-400 uppercase tracking-wide">Total Tickets</p>
                    <p class="text-2xl font-bold text-gray-800 dark:text-white mt-1">{{ number_format($totalTickets ?? 0) }}</p>
                </div>
                <div class="w-10 h-10 bg-blue-100 dark:bg-blue-900/30 rounded-full flex items-center justify-center">
                    <i class="fas fa-ticket-alt text-blue-600 dark:text-blue-400"></i>
                </div>
            </div>
        </div>

        <div class="bg-white dark:bg-gray-800 rounded-xl p-4 shadow-sm border border-gray-100 dark:border-gray-700">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs text-gray-500 dark:text-gray-400 uppercase tracking-wide">Opened</p>
                    <p class="text-2xl font-bold text-yellow-600 dark:text-yellow-400 mt-1">{{ number_format($openedTickets ?? 0) }}</p>
                </div>
                <div class="w-10 h-10 bg-yellow-100 dark:bg-yellow-900/30 rounded-full flex items-center justify-center">
                    <i class="fas fa-folder-open text-yellow-600 dark:text-yellow-400"></i>
                </div>
            </div>
        </div>

        <div class="bg-white dark:bg-gray-800 rounded-xl p-4 shadow-sm border border-gray-100 dark:border-gray-700">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs text-gray-500 dark:text-gray-400 uppercase tracking-wide">Closed</p>
                    <p class="text-2xl font-bold text-green-600 dark:text-green-400 mt-1">{{ number_format($closedTickets ?? 0) }}</p>
                </div>
                <div class="w-10 h-10 bg-green-100 dark:bg-green-900/30 rounded-full flex items-center justify-center">
                    <i class="fas fa-check-circle text-green-600 dark:text-green-400"></i>
                </div>
            </div>
        </div>

        <div class="bg-white dark:bg-gray-800 rounded-xl p-4 shadow-sm border border-gray-100 dark:border-gray-700">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs text-gray-500 dark:text-gray-400 uppercase tracking-wide">Not Opened</p>
                    <p class="text-2xl font-bold text-red-600 dark:text-red-400 mt-1">{{ number_format($notOpenedTickets ?? 0) }}</p>
                </div>
                <div class="w-10 h-10 bg-red-100 dark:bg-red-900/30 rounded-full flex items-center justify-center">
                    <i class="fas fa-clock text-red-600 dark:text-red-400"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters -->
    <div class="bg-white dark:bg-gray-800 rounded-xl p-4 shadow-sm border border-gray-100 dark:border-gray-700">
        <form action="{{ route('job-reports.tickets') }}" method="GET" class="grid grid-cols-1 md:grid-cols-5 gap-4">
            <div>
                <input type="text" name="search" value="{{ request('search') }}"
                    placeholder="Search tickets..."
                    class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
            </div>
            <div>
                <x-date-input name="date_from" :value="request('date_from')" />
            </div>
            <div>
                <x-date-input name="date_to" :value="request('date_to')" />
            </div>
            <div>
                <select name="status" class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                    <option value="">All Status</option>
                    <option value="Opened" {{ request('status') === 'Opened' ? 'selected' : '' }}>Opened</option>
                    <option value="Closed" {{ request('status') === 'Closed' ? 'selected' : '' }}>Closed</option>
                    <option value="Not Opened" {{ request('status') === 'Not Opened' ? 'selected' : '' }}>Not Opened</option>
                </select>
            </div>
            <div class="flex gap-2 col-span-full md:col-span-1">
                <button type="submit" class="flex-1 px-4 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors">
                    <i class="fas fa-search mr-2"></i> Filter
                </button>
                <a href="{{ route('job-reports.tickets') }}" class="px-4 py-2 text-gray-500 hover:text-gray-700 dark:text-gray-300 flex items-center">
                    <i class="fas fa-times mr-1"></i> Clear
                </a>
            </div>
        </form>
    </div>

    <!-- Tickets Table - ALL details displayed -->
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50 dark:bg-gray-700 sticky top-0 z-10">
                    <tr class="text-left text-sm text-gray-500 dark:text-gray-400">
                        <th class="px-4 py-4 w-10">
                            <input type="checkbox" x-model="selectAll" @change="toggleSelectAll()" class="w-4 h-4 text-primary-500 border-gray-300 rounded focus:ring-primary-500">
                        </th>
                        <th class="px-3 py-3 font-medium dark:text-white whitespace-nowrap">Ticket #</th>
                        <th class="px-3 py-3 font-medium dark:text-white whitespace-nowrap">Date</th>
                        <th class="px-3 py-3 font-medium dark:text-white whitespace-nowrap">Reg No.</th>
                        <th class="px-3 py-3 font-medium dark:text-white whitespace-nowrap">Customer</th>
                        <th class="px-3 py-3 font-medium dark:text-white whitespace-nowrap">Contact</th>
                        <th class="px-3 py-3 font-medium dark:text-white whitespace-nowrap">Address</th>
                        <th class="px-3 py-3 font-medium dark:text-white whitespace-nowrap">PAN/VAT</th>
                        <th class="px-3 py-3 font-medium dark:text-white whitespace-nowrap">Vehicle</th>
                        <th class="px-3 py-3 font-medium dark:text-white whitespace-nowrap">Model</th>
                        <th class="px-3 py-3 font-medium dark:text-white whitespace-nowrap">Year</th>
                        <th class="px-3 py-3 font-medium dark:text-white whitespace-nowrap">Color</th>
                        <th class="px-3 py-3 font-medium dark:text-white whitespace-nowrap">VIN</th>
                        <th class="px-3 py-3 font-medium dark:text-white whitespace-nowrap">Engine</th>
                        <th class="px-3 py-3 font-medium dark:text-white whitespace-nowrap">Type</th>
                        <th class="px-3 py-3 font-medium dark:text-white whitespace-nowrap">Power</th>
                        <th class="px-3 py-3 font-medium dark:text-white whitespace-nowrap">Millage</th>
                        <th class="px-3 py-3 font-medium dark:text-white whitespace-nowrap">Status</th>
                        <th class="px-3 py-3 font-medium dark:text-white whitespace-nowrap">Purpose</th>
                        <th class="px-3 py-3 font-medium dark:text-white whitespace-nowrap">Technician</th>
                        <th class="px-3 py-3 font-medium dark:text-white whitespace-nowrap">Supervisor</th>
                        <th class="px-3 py-3 font-medium dark:text-white whitespace-nowrap">Contact Person</th>
                        <th class="px-3 py-3 font-medium dark:text-white whitespace-nowrap">Person Contact</th>
                        <th class="px-3 py-3 font-medium dark:text-white whitespace-nowrap">DateTime In</th>
                        <th class="px-3 py-3 font-medium dark:text-white whitespace-nowrap">DateTime Out</th>
                        <th class="px-3 py-3 font-medium dark:text-white whitespace-nowrap">Reported Defects</th>
                        <th class="px-3 py-3 font-medium dark:text-white whitespace-nowrap">Completed Actions</th>
                        <th class="px-3 py-3 font-medium dark:text-white whitespace-nowrap">Pending Defects</th>
                        <th class="px-3 py-3 font-medium dark:text-white whitespace-nowrap">Inspection Report</th>
                        <th class="px-3 py-3 font-medium dark:text-white whitespace-nowrap">Notes</th>
                        <th class="px-3 py-3 font-medium dark:text-white whitespace-nowrap">Created At</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    @forelse($tickets as $ticket)
                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                        <td class="px-4 py-4">
                            <input type="checkbox" class="w-4 h-4 text-primary-500 border-gray-300 rounded focus:ring-primary-500">
                        </td>
                        <td class="px-3 py-3 whitespace-nowrap">
                            <span class="font-medium text-primary-500">{{ $ticket->ticket_number }}</span>
                        </td>
                        <td class="px-3 py-3 text-gray-600 dark:text-gray-400 whitespace-nowrap">
                            {{ display_date($ticket->ticket_date) }}
                        </td>
                        <td class="px-3 py-3 font-medium text-gray-800 dark:text-white whitespace-nowrap">{{ $ticket->register_number ?? '-' }}</td>
                        <td class="px-3 py-3 font-medium text-gray-800 dark:text-white whitespace-nowrap">{{ $ticket->customer_name ?? '-' }}</td>
                        <td class="px-3 py-3 text-gray-600 dark:text-gray-400 whitespace-nowrap">{{ $ticket->contact_number ?? '-' }}</td>
                        <td class="px-3 py-3 text-gray-600 dark:text-gray-400 whitespace-nowrap">{{ $ticket->customer_address ?? '-' }}</td>
                        <td class="px-3 py-3 text-gray-600 dark:text-gray-400 whitespace-nowrap">{{ $ticket->customer_vat ?? '-' }}</td>
                        <td class="px-3 py-3 text-gray-800 dark:text-white whitespace-nowrap">{{ $ticket->vehicle_brand ?? '-' }}</td>
                        <td class="px-3 py-3 text-gray-800 dark:text-white whitespace-nowrap">{{ $ticket->vehicle_model ?? '-' }}</td>
                        <td class="px-3 py-3 text-gray-600 dark:text-gray-400 whitespace-nowrap">{{ $ticket->year ?? '-' }}</td>
                        <td class="px-3 py-3 text-gray-600 dark:text-gray-400 whitespace-nowrap">{{ $ticket->vehicle_colour ?? '-' }}</td>
                        <td class="px-3 py-3 text-gray-600 dark:text-gray-400 whitespace-nowrap">{{ $ticket->vin_number ?? '-' }}</td>
                        <td class="px-3 py-3 text-gray-600 dark:text-gray-400 whitespace-nowrap">{{ $ticket->engine_number ?? '-' }}</td>
                        <td class="px-3 py-3 whitespace-nowrap">
                            <span class="px-2 py-1 rounded-full text-xs font-medium 
                            {{ $ticket->fuel_battery_type === 'Battery' ? 'bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-300' : 'bg-orange-100 text-orange-800 dark:bg-orange-900/30 dark:text-orange-300' }}">
                                {{ $ticket->fuel_battery_type ?? '-' }}
                            </span>
                        </td>
                        <td class="px-3 py-3 text-gray-600 dark:text-gray-400 whitespace-nowrap">{{ $ticket->power_value ?? '-' }}</td>
                        <td class="px-3 py-3 text-gray-600 dark:text-gray-400 whitespace-nowrap">{{ $ticket->millage ?? '-' }}</td>
                        <td class="px-3 py-3 whitespace-nowrap">
                            @if($ticket->ticket_status === 'Closed')
                            <span class="px-2 py-1 rounded-full text-xs font-medium bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-300">Closed</span>
                            @elseif($ticket->ticket_status === 'Opened')
                            <span class="px-2 py-1 rounded-full text-xs font-medium bg-yellow-100 text-yellow-800 dark:bg-yellow-900/30 dark:text-yellow-300">Opened</span>
                            @else
                            <span class="px-2 py-1 rounded-full text-xs font-medium bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-300">Not Opened</span>
                            @endif
                        </td>
                        <td class="px-3 py-3 text-gray-600 dark:text-gray-400 max-w-[150px]">
                            @if($ticket->purpose)
                            @php
                            $purposes = is_array($ticket->purpose) ? $ticket->purpose : json_decode($ticket->purpose, true);
                            @endphp
                            @if(is_array($purposes))
                            {{ Str::limit(implode(', ', $purposes), 50) }}
                            @else
                            {{ Str::limit($ticket->purpose, 50) }}
                            @endif
                            @else
                            -
                            @endif
                        </td>
                        <td class="px-3 py-3 text-gray-600 dark:text-gray-400 whitespace-nowrap">{{ $ticket->technician_name ?? '-' }}</td>
                        <td class="px-3 py-3 text-gray-600 dark:text-gray-400 whitespace-nowrap">{{ $ticket->supervisor ?? '-' }}</td>
                        <td class="px-3 py-3 text-gray-600 dark:text-gray-400 whitespace-nowrap">{{ $ticket->contact_person ?? '-' }}</td>
                        <td class="px-3 py-3 text-gray-600 dark:text-gray-400 whitespace-nowrap">{{ $ticket->person_contact_number ?? '-' }}</td>
                        <td class="px-3 py-3 text-gray-600 dark:text-gray-400 whitespace-nowrap">
                            {{ $ticket->datetime_in ? date('Y-m-d H:i', strtotime($ticket->datetime_in)) : '-' }}
                        </td>
                        <td class="px-3 py-3 text-gray-600 dark:text-gray-400 whitespace-nowrap">
                            {{ $ticket->datetime_out ? date('Y-m-d H:i', strtotime($ticket->datetime_out)) : '-' }}
                        </td>
                        <td class="px-3 py-3 text-gray-600 dark:text-gray-400 max-w-[200px]">
                            {{ $ticket->reported_defects ? Str::limit($ticket->reported_defects, 50) : '-' }}
                        </td>
                        <td class="px-3 py-3 text-gray-600 dark:text-gray-400 max-w-[200px]">
                            {{ $ticket->completed_actions ? Str::limit($ticket->completed_actions, 50) : '-' }}
                        </td>
                        <td class="px-3 py-3 text-gray-600 dark:text-gray-400 max-w-[200px]">
                            {{ $ticket->pending_defects ? Str::limit($ticket->pending_defects, 50) : '-' }}
                        </td>
                        <td class="px-3 py-3 text-gray-600 dark:text-gray-400 max-w-[200px]">
                            {{ $ticket->inspection_report ? Str::limit($ticket->inspection_report, 50) : '-' }}
                        </td>
                        <td class="px-3 py-3 text-gray-600 dark:text-gray-400 max-w-[200px]">
                            {{ $ticket->notes ? Str::limit($ticket->notes, 50) : '-' }}
                        </td>
                        <td class="px-3 py-3 text-gray-600 dark:text-gray-400 whitespace-nowrap">
                            {{ $ticket->created_at ? date('Y-m-d H:i', strtotime($ticket->created_at)) : '-' }}
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="30" class="px-6 py-12 text-center">
                            <div class="flex flex-col items-center">
                                <div class="w-16 h-16 bg-gray-100 dark:bg-gray-700 rounded-full flex items-center justify-center mb-4">
                                    <i class="fas fa-ticket-alt text-gray-400 dark:text-gray-500 text-2xl"></i>
                                </div>
                                <p class="text-gray-500 dark:text-gray-400">No tickets found</p>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($tickets->hasPages())
        <div class="px-6 py-4 border-t border-gray-100 dark:border-gray-700 bg-gray-50 dark:bg-gray-700/30">
            {{ $tickets->appends(request()->query())->links() }}
        </div>
        @endif
    </div>
</div>
@endsection