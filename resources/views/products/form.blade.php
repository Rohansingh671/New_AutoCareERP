@extends('layouts.app')

@section('title', isset($product) ? 'Edit Product' : 'Add Product')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-white">{{ isset($product) ? 'Edit Product' : 'Add New Product' }}</h1>
            <p class="text-gray-500 dark:text-gray-400">{{ isset($product) ? 'Update product details' : 'Add a new product to inventory' }}</p>
        </div>
        <a href="{{ route('products.index') }}" class="px-4 py-2 text-gray-600 hover:text-gray-800 dark:text-white">
            <i class="fas fa-arrow-left mr-2"></i> Back to Products
        </a>
    </div>

    <form action="{{ isset($product) ? route('products.update', $product) : route('products.store') }}" method="POST" enctype="multipart/form-data" class="space-y-6">
        @csrf
        @if(isset($product))
        @method('PUT')
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Main Info -->
            <div class="lg:col-span-2 space-y-6">
                <!-- Category Selection (comes first) -->
                <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700"
                     x-data="categorySelector()">
                    <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-1">
                        <i class="fas fa-sitemap mr-2 text-primary-500"></i>Category Selection
                    </h3>
                    <p class="text-sm text-gray-500 dark:text-gray-400 mb-4">Select the category hierarchy for this product</p>

                    @if($categories->isEmpty())
                    <!-- No categories message -->
                    <div class="bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800 rounded-lg p-4">
                        <div class="flex items-start gap-3">
                            <div class="w-10 h-10 bg-amber-100 dark:bg-amber-900/30 rounded-full flex items-center justify-center flex-shrink-0">
                                <i class="fas fa-info-circle text-amber-500"></i>
                            </div>
                            <div>
                                <p class="text-sm font-medium text-amber-800 dark:text-amber-300">No categories created yet</p>
                                <p class="text-xs text-amber-600 dark:text-amber-400 mt-1">
                                    You can still add a product without a category. To organize products better, 
                                    <a href="{{ route('categories.index') }}" class="underline font-medium hover:text-amber-700">create categories first</a>.
                                </p>
                            </div>
                        </div>
                    </div>
                    <input type="hidden" name="category_id" value="">
                    @else
                    <!-- Cascading Category Selectors -->
                    <div class="space-y-3">
                        <template x-for="level in visibleLevels" :key="level">
                            <div class="flex flex-col sm:flex-row sm:items-center gap-2">
                                <label class="text-sm font-medium text-gray-700 dark:text-gray-300 sm:w-32 flex-shrink-0 flex items-center gap-2">
                                    <span class="w-6 h-6 bg-primary-100 dark:bg-primary-900/30 rounded text-primary-600 dark:text-primary-400 text-xs flex items-center justify-center font-bold" x-text="level"></span>
                                    <span x-text="getLevelLabel(level)"></span>
                                </label>
                                <div class="flex-1 relative">
                                    <select :name="'_cat_level_' + level"
                                            class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                                            @change="selectLevel(level, $event.target.value)"
                                            x-effect="$el.value = selections[level] || ''">
                                        <option value="" x-text="'— Select ' + getLevelLabel(level) + ' —'"></option>
                                        <template x-for="cat in getCategoriesForLevel(level)" :key="cat.id">
                                            <option :value="cat.id" x-text="cat.name" :selected="selections[level] == cat.id"></option>
                                        </template>
                                    </select>
                                    <template x-if="selections[level] && !hasChildren(selections[level])">
                                        <span class="absolute right-10 top-2.5 text-green-500" title="Leaf category - product will be assigned here">
                                            <i class="fas fa-check-circle"></i>
                                        </span>
                                    </template>
                                </div>
                            </div>
                        </template>
                    </div>

                    <!-- Selected category display -->
                    <div class="mt-3 flex items-center gap-2 text-sm" x-show="finalCategoryId">
                        <span class="text-gray-500 dark:text-gray-400">Selected:</span>
                        <span class="inline-flex items-center gap-1 px-2 py-1 bg-primary-50 dark:bg-primary-900/20 text-primary-700 dark:text-primary-300 rounded-lg text-xs font-medium">
                            <i class="fas fa-folder text-primary-400"></i>
                            <span x-text="getSelectedPath()"></span>
                        </span>
                    </div>

                    <!-- Hidden actual category_id field -->
                    <input type="hidden" name="category_id" :value="finalCategoryId">
                    @endif
                </div>

                <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                    <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">Basic Information</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="md:col-span-2">
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Product Name *</label>
                            <input type="text" name="name" value="{{ old('name', $product->name ?? '') }}" required
                                   class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                                   placeholder="Enter product name">
                            @error('name')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">SKU</label>
                            <input type="text" name="sku" value="{{ old('sku', $product->sku ?? '') }}"
                                   class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                                   placeholder="Leave empty to auto-generate">
                            @error('sku')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Barcode</label>
                            <input type="text" name="barcode" value="{{ old('barcode', $product->barcode ?? '') }}"
                                   class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                                   placeholder="Barcode number">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">HS Code</label>
                            <input type="text" name="hs_code" value="{{ old('hs_code', $product->hs_code ?? '') }}"
                                   class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                                   placeholder="Harmonized System Code">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Brand Name</label>
                            <input type="text" name="brand_name" value="{{ old('brand_name', $product->brand_name ?? '') }}"
                                class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                                placeholder="e.g. Bosch, Denso">
                            @error('brand_name')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Color</label>
                            <input type="text" name="color" value="{{ old('color', $product->color ?? '') }}"
                                class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                                placeholder="e.g. Red, Blue, Silver">
                            @error('color')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Chassis Number</label>
                            <input type="text" name="chassis_number" value="{{ old('chassis_number', $product->chassis_number ?? '') }}"
                                class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                                placeholder="Vehicle chassis number">
                            @error('chassis_number')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Key Number</label>
                            <input type="text" name="key_number" value="{{ old('key_number', $product->key_number ?? '') }}"
                                class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                                placeholder="Vehicle key number">
                            @error('key_number')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Manufacturing Year</label>
                            <input type="number" name="manufacturing_year" value="{{ old('manufacturing_year', $product->manufacturing_year ?? '') }}" min="1900" max="{{ date('Y') }}"
                                class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                                placeholder="e.g. 2020">
                            @error('manufacturing_year')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Vehicle Capacity</label>
                            <input type="text" name="vehicle_capacity" value="{{ old('vehicle_capacity', $product->vehicle_capacity ?? '') }}"
                                class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                                placeholder="e.g. 1500cc, 2.5L, 500kg">
                            @error('vehicle_capacity')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Battery Capacity</label>
                            <input type="text" name="battery_capacity" value="{{ old('battery_capacity', $product->battery_capacity ?? '') }}"
                                class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                                placeholder="e.g. 50 kWh, 100 Ah">
                            @error('battery_capacity')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Vehicle Status</label>
                            <select name="vehicle_status" class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                                <option value="in_stock" {{ old('vehicle_status', $product->vehicle_status ?? '') === 'in_stock' ? 'selected' : '' }}>In Stock</option>
                                <option value="sold" {{ old('vehicle_status', $product->vehicle_status ?? '') === 'sold' ? 'selected' : '' }}>Sold</option>
                                <option value="reserved" {{ old('vehicle_status', $product->vehicle_status ?? '') === 'reserved' ? 'selected' : '' }}>Reserved</option>
                                <option value="service_center" {{ old('vehicle_status', $product->vehicle_status ?? '') === 'service_center' ? 'selected' : '' }}>Service Center</option>
                                <option value="claim_pending" {{ old('vehicle_status', $product->vehicle_status ?? '') === 'claim_pending' ? 'selected' : '' }}>Claim Pending</option>
                            </select>
                            @error('vehicle_status')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">VAT Type <span class="text-orange-500">(IRD)</span></label>
                            <select name="vat_type" class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                                <option value="taxable" {{ old('vat_type', $product->vat_type ?? 'taxable') === 'taxable' ? 'selected' : '' }}>Taxable (13% VAT)</option>
                                <option value="non_taxable" {{ old('vat_type', $product->vat_type ?? '') === 'non_taxable' ? 'selected' : '' }}>Non-Taxable</option>
                                <option value="exempt" {{ old('vat_type', $product->vat_type ?? '') === 'exempt' ? 'selected' : '' }}>VAT Exempt</option>
                                <option value="zero_rated" {{ old('vat_type', $product->vat_type ?? '') === 'zero_rated' ? 'selected' : '' }}>Zero Rated</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Unit</label>
                            <select name="unit" class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                                <option value="piece" {{ old('unit', $product->unit ?? '') === 'piece' ? 'selected' : '' }}>Piece</option>
                                <option value="kg" {{ old('unit', $product->unit ?? '') === 'kg' ? 'selected' : '' }}>Kilogram (kg)</option>
                                <option value="g" {{ old('unit', $product->unit ?? '') === 'g' ? 'selected' : '' }}>Gram (g)</option>
                                <option value="l" {{ old('unit', $product->unit ?? '') === 'l' ? 'selected' : '' }}>Liter (L)</option>
                                <option value="ml" {{ old('unit', $product->unit ?? '') === 'ml' ? 'selected' : '' }}>Milliliter (ml)</option>
                                <option value="m" {{ old('unit', $product->unit ?? '') === 'm' ? 'selected' : '' }}>Meter (m)</option>
                                <option value="box" {{ old('unit', $product->unit ?? '') === 'box' ? 'selected' : '' }}>Box</option>
                                <option value="pack" {{ old('unit', $product->unit ?? '') === 'pack' ? 'selected' : '' }}>Pack</option>
                            </select>
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Description</label>
                            <textarea  name="description" id="description-editor">{!! old('description', $product->description ?? '') !!}</textarea>
                        </div>
                    </div>
                </div>

                <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                    <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">Pricing</h3>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Purchase Price *</label>
                            <div class="relative">
                                <span class="absolute left-3 top-2 text-gray-500 dark:text-gray-400">Rs</span>
                                <input type="number" name="purchase_price" value="{{ old('purchase_price', $product->purchase_price ?? '') }}" required step="0.01"
                                       class="w-full pl-8 pr-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                                       placeholder="0.00">
                            </div>
                            @error('purchase_price')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Selling Price *</label>
                            <div class="relative">
                                <span class="absolute left-3 top-2 text-gray-500 dark:text-gray-400">Rs</span>
                                <input type="number" name="selling_price" value="{{ old('selling_price', $product->selling_price ?? '') }}" required step="0.01"
                                       class="w-full pl-8 pr-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                                       placeholder="0.00">
                            </div>
                            @error('selling_price')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Tax Rate (%)</label>
                            <input type="number" name="tax_rate" value="{{ old('tax_rate', $product->tax_rate ?? 0) }}" step="0.01"
                                   class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                                   placeholder="0">
                        </div>
                    </div>
                </div>

                <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                    <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">Stock Management</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Current Stock</label>
                            <input type="number" name="stock_quantity" value="{{ old('stock_quantity', $product->stock_quantity ?? 0) }}"
                                   class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                                   placeholder="0">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Minimum Stock Level</label>
                            <input type="number" name="min_stock_level" value="{{ old('min_stock_level', $product->min_stock_level ?? 10) }}"
                                   class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                                   placeholder="10">
                            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">You'll be alerted when stock falls below this level</p>
                        </div>
                    </div>
                </div>

                <!-- Warranty Section -->
                <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700" x-data="{ hasWarranty: {{ old('has_warranty', isset($product) && $product->has_warranty ? 'true' : 'false') }} }">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-lg font-semibold text-gray-800 dark:text-white">
                            <i class="fas fa-shield-alt mr-2 text-green-500"></i>Warranty
                        </h3>
                        <label class="flex items-center space-x-3 cursor-pointer">
                            <input type="checkbox" name="has_warranty" value="1" x-model="hasWarranty"
                                   class="w-5 h-5 rounded border-gray-300 text-primary-500 focus:ring-primary-500">
                            <span class="text-sm font-medium text-gray-700 dark:text-gray-300">Has Warranty</span>
                        </label>
                    </div>
                    <div x-show="hasWarranty" x-transition class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <!-- <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Battery Duration (Months) *</label>
                            <input type="number" name="battery_warranty_duration" value="{{ old('battery_warranty_duration', $product->battery_warranty_duration ?? '') }}" min="1" max="120"
                                   class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                                   placeholder="e.g. 12">
                            @error('battery_warranty_duration')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Motor Duration (Months) *</label>
                            <input type="number" name="motor_warranty_duration" value="{{ old('motor_warranty_duration', $product->motor_warranty_duration ?? '') }}" min="1" max="120"
                                   class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                                   placeholder="e.g. 12">
                            @error('motor_warranty_duration')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Controller Duration (Months) *</label>
                            <input type="number" name="controller_warranty_duration" value="{{ old('controller_warranty_duration', $product->controller_warranty_duration ?? '') }}" min="1" max="120"
                                   class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                                   placeholder="e.g. 12">
                            @error('controller_warranty_duration')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Converter Duration (Months) *</label>
                            <input type="number" name="converter_warranty_duration" value="{{ old('converter_warranty_duration', $product->converter_warranty_duration ?? '') }}" min="1" max="120"
                                   class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                                   placeholder="e.g. 12">
                            @error('converter_warranty_duration')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div> -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Warranty Type</label>
                            <select name="warranty_type"
                                    class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                                <option value="manufacturer" {{ old('warranty_type', $product->warranty_type ?? '') === 'manufacturer' ? 'selected' : '' }}>Manufacturer</option>
                                <option value="seller" {{ old('warranty_type', $product->warranty_type ?? '') === 'seller' ? 'selected' : '' }}>Seller</option>
                                <option value="extended" {{ old('warranty_type', $product->warranty_type ?? '') === 'extended' ? 'selected' : '' }}>Extended</option>
                            </select>
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Warranty Terms & Conditions</label>
                            <textarea name="warranty_terms" rows="3"
                                      class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                                      placeholder="Describe warranty terms and conditions...">{{ old('warranty_terms', $product->warranty_terms ?? ($defaultWarrantyTerms ?? '')) }}</textarea>
                        </div>
                    </div>
                    <div x-show="!hasWarranty" class="text-center py-3 text-gray-400 dark:text-gray-500 text-sm">
                        <i class="fas fa-info-circle mr-1"></i> Enable warranty to automatically include warranty details in bills
                    </div>
                </div>

                <!-- Yatayat Registrtation Section -->
                <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700" x-data="{ hasYatayatRegistration: {{ old('has_yatayat_registration', isset($product_items_yatayat_insurance) && $product_items_yatayat_insurance->has_yatayat_registration ? 'true' : 'false') }} }">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-lg font-semibold text-gray-800 dark:text-white">
                           <i class="fas fa-car-side mr-2 text-green-500"></i> Yatayat Registration
                        </h3>
                        <label class="flex items-center space-x-3 cursor-pointer">
                            <input type="checkbox" name="has_yatayat_registration" value="1" x-model="hasYatayatRegistration"
                                   class="w-5 h-5 rounded border-gray-300 text-primary-500 focus:ring-primary-500">
                            <span class="text-sm font-medium text-gray-700 dark:text-gray-300">Has Yatayat Registration</span>
                        </label>
                    </div>
                    <div x-show="hasYatayatRegistration" x-transition class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Temporary Number</label>
                            <input type="number" name="temporary_number" value="{{ old('temporary_number', $product_items_yatayat_insurance->temporary_number ?? '') }}"
                                   class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                                   placeholder="e.g. 123456">
                            @error('temporary_number')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Temporary Number Date</label>
                            <x-date-input name="temporary_number_date" :value="old('temporary_number_date', isset($product_items_yatayat_insurance) && $product_items_yatayat_insurance->temporary_number_date ? $product_items_yatayat_insurance->temporary_number_date->toDateString() : '')"/>
                            @error('temporary_number_date')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Temporary Expiry Date</label>
                            <x-date-input name="temporary_expiry_date" :value="old('temporary_expiry_date', isset($product_items_yatayat_insurance) && $product_items_yatayat_insurance->temporary_expiry_date ? $product_items_yatayat_insurance->temporary_expiry_date->toDateString() : '')"/>
                            @error('temporary_expiry_date')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Private Number</label>
                            <input type="number" name="private_number" value="{{ old('private_number', $product_items_yatayat_insurance->private_number ?? '') }}"
                                   class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                                   placeholder="e.g. 123456">
                            @error('private_number')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Public Number</label>
                            <input type="number" name="public_number" value="{{ old('public_number', $product_items_yatayat_insurance->public_number ?? '') }}"
                                   class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                                   placeholder="e.g. 123456">
                            @error('public_number')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Registration Date</label>
                            <x-date-input name="registration_date" :value="old('registration_date', isset($product_items_yatayat_insurance) && $product_items_yatayat_insurance->registration_date ? $product_items_yatayat_insurance->registration_date->toDateString() : '')"/>
                            @error('registration_date')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Registration Office</label>
                            <input type="text" name="registration_office" value="{{ old('registration_office', $product_items_yatayat_insurance->registration_office ?? '') }}"
                                   class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                                   placeholder="Registration office name">
                            @error('registration_office')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Bluebook Number</label>
                            <input type="text" name="bluebook_number" value="{{ old('bluebook_number', $product_items_yatayat_insurance->bluebook_number ?? '') }}"
                                   class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                                   placeholder="e.g. 123456">
                            @error('bluebook_number')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Tax Payment Status</label>
                            <select name="tax_payment_status" class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                                <option value="paid" {{ old('tax_payment_status', $product_items_yatayat_insurance->tax_payment_status ?? '') === 'paid' ? 'selected' : '' }}>Paid</option>
                                <option value="unpaid" {{ old('tax_payment_status', $product_items_yatayat_insurance->tax_payment_status ?? '') === 'unpaid' ? 'selected' : '' }}>Unpaid</option>
                                <option value="exempt" {{ old('tax_payment_status', $product_items_yatayat_insurance->tax_payment_status ?? '') === 'exempt' ? 'selected' : '' }}>Exempt</option>
                            </select>
                            @error('tax_payment_status')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Renewal Date</label>
                            <x-date-input name="renewal_date" :value="old('renewal_date', isset($product_items_yatayat_insurance) && $product_items_yatayat_insurance->renewal_date ? $product_items_yatayat_insurance->renewal_date->toDateString() : '')"/>
                            @error('renewal_date')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Fitness Date</label>
                            <x-date-input name="fitness_date" :value="old('fitness_date', isset($product_items_yatayat_insurance) && $product_items_yatayat_insurance->fitness_date ? $product_items_yatayat_insurance->fitness_date->toDateString() : '')"/>
                            @error('fitness_date')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Route Permit Details</label>
                            <textarea name="route_permit_details" rows="3"
                                      class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                                      placeholder="Describe the route permit details...">{{ old('route_permit_details', $product_items_yatayat_insurance->route_permit_details ?? ($defaultWarrantyTerms ?? '')) }}</textarea>
                        </div>
                         {{-- YataYat Documents Section --}}
                        <div class="col-span-2">
                            <h4 class="text-md font-medium text-gray-700 dark:text-gray-300 mb-4 flex items-center gap-2">
                                <i class="fas fa-file-upload text-primary-500"></i> YataYat Documents
                            </h4>
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Bluebook Copy</label>
                                    <input type="file" name="bluebook_copy" accept="image/*,application/pdf"
                                        class="w-full text-sm text-gray-500 dark:text-gray-400 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-medium file:bg-primary-50 dark:file:bg-primary-900/20 file:text-primary-600 hover:file:bg-primary-100">
                                    @if(isset($product_items_yatayat_insurance) && $product_items_yatayat_insurance->bluebook_copy)
                                    <p class="mt-1 text-xs text-green-600 dark:text-green-400">
                                        <i class="fas fa-check-circle"></i> File uploaded
                                    </p>
                                    @endif
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Tax Receipt</label>
                                    <input type="file" name="tax_receipt" accept="image/*,application/pdf"
                                        class="w-full text-sm text-gray-500 dark:text-gray-400 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-medium file:bg-primary-50 dark:file:bg-primary-900/20 file:text-primary-600 hover:file:bg-primary-100">
                                    @if(isset($product_items_yatayat_insurance) && $product_items_yatayat_insurance->tax_receipt)
                                    <p class="mt-1 text-xs text-green-600 dark:text-green-400">
                                        <i class="fas fa-check-circle"></i> File uploaded
                                    </p>
                                    @endif
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Registration Certificate</label>
                                    <input type="file" name="registration_certificate" accept="image/*"
                                        class="w-full text-sm text-gray-500 dark:text-gray-400 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-medium file:bg-primary-50 dark:file:bg-primary-900/20 file:text-primary-600 hover:file:bg-primary-100">
                                    @if(isset($product_items_yatayat_insurance) && $product_items_yatayat_insurance->registration_certificate)
                                    <p class="mt-1 text-xs text-green-600 dark:text-green-400">
                                        <i class="fas fa-check-circle"></i> File uploaded
                                    </p>
                                    @endif
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Route Permit Copy</label>
                                    <input type="file" name="route_permit_copy" accept="image/*"
                                        class="w-full text-sm text-gray-500 dark:text-gray-400 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-medium file:bg-primary-50 dark:file:bg-primary-900/20 file:text-primary-600 hover:file:bg-primary-100">
                                    @if(isset($product_items_yatayat_insurance) && $product_items_yatayat_insurance->route_permit_copy)
                                    <p class="mt-1 text-xs text-green-600 dark:text-green-400">
                                        <i class="fas fa-check-circle"></i> File uploaded
                                    </p>
                                    @endif
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Number Plate Photo</label>
                                    <input type="file" name="number_plate_photo" accept="image/*"
                                        class="w-full text-sm text-gray-500 dark:text-gray-400 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-medium file:bg-primary-50 dark:file:bg-primary-900/20 file:text-primary-600 hover:file:bg-primary-100">
                                    @if(isset($product_items_yatayat_insurance) && $product_items_yatayat_insurance->number_plate_photo)
                                    <p class="mt-1 text-xs text-green-600 dark:text-green-400">
                                        <i class="fas fa-check-circle"></i> File uploaded
                                    </p>
                                    @endif
                                </div>
                            </div>
                        </div>
                        </div>
                    <div x-show="!hasYatayatRegistration" class="text-center py-3 text-gray-400 dark:text-gray-500 text-sm">
                        <i class="fas fa-info-circle mr-1"></i> Enable yatayat registration to automatically include yatayat registration details in bills
                    </div>
                </div>
               </div>

            <div class="space-y-6">
                <!-- Product Image Card -->
                <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700" x-data="imageUpload()">
                    <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">Product Image</h3>
                    <div class="space-y-4">
                        <div class="relative" x-show="imagePreview || hasExistingImage" x-cloak>
                            <img :src="imagePreview || existingImage" alt="Product image" class="w-full h-48 object-cover rounded-lg">
                            <div class="absolute inset-0 flex items-center justify-center bg-black bg-opacity-50 opacity-0 hover:opacity-100 transition-opacity rounded-lg">
                                <label class="cursor-pointer text-white">
                                    <i class="fas fa-camera mr-2"></i> Change Image
                                    <input type="file" name="image" class="hidden" accept="image/*" @change="previewImage($event)">
                                </label>
                                <button type="button" @click="removeImage()" class="ml-4 text-white hover:text-red-300">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </div>
                        <label x-show="!imagePreview && !hasExistingImage" class="flex flex-col items-center justify-center w-full h-48 border-2 border-dashed border-gray-300 dark:border-gray-600 rounded-lg cursor-pointer hover:border-primary-500 transition-colors">
                            <div class="text-center">
                                <i class="fas fa-cloud-upload-alt text-4xl text-gray-400 mb-2"></i>
                                <p class="text-sm text-gray-500 dark:text-gray-400">Click to upload image</p>
                                <p class="text-xs text-gray-400">PNG, JPG up to 2MB</p>
                            </div>
                            <input type="file" name="image" class="hidden" accept="image/*" @change="previewImage($event)">
                        </label>
                        @error('image')
                        <p class="text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <!-- Vehicle Documents Card (Accordion Style) -->
                <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700"
                    x-data="vehicleDocuments({
                            hasBillBook: {{ isset($product) && $product->bill_book ? 'true' : 'false' }},
                            billBookUrl: '{{ isset($product) && $product->bill_book ? asset('storage/' . $product->bill_book) : '' }}',
                            hasCustomsPaper: {{ isset($product) && $product->customs_paper ? 'true' : 'false' }},
                            customsPaperUrl: '{{ isset($product) && $product->customs_paper ? asset('storage/' . $product->customs_paper) : '' }}',
                            hasTaxInvoice: {{ isset($product) && $product->tax_invoice ? 'true' : 'false' }},
                            taxInvoiceUrl: '{{ isset($product) && $product->tax_invoice ? asset('storage/' . $product->tax_invoice) : '' }}',
                            hasWarrantyCard: {{ isset($product) && $product->warranty_card ? 'true' : 'false' }},
                            warrantyCardUrl: '{{ isset($product) && $product->warranty_card ? asset('storage/' . $product->warranty_card) : '' }}',
                            hasInsuranceCopy: {{ isset($product) && $product->insurance_copy ? 'true' : 'false' }},
                            insuranceCopyUrl: '{{ isset($product) && $product->insurance_copy ? asset('storage/' . $product->insurance_copy) : '' }}',
                            hasYatayatDocs: {{ isset($product) && $product->yatayat_documents ? 'true' : 'false' }},
                            yatayatDocsUrl: '{{ isset($product) && $product->yatayat_documents ? asset('storage/' . $product->yatayat_documents) : '' }}',
                            serviceHistoryCount: {{ isset($product) && $product->service_history ? (is_array($product->service_history) ? count($product->service_history) : 0) : 0 }}
                            })">
                    <button type="button" @click="documentsOpen = !documentsOpen"
                        class="w-full px-6 py-4 flex items-center justify-between hover:bg-gray-50 dark:hover:bg-gray-700/50 transition-colors rounded-xl">
                        <div class="flex items-center gap-3">
                            <i class="fas fa-file-alt text-blue-500 text-lg"></i>
                            <h3 class="text-lg font-semibold text-gray-800 dark:text-white">Vehicle Documents</h3>
                            <span class="text-xs text-gray-500 dark:text-gray-400 bg-gray-100 dark:bg-gray-700 px-2 py-1 rounded-full">Optional</span>
                        </div>
                        <i class="fas" :class="documentsOpen ? 'fa-chevron-up' : 'fa-chevron-down'"></i>
                    </button>

                    <div x-show="documentsOpen" x-collapse class="px-6 pb-6 border-t border-gray-100 dark:border-gray-700">
                        <p class="text-sm text-gray-500 dark:text-gray-400 mb-4 pt-4">Upload important vehicle-related documents (PDF, JPG, PNG - Max 5MB each)</p>

                        <div class="space-y-2">
                            <!-- Bill Book -->
                            <div class="flex items-center gap-3 p-1.5 hover:bg-gray-50 dark:hover:bg-gray-700/30 rounded-lg transition-colors">
                                <i class="fas fa-book text-purple-500 w-4 text-sm"></i>
                                <label class="flex-1 text-sm font-medium text-gray-700 dark:text-gray-300">Bill Book</label>
                                <div class="flex flex-col items-end gap-1">
                                    <input type="file" name="bill_book" accept=".pdf,.jpg,.jpeg,.png"
                                        class="text-xs text-gray-500 dark:text-gray-400 file:mr-1.5 file:py-1 file:px-2.5 file:rounded-md file:border-0 file:text-xs file:font-medium file:bg-primary-50 file:text-primary-600 hover:file:bg-primary-100 dark:file:bg-gray-700 dark:file:text-gray-300 w-44"
                                        @change="handleFileUpload($event, 'bill_book')">
                                        @if(isset($product) && $product->bill_book)
                                    <div x-show="hasBillBook" class="flex items-center gap-2">
                                        <a :href="billBookUrl" target="_blank" class="text-blue-600 hover:text-blue-800 text-xs">
                                            <i class="fas fa-eye"></i> View
                                        </a>
                                        <span class="text-xs text-green-600 dark:text-green-400">
                                            <i class="fas fa-check-circle"></i> Uploaded
                                        </span>
                                        <button type="button" @click="removeFile('bill_book')" class="text-red-500 hover:text-red-700 text-xs">
                                            <i class="fas fa-trash"></i> Remove
                                        </button>
                                    </div>
                                    @endif
                                </div>
                            </div>

                            <!-- Customs Paper -->
                            <div class="flex items-center gap-3 p-1.5 hover:bg-gray-50 dark:hover:bg-gray-700/30 rounded-lg transition-colors">
                                <i class="fas fa-passport text-yellow-500 w-4 text-sm"></i>
                                <label class="flex-1 text-sm font-medium text-gray-700 dark:text-gray-300">Customs Doc</label>
                                <div class="flex flex-col items-end gap-1">
                                    <input type="file" name="customs_paper" accept=".pdf,.jpg,.jpeg,.png"
                                        class="text-xs text-gray-500 dark:text-gray-400 file:mr-1.5 file:py-1 file:px-2.5 file:rounded-md file:border-0 file:text-xs file:font-medium file:bg-primary-50 file:text-primary-600 hover:file:bg-primary-100 dark:file:bg-gray-700 dark:file:text-gray-300 w-44"
                                        @change="handleFileUpload($event, 'customs_paper')">
                                        @if(isset($product) && $product->customs_paper)
                                    <div x-show="hasCustomsPaper" class="flex items-center gap-2">
                                        <a :href="customsPaperUrl" target="_blank" class="text-blue-600 hover:text-blue-800 text-xs">
                                            <i class="fas fa-eye"></i> View
                                        </a>
                                        <span class="text-xs text-green-600 dark:text-green-400">
                                            <i class="fas fa-check-circle"></i> Uploaded
                                        </span>
                                        <button type="button" @click="removeFile('customs_paper')" class="text-red-500 hover:text-red-700 text-xs">
                                            <i class="fas fa-trash"></i> Remove
                                        </button>
                                    </div>
                                    @endif
                                </div>
                            </div>

                            <!-- Tax Invoice -->
                            <div class="flex items-center gap-3 p-1.5 hover:bg-gray-50 dark:hover:bg-gray-700/30 rounded-lg transition-colors">
                                <i class="fas fa-file-invoice text-red-500 w-4 text-sm"></i>
                                <label class="flex-1 text-sm font-medium text-gray-700 dark:text-gray-300">Tax Invoice</label>
                                <div class="flex flex-col items-end gap-1">
                                    <input type="file" name="tax_invoice" accept=".pdf,.jpg,.jpeg,.png"
                                        class="text-xs text-gray-500 dark:text-gray-400 file:mr-1.5 file:py-1 file:px-2.5 file:rounded-md file:border-0 file:text-xs file:font-medium file:bg-primary-50 file:text-primary-600 hover:file:bg-primary-100 dark:file:bg-gray-700 dark:file:text-gray-300 w-44"
                                        @change="handleFileUpload($event, 'tax_invoice')">
                                        @if(isset($product) && $product->tax_invoice)
                                    <div x-show="hasTaxInvoice" class="flex items-center gap-2">
                                        <a :href="taxInvoiceUrl" target="_blank" class="text-blue-600 hover:text-blue-800 text-xs">
                                            <i class="fas fa-eye"></i> View
                                        </a>
                                        <span class="text-xs text-green-600 dark:text-green-400">
                                            <i class="fas fa-check-circle"></i> Uploaded
                                        </span>
                                        <button type="button" @click="removeFile('tax_invoice')" class="text-red-500 hover:text-red-700 text-xs">
                                            <i class="fas fa-trash"></i> Remove
                                        </button>
                                    </div>
                                    @endif
                                </div>
                            </div>

                            <!-- Warranty Card -->
                            <div class="flex items-center gap-3 p-1.5 hover:bg-gray-50 dark:hover:bg-gray-700/30 rounded-lg transition-colors">
                                <i class="fas fa-shield-alt text-green-500 w-4 text-sm"></i>
                                <label class="flex-1 text-sm font-medium text-gray-700 dark:text-gray-300">Warranty Card</label>
                                <div class="flex flex-col items-end gap-1">
                                    <input type="file" name="warranty_card" accept=".pdf,.jpg,.jpeg,.png"
                                        class="text-xs text-gray-500 dark:text-gray-400 file:mr-1.5 file:py-1 file:px-2.5 file:rounded-md file:border-0 file:text-xs file:font-medium file:bg-primary-50 file:text-primary-600 hover:file:bg-primary-100 dark:file:bg-gray-700 dark:file:text-gray-300 w-44"
                                        @change="handleFileUpload($event, 'warranty_card')">
                                        @if(isset($product) && $product->warranty_card)
                                    <div x-show="hasWarrantyCard" class="flex items-center gap-2">
                                        <a :href="warrantyCardUrl" target="_blank" class="text-blue-600 hover:text-blue-800 text-xs">
                                            <i class="fas fa-eye"></i> View
                                        </a>
                                        <span class="text-xs text-green-600 dark:text-green-400">
                                            <i class="fas fa-check-circle"></i> Uploaded
                                        </span>
                                        <button type="button" @click="removeFile('warranty_card')" class="text-red-500 hover:text-red-700 text-xs">
                                            <i class="fas fa-trash"></i> Remove
                                        </button>
                                    </div>
                                    @endif
                                </div>
                            </div>

                            <!-- Insurance Copy -->
                            <div class="flex items-center gap-3 p-1.5 hover:bg-gray-50 dark:hover:bg-gray-700/30 rounded-lg transition-colors">
                                <i class="fas fa-shield-heart text-blue-500 w-4 text-sm"></i>
                                <label class="flex-1 text-sm font-medium text-gray-700 dark:text-gray-300">Insurance Copy</label>
                                <div class="flex flex-col items-end gap-1">
                                    <input type="file" name="insurance_copy" accept=".pdf,.jpg,.jpeg,.png"
                                        class="text-xs text-gray-500 dark:text-gray-400 file:mr-1.5 file:py-1 file:px-2.5 file:rounded-md file:border-0 file:text-xs file:font-medium file:bg-primary-50 file:text-primary-600 hover:file:bg-primary-100 dark:file:bg-gray-700 dark:file:text-gray-300 w-44"
                                        @change="handleFileUpload($event, 'insurance_copy')">
                                            @if(isset($product) && $product->insurance_copy)
                                    <div x-show="hasInsuranceCopy" class="flex items-center gap-2">
                                        <a :href="insuranceCopyUrl" target="_blank" class="text-blue-600 hover:text-blue-800 text-xs">
                                            <i class="fas fa-eye"></i> View
                                        </a>
                                        <span class="text-xs text-green-600 dark:text-green-400">
                                            <i class="fas fa-check-circle"></i> Uploaded
                                        </span>
                                        <button type="button" @click="removeFile('insurance_copy')" class="text-red-500 hover:text-red-700 text-xs">
                                            <i class="fas fa-trash"></i> Remove
                                        </button>
                                    </div>
                                    @endif
                                </div>
                            </div>

                            <!-- Yatayat Documents -->
                            <div class="flex items-center gap-3 p-1.5 hover:bg-gray-50 dark:hover:bg-gray-700/30 rounded-lg transition-colors">
                                <i class="fas fa-truck-moving text-indigo-500 w-4 text-sm"></i>
                                <label class="flex-1 text-sm font-medium text-gray-700 dark:text-gray-300">Yatayat Docs</label>
                                <div class="flex flex-col items-end gap-1">
                                    <input type="file" name="yatayat_documents" accept=".pdf,.jpg,.jpeg,.png"
                                        class="text-xs text-gray-500 dark:text-gray-400 file:mr-1.5 file:py-1 file:px-2.5 file:rounded-md file:border-0 file:text-xs file:font-medium file:bg-primary-50 file:text-primary-600 hover:file:bg-primary-100 dark:file:bg-gray-700 dark:file:text-gray-300 w-44"
                                        @change="handleFileUpload($event, 'yatayat_documents')">
                                        @if(isset($product) && $product->yatayat_documents)
                                    <div x-show="hasYatayatDocs" class="flex items-center gap-2">
                                        <a :href="yatayatDocsUrl" target="_blank" class="text-blue-600 hover:text-blue-800 text-xs">
                                            <i class="fas fa-eye"></i> View
                                        </a>
                                        <span class="text-xs text-green-600 dark:text-green-400">
                                            <i class="fas fa-check-circle"></i> Uploaded
                                        </span>
                                        <button type="button" @click="removeFile('yatayat_documents')" class="text-red-500 hover:text-red-700 text-xs">
                                            <i class="fas fa-trash"></i> Remove
                                        </button>
                                    </div>
                                    @endif
                                </div>
                            </div>

                            <!-- Service History Documents -->
                            <div class="p-1.5 hover:bg-gray-50 dark:hover:bg-gray-700/30 rounded-lg transition-colors">
                                <div class="flex items-center gap-3 mb-2">
                                    <i class="fas fa-history text-orange-500 w-4 text-sm"></i>
                                    <label class="flex-1 text-sm font-medium text-gray-700 dark:text-gray-300">Service History Documents</label>
                                </div>
                                <div class="flex flex-col items-end gap-1 ml-7">
                                    <input type="file" name="service_history[]" multiple accept=".pdf,.jpg,.jpeg,.png"
                                        class="w-full text-xs text-gray-500 dark:text-gray-400 file:mr-1.5 file:py-1 file:px-2.5 file:rounded-md file:border-0 file:text-xs file:font-medium file:bg-primary-50 file:text-primary-600 hover:file:bg-primary-100 dark:file:bg-gray-700 dark:file:text-gray-300"
                                        @change="handleMultipleFiles($event, 'service_history')">
                                    <div x-show="serviceHistoryCount > 0" class="flex items-center gap-2">
                                        <span class="text-xs text-green-600 dark:text-green-400">
                                            <i class="fas fa-check-circle"></i> <span x-text="serviceHistoryCount"></span> file(s) uploaded
                                        </span>
                                    </div>
                                    <p class="text-xs text-gray-400 mt-1">You can upload multiple service history documents</p>
                                </div>
                            </div>
                        </div>

                        @error('bill_book')
                        <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                        @error('customs_paper')
                        <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                        @error('tax_invoice')
                        <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                        @error('warranty_card')
                        <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                        @error('insurance_copy')
                        <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                        @error('yatayat_documents')
                        <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                        @error('service_history.*')
                        <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <!-- Status Card -->
                <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                    <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">Status</h3>
                    <label class="flex items-center space-x-3">
                        <input type="checkbox" name="is_active" value="1"
                            {{ old('is_active', $product->is_active ?? true) ? 'checked' : '' }}
                            class="w-5 h-5 rounded border-gray-300 text-primary-500 focus:ring-primary-500">
                        <span class="text-gray-700 dark:text-gray-300">Product is active</span>
                    </label>
                    <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">Inactive products won't appear in bill creation</p>
                </div>

                <!-- Actions -->
                <div class="space-y-3">
                    <button type="submit" class="w-full px-6 py-3 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors">
                        <i class="fas fa-save mr-2"></i> {{ isset($product) ? 'Update Product' : 'Save Product' }}
                    </button>
                    <a href="{{ route('products.index') }}" class="block text-center w-full px-6 py-3 border border-gray-200 dark:border-gray-600 text-gray-600 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                        Cancel
                    </a>
                </div>
            </div>
        </div>
    </form>
</div>

@push('styles')
<style>
    /* CKEditor wrapper styling */
    .ck-editor-wrapper {
        border: 1px solid #e5e7eb;
        border-radius: 0.5rem;
        overflow: hidden;
    }
    .ck.ck-editor__main>.ck-editor__editable {
        min-height: 250px;
    }
    /* Dark mode overrides */
    .dark .ck-editor-wrapper {
        border-color: #4b5563;
    }
    .dark .ck.ck-toolbar {
        background: #1f2937 !important;
        border-color: #4b5563 !important;
    }
    .dark .ck.ck-toolbar .ck-button {
        color: #d1d5db !important;
    }
    .dark .ck.ck-toolbar .ck-button:hover {
        background: #374151 !important;
    }
    .dark .ck.ck-editor__main>.ck-editor__editable {
        background: #374151 !important;
        color: #e5e7eb !important;
        border-color: #4b5563 !important;
    }
    .dark .ck.ck-editor__editable.ck-focused {
        border-color: {{ app_brand_primary_color() }} !important;
    }
    .dark .ck.ck-list__item .ck-button.ck-on {
        background: #4b5563 !important;
        color: #e5e7eb !important;
    }
    .dark .ck.ck-dropdown__panel {
        background: #1f2937 !important;
        border-color: #4b5563 !important;
    }
    .dark .ck.ck-list__item .ck-button:hover:not(.ck-disabled) {
        background: #374151 !important;
    }
    .dark .ck.ck-input {
        background: #374151 !important;
        color: #e5e7eb !important;
        border-color: #4b5563 !important;
    }
    .dark .ck.ck-labeled-field-view>.ck-labeled-field-view__input-wrapper>.ck-label {
        color: #9ca3af !important;
    }
    .dark .ck.ck-balloon-panel {
        background: #1f2937 !important;
        border-color: #4b5563 !important;
    }
    .dark .ck.ck-button.ck-on {
        background: #374151 !important;
        color: {{ app_brand_primary_color() }} !important;
    }
</style>
@endpush

@php
    $categoriesJson = $categories->map(function($c) {
        return ['id' => $c->id, 'parent_id' => $c->parent_id, 'name' => $c->name, 'level' => $c->level];
    })->values();
    $levelLabelsJson = $levelLabels ?? [];
    $existingCatId = old('category_id', isset($product) ? $product->category_id : null);
@endphp

@push('scripts')
<script src="https://cdn.ckeditor.com/ckeditor5/41.4.2/classic/ckeditor.js"></script>
<script>
function categorySelector() {
    const allCategories = @json($categoriesJson);
    const levelLabelsConfig = @json($levelLabelsJson);
    const defaultLabels = {0: 'Category', 1: 'Sub-category', 2: 'Type'};
    const existingCategoryId = @json($existingCatId);

    return {
        allCategories: allCategories,
        selections: {},
        finalCategoryId: existingCategoryId || '',

        init() {
            if (this.finalCategoryId) {
                this.populateFromExisting(this.finalCategoryId);
            }
        },

        getLevelLabel(level) {
            if (levelLabelsConfig[level] && levelLabelsConfig[level].trim() !== '') {
                return levelLabelsConfig[level];
            }
            return defaultLabels[level] || ('Level ' + level);
        },

        getCategoriesForLevel(level) {
            if (level === 0) {
                return this.allCategories.filter(c => c.level === 0);
            }
            const parentId = this.selections[level - 1];
            if (!parentId) return [];
            return this.allCategories.filter(c => c.parent_id == parentId);
        },

        hasChildren(catId) {
            return this.allCategories.some(c => c.parent_id == catId);
        },

        selectLevel(level, categoryId) {
            // Use a fresh object to trigger Alpine reactivity
            const newSelections = {};
            // Keep selections up to this level
            for (let i = 0; i < level; i++) {
                if (this.selections[i]) {
                    newSelections[i] = this.selections[i];
                }
            }
            // Set current level
            if (categoryId) {
                newSelections[level] = parseInt(categoryId);
            }
            this.selections = newSelections;

            // Final category is the deepest selected
            this.finalCategoryId = categoryId ? parseInt(categoryId) : this.findDeepestSelection();
        },

        findDeepestSelection() {
            let deepest = '';
            const levels = Object.keys(this.selections).map(Number).sort((a, b) => b - a);
            for (const level of levels) {
                if (this.selections[level]) {
                    return this.selections[level];
                }
            }
            return '';
        },

        populateFromExisting(catId) {
            const chain = [];
            let current = this.allCategories.find(c => c.id == catId);
            while (current) {
                chain.unshift({ level: current.level, id: current.id });
                current = current.parent_id
                    ? this.allCategories.find(c => c.id == current.parent_id)
                    : null;
            }
            const newSelections = {};
            chain.forEach(item => {
                newSelections[item.level] = item.id;
            });
            this.selections = newSelections;
        },

        get visibleLevels() {
            const levels = [0];
            let currentLevel = 0;
            while (true) {
                const selectedId = this.selections[currentLevel];
                if (!selectedId) break;
                const children = this.allCategories.filter(c => c.parent_id == selectedId);
                if (children.length === 0) break;
                currentLevel++;
                levels.push(currentLevel);
            }
            return levels;
        },

        getSelectedPath() {
            const parts = [];
            const levels = Object.keys(this.selections).map(Number).sort((a, b) => a - b);
            for (const level of levels) {
                const cat = this.allCategories.find(c => c.id == this.selections[level]);
                if (cat) parts.push(cat.name);
            }
            return parts.join(' > ') || '';
        }
    };
}

document.addEventListener('DOMContentLoaded', function() {
    ClassicEditor
        .create(document.querySelector('#description-editor'), {
            placeholder: 'Write a detailed product description...',
            toolbar: {
                items: [
                    'heading', '|',
                    'bold', 'italic', 'underline', 'strikethrough', '|',
                    'bulletedList', 'numberedList', '|',
                    'outdent', 'indent', '|',
                    'insertTable', '|',
                    'blockQuote', 'link', '|',
                    'undo', 'redo'
                ]
            },
            table: {
                contentToolbar: [
                    'tableColumn', 'tableRow', 'mergeTableCells',
                    'tableProperties', 'tableCellProperties'
                ]
            },
            heading: {
                options: [
                    { model: 'paragraph', title: 'Paragraph', class: 'ck-heading_paragraph' },
                    { model: 'heading1', view: 'h1', title: 'Heading 1', class: 'ck-heading_heading1' },
                    { model: 'heading2', view: 'h2', title: 'Heading 2', class: 'ck-heading_heading2' },
                    { model: 'heading3', view: 'h3', title: 'Heading 3', class: 'ck-heading_heading3' }
                ]
            }
        })
        .catch(error => {
            console.error('CKEditor init error:', error);
        });
});

function imageUpload() {
    return {
        imagePreview: null,
        hasExistingImage: {{ isset($product) && $product->image ? 'true' : 'false' }},
        existingImage: '{{ isset($product) && $product->image ? \Storage::url($product->image) : "" }}',
        
        previewImage(event) {
            const file = event.target.files[0];
            if (file) {
                if (file.size > 2 * 1024 * 1024) {
                    alert('Image size must be less than 2MB');
                    event.target.value = '';
                    return;
                }
                const reader = new FileReader();
                reader.onload = (e) => {
                    this.imagePreview = e.target.result;
                    this.hasExistingImage = false;
                };
                reader.readAsDataURL(file);
            }
        },
        
        removeImage() {
            this.imagePreview = null;
            this.hasExistingImage = false;
            const fileInputs = document.querySelectorAll('input[name="image"]');
            fileInputs.forEach(input => input.value = '');
        }
    }
}

function vehicleDocuments(config = {}) {
    return {
        documentsOpen: false,
        hasBillBook: config.hasBillBook || false,
        billBookUrl: config.billBookUrl || '',
        hasCustomsPaper: config.hasCustomsPaper || false,
        customsPaperUrl: config.customsPaperUrl || '',
        hasTaxInvoice: config.hasTaxInvoice || false,
        taxInvoiceUrl: config.taxInvoiceUrl || '',
        hasWarrantyCard: config.hasWarrantyCard || false,
        warrantyCardUrl: config.warrantyCardUrl || '',
        hasInsuranceCopy: config.hasInsuranceCopy || false,
        insuranceCopyUrl: config.insuranceCopyUrl || '',
        hasYatayatDocs: config.hasYatayatDocs || false,
        yatayatDocsUrl: config.yatayatDocsUrl || '',
        serviceHistoryCount: config.serviceHistoryCount || 0,
        
        // Initialize - check if any files exist and open accordion
        init() {
            // Check if there are any uploaded files
            if (this.hasBillBook || this.hasCustomsPaper || this.hasTaxInvoice || 
                this.hasWarrantyCard || this.hasInsuranceCopy || this.hasYatayatDocs || 
                this.serviceHistoryCount > 0) {
                this.documentsOpen = true;
            }
        },
        
        handleFileUpload(event, field) {
            const file = event.target.files[0];
            if (file) {
                if (file.size > 5 * 1024 * 1024) {
                    alert('File size must be less than 5MB');
                    event.target.value = '';
                    return;
                }
                // Update the corresponding has flag to show the uploaded status
                const hasField = 'has' + field.split('_').map(word => word.charAt(0).toUpperCase() + word.slice(1)).join('');
                if (this[hasField] !== undefined) {
                    this[hasField] = true;
                }
                // Open the accordion when a file is uploaded
                this.documentsOpen = true;
            }
        },
        
        handleMultipleFiles(event, field) {
            const files = Array.from(event.target.files);
            const validFiles = files.filter(file => file.size <= 5 * 1024 * 1024);
            
            if (validFiles.length !== files.length) {
                alert('Some files exceed 5MB limit and were skipped');
            }
            
            this.serviceHistoryCount += validFiles.length;
            // Open the accordion when files are uploaded
            if (validFiles.length > 0) {
                this.documentsOpen = true;
            }
        },
        
        removeFile(field) {
            // Mark as not uploaded (user wants to replace)
            const hasField = 'has' + field.split('_').map(word => word.charAt(0).toUpperCase() + word.slice(1)).join('');
            if (this[hasField] !== undefined) {
                this[hasField] = false;
            }
            
            // Clear the file input
            const input = document.querySelector(`input[name="${field}"]`);
            if (input) input.value = '';
            
            // Check if any files remain after removal
            this.checkIfAnyFilesRemain();
        },
        
        removeMultipleFile(index) {
            // This would be implemented if you want to remove individual service history files
            this.serviceHistoryCount--;
            this.checkIfAnyFilesRemain();
        },
        
        checkIfAnyFilesRemain() {
            // Check if there are still any uploaded files
            const hasAnyFiles = this.hasBillBook || this.hasCustomsPaper || this.hasTaxInvoice || 
                                this.hasWarrantyCard || this.hasInsuranceCopy || this.hasYatayatDocs || 
                                this.serviceHistoryCount > 0;
            
            // Only close if no files remain and user hasn't manually opened it
            if (!hasAnyFiles && !this.userManuallyOpened) {
                this.documentsOpen = false;
            }
        }
    };
}

// Yatayat and Insurance document handlers
function yatayatDocuments() {
    return {
        // Yatayat documents preview
        bluebookPreview: null,
        taxReceiptPreview: null,
        regCertPreview: null,
        routePermitPreview: null,
        numberPlatePreview: null,
        
        // Existing files flags
        hasBluebookCopy: {{ isset($product_items_yatayat_insurance) && $product_items_yatayat_insurance->bluebook_copy ? 'true' : 'false' }},
        hasTaxReceipt: {{ isset($product_items_yatayat_insurance) && $product_items_yatayat_insurance->tax_receipt ? 'true' : 'false' }},
        hasRegCert: {{ isset($product_items_yatayat_insurance) && $product_items_yatayat_insurance->registration_certificate ? 'true' : 'false' }},
        hasRoutePermit: {{ isset($product_items_yatayat_insurance) && $product_items_yatayat_insurance->route_permit_copy ? 'true' : 'false' }},
        hasNumberPlate: {{ isset($product_items_yatayat_insurance) && $product_items_yatayat_insurance->number_plate_photo ? 'true' : 'false' }},
        
        previewDocument(event, field) {
            const file = event.target.files[0];
            if (file) {
                if (file.size > 5 * 1024 * 1024) {
                    alert('File size must be less than 5MB');
                    event.target.value = '';
                    return;
                }
                
                // Only preview images, not PDFs
                if (file.type.startsWith('image/')) {
                    const reader = new FileReader();
                    reader.onload = (e) => {
                        const previewField = field + 'Preview';
                        this[previewField] = e.target.result;
                    };
                    reader.readAsDataURL(file);
                }
                
                // Update the corresponding has flag
                const hasField = 'has' + field.split('_').map(word => 
                    word.charAt(0).toUpperCase() + word.slice(1)
                ).join('');
                if (this[hasField] !== undefined) {
                    this[hasField] = true;
                }
            }
        },
        
        removeDocument(field) {
            // Clear the preview
            const previewField = field + 'Preview';
            this[previewField] = null;
            
            // Update the has flag
            const hasField = 'has' + field.split('_').map(word => 
                word.charAt(0).toUpperCase() + word.slice(1)
            ).join('');
            if (this[hasField] !== undefined) {
                this[hasField] = false;
            }
            
            // Clear the file input
            const input = document.querySelector(`input[name="${field}"]`);
            if (input) input.value = '';
        }
    };
}

function insuranceHelper() {
    return {
        calculateDaysRemaining(expiryDate) {
            if (!expiryDate) return null;
            const today = new Date();
            const expiry = new Date(expiryDate);
            const diffTime = expiry - today;
            const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));
            return diffDays > 0 ? diffDays : 0;
        },
        
        isExpired(expiryDate) {
            if (!expiryDate) return false;
            const today = new Date();
            const expiry = new Date(expiryDate);
            return expiry < today;
        },
        
        getStatusColor(expiryDate) {
            if (!expiryDate) return 'gray';
            if (this.isExpired(expiryDate)) return 'red';
            const daysRemaining = this.calculateDaysRemaining(expiryDate);
            if (daysRemaining <= 30) return 'yellow';
            return 'green';
        }
    };
}
</script>
@endpush
@endsection
