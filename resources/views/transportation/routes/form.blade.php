@extends('layouts.app')

@section('title', isset($route) ? 'Edit Route' : 'Add Route')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-white">{{ isset($route) ? 'Edit Route' : 'Add New Route' }}</h1>
            <p class="text-gray-500 dark:text-gray-400">{{ isset($route) ? 'Update transport route details' : 'Create a new transport route' }}</p>
        </div>
        <a href="{{ route('transport-routes.index') }}" class="px-4 py-2 text-gray-600 hover:text-gray-800 dark:text-white">
            <i class="fas fa-arrow-left mr-2"></i> Back to Routes
        </a>
    </div>

    <form action="{{ isset($route) ? route('transport-routes.update', $route) : route('transport-routes.store') }}" method="POST">
        @csrf
        @if(isset($route))
        @method('PUT')
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div class="lg:col-span-2 space-y-6">
                <!-- Basic Information -->
                <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                    <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">
                        <i class="fas fa-route mr-2 text-primary-500"></i> Route Information
                    </h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Route Code *</label>
                            <input type="text" name="route_code" value="{{ old('route_code', $route->route_code ?? '') }}" required
                                   class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                                   placeholder="e.g., R001">
                            @error('route_code') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Route Name *</label>
                            <input type="text" name="route_name" value="{{ old('route_name', $route->route_name ?? '') }}" required
                                   class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                                   placeholder="e.g., North Zone Morning">
                            @error('route_name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Route Type *</label>
                            <select name="route_type" required class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                                <option value="">Select Type</option>
                                <option value="morning_pickup" {{ old('route_type', $route->route_type ?? '') == 'morning_pickup' ? 'selected' : '' }}>Morning Pickup</option>
                                <option value="evening_drop" {{ old('route_type', $route->route_type ?? '') == 'evening_drop' ? 'selected' : '' }}>Evening Drop</option>
                                <option value="both" {{ old('route_type', $route->route_type ?? '') == 'both' ? 'selected' : '' }}>Both (Pickup & Drop)</option>
                            </select>
                            @error('route_type') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Shift</label>
                            <select name="shift_id" class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                                <option value="">All Shifts</option>
                                @foreach($shifts ?? [] as $shift)
                                <option value="{{ $shift->id }}" {{ old('shift_id', $route->shift_id ?? '') == $shift->id ? 'selected' : '' }}>{{ $shift->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Start Location</label>
                            <input type="text" name="start_location" value="{{ old('start_location', $route->start_location ?? '') }}"
                                   class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                                   placeholder="Starting point">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">End Location</label>
                            <input type="text" name="end_location" value="{{ old('end_location', $route->end_location ?? '') }}"
                                   class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                                   placeholder="Ending point (usually office)">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Total Distance (km)</label>
                            <input type="number" name="total_distance_km" value="{{ old('total_distance_km', $route->total_distance_km ?? '') }}" min="0" step="0.1"
                                   class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                                   placeholder="Total route distance">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Estimated Time (mins)</label>
                            <input type="number" name="estimated_duration_minutes" value="{{ old('estimated_duration_minutes', $route->estimated_duration_minutes ?? '') }}" min="0"
                                   class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                                   placeholder="Estimated travel time">
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Description</label>
                            <textarea name="description" rows="2"
                                      class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                                      placeholder="Route description">{{ old('description', $route->description ?? '') }}</textarea>
                        </div>
                    </div>
                </div>

                <!-- Route Stops -->
                @if(isset($route))
                <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-lg font-semibold text-gray-800 dark:text-white">
                            <i class="fas fa-map-marker-alt mr-2 text-red-500"></i> Route Stops
                        </h3>
                        <button type="button" onclick="addStop()" class="px-3 py-1 bg-primary-500 text-white rounded-lg hover:bg-primary-600 text-sm">
                            <i class="fas fa-plus mr-1"></i> Add Stop
                        </button>
                    </div>
                    <div id="stops-container" class="space-y-3">
                        @foreach($route->stops->sortBy('stop_order') as $index => $stop)
                        <div class="stop-item flex items-center gap-3 p-3 bg-gray-50 dark:bg-gray-700 rounded-lg">
                            <span class="w-8 h-8 flex items-center justify-center bg-primary-500 text-white rounded-full text-sm font-medium">{{ $stop->stop_order }}</span>
                            <input type="hidden" name="stops[{{ $index }}][id]" value="{{ $stop->id }}">
                            <input type="text" name="stops[{{ $index }}][stop_name]" value="{{ $stop->stop_name }}" placeholder="Stop name" required
                                   class="flex-1 px-3 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 text-gray-800 dark:text-white text-sm">
                            <input type="time" name="stops[{{ $index }}][pickup_time]" value="{{ $stop->pickup_time ? \Carbon\Carbon::parse($stop->pickup_time)->format('H:i') : '' }}" placeholder="Pickup"
                                   class="w-28 px-3 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 text-gray-800 dark:text-white text-sm">
                            <input type="time" name="stops[{{ $index }}][drop_time]" value="{{ $stop->drop_time ? \Carbon\Carbon::parse($stop->drop_time)->format('H:i') : '' }}" placeholder="Drop"
                                   class="w-28 px-3 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 text-gray-800 dark:text-white text-sm">
                            <input type="hidden" name="stops[{{ $index }}][stop_order]" value="{{ $stop->stop_order }}">
                            <button type="button" onclick="removeStop(this)" class="p-2 text-red-500 hover:bg-red-50 dark:hover:bg-red-900/20 rounded-lg">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                        @endforeach
                    </div>
                    <p class="text-xs text-gray-500 mt-2">Drag stops to reorder (or enter order numbers manually)</p>
                </div>
                @else
                <div class="bg-blue-50 dark:bg-blue-900/20 rounded-xl p-4 border border-blue-100 dark:border-blue-800">
                    <p class="text-blue-700 dark:text-blue-400 text-sm">
                        <i class="fas fa-info-circle mr-2"></i>
                        You can add route stops after creating the route.
                    </p>
                </div>
                @endif
            </div>

            <!-- Sidebar -->
            <div class="space-y-6">
                <!-- Status -->
                <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                    <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">
                        <i class="fas fa-cog mr-2 text-gray-500"></i> Settings
                    </h3>
                    <div class="space-y-4">
                        <div>
                            <label class="flex items-center">
                                <input type="checkbox" name="is_active" value="1" {{ old('is_active', $route->is_active ?? true) ? 'checked' : '' }}
                                       class="w-4 h-4 text-primary-500 border-gray-300 rounded focus:ring-primary-500">
                                <span class="ml-2 text-gray-700 dark:text-gray-300">Active Route</span>
                            </label>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Branch</label>
                            <select name="branch_id" class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                                <option value="">Select Branch</option>
                                @foreach($branches ?? [] as $branch)
                                <option value="{{ $branch->id }}" {{ old('branch_id', $route->branch_id ?? auth()->user()->branch_id) == $branch->id ? 'selected' : '' }}>{{ $branch->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Default Vehicle -->
                <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                    <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">
                        <i class="fas fa-bus mr-2 text-purple-500"></i> Default Assignment
                    </h3>
                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Vehicle</label>
                            <select name="default_vehicle_id" class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                                <option value="">Select Vehicle</option>
                                @foreach($vehicles ?? [] as $vehicle)
                                <option value="{{ $vehicle->id }}" {{ old('default_vehicle_id', $route->default_vehicle_id ?? '') == $vehicle->id ? 'selected' : '' }}>{{ $vehicle->vehicle_number }} - {{ $vehicle->vehicle_name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Driver</label>
                            <select name="default_driver_id" class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                                <option value="">Select Driver</option>
                                @foreach($drivers ?? [] as $driver)
                                <option value="{{ $driver->id }}" {{ old('default_driver_id', $route->default_driver_id ?? '') == $driver->id ? 'selected' : '' }}>{{ $driver->display_name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Conductor</label>
                            <select name="default_conductor_id" class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                                <option value="">Select Conductor</option>
                                @foreach($drivers ?? [] as $driver)
                                <option value="{{ $driver->id }}" {{ old('default_conductor_id', $route->default_conductor_id ?? '') == $driver->id ? 'selected' : '' }}>{{ $driver->display_name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Submit -->
                <div class="flex gap-4">
                    <button type="submit" class="flex-1 px-6 py-3 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors font-medium">
                        <i class="fas fa-save mr-2"></i> {{ isset($route) ? 'Update Route' : 'Create Route' }}
                    </button>
                </div>
            </div>
        </div>
    </form>
</div>

@if(isset($route))
<script>
let stopIndex = {{ $route->stops->count() }};

function addStop() {
    const container = document.getElementById('stops-container');
    const html = `
        <div class="stop-item flex items-center gap-3 p-3 bg-gray-50 dark:bg-gray-700 rounded-lg">
            <span class="w-8 h-8 flex items-center justify-center bg-primary-500 text-white rounded-full text-sm font-medium">${stopIndex + 1}</span>
            <input type="text" name="stops[${stopIndex}][stop_name]" placeholder="Stop name" required
                   class="flex-1 px-3 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 text-gray-800 dark:text-white text-sm">
            <input type="time" name="stops[${stopIndex}][pickup_time]" placeholder="Pickup"
                   class="w-28 px-3 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 text-gray-800 dark:text-white text-sm">
            <input type="time" name="stops[${stopIndex}][drop_time]" placeholder="Drop"
                   class="w-28 px-3 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 text-gray-800 dark:text-white text-sm">
            <input type="hidden" name="stops[${stopIndex}][stop_order]" value="${stopIndex + 1}">
            <button type="button" onclick="removeStop(this)" class="p-2 text-red-500 hover:bg-red-50 dark:hover:bg-red-900/20 rounded-lg">
                <i class="fas fa-trash"></i>
            </button>
        </div>
    `;
    container.insertAdjacentHTML('beforeend', html);
    stopIndex++;
}

function removeStop(btn) {
    btn.closest('.stop-item').remove();
}
</script>
@endif
@endsection