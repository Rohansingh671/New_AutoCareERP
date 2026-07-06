@extends('layouts.app')

@section('title', isset($ticket) ? 'Edit Ticket' : 'New Ticket')

@section('content')
<div class="space-y-6">
    {{-- Header --}}
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-white">
                {{ isset($ticket) ? 'Edit Ticket' : 'New Ticket' }}
            </h1>
            <p class="text-gray-500 dark:text-gray-400 mt-1">
                Vehicle service & repair ticket entry
            </p>
        </div>
        <a href="{{ route('tickets.index') }}" class="text-gray-500 hover:text-gray-700 dark:text-gray-400">
            <i class="fas fa-arrow-left mr-2"></i>Back to Tickets
        </a>
    </div>

    {{-- Form --}}
    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700 p-6">
        <form method="POST" action="{{ isset($ticket) ? route('tickets.update', $ticket) : route('tickets.store') }}">
            @csrf
            @if(isset($ticket))
            @method('PUT')
            @endif

            {{-- Vehicle Information Section --}}
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-visible mb-6">
                <div class="px-6 py-4 border-b border-gray-100 dark:border-gray-700 bg-gray-50 dark:bg-gray-900/30">
                    <h3 class="text-lg font-semibold text-gray-800 dark:text-white flex items-center gap-2">
                        <i class="fas fa-car text-primary-500"></i> Vehicle Information
                    </h3>
                </div>
                <div class="p-6">
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-5">
                        {{-- Ticket Number (Job Number) --}}
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Ticket Number</label>
                            <input type="text" name="ticket_number" value="{{ old('ticket_number', $ticket->ticket_number ?? $newTicketNumber ?? '') }}"
                                class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-gray-50 dark:bg-gray-700/50 text-gray-800 dark:text-white"
                                readonly>
                            @error('ticket_number')
                            <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- Search Customer by Register No. --}}
                        <div class="relative">
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Search by Register No.</label>
                            <div class="flex gap-2">
                                <input type="text" id="registerSearch" class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700"
                                    placeholder="Enter Reg. No." autocomplete="off">
                                <button type="button" id="searchTicketBtn" class="px-4 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors">Search</button>
                            </div>
                            <div id="searchResults" class="absolute z-10 w-full bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-lg mt-1 hidden shadow-lg max-h-60 overflow-y-auto"></div>
                            @error('register_number')
                            <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- Ticket Date (Job Date) --}}
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Ticket Date</label>
                            <x-date-input name="ticket_date" :value="old('ticket_date', isset($ticket) ? $ticket->ticket_date->toDateString() : date('Y-m-d'))" required />
                            @error('ticket_date')
                            <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- Registration Number --}}
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Registration Number</label>
                            <input type="text" name="register_number" value="{{ old('register_number', $ticket->register_number ?? '') }}"
                                class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700"
                                placeholder="e.g., BA 01 KHA 1234">
                            @error('register_number')
                            <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- Year --}}
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Year</label>
                            <input type="text" name="year" value="{{ old('year', $ticket->year ?? '') }}"
                                class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700"
                                placeholder="e.g., 2020">
                            @error('year')
                            <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- Date/Time In --}}
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Date/Time In</label>
                            <x-date-input name="datetime_in" :value="old('datetime_in', isset($ticket) ? $ticket->datetime_in->format('Y-m-d H:i:s') : now()->format('Y-m-d H:i:s'))" required />
                            @error('datetime_in')
                            <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- Millage --}}
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Millage (km/hr)</label>
                            <input type="text" name="millage" value="{{ old('millage', $ticket->millage ?? '') }}"
                                class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700"
                                placeholder="e.g., 15,000 km">
                            @error('millage')
                            <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- Vehicle Brand --}}
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Vehicle Brand</label>
                            <input type="text" name="vehicle_brand" value="{{ old('vehicle_brand', $ticket->vehicle_brand ?? '') }}"
                                class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700"
                                placeholder="e.g., Toyota, Honda">
                            @error('vehicle_brand')
                            <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-5">
                            {{-- Vehicle Model --}}
                            <div class="col-span-1 md:col-span-2 lg:col-span-4">
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Vehicle Model</label>
                                <input type="text" name="vehicle_model" value="{{ old('vehicle_model', $ticket->vehicle_model ?? '') }}"
                                    class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700"
                                    placeholder="e.g., Corolla, Civic">
                                @error('vehicle_model')
                                <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                                @enderror
                            </div>

                            {{-- Purpose Visit (multiple select) --}}
                            <div class="col-span-1 md:col-span-2 lg:col-span-4">
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Purpose Visit</label>
                                <select name="purpose[]" multiple
                                    class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700">
                                    <option value="Service" {{ in_array('Service', old('purpose', isset($ticket) && $ticket->purpose ? (is_array($ticket->purpose) ? $ticket->purpose : json_decode($ticket->purpose, true) ?? []) : [])) ? 'selected' : '' }}>Service</option>
                                    <option value="Repair" {{ in_array('Repair', old('purpose', isset($ticket) && $ticket->purpose ? (is_array($ticket->purpose) ? $ticket->purpose : json_decode($ticket->purpose, true) ?? []) : [])) ? 'selected' : '' }}>Repair</option>
                                    <option value="Maintenance" {{ in_array('Maintenance', old('purpose', isset($ticket) && $ticket->purpose ? (is_array($ticket->purpose) ? $ticket->purpose : json_decode($ticket->purpose, true) ?? []) : [])) ? 'selected' : '' }}>Maintenance</option>
                                    <option value="Inspection" {{ in_array('Inspection', old('purpose', isset($ticket) && $ticket->purpose ? (is_array($ticket->purpose) ? $ticket->purpose : json_decode($ticket->purpose, true) ?? []) : [])) ? 'selected' : '' }}>Inspection</option>
                                    <option value="Other" {{ in_array('Other', old('purpose', isset($ticket) && $ticket->purpose ? (is_array($ticket->purpose) ? $ticket->purpose : json_decode($ticket->purpose, true) ?? []) : [])) ? 'selected' : '' }}>Other</option>
                                </select>
                                <p class="text-xs text-gray-500 mt-1">Hold Ctrl/Cmd to select multiple</p>
                                @error('purpose')
                                <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        {{-- Vehicle Colour --}}
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Vehicle Colour</label>
                            <input type="text" name="vehicle_colour" value="{{ old('vehicle_colour', $ticket->vehicle_colour ?? '') }}"
                                class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700"
                                placeholder="e.g., Red, Black">
                            @error('vehicle_colour')
                            <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- Engine/Motor No. --}}
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Engine/Motor No.</label>
                            <input type="text" name="engine_number" value="{{ old('engine_number', $ticket->engine_number ?? '') }}"
                                class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700"
                                placeholder="Engine number">
                            @error('engine_number')
                            <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- VIN No. --}}
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">VIN No.</label>
                            <input type="text" name="vin_number" value="{{ old('vin_number', $ticket->vin_number ?? '') }}"
                                class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700"
                                placeholder="Vehicle Identification Number">
                            @error('vin_number')
                            <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- Customer Name --}}
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Customer Name</label>
                            <input type="text" name="customer_name" value="{{ old('customer_name', $ticket->customer_name ?? '') }}"
                                class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700"
                                placeholder="Enter Customer Name">
                            @error('customer_name')
                            <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- Customer Address --}}
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Address</label>
                            <input type="text" name="customer_address" value="{{ old('customer_address', $ticket->customer_address ?? '') }}"
                                class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700"
                                placeholder="Enter Customer Address">
                            @error('customer_address')
                            <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- Contact Number --}}
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Contact Number</label>
                            <input type="text" name="contact_number" value="{{ old('contact_number', $ticket->contact_number ?? '') }}"
                                class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700"
                                placeholder="Enter Customer Contact">
                            @error('contact_number')
                            <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- VAT No. --}}
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">VAT No.</label>
                            <input type="text" name="customer_vat" value="{{ old('customer_vat', $ticket->customer_vat ?? '') }}"
                                class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700"
                                placeholder="Enter VAT No.">
                            @error('customer_vat')
                            <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- Date/Time Out --}}
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Date/Time Out</label>
                            <input type="text" name="datetime_out" value="{{ old('datetime_out', $ticket->datetime_out ?? '') }}"
                                class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700"
                                placeholder="Departure date & time">
                            @error('datetime_out')
                            <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- Ticket Status (JobCard Status) --}}
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Ticket Status</label>
                            <select name="ticket_status"
                                class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700">
                                <option value="">Select</option>
                                <option value="Not Opened" {{ old('ticket_status', $ticket->ticket_status ?? '') == 'Not Opened' ? 'selected' : '' }}>Not Opened</option>
                                <option value="Opened" {{ old('ticket_status', $ticket->ticket_status ?? '') == 'Opened' ? 'selected' : '' }}>Opened</option>
                                <option value="Closed" {{ old('ticket_status', $ticket->ticket_status ?? '') == 'Closed' ? 'selected' : '' }}>Closed</option>
                            </select>
                            @error('ticket_status')
                            <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- Fuel/Battery Radio --}}
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Select Type</label>
                            <div class="flex gap-4">
                                <label class="inline-flex items-center">
                                    <input type="radio" name="fuel_battery_type" value="Fuel"
                                        {{ old('fuel_battery_type', $ticket->fuel_battery_type ?? 'Fuel') == 'Fuel' ? 'checked' : '' }} class="mr-1"> Fuel
                                </label>
                                <label class="inline-flex items-center">
                                    <input type="radio" name="fuel_battery_type" value="Battery"
                                        {{ old('fuel_battery_type', $ticket->fuel_battery_type ?? '') == 'Battery' ? 'checked' : '' }} class="mr-1"> Battery
                                </label>
                            </div>
                            @error('fuel_battery_type')
                            <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                            @enderror
                        </div>


                        {{-- Fuel/Battery Level Slider --}}
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Fuel/Battery Level</label>
                            <div class="flex items-center gap-3">
                                <span>E</span>
                                <input type="range" id="powerSlider" min="0" max="100" step="1"
                                    value="{{ old('power_value', $ticket->power_value ?? 50) }}"
                                    class="w-full">
                                <span>F</span>
                                <span id="powerValueDisplay" class="w-12 text-center">
                                    {{ old('power_value', $ticket->power_value ?? 50) }}
                                </span>
                            </div>
                            <input type="hidden" name="power_value" id="powerValueHidden"
                                value="{{ old('power_value', $ticket->power_value ?? 50) }}">
                            @error('power_value')
                            <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    {{-- Textareas for Defects & Actions --}}
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5 mt-5">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Reported Defects/Demanded Repairs</label>
                            <textarea name="reported_defects" rows="5"
                                class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700"
                                placeholder="Describe defects or requested repairs...">{{ old('reported_defects', $ticket->reported_defects ?? '') }}</textarea>
                            <p class="mt-1 text-xs text-gray-500">Maximum 60 Characters</p>
                            @error('reported_defects')
                            <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Completed Actions</label>
                            <textarea name="completed_actions" rows="5"
                                class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700"
                                placeholder="Actions completed by service team...">{{ old('completed_actions', $ticket->completed_actions ?? '') }}</textarea>
                            <p class="mt-1 text-xs text-gray-500">Maximum 60 Characters</p>
                            @error('completed_actions')
                            <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </div>
            </div>

            {{-- Privacy Information Section --}}
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden mb-6">
                <div class="px-6 py-4 border-b border-gray-100 dark:border-gray-700 bg-gray-50 dark:bg-gray-900/30">
                    <h3 class="text-lg font-semibold text-gray-800 dark:text-white flex items-center gap-2">
                        <i class="fas fa-lock text-primary-500"></i> Privacy Information
                    </h3>
                </div>
                <div class="p-6">
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-5">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Contact Person</label>
                            <input type="text" name="contact_person" value="{{ old('contact_person', $ticket->contact_person ?? '') }}"
                                class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700"
                                placeholder="Enter Contact Person">
                            @error('contact_person')
                            <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Person's Contact Number</label>
                            <input type="text" name="person_contact_number" value="{{ old('person_contact_number', $ticket->person_contact_number ?? '') }}"
                                class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700"
                                placeholder="Enter Person's Contact Number">
                            @error('person_contact_number')
                            <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Technician Name</label>
                            <input type="text" name="technician_name" value="{{ old('technician_name', $ticket->technician_name ?? '') }}"
                                class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700"
                                placeholder="Enter Technician Name">
                            @error('technician_name')
                            <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Supervisor</label>
                            <input type="text" name="supervisor" value="{{ old('supervisor', $ticket->supervisor ?? '') }}"
                                class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700"
                                placeholder="Enter Supervisor Name">
                            @error('supervisor')
                            <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </div>
            </div>

            {{-- Form Actions --}}
            <div class="flex items-center justify-end gap-3 mt-6">
                <a href="{{ route('tickets.index') }}"
                    class="px-4 py-2 border border-gray-200 dark:border-gray-600 text-gray-600 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                    Cancel
                </a>
                <button type="submit" class="px-4 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors">
                    <i class="fas fa-save mr-2"></i>{{ isset($ticket) ? 'Update Ticket' : 'Save Ticket' }}
                </button>
            </div>
        </form>
    </div>
</div>

{{-- AJAX Search JavaScript --}}
@push('scripts')
<script src="https://unpkg.com/nepali-date-converter/dist/nepali-date-converter.min.js"></script>
@endpush
@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Auto-set datetime in
        const datetimeInField = document.getElementById('datetimeIn');
        if (datetimeInField && !datetimeInField.value) {
            const now = new Date();
            const formatted = now.getFullYear() + '-' +
                String(now.getMonth() + 1).padStart(2, '0') + '-' +
                String(now.getDate()).padStart(2, '0') + ' ' +
                now.toLocaleTimeString('en-US', {
                    hour: '2-digit',
                    minute: '2-digit',
                    hour12: true
                });
            datetimeInField.value = formatted;
        }

        // Slider logic
        const slider = document.getElementById('powerSlider');
        const display = document.getElementById('powerValueDisplay');
        const hidden = document.getElementById('powerValueHidden');

        if (slider) {
            slider.addEventListener('input', function() {
                display.innerText = this.value;
                hidden.value = this.value;
            });
        }

        // Search functionality
        const searchInput = document.getElementById('registerSearch');
        const searchBtn = document.getElementById('searchTicketBtn');
        const resultsDiv = document.getElementById('searchResults');

        function searchTicket() {
            let query = searchInput.value.trim();
            if (query.length < 2) {
                resultsDiv.classList.add('hidden');
                return;
            }

            fetch(`{{ route('tickets.search') }}?query=${encodeURIComponent(query)}`)
                .then(response => response.json())
                .then(data => {
                    resultsDiv.innerHTML = '';
                    if (data.length > 0) {
                        resultsDiv.classList.remove('hidden');
                        data.forEach(ticket => {
                            let div = document.createElement('div');
                            div.className = 'p-3 hover:bg-gray-100 dark:hover:bg-gray-700 cursor-pointer border-b dark:border-gray-700';
                            div.innerHTML = `${ticket.ticket_number} | ${ticket.register_number} | VIN:${ticket.vin_number ? ticket.vin_number.slice(-6) : 'N/A'}`;
                            div.addEventListener('click', () => fillTicketData(ticket));
                            resultsDiv.appendChild(div);
                        });
                    } else {
                        resultsDiv.classList.add('hidden');
                    }
                })
                .catch(err => {
                    console.error('Search error:', err);
                    resultsDiv.classList.add('hidden');
                });
        }

        function fillTicketData(ticket) {
            document.querySelector('input[name="ticket_number"]').value = ticket.ticket_number;
            document.querySelector('input[name="register_number"]').value = ticket.register_number;
            document.querySelector('input[name="year"]').value = ticket.year;
            document.querySelector('input[name="millage"]').value = ticket.millage;
            document.querySelector('input[name="vehicle_brand"]').value = ticket.vehicle_brand;
            document.querySelector('input[name="vehicle_model"]').value = ticket.vehicle_model;
            document.querySelector('input[name="vehicle_colour"]').value = ticket.vehicle_colour;
            document.querySelector('input[name="engine_number"]').value = ticket.engine_number;
            document.querySelector('input[name="vin_number"]').value = ticket.vin_number;
            document.querySelector('input[name="customer_name"]').value = ticket.customer_name;
            document.querySelector('input[name="contact_number"]').value = ticket.contact_number;
            document.querySelector('input[name="customer_address"]').value = ticket.customer_address;
            document.querySelector('input[name="customer_vat"]').value = ticket.customer_vat;
            document.querySelector('input[name="contact_person"]').value = ticket.contact_person;
            document.querySelector('input[name="person_contact_number"]').value = ticket.person_contact_number;
            document.querySelector('input[name="technician_name"]').value = ticket.technician_name;
            document.querySelector('input[name="supervisor"]').value = ticket.supervisor;
            document.querySelector('textarea[name="reported_defects"]').value = ticket.reported_defects;
            document.querySelector('textarea[name="completed_actions"]').value = ticket.completed_actions;

            if (ticket.purpose) {
                try {
                    const purposes = typeof ticket.purpose === 'string' ? JSON.parse(ticket.purpose) : ticket.purpose;
                    if (Array.isArray(purposes)) {
                        const select = document.querySelector('select[name="purpose[]"]');
                        if (select) {
                            Array.from(select.options).forEach(option => {
                                option.selected = purposes.includes(option.value);
                            });
                        }
                    }
                } catch (e) {
                    console.error('Error parsing purpose:', e);
                }
            }

            document.querySelector('input[name="ticket_id"]').value = ticket.id;
            resultsDiv.classList.add('hidden');
            searchInput.value = '';
        }

        if (searchBtn) {
            searchBtn.addEventListener('click', searchTicket);
        }
        if (searchInput) {
            searchInput.addEventListener('keypress', (e) => {
                if (e.key === 'Enter') searchTicket();
            });
        }

        // Close results on outside click
        document.addEventListener('click', (e) => {
            if (resultsDiv && !resultsDiv.contains(e.target) && e.target !== searchInput && e.target !== searchBtn) {
                resultsDiv.classList.add('hidden');
            }
        });
    });
</script>
@endpush
@endsection