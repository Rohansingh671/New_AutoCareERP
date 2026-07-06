@extends('layouts.app')

@section('title', isset($expense) ? 'Edit Expense' : 'Add Vehicle Expense')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-white">{{ isset($expense) ? 'Edit Expense' : 'Add Vehicle Expense' }}</h1>
            <p class="text-gray-500 dark:text-gray-400">{{ isset($expense) ? 'Update expense details' : 'Record a new vehicle expense' }}</p>
        </div>
        <a href="{{ route('vehicle-expenses.index') }}" class="px-4 py-2 text-gray-600 hover:text-gray-800 dark:text-white">
            <i class="fas fa-arrow-left mr-2"></i> Back to Expenses
        </a>
    </div>

    <form action="{{ isset($expense) ? route('vehicle-expenses.update', $expense) : route('vehicle-expenses.store') }}" method="POST">
        @csrf
        @if(isset($expense))
        @method('PUT')
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div class="lg:col-span-2 space-y-6">
                <!-- Basic Information -->
                <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                    <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">
                        <i class="fas fa-receipt mr-2 text-primary-500"></i> Expense Details
                    </h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Vehicle *</label>
                            <select name="vehicle_id" required class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                                <option value="">Select Vehicle</option>
                                @foreach($vehicles ?? [] as $vehicle)
                                <option value="{{ $vehicle->id }}" {{ old('vehicle_id', $expense->vehicle_id ?? request('vehicle_id')) == $vehicle->id ? 'selected' : '' }}>
                                    {{ $vehicle->vehicle_number }} - {{ $vehicle->vehicle_name ?? $vehicle->make . ' ' . $vehicle->model }}
                                </option>
                                @endforeach
                            </select>
                            @error('vehicle_id') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Expense Date *</label>
                            <x-date-input name="expense_date" :value="old('expense_date', isset($expense) ? $expense->expense_date->toDateString() : date('Y-m-d'))" required />
                            @error('expense_date') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Expense Type *</label>
                            <select name="expense_type" id="expense_type" required onchange="toggleFuelFields()" class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                                <option value="">Select Type</option>
                                <option value="fuel" {{ old('expense_type', $expense->expense_type ?? '') == 'fuel' ? 'selected' : '' }}>Fuel</option>
                                <option value="maintenance" {{ old('expense_type', $expense->expense_type ?? '') == 'maintenance' ? 'selected' : '' }}>Maintenance</option>
                                <option value="repair" {{ old('expense_type', $expense->expense_type ?? '') == 'repair' ? 'selected' : '' }}>Repair</option>
                                <option value="insurance" {{ old('expense_type', $expense->expense_type ?? '') == 'insurance' ? 'selected' : '' }}>Insurance</option>
                                <option value="tax" {{ old('expense_type', $expense->expense_type ?? '') == 'tax' ? 'selected' : '' }}>Tax</option>
                                <option value="toll" {{ old('expense_type', $expense->expense_type ?? '') == 'toll' ? 'selected' : '' }}>Toll</option>
                                <option value="parking" {{ old('expense_type', $expense->expense_type ?? '') == 'parking' ? 'selected' : '' }}>Parking</option>
                                <option value="fine" {{ old('expense_type', $expense->expense_type ?? '') == 'fine' ? 'selected' : '' }}>Fine/Challan</option>
                                <option value="permit" {{ old('expense_type', $expense->expense_type ?? '') == 'permit' ? 'selected' : '' }}>Permit</option>
                                <option value="fitness" {{ old('expense_type', $expense->expense_type ?? '') == 'fitness' ? 'selected' : '' }}>Fitness</option>
                                <option value="other" {{ old('expense_type', $expense->expense_type ?? '') == 'other' ? 'selected' : '' }}>Other</option>
                            </select>
                            @error('expense_type') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Amount *</label>
                            <input type="number" name="amount" value="{{ old('amount', $expense->amount ?? '') }}" required min="0" step="0.01"
                                   class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                                   placeholder="₹ 0.00">
                            @error('amount') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Odometer Reading</label>
                            <input type="number" name="odometer_reading" value="{{ old('odometer_reading', $expense->odometer_reading ?? '') }}" min="0"
                                   class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                                   placeholder="Current km reading">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Reference/Bill Number</label>
                            <input type="text" name="reference_number" value="{{ old('reference_number', $expense->reference_number ?? '') }}"
                                   class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                                   placeholder="Bill or receipt number">
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Description</label>
                            <textarea name="description" rows="2"
                                      class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                                      placeholder="Expense details...">{{ old('description', $expense->description ?? '') }}</textarea>
                        </div>
                    </div>
                </div>

                <!-- Fuel Details (shown only for fuel type) -->
                <div id="fuel-fields" class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700" style="display: none;">
                    <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">
                        <i class="fas fa-gas-pump mr-2 text-green-500"></i> Fuel Details
                    </h3>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Fuel Quantity (Liters)</label>
                            <input type="number" name="fuel_quantity" value="{{ old('fuel_quantity', $expense->fuel_quantity ?? '') }}" min="0" step="0.01"
                                   class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                                   placeholder="Liters">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Rate per Liter</label>
                            <input type="number" name="fuel_rate" value="{{ old('fuel_rate', $expense->fuel_rate ?? '') }}" min="0" step="0.01"
                                   class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                                   placeholder="₹/L">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Fuel Station</label>
                            <input type="text" name="fuel_station" value="{{ old('fuel_station', $expense->fuel_station ?? '') }}"
                                   class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                                   placeholder="Station name">
                        </div>
                    </div>
                </div>

                <!-- Vendor Details -->
                <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                    <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">
                        <i class="fas fa-store mr-2 text-blue-500"></i> Vendor Details
                    </h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Vendor Name</label>
                            <input type="text" name="vendor_name" value="{{ old('vendor_name', $expense->vendor_name ?? '') }}"
                                   class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                                   placeholder="Service provider name">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Payment Mode</label>
                            <select name="payment_mode" class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                                <option value="">Select Payment Mode</option>
                                <option value="cash" {{ old('payment_mode', $expense->payment_mode ?? '') == 'cash' ? 'selected' : '' }}>Cash</option>
                                <option value="card" {{ old('payment_mode', $expense->payment_mode ?? '') == 'card' ? 'selected' : '' }}>Card</option>
                                <option value="upi" {{ old('payment_mode', $expense->payment_mode ?? '') == 'upi' ? 'selected' : '' }}>UPI</option>
                                <option value="bank_transfer" {{ old('payment_mode', $expense->payment_mode ?? '') == 'bank_transfer' ? 'selected' : '' }}>Bank Transfer</option>
                                <option value="company_account" {{ old('payment_mode', $expense->payment_mode ?? '') == 'company_account' ? 'selected' : '' }}>Company Account</option>
                            </select>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Sidebar -->
            <div class="space-y-6">
                <!-- Branch & Driver -->
                <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                    <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">
                        <i class="fas fa-cog mr-2 text-gray-500"></i> Additional Info
                    </h3>
                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Branch</label>
                            <select name="branch_id" class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                                @foreach($branches ?? [] as $branch)
                                <option value="{{ $branch->id }}" {{ old('branch_id', $expense->branch_id ?? auth()->user()->branch_id) == $branch->id ? 'selected' : '' }}>{{ $branch->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Recorded By Driver</label>
                            <select name="driver_id" class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                                <option value="">Select Driver (Optional)</option>
                                @foreach($drivers ?? [] as $driver)
                                <option value="{{ $driver->id }}" {{ old('driver_id', $expense->driver_id ?? '') == $driver->id ? 'selected' : '' }}>{{ $driver->display_name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="flex items-center">
                                <input type="checkbox" name="create_accounting_entry" value="1" {{ old('create_accounting_entry', true) ? 'checked' : '' }}
                                       class="w-4 h-4 text-primary-500 border-gray-300 rounded focus:ring-primary-500">
                                <span class="ml-2 text-gray-700 dark:text-gray-300">Create Accounting Entry</span>
                            </label>
                            <p class="text-xs text-gray-500 mt-1">Auto-create expense entry in accounting</p>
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
                              placeholder="Any additional notes...">{{ old('notes', $expense->notes ?? '') }}</textarea>
                </div>

                <!-- Submit -->
                <div class="flex gap-4">
                    <button type="submit" class="flex-1 px-6 py-3 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors font-medium">
                        <i class="fas fa-save mr-2"></i> {{ isset($expense) ? 'Update Expense' : 'Save Expense' }}
                    </button>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
function toggleFuelFields() {
    const expenseType = document.getElementById('expense_type').value;
    const fuelFields = document.getElementById('fuel-fields');
    
    if (expenseType === 'fuel') {
        fuelFields.style.display = 'block';
    } else {
        fuelFields.style.display = 'none';
    }
}

// Run on page load
document.addEventListener('DOMContentLoaded', toggleFuelFields);
</script>
@endsection
