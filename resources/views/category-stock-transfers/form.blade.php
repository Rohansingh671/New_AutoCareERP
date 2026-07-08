@extends('layouts.app')

@section('title', 'Create Category Stock Transfer')

@section('content')
<div x-data="categoryTransferForm()" class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-white">New Category Stock Transfer</h1>
            <p class="text-gray-500 dark:text-gray-400">Record movement between subcategories</p>
        </div>
        <a href="{{ route('category-stock-transfers.index') }}" class="px-4 py-2 text-gray-600 hover:text-gray-800 dark:text-white">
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

    <form action="{{ route('category-stock-transfers.store') }}" method="POST">
        @csrf
        <div class="space-y-6">
            <!-- Transfer Details -->
            <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">Transfer Details</h3>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Major Category <span class="text-red-500">*</span></label>
                        <select name="major_category_id" x-model="majorCategoryId" @change="onMajorChange()" required
                                class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500">
                            <option value="">Select Major Category</option>
                            <template x-for="category in majorCategories" :key="category.id">
                                <option :value="category.id" x-text="category.name"></option>
                            </template>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">From Subgroup <span class="text-red-500">*</span></label>
                        <select name="from_category_id" x-model="fromCategoryId" @change="onFromCategoryChange()" required
                                class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500">
                            <option value="">Select Subgroup</option>
                            <template x-for="category in subCategories()" :key="category.id">
                                <option :value="category.id" x-text="category.name"></option>
                            </template>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">To Subgroup <span class="text-red-500">*</span></label>
                        <select name="to_category_id" x-model="toCategoryId" required
                                class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500">
                            <option value="">Select Subgroup</option>
                            <template x-for="category in toSubCategories()" :key="category.id">
                                <option :value="category.id" x-text="category.name"></option>
                            </template>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">From Location <span class="text-red-500">*</span></label>
                        <select name="from_location_id" x-model="fromLocationId" @change="onFromLocationChange()" required
                                class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500">
                            <option value="">Select Location</option>
                            @foreach($locations as $location)
                            <option value="{{ $location->id }}">{{ $location->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">To Location <span class="text-red-500">*</span></label>
                        <select name="to_location_id" x-model="toLocationId" required
                                class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500">
                            <option value="">Select Location</option>
                            @foreach($locations as $location)
                            <option value="{{ $location->id }}">{{ $location->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Transfer Date <span class="text-red-500">*</span></label>
                        <x-date-input name="transfer_date" :value="old('transfer_date', date('Y-m-d'))" required />
                    </div>
                </div>
            </div>

            <div class="bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-800 text-blue-700 dark:text-blue-400 px-4 py-3 rounded-lg">
                <i class="fas fa-info-circle mr-2"></i>
                This records a category transfer only. Stock quantities are not changed.
            </div>

            <!-- Transfer Items -->
            <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-semibold text-gray-800 dark:text-white">Transfer Items</h3>
                    <button type="button" @click="addItem()" class="inline-flex items-center px-3 py-1.5 bg-primary-500 text-white text-sm rounded-lg hover:bg-primary-600 transition-colors">
                        <i class="fas fa-plus mr-1"></i> Add Item
                    </button>
                </div>

                <div class="space-y-4">
                    <template x-for="(item, index) in items" :key="index">
                        <div class="grid grid-cols-1 md:grid-cols-12 gap-3 p-4 bg-gray-50 dark:bg-gray-700/50 rounded-lg">
                            <div class="md:col-span-5">
                                <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1">Product</label>
                                <select :name="'items['+index+'][product_id]'" x-model="item.product_id" @change="loadAvailableQty(index)" required
                                        class="w-full px-3 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 text-sm">
                                    <option value="">Select Product</option>
                                    <template x-for="product in filteredProducts()" :key="product.id">
                                        <option :value="product.id" x-text="product.name + ' (' + product.sku + ')'"> </option>
                                    </template>
                                </select>
                            </div>
                            <div class="md:col-span-3">
                                <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1">Available at Source</label>
                                <input type="text" :value="item.available_qty" readonly
                                       class="w-full px-3 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-gray-100 dark:bg-gray-600 text-gray-800 dark:text-white text-sm">
                            </div>
                            <div class="md:col-span-3">
                                <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1">Transfer Qty</label>
                                <input type="number" :name="'items['+index+'][quantity]'" x-model="item.quantity" min="1" required
                                       class="w-full px-3 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 text-sm">
                            </div>
                            <input type="hidden" :name="'items['+index+'][batch_id]'" x-model="item.batch_id">
                            <div class="md:col-span-1 flex items-end">
                                <button type="button" @click="removeItem(index)" x-show="items.length > 1"
                                        class="p-2 text-red-600 hover:bg-red-50 dark:hover:bg-red-900/20 rounded-lg">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </div>
                    </template>
                </div>
            </div>

            <!-- Notes -->
            <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Notes</label>
                <textarea name="notes" rows="3" class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500">{{ old('notes') }}</textarea>
            </div>

            <!-- Submit -->
            <div class="flex justify-end gap-3">
                <a href="{{ route('category-stock-transfers.index') }}" class="px-6 py-2 text-gray-600 dark:text-gray-400 hover:text-gray-800 dark:hover:text-white">Cancel</a>
                <button type="submit" class="px-6 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors">
                    <i class="fas fa-save mr-2"></i> Save Transfer
                </button>
            </div>
        </div>
    </form>
</div>

<script>
function categoryTransferForm() {
    const categoriesData = @json($categories);
    const categories = (Array.isArray(categoriesData) ? categoriesData : Object.values(categoriesData)).map(function (c) {
        return {
            id: c.id,
            name: c.name,
            parent_id: c.parent_id,
        };
    });

    const productsData = @json($products);
    const products = (Array.isArray(productsData) ? productsData : Object.values(productsData)).map(function (p) {
        return {
            id: p.id,
            name: p.name,
            sku: p.sku,
            category_id: p.category_id,
        };
    });

    const majorCategories = categories.filter(c =>
        categories.some(child => String(child.parent_id) === String(c.id))
    );

    return {
        majorCategoryId: '{{ old('major_category_id', '') }}',
        fromCategoryId: '{{ old('from_category_id', '') }}',
        toCategoryId: '{{ old('to_category_id', '') }}',
        fromLocationId: '{{ old('from_location_id', '') }}',
        toLocationId: '{{ old('to_location_id', '') }}',
        items: [{ product_id: '', quantity: 1, available_qty: 0, batch_id: '' }],
        majorCategories,
        subCategories() {
            if (!this.majorCategoryId) return [];
            return categories.filter(c => String(c.parent_id) === String(this.majorCategoryId));
        },
        toSubCategories() {
            return this.subCategories().filter(c => String(c.id) !== String(this.fromCategoryId));
        },
        filteredProducts() {
            if (!this.fromCategoryId) return [];
            return products.filter(p => String(p.category_id) === String(this.fromCategoryId));
        },
        addItem() {
            this.items.push({ product_id: '', quantity: 1, available_qty: 0, batch_id: '' });
        },
        removeItem(index) {
            this.items.splice(index, 1);
        },
        onMajorChange() {
            this.fromCategoryId = '';
            this.toCategoryId = '';
            this.items = [{ product_id: '', quantity: 1, available_qty: 0, batch_id: '' }];
        },
        onFromCategoryChange() {
            if (this.toCategoryId === this.fromCategoryId) {
                this.toCategoryId = '';
            }
            this.items.forEach((item, index) => {
                item.product_id = '';
                item.available_qty = 0;
                item.quantity = 1;
                item.batch_id = '';
            });
        },
        onFromLocationChange() {
            this.items.forEach((item, index) => {
                if (item.product_id) {
                    this.loadAvailableQty(index);
                } 
            });
        },
        async loadAvailableQty(index) {
            const item = this.items[index];
            if (!item.product_id || !this.fromLocationId) {
                item.available_qty = 0;
                return;
            }
            try {
                const response = await fetch(`/api/products/${item.product_id}/stock?location_id=${this.fromLocationId}`);
                if (response.ok) {
                    const data = await response.json();
                    item.available_qty = data.available_qty || 0;
                }
            } catch (e) {
                item.available_qty = 0;
            }
        }
    }
}
</script>
@endsection
