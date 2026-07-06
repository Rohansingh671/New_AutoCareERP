@extends('layouts.app')

@section('title', 'Vehicle Ledger: ' . ($vehicleInfo['register_number'] ?? $vehicleInfo['vin_number'] ?? 'Unknown Vehicle'))

@section('content')
<div class="space-y-6">
    {{-- Header --}}
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-white">
                {{ $vehicleInfo['vehicle_brand'] }} {{ $vehicleInfo['vehicle_model'] }}
                <span class="text-sm font-normal text-gray-500 dark:text-gray-400 ml-2">
                    ({{ $vehicleInfo['vehicle_colour'] ?? 'N/A' }})
                </span>
            </h1>
            <div class="flex flex-wrap items-center gap-3 mt-1 text-sm text-gray-500 dark:text-gray-400">
                <span><strong>Register #:</strong> {{ $vehicleInfo['register_number'] ?? '-' }}</span>
                <span class="text-gray-300 dark:text-gray-600">|</span>
                <span><strong>VIN:</strong> {{ $vehicleInfo['vin_number'] ?? '-' }}</span>
                <span class="text-gray-300 dark:text-gray-600">|</span>
                <span><strong>Engine:</strong> {{ $vehicleInfo['engine_number'] ?? '-' }}</span>
            </div>
            <div class="flex flex-wrap items-center gap-3 mt-1 text-sm">
                <span class="text-gray-500 dark:text-gray-400">
                    <strong>Customer:</strong> {{ $vehicleInfo['customer_name'] ?? '-' }}
                    @if($vehicleInfo['customer_phone'])
                        ({{ $vehicleInfo['customer_phone'] }})
                    @endif
                </span>
                @if($customers->count() > 1)
                    <span class="text-xs text-amber-600 dark:text-amber-400">
                        <i class="fas fa-info-circle mr-1"></i>
                        This vehicle has {{ $customers->count() }} different customers recorded
                    </span>
                @endif
            </div>
            <p class="text-gray-500 dark:text-gray-400 mt-1 text-sm">
                <i class="fas fa-history mr-1"></i>
                Complete service history for this vehicle ({{ $allTickets->count() }} service records)
            </p>
        </div>
    </div>

    {{-- Vehicle Summary Cards --}}
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700 p-4">
            <p class="text-xs text-gray-500 uppercase">Total Services</p>
            <p class="text-xl font-bold text-blue-600">{{ $allTickets->count() }}</p>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700 p-4">
            <p class="text-xs text-gray-500 uppercase">Total Service Cost</p>
            <p class="text-xl font-bold text-green-600">Rs. {{ number_format($entries->sum('debit'), 2) }}</p>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700 p-4">
            <p class="text-xs text-gray-500 uppercase">Total Payments</p>
            <p class="text-xl font-bold text-red-600">Rs. {{ number_format($entries->sum('credit'), 2) }}</p>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700 p-4">
            <p class="text-xs text-gray-500 uppercase">Outstanding Balance</p>
            <p class="text-xl font-bold text-gray-800 dark:text-white">Rs. {{ number_format(abs($entries->last()->running_balance ?? 0), 2) }} {{ ($entries->last()->running_balance ?? 0) >= 0 ? 'Dr' : 'Cr' }}</p>
        </div>
    </div>

    {{-- Date Filter --}}
    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700 p-4">
        <form method="GET" action="{{ route('tickets.ledger', $ticket) }}" class="flex flex-wrap items-end gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">From Date</label>
                <x-date-input name="from_date" :value="request('from_date', $fromDate)" />
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">To Date</label>
                <x-date-input name="to_date" :value="request('to_date', $toDate)" />
            </div>
            <button type="submit" class="px-4 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors">
                <i class="fas fa-filter mr-1"></i> Filter
            </button>
            <a href="{{ route('tickets.ledger', $ticket) }}" class="px-4 py-2 bg-gray-200 dark:bg-gray-700 text-gray-700 dark:text-gray-300 rounded-lg hover:bg-gray-300 dark:hover:bg-gray-600 transition-colors">
                <i class="fas fa-times mr-1"></i> Reset
            </a>
        </form>
    </div>

    {{-- Related Tickets Information --}}
    @if($allTickets->count() > 1)
        <div class="bg-blue-50 dark:bg-blue-900/20 rounded-xl border border-blue-200 dark:border-blue-800 p-4">
            <p class="text-sm text-blue-700 dark:text-blue-300">
                <i class="fas fa-info-circle mr-2"></i>
                This vehicle has multiple service records across different tickets:
            </p>
            <div class="flex flex-wrap gap-2 mt-2">
                @foreach($allTickets as $t)
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium 
                        {{ $t->id == $ticket->id ? 'bg-primary-100 text-primary-800 dark:bg-primary-900 dark:text-primary-200' : 'bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300' }}">
                        #{{ $t->ticket_number }}
                        @if($t->id == $ticket->id)
                            <span class="ml-1 text-primary-600">(current)</span>
                        @endif
                    </span>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Ledger Table --}}
    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700">
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr class="bg-gray-50 dark:bg-gray-700/50">
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Date</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Ticket #</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Voucher</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Description</th>
                        <th class="px-6 py-3 text-right text-xs font-semibold text-gray-500 uppercase">Debit</th>
                        <th class="px-6 py-3 text-right text-xs font-semibold text-gray-500 uppercase">Credit</th>
                        <th class="px-6 py-3 text-right text-xs font-semibold text-gray-500 uppercase">Balance</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    @forelse($entries as $entry)
                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/30">
                        <td class="px-6 py-3 text-sm text-gray-600 dark:text-gray-300">
                            {{ \Carbon\Carbon::parse($entry->date)->format('Y-m-d') }}
                            <span class="text-xs text-gray-400 dark:text-gray-500 ml-1">
                                ({{ display_date_short(\Carbon\Carbon::parse($entry->date)) }})
                            </span>
                        </td>
                        <td class="px-6 py-3 text-sm">
                            <a href="{{ route('tickets.show', $entry->ticket_number ?? '') }}" class="text-primary-500 hover:text-primary-600">
                                #{{ $entry->ticket_number ?? '-' }}
                            </a>
                        </td>
                        <td class="px-6 py-3 text-sm text-primary-500">{{ $entry->voucher_number ?? '-' }}</td>
                        <td class="px-6 py-3 text-sm text-gray-600 dark:text-gray-300">{{ $entry->description ?: '-' }}</td>
                        <td class="px-6 py-3 text-sm text-right {{ $entry->debit > 0 ? 'text-green-600 font-medium' : 'text-gray-400' }}">
                            {{ $entry->debit > 0 ? number_format($entry->debit, 2) : '-' }}
                        </td>
                        <td class="px-6 py-3 text-sm text-right {{ $entry->credit > 0 ? 'text-red-600 font-medium' : 'text-gray-400' }}">
                            {{ $entry->credit > 0 ? number_format($entry->credit, 2) : '-' }}
                        </td>
                        <td class="px-6 py-3 text-sm text-right font-medium text-gray-800 dark:text-white">
                            {{ number_format(abs($entry->running_balance), 2) }} {{ $entry->running_balance >= 0 ? 'Dr' : 'Cr' }}
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="px-6 py-12 text-center text-gray-400">
                            <i class="fas fa-wrench text-4xl mb-3 block"></i>
                            No service records found for this vehicle in the selected period.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Print button --}}
    <div class="flex justify-end">
        <button onclick="window.print()" class="px-4 py-2 bg-gray-600 text-white rounded-lg hover:bg-gray-700 transition-colors">
            <i class="fas fa-print mr-2"></i> Print Ledger
        </button>
    </div>
</div>
@endsection