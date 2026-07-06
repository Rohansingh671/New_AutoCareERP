@extends('layouts.app')

@section('title', 'Tickets')

@section('content')
<div class="space-y-6">
    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-white">Service Tickets</h1>
            <p class="text-gray-500 dark:text-gray-400 mt-1">Manage vehicle service and repair tickets</p>
        </div>
        <a href="{{ route('tickets.create') }}" @click.prevent="openTab('{{ route('tickets.create') }}', 'New Ticket', 'fa-ticket-alt')"
           class="inline-flex items-center px-4 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors">
            <i class="fas fa-plus mr-2"></i> New Ticket
        </a>
    </div>

    {{-- Stats Cards --}}
    <!-- <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700 p-4">
            <p class="text-xs text-gray-500 uppercase">Total Tickets</p>
            <p class="text-xl font-bold text-gray-800 dark:text-white">{{ number_format($totalTickets) }}</p>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700 p-4">
            <p class="text-xs text-gray-500 uppercase">Opened Tickets</p>
            <p class="text-xl font-bold text-yellow-600">{{ number_format($openedTickets) }}</p>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700 p-4">
            <p class="text-xs text-gray-500 uppercase">Closed Tickets</p>
            <p class="text-xl font-bold text-green-600">{{ number_format($closedTickets) }}</p>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700 p-4">
            <p class="text-xs text-gray-500 uppercase">Not Opened</p>
            <p class="text-xl font-bold text-gray-600">{{ number_format($notOpenedTickets) }}</p>
        </div>
    </div> -->

    {{-- Search and Filter --}}
    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700 p-4">
        <form method="GET" action="{{ route('tickets.index') }}" class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <div class="relative">
                <span class="absolute left-3 top-2.5 text-gray-400"><i class="fas fa-search"></i></span>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Search customer..."
                    class="w-full pl-10 pr-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
            </div>
            <div>
                <select name="status" class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500">
                    <option value="">All Status</option>
                    <option value="Not Opened" {{ request('status') == 'Not Opened' ? 'selected' : '' }}>Not Opened</option>
                    <option value="Opened" {{ request('status') == 'Opened' ? 'selected' : '' }}>Opened</option>
                    <option value="Closed" {{ request('status') == 'Closed' ? 'selected' : '' }}>Closed</option>
                </select>
            </div>
            <div>
                <select name="type" class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500">
                    <option value="">All Types</option>
                    <option value="Fuel" {{ request('type') == 'Fuel' ? 'selected' : '' }}>Fuel Vehicle</option>
                    <option value="Battery" {{ request('type') == 'Battery' ? 'selected' : '' }}>Battery Vehicle</option>
                </select>
            </div>
            <div class="flex gap-2">
                <button type="submit" class="flex-1 px-4 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors">
                    <i class="fas fa-filter mr-1"></i> Filter
                </button>
                @if(request('search') || request('status') || request('type'))
                <a href="{{ route('tickets.index') }}" class="px-4 py-2 text-gray-500 hover:text-gray-700 dark:text-gray-300 flex items-center">
                    <i class="fas fa-times"></i>
                </a>
                @endif
            </div>
        </form>
    </div>

    {{-- Tickets Table --}}
    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700 overflow-x-auto">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[1200px]">
                <thead>
                    <tr class="bg-gray-50 dark:bg-gray-700/50">
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Ticket No.</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Customer Name</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Contact</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Job Date</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Reg. No.</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Vehicle Brand</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Engine No.</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Ticket Status</th>
                        <th class="px-4 py-3 text-center text-xs font-semibold text-gray-500 uppercase no-sort">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    @forelse($tickets as $ticket)
                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/30">
                        <td class="px-4 py-3 text-sm font-medium text-gray-800 dark:text-white">
                            <a href="{{ route('tickets.show', $ticket) }}" @click.prevent="openTab('{{ route('tickets.show', $ticket) }}', 'Ticket #{{ $ticket->ticket_number }}', 'fa-ticket-alt')" class="text-primary-500 hover:underline font-mono">
                                {{ $ticket->ticket_number }}
                            </a>
                        </td>
                        <td class="px-4 py-3 text-sm text-gray-800 dark:text-white">{{ $ticket->customer_name ?? '-' }}</td>
                        <td class="px-4 py-3 text-sm text-gray-600 dark:text-gray-300">{{ $ticket->contact_number ?? '-' }}</td>
                        <td class="px-4 py-3 text-sm text-gray-600 dark:text-gray-300">{{ display_date($ticket->ticket_date) }}</td>
                        <td class="px-4 py-3 text-sm text-gray-600 dark:text-gray-300">{{ $ticket->register_number ?? '-' }}</td>
                        <td class="px-4 py-3 text-sm text-gray-600 dark:text-gray-300">{{ $ticket->vehicle_brand ?? '-' }}</td>
                        <td class="px-4 py-3 text-sm text-gray-600 dark:text-gray-300">{{ $ticket->engine_number ?? '-' }}</td>
                        <td class="px-4 py-3 text-sm">
                            @php
                                $statusColor = match($ticket->ticket_status) {
                                    'Opened' => 'yellow',
                                    'Closed' => 'green',
                                    'Not Opened' => 'gray',
                                    default => 'gray'
                                };
                            @endphp
                            <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-{{ $statusColor }}-100 text-{{ $statusColor }}-700 dark:bg-{{ $statusColor }}-900/30 dark:text-{{ $statusColor }}-400">
                                {{ $ticket->ticket_status ?? 'Not Opened' }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-sm text-center">
                            <div class="flex items-center justify-center gap-2">
                                {{-- View Button --}}
                                <a href="{{ route('tickets.show', $ticket) }}" @click.prevent="openTab('{{ route('tickets.show', $ticket) }}', 'Ticket #{{ $ticket->ticket_number }}', 'fa-ticket-alt')"
                                   class="p-1.5 text-gray-400 hover:text-blue-500 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg transition-colors" title="View">
                                    <i class="fas fa-eye"></i>
                                </a>
                                
                                {{-- Edit Button --}}
                                <a href="{{ route('tickets.edit', $ticket) }}" @click.prevent="openTab('{{ route('tickets.edit', $ticket) }}', 'Edit Ticket #{{ $ticket->ticket_number }}', 'fa-edit')"
                                   class="p-1.5 text-gray-400 hover:text-yellow-500 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg transition-colors" title="Edit">
                                    <i class="fas fa-edit"></i>
                                </a>
                                
                                {{-- Delete Button --}}
                                <form action="{{ route('tickets.destroy', $ticket) }}" method="POST" class="inline" onsubmit="return confirm('Are you sure you want to delete this ticket?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="p-1.5 text-gray-400 hover:text-red-500 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg transition-colors" title="Delete">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="18" class="px-6 py-12 text-center text-gray-400">
                            <i class="fas fa-ticket-alt text-4xl mb-3 block"></i>
                            No tickets found.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($tickets->hasPages())
        <div class="px-6 py-4 border-t border-gray-100 dark:border-gray-700">
            {{ $tickets->links() }}
        </div>
        @endif
    </div>
</div>
@endsection