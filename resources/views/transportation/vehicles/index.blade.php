@extends('layouts.app')

@section('title', 'Vehicles')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-white">Vehicle Fleet</h1>
            <p class="text-gray-500 dark:text-gray-400">Manage your company vehicles</p>
        </div>
        <a href="{{ route('vehicles.create') }}" class="inline-flex items-center px-4 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors">
            <i class="fas fa-plus mr-2"></i> Add Vehicle
        </a>
    </div>

    <!-- Stats -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="bg-white dark:bg-gray-800 rounded-xl p-4 shadow-sm border border-gray-100 dark:border-gray-700">
            <div class="flex items-center">
                <div class="p-3 bg-blue-100 dark:bg-blue-900/30 rounded-lg">
                    <i class="fas fa-car text-blue-500 text-xl"></i>
                </div>
                <div class="ml-4">
                    <p class="text-sm text-gray-500 dark:text-gray-400">Total Vehicles</p>
                    <p class="text-2xl font-bold text-gray-800 dark:text-white">{{ $vehicles->total() }}</p>
                </div>
            </div>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl p-4 shadow-sm border border-gray-100 dark:border-gray-700">
            <div class="flex items-center">
                <div class="p-3 bg-green-100 dark:bg-green-900/30 rounded-lg">
                    <i class="fas fa-check-circle text-green-500 text-xl"></i>
                </div>
                <div class="ml-4">
                    <p class="text-sm text-gray-500 dark:text-gray-400">Active</p>
                    <p class="text-2xl font-bold text-gray-800 dark:text-white">{{ $activeCount ?? 0 }}</p>
                </div>
            </div>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl p-4 shadow-sm border border-gray-100 dark:border-gray-700">
            <div class="flex items-center">
                <div class="p-3 bg-yellow-100 dark:bg-yellow-900/30 rounded-lg">
                    <i class="fas fa-tools text-yellow-500 text-xl"></i>
                </div>
                <div class="ml-4">
                    <p class="text-sm text-gray-500 dark:text-gray-400">In Maintenance</p>
                    <p class="text-2xl font-bold text-gray-800 dark:text-white">{{ $maintenanceCount ?? 0 }}</p>
                </div>
            </div>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl p-4 shadow-sm border border-gray-100 dark:border-gray-700">
            <div class="flex items-center">
                <div class="p-3 bg-purple-100 dark:bg-purple-900/30 rounded-lg">
                    <i class="fas fa-bus text-purple-500 text-xl"></i>
                </div>
                <div class="ml-4">
                    <p class="text-sm text-gray-500 dark:text-gray-400">Employee Transport</p>
                    <p class="text-2xl font-bold text-gray-800 dark:text-white">{{ $employeeTransportCount ?? 0 }}</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters -->
    <div class="bg-white dark:bg-gray-800 rounded-xl p-4 shadow-sm border border-gray-100 dark:border-gray-700">
        <form action="{{ route('vehicles.index') }}" method="GET" class="grid grid-cols-1 md:grid-cols-5 gap-4">
            <div>
                <input type="text" name="search" value="{{ request('search') }}" 
                       placeholder="Search vehicles..." 
                       class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
            </div>
            <div>
                <select name="vehicle_type" class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                    <option value="">All Types</option>
                    <option value="bus" {{ request('vehicle_type') === 'bus' ? 'selected' : '' }}>Bus</option>
                    <option value="truck" {{ request('vehicle_type') === 'truck' ? 'selected' : '' }}>Truck</option>
                    <option value="van" {{ request('vehicle_type') === 'van' ? 'selected' : '' }}>Van</option>
                    <option value="car" {{ request('vehicle_type') === 'car' ? 'selected' : '' }}>Car</option>
                    <option value="motorcycle" {{ request('vehicle_type') === 'motorcycle' ? 'selected' : '' }}>Motorcycle</option>
                </select>
            </div>
            <div>
                <select name="vehicle_category" class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                    <option value="">All Categories</option>
                    <option value="employee_transport" {{ request('vehicle_category') === 'employee_transport' ? 'selected' : '' }}>Employee Transport</option>
                    <option value="goods_delivery" {{ request('vehicle_category') === 'goods_delivery' ? 'selected' : '' }}>Goods Delivery</option>
                    <option value="both" {{ request('vehicle_category') === 'both' ? 'selected' : '' }}>Both</option>
                </select>
            </div>
            <div>
                <select name="status" class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                    <option value="">All Status</option>
                    <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
                    <option value="maintenance" {{ request('status') === 'maintenance' ? 'selected' : '' }}>Maintenance</option>
                    <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Inactive</option>
                </select>
            </div>
            <div class="flex gap-2">
                <button type="submit" class="flex-1 px-4 py-2 bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300 rounded-lg hover:bg-gray-200 dark:hover:bg-gray-600 transition-colors">
                    <i class="fas fa-search mr-2"></i> Filter
                </button>
                <a href="{{ route('vehicles.index') }}" class="px-4 py-2 text-gray-500 hover:text-gray-700 dark:text-gray-300">
                    <i class="fas fa-times"></i>
                </a>
            </div>
        </form>
    </div>

    <!-- Table -->
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50 dark:bg-gray-700">
                    <tr class="text-left text-sm text-gray-500 dark:text-gray-400">
                        <th class="px-6 py-4 font-medium dark:text-white">Vehicle</th>
                        <th class="px-6 py-4 font-medium dark:text-white">Type</th>
                        <th class="px-6 py-4 font-medium dark:text-white">Category</th>
                        <th class="px-6 py-4 font-medium dark:text-white">Assigned Driver</th>
                        <th class="px-6 py-4 font-medium dark:text-white">Odometer</th>
                        <th class="px-6 py-4 font-medium dark:text-white">Status</th>
                        <th class="px-6 py-4 font-medium dark:text-white">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    @forelse($vehicles as $vehicle)
                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                        <td class="px-6 py-4">
                            <div>
                                <span class="font-medium text-primary-500">{{ $vehicle->vehicle_number }}</span>
                                @if($vehicle->vehicle_name)
                                <p class="text-sm text-gray-500 dark:text-gray-400">{{ $vehicle->vehicle_name }}</p>
                                @endif
                                @if($vehicle->make || $vehicle->model)
                                <p class="text-xs text-gray-400">{{ $vehicle->make }} {{ $vehicle->model }} {{ $vehicle->year }}</p>
                                @endif
                            </div>
                        </td>
                        <td class="px-6 py-4">
                            <span class="capitalize text-gray-600 dark:text-gray-400">
                                @if($vehicle->vehicle_type === 'bus')
                                <i class="fas fa-bus mr-1"></i>
                                @elseif($vehicle->vehicle_type === 'truck')
                                <i class="fas fa-truck mr-1"></i>
                                @elseif($vehicle->vehicle_type === 'van')
                                <i class="fas fa-shuttle-van mr-1"></i>
                                @elseif($vehicle->vehicle_type === 'car')
                                <i class="fas fa-car mr-1"></i>
                                @elseif($vehicle->vehicle_type === 'motorcycle')
                                <i class="fas fa-motorcycle mr-1"></i>
                                @endif
                                {{ $vehicle->vehicle_type }}
                            </span>
                        </td>
                        <td class="px-6 py-4">
                            @if($vehicle->vehicle_category === 'employee_transport')
                            <span class="px-2 py-1 bg-purple-100 dark:bg-purple-900/30 text-purple-700 dark:text-purple-400 rounded text-xs">Employee</span>
                            @elseif($vehicle->vehicle_category === 'goods_delivery')
                            <span class="px-2 py-1 bg-blue-100 dark:bg-blue-900/30 text-blue-700 dark:text-blue-400 rounded text-xs">Delivery</span>
                            @else
                            <span class="px-2 py-1 bg-gray-100 dark:bg-gray-600 text-gray-700 dark:text-gray-300 rounded text-xs">Both</span>
                            @endif
                        </td>
                        <td class="px-6 py-4 text-gray-600 dark:text-gray-400">
                            {{ $vehicle->assignedDriver?->display_name ?? '-' }}
                        </td>
                        <td class="px-6 py-4 text-gray-600 dark:text-gray-400">
                            {{ number_format($vehicle->current_odometer) }} km
                        </td>
                        <td class="px-6 py-4">
                            @if($vehicle->status === 'active')
                            <span class="px-3 py-1 bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400 rounded-full text-sm">Active</span>
                            @elseif($vehicle->status === 'maintenance')
                            <span class="px-3 py-1 bg-yellow-100 dark:bg-yellow-900/30 text-yellow-700 dark:text-yellow-400 rounded-full text-sm">Maintenance</span>
                            @elseif($vehicle->status === 'inactive')
                            <span class="px-3 py-1 bg-gray-100 dark:bg-gray-600 text-gray-700 dark:text-gray-300 rounded-full text-sm">Inactive</span>
                            @elseif($vehicle->status === 'sold')
                            <span class="px-3 py-1 bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-400 rounded-full text-sm">Sold</span>
                            @endif
                        </td>
                        <td class="px-6 py-4">
                            <div class="flex items-center space-x-2">
                                <a href="{{ route('vehicles.show', $vehicle) }}" class="p-2 text-gray-500 hover:text-primary-500 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg" title="View">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <a href="{{ route('vehicles.edit', $vehicle) }}" class="p-2 text-gray-500 hover:text-blue-500 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg" title="Edit">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <a href="{{ route('vehicle-expenses.create', ['vehicle_id' => $vehicle->id]) }}" class="p-2 text-gray-500 hover:text-green-500 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg" title="Add Expense">
                                    <i class="fas fa-gas-pump"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="px-6 py-12 text-center text-gray-500 dark:text-gray-400">
                            <i class="fas fa-car text-4xl mb-4 block"></i>
                            <p>No vehicles found</p>
                            <a href="{{ route('vehicles.create') }}" class="text-primary-500 hover:underline mt-2 inline-block">Add your first vehicle</a>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($vehicles->hasPages())
        <div class="px-6 py-4 border-t border-gray-100 dark:border-gray-700">
            {{ $vehicles->links() }}
        </div>
        @endif
    </div>
</div>
@endsection
