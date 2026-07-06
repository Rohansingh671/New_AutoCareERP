@extends('layouts.app')

@section('title', 'Expense Details')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-white">Expense Details</h1>
            <p class="text-gray-500 dark:text-gray-400">
                {{ ucfirst($expense->expense_type) }} expense - {{ display_date($expense->expense_date) }}
            </p>
        </div>
        <div class="flex items-center space-x-3">
            <a href="{{ route('vehicle-expenses.edit', $expense) }}" class="px-4 py-2 bg-blue-500 text-white rounded-lg hover:bg-blue-600 transition-colors">
                <i class="fas fa-edit mr-2"></i> Edit
            </a>
            <a href="{{ route('vehicle-expenses.index') }}" class="px-4 py-2 text-gray-600 hover:text-gray-800 dark:text-white border border-gray-300 dark:border-gray-600 rounded-lg">
                <i class="fas fa-arrow-left mr-2"></i> Back
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 space-y-6">
            <!-- Expense Details -->
            <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                <div class="flex items-center justify-between mb-6">
                    <h3 class="text-lg font-semibold text-gray-800 dark:text-white">
                        <i class="fas fa-receipt mr-2 text-primary-500"></i> Expense Information
                    </h3>
                    <div>
                        @if($expense->expense_type === 'fuel')
                        <span class="px-3 py-1 bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400 rounded-full text-sm font-medium">Fuel</span>
                        @elseif($expense->expense_type === 'maintenance')
                        <span class="px-3 py-1 bg-yellow-100 dark:bg-yellow-900/30 text-yellow-700 dark:text-yellow-400 rounded-full text-sm font-medium">Maintenance</span>
                        @elseif($expense->expense_type === 'repair')
                        <span class="px-3 py-1 bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-400 rounded-full text-sm font-medium">Repair</span>
                        @elseif($expense->expense_type === 'insurance')
                        <span class="px-3 py-1 bg-blue-100 dark:bg-blue-900/30 text-blue-700 dark:text-blue-400 rounded-full text-sm font-medium">Insurance</span>
                        @else
                        <span class="px-3 py-1 bg-gray-100 dark:bg-gray-600 text-gray-700 dark:text-gray-300 rounded-full text-sm font-medium capitalize">{{ $expense->expense_type }}</span>
                        @endif
                    </div>
                </div>

                <div class="grid grid-cols-2 md:grid-cols-3 gap-6">
                    <div>
                        <p class="text-sm text-gray-500 dark:text-gray-400">Expense Date</p>
                        <p class="font-semibold text-gray-800 dark:text-white">{{ display_date($expense->expense_date) }}</p>
                    </div>
                    <div>
                        <p class="text-sm text-gray-500 dark:text-gray-400">Amount</p>
                        <p class="text-2xl font-bold text-primary-500">₹{{ number_format($expense->amount, 2) }}</p>
                    </div>
                    <div>
                        <p class="text-sm text-gray-500 dark:text-gray-400">Reference No.</p>
                        <p class="font-semibold text-gray-800 dark:text-white">{{ $expense->reference_number ?? '-' }}</p>
                    </div>
                    <div>
                        <p class="text-sm text-gray-500 dark:text-gray-400">Odometer Reading</p>
                        <p class="font-semibold text-gray-800 dark:text-white">
                            {{ $expense->odometer_reading ? number_format($expense->odometer_reading) . ' km' : '-' }}
                        </p>
                    </div>
                    <div>
                        <p class="text-sm text-gray-500 dark:text-gray-400">Payment Mode</p>
                        <p class="font-semibold text-gray-800 dark:text-white capitalize">{{ str_replace('_', ' ', $expense->payment_mode ?? '-') }}</p>
                    </div>
                    <div>
                        <p class="text-sm text-gray-500 dark:text-gray-400">Vendor</p>
                        <p class="font-semibold text-gray-800 dark:text-white">{{ $expense->vendor_name ?? '-' }}</p>
                    </div>
                </div>

                @if($expense->description)
                <div class="mt-6 pt-6 border-t border-gray-100 dark:border-gray-700">
                    <p class="text-sm text-gray-500 dark:text-gray-400 mb-2">Description</p>
                    <p class="text-gray-800 dark:text-white">{{ $expense->description }}</p>
                </div>
                @endif
            </div>

            <!-- Fuel Details -->
            @if($expense->expense_type === 'fuel' && ($expense->fuel_quantity || $expense->fuel_rate))
            <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">
                    <i class="fas fa-gas-pump mr-2 text-green-500"></i> Fuel Details
                </h3>
                <div class="grid grid-cols-2 md:grid-cols-4 gap-6">
                    <div>
                        <p class="text-sm text-gray-500 dark:text-gray-400">Quantity</p>
                        <p class="font-semibold text-gray-800 dark:text-white">{{ $expense->fuel_quantity ?? '-' }} L</p>
                    </div>
                    <div>
                        <p class="text-sm text-gray-500 dark:text-gray-400">Rate</p>
                        <p class="font-semibold text-gray-800 dark:text-white">₹{{ number_format($expense->fuel_rate ?? 0, 2) }}/L</p>
                    </div>
                    <div>
                        <p class="text-sm text-gray-500 dark:text-gray-400">Fuel Station</p>
                        <p class="font-semibold text-gray-800 dark:text-white">{{ $expense->fuel_station ?? '-' }}</p>
                    </div>
                    <div>
                        <p class="text-sm text-gray-500 dark:text-gray-400">Mileage (Estimated)</p>
                        <p class="font-semibold text-gray-800 dark:text-white">
                            @if($expense->fuel_quantity && $expense->vehicle && $expense->vehicle->last_fuel_odometer)
                                {{ number_format(($expense->odometer_reading - $expense->vehicle->last_fuel_odometer) / $expense->fuel_quantity, 1) }} km/L
                            @else
                                -
                            @endif
                        </p>
                    </div>
                </div>
            </div>
            @endif

            <!-- Accounting Link -->
            @if($expense->expense_id)
            <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">
                    <i class="fas fa-link mr-2 text-purple-500"></i> Accounting Entry
                </h3>
                <div class="flex items-center justify-between p-4 bg-gray-50 dark:bg-gray-700/50 rounded-lg">
                    <div>
                        <p class="text-sm text-gray-500 dark:text-gray-400">Linked Expense Entry</p>
                        <p class="font-semibold text-gray-800 dark:text-white">
                            Expense #{{ $expense->accountingExpense->id ?? $expense->expense_id }}
                        </p>
                    </div>
                    @if($expense->accountingExpense)
                    <a href="{{ route('expenses.show', $expense->expense_id) }}" class="px-4 py-2 bg-purple-500 text-white rounded-lg hover:bg-purple-600 transition-colors text-sm">
                        View Entry <i class="fas fa-external-link-alt ml-2"></i>
                    </a>
                    @endif
                </div>
            </div>
            @endif

            @if($expense->notes)
            <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">
                    <i class="fas fa-sticky-note mr-2 text-yellow-500"></i> Notes
                </h3>
                <p class="text-gray-600 dark:text-gray-400">{{ $expense->notes }}</p>
            </div>
            @endif
        </div>

        <!-- Sidebar -->
        <div class="space-y-6">
            <!-- Vehicle Info -->
            <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">
                    <i class="fas fa-truck mr-2 text-blue-500"></i> Vehicle
                </h3>
                @if($expense->vehicle)
                <div class="flex items-center mb-4">
                    <div class="w-12 h-12 bg-blue-100 dark:bg-blue-900/30 rounded-lg flex items-center justify-center mr-4">
                        <i class="fas fa-{{ $expense->vehicle->vehicle_type === 'bus' ? 'bus' : ($expense->vehicle->vehicle_type === 'truck' ? 'truck' : 'car') }} text-blue-500 text-xl"></i>
                    </div>
                    <div>
                        <p class="font-bold text-gray-800 dark:text-white">{{ $expense->vehicle->vehicle_number }}</p>
                        <p class="text-sm text-gray-500 dark:text-gray-400">
                            {{ $expense->vehicle->make }} {{ $expense->vehicle->model }}
                        </p>
                    </div>
                </div>
                <a href="{{ route('vehicles.show', $expense->vehicle) }}" class="inline-flex items-center text-primary-500 hover:underline text-sm">
                    View Vehicle Details <i class="fas fa-arrow-right ml-2"></i>
                </a>
                @else
                <p class="text-gray-500">No vehicle assigned</p>
                @endif
            </div>

            <!-- Driver Info -->
            @if($expense->driver)
            <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">
                    <i class="fas fa-id-card mr-2 text-green-500"></i> Recorded By
                </h3>
                <div class="flex items-center">
                    <div class="w-12 h-12 bg-green-100 dark:bg-green-900/30 rounded-full flex items-center justify-center mr-4">
                        <i class="fas fa-user text-green-500 text-xl"></i>
                    </div>
                    <div>
                        <p class="font-bold text-gray-800 dark:text-white">{{ $expense->driver->display_name }}</p>
                        <p class="text-sm text-gray-500 dark:text-gray-400">Driver</p>
                    </div>
                </div>
            </div>
            @endif

            <!-- Meta Info -->
            <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">
                    <i class="fas fa-info-circle mr-2 text-gray-500"></i> Record Info
                </h3>
                <div class="space-y-3 text-sm">
                    <div class="flex justify-between">
                        <span class="text-gray-500 dark:text-gray-400">Branch</span>
                        <span class="text-gray-800 dark:text-white">{{ $expense->branch->name ?? '-' }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-500 dark:text-gray-400">Created</span>
                        <span class="text-gray-800 dark:text-white">{{ $expense->created_at->format('M d, Y H:i') }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-500 dark:text-gray-400">Updated</span>
                        <span class="text-gray-800 dark:text-white">{{ $expense->updated_at->format('M d, Y H:i') }}</span>
                    </div>
                </div>
            </div>

            <!-- Actions -->
            <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                <div class="space-y-3">
                    <a href="{{ route('vehicle-expenses.create', ['vehicle_id' => $expense->vehicle_id]) }}" class="flex items-center justify-center w-full px-4 py-3 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors">
                        <i class="fas fa-plus mr-2"></i> Add Another Expense
                    </a>
                    <form action="{{ route('vehicle-expenses.destroy', $expense) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete this expense?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="flex items-center justify-center w-full px-4 py-3 bg-red-50 dark:bg-red-900/20 text-red-600 dark:text-red-400 rounded-lg hover:bg-red-100 dark:hover:bg-red-900/30 transition-colors">
                            <i class="fas fa-trash mr-2"></i> Delete Expense
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
