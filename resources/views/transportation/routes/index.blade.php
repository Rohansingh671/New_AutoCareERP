@extends('layouts.app')

@section('title', 'Transport Routes')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-white">Transport Routes</h1>
            <p class="text-gray-500 dark:text-gray-400">Manage employee transport routes and stops</p>
        </div>
        <a href="{{ route('transport-routes.create') }}" class="inline-flex items-center px-4 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors">
            <i class="fas fa-plus mr-2"></i> Add Route
        </a>
    </div>

    <!-- Filters -->
    <div class="bg-white dark:bg-gray-800 rounded-xl p-4 shadow-sm border border-gray-100 dark:border-gray-700">
        <form action="{{ route('transport-routes.index') }}" method="GET" class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <div>
                <input type="text" name="search" value="{{ request('search') }}" 
                       placeholder="Search routes..." 
                       class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
            </div>
            <div>
                <select name="route_type" class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                    <option value="">All Types</option>
                    <option value="morning_pickup" {{ request('route_type') === 'morning_pickup' ? 'selected' : '' }}>Morning Pickup</option>
                    <option value="evening_drop" {{ request('route_type') === 'evening_drop' ? 'selected' : '' }}>Evening Drop</option>
                    <option value="both" {{ request('route_type') === 'both' ? 'selected' : '' }}>Both</option>
                </select>
            </div>
            <div>
                <select name="status" class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                    <option value="">All Status</option>
                    <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
                    <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Inactive</option>
                </select>
            </div>
            <div class="flex gap-2">
                <button type="submit" class="flex-1 px-4 py-2 bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300 rounded-lg hover:bg-gray-200 dark:hover:bg-gray-600 transition-colors">
                    <i class="fas fa-search mr-2"></i> Filter
                </button>
                <a href="{{ route('transport-routes.index') }}" class="px-4 py-2 text-gray-500 hover:text-gray-700 dark:text-gray-300">
                    <i class="fas fa-times"></i>
                </a>
            </div>
        </form>
    </div>

    <!-- Routes Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        @forelse($routes as $route)
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden">
            <div class="p-6">
                <div class="flex items-start justify-between mb-4">
                    <div>
                        <h3 class="text-lg font-semibold text-gray-800 dark:text-white">{{ $route->route_name }}</h3>
                        <p class="text-sm text-gray-500 dark:text-gray-400">{{ $route->route_code }}</p>
                    </div>
                    @if($route->is_active)
                    <span class="px-2 py-1 bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400 rounded text-xs">Active</span>
                    @else
                    <span class="px-2 py-1 bg-gray-100 dark:bg-gray-600 text-gray-700 dark:text-gray-300 rounded text-xs">Inactive</span>
                    @endif
                </div>

                <div class="space-y-3 mb-4">
                    <div class="flex items-center text-sm">
                        <i class="fas fa-map-marker-alt w-5 text-primary-500"></i>
                        <span class="text-gray-600 dark:text-gray-400">{{ $route->stops->count() }} stops</span>
                    </div>
                    <div class="flex items-center text-sm">
                        <i class="fas fa-users w-5 text-blue-500"></i>
                        <span class="text-gray-600 dark:text-gray-400">{{ $route->employeeAllocations->count() }} employees</span>
                    </div>
                    <div class="flex items-center text-sm">
                        <i class="fas fa-clock w-5 text-yellow-500"></i>
                        <span class="text-gray-600 dark:text-gray-400 capitalize">
                            @if($route->route_type === 'morning_pickup')
                            Morning Pickup
                            @elseif($route->route_type === 'evening_drop')
                            Evening Drop
                            @else
                            Both (Pickup & Drop)
                            @endif
                        </span>
                    </div>
                    @if($route->shift)
                    <div class="flex items-center text-sm">
                        <i class="fas fa-business-time w-5 text-purple-500"></i>
                        <span class="text-gray-600 dark:text-gray-400">{{ $route->shift->name }}</span>
                    </div>
                    @endif
                    @if($route->total_distance)
                    <div class="flex items-center text-sm">
                        <i class="fas fa-road w-5 text-green-500"></i>
                        <span class="text-gray-600 dark:text-gray-400">{{ $route->total_distance }} km</span>
                    </div>
                    @endif
                </div>

                @if($route->stops->count() > 0)
                <div class="border-t border-gray-100 dark:border-gray-700 pt-3 mb-4">
                    <p class="text-xs text-gray-500 dark:text-gray-400 mb-2">Route Stops:</p>
                    <div class="flex flex-wrap gap-1">
                        @foreach($route->stops->take(4) as $stop)
                        <span class="px-2 py-1 bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-400 rounded text-xs">{{ $stop->stop_name }}</span>
                        @endforeach
                        @if($route->stops->count() > 4)
                        <span class="px-2 py-1 text-gray-400 text-xs">+{{ $route->stops->count() - 4 }} more</span>
                        @endif
                    </div>
                </div>
                @endif
            </div>

            <div class="px-6 py-3 bg-gray-50 dark:bg-gray-700/50 flex justify-between">
                <a href="{{ route('transport-routes.show', $route) }}" class="text-primary-500 hover:text-primary-600 text-sm">
                    <i class="fas fa-eye mr-1"></i> View
                </a>
                <a href="{{ route('transport-routes.allocations', $route) }}" class="text-blue-500 hover:text-blue-600 text-sm">
                    <i class="fas fa-users mr-1"></i> Allocations
                </a>
                <a href="{{ route('transport-routes.edit', $route) }}" class="text-gray-500 hover:text-gray-600 text-sm">
                    <i class="fas fa-edit mr-1"></i> Edit
                </a>
            </div>
        </div>
        @empty
        <div class="col-span-full">
            <div class="bg-white dark:bg-gray-800 rounded-xl p-12 text-center shadow-sm border border-gray-100 dark:border-gray-700">
                <i class="fas fa-route text-4xl text-gray-300 dark:text-gray-600 mb-4"></i>
                <p class="text-gray-500 dark:text-gray-400">No transport routes found</p>
                <a href="{{ route('transport-routes.create') }}" class="text-primary-500 hover:underline mt-2 inline-block">Create your first route</a>
            </div>
        </div>
        @endforelse
    </div>

    @if($routes->hasPages())
    <div class="mt-6">
        {{ $routes->links() }}
    </div>
    @endif
</div>
@endsection
