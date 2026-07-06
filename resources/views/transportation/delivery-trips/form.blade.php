@extends('layouts.app')

@section('title', isset($trip) ? 'Edit Trip' : 'New Delivery Trip')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-white">{{ isset($trip) ? 'Edit Trip: ' . $trip->trip_number : 'New Delivery Trip' }}</h1>
            <p class="text-gray-500 dark:text-gray-400">{{ isset($trip) ? 'Update trip details' : 'Plan a new delivery trip' }}</p>
        </div>
        <a href="{{ route('delivery-trips.index') }}" class="px-4 py-2 text-gray-600 hover:text-gray-800 dark:text-white">
            <i class="fas fa-arrow-left mr-2"></i> Back to Trips
        </a>
    </div>

    <form action="{{ isset($trip) ? route('delivery-trips.update', $trip) : route('delivery-trips.store') }}" method="POST">
        @csrf
        @if(isset($trip))
        @method('PUT')
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div class="lg:col-span-2 space-y-6">
                <!-- Trip Details -->
                <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                    <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">
                        <i class="fas fa-truck mr-2 text-primary-500"></i> Trip Details
                    </h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Trip Date *</label>
                            <x-date-input name="trip_date" :value="old('trip_date', isset($trip) ? $trip->trip_date->toDateString() : date('Y-m-d'))" required />
                            @error('trip_date') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Vehicle *</label>
                            <select name="vehicle_id" required class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                                <option value="">Select Vehicle</option>
                                @foreach($vehicles ?? [] as $vehicle)
                                <option value="{{ $vehicle->id }}" {{ old('vehicle_id', $trip->vehicle_id ?? '') == $vehicle->id ? 'selected' : '' }}>
                                    {{ $vehicle->vehicle_number }} - {{ $vehicle->vehicle_name ?? $vehicle->make . ' ' . $vehicle->model }}
                                </option>
                                @endforeach
                            </select>
                            @error('vehicle_id') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Driver *</label>
                            <select name="driver_id" required class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                                <option value="">Select Driver</option>
                                @foreach($drivers ?? [] as $driver)
                                <option value="{{ $driver->id }}" {{ old('driver_id', $trip->driver_id ?? '') == $driver->id ? 'selected' : '' }}>
                                    {{ $driver->display_name }}
                                </option>
                                @endforeach
                            </select>
                            @error('driver_id') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Helper</label>
                            <select name="helper_id" class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                                <option value="">No Helper</option>
                                @foreach($drivers ?? [] as $driver)
                                <option value="{{ $driver->id }}" {{ old('helper_id', $trip->helper_id ?? '') == $driver->id ? 'selected' : '' }}>
                                    {{ $driver->display_name }}
                                </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Start Odometer</label>
                            <input type="number" name="start_odometer" value="{{ old('start_odometer', $trip->start_odometer ?? '') }}" min="0"
                                   class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                                   placeholder="Starting km reading">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Trip Type *</label>
                            <select name="trip_type" required class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                                <option value="">Select Type</option>
                                <option value="delivery" {{ old('trip_type', $trip->trip_type ?? '') == 'delivery' ? 'selected' : '' }}>Delivery</option>
                                <option value="pickup" {{ old('trip_type', $trip->trip_type ?? '') == 'pickup' ? 'selected' : '' }}>Pickup</option>
                                <option value="transfer" {{ old('trip_type', $trip->trip_type ?? '') == 'transfer' ? 'selected' : '' }}>Transfer</option>
                                <option value="other" {{ old('trip_type', $trip->trip_type ?? '') == 'other' ? 'selected' : '' }}>Other</option>
                            </select>
                            @error('trip_type') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Origin Address</label>
                            <input type="text" name="origin_address" value="{{ old('origin_address', $trip->origin_address ?? '') }}"
                                   class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                                   placeholder="Starting location">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Destination Address</label>
                            <input type="text" name="destination_address" value="{{ old('destination_address', $trip->destination_address ?? '') }}"
                                   class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                                   placeholder="Final destination">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Scheduled Start</label>
                            <input type="datetime-local" name="scheduled_start" value="{{ old('scheduled_start', isset($trip->scheduled_start) ? (is_string($trip->scheduled_start) ? $trip->scheduled_start : $trip->scheduled_start->format('Y-m-d\TH:i')) : '') }}"
                                   class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Scheduled End</label>
                            <input type="datetime-local" name="scheduled_end" value="{{ old('scheduled_end', isset($trip->scheduled_end) ? (is_string($trip->scheduled_end) ? $trip->scheduled_end : $trip->scheduled_end->format('Y-m-d\TH:i')) : '') }}"
                                   class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                        </div>
                    </div>
                </div>

                <!-- Delivery Items -->
                <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-lg font-semibold text-gray-800 dark:text-white">
                            <i class="fas fa-boxes mr-2 text-blue-500"></i> Delivery Items
                        </h3>
                        <button type="button" onclick="addDeliveryItem()" class="px-3 py-1 bg-primary-500 text-white rounded-lg hover:bg-primary-600 text-sm">
                            <i class="fas fa-plus mr-1"></i> Add Item
                        </button>
                    </div>
                    
                    <div id="items-container" class="space-y-3">
                        @if(isset($trip) && $trip->items->count() > 0)
                            @foreach($trip->items as $index => $item)
                            <div class="item-row p-3 bg-gray-50 dark:bg-gray-700 rounded-lg space-y-3">
                                <div class="grid grid-cols-12 gap-3">
                                    <div class="col-span-5">
                                        <select name="items[{{ $index }}][type]" class="item-type w-full px-3 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 text-sm">
                                            <option value="bill" {{ $item->bill_id ? 'selected' : '' }}>Bill</option>
                                            <option value="challan" {{ $item->delivery_challan_id ? 'selected' : '' }}>Delivery Challan</option>
                                        </select>
                                    </div>
                                    <div class="col-span-5">
                                        <input type="text" name="items[{{ $index }}][reference]" value="{{ $item->bill?->bill_number ?? $item->deliveryChallan?->challan_number ?? '' }}" placeholder="Bill/Challan Number"
                                               class="w-full px-3 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 text-sm">
                                    </div>
                                    <div class="col-span-2 flex items-center justify-center">
                                        <button type="button" onclick="removeItem(this)" class="p-2 text-red-500 hover:bg-red-50 dark:hover:bg-red-900/20 rounded-lg">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                </div>
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                    <div>
                                        <input type="text" name="items[{{ $index }}][customer_name]" value="{{ old('items.'.$index.'.customer_name', $item->customer_name ?? '') }}" placeholder="Customer Name *" required
                                               class="w-full px-3 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 text-sm">
                                    </div>
                                    <div>
                                        <input type="text" name="items[{{ $index }}][customer_phone]" value="{{ old('items.'.$index.'.customer_phone', $item->customer_phone ?? '') }}" placeholder="Customer Phone"
                                               class="w-full px-3 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 text-sm">
                                    </div>
                                </div>
                                <div>
                                    <input type="text" name="items[{{ $index }}][delivery_address]" value="{{ old('items.'.$index.'.delivery_address', $item->delivery_address ?? '') }}" placeholder="Delivery Address *" required
                                           class="w-full px-3 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 text-sm">
                                </div>
                            </div>
                            @endforeach
                        @else
                            <div class="item-row p-3 bg-gray-50 dark:bg-gray-700 rounded-lg space-y-3">
                                <div class="grid grid-cols-12 gap-3">
                                    <div class="col-span-5">
                                        <select name="items[0][type]" class="item-type w-full px-3 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 text-sm">
                                            <option value="bill">Bill</option>
                                            <option value="challan">Delivery Challan</option>
                                        </select>
                                    </div>
                                    <div class="col-span-5">
                                        <input type="text" name="items[0][reference]" placeholder="Bill/Challan Number"
                                               class="w-full px-3 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 text-sm">
                                    </div>
                                    <div class="col-span-2 flex items-center justify-center">
                                        <button type="button" onclick="removeItem(this)" class="p-2 text-red-500 hover:bg-red-50 dark:hover:bg-red-900/20 rounded-lg">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                </div>
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                    <div>
                                        <input type="text" name="items[0][customer_name]" placeholder="Customer Name *" required
                                               class="w-full px-3 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 text-sm">
                                    </div>
                                    <div>
                                        <input type="text" name="items[0][customer_phone]" placeholder="Customer Phone"
                                               class="w-full px-3 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 text-sm">
                                    </div>
                                </div>
                                <div>
                                    <input type="text" name="items[0][delivery_address]" placeholder="Delivery Address *" required
                                           class="w-full px-3 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 text-sm">
                                </div>
                            </div>
                        @endif
                    </div>
                    <p class="text-xs text-gray-500 mt-2">Add bills or delivery challans to include in this trip</p>
                </div>

                <!-- Notes -->
                <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                    <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">
                        <i class="fas fa-sticky-note mr-2 text-yellow-500"></i> Notes
                    </h3>
                    <textarea name="notes" rows="3"
                              class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                              placeholder="Any special instructions or notes...">{{ old('notes', $trip->notes ?? '') }}</textarea>
                </div>
            </div>

            <!-- Sidebar -->
            <div class="space-y-6">
                <!-- Status (for edit) -->
                @if(isset($trip))
                <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                    <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">
                        <i class="fas fa-info-circle mr-2 text-blue-500"></i> Status
                    </h3>
                    <div class="space-y-3">
                        <div>
                            <p class="text-sm text-gray-500 dark:text-gray-400">Current Status</p>
                            @if($trip->status === 'planned')
                            <span class="px-3 py-1 bg-yellow-100 dark:bg-yellow-900/30 text-yellow-700 dark:text-yellow-400 rounded-full text-sm">Planned</span>
                            @elseif($trip->status === 'in_progress')
                            <span class="px-3 py-1 bg-blue-100 dark:bg-blue-900/30 text-blue-700 dark:text-blue-400 rounded-full text-sm">In Progress</span>
                            @elseif($trip->status === 'completed')
                            <span class="px-3 py-1 bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400 rounded-full text-sm">Completed</span>
                            @endif
                        </div>
                        <div>
                            <p class="text-sm text-gray-500 dark:text-gray-400">Trip Number</p>
                            <p class="font-medium text-gray-800 dark:text-white">{{ $trip->trip_number }}</p>
                        </div>
                    </div>
                </div>
                @endif

                <!-- Branch -->
                <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                    <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">
                        <i class="fas fa-building mr-2 text-gray-500"></i> Branch
                    </h3>
                    <select name="branch_id" class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                        @foreach($branches ?? [] as $branch)
                        <option value="{{ $branch->id }}" {{ old('branch_id', $trip->branch_id ?? auth()->user()->branch_id) == $branch->id ? 'selected' : '' }}>{{ $branch->name }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- Submit -->
                <div class="flex gap-4">
                    <button type="submit" class="flex-1 px-6 py-3 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors font-medium">
                        <i class="fas fa-save mr-2"></i> {{ isset($trip) ? 'Update Trip' : 'Create Trip' }}
                    </button>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
let itemIndex = {{ isset($trip) ? $trip->items->count() : 1 }};

function addDeliveryItem() {
    const container = document.getElementById('items-container');
    const html = `
        <div class="item-row p-3 bg-gray-50 dark:bg-gray-700 rounded-lg space-y-3">
            <div class="grid grid-cols-12 gap-3">
                <div class="col-span-5">
                    <select name="items[${itemIndex}][type]" class="item-type w-full px-3 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 text-sm">
                        <option value="bill">Bill</option>
                        <option value="challan">Delivery Challan</option>
                    </select>
                </div>
                <div class="col-span-5">
                    <input type="text" name="items[${itemIndex}][reference]" placeholder="Bill/Challan Number"
                       class="w-full px-3 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 text-sm">
                </div>
                <div class="col-span-2 flex items-center justify-center">
                    <button type="button" onclick="removeItem(this)" class="p-2 text-red-500 hover:bg-red-50 dark:hover:bg-red-900/20 rounded-lg">
                        <i class="fas fa-trash"></i>
                    </button>
                </div>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                <div>
                    <input type="text" name="items[${itemIndex}][customer_name]" placeholder="Customer Name *" required class="w-full px-3 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 text-sm">
                </div>
                <div>
                    <input type="text" name="items[${itemIndex}][customer_phone]" placeholder="Customer Phone" class="w-full px-3 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 text-sm">
                </div>
            </div>
            <div>
                <input type="text" name="items[${itemIndex}][delivery_address]" placeholder="Delivery Address *" required class="w-full px-3 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 text-sm">
            </div>
        </div>
    `;
    container.insertAdjacentHTML('beforeend', html);
    itemIndex++;
}

function removeItem(btn) {
    const rows = document.querySelectorAll('.item-row');
    if (rows.length > 1) {
        btn.closest('.item-row').remove();
    }
}
</script>
@endsection