@extends('layouts.app')

@section('title', isset($vehicle) ? 'Edit Vehicle' : 'Add Vehicle')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-white">{{ isset($vehicle) ? 'Edit Vehicle' : 'Add New Vehicle' }}</h1>
            <p class="text-gray-500 dark:text-gray-400">{{ isset($vehicle) ? 'Update vehicle details' : 'Add a new vehicle to your fleet' }}</p>
        </div>
        <a href="{{ route('vehicles.index') }}" class="px-4 py-2 text-gray-600 hover:text-gray-800 dark:text-white">
            <i class="fas fa-arrow-left mr-2"></i> Back to Vehicles
        </a>
    </div>

    <form action="{{ isset($vehicle) ? route('vehicles.update', $vehicle) : route('vehicles.store') }}" method="POST">
        @csrf
        @if(isset($vehicle))
        @method('PUT')
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div class="lg:col-span-2 space-y-6">
                <!-- Basic Information -->
                <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                    <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">
                        <i class="fas fa-car mr-2 text-primary-500"></i> Vehicle Information
                    </h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Vehicle Number *</label>
                            <input type="text" name="vehicle_number" value="{{ old('vehicle_number', $vehicle->vehicle_number ?? '') }}" required
                                   class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                                   placeholder="e.g., MH12AB1234">
                            @error('vehicle_number') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Vehicle Name</label>
                            <input type="text" name="vehicle_name" value="{{ old('vehicle_name', $vehicle->vehicle_name ?? '') }}"
                                   class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                                   placeholder="e.g., Staff Bus 1">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Vehicle Type *</label>
                            <select name="vehicle_type" required class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                                <option value="">Select Type</option>
                                <option value="bus" {{ old('vehicle_type', $vehicle->vehicle_type ?? '') == 'bus' ? 'selected' : '' }}>Bus</option>
                                <option value="truck" {{ old('vehicle_type', $vehicle->vehicle_type ?? '') == 'truck' ? 'selected' : '' }}>Truck</option>
                                <option value="van" {{ old('vehicle_type', $vehicle->vehicle_type ?? '') == 'van' ? 'selected' : '' }}>Van</option>
                                <option value="car" {{ old('vehicle_type', $vehicle->vehicle_type ?? '') == 'car' ? 'selected' : '' }}>Car</option>
                                <option value="motorcycle" {{ old('vehicle_type', $vehicle->vehicle_type ?? '') == 'motorcycle' ? 'selected' : '' }}>Motorcycle</option>
                                <option value="auto" {{ old('vehicle_type', $vehicle->vehicle_type ?? '') == 'auto' ? 'selected' : '' }}>Auto Rickshaw</option>
                                <option value="other" {{ old('vehicle_type', $vehicle->vehicle_type ?? '') == 'other' ? 'selected' : '' }}>Other</option>
                            </select>
                            @error('vehicle_type') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Category *</label>
                            <select name="vehicle_category" required class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                                <option value="">Select Category</option>
                                <option value="employee_transport" {{ old('vehicle_category', $vehicle->vehicle_category ?? '') == 'employee_transport' ? 'selected' : '' }}>Employee Transport</option>
                                <option value="goods_delivery" {{ old('vehicle_category', $vehicle->vehicle_category ?? '') == 'goods_delivery' ? 'selected' : '' }}>Goods Delivery</option>
                                <option value="both" {{ old('vehicle_category', $vehicle->vehicle_category ?? '') == 'both' ? 'selected' : '' }}>Both</option>
                            </select>
                            @error('vehicle_category') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Make</label>
                            <input type="text" name="make" value="{{ old('make', $vehicle->make ?? '') }}"
                                   class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                                   placeholder="e.g., Tata, Mahindra">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Model</label>
                            <input type="text" name="model" value="{{ old('model', $vehicle->model ?? '') }}"
                                   class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                                   placeholder="e.g., Ace, Bolero">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Year</label>
                            <input type="number" name="year" value="{{ old('year', $vehicle->year ?? '') }}" min="1990" max="{{ date('Y') + 1 }}"
                                   class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                                   placeholder="{{ date('Y') }}">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Color</label>
                            <input type="text" name="color" value="{{ old('color', $vehicle->color ?? '') }}"
                                   class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                                   placeholder="e.g., White, Red">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Seating Capacity</label>
                            <input type="number" name="seating_capacity" value="{{ old('seating_capacity', $vehicle->seating_capacity ?? '') }}" min="1"
                                   class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                                   placeholder="For passenger vehicles">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Load Capacity (kg)</label>
                            <input type="number" name="load_capacity" value="{{ old('load_capacity', $vehicle->load_capacity ?? '') }}" min="0" step="0.01"
                                   class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                                   placeholder="For cargo vehicles">
                        </div>
                    </div>
                </div>

                <!-- Registration & Documents -->
                <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                    <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">
                        <i class="fas fa-file-alt mr-2 text-blue-500"></i> Registration & Documents
                    </h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Chassis Number</label>
                            <input type="text" name="chassis_number" value="{{ old('chassis_number', $vehicle->chassis_number ?? '') }}"
                                   class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Engine Number</label>
                            <input type="text" name="engine_number" value="{{ old('engine_number', $vehicle->engine_number ?? '') }}"
                                   class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Registration Date</label>
                            <x-date-input name="registration_date" :value="old('registration_date', isset($vehicle) && $vehicle->registration_date ? $vehicle->registration_date->toDateString() : '')" />
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Registration Expiry</label>
                            <x-date-input name="registration_expiry" :value="old('registration_expiry', isset($vehicle) && $vehicle->registration_expiry ? $vehicle->registration_expiry->toDateString() : '')" />
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Insurance Number</label>
                            <input type="text" name="insurance_number" value="{{ old('insurance_number', $vehicle->insurance_number ?? '') }}"
                                   class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Insurance Expiry</label>
                            <x-date-input name="insurance_expiry" :value="old('insurance_expiry', isset($vehicle) && $vehicle->insurance_expiry ? $vehicle->insurance_expiry->toDateString() : '')" />
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Fitness Expiry</label>
                            <x-date-input name="fitness_expiry" :value="old('fitness_expiry', isset($vehicle) && $vehicle->fitness_expiry ? $vehicle->fitness_expiry->toDateString() : '')" />
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Permit Expiry</label>
                            <x-date-input name="permit_expiry" :value="old('permit_expiry', isset($vehicle) && $vehicle->permit_expiry ? $vehicle->permit_expiry->toDateString() : '')" />
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">PUC Expiry</label>
                            <x-date-input name="puc_expiry" :value="old('puc_expiry', isset($vehicle) && $vehicle->puc_expiry ? $vehicle->puc_expiry->toDateString() : '')" />
                        </div>
                    </div>
                </div>

                <!-- Fuel & Odometer -->
                <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                    <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">
                        <i class="fas fa-gas-pump mr-2 text-green-500"></i> Fuel & Odometer
                    </h3>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Fuel Type</label>
                            <select name="fuel_type" class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                                <option value="">Select Fuel Type</option>
                                <option value="petrol" {{ old('fuel_type', $vehicle->fuel_type ?? '') == 'petrol' ? 'selected' : '' }}>Petrol</option>
                                <option value="diesel" {{ old('fuel_type', $vehicle->fuel_type ?? '') == 'diesel' ? 'selected' : '' }}>Diesel</option>
                                <option value="cng" {{ old('fuel_type', $vehicle->fuel_type ?? '') == 'cng' ? 'selected' : '' }}>CNG</option>
                                <option value="electric" {{ old('fuel_type', $vehicle->fuel_type ?? '') == 'electric' ? 'selected' : '' }}>Electric</option>
                                <option value="hybrid" {{ old('fuel_type', $vehicle->fuel_type ?? '') == 'hybrid' ? 'selected' : '' }}>Hybrid</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Avg. Mileage (km/l)</label>
                            <input type="number" name="average_mileage" value="{{ old('average_mileage', $vehicle->average_mileage ?? '') }}" min="0" step="0.01"
                                   class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                                   placeholder="e.g., 12.5">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Current Odometer (km)</label>
                            <input type="number" name="current_odometer" value="{{ old('current_odometer', $vehicle->current_odometer ?? 0) }}" min="0"
                                   class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                                   placeholder="Current km reading">
                        </div>
                    </div>
                </div>
            </div>

            <!-- Sidebar -->
            <div class="space-y-6">
                <!-- Status & Assignment -->
                <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                    <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">
                        <i class="fas fa-cog mr-2 text-gray-500"></i> Status & Assignment
                    </h3>
                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Status</label>
                            <select name="status" class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                                <option value="active" {{ old('status', $vehicle->status ?? 'active') == 'active' ? 'selected' : '' }}>Active</option>
                                <option value="maintenance" {{ old('status', $vehicle->status ?? '') == 'maintenance' ? 'selected' : '' }}>In Maintenance</option>
                                <option value="inactive" {{ old('status', $vehicle->status ?? '') == 'inactive' ? 'selected' : '' }}>Inactive</option>
                                <option value="sold" {{ old('status', $vehicle->status ?? '') == 'sold' ? 'selected' : '' }}>Sold</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Branch</label>
                            <select name="branch_id" class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                                <option value="">Select Branch</option>
                                @foreach($branches ?? [] as $branch)
                                <option value="{{ $branch->id }}" {{ old('branch_id', $vehicle->branch_id ?? auth()->user()->branch_id) == $branch->id ? 'selected' : '' }}>{{ $branch->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Assigned Driver</label>
                            <select name="assigned_driver_id" class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                                <option value="">No Driver Assigned</option>
                                @foreach($drivers ?? [] as $driver)
                                <option value="{{ $driver->id }}" {{ old('assigned_driver_id', $vehicle->assigned_driver_id ?? '') == $driver->id ? 'selected' : '' }}>{{ $driver->display_name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Purchase Info -->
                <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                    <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">
                        <i class="fas fa-rupee-sign mr-2 text-yellow-500"></i> Purchase Information
                    </h3>
                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Purchase Date</label>
                            <x-date-input name="purchase_date" :value="old('purchase_date', isset($vehicle) && $vehicle->purchase_date ? $vehicle->purchase_date->toDateString() : '')" />
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Purchase Price</label>
                            <input type="number" name="purchase_price" value="{{ old('purchase_price', $vehicle->purchase_price ?? '') }}" min="0" step="0.01"
                                   class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                                   placeholder="₹ 0.00">
                        </div>
                    </div>
                </div>

                <!-- Notes -->
                <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                    <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">
                        <i class="fas fa-sticky-note mr-2 text-yellow-500"></i> Notes
                    </h3>
                    <textarea name="notes" rows="4"
                              class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                              placeholder="Any additional notes...">{{ old('notes', $vehicle->notes ?? '') }}</textarea>
                </div>

                <!-- Submit -->
                <div class="flex gap-4">
                    <button type="submit" class="flex-1 px-6 py-3 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors font-medium">
                        <i class="fas fa-save mr-2"></i> {{ isset($vehicle) ? 'Update Vehicle' : 'Add Vehicle' }}
                    </button>
                </div>
            </div>
        </div>
    </form>
</div>
@endsection
