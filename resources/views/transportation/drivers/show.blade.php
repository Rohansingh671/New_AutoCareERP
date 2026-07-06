@extends('layouts.app')

@section('title', 'Driver Details')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-white">{{ $driver->display_name }}</h1>
            <p class="text-gray-500 dark:text-gray-400">Driver Profile</p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('drivers.edit', $driver) }}" class="inline-flex items-center px-4 py-2 bg-blue-500 text-white rounded-lg hover:bg-blue-600 transition-colors">
                <i class="fas fa-edit mr-2"></i> Edit
            </a>
            <a href="{{ route('drivers.index') }}" class="inline-flex items-center px-4 py-2 bg-gray-200 dark:bg-gray-700 text-gray-700 dark:text-white rounded-lg hover:bg-gray-300 dark:hover:bg-gray-600 transition-colors">
                <i class="fas fa-arrow-left mr-2"></i> Back
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 space-y-6">
            <!-- Profile Card -->
            <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                <div class="flex items-start gap-6">
                    <div class="w-24 h-24 rounded-full bg-primary-100 dark:bg-primary-900/30 flex items-center justify-center">
                        <span class="text-primary-600 dark:text-primary-400 text-3xl font-bold">{{ substr($driver->display_name, 0, 2) }}</span>
                    </div>
                    <div class="flex-1">
                        <h2 class="text-xl font-bold text-gray-800 dark:text-white">{{ $driver->display_name }}</h2>
                        <p class="text-gray-500 dark:text-gray-400">{{ $driver->phone }}</p>
                        
                        <div class="flex flex-wrap gap-2 mt-3">
                            @if($driver->status === 'active')
                            <span class="px-3 py-1 bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400 rounded-full text-sm">Active</span>
                            @elseif($driver->status === 'on_leave')
                            <span class="px-3 py-1 bg-yellow-100 dark:bg-yellow-900/30 text-yellow-700 dark:text-yellow-400 rounded-full text-sm">On Leave</span>
                            @else
                            <span class="px-3 py-1 bg-gray-100 dark:bg-gray-600 text-gray-700 dark:text-gray-300 rounded-full text-sm">Inactive</span>
                            @endif
                            
                            @if($driver->license_type === 'heavy')
                            <span class="px-3 py-1 bg-purple-100 dark:bg-purple-900/30 text-purple-700 dark:text-purple-400 rounded-full text-sm">Heavy Vehicle</span>
                            @elseif($driver->license_type === 'light')
                            <span class="px-3 py-1 bg-blue-100 dark:bg-blue-900/30 text-blue-700 dark:text-blue-400 rounded-full text-sm">Light Vehicle</span>
                            @else
                            <span class="px-3 py-1 bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400 rounded-full text-sm">Both LMV+HMV</span>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <!-- License Information -->
            <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">
                    <i class="fas fa-id-card mr-2 text-blue-500"></i> License Information
                </h3>
                <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                    <div>
                        <p class="text-sm text-gray-500 dark:text-gray-400">License Number</p>
                        <p class="font-medium text-gray-800 dark:text-white">{{ $driver->license_number }}</p>
                    </div>
                    <div>
                        <p class="text-sm text-gray-500 dark:text-gray-400">License Type</p>
                        <p class="font-medium text-gray-800 dark:text-white capitalize">{{ $driver->license_type }}</p>
                    </div>
                    <div>
                        <p class="text-sm text-gray-500 dark:text-gray-400">Issue Date</p>
                        <p class="font-medium text-gray-800 dark:text-white">{{ $driver->license_issue_date ? display_date($driver->license_issue_date) : '-' }}</p>
                    </div>
                    <div class="p-3 rounded-lg {{ $driver->license_expiry && $driver->license_expiry->isPast() ? 'bg-red-50 dark:bg-red-900/20' : ($driver->license_expiry && $driver->license_expiry->diffInDays() < 30 ? 'bg-yellow-50 dark:bg-yellow-900/20' : 'bg-gray-50 dark:bg-gray-700') }}">
                        <p class="text-sm text-gray-500 dark:text-gray-400">Expiry Date</p>
                        <p class="font-medium {{ $driver->license_expiry && $driver->license_expiry->isPast() ? 'text-red-600' : 'text-gray-800 dark:text-white' }}">
                            {{ $driver->license_expiry ? display_date($driver->license_expiry) : '-' }}
                        </p>
                        @if($driver->license_expiry && $driver->license_expiry->isPast())
                        <span class="text-xs text-red-500">Expired</span>
                        @elseif($driver->license_expiry && $driver->license_expiry->diffInDays() < 30)
                        <span class="text-xs text-yellow-600">{{ $driver->license_expiry->diffInDays() }} days left</span>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Personal Details -->
            <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">
                    <i class="fas fa-user mr-2 text-primary-500"></i> Personal Details
                </h3>
                <div class="grid grid-cols-2 md:grid-cols-3 gap-4">
                    <div>
                        <p class="text-sm text-gray-500 dark:text-gray-400">Phone</p>
                        <p class="font-medium text-gray-800 dark:text-white">{{ $driver->phone }}</p>
                    </div>
                    <div>
                        <p class="text-sm text-gray-500 dark:text-gray-400">Emergency Contact</p>
                        <p class="font-medium text-gray-800 dark:text-white">{{ $driver->emergency_contact ?? '-' }}</p>
                    </div>
                    <div>
                        <p class="text-sm text-gray-500 dark:text-gray-400">Date of Birth</p>
                        <p class="font-medium text-gray-800 dark:text-white">{{ $driver->date_of_birth ? display_date($driver->date_of_birth) : '-' }}</p>
                    </div>
                    <div>
                        <p class="text-sm text-gray-500 dark:text-gray-400">Blood Group</p>
                        <p class="font-medium text-gray-800 dark:text-white">{{ $driver->blood_group ?? '-' }}</p>
                    </div>
                    <div class="md:col-span-2">
                        <p class="text-sm text-gray-500 dark:text-gray-400">Address</p>
                        <p class="font-medium text-gray-800 dark:text-white">{{ $driver->address ?? '-' }}</p>
                    </div>
                </div>
            </div>

            <!-- Recent Trips -->
            <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-semibold text-gray-800 dark:text-white">
                        <i class="fas fa-route mr-2 text-green-500"></i> Recent Trips
                    </h3>
                    <a href="{{ route('delivery-trips.index', ['driver_id' => $driver->id]) }}" class="text-primary-500 hover:underline text-sm">View All</a>
                </div>
                @if($driver->deliveryTrips->count() > 0)
                <div class="space-y-3">
                    @foreach($driver->deliveryTrips->take(5) as $trip)
                    <div class="flex items-center justify-between p-3 bg-gray-50 dark:bg-gray-700 rounded-lg">
                        <div>
                            <p class="font-medium text-gray-800 dark:text-white">{{ $trip->trip_number }}</p>
                            <p class="text-sm text-gray-500 dark:text-gray-400">{{ display_date($trip->trip_date) }} • {{ $trip->vehicle->vehicle_number ?? 'N/A' }}</p>
                        </div>
                        <div class="text-right">
                            @if($trip->status === 'completed')
                            <span class="px-2 py-1 bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400 rounded text-xs">Completed</span>
                            @elseif($trip->status === 'in_progress')
                            <span class="px-2 py-1 bg-blue-100 dark:bg-blue-900/30 text-blue-700 dark:text-blue-400 rounded text-xs">In Progress</span>
                            @else
                            <span class="px-2 py-1 bg-gray-100 dark:bg-gray-600 text-gray-700 dark:text-gray-300 rounded text-xs capitalize">{{ $trip->status }}</span>
                            @endif
                        </div>
                    </div>
                    @endforeach
                </div>
                @else
                <p class="text-center text-gray-500 dark:text-gray-400 py-4">No trips recorded yet</p>
                @endif
            </div>
        </div>

        <!-- Sidebar -->
        <div class="space-y-6">
            <!-- Assigned Vehicle -->
            <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">
                    <i class="fas fa-car mr-2 text-primary-500"></i> Assigned Vehicle
                </h3>
                @if($driver->assignedVehicle)
                <div class="text-center">
                    <div class="w-16 h-16 mx-auto rounded-full bg-primary-100 dark:bg-primary-900/30 flex items-center justify-center mb-3">
                        @if($driver->assignedVehicle->vehicle_type === 'bus')
                        <i class="fas fa-bus text-primary-500 text-2xl"></i>
                        @elseif($driver->assignedVehicle->vehicle_type === 'truck')
                        <i class="fas fa-truck text-primary-500 text-2xl"></i>
                        @else
                        <i class="fas fa-car text-primary-500 text-2xl"></i>
                        @endif
                    </div>
                    <p class="font-bold text-gray-800 dark:text-white">{{ $driver->assignedVehicle->vehicle_number }}</p>
                    <p class="text-sm text-gray-500 dark:text-gray-400">{{ $driver->assignedVehicle->vehicle_name ?? $driver->assignedVehicle->make . ' ' . $driver->assignedVehicle->model }}</p>
                    <a href="{{ route('vehicles.show', $driver->assignedVehicle) }}" class="text-primary-500 hover:underline text-sm mt-2 inline-block">View Vehicle</a>
                </div>
                @else
                <p class="text-center text-gray-500 dark:text-gray-400">No vehicle assigned</p>
                @endif
            </div>

            <!-- Employment Info -->
            <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">
                    <i class="fas fa-briefcase mr-2 text-green-500"></i> Employment
                </h3>
                <div class="space-y-3">
                    <div>
                        <p class="text-sm text-gray-500 dark:text-gray-400">Joining Date</p>
                        <p class="font-medium text-gray-800 dark:text-white">{{ $driver->joining_date ? display_date($driver->joining_date) : '-' }}</p>
                    </div>
                    <div>
                        <p class="text-sm text-gray-500 dark:text-gray-400">Base Salary</p>
                        <p class="font-medium text-gray-800 dark:text-white">{{ $driver->base_salary ? '₹' . number_format($driver->base_salary, 2) : '-' }}</p>
                    </div>
                    <div>
                        <p class="text-sm text-gray-500 dark:text-gray-400">Per Trip Allowance</p>
                        <p class="font-medium text-gray-800 dark:text-white">{{ $driver->per_trip_allowance ? '₹' . number_format($driver->per_trip_allowance, 2) : '-' }}</p>
                    </div>
                    <div>
                        <p class="text-sm text-gray-500 dark:text-gray-400">Per KM Allowance</p>
                        <p class="font-medium text-gray-800 dark:text-white">{{ $driver->per_km_allowance ? '₹' . number_format($driver->per_km_allowance, 2) : '-' }}</p>
                    </div>
                    @if($driver->employee)
                    <div class="pt-2 border-t border-gray-100 dark:border-gray-700">
                        <p class="text-sm text-gray-500 dark:text-gray-400">Linked Employee</p>
                        <a href="{{ route('employees.show', $driver->employee) }}" class="text-primary-500 hover:underline">{{ $driver->employee->name }}</a>
                    </div>
                    @endif
                </div>
            </div>

            <!-- Quick Stats -->
            <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">
                    <i class="fas fa-chart-bar mr-2 text-purple-500"></i> Stats
                </h3>
                <div class="space-y-3">
                    <div class="flex justify-between">
                        <span class="text-gray-500 dark:text-gray-400">Total Trips</span>
                        <span class="font-semibold text-gray-800 dark:text-white">{{ $driver->deliveryTrips->count() }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-500 dark:text-gray-400">Completed</span>
                        <span class="font-semibold text-green-600">{{ $driver->deliveryTrips->where('status', 'completed')->count() }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-500 dark:text-gray-400">Total KM</span>
                        <span class="font-semibold text-gray-800 dark:text-white">{{ number_format($driver->deliveryTrips->sum(fn($t) => ($t->end_odometer ?? 0) - ($t->start_odometer ?? 0))) }}</span>
                    </div>
                </div>
            </div>

            <!-- Notes -->
            @if($driver->notes)
            <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">
                    <i class="fas fa-sticky-note mr-2 text-yellow-500"></i> Notes
                </h3>
                <p class="text-gray-600 dark:text-gray-400">{{ $driver->notes }}</p>
            </div>
            @endif
        </div>
    </div>
</div>
@endsection
