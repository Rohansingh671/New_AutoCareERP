@extends('layouts.app')

@section('title', 'Route Details')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-white">{{ $route->route_name }}</h1>
            <p class="text-gray-500 dark:text-gray-400">{{ $route->route_code }}</p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('transport-routes.allocations', $route) }}" class="inline-flex items-center px-4 py-2 bg-blue-500 text-white rounded-lg hover:bg-blue-600 transition-colors">
                <i class="fas fa-users mr-2"></i> Allocations
            </a>
            <a href="{{ route('transport-routes.edit', $route) }}" class="inline-flex items-center px-4 py-2 bg-gray-200 dark:bg-gray-700 text-gray-700 dark:text-white rounded-lg hover:bg-gray-300 dark:hover:bg-gray-600 transition-colors">
                <i class="fas fa-edit mr-2"></i> Edit
            </a>
            <a href="{{ route('transport-routes.index') }}" class="inline-flex items-center px-4 py-2 bg-gray-200 dark:bg-gray-700 text-gray-700 dark:text-white rounded-lg hover:bg-gray-300 dark:hover:bg-gray-600 transition-colors">
                <i class="fas fa-arrow-left mr-2"></i> Back
            </a>
        </div>
    </div>

    <!-- Route Info Card -->
    <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
        <div class="flex flex-wrap items-center justify-between gap-6">
            <div class="flex items-center gap-4">
                <div class="p-4 bg-primary-100 dark:bg-primary-900/30 rounded-xl">
                    <i class="fas fa-route text-primary-500 text-2xl"></i>
                </div>
                <div>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Route Type</p>
                    <p class="font-semibold text-gray-800 dark:text-white capitalize">
                        @if($route->route_type === 'morning_pickup')
                        Morning Pickup
                        @elseif($route->route_type === 'evening_drop')
                        Evening Drop
                        @else
                        Both (Pickup & Drop)
                        @endif
                    </p>
                </div>
            </div>
            <div>
                <p class="text-sm text-gray-500 dark:text-gray-400">Status</p>
                @if($route->is_active)
                <span class="px-3 py-1 bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400 rounded-full text-sm">Active</span>
                @else
                <span class="px-3 py-1 bg-gray-100 dark:bg-gray-600 text-gray-700 dark:text-gray-300 rounded-full text-sm">Inactive</span>
                @endif
            </div>
            <div>
                <p class="text-sm text-gray-500 dark:text-gray-400">Total Stops</p>
                <p class="font-semibold text-gray-800 dark:text-white">{{ $route->stops->count() }}</p>
            </div>
            <div>
                <p class="text-sm text-gray-500 dark:text-gray-400">Employees</p>
                <p class="font-semibold text-gray-800 dark:text-white">{{ $route->employeeAllocations->count() }}</p>
            </div>
            <div>
                <p class="text-sm text-gray-500 dark:text-gray-400">Distance</p>
                <p class="font-semibold text-gray-800 dark:text-white">{{ $route->total_distance_km ? $route->total_distance_km . ' km' : '-' }}</p>
            </div>
            <div>
                <p class="text-sm text-gray-500 dark:text-gray-400">Estimated Time</p>
                <p class="font-semibold text-gray-800 dark:text-white">{{ $route->estimated_duration_minutes ? $route->estimated_duration_minutes . ' mins' : '-' }}</p>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 space-y-6">
            <!-- Route Stops -->
            <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">
                    <i class="fas fa-map-marker-alt mr-2 text-red-500"></i> Route Stops
                </h3>
                @if($route->stops->count() > 0)
                <div class="relative">
                    <!-- Timeline line -->
                    <div class="absolute left-4 top-8 bottom-8 w-0.5 bg-gray-200 dark:bg-gray-700"></div>
                    
                    <div class="space-y-4">
                        @foreach($route->stops->sortBy('stop_order') as $stop)
                        <div class="relative flex items-start gap-4 pl-2">
                            <div class="relative z-10 w-6 h-6 flex items-center justify-center bg-primary-500 text-white rounded-full text-xs font-medium">
                                {{ $stop->stop_order }}
                            </div>
                            <div class="flex-1 bg-gray-50 dark:bg-gray-700 rounded-lg p-4">
                                <div class="flex items-center justify-between">
                                    <h4 class="font-medium text-gray-800 dark:text-white">{{ $stop->stop_name }}</h4>
                                    <div class="flex gap-3 text-sm">
                                        @if($stop->pickup_time)
                                        <span class="text-green-600 dark:text-green-400">
                                            <i class="fas fa-arrow-up mr-1"></i>{{ \Carbon\Carbon::parse($stop->pickup_time)->format('h:i A') }}
                                        </span>
                                        @endif
                                        @if($stop->drop_time)
                                        <span class="text-blue-600 dark:text-blue-400">
                                            <i class="fas fa-arrow-down mr-1"></i>{{ \Carbon\Carbon::parse($stop->drop_time)->format('h:i A') }}
                                        </span>
                                        @endif
                                    </div>
                                </div>
                                @if($stop->address)
                                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">{{ $stop->address }}</p>
                                @endif
                                @php
                                    $stopEmployees = $route->employeeAllocations->filter(fn($a) => $a->stop_id === $stop->id);
                                @endphp
                                @if($stopEmployees->count() > 0)
                                <div class="mt-2 flex flex-wrap gap-1">
                                    @foreach($stopEmployees->take(5) as $allocation)
                                    <span class="px-2 py-1 bg-blue-100 dark:bg-blue-900/30 text-blue-700 dark:text-blue-400 rounded text-xs">
                                        {{ $allocation->employee->name ?? 'Unknown' }}
                                    </span>
                                    @endforeach
                                    @if($stopEmployees->count() > 5)
                                    <span class="px-2 py-1 text-gray-500 text-xs">+{{ $stopEmployees->count() - 5 }} more</span>
                                    @endif
                                </div>
                                @endif
                            </div>
                        </div>
                        @endforeach
                    </div>
                </div>
                @else
                <div class="text-center py-8 text-gray-500 dark:text-gray-400">
                    <i class="fas fa-map-marker-alt text-4xl mb-3"></i>
                    <p>No stops added yet</p>
                    <a href="{{ route('transport-routes.edit', $route) }}" class="text-primary-500 hover:underline mt-2 inline-block">Add stops</a>
                </div>
                @endif
            </div>

            <!-- Employee Allocations -->
            <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-semibold text-gray-800 dark:text-white">
                        <i class="fas fa-users mr-2 text-blue-500"></i> Employee Allocations
                    </h3>
                    <a href="{{ route('transport-routes.allocations', $route) }}" class="text-primary-500 hover:underline text-sm">Manage</a>
                </div>
                @if($route->employeeAllocations->count() > 0)
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-gray-50 dark:bg-gray-700">
                            <tr class="text-left text-sm text-gray-500 dark:text-gray-400">
                                <th class="px-4 py-3 font-medium">Employee</th>
                                <th class="px-4 py-3 font-medium">Stop</th>
                                <th class="px-4 py-3 font-medium">Type</th>
                                <th class="px-4 py-3 font-medium">Period</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                            @foreach($route->employeeAllocations->take(10) as $allocation)
                            <tr>
                                <td class="px-4 py-3 text-gray-800 dark:text-white">{{ $allocation->employee->name ?? '-' }}</td>
                                <td class="px-4 py-3 text-gray-600 dark:text-gray-400">{{ $allocation->stop->stop_name ?? '-' }}</td>
                                <td class="px-4 py-3">
                                    @if($allocation->allocation_type === 'pickup')
                                    <span class="px-2 py-1 bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400 rounded text-xs">Pickup</span>
                                    @elseif($allocation->allocation_type === 'drop')
                                    <span class="px-2 py-1 bg-blue-100 dark:bg-blue-900/30 text-blue-700 dark:text-blue-400 rounded text-xs">Drop</span>
                                    @else
                                    <span class="px-2 py-1 bg-purple-100 dark:bg-purple-900/30 text-purple-700 dark:text-purple-400 rounded text-xs">Both</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-sm text-gray-500 dark:text-gray-400">
                                    {{ $allocation->effective_from ? $allocation->effective_from->format('M d') : 'Ongoing' }}
                                    @if($allocation->effective_to)
                                    - {{ $allocation->effective_to->format('M d') }}
                                    @endif
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if($route->employeeAllocations->count() > 10)
                <p class="text-center text-gray-500 text-sm mt-3">Showing 10 of {{ $route->employeeAllocations->count() }} allocations</p>
                @endif
                @else
                <div class="text-center py-8 text-gray-500 dark:text-gray-400">
                    <i class="fas fa-users text-4xl mb-3"></i>
                    <p>No employees allocated yet</p>
                    <a href="{{ route('transport-routes.allocations', $route) }}" class="text-primary-500 hover:underline mt-2 inline-block">Add allocations</a>
                </div>
                @endif
            </div>
        </div>

        <!-- Sidebar -->
        <div class="space-y-6">
            <!-- Default Assignment -->
            <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">
                    <i class="fas fa-bus mr-2 text-purple-500"></i> Default Assignment
                </h3>
                <div class="space-y-4">
                    <div>
                        <p class="text-sm text-gray-500 dark:text-gray-400">Vehicle</p>
                        @if($route->defaultVehicle)
                        <a href="{{ route('vehicles.show', $route->defaultVehicle) }}" class="font-medium text-primary-500 hover:underline">
                            {{ $route->defaultVehicle->vehicle_number }}
                        </a>
                        @else
                        <p class="text-gray-600 dark:text-gray-400">Not assigned</p>
                        @endif
                    </div>
                    <div>
                        <p class="text-sm text-gray-500 dark:text-gray-400">Driver</p>
                        @if($route->defaultDriver)
                        <a href="{{ route('drivers.show', $route->defaultDriver) }}" class="font-medium text-primary-500 hover:underline">
                            {{ $route->defaultDriver->display_name }}
                        </a>
                        @else
                        <p class="text-gray-600 dark:text-gray-400">Not assigned</p>
                        @endif
                    </div>
                    <div>
                        <p class="text-sm text-gray-500 dark:text-gray-400">Conductor</p>
                        @if($route->defaultConductor)
                        <a href="{{ route('drivers.show', $route->defaultConductor) }}" class="font-medium text-primary-500 hover:underline">
                            {{ $route->defaultConductor->display_name }}
                        </a>
                        @else
                        <p class="text-gray-600 dark:text-gray-400">Not assigned</p>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Shift & Schedule -->
            <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">
                    <i class="fas fa-clock mr-2 text-yellow-500"></i> Schedule
                </h3>
                <div class="space-y-3">
                    <div>
                        <p class="text-sm text-gray-500 dark:text-gray-400">Shift</p>
                        <p class="font-medium text-gray-800 dark:text-white">{{ $route->shift->name ?? 'All Shifts' }}</p>
                    </div>
                    <div>
                        <p class="text-sm text-gray-500 dark:text-gray-400">Start Location</p>
                        <p class="font-medium text-gray-800 dark:text-white">{{ $route->start_location ?? '-' }}</p>
                    </div>
                    <div>
                        <p class="text-sm text-gray-500 dark:text-gray-400">End Location</p>
                        <p class="font-medium text-gray-800 dark:text-white">{{ $route->end_location ?? '-' }}</p>
                    </div>
                </div>
            </div>

            <!-- Description -->
            @if($route->description)
            <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">
                    <i class="fas fa-info-circle mr-2 text-blue-500"></i> Description
                </h3>
                <p class="text-gray-600 dark:text-gray-400">{{ $route->description }}</p>
            </div>
            @endif
        </div>
    </div>
</div>
@endsection