@extends('layouts.app')

@section('title', isset($purchase) ? 'Edit Purchase' : 'New Purchase')

@section('content')
<div x-data="purchaseForm()" class="space-y-6">
    <!-- Header -->
    <div class="flex items-center justify-between">
        <div class="flex items-center space-x-4">
            <a href="{{ route('purchases.index') }}" class="p-2 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg transition-colors">
                <i class="fas fa-arrow-left text-gray-600 dark:text-gray-400"></i>
            </a>
            <div>
                <h1 class="text-2xl font-bold text-gray-800 dark:text-white">{{ isset($purchase) ? 'Edit Purchase' : 'New Purchase' }}</h1>
                <p class="text-gray-500 dark:text-gray-400">{{ isset($purchase) ? 'Update purchase order details' : 'Create a new purchase order' }}</p>
            </div>
        </div>
    </div>

    <!-- Form -->
    <form action="{{ isset($purchase) ? route('purchases.update', $purchase) : route('purchases.store') }}" method="POST">
        @csrf
        @if(isset($purchase))
        @method('PUT')
        @endif

        <div class="space-y-6">
            <!-- Supplier Details -->
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">Supplier Details</h3>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                    <div x-data="supplierAutocomplete()" class="relative">
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Supplier Name <span class="text-red-500">*</span></label>
                        <input type="text" name="supplier_name" x-model="supplierNameInput" @input.debounce.300ms="onSupplierInput()" @focus="showDropdown = supplierNameInput.length >= 2 && results.length > 0" @keydown.escape="showDropdown = false"
                               class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent @error('supplier_name') border-red-500 @enderror"
                               placeholder="Type to search suppliers..." required autocomplete="off">
                        <input type="hidden" name="supplier_id" x-model="supplierId">
                        <!-- Autocomplete Dropdown -->
                        <div x-show="showDropdown && results.length > 0" @click.outside="showDropdown = false" x-cloak
                             class="absolute z-50 left-0 right-0 mt-1 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-lg shadow-lg max-h-48 overflow-y-auto">
                            <template x-for="s in results" :key="s.id">
                                <button type="button" @click="selectSupplier(s)"
                                        class="w-full text-left px-4 py-2 hover:bg-primary-50 dark:hover:bg-gray-700 border-b border-gray-100 dark:border-gray-700 last:border-0">
                                    <div class="text-sm font-medium text-gray-800 dark:text-white" x-text="s.name"></div>
                                    <div class="text-xs text-gray-500 dark:text-gray-400">
                                        <span x-show="s.phone" x-text="s.phone"></span>
                                        <span x-show="s.pan_number"> | PAN: <span x-text="s.pan_number"></span></span>
                                    </div>
                                </button>
                            </template>
                        </div>
                        @error('supplier_name')
                        <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Contact Person</label>
                        <input type="text" name="supplier_contact" 
                               value="{{ old('supplier_contact', $purchase->supplier_contact ?? '') }}"
                               class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                               placeholder="Contact person name">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Phone</label>
                        <input type="text" name="supplier_phone" 
                               value="{{ old('supplier_phone', $purchase->supplier_phone ?? '') }}"
                               class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                               placeholder="Enter phone number">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Email</label>
                        <input type="email" name="supplier_email" 
                               value="{{ old('supplier_email', $purchase->supplier_email ?? '') }}"
                               class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                               placeholder="Enter email address">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">VAT/PAN Number</label>
                        <input type="text" name="supplier_gstin" 
                               value="{{ old('supplier_gstin', $purchase->supplier_gstin ?? '') }}"
                               class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                               placeholder="Enter VAT/PAN number">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Supplier PAN (IRD)</label>
                        <input type="text" name="supplier_pan" 
                               value="{{ old('supplier_pan', $purchase->supplier_pan ?? '') }}"
                               class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                               pattern="\d{9}" maxlength="9" placeholder="9-digit PAN (IRD)">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Invoice Number</label>
                        <input type="text" name="supplier_invoice" 
                               value="{{ old('supplier_invoice', $purchase->supplier_invoice ?? '') }}"
                               class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                               placeholder="Supplier's invoice number">
                    </div>
                    <div class="md:col-span-2 lg:col-span-3">
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Address</label>
                        <textarea name="supplier_address" rows="2"
                                  class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                                  placeholder="Enter supplier address">{{ old('supplier_address', $purchase->supplier_address ?? '') }}</textarea>
                    </div>
                </div>
            </div>

            <!-- Purchase Details -->
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">Purchase Details</h3>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Purchase Number</label>
                        <input type="text" name="purchase_number" 
                               value="{{ old('purchase_number', $purchase->purchase_number ?? $nextPurchaseNumber) }}"
                               class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-gray-50 dark:bg-gray-600 text-gray-800 dark:text-white"
                               readonly>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Purchase Date <span class="text-red-500">*</span></label>
                        <x-date-input name="purchase_date" :value="old('purchase_date', isset($purchase) ? $purchase->purchase_date->toDateString() : date('Y-m-d'))" required />
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Location <span class="text-red-500">*</span></label>
                        <select name="location_id" required class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent @error('location_id') border-red-500 @enderror">
                            <option value="">Select Location</option>
                            @foreach($locations ?? [] as $location)
                            <option value="{{ $location->id }}" {{ old('location_id', $purchase->location_id ?? ($location->is_default ? $location->id : '')) == $location->id ? 'selected' : '' }}>
                                {{ $location->name }}{{ $location->is_default ? ' (Default)' : '' }}
                            </option>
                            @endforeach
                        </select>
                        @error('location_id')
                        <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Status</label>
                        <select name="status" class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                            <option value="pending" {{ old('status', $purchase->status ?? 'pending') === 'pending' ? 'selected' : '' }}>Pending</option>
                            <option value="received" {{ old('status', $purchase->status ?? 'pending') === 'received' ? 'selected' : '' }}>Received</option>
                            <option value="cancelled" {{ old('status', $purchase->status ?? 'pending') === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Payment Status <span class="text-red-500">*</span></label>
                        <select name="payment_status" required class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                            <option value="unpaid" {{ old('payment_status', $purchase->payment_status ?? 'unpaid') === 'unpaid' ? 'selected' : '' }}>Unpaid</option>
                            <option value="partial" {{ old('payment_status', $purchase->payment_status ?? 'unpaid') === 'partial' ? 'selected' : '' }}>Partial</option>
                            <option value="paid" {{ old('payment_status', $purchase->payment_status ?? 'unpaid') === 'paid' ? 'selected' : '' }}>Paid</option>
                        </select>
                    </div>
                </div>
            </div>

            <!-- Items -->
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-semibold text-gray-800 dark:text-white">Purchase Items</h3>
                    <button type="button" @click="addItem()" 
                            class="px-4 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors text-sm">
                        <i class="fas fa-plus mr-2"></i> Add Item
                    </button>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full min-w-[1180px] table-fixed">
                        <thead class="bg-gray-50 dark:bg-gray-700">
                            <tr class="text-left text-sm text-gray-500 dark:text-gray-400">
                                <th class="px-4 py-3 font-medium dark:text-white w-80">Category &amp; Product</th>
                                <th class="px-4 py-3 font-medium w-32 dark:text-white">HS Code</th>
                                <th class="px-4 py-3 font-medium w-28">Qty</th>
                                <th class="px-4 py-3 font-medium w-28">Unit</th>
                                <th class="px-4 py-3 font-medium w-36">Cost Price</th>
                                <th class="px-4 py-3 font-medium w-28">Tax %</th>
                                <th class="px-4 py-3 font-medium w-36">Total</th>
                                <th class="px-4 py-3 font-medium w-16"></th>
                            </tr>
                        </thead>
                        <tbody>
                            <template x-for="(item, index) in items" :key="index">
                                <tr class="border-b border-gray-100 dark:border-gray-700">
                                    <td class="px-4 py-3 align-top">
                                        @include('partials.product-picker-cell')
                                    </td>
                                    <td class="px-4 py-3 align-top">
                                        <div class="w-full px-3 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-gray-50 dark:bg-gray-700/60 text-sm text-gray-800 dark:text-white"
                                             x-text="item.hs_code || '—'"></div>
                                        <input type="hidden" :name="'items[' + index + '][description]'" x-model="item.description">
                                    </td>
                                    <td class="px-4 py-3 align-top">
                                        <input type="number" :name="'items[' + index + '][quantity]'" 
                                               x-model="item.quantity" @input="calculateItemTotal(index)"
                                               min="1" step="0.01"
                                               class="w-full px-3 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                                    </td>
                                    <td class="px-4 py-3 align-top">
                                        <input type="text" :name="'items[' + index + '][unit]'" 
                                               x-model="item.unit"
                                               class="w-full px-3 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent text-sm">
                                    </td>
                                    <td class="px-4 py-3 align-top">
                                        <input type="number" :name="'items[' + index + '][unit_price]'" 
                                               x-model="item.cost_price" @input="calculateItemTotal(index)"
                                               min="0" step="0.01"
                                               class="w-full px-3 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                                    </td>
                                    <td class="px-4 py-3 align-top">
                                        <input type="number" :name="'items[' + index + '][tax_rate]'" 
                                               x-model="item.tax_rate" @input="calculateItemTotal(index)"
                                               min="0" max="100" step="0.01"
                                               class="w-full px-3 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                                    </td>
                                    <td class="px-4 py-3 align-top">
                                        <span class="block pt-2 font-medium text-gray-800 dark:text-white truncate" x-text="'Rs. ' + item.total.toFixed(2)"></span>
                                        <input type="hidden" :name="'items[' + index + '][total]'" :value="item.total">
                                    </td>
                                    <td class="px-4 py-3 align-top">
                                        <button type="button" @click="removeItem(index)" 
                                                class="p-2 text-red-500 hover:bg-red-50 dark:hover:bg-red-900/20 rounded-lg transition-colors"
                                                x-show="items.length > 1">
                                            <i class="fas fa-trash-alt"></i>
                                        </button>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>

                <div x-show="items.length === 0" class="text-center py-8">
                    <p class="text-gray-500 dark:text-gray-400">No items added yet. Click "Add Item" to start.</p>
                </div>
            </div>

            <!-- Notes & Summary Row -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <!-- Notes -->
                <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6">
                    <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">Notes</h3>
                    <textarea name="notes" rows="4"
                              class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                              placeholder="Add any notes about this purchase...">{{ old('notes', $purchase->notes ?? '') }}</textarea>
                </div>

                <!-- Summary -->
                <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6">
                    <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">Summary</h3>
                    <div class="space-y-3">
                        <div class="flex justify-between text-gray-600 dark:text-gray-400">
                            <span>Subtotal</span>
                            <span x-text="'Rs. ' + subtotal.toFixed(2)"></span>
                        </div>
                        <div class="flex justify-between text-gray-600 dark:text-gray-400">
                            <span>Tax</span>
                            <span x-text="'Rs. ' + totalTax.toFixed(2)"></span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="text-gray-600 dark:text-gray-400">Shipping</span>
                            <input type="number" name="shipping_cost" x-model="shippingCost" 
                                   @input="calculateTotals()"
                                   min="0" step="0.01"
                                   class="w-24 px-3 py-1 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent text-right">
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="text-gray-600 dark:text-gray-400">Discount</span>
                            <input type="number" name="discount" x-model="discount" 
                                   @input="calculateTotals()"
                                   min="0" step="0.01"
                                   class="w-24 px-3 py-1 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent text-right">
                        </div>
                        <div class="border-t pt-3 flex justify-between text-lg font-bold text-gray-800 dark:text-white">
                            <span>Grand Total</span>
                            <span x-text="'Rs. ' + grandTotal.toFixed(2)"></span>
                        </div>
                    </div>

                    <!-- Hidden inputs for totals -->
                    <input type="hidden" name="subtotal" :value="subtotal">
                    <input type="hidden" name="tax_amount" :value="totalTax">
                    <input type="hidden" name="total_amount" :value="grandTotal">
                </div>
            </div>

            <!-- Actions -->
            <div class="flex justify-end space-x-4">
                <a href="{{ route('purchases.index') }}" class="px-6 py-3 border border-gray-200 dark:border-gray-600 text-gray-600 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                    Cancel
                </a>
                <button type="submit" class="px-6 py-3 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors">
                    <i class="fas fa-save mr-2"></i> {{ isset($purchase) ? 'Update Purchase' : 'Create Purchase' }}
                </button>
            </div>
        </div>
    </form>
</div>

@push('scripts')
@include('partials.product-picker-scripts')
<script>
function purchaseForm() {
    return {
        ...window.productPicker(@json($pickerCategories), @json($pickerProducts)),
        items: @json($purchaseItems ?? []),
        discount: {{ old('discount', $purchase->discount ?? 0) }},
        shippingCost: {{ old('shipping_cost', $purchase->shipping_cost ?? 0) }},
        subtotal: 0,
        totalTax: 0,
        grandTotal: 0,

        init() {
            if (this.items.length === 0) {
                this.addItem();
            }
            this.items.forEach((item) => this.initPickerItem(item));
            this.$nextTick(() => {
                this.calculateTotals();
            });
        },

        addItem() {
            this.items.push({
                product_id: '',
                category_path: [],
                category_id: '',
                category_name: '',
                product_name: '',
                description: '',
                quantity: 1,
                unit: 'Pcs',
                cost_price: 0,
                tax_rate: 0,
                total: 0
            });
        },

        removeItem(index) {
            this.items.splice(index, 1);
            this.calculateTotals();
        },

        // Picker hook: product chosen — pull cost price / tax / unit.
        onPickerProductSelected(item, index, prod) {
            if (!prod) return;
            item.cost_price = parseFloat(prod.purchase_price) || 0;
            item.tax_rate = parseFloat(prod.tax_rate) || 0;
            item.unit = prod.unit || 'Pcs';
            this.calculateItemTotal(index);
        },
        
        calculateItemTotal(index) {
            const item = this.items[index];
            const baseTotal = item.quantity * item.cost_price;
            const taxAmount = baseTotal * (item.tax_rate / 100);
            item.total = baseTotal + taxAmount;
            this.calculateTotals();
        },
        
        calculateTotals() {
            this.subtotal = this.items.reduce((sum, item) => {
                return sum + (item.quantity * item.cost_price);
            }, 0);
            
            this.totalTax = this.items.reduce((sum, item) => {
                return sum + (item.quantity * item.cost_price * (item.tax_rate / 100));
            }, 0);
            
            this.grandTotal = this.subtotal + this.totalTax + parseFloat(this.shippingCost || 0) - parseFloat(this.discount || 0);
        }
    }
}

function supplierAutocomplete() {
    return {
        supplierNameInput: {!! json_encode(old('supplier_name', $purchase->supplier_name ?? '')) !!},
        supplierId: {!! json_encode(old('supplier_id', $purchase->supplier_id ?? '')) !!},
        results: [],
        showDropdown: false,

        onSupplierInput() {
            this.supplierId = '';
            this.searchSuppliers();
        },

        async searchSuppliers() {
            const searchTerm = (this.supplierNameInput || '').trim();
            if (searchTerm.length < 2) {
                this.results = [];
                this.showDropdown = false;
                return;
            }
            try {
                const res = await fetch(`{{ route('purchases.suppliers.search') }}?q=${encodeURIComponent(searchTerm)}`);
                this.results = await res.json();
                this.showDropdown = this.results.length > 0;
            } catch (e) {
                this.results = [];
                this.showDropdown = false; 
            }
        },

        selectSupplier(s) {
            this.supplierNameInput = s.name;
            this.supplierId = s.id;
            this.showDropdown = false;
            // Auto-fill other fields
            const form = this.$el.closest('form');
            const phoneInput = form.querySelector('[name="supplier_phone"]');
            const emailInput = form.querySelector('[name="supplier_email"]');
            const panInput = form.querySelector('[name="supplier_pan"]');
            const addressInput = form.querySelector('[name="supplier_address"]');
            if (phoneInput && s.phone) phoneInput.value = s.phone;
            if (emailInput && s.email) emailInput.value = s.email;
            if (panInput && s.pan_number) panInput.value = s.pan_number;
            if (addressInput && s.address) addressInput.value = s.address;
        }
    }
}
</script>
@endpush
@endsection