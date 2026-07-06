@extends('layouts.app')

@section('title', 'Delivery Trip Details')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-white">{{ $trip->trip_number }}</h1>
            <p class="text-gray-500 dark:text-gray-400">
                {{ display_date($trip->trip_date) }} • {{ ucfirst($trip->trip_type) }} Trip
            </p>
        </div>
        <div class="flex items-center space-x-3">
            @if($trip->status === 'planned')
            <form action="{{ route('delivery-trips.start', $trip) }}" method="POST" class="inline">
                @csrf
                <button type="submit" class="px-4 py-2 bg-green-500 text-white rounded-lg hover:bg-green-600 transition-colors">
                    <i class="fas fa-play mr-2"></i> Start Trip
                </button>
            </form>
            @elseif($trip->status === 'in_progress')
            <form action="{{ route('delivery-trips.complete', $trip) }}" method="POST" class="inline">
                @csrf
                <button type="submit" class="px-4 py-2 bg-blue-500 text-white rounded-lg hover:bg-blue-600 transition-colors">
                    <i class="fas fa-check mr-2"></i> Complete Trip
                </button>
            </form>
            @endif
            
            @if(in_array($trip->status, ['planned', 'in_progress']))
            <a href="{{ route('delivery-trips.edit', $trip) }}" class="px-4 py-2 bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300 rounded-lg hover:bg-gray-200 dark:hover:bg-gray-600 transition-colors">
                <i class="fas fa-edit mr-2"></i> Edit
            </a>
            @endif
            
            <a href="{{ route('delivery-trips.index') }}" class="px-4 py-2 text-gray-600 hover:text-gray-800 dark:text-white border border-gray-300 dark:border-gray-600 rounded-lg">
                <i class="fas fa-arrow-left mr-2"></i> Back
            </a>
        </div>
    </div>

    <!-- Status Banner -->
    <div class="@if($trip->status === 'completed') bg-green-50 dark:bg-green-900/20 border-green-200 dark:border-green-800 
                @elseif($trip->status === 'in_progress') bg-blue-50 dark:bg-blue-900/20 border-blue-200 dark:border-blue-800
                @elseif($trip->status === 'cancelled') bg-red-50 dark:bg-red-900/20 border-red-200 dark:border-red-800
                @else bg-yellow-50 dark:bg-yellow-900/20 border-yellow-200 dark:border-yellow-800 @endif
                rounded-xl p-4 border">
        <div class="flex items-center justify-between">
            <div class="flex items-center">
                <div class="@if($trip->status === 'completed') text-green-500 
                            @elseif($trip->status === 'in_progress') text-blue-500
                            @elseif($trip->status === 'cancelled') text-red-500
                            @else text-yellow-500 @endif text-2xl mr-4">
                    @if($trip->status === 'completed')
                    <i class="fas fa-check-circle"></i>
                    @elseif($trip->status === 'in_progress')
                    <i class="fas fa-truck fa-flip-horizontal"></i>
                    @elseif($trip->status === 'cancelled')
                    <i class="fas fa-times-circle"></i>
                    @else
                    <i class="fas fa-clock"></i>
                    @endif
                </div>
                <div>
                    <p class="font-semibold @if($trip->status === 'completed') text-green-800 dark:text-green-300
                                            @elseif($trip->status === 'in_progress') text-blue-800 dark:text-blue-300
                                            @elseif($trip->status === 'cancelled') text-red-800 dark:text-red-300
                                            @else text-yellow-800 dark:text-yellow-300 @endif">
                        Status: {{ ucfirst(str_replace('_', ' ', $trip->status)) }}
                    </p>
                    <p class="text-sm @if($trip->status === 'completed') text-green-600 dark:text-green-400
                                      @elseif($trip->status === 'in_progress') text-blue-600 dark:text-blue-400
                                      @elseif($trip->status === 'cancelled') text-red-600 dark:text-red-400
                                      @else text-yellow-600 dark:text-yellow-400 @endif">
                        @if($trip->status === 'completed')
                            Completed at {{ $trip->end_time ? $trip->end_time->format('H:i') : '-' }}
                        @elseif($trip->status === 'in_progress')
                            Started at {{ $trip->start_time ? $trip->start_time->format('H:i') : '-' }}
                        @elseif($trip->status === 'cancelled')
                            Trip was cancelled
                        @else
                            Scheduled for {{ $trip->scheduled_start_time ?? 'today' }}
                        @endif
                    </p>
                </div>
            </div>
            <div class="text-right">
                <p class="text-sm text-gray-500 dark:text-gray-400">Items</p>
                <p class="text-2xl font-bold text-gray-800 dark:text-white">
                    {{ $trip->items->where('status', 'delivered')->count() }}/{{ $trip->items->count() }}
                </p>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 space-y-6">
            <!-- Trip Details -->
            <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">
                    <i class="fas fa-route mr-2 text-primary-500"></i> Trip Details
                </h3>
                <div class="grid grid-cols-2 md:grid-cols-4 gap-6">
                    <div>
                        <p class="text-sm text-gray-500 dark:text-gray-400">Trip Date</p>
                        <p class="font-semibold text-gray-800 dark:text-white">{{ display_date($trip->trip_date) }}</p>
                    </div>
                    <div>
                        <p class="text-sm text-gray-500 dark:text-gray-400">Trip Type</p>
                        <p class="font-semibold text-gray-800 dark:text-white capitalize">{{ $trip->trip_type }}</p>
                    </div>
                    <div>
                        <p class="text-sm text-gray-500 dark:text-gray-400">Start Time</p>
                        <p class="font-semibold text-gray-800 dark:text-white">
                            {{ $trip->start_time ? $trip->start_time->format('h:i A') : '-' }}
                        </p>
                    </div>
                    <div>
                        <p class="text-sm text-gray-500 dark:text-gray-400">End Time</p>
                        <p class="font-semibold text-gray-800 dark:text-white">
                            {{ $trip->end_time ? $trip->end_time->format('h:i A') : '-' }}
                        </p>
                    </div>
                </div>
                
                <div class="grid grid-cols-2 md:grid-cols-4 gap-6 mt-6 pt-6 border-t border-gray-100 dark:border-gray-700">
                    <div>
                        <p class="text-sm text-gray-500 dark:text-gray-400">Start Odometer</p>
                        <p class="font-semibold text-gray-800 dark:text-white">
                            {{ $trip->start_odometer ? number_format($trip->start_odometer) . ' km' : '-' }}
                        </p>
                    </div>
                    <div>
                        <p class="text-sm text-gray-500 dark:text-gray-400">End Odometer</p>
                        <p class="font-semibold text-gray-800 dark:text-white">
                            {{ $trip->end_odometer ? number_format($trip->end_odometer) . ' km' : '-' }}
                        </p>
                    </div>
                    <div>
                        <p class="text-sm text-gray-500 dark:text-gray-400">Distance Covered</p>
                        <p class="font-semibold text-gray-800 dark:text-white">
                            @if($trip->start_odometer && $trip->end_odometer)
                                {{ number_format($trip->end_odometer - $trip->start_odometer) }} km
                            @else
                                -
                            @endif
                        </p>
                    </div>
                    <div>
                        <p class="text-sm text-gray-500 dark:text-gray-400">Duration</p>
                        <p class="font-semibold text-gray-800 dark:text-white">
                            @if($trip->start_time && $trip->end_time)
                                {{ $trip->start_time->diffForHumans($trip->end_time, true) }}
                            @else
                                -
                            @endif
                        </p>
                    </div>
                </div>

                @if($trip->origin_address || $trip->destination_address)
                <div class="mt-6 pt-6 border-t border-gray-100 dark:border-gray-700">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        @if($trip->origin_address)
                        <div>
                            <p class="text-sm text-gray-500 dark:text-gray-400 mb-1">
                                <i class="fas fa-map-marker-alt text-green-500 mr-1"></i> Origin
                            </p>
                            <p class="text-gray-800 dark:text-white">{{ $trip->origin_address }}</p>
                        </div>
                        @endif
                        @if($trip->destination_address)
                        <div>
                            <p class="text-sm text-gray-500 dark:text-gray-400 mb-1">
                                <i class="fas fa-map-marker-alt text-red-500 mr-1"></i> Destination
                            </p>
                            <p class="text-gray-800 dark:text-white">{{ $trip->destination_address }}</p>
                        </div>
                        @endif
                    </div>
                </div>
                @endif
            </div>

            <!-- Delivery Items -->
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700">
                <div class="p-6 border-b border-gray-100 dark:border-gray-700">
                    <h3 class="text-lg font-semibold text-gray-800 dark:text-white">
                        <i class="fas fa-boxes mr-2 text-blue-500"></i> Delivery Items ({{ $trip->items->count() }})
                    </h3>
                </div>
                <div class="divide-y divide-gray-100 dark:divide-gray-700">
                    @forelse($trip->items as $item)
                    <div class="p-4 hover:bg-gray-50 dark:hover:bg-gray-700/50">
                        <div class="flex items-start justify-between">
                            <div class="flex-1">
                                <div class="flex items-center mb-2">
                                    <span class="px-2 py-1 text-xs rounded 
                                        @if($item->status === 'delivered') bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400
                                        @elseif($item->status === 'failed') bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-400
                                        @elseif($item->status === 'in_progress') bg-blue-100 dark:bg-blue-900/30 text-blue-700 dark:text-blue-400
                                        @else bg-gray-100 dark:bg-gray-600 text-gray-700 dark:text-gray-300 @endif">
                                        {{ ucfirst($item->status) }}
                                    </span>
                                    <span class="ml-2 text-sm text-gray-500 dark:text-gray-400">
                                        Stop #{{ $item->delivery_order }}
                                    </span>
                                </div>
                                <p class="font-semibold text-gray-800 dark:text-white">{{ $item->customer_name }}</p>
                                <p class="text-sm text-gray-500 dark:text-gray-400">{{ $item->delivery_address }}</p>
                                @if($item->bill)
                                <p class="text-sm text-primary-500 mt-1">
                                    <i class="fas fa-file-invoice mr-1"></i> Bill #{{ $item->bill->bill_number ?? $item->bill_id }}
                                </p>
                                @elseif($item->deliveryChallan)
                                <p class="text-sm text-blue-500 mt-1">
                                    <i class="fas fa-file-alt mr-1"></i> Challan #{{ $item->deliveryChallan->challan_number ?? $item->delivery_challan_id }}
                                </p>
                                @endif
                            </div>
                            <div class="text-right ml-4">
                                @if($item->delivery_time)
                                <p class="text-sm text-gray-800 dark:text-white font-medium">
                                    {{ $item->delivery_time->format('h:i A') }}
                                </p>
                                @endif
                                @if($item->recipient_name)
                                <p class="text-xs text-gray-500 dark:text-gray-400">
                                    Received by: {{ $item->recipient_name }}
                                </p>
                                @endif
                                
                                @if($trip->status === 'in_progress' && $item->status === 'pending')
                                <div class="mt-2 space-x-2">
                                    <form action="{{ route('delivery-trips.item-status', [$trip, $item]) }}" method="POST" class="inline">
                                        @csrf
                                        <input type="hidden" name="status" value="delivered">
                                        <button type="submit" class="px-3 py-1 bg-green-500 text-white text-xs rounded hover:bg-green-600">
                                            <i class="fas fa-check"></i> Delivered
                                        </button>
                                    </form>
                                    <form action="{{ route('delivery-trips.item-status', [$trip, $item]) }}" method="POST" class="inline">
                                        @csrf
                                        <input type="hidden" name="status" value="failed">
                                        <button type="submit" class="px-3 py-1 bg-red-500 text-white text-xs rounded hover:bg-red-600">
                                            <i class="fas fa-times"></i> Failed
                                        </button>
                                    </form>
                                </div>
                                @endif
                            </div>
                        </div>
                        @if($item->remarks)
                        <p class="mt-2 text-sm text-gray-500 dark:text-gray-400 italic">
                            <i class="fas fa-comment mr-1"></i> {{ $item->remarks }}
                        </p>
                        @endif
                    </div>
                    @empty
                    <div class="p-6 text-center text-gray-500">
                        <i class="fas fa-box-open text-4xl mb-2 block"></i>
                        <p>No delivery items added to this trip</p>
                    </div>
                    @endforelse
                </div>
            </div>

            @if($trip->notes)
            <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">
                    <i class="fas fa-sticky-note mr-2 text-yellow-500"></i> Notes
                </h3>
                <p class="text-gray-600 dark:text-gray-400">{{ $trip->notes }}</p>
            </div>
            @endif
        </div>

        <!-- Sidebar -->
        <div class="space-y-6">
            <!-- Vehicle -->
            <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">
                    <i class="fas fa-truck mr-2 text-blue-500"></i> Vehicle
                </h3>
                @if($trip->vehicle)
                <div class="flex items-center mb-4">
                    <div class="w-12 h-12 bg-blue-100 dark:bg-blue-900/30 rounded-lg flex items-center justify-center mr-4">
                        <i class="fas fa-{{ $trip->vehicle->vehicle_type === 'truck' ? 'truck' : 'car' }} text-blue-500 text-xl"></i>
                    </div>
                    <div>
                        <p class="font-bold text-gray-800 dark:text-white">{{ $trip->vehicle->vehicle_number }}</p>
                        <p class="text-sm text-gray-500 dark:text-gray-400">
                            {{ $trip->vehicle->make }} {{ $trip->vehicle->model }}
                        </p>
                    </div>
                </div>
                <a href="{{ route('vehicles.show', $trip->vehicle) }}" class="text-primary-500 hover:underline text-sm">
                    View Vehicle <i class="fas fa-arrow-right ml-1"></i>
                </a>
                @else
                <p class="text-gray-500">No vehicle assigned</p>
                @endif
            </div>

            <!-- Driver -->
            <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">
                    <i class="fas fa-id-card mr-2 text-green-500"></i> Driver
                </h3>
                @if($trip->driver)
                <div class="flex items-center mb-4">
                    <div class="w-12 h-12 bg-green-100 dark:bg-green-900/30 rounded-full flex items-center justify-center mr-4">
                        <i class="fas fa-user text-green-500 text-xl"></i>
                    </div>
                    <div>
                        <p class="font-bold text-gray-800 dark:text-white">{{ $trip->driver->display_name }}</p>
                        <p class="text-sm text-gray-500 dark:text-gray-400">
                            {{ $trip->driver->phone ?? 'No phone' }}
                        </p>
                    </div>
                </div>
                <a href="{{ route('drivers.show', $trip->driver) }}" class="text-primary-500 hover:underline text-sm">
                    View Driver <i class="fas fa-arrow-right ml-1"></i>
                </a>
                @else
                <p class="text-gray-500">No driver assigned</p>
                @endif
            </div>

            <!-- Meta Info -->
            <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">
                    <i class="fas fa-info-circle mr-2 text-gray-500"></i> Info
                </h3>
                <div class="space-y-3 text-sm">
                    <div class="flex justify-between">
                        <span class="text-gray-500 dark:text-gray-400">Branch</span>
                        <span class="text-gray-800 dark:text-white">{{ $trip->branch->name ?? '-' }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-500 dark:text-gray-400">Created By</span>
                        <span class="text-gray-800 dark:text-white">{{ $trip->creator->name ?? '-' }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-500 dark:text-gray-400">Created</span>
                        <span class="text-gray-800 dark:text-white">{{ display_date($trip->created_at) }}</span>
                    </div>
                </div>
            </div>

            <!-- Actions -->
            @if($trip->status !== 'cancelled')
            <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                <div class="space-y-3">
                    <a href="{{ route('delivery-trips.create') }}" class="flex items-center justify-center w-full px-4 py-3 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors">
                        <i class="fas fa-plus mr-2"></i> Create New Trip
                    </a>
                    @if($trip->status !== 'completed')
                    <form action="{{ route('delivery-trips.cancel', $trip) }}" method="POST" onsubmit="return confirm('Are you sure you want to cancel this trip?')">
                        @csrf
                        <button type="submit" class="flex items-center justify-center w-full px-4 py-3 bg-red-50 dark:bg-red-900/20 text-red-600 dark:text-red-400 rounded-lg hover:bg-red-100 dark:hover:bg-red-900/30 transition-colors">
                            <i class="fas fa-times mr-2"></i> Cancel Trip
                        </button>
                    </form>
                    @endif
                </div>
            </div>
            @endif
        </div>
    </div>
</div>
@endsection
