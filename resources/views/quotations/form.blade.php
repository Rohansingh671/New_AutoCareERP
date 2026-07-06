@extends('layouts.app')

@section('title', isset($quotation) ? 'Edit Quotation' : 'New Quotation')

@section('content')
<div x-data="quotationForm()" class="space-y-6">
    <!-- Header -->
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-white">{{ isset($quotation) ? 'Edit Quotation' : 'Create New Quotation' }}</h1>
            <p class="text-gray-500 dark:text-gray-400">{{ isset($quotation) ? 'Update quotation details' : 'Create a new quotation for customer' }}</p>
        </div>
        <a href="{{ route('quotations.index') }}" class="px-4 py-2 text-gray-600 hover:text-gray-800 dark:text-gray-400 dark:hover:text-gray-200">
            <i class="fas fa-arrow-left mr-2"></i> Back to Quotations
        </a>
    </div>

    <form action="{{ isset($quotation) ? route('quotations.update', $quotation) : route('quotations.store') }}" method="POST" class="space-y-6">
        @csrf
        @if(isset($quotation))
        @method('PUT')
        @endif

        <!-- Customer Details -->
        <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">Customer Details</h3>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                <div x-data="quotationCustomerAutocomplete()" class="relative">
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Customer Name *</label>
                    <input type="text" name="customer_name" x-model="customerNameInput" @input.debounce.300ms="onCustomerInput()" @focus="showDropdown = customerNameInput.length >= 2 && results.length > 0" @keydown.escape="showDropdown = false" required
                           class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-transparent dark:bg-gray-700 dark:text-white"
                           placeholder="Type to search customers..." autocomplete="off">
                    <input type="hidden" name="customer_id" x-model="customerId">
                    <div x-show="showDropdown && results.length > 0" @click.outside="showDropdown = false" x-cloak
                         class="absolute z-50 left-0 right-0 mt-1 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-lg shadow-lg max-h-48 overflow-y-auto">
                        <template x-for="c in results" :key="c.id">
                            <button type="button" @click="selectCustomer(c)"
                                    class="w-full text-left px-4 py-2 hover:bg-primary-50 dark:hover:bg-gray-700 border-b border-gray-100 dark:border-gray-700 last:border-0">
                                <div class="text-sm font-medium text-gray-800 dark:text-white" x-text="c.name"></div>
                                <div class="text-xs text-gray-500 dark:text-gray-400">
                                    <span x-show="c.phone" x-text="c.phone"></span>
                                    <span x-show="c.tax_number || c.pan_number || c.vat_number">
                                        | PAN/VAT: <span x-text="c.tax_number || c.pan_number || c.vat_number"></span>
                                    </span>
                                </div>
                            </button>
                        </template>
                    </div>
                    @error('customer_name')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Phone</label>
                    <input type="tel" name="customer_phone" value="{{ old('customer_phone', $quotation->customer_phone ?? '') }}"
                           class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-transparent dark:bg-gray-700 dark:text-white"
                           placeholder="Phone number">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Address</label>
                    <input type="text" name="customer_address" value="{{ old('customer_address', $quotation->customer_address ?? '') }}"
                           class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-transparent dark:bg-gray-700 dark:text-white"
                           placeholder="Address">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Email</label>
                    <input type="email" name="customer_email" value="{{ old('customer_email', $quotation->customer_email ?? '') }}"
                           class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-transparent dark:bg-gray-700 dark:text-white"
                           placeholder="Email address">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">PAN Number</label>
                    <input type="text" name="customer_pan" value="{{ old('customer_pan', $quotation->customer_pan ?? '') }}"
                           class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-transparent dark:bg-gray-700 dark:text-white"
                           pattern="\d{9}" maxlength="9" placeholder="9-digit PAN (IRD)">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">VAT Number</label>
                    <input type="text" name="customer_vat" value="{{ old('customer_vat', $quotation->customer_vat ?? '') }}"
                           class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-transparent dark:bg-gray-700 dark:text-white"
                           maxlength="15" placeholder="VAT Registration No.">
                </div>
            </div>
        </div>

        <!-- Quotation Details -->
        <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">Quotation Details</h3>
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Quotation Number</label>
                    <input type="text" name="quotation_number" value="{{ old('quotation_number', $quotation->quotation_number ?? $nextQuotationNumber ?? '') }}"
                           class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-gray-50 dark:bg-gray-700 dark:text-white" readonly>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Quotation Date *</label>
                    <x-date-input name="quotation_date" :value="old('quotation_date', isset($quotation) ? $quotation->quotation_date->toDateString() : date('Y-m-d'))" required />
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Valid Until</label>
                    <x-date-input name="valid_until" :value="old('valid_until', isset($quotation) && $quotation->valid_until ? $quotation->valid_until->toDateString() : date('Y-m-d', strtotime('+7 days')))" />
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Status</label>
                    <select name="status" class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-transparent dark:bg-gray-700 dark:text-white">
                        <option value="draft" {{ old('status', $quotation->status ?? 'draft') === 'draft' ? 'selected' : '' }}>Draft</option>
                        <option value="sent" {{ old('status', $quotation->status ?? '') === 'sent' ? 'selected' : '' }}>Sent</option>
                    </select>
                </div>
            </div>
        </div>

        <!-- Items -->
        <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white">Items</h3>
                <button type="button" @click="addItem()" class="px-4 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors">
                    <i class="fas fa-plus mr-2"></i> Add Item
                </button>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="text-left text-sm text-gray-500 dark:text-gray-400 border-b dark:border-gray-700">
                            <th class="pb-3 font-medium w-12 text-center">S. No</th>
                            <th class="pb-3 font-medium">Category &amp; Product</th>
                            <th class="pb-3 font-medium w-32">HS Code</th>
                            <th class="pb-3 font-medium w-20 text-center">Qty</th>
                            <th class="pb-3 font-medium w-32 text-right">Rate Excl. VAT</th>
                            <th class="pb-3 font-medium w-36 text-right">Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        <template x-for="(item, index) in items" :key="index">
                            <tr class="border-b border-gray-100 dark:border-gray-700">
                                <td class="py-3 pr-3 align-top text-center text-sm text-gray-500 dark:text-gray-400" x-text="index + 1"></td>
                                <td class="py-3 pr-3 align-top">
                                    @include('partials.product-picker-cell')
                                </td>
                                <td class="py-3 pr-3 align-top">
                                    <div class="w-full px-3 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-gray-50 dark:bg-gray-700/60 text-sm text-gray-800 dark:text-white"
                                         x-text="item.hs_code || '—'"></div>
                                    <input type="hidden" :name="'items['+index+'][description]'" x-model="item.description">
                                </td>
                                <td class="py-3 pr-3 align-top text-center">
                                    <input type="number" :name="'items['+index+'][quantity]'" x-model="item.quantity" @input="calculateTotal(index)" min="1"
                                           class="w-20 px-3 py-2 border border-gray-200 dark:border-gray-600 rounded-lg text-center focus:ring-2 focus:ring-primary-500 focus:border-transparent dark:bg-gray-700 dark:text-white">
                                </td>
                                <td class="py-3 pr-3 align-top">
                                    <input type="number" :name="'items['+index+'][unit_price]'" x-model="item.unit_price" @input="calculateTotal(index)" step="0.01"
                                           class="w-full px-3 py-2 border border-gray-200 dark:border-gray-600 rounded-lg text-right focus:ring-2 focus:ring-primary-500 focus:border-transparent dark:bg-gray-700 dark:text-white">
                                </td>
                                <td class="py-3 pr-3 align-top text-right">
                                    <div class="font-semibold dark:text-white" x-text="'Rs. ' + item.total.toFixed(2)"></div>
                                    <input type="hidden" :name="'items['+index+'][total]'" x-model="item.total">
                                    <input type="hidden" :name="'items['+index+'][tax_rate]'" x-model="item.tax_rate">
                                    <button type="button" @click="removeItem(index)" class="mt-2 inline-flex items-center gap-1 text-xs text-red-500 hover:text-red-600">
                                        <i class="fas fa-trash"></i> Remove
                                    </button>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>

            <div x-show="items.length === 0" class="text-center py-8 text-gray-500 dark:text-gray-400">
                <i class="fas fa-box-open text-4xl mb-3"></i>
                <p>No items added yet. Click "Add Item" to start.</p>
            </div>
        </div>

        <!-- Summary & Notes -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- Notes -->
            <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">Notes</h3>
                <textarea name="notes" rows="4"
                          class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-primary-500 focus:border-transparent dark:bg-gray-700 dark:text-white"
                          placeholder="Add any notes or terms...">{{ old('notes', $quotation->notes ?? '') }}</textarea>
            </div>

            <!-- Totals -->
            <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">Summary</h3>
                <div class="space-y-3">
                    <div class="flex justify-between">
                        <span class="text-gray-600 dark:text-gray-400">Subtotal</span>
                        <span class="font-medium dark:text-white" x-text="'Rs. ' + subtotal.toFixed(2)"></span>
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="text-gray-600 dark:text-gray-400">VAT Rate (%)</span>
                        <div class="flex items-center gap-2">
                            <input type="number" name="vat_rate" x-model="vatRate" @input="calculateGrandTotal()" step="0.01" min="0" max="100"
                                   class="w-20 px-3 py-1 border border-gray-200 dark:border-gray-600 rounded-lg text-right focus:ring-2 focus:ring-primary-500 focus:border-transparent dark:bg-gray-700 dark:text-white">
                            <span class="text-gray-500">%</span>
                        </div>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-600 dark:text-gray-400">VAT Amount</span>
                        <span class="font-medium dark:text-white" x-text="'Rs. ' + totalTax.toFixed(2)"></span>
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="text-gray-600 dark:text-gray-400">Discount</span>
                        <input type="number" name="discount_amount" x-model="discount" @input="calculateGrandTotal()" step="0.01"
                               class="w-24 px-3 py-1 border border-gray-200 dark:border-gray-600 rounded-lg text-right focus:ring-2 focus:ring-primary-500 focus:border-transparent dark:bg-gray-700 dark:text-white">
                    </div>
                    <div class="border-t dark:border-gray-700 pt-3 flex justify-between">
                        <span class="text-lg font-semibold text-gray-800 dark:text-white">Grand Total</span>
                        <span class="text-lg font-bold text-primary-500" x-text="'Rs. ' + grandTotal.toFixed(2)"></span>
                    </div>
                    <input type="hidden" name="subtotal" x-model="subtotal">
                    <input type="hidden" name="tax_amount" x-model="totalTax">
                    <input type="hidden" name="total_amount" x-model="grandTotal">
                </div>
            </div>
        </div>

        <!-- Actions -->
        <div class="flex justify-end space-x-4">
            <a href="{{ route('quotations.index') }}" class="px-6 py-3 border border-gray-200 dark:border-gray-600 text-gray-600 dark:text-gray-400 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                Cancel
            </a>
            <button type="submit" class="px-6 py-3 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors">
                <i class="fas fa-save mr-2"></i> {{ isset($quotation) ? 'Update Quotation' : 'Create Quotation' }}
            </button>
        </div>
    </form>
