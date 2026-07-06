@extends('layouts.app')

@section('title', 'Ticket #' . ($ticket->ticket_number ?? ''))

@section('content')
<div class="space-y-6">
    {{-- Header with Print Button --}}
    <div class="flex items-center justify-between no-print">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-white">Ticket #{{ $ticket->ticket_number ?? '' }}</h1>
            <p class="text-gray-500 dark:text-gray-400 mt-1">Ticket Details</p>
        </div>
        <div class="flex items-center gap-2">
            <button onclick="window.print()" class="inline-flex items-center px-4 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors">
                <i class="fas fa-print mr-2"></i> Print
            </button>
            <button type="button"
                @click.prevent="openTab('{{ route('tickets.ledger', $ticket) }}', 'Vehicle Ledger - {{ $ticket->register_number ?? $ticket->vin_number ?? $ticket->ticket_number }}', 'fa-book')"
                class="inline-flex items-center px-4 py-2 bg-orange-500 text-white rounded-lg hover:bg-orange-600 transition-colors"
                title="View Ledger">
                <i class="fas fa-book mr-2"></i> View Ledger
            </button>
            <a href="{{ route('tickets.index') }}" class="text-gray-500 hover:text-gray-700 dark:text-gray-400">
                <i class="fas fa-arrow-left mr-2"></i>Back
            </a>
        </div>
    </div>

    {{-- Main Container for Print --}}
    <div class="main-container bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700 overflow-hidden" id="ticket-wrapper">
        <div class="p-6" id="ticket-content">
            {{-- Header with Logo and Address --}}
            <div class="flex justify-between items-start border-b border-gray-200 dark:border-gray-700 pb-4 mb-6">
                <div>
                    <div class="mb-2">
                        <img src="{{ asset('image/logo.png') }}" alt="Company Logo" width="180" height="60">
                    </div>
                    <p class="text-gray-600 dark:text-gray-400 text-sm">Gandak-14, Birgunj (+977 9802593221)</p>
                </div>
                <div class="text-right">
                    <h4 class="text-gray-500 dark:text-gray-400 text-sm mb-1">Service and Maintenance</h4>
                    <h1 class="text-primary-500 dark:text-primary-400 font-bold" style="font-size: 3em;">JOB CARD</h1>
                </div>
            </div>

            {{-- Vehicle Information Section - 4 Columns --}}
            <div class="mb-6">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4 pb-2 border-b border-gray-200 dark:border-gray-700">
                    Vehicle Information
                </h3>
                <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                    <div>
                        <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 uppercase mb-1">Job No.</label>
                        <div class="px-3 py-2 bg-gray-50 dark:bg-gray-700/50 border border-gray-200 dark:border-gray-600 rounded-lg text-gray-800 dark:text-white">
                            {{ $ticket->ticket_number ?? '-' }}
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 uppercase mb-1">Job Date</label>
                        <div class="px-3 py-2 bg-gray-50 dark:bg-gray-700/50 border border-gray-200 dark:border-gray-600 rounded-lg">
                            {{ display_date($ticket->ticket_date) ?? '-' }}
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 uppercase mb-1">Registration No.</label>
                        <div class="px-3 py-2 bg-gray-50 dark:bg-gray-700/50 border border-gray-200 dark:border-gray-600 rounded-lg">
                            {{ $ticket->register_number ?? '-' }}
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 uppercase mb-1">Year</label>
                        <div class="px-3 py-2 bg-gray-50 dark:bg-gray-700/50 border border-gray-200 dark:border-gray-600 rounded-lg">
                            {{ $ticket->year ?? '-' }}
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 uppercase mb-1">Date/Time In</label>
                        <div class="px-3 py-2 bg-gray-50 dark:bg-gray-700/50 border border-gray-200 dark:border-gray-600 rounded-lg">
                            @if($ticket->datetime_in)
                            <div class="text-sm text-gray-700 dark:text-gray-300">
                                {{ $ticket->datetime_in->format('Y-m-d H:i:s') }}
                                <span class="text-xs text-gray-500 dark:text-gray-400 ml-2">
                                    ({{ display_date($ticket->datetime_in) }})
                                </span>
                            </div>
                            @else
                            <span class="text-gray-400">-</span>
                            @endif
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 uppercase mb-1">Date/Time Out</label>
                        <div class="px-3 py-2 bg-gray-50 dark:bg-gray-700/50 border border-gray-200 dark:border-gray-600 rounded-lg">
                            {{ $ticket->datetime_out ?? '-' }}
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 uppercase mb-1">Millage</label>
                        <div class="px-3 py-2 bg-gray-50 dark:bg-gray-700/50 border border-gray-200 dark:border-gray-600 rounded-lg">
                            {{ $ticket->millage ?? '-' }}
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 uppercase mb-1">Vehicle Brand</label>
                        <div class="px-3 py-2 bg-gray-50 dark:bg-gray-700/50 border border-gray-200 dark:border-gray-600 rounded-lg">
                            {{ $ticket->vehicle_brand ?? '-' }}
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 uppercase mb-1">Vehicle Model</label>
                        <div class="px-3 py-2 bg-gray-50 dark:bg-gray-700/50 border border-gray-200 dark:border-gray-600 rounded-lg">
                            {{ $ticket->vehicle_model ?? '-' }}
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 uppercase mb-1">Vehicle Colour</label>
                        <div class="px-3 py-2 bg-gray-50 dark:bg-gray-700/50 border border-gray-200 dark:border-gray-600 rounded-lg">
                            {{ $ticket->vehicle_colour ?? '-' }}
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 uppercase mb-1">Engine/Motor No.</label>
                        <div class="px-3 py-2 bg-gray-50 dark:bg-gray-700/50 border border-gray-200 dark:border-gray-600 rounded-lg">
                            {{ $ticket->engine_number ?? '-' }}
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 uppercase mb-1">VIN No.</label>
                        <div class="px-3 py-2 bg-gray-50 dark:bg-gray-700/50 border border-gray-200 dark:border-gray-600 rounded-lg font-mono">
                            {{ $ticket->vin_number ?? '-' }}
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 uppercase mb-1">Fuel/Battery</label>
                        <div class="px-3 py-2 bg-gray-50 dark:bg-gray-700/50 border border-gray-200 dark:border-gray-600 rounded-lg">
                            @if($ticket->fuel_battery_type == 'Fuel')
                            Fuel: {{ $ticket->power_value ?? 0 }}L
                            @elseif($ticket->fuel_battery_type == 'Battery')
                            Battery: {{ $ticket->power_value ?? 0 }}%
                            @else
                            {{ $ticket->fuel_battery_type ?? '-' }}: {{ $ticket->power_value ?? 0 }}
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            {{-- Customer Information Section - 3 Columns --}}
            <div class="mb-6">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4 pb-2 border-b border-gray-200 dark:border-gray-700">
                    Customer Information
                </h3>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 uppercase mb-1">Customer Name</label>
                        <div class="px-3 py-2 bg-gray-50 dark:bg-gray-700/50 border border-gray-200 dark:border-gray-600 rounded-lg">
                            {{ $ticket->customer_name ?? '-' }}
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 uppercase mb-1">Contact Number</label>
                        <div class="px-3 py-2 bg-gray-50 dark:bg-gray-700/50 border border-gray-200 dark:border-gray-600 rounded-lg">
                            {{ $ticket->contact_number ?? '-' }}
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 uppercase mb-1">Address</label>
                        <div class="px-3 py-2 bg-gray-50 dark:bg-gray-700/50 border border-gray-200 dark:border-gray-600 rounded-lg">
                            {{ $ticket->customer_address ?? '-' }}
                        </div>
                    </div>
                </div>
            </div>

            {{-- Purpose Visit - Full Width --}}
            <div class="mb-6">
                <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 uppercase mb-1">Purpose Visit</label>
                <div class="px-3 py-3 bg-gray-50 dark:bg-gray-700/50 border border-gray-200 dark:border-gray-600 rounded-lg min-h-[60px]">
                    @php
                    $purposes = is_array($ticket->purpose) ? $ticket->purpose : (json_decode($ticket->purpose ?? '[]', true) ?: []);
                    @endphp
                    {{ implode(', ', $purposes) ?: '-' }}
                </div>
            </div>

            {{-- Defects and Actions Section - 2 Columns --}}
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Reported Defects/Demanded Repairs</label>
                    <div class="px-3 py-2 bg-gray-50 dark:bg-gray-700/50 border border-gray-200 dark:border-gray-600 rounded-lg min-h-[180px] whitespace-pre-line">
                        {{ $ticket->reported_defects ?? '-' }}
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Completed Actions</label>
                    <div class="px-3 py-2 bg-gray-50 dark:bg-gray-700/50 border border-gray-200 dark:border-gray-600 rounded-lg min-h-[180px] whitespace-pre-line">
                        {{ $ticket->completed_actions ?? '-' }}
                    </div>
                </div>
            </div>

            {{-- Extra Text Areas - 2 Columns --}}
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Pending Reported Defects</label>
                    <div class="px-3 py-2 bg-gray-50 dark:bg-gray-700/50 border border-gray-200 dark:border-gray-600 rounded-lg min-h-[180px] whitespace-pre-line">
                        {{ $ticket->pending_defects ?? '-' }}
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Inspection Report</label>
                    <div class="px-3 py-2 bg-gray-50 dark:bg-gray-700/50 border border-gray-200 dark:border-gray-600 rounded-lg min-h-[180px] whitespace-pre-line">
                        {{ $ticket->inspection_report ?? '-' }}
                    </div>
                </div>
            </div>

            {{-- Two Column Bottom Section: Technician/Privacy --}}
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                {{-- Left Column: Technician and Supervisor Details --}}
                <div>
                    <div class="border border-gray-200 dark:border-gray-600 rounded-lg p-4 bg-gray-50 dark:bg-gray-700/30">
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-3 mb-3">
                            <div>
                                <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 uppercase mb-1">Technician Name</label>
                                <div class="px-3 py-2 bg-white dark:bg-gray-700 border border-gray-200 dark:border-gray-600 rounded-lg">
                                    {{ $ticket->technician_name ?? '-' }}
                                </div>
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 uppercase mb-1">Signature</label>
                                <div class="px-3 py-2 bg-white dark:bg-gray-700 border border-gray-200 dark:border-gray-600 rounded-lg">
                                    -
                                </div>
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 uppercase mb-1">Date</label>
                                <div class="px-3 py-2 bg-white dark:bg-gray-700 border border-gray-200 dark:border-gray-600 rounded-lg">
                                    {{ date('Y-m-d') }}
                                </div>
                            </div>
                        </div>

                        <p class="text-gray-500 dark:text-gray-400 text-sm my-3 italic">
                            Repair order is <strong>closed</strong> after operation performed on customer request and after full satisfaction of customer vehicle is handed over.
                        </p>

                        <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                            <div>
                                <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 uppercase mb-1">Supervisor</label>
                                <div class="px-3 py-2 bg-white dark:bg-gray-700 border border-gray-200 dark:border-gray-600 rounded-lg">
                                    {{ $ticket->supervisor ?? '-' }}
                                </div>
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 uppercase mb-1">Signature</label>
                                <div class="px-3 py-2 bg-white dark:bg-gray-700 border border-gray-200 dark:border-gray-600 rounded-lg">
                                    -
                                </div>
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 uppercase mb-1">Date</label>
                                <div class="px-3 py-2 bg-white dark:bg-gray-700 border border-gray-200 dark:border-gray-600 rounded-lg">
                                    {{ date('Y-m-d') }}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Right Column: Privacy Information --}}
                <div>
                    <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 uppercase mb-1">Privacy Information</label>
                    <div class="border border-gray-200 dark:border-gray-600 rounded-lg p-4 bg-gray-50 dark:bg-gray-700/30">
                        <p class="text-gray-600 dark:text-gray-400 text-sm mb-4">
                            All jobs are explained to me and I have authorized the above work to be carried out with necessary materials
                            and additional work if required also at my cost. I authorized the vehicle to be stored, tested, and driven at my risk.
                            All personal possessions of value have been removed, and I shall not hold Crossways Autovilla responsible for loss of items in the vehicle.
                        </p>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3 mb-3">
                            <div>
                                <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 uppercase mb-1">Contact Person</label>
                                <div class="px-3 py-2 bg-white dark:bg-gray-700 border border-gray-200 dark:border-gray-600 rounded-lg">
                                    {{ $ticket->contact_person ?? '-' }}
                                </div>
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 uppercase mb-1">Contact Number</label>
                                <div class="px-3 py-2 bg-white dark:bg-gray-700 border border-gray-200 dark:border-gray-600 rounded-lg">
                                    {{ $ticket->person_contact_number ?? '-' }}
                                </div>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 uppercase mb-1">Signature</label>
                            <div class="px-3 py-2 bg-white dark:bg-gray-700 border border-gray-200 dark:border-gray-600 rounded-lg">
                                -
                            </div>
                        </div>
                    </div>

                    {{-- Prepared By, Signature, and Date Fields --}}
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-3 mt-4">
                        <div>
                            <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 uppercase mb-1">Prepared By</label>
                            <div class="px-3 py-2 bg-gray-50 dark:bg-gray-700/50 border border-gray-200 dark:border-gray-600 rounded-lg">
                                -
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 uppercase mb-1">Signature</label>
                            <div class="px-3 py-2 bg-gray-50 dark:bg-gray-700/50 border border-gray-200 dark:border-gray-600 rounded-lg">
                                -
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 uppercase mb-1">Date</label>
                            <div class="px-3 py-2 bg-gray-50 dark:bg-gray-700/50 border border-gray-200 dark:border-gray-600 rounded-lg">
                                {{ date('Y-m-d') }}
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
    /* Hide everything except ticket content when printing */
    @media print {

        /* Hide app layout elements */
        body * {
            visibility: hidden !important;
        }

        /* Show only the ticket wrapper and its children */
        #ticket-wrapper,
        #ticket-wrapper * {
            visibility: visible !important;
        }

        /* Position the ticket at the top */
        #ticket-wrapper {
            position: absolute !important;
            top: 0 !important;
            left: 0 !important;
            right: 0 !important;
            margin: 0 !important;
            padding: 8px !important;
            border: none !important;
            box-shadow: none !important;
            border-radius: 0 !important;
            max-width: 100% !important;
            background: white !important;
        }

        /* Hide the print button and back button */
        .no-print {
            display: none !important;
        }

        /* Clean up content padding */
        #ticket-content {
            padding: 10px !important;
        }

        /* Force single page */
        html,
        body {
            height: 100%;
            margin: 0;
            padding: 0;
        }

        #ticket-wrapper {
            height: 100%;
            overflow: hidden;
        }

        /* Remove background colors for print */
        .bg-white {
            background: white !important;
        }

        .dark\:bg-gray-800 {
            background: white !important;
        }

        .bg-gray-50 {
            background: #f9fafb !important;
        }

        .dark\:bg-gray-700\/30 {
            background: #f9fafb !important;
        }

        .dark\:bg-gray-700\/50 {
            background: #f9fafb !important;
        }

        .dark\:text-white {
            color: #1a202c !important;
        }

        .dark\:text-gray-300 {
            color: #4a5568 !important;
        }

        .dark\:text-gray-400 {
            color: #718096 !important;
        }

        .border {
            border-color: #e5e7eb !important;
        }

        /* PRESERVE ORIGINAL DESIGN - Only reduce padding/spacing slightly to fit */
        #ticket-content {
            font-size: 10.5px !important;
        }

        #ticket-content h1 {
            font-size: 25px !important;
        }

        #ticket-content h3 {
            font-size: 14px !important;
        }

        #ticket-content h4 {
            font-size: 12px !important;
        }

        #ticket-content .text-xs {
            font-size: 9.5px !important;
        }

        #ticket-content .text-sm {
            font-size: 12.5px !important;
        }

        #ticket-content .text-lg {
            font-size: 14px !important;
        }

        /* Reduce padding */
        #ticket-content .p-6 {
            padding: 8px !important;
        }

        #ticket-content .p-4 {
            padding: 5px !important;
        }

        #ticket-content .px-3 {
            padding-left: 5px !important;
            padding-right: 5px !important;
        }

        #ticket-content .py-2 {
            padding-top: 2px !important;
            padding-bottom: 2px !important;
        }

        #ticket-content .py-3 {
            padding-top: 3px !important;
            padding-bottom: 3px !important;
        }

        /* Reduce margins */
        #ticket-content .mb-2 {
            margin-bottom: 3px !important;
        }

        #ticket-content .mb-4 {
            margin-bottom: 4px !important;
        }

        #ticket-content .mb-6 {
            margin-bottom: 5px !important;
        }

        #ticket-content .mt-4 {
            margin-top: 4px !important;
        }

        /* Reduce gaps */
        #ticket-content .gap-3 {
            gap: 4px !important;
        }

        #ticket-content .gap-4 {
            gap: 5px !important;
        }

        #ticket-content .gap-6 {
            gap: 6px !important;
        }

        /* Reduce min-height for text areas */
        #ticket-content .min-h-\[60px\] {
            min-height: 25px !important;
        }

        #ticket-content .min-h-\[180px\] {
            min-height: 50px !important;
        }

        /* Keep logo size but slightly smaller */
        #ticket-content img {
            width: 130px !important;
            height: auto !important;
        }

        /* Keep border design */
        #ticket-content .border {
            border: 1px solid #e5e7eb !important;
        }

        /* Keep rounded corners */
        #ticket-content .rounded-lg {
            border-radius: 4px !important;
        }

        /* Keep 4 columns for vehicle info */
        #ticket-content .grid-cols-2.md\:grid-cols-4 {
            grid-template-columns: repeat(4, 1fr) !important;
        }

        /* Keep 3 columns for customer info */
        #ticket-content .grid-cols-1.md\:grid-cols-3 {
            grid-template-columns: repeat(3, 1fr) !important;
        }

        /* Keep 2 columns for defects */
        #ticket-content .grid-cols-1.md\:grid-cols-2 {
            grid-template-columns: repeat(2, 1fr) !important;
        }

        /* Keep 2 columns for bottom section */
        #ticket-content .grid-cols-1.lg\:grid-cols-2 {
            grid-template-columns: repeat(2, 1fr) !important;
        }
    }

    /* Force single page for print */
    @page {
        size: A4;
        margin: 6mm 8mm 6mm 8mm;
    }
</style>
@endsection