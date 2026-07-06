@extends('layouts.app')

@section('title', 'Vehicle Expenses')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-white">Vehicle Expenses</h1>
            <p class="text-gray-500 dark:text-gray-400">Track fuel, maintenance, and other vehicle expenses</p>
        </div>
        <a href="{{ route('vehicle-expenses.create') }}" class="inline-flex items-center px-4 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors">
            <i class="fas fa-plus mr-2"></i> Add Expense
        </a>
    </div>

    <!-- Stats -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="bg-white dark:bg-gray-800 rounded-xl p-4 shadow-sm border border-gray-100 dark:border-gray-700">
            <div class="flex items-center">
                <div class="p-3 bg-green-100 dark:bg-green-900/30 rounded-lg">
                    <i class="fas fa-gas-pump text-green-500 text-xl"></i>
                </div>
                <div class="ml-4">
                    <p class="text-sm text-gray-500 dark:text-gray-400">Fuel</p>
                    <p class="text-xl font-bold text-gray-800 dark:text-white">₹{{ number_format($fuelTotal ?? 0, 0) }}</p>
                </div>
            </div>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl p-4 shadow-sm border border-gray-100 dark:border-gray-700">
            <div class="flex items-center">
                <div class="p-3 bg-yellow-100 dark:bg-yellow-900/30 rounded-lg">
                    <i class="fas fa-tools text-yellow-500 text-xl"></i>
                </div>
                <div class="ml-4">
                    <p class="text-sm text-gray-500 dark:text-gray-400">Maintenance</p>
                    <p class="text-xl font-bold text-gray-800 dark:text-white">₹{{ number_format($maintenanceTotal ?? 0, 0) }}</p>
                </div>
            </div>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl p-4 shadow-sm border border-gray-100 dark:border-gray-700">
            <div class="flex items-center">
                <div class="p-3 bg-blue-100 dark:bg-blue-900/30 rounded-lg">
                    <i class="fas fa-file-invoice text-blue-500 text-xl"></i>
                </div>
                <div class="ml-4">
                    <p class="text-sm text-gray-500 dark:text-gray-400">Insurance</p>
                    <p class="text-xl font-bold text-gray-800 dark:text-white">₹{{ number_format($insuranceTotal ?? 0, 0) }}</p>
                </div>
            </div>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl p-4 shadow-sm border border-gray-100 dark:border-gray-700">
            <div class="flex items-center">
                <div class="p-3 bg-purple-100 dark:bg-purple-900/30 rounded-lg">
                    <i class="fas fa-rupee-sign text-purple-500 text-xl"></i>
                </div>
                <div class="ml-4">
                    <p class="text-sm text-gray-500 dark:text-gray-400">Total</p>
                    <p class="text-xl font-bold text-gray-800 dark:text-white">₹{{ number_format($totalExpenses ?? 0, 0) }}</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters -->
    <div class="bg-white dark:bg-gray-800 rounded-xl p-4 shadow-sm border border-gray-100 dark:border-gray-700">
        <form action="{{ route('vehicle-expenses.index') }}" method="GET" class="grid grid-cols-1 md:grid-cols-6 gap-4">
            <div>
                <select name="vehicle_id" class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                    <option value="">All Vehicles</option>
                    @foreach($vehicles ?? [] as $vehicle)
                    <option value="{{ $vehicle->id }}" {{ request('vehicle_id') == $vehicle->id ? 'selected' : '' }}>{{ $vehicle->vehicle_number }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <select name="expense_type" class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                    <option value="">All Types</option>
                    <option value="fuel" {{ request('expense_type') === 'fuel' ? 'selected' : '' }}>Fuel</option>
                    <option value="maintenance" {{ request('expense_type') === 'maintenance' ? 'selected' : '' }}>Maintenance</option>
                    <option value="repair" {{ request('expense_type') === 'repair' ? 'selected' : '' }}>Repair</option>
                    <option value="insurance" {{ request('expense_type') === 'insurance' ? 'selected' : '' }}>Insurance</option>
                    <option value="tax" {{ request('expense_type') === 'tax' ? 'selected' : '' }}>Tax</option>
                    <option value="toll" {{ request('expense_type') === 'toll' ? 'selected' : '' }}>Toll</option>
                    <option value="parking" {{ request('expense_type') === 'parking' ? 'selected' : '' }}>Parking</option>
                    <option value="other" {{ request('expense_type') === 'other' ? 'selected' : '' }}>Other</option>
                </select>
            </div>
            <div>
                <x-date-input name="from_date" :value="request('from_date')" placeholder="From" />
            </div>
            <div>
                <x-date-input name="to_date" :value="request('to_date')" placeholder="To" />
            </div>
            <div class="flex gap-2">
                <button type="submit" class="flex-1 px-4 py-2 bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300 rounded-lg hover:bg-gray-200 dark:hover:bg-gray-600 transition-colors">
                    <i class="fas fa-search mr-2"></i> Filter
                </button>
                <a href="{{ route('vehicle-expenses.index') }}" class="px-4 py-2 text-gray-500 hover:text-gray-700 dark:text-gray-300">
                    <i class="fas fa-times"></i>
                </a>
            </div>
            <div>
                <a href="{{ route('vehicle-expenses.index', array_merge(request()->query(), ['export' => 'csv'])) }}" 
                   class="inline-flex items-center px-4 py-2 bg-green-500 text-white rounded-lg hover:bg-green-600 transition-colors">
                    <i class="fas fa-download mr-2"></i> Export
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
                        <th class="px-6 py-4 font-medium dark:text-white">Date</th>
                        <th class="px-6 py-4 font-medium dark:text-white">Vehicle</th>
                        <th class="px-6 py-4 font-medium dark:text-white">Type</th>
                        <th class="px-6 py-4 font-medium dark:text-white">Description</th>
                        <th class="px-6 py-4 font-medium dark:text-white">Amount</th>
                        <th class="px-6 py-4 font-medium dark:text-white">Odometer</th>
                        <th class="px-6 py-4 font-medium dark:text-white">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    @forelse($expenses as $expense)
                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                        <td class="px-6 py-4 text-gray-600 dark:text-gray-400">
                            {{ display_date($expense->expense_date) }}
                        </td>
                        <td class="px-6 py-4">
                            <p class="font-medium text-gray-800 dark:text-white">{{ $expense->vehicle->vehicle_number ?? '-' }}</p>
                        </td>
                        <td class="px-6 py-4">
                            @if($expense->expense_type === 'fuel')
                            <span class="px-2 py-1 bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400 rounded text-xs">Fuel</span>
                            @elseif($expense->expense_type === 'maintenance')
                            <span class="px-2 py-1 bg-yellow-100 dark:bg-yellow-900/30 text-yellow-700 dark:text-yellow-400 rounded text-xs">Maintenance</span>
                            @elseif($expense->expense_type === 'repair')
                            <span class="px-2 py-1 bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-400 rounded text-xs">Repair</span>
                            @elseif($expense->expense_type === 'insurance')
                            <span class="px-2 py-1 bg-blue-100 dark:bg-blue-900/30 text-blue-700 dark:text-blue-400 rounded text-xs">Insurance</span>
                            @elseif($expense->expense_type === 'toll')
                            <span class="px-2 py-1 bg-purple-100 dark:bg-purple-900/30 text-purple-700 dark:text-purple-400 rounded text-xs">Toll</span>
                            @else
                            <span class="px-2 py-1 bg-gray-100 dark:bg-gray-600 text-gray-700 dark:text-gray-300 rounded text-xs capitalize">{{ $expense->expense_type }}</span>
                            @endif
                        </td>
                        <td class="px-6 py-4 text-gray-600 dark:text-gray-400">
                            {{ Str::limit($expense->description, 40) }}
                            @if($expense->expense_type === 'fuel' && $expense->fuel_quantity)
                            <p class="text-xs text-gray-400">{{ $expense->fuel_quantity }} L @ ₹{{ $expense->fuel_rate }}/L</p>
                            @endif
                        </td>
                        <td class="px-6 py-4 font-semibold text-gray-800 dark:text-white">
                            ₹{{ number_format($expense->amount, 2) }}
                        </td>
                        <td class="px-6 py-4 text-gray-600 dark:text-gray-400">
                            {{ $expense->odometer_reading ? number_format($expense->odometer_reading) . ' km' : '-' }}
                        </td>
                        <td class="px-6 py-4">
                            <div class="flex items-center space-x-2">
                                <a href="{{ route('vehicle-expenses.show', $expense) }}" class="p-2 text-gray-500 hover:text-primary-500 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg" title="View">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <a href="{{ route('vehicle-expenses.edit', $expense) }}" class="p-2 text-gray-500 hover:text-blue-500 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg" title="Edit">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <form action="{{ route('vehicle-expenses.destroy', $expense) }}" method="POST" class="inline" onsubmit="return confirm('Delete this expense?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="p-2 text-gray-500 hover:text-red-500 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg" title="Delete">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="px-6 py-12 text-center text-gray-500 dark:text-gray-400">
                            <i class="fas fa-receipt text-4xl mb-4 block"></i>
                            <p>No expenses found</p>
                            <a href="{{ route('vehicle-expenses.create') }}" class="text-primary-500 hover:underline mt-2 inline-block">Add your first expense</a>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($expenses->hasPages())
        <div class="px-6 py-4 border-t border-gray-100 dark:border-gray-700">
            {{ $expenses->links() }}
        </div>
        @endif
    </div>
</div>
@endsection