</div>

@include('partials.product-picker-scripts')

@push('scripts')
<script>
function quotationForm() {
    return {
        ...window.productPicker(@json($pickerCategories), @json($pickerProducts)),
        items: @json(old('items', $quotationItems ?? [])),
        discount: {{ old('discount_amount', $quotation->discount_amount ?? 0) }},
        vatRate: {{ old('vat_rate', $quotation->vat_rate ?? (auth()->user()->company->settings['default_vat_rate'] ?? 13)) }},
        subtotal: 0,
        totalTax: 0,
        grandTotal: 0,

        init() {
            this.normalizeItems();
            this.items.forEach((item) => this.initPickerItem(item));
            this.calculateGrandTotal();
        },

        normalizeItems() {
            const defaultTaxRate = parseFloat(this.vatRate) || 0;
            this.items = this.items.map((item) => {
                const quantity = parseFloat(item.quantity) || 0;
                const unitPrice = parseFloat(item.unit_price) || 0;
                const productId = item.product_id ? String(item.product_id) : '';
                const productMeta = this.pkProduct(productId);
                const vatType = item.vat_type || (productMeta ? productMeta.vat_type : '');
                const productName = item.product_name || (productMeta ? productMeta.name : '');

                return {
                    ...item,
                    product_id: productId,
                    category_path: Array.isArray(item.category_path) ? item.category_path : [],
                    category_id: item.category_id ? String(item.category_id) : '',
                    description: item.description ?? '',
                    category_name: item.category_name || '',
                    vat_type: vatType,
                    product_name: productName,
                    quantity: quantity || 1,
                    unit_price: unitPrice,
                    tax_rate: item.tax_rate !== undefined && item.tax_rate !== null && item.tax_rate !== ''
                        ? parseFloat(item.tax_rate)
                        : defaultTaxRate,
                    total: quantity * unitPrice,
                };
            });
        },

        addItem() {
            this.items.push({
                product_id: '',
                category_path: [],
                category_id: '',
                product_name: '',
                description: '',
                category_name: '',
                vat_type: '',
                quantity: 1,
                unit_price: 0,
                tax_rate: parseFloat(this.vatRate) || 0,
                total: 0
            });
        },

        removeItem(index) {
            this.items.splice(index, 1);
            this.calculateGrandTotal();
        },

        // Picker hook: a product was chosen — pull its price / vat.
        onPickerProductSelected(item, index, prod) {
            if (!prod) {
                this.onPickerProductCleared(item);
                return;
            }
            item.unit_price = parseFloat(prod.selling_price) || 0;
            item.vat_type = prod.vat_type || '';
            item.tax_rate = parseFloat(this.vatRate) || 0;
            this.calculateGrandTotal();
        },

        // Picker hook: product cleared — reset the derived fields.
        onPickerProductCleared(item) {
            item.unit_price = 0;
            item.vat_type = '';
            this.calculateGrandTotal();
        },

        calculateTotal(index) {
            const item = this.items[index];
            // Amount = Qty × Rate (no per-item tax)
            item.total = item.quantity * item.unit_price;
            this.calculateGrandTotal();
        },

        calculateGrandTotal() {
            const rate = parseFloat(this.vatRate) || 0;
            this.items.forEach((item) => {
                item.tax_rate = rate;
            });

            this.subtotal = this.items.reduce((sum, item) => {
                const lineTotal = (parseFloat(item.quantity) || 0) * (parseFloat(item.unit_price) || 0);
                item.total = lineTotal;
                return sum + lineTotal;
            }, 0);
            this.totalTax = this.subtotal * rate / 100;
            this.grandTotal = this.subtotal + this.totalTax - this.discount;
        },

        isVatExempt(item) {
            const rate = parseFloat(item.tax_rate) || 0;
            const vatType = (item.vat_type || '').toLowerCase();
            return rate === 0 || ['exempt', 'zero_rated', 'non_taxable'].includes(vatType);
        },

        rateIncludingVat(item) {
            const baseRate = parseFloat(item.unit_price) || 0;
            const rate = this.isVatExempt(item) ? 0 : (parseFloat(item.tax_rate) || 0);
            return baseRate + (baseRate * rate / 100);
        }
    }
}

