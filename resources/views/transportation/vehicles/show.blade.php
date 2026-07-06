@extends('layouts.app')

@section('title', 'Vehicle Details')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-white">{{ $vehicle->vehicle_number }}</h1>
            <p class="text-gray-500 dark:text-gray-400">{{ $vehicle->vehicle_name ?? $vehicle->make . ' ' . $vehicle->model }}</p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('vehicles.edit', $vehicle) }}" class="inline-flex items-center px-4 py-2 bg-blue-500 text-white rounded-lg hover:bg-blue-600 transition-colors">
                <i class="fas fa-edit mr-2"></i> Edit
            </a>
            <a href="{{ route('vehicle-expenses.create', ['vehicle_id' => $vehicle->id]) }}" class="inline-flex items-center px-4 py-2 bg-green-500 text-white rounded-lg hover:bg-green-600 transition-colors">
                <i class="fas fa-gas-pump mr-2"></i> Add Expense
            </a>
            <a href="{{ route('vehicles.index') }}" class="inline-flex items-center px-4 py-2 bg-gray-200 dark:bg-gray-700 text-gray-700 dark:text-white rounded-lg hover:bg-gray-300 dark:hover:bg-gray-600 transition-colors">
                <i class="fas fa-arrow-left mr-2"></i> Back
            </a>
        </div>
    </div>

    <!-- Status Banner -->
    <div class="bg-white dark:bg-gray-800 rounded-xl p-4 shadow-sm border border-gray-100 dark:border-gray-700">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div class="flex items-center gap-4">
                <div class="p-3 bg-primary-100 dark:bg-primary-900/30 rounded-lg">
                    @if($vehicle->vehicle_type === 'bus')
                    <i class="fas fa-bus text-primary-500 text-2xl"></i>
                    @elseif($vehicle->vehicle_type === 'truck')
                    <i class="fas fa-truck text-primary-500 text-2xl"></i>
                    @elseif($vehicle->vehicle_type === 'van')
                    <i class="fas fa-shuttle-van text-primary-500 text-2xl"></i>
                    @elseif($vehicle->vehicle_type === 'car')
                    <i class="fas fa-car text-primary-500 text-2xl"></i>
                    @elseif($vehicle->vehicle_type === 'motorcycle')
                    <i class="fas fa-motorcycle text-primary-500 text-2xl"></i>
                    @else
                    <i class="fas fa-car-side text-primary-500 text-2xl"></i>
                    @endif
                </div>
                <div>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Vehicle Type</p>
                    <p class="font-semibold text-gray-800 dark:text-white capitalize">{{ $vehicle->vehicle_type }}</p>
                </div>
            </div>
            <div>
                <p class="text-sm text-gray-500 dark:text-gray-400">Category</p>
                @if($vehicle->vehicle_category === 'employee_transport')
                <span class="px-3 py-1 bg-purple-100 dark:bg-purple-900/30 text-purple-700 dark:text-purple-400 rounded-full text-sm">Employee Transport</span>
                @elseif($vehicle->vehicle_category === 'goods_delivery')
                <span class="px-3 py-1 bg-blue-100 dark:bg-blue-900/30 text-blue-700 dark:text-blue-400 rounded-full text-sm">Goods Delivery</span>
                @else
                <span class="px-3 py-1 bg-gray-100 dark:bg-gray-600 text-gray-700 dark:text-gray-300 rounded-full text-sm">Both</span>
                @endif
            </div>
            <div>
                <p class="text-sm text-gray-500 dark:text-gray-400">Status</p>
                @if($vehicle->status === 'active')
                <span class="px-3 py-1 bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400 rounded-full text-sm">Active</span>
                @elseif($vehicle->status === 'maintenance')
                <span class="px-3 py-1 bg-yellow-100 dark:bg-yellow-900/30 text-yellow-700 dark:text-yellow-400 rounded-full text-sm">In Maintenance</span>
                @elseif($vehicle->status === 'inactive')
                <span class="px-3 py-1 bg-gray-100 dark:bg-gray-600 text-gray-700 dark:text-gray-300 rounded-full text-sm">Inactive</span>
                @else
                <span class="px-3 py-1 bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-400 rounded-full text-sm">Sold</span>
                @endif
            </div>
            <div>
                <p class="text-sm text-gray-500 dark:text-gray-400">Odometer</p>
                <p class="font-semibold text-gray-800 dark:text-white">{{ number_format($vehicle->current_odometer) }} km</p>
            </div>
            <div>
                <p class="text-sm text-gray-500 dark:text-gray-400">Assigned Driver</p>
                <p class="font-semibold text-gray-800 dark:text-white">{{ $vehicle->assignedDriver?->display_name ?? 'Not Assigned' }}</p>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 space-y-6">
            <!-- Vehicle Details -->
            <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">
                    <i class="fas fa-info-circle mr-2 text-primary-500"></i> Vehicle Details
                </h3>
                <div class="grid grid-cols-2 md:grid-cols-3 gap-4">
                    <div>
                        <p class="text-sm text-gray-500 dark:text-gray-400">Make</p>
                        <p class="font-medium text-gray-800 dark:text-white">{{ $vehicle->make ?? '-' }}</p>
                    </div>
                    <div>
                        <p class="text-sm text-gray-500 dark:text-gray-400">Model</p>
                        <p class="font-medium text-gray-800 dark:text-white">{{ $vehicle->model ?? '-' }}</p>
                    </div>
                    <div>
                        <p class="text-sm text-gray-500 dark:text-gray-400">Year</p>
                        <p class="font-medium text-gray-800 dark:text-white">{{ $vehicle->year ?? '-' }}</p>
                    </div>
                    <div>
                        <p class="text-sm text-gray-500 dark:text-gray-400">Color</p>
                        <p class="font-medium text-gray-800 dark:text-white">{{ $vehicle->color ?? '-' }}</p>
                    </div>
                    <div>
                        <p class="text-sm text-gray-500 dark:text-gray-400">Fuel Type</p>
                        <p class="font-medium text-gray-800 dark:text-white capitalize">{{ $vehicle->fuel_type ?? '-' }}</p>
                    </div>
                    <div>
                        <p class="text-sm text-gray-500 dark:text-gray-400">Avg. Mileage</p>
                        <p class="font-medium text-gray-800 dark:text-white">{{ $vehicle->average_mileage ? $vehicle->average_mileage . ' km/l' : '-' }}</p>
                    </div>
                    @if($vehicle->seating_capacity)
                    <div>
                        <p class="text-sm text-gray-500 dark:text-gray-400">Seating Capacity</p>
                        <p class="font-medium text-gray-800 dark:text-white">{{ $vehicle->seating_capacity }} seats</p>
                    </div>
                    @endif
                    @if($vehicle->load_capacity)
                    <div>
                        <p class="text-sm text-gray-500 dark:text-gray-400">Load Capacity</p>
                        <p class="font-medium text-gray-800 dark:text-white">{{ number_format($vehicle->load_capacity) }} kg</p>
                    </div>
                    @endif
                    <div>
                        <p class="text-sm text-gray-500 dark:text-gray-400">Chassis Number</p>
                        <p class="font-medium text-gray-800 dark:text-white">{{ $vehicle->chassis_number ?? '-' }}</p>
                    </div>
                    <div>
                        <p class="text-sm text-gray-500 dark:text-gray-400">Engine Number</p>
                        <p class="font-medium text-gray-800 dark:text-white">{{ $vehicle->engine_number ?? '-' }}</p>
                    </div>
                </div>
            </div>

            <!-- Documents & Expiry -->
            <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">
                    <i class="fas fa-file-alt mr-2 text-blue-500"></i> Documents & Expiry Dates
                </h3>
                <div class="grid grid-cols-2 md:grid-cols-3 gap-4">
                    <div class="p-3 rounded-lg {{ $vehicle->registration_expiry && $vehicle->registration_expiry->isPast() ? 'bg-red-50 dark:bg-red-900/20' : ($vehicle->registration_expiry && $vehicle->registration_expiry->diffInDays() < 30 ? 'bg-yellow-50 dark:bg-yellow-900/20' : 'bg-gray-50 dark:bg-gray-700') }}">
                        <p class="text-sm text-gray-500 dark:text-gray-400">Registration Expiry</p>
                        <p class="font-medium {{ $vehicle->registration_expiry && $vehicle->registration_expiry->isPast() ? 'text-red-600' : 'text-gray-800 dark:text-white' }}">
                            {{ $vehicle->registration_expiry ? display_date($vehicle->registration_expiry) : '-' }}
                        </p>
                    </div>
                    <div class="p-3 rounded-lg {{ $vehicle->insurance_expiry && $vehicle->insurance_expiry->isPast() ? 'bg-red-50 dark:bg-red-900/20' : ($vehicle->insurance_expiry && $vehicle->insurance_expiry->diffInDays() < 30 ? 'bg-yellow-50 dark:bg-yellow-900/20' : 'bg-gray-50 dark:bg-gray-700') }}">
                        <p class="text-sm text-gray-500 dark:text-gray-400">Insurance Expiry</p>
                        <p class="font-medium {{ $vehicle->insurance_expiry && $vehicle->insurance_expiry->isPast() ? 'text-red-600' : 'text-gray-800 dark:text-white' }}">
                            {{ $vehicle->insurance_expiry ? display_date($vehicle->insurance_expiry) : '-' }}
                        </p>
                        @if($vehicle->insurance_number)
                        <p class="text-xs text-gray-400">{{ $vehicle->insurance_number }}</p>
                        @endif
                    </div>
                    <div class="p-3 rounded-lg {{ $vehicle->fitness_expiry && $vehicle->fitness_expiry->isPast() ? 'bg-red-50 dark:bg-red-900/20' : ($vehicle->fitness_expiry && $vehicle->fitness_expiry->diffInDays() < 30 ? 'bg-yellow-50 dark:bg-yellow-900/20' : 'bg-gray-50 dark:bg-gray-700') }}">
                        <p class="text-sm text-gray-500 dark:text-gray-400">Fitness Expiry</p>
                        <p class="font-medium {{ $vehicle->fitness_expiry && $vehicle->fitness_expiry->isPast() ? 'text-red-600' : 'text-gray-800 dark:text-white' }}">
                            {{ $vehicle->fitness_expiry ? display_date($vehicle->fitness_expiry) : '-' }}
                        </p>
                    </div>
                    <div class="p-3 rounded-lg {{ $vehicle->permit_expiry && $vehicle->permit_expiry->isPast() ? 'bg-red-50 dark:bg-red-900/20' : ($vehicle->permit_expiry && $vehicle->permit_expiry->diffInDays() < 30 ? 'bg-yellow-50 dark:bg-yellow-900/20' : 'bg-gray-50 dark:bg-gray-700') }}">
                        <p class="text-sm text-gray-500 dark:text-gray-400">Permit Expiry</p>
                        <p class="font-medium {{ $vehicle->permit_expiry && $vehicle->permit_expiry->isPast() ? 'text-red-600' : 'text-gray-800 dark:text-white' }}">
                            {{ $vehicle->permit_expiry ? display_date($vehicle->permit_expiry) : '-' }}
                        </p>
                    </div>
                    <div class="p-3 rounded-lg {{ $vehicle->puc_expiry && $vehicle->puc_expiry->isPast() ? 'bg-red-50 dark:bg-red-900/20' : ($vehicle->puc_expiry && $vehicle->puc_expiry->diffInDays() < 30 ? 'bg-yellow-50 dark:bg-yellow-900/20' : 'bg-gray-50 dark:bg-gray-700') }}">
                        <p class="text-sm text-gray-500 dark:text-gray-400">PUC Expiry</p>
                        <p class="font-medium {{ $vehicle->puc_expiry && $vehicle->puc_expiry->isPast() ? 'text-red-600' : 'text-gray-800 dark:text-white' }}">
                            {{ $vehicle->puc_expiry ? display_date($vehicle->puc_expiry) : '-' }}
                        </p>
                    </div>
                </div>
            </div>

            <!-- Recent Expenses -->
            <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-semibold text-gray-800 dark:text-white">
                        <i class="fas fa-receipt mr-2 text-green-500"></i> Recent Expenses
                    </h3>
                    <a href="{{ route('vehicle-expenses.index', ['vehicle_id' => $vehicle->id]) }}" class="text-primary-500 hover:underline text-sm">View All</a>
                </div>
                @if($vehicle->expenses->count() > 0)
                <div class="space-y-3">
                    @foreach($vehicle->expenses->take(5) as $expense)
                    <div class="flex items-center justify-between p-3 bg-gray-50 dark:bg-gray-700 rounded-lg">
                        <div>
                            <p class="font-medium text-gray-800 dark:text-white capitalize">{{ str_replace('_', ' ', $expense->expense_type) }}</p>
                            <p class="text-sm text-gray-500 dark:text-gray-400">{{ display_date($expense->expense_date) }}</p>
                        </div>
                        <p class="font-semibold text-gray-800 dark:text-white">₹{{ number_format($expense->amount, 2) }}</p>
                    </div>
                    @endforeach
                </div>
                @else
                <p class="text-center text-gray-500 dark:text-gray-400 py-4">No expenses recorded yet</p>
                @endif
            </div>
        </div>

        <!-- Sidebar -->
        <div class="space-y-6">
            <!-- Quick Stats -->
            <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">
                    <i class="fas fa-chart-bar mr-2 text-purple-500"></i> Quick Stats
                </h3>
                <div class="space-y-4">
                    <div class="flex justify-between">
                        <span class="text-gray-500 dark:text-gray-400">Total Expenses</span>
                        <span class="font-semibold text-gray-800 dark:text-white">₹{{ number_format($vehicle->expenses->sum('amount'), 2) }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-500 dark:text-gray-400">Fuel Expenses</span>
                        <span class="font-semibold text-gray-800 dark:text-white">₹{{ number_format($vehicle->expenses->where('expense_type', 'fuel')->sum('amount'), 2) }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-500 dark:text-gray-400">Maintenance</span>
                        <span class="font-semibold text-gray-800 dark:text-white">₹{{ number_format($vehicle->expenses->whereIn('expense_type', ['maintenance', 'repair'])->sum('amount'), 2) }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-500 dark:text-gray-400">Total Trips</span>
                        <span class="font-semibold text-gray-800 dark:text-white">{{ $vehicle->deliveryTrips->count() }}</span>
                    </div>
                </div>
            </div>

            <!-- Purchase Info -->
            <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">
                    <i class="fas fa-rupee-sign mr-2 text-yellow-500"></i> Purchase Info
                </h3>
                <div class="space-y-3">
                    <div>
                        <p class="text-sm text-gray-500 dark:text-gray-400">Purchase Date</p>
                        <p class="font-medium text-gray-800 dark:text-white">{{ $vehicle->purchase_date ? display_date($vehicle->purchase_date) : '-' }}</p>
                    </div>
                    <div>
                        <p class="text-sm text-gray-500 dark:text-gray-400">Purchase Price</p>
                        <p class="font-medium text-gray-800 dark:text-white">{{ $vehicle->purchase_price ? '₹' . number_format($vehicle->purchase_price, 2) : '-' }}</p>
                    </div>
                    <div>
                        <p class="text-sm text-gray-500 dark:text-gray-400">Registration Date</p>
                        <p class="font-medium text-gray-800 dark:text-white">{{ $vehicle->registration_date ? display_date($vehicle->registration_date) : '-' }}</p>
                    </div>
                </div>
            </div>

            <!-- Notes -->
            @if($vehicle->notes)
            <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">
                    <i class="fas fa-sticky-note mr-2 text-yellow-500"></i> Notes
                </h3>
                <p class="text-gray-600 dark:text-gray-400">{{ $vehicle->notes }}</p>
            </div>
            @endif
        </div>
    </div>
</div>
@endsection
