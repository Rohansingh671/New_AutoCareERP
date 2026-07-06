@extends('layouts.app')

@section('title', 'Create Work Order')

@section('content')
<div class="space-y-6" x-data="workOrderForm()">
    <!-- Header -->
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-white">Create Work Order</h1>
            <p class="text-gray-500 dark:text-gray-400">Start a new manufacturing work order</p>
        </div>
        <a href="{{ route('manufacturing.workorders.index') }}" class="inline-flex items-center px-4 py-2 bg-gray-200 dark:bg-gray-600 text-gray-700 dark:text-gray-200 rounded-lg hover:bg-gray-300 dark:hover:bg-gray-500 transition-colors">
            <i class="fas fa-arrow-left mr-2"></i> Back
        </a>
    </div>

    @if($errors->any())
    <div class="bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 text-red-700 dark:text-red-400 px-4 py-3 rounded-lg">
        <ul class="list-disc list-inside text-sm">
            @foreach($errors->all() as $error)
            <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
    @endif

    <form action="{{ route('manufacturing.workorders.store') }}" method="POST">
        @csrf

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Work Order Details -->
            <div class="lg:col-span-2">
                <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6">
                    <h2 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">Work Order Details</h2>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="md:col-span-2">
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Bill of Material <span class="text-red-500">*</span></label>
                            <select name="bom_id" x-model="selectedBomId" @change="onBomChange()" required
                                class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500">
                                <option value="">Select BOM</option>
                                @foreach($boms as $bom)
                                <option value="{{ $bom->id }}" {{ old('bom_id') == $bom->id ? 'selected' : '' }}>
                                    {{ $bom->name }} — {{ $bom->product->name ?? '' }}
                                </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Quantity <span class="text-red-500">*</span></label>
                            <input type="number" name="quantity" x-model="quantity" @input="onBomChange()" value="{{ old('quantity', 1) }}" min="1" required
                                class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Start Date <span class="text-red-500">*</span></label>
                            <x-date-input name="start_date" :value="old('start_date', date('Y-m-d'))" required />
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Expected Completion <span class="text-red-500">*</span></label>
                            <x-date-input name="expected_completion_date" :value="old('expected_completion_date')" required />
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Notes</label>
                            <textarea name="notes" rows="3"
                                class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500"
                                placeholder="Optional notes...">{{ old('notes') }}</textarea>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Required Materials Preview -->
            <div class="lg:col-span-1">
                <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6 sticky top-6">
                    <h2 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">
                        <i class="fas fa-boxes mr-2 text-primary-500"></i> Required Materials
                    </h2>
                    <div x-show="!selectedBomId" class="text-center py-8 text-gray-400 dark:text-gray-500">
                        <i class="fas fa-arrow-left text-2xl mb-2"></i>
                        <p class="text-sm">Select a BOM to see required materials</p>
                    </div>
                    <div x-show="selectedBomId && materials.length > 0">
                        <template x-for="mat in materials" :key="mat.name">
                            <div class="flex items-center justify-between py-2 border-b border-gray-100 dark:border-gray-700 last:border-0">
                                <div>
                                    <div class="text-sm font-medium text-gray-800 dark:text-white" x-text="mat.name"></div>
                                    <div class="text-xs text-gray-500 dark:text-gray-400">
                                        <span x-text="mat.qty_per_unit"></span> <span x-text="mat.unit"></span>/unit
                                        <span x-show="mat.wastage > 0" class="text-yellow-600 dark:text-yellow-400">(+<span x-text="mat.wastage"></span>% waste)</span>
                                    </div>
                                </div>
                                <div class="text-right">
                                    <div class="text-sm font-bold text-gray-800 dark:text-white" x-text="mat.total_needed"></div>
                                    <div class="text-xs" :class="mat.available >= mat.total_needed ? 'text-green-600 dark:text-green-400' : 'text-red-600 dark:text-red-400'">
                                        Stock: <span x-text="mat.available"></span>
                                    </div>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>
            </div>
        </div>

        <!-- Submit -->
        <div class="flex justify-end gap-3 mt-6">
            <a href="{{ route('manufacturing.workorders.index') }}" class="px-6 py-2 bg-gray-200 dark:bg-gray-600 text-gray-700 dark:text-gray-200 rounded-lg hover:bg-gray-300 dark:hover:bg-gray-500 transition-colors">
                Cancel
            </a>
            <button type="submit" class="px-6 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors">
                <i class="fas fa-save mr-2"></i> Create Work Order
            </button>
        </div>
    </form>
</div>

@php
$bomData = $boms->mapWithKeys(fn($bom) => [$bom->id => $bom->items->map(fn($item) => [
    'name' => $item->rawMaterial->name ?? 'Unknown',
    'qty_per_unit' => $item->quantity,
    'unit' => $item->unit,
    'wastage' => $item->wastage_percent ?? 0,
    'available' => $item->rawMaterial->stock_quantity ?? 0,
])]);
@endphp
<script>
function workOrderForm() {
    const bomData = @json($bomData);

    return {
        selectedBomId: '{{ old('bom_id', '') }}',
        quantity: {{ old('quantity', 1) }},
        materials: [],

        init() {
            if (this.selectedBomId) this.onBomChange();
        },

        onBomChange() {
            const items = bomData[this.selectedBomId] || [];
            this.materials = items.map(m => ({
                ...m,
                total_needed: Math.ceil(m.qty_per_unit * this.quantity * (1 + m.wastage / 100))
            }));
        }
    }
}
</script>
@endsection