function quotationCustomerAutocomplete() {
    return {
        customerNameInput: {!! json_encode(old('customer_name', $quotation->customer_name ?? '')) !!},
        customerId: {!! json_encode(old('customer_id', '')) !!},
        results: [],
        showDropdown: false,

        onCustomerInput() {
            this.customerId = '';
            this.searchCustomers();
        },

        async searchCustomers() {
            const searchTerm = (this.customerNameInput || '').trim();
            if (searchTerm.length < 2) {
                this.results = [];
                this.showDropdown = false;
                return;
            }

            try {
                const response = await fetch(`{{ route('quotations.customers.search') }}?q=${encodeURIComponent(searchTerm)}`);
                this.results = await response.json();
                this.showDropdown = this.results.length > 0;
            } catch (error) {
                this.results = [];
                this.showDropdown = false;
            }
        },

        selectCustomer(customer) {
            this.customerNameInput = customer.name;
            this.customerId = customer.id;
            this.showDropdown = false;

            const form = this.$el.closest('form');
            if (!form) {
                return;
            }

            const phoneInput = form.querySelector('[name="customer_phone"]');
            const addressInput = form.querySelector('[name="customer_address"]');
            const emailInput = form.querySelector('[name="customer_email"]');
            const panInput = form.querySelector('[name="customer_pan"]');
            const vatInput = form.querySelector('[name="customer_vat"]');

            if (phoneInput && customer.phone) phoneInput.value = customer.phone;
            const address = customer.present_address || customer.address;
            if (addressInput && address) addressInput.value = address;
            if (emailInput && customer.email) emailInput.value = customer.email;
            if (panInput && customer.pan_number) panInput.value = customer.pan_number;
            if (vatInput && customer.vat_number) vatInput.value = customer.vat_number;
        }
    }
}
</script>
@endpush
@endsection