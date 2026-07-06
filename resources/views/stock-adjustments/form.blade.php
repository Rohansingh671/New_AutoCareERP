@extends('layouts.app')

@section('title', 'Create Stock Adjustment')

@section('content')
<div x-data="adjustmentForm()" class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-white" x-text="type === 'stock_take' ? 'New Stock Take' : 'New Stock Adjustment'"></h1>
            <p class="text-gray-500 dark:text-gray-400">Adjust stock quantities</p>
        </div>
        <a href="{{ route('stock-adjustments.index') }}" class="px-4 py-2 text-gray-600 hover:text-gray-800 dark:text-white">
            <i class="fas fa-arrow-left mr-2"></i> Back
        </a>
    </div>

    @if($errors->any())
    <div class="bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 text-red-700 dark:text-red-400 px-4 py-3 rounded-lg">
        <ul class="list-disc list-inside">
            @foreach($errors->all() as $error)
            <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
    @endif

    <form action="{{ route('stock-adjustments.store') }}" method="POST">
        @csrf
        <div class="space-y-6">
            <!-- Adjustment Details -->
            <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">Adjustment Details</h3>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Type <span class="text-red-500">*</span></label>
                        <select name="type" x-model="type" required
                                class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500">
                            <option value="increase">Increase</option>
                            <option value="decrease">Decrease</option>
                            <option value="write_off">Write Off</option>
                            <option value="stock_take">Stock Take</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Date <span class="text-red-500">*</span></label>
                        <x-date-input name="adjustment_date" :value="old('adjustment_date', date('Y-m-d'))" required />
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Reference</label>
                        <input type="text" name="reference" value="{{ old('reference') }}" placeholder="Reference #"
                               class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Reason <span class="text-red-500">*</span></label>
                        <input type="text" name="reason" value="{{ old('reason') }}" required placeholder="Reason for adjustment"
                               class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500">
                    </div>
                </div>
            </div>

            <!-- Stock Take: Load All Products at Location -->
            <div x-show="type === 'stock_take'" class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-semibold text-gray-800 dark:text-white">Select Location for Stock Take</h3>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Location</label>
                        <select x-model="stockTakeLocationId" @change="loadStockTakeProducts()"
                                class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500">
                            <option value="">Select Location</option>
                            @foreach($locations as $location)
                            <option value="{{ $location->id }}">{{ $location->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="flex items-end">
                        <button type="button" @click="loadStockTakeProducts()" class="px-4 py-2 bg-indigo-500 text-white rounded-lg hover:bg-indigo-600 transition-colors">
                            <i class="fas fa-sync-alt mr-1"></i> Load Products
                        </button>
                    </div>
                </div>
            </div>

            <!-- Adjustment Items -->
            <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-semibold text-gray-800 dark:text-white">Items</h3>
                    <button type="button" @click="addItem()" x-show="type !== 'stock_take'" class="inline-flex items-center px-3 py-1.5 bg-primary-500 text-white text-sm rounded-lg hover:bg-primary-600 transition-colors">
                        <i class="fas fa-plus mr-1"></i> Add Item
                    </button>
                </div>

                <div class="space-y-4">
                    <template x-for="(item, index) in items" :key="index">
                        <div class="grid grid-cols-1 md:grid-cols-12 gap-3 p-4 bg-gray-50 dark:bg-gray-700/50 rounded-lg">
                            <div class="md:col-span-4">
                                <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1">Product</label>
                                <select :name="'items['+index+'][product_id]'" x-model="item.product_id" @change="loadProductQty(index)" required
                                        class="w-full px-3 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 text-sm"
                                        :disabled="type === 'stock_take'">
                                    <option value="">Select Product</option>
                                    @foreach($products as $product)
                                    <option value="{{ $product->id }}" data-stock="{{ $product->stock_quantity }}">{{ $product->name }} ({{ $product->sku }})</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="md:col-span-2">
                                <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1">Current Qty</label>
                                <input type="number" :name="'items['+index+'][current_quantity]'" x-model="item.current_quantity" readonly
                                       class="w-full px-3 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-gray-100 dark:bg-gray-600 text-gray-800 dark:text-white text-sm">
                            </div>
                            <div class="md:col-span-2">
                                <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1">Adjusted Qty</label>
                                <input type="number" :name="'items['+index+'][adjusted_quantity]'" x-model="item.adjusted_quantity" min="0" required
                                       class="w-full px-3 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 text-sm">
                            </div>
                            <div class="md:col-span-2">
                                <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1">Difference</label>
                                <input type="text" :value="item.adjusted_quantity - item.current_quantity" readonly
                                       class="w-full px-3 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-gray-100 dark:bg-gray-600 text-sm"
                                       :class="(item.adjusted_quantity - item.current_quantity) > 0 ? 'text-green-600' : (item.adjusted_quantity - item.current_quantity) < 0 ? 'text-red-600' : 'text-gray-800 dark:text-white'">
                            </div>
                            <input type="hidden" :name="'items['+index+'][batch_id]'" x-model="item.batch_id">
                            <div class="md:col-span-2 flex items-end gap-2">
                                <button type="button" @click="removeItem(index)" x-show="items.length > 1 && type !== 'stock_take'"
                                        class="p-2 text-red-600 hover:bg-red-50 dark:hover:bg-red-900/20 rounded-lg">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </div>
                    </template>

                    <div x-show="items.length === 0" class="text-center py-8 text-gray-500 dark:text-gray-400">
                        <i class="fas fa-box-open text-3xl mb-2"></i>
                        <p>No items added yet.</p>
                    </div>
                </div>
            </div>

            <!-- Submit -->
            <div class="flex justify-end gap-3">
                <a href="{{ route('stock-adjustments.index') }}" class="px-6 py-2 text-gray-600 dark:text-gray-400 hover:text-gray-800 dark:hover:text-white">Cancel</a>
                <button type="submit" class="px-6 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors">
                    <i class="fas fa-save mr-2"></i> Save Adjustment
                </button>
            </div>
        </div>
    </form>
</div>

<script>
function adjustmentForm() {
    const productsData = @json($products->mapWithKeys(fn($p) => [$p->id => ['stock_quantity' => $p->stock_quantity, 'name' => $p->name]]));

    return {
        type: '{{ $type }}',
        stockTakeLocationId: '',
        items: [{ product_id: '', batch_id: '', current_quantity: 0, adjusted_quantity: 0 }],
        addItem() {
            this.items.push({ product_id: '', batch_id: '', current_quantity: 0, adjusted_quantity: 0 });
        },
        removeItem(index) {
            this.items.splice(index, 1);
        },
        loadProductQty(index) {
            const item = this.items[index];
            if (item.product_id && productsData[item.product_id]) {
                item.current_quantity = productsData[item.product_id].stock_quantity;
                item.adjusted_quantity = productsData[item.product_id].stock_quantity;
            } else {
                item.current_quantity = 0;
                item.adjusted_quantity = 0;
            }
        },
        async loadStockTakeProducts() {
            if (!this.stockTakeLocationId) return;
            try {
                const response = await fetch(`/api/locations/${this.stockTakeLocationId}/products`);
                if (response.ok) {
                    const data = await response.json();
                    this.items = data.map(p => ({
                        product_id: p.product_id,
                        batch_id: p.batch_id || '',
                        current_quantity: p.quantity,
                        adjusted_quantity: p.quantity,
                    }));
                } else {
                    // Fallback: load all products
                    this.items = Object.keys(productsData).map(id => ({
                        product_id: id,
                        batch_id: '',
                        current_quantity: productsData[id].stock_quantity,
                        adjusted_quantity: productsData[id].stock_quantity,
                    }));
                }
            } catch (e) {
                // Fallback: load all products
                this.items = Object.keys(productsData).map(id => ({
                    product_id: id,
                    batch_id: '',
                    current_quantity: productsData[id].stock_quantity,
                    adjusted_quantity: productsData[id].stock_quantity,
                }));
            }
        }
    }
}
</script>
@endsection
