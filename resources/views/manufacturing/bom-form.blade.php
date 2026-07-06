@extends('layouts.app')

@section('title', $bom ? 'Edit BOM' : 'Create BOM')

@section('content')
<div class="space-y-6" x-data="bomForm()">
    <!-- Header -->
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-white">{{ $bom ? 'Edit' : 'Create' }} Bill of Material</h1>
            <p class="text-gray-500 dark:text-gray-400">{{ $bom ? 'Update BOM details and items' : 'Define a new product recipe' }}</p>
        </div>
        <a href="{{ route('manufacturing.bom.index') }}" class="inline-flex items-center px-4 py-2 bg-gray-200 dark:bg-gray-600 text-gray-700 dark:text-gray-200 rounded-lg hover:bg-gray-300 dark:hover:bg-gray-500 transition-colors">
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

    <form action="{{ $bom ? route('manufacturing.bom.update', $bom->id) : route('manufacturing.bom.store') }}" method="POST">
        @csrf
        @if($bom) @method('PUT') @endif

        <!-- BOM Details -->
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6 mb-6">
            <h2 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">BOM Details</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">BOM Name <span class="text-red-500">*</span></label>
                    <input type="text" name="name" value="{{ old('name', $bom->name ?? '') }}" required
                        class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500"
                        placeholder="e.g., Wooden Chair Assembly">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Finished Product <span class="text-red-500">*</span></label>
                    <select name="product_id" required
                        class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500">
                        <option value="">Select Product</option>
                        @foreach($products as $product)
                        <option value="{{ $product->id }}" {{ old('product_id', $bom->product_id ?? '') == $product->id ? 'selected' : '' }}>
                            {{ $product->name }} ({{ $product->sku ?? 'No SKU' }})
                        </option>
                        @endforeach
                    </select>
                </div>
                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Description</label>
                    <textarea name="description" rows="2"
                        class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500"
                        placeholder="Optional description...">{{ old('description', $bom->description ?? '') }}</textarea>
                </div>
                <div>
                    <label class="inline-flex items-center gap-2">
                        <input type="hidden" name="is_active" value="0">
                        <input type="checkbox" name="is_active" value="1" {{ old('is_active', $bom->is_active ?? true) ? 'checked' : '' }}
                            class="w-4 h-4 text-primary-500 border-gray-300 rounded focus:ring-primary-500">
                        <span class="text-sm font-medium text-gray-700 dark:text-gray-300">Active</span>
                    </label>
                </div>
            </div>
        </div>

        <!-- BOM Items -->
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6 mb-6">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-lg font-semibold text-gray-800 dark:text-white">Raw Materials</h2>
                <button type="button" @click="addItem()" class="inline-flex items-center px-3 py-1.5 bg-primary-500 text-white text-sm rounded-lg hover:bg-primary-600 transition-colors">
                    <i class="fas fa-plus mr-1"></i> Add Material
                </button>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 dark:bg-gray-700">
                        <tr>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Raw Material</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Quantity</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Unit</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Wastage %</th>
                            <th class="px-4 py-2 text-center text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <template x-for="(item, index) in items" :key="index">
                            <tr class="border-t border-gray-100 dark:border-gray-700">
                                <td class="px-4 py-2">
                                    <select :name="'items['+index+'][raw_material_id]'" x-model="item.raw_material_id" required
                                        class="w-full px-3 py-1.5 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white text-sm focus:ring-2 focus:ring-primary-500">
                                        <option value="">Select Material</option>
                                        @foreach($products as $product)
                                        <option value="{{ $product->id }}">{{ $product->name }}</option>
                                        @endforeach
                                    </select>
                                </td>
                                <td class="px-4 py-2">
                                    <input type="number" :name="'items['+index+'][quantity]'" x-model="item.quantity" step="0.01" min="0.01" required
                                        class="w-full px-3 py-1.5 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white text-sm focus:ring-2 focus:ring-primary-500">
                                </td>
                                <td class="px-4 py-2">
                                    <input type="text" :name="'items['+index+'][unit]'" x-model="item.unit" required placeholder="pcs, kg, m..."
                                        class="w-full px-3 py-1.5 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white text-sm focus:ring-2 focus:ring-primary-500">
                                </td>
                                <td class="px-4 py-2">
                                    <input type="number" :name="'items['+index+'][wastage_percent]'" x-model="item.wastage_percent" step="0.1" min="0" max="100"
                                        class="w-full px-3 py-1.5 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white text-sm focus:ring-2 focus:ring-primary-500">
                                </td>
                                <td class="px-4 py-2 text-center">
                                    <button type="button" @click="removeItem(index)" x-show="items.length > 1"
                                        class="text-red-500 hover:text-red-700 dark:hover:text-red-400">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>

            <div x-show="items.length === 0" class="text-center py-6 text-gray-500 dark:text-gray-400">
                <p>No materials added. Click "Add Material" to start.</p>
            </div>
        </div>

        <!-- Submit -->
        <div class="flex justify-end gap-3">
            <a href="{{ route('manufacturing.bom.index') }}" class="px-6 py-2 bg-gray-200 dark:bg-gray-600 text-gray-700 dark:text-gray-200 rounded-lg hover:bg-gray-300 dark:hover:bg-gray-500 transition-colors">
                Cancel
            </a>
            <button type="submit" class="px-6 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors">
                <i class="fas fa-save mr-2"></i> {{ $bom ? 'Update' : 'Create' }} BOM
            </button>
        </div>
    </form>
</div>

@php
$bomItems = $bom
    ? $bom->items->map(fn($item) => [
        'raw_material_id' => (string) $item->raw_material_id,
        'quantity' => $item->quantity,
        'unit' => $item->unit,
        'wastage_percent' => $item->wastage_percent ?? 0,
    ])->values()
    : [['raw_material_id' => '', 'quantity' => '', 'unit' => '', 'wastage_percent' => 0]];
@endphp
<script>
function bomForm() {
    return {
        items: @json($bomItems),

        addItem() {
            this.items.push({ raw_material_id: '', quantity: '', unit: '', wastage_percent: 0 });
        },

        removeItem(index) {
            this.items.splice(index, 1);
        }
    }
}
</script>
@endsection
