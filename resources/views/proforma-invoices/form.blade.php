@extends('layouts.app')

@section('title', isset($proforma) ? 'Edit Proforma Invoice' : 'Create Proforma Invoice')

@section('content')
<div class="space-y-6" x-data="proformaForm()">
    <!-- Header -->
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-white">{{ isset($proforma) ? 'Edit Proforma Invoice' : 'Create Proforma Invoice' }}</h1>
            <p class="text-gray-500 dark:text-gray-400">{{ isset($proforma) ? 'Update proforma invoice details' : 'Create a new proforma invoice' }}</p>
        </div>
        <a href="{{ route('proforma-invoices.index') }}" class="px-4 py-2 text-gray-600 hover:text-gray-800 dark:text-white">
            <i class="fas fa-arrow-left mr-2"></i> Back
        </a>
    </div>

    <form action="{{ isset($proforma) ? route('proforma-invoices.update', $proforma) : route('proforma-invoices.store') }}" method="POST" class="space-y-6">
        @csrf
        @if(isset($proforma))
        @method('PUT')
        @endif

        <!-- Customer Details -->
        <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">Customer Details</h3>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Customer Name *</label>
                    <input type="text" name="customer_name" value="{{ old('customer_name', $proforma->customer_name ?? '') }}" required
                           class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                           placeholder="Enter customer name">
                    @error('customer_name')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">PAN Number</label>
                    <input type="text" name="customer_pan" value="{{ old('customer_pan', $proforma->customer_pan ?? '') }}"
                           class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                           placeholder="PAN Number">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Phone</label>
                    <input type="tel" name="customer_phone" value="{{ old('customer_phone', $proforma->customer_phone ?? '') }}"
                           class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                           placeholder="Phone number">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Address</label>
                    <input type="text" name="customer_address" value="{{ old('customer_address', $proforma->customer_address ?? '') }}"
                           class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                           placeholder="Customer address">
                </div>
            </div>
        </div>

        <!-- Proforma Details -->
        <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">Proforma Details</h3>
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Proforma Number</label>
                    <input type="text" value="{{ $proforma->proforma_number ?? $nextNumber ?? '' }}" 
                           class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-gray-50 dark:bg-gray-600 text-gray-800 dark:text-white" readonly>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Issue Date *</label>
                    <x-date-input name="issue_date" :value="old('issue_date', isset($proforma) ? $proforma->issue_date->toDateString() : date('Y-m-d'))" required />
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Valid Until</label>
                    <x-date-input name="valid_until" :value="old('valid_until', isset($proforma) && $proforma->valid_until ? $proforma->valid_until->toDateString() : '')" />
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Status *</label>
                    <select name="status" required
                            class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                        <option value="draft" {{ old('status', $proforma->status ?? 'draft') === 'draft' ? 'selected' : '' }}>Draft</option>
                        <option value="sent" {{ old('status', $proforma->status ?? '') === 'sent' ? 'selected' : '' }}>Sent</option>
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
                    <thead class="bg-gray-50 dark:bg-gray-700">
                        <tr class="text-left text-sm text-gray-500 dark:text-gray-400">
                            <th class="px-4 py-3 font-medium dark:text-white w-80">Category &amp; Product</th>
                            <th class="px-4 py-3 font-medium dark:text-white w-32">HS Code</th>
                            <th class="px-4 py-3 font-medium dark:text-white w-24">Qty</th>
                            <th class="px-4 py-3 font-medium dark:text-white w-28">Rate</th>
                            <th class="px-4 py-3 font-medium dark:text-white w-24">Tax %</th>
                            <th class="px-4 py-3 font-medium dark:text-white w-28">Amount</th>
                            <th class="px-4 py-3 font-medium dark:text-white w-16"></th>
                        </tr>
                    </thead>
                    <tbody>
                        <template x-for="(item, index) in items" :key="index">
                            <tr class="border-b border-gray-100 dark:border-gray-700">
                                <td class="px-4 py-3">
                                    @include('partials.product-picker-cell')
                                </td>
                                <td class="px-4 py-3">
                                    <div class="w-full px-3 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-gray-50 dark:bg-gray-700/60 text-sm text-gray-800 dark:text-white"
                                         x-text="item.hs_code || '—'"></div>
                                    <input type="hidden" :name="'items['+index+'][description]'" x-model="item.description">
                                </td>
                                <td class="px-4 py-3">
                                    <input type="number" :name="'items['+index+'][quantity]'" x-model="item.quantity" @input="calcLine(index)" step="0.01" min="0.01" required
                                           class="w-full px-3 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white text-sm focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                                </td>
                                <td class="px-4 py-3">
                                    <input type="number" :name="'items['+index+'][rate]'" x-model="item.rate" @input="calcLine(index)" step="0.01" min="0" required
                                           class="w-full px-3 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white text-sm focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                                </td>
                                <td class="px-4 py-3">
                                    <input type="number" :name="'items['+index+'][tax_percent]'" x-model="item.tax_percent" @input="calcLine(index)" step="0.01" min="0" max="100"
                                           class="w-full px-3 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white text-sm focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                                </td>
                                <td class="px-4 py-3">
                                    <span class="text-gray-800 dark:text-white font-medium" x-text="'Rs. ' + parseFloat(item.amount || 0).toFixed(2)"></span>
                                </td>
                                <td class="px-4 py-3">
                                    <button type="button" @click="removeItem(index)" x-show="items.length > 1" class="p-2 text-red-500 hover:bg-red-50 dark:hover:bg-red-900/20 rounded-lg">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>

            <!-- Totals -->
            <div class="mt-6 flex justify-end">
                <div class="w-full max-w-sm space-y-3">
                    <div class="flex justify-between text-gray-600 dark:text-gray-400">
                        <span>Subtotal</span>
                        <span x-text="'Rs. ' + subtotal.toFixed(2)"></span>
                    </div>
                    <div class="flex justify-between items-center text-gray-600 dark:text-gray-400">
                        <span>Discount</span>
                        <input type="number" name="discount_amount" x-model="discountAmount" @input="calcTotals()" step="0.01" min="0"
                               class="w-32 px-3 py-1 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white text-sm text-right focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                    </div>
                    <div class="flex justify-between text-gray-600 dark:text-gray-400">
                        <span>Tax</span>
                        <span x-text="'Rs. ' + taxAmount.toFixed(2)"></span>
                    </div>
                    <div class="flex justify-between text-lg font-bold text-gray-800 dark:text-white border-t border-gray-200 dark:border-gray-600 pt-3">
                        <span>Total</span>
                        <span x-text="'Rs. ' + totalAmount.toFixed(2)"></span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Notes & Terms -->
        <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Notes</label>
                    <textarea name="notes" rows="3" class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                              placeholder="Internal notes">{{ old('notes', $proforma->notes ?? '') }}</textarea>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Terms & Conditions</label>
                    <textarea name="terms" rows="3" class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                              placeholder="Terms and conditions">{{ old('terms', $proforma->terms ?? '') }}</textarea>
                </div>
            </div>
        </div>

        <!-- Submit -->
        <div class="flex justify-end gap-3">
            <a href="{{ route('proforma-invoices.index') }}" class="px-6 py-2 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">Cancel</a>
            <button type="submit" class="px-6 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors">
                <i class="fas fa-save mr-2"></i> {{ isset($proforma) ? 'Update' : 'Create' }} Proforma
            </button>
        </div>
    </form>
</div>

@php
    $existingItems = isset($proforma) ? $proforma->items->map(function($i) {
        return [
            'product_id' => $i->product_id ?? '',
            'category_path' => [],
            'category_id' => '',
            'category_name' => '',
            'product_name' => '',
            'description' => $i->description,
            'quantity' => $i->quantity,
            'rate' => $i->rate,
            'tax_percent' => $i->tax_percent,
            'amount' => $i->amount,
        ];
    })->values()->toArray() : [];
@endphp
@include('partials.product-picker-scripts')
<script>
function proformaForm() {
    const existingItems = @json($existingItems);

    return {
        ...window.productPicker(@json($pickerCategories), @json($pickerProducts)),
        items: existingItems.length ? existingItems : [{ product_id: '', category_path: [], category_id: '', category_name: '', product_name: '', description: '', quantity: 1, rate: 0, tax_percent: 13, amount: 0 }],
        discountAmount: {{ old('discount_amount', $proforma->discount_amount ?? 0) }},
        subtotal: 0,
        taxAmount: 0,
        totalAmount: 0,

        init() {
            this.items.forEach((item) => this.initPickerItem(item));
            this.calcTotals();
        },

        addItem() {
            this.items.push({ product_id: '', category_path: [], category_id: '', category_name: '', product_name: '', description: '', quantity: 1, rate: 0, tax_percent: 13, amount: 0 });
        },

        removeItem(index) {
            this.items.splice(index, 1);
            this.calcTotals();
        },

        // Picker hook: product chosen — fill description + rate from the product.
        onPickerProductSelected(item, index, prod) {
            if (!prod) return;
            if (!item.description) item.description = prod.name || '';
            item.rate = parseFloat(prod.selling_price) || 0;
            this.calcLine(index);
        },

        calcLine(index) {
            const item = this.items[index];
            item.amount = parseFloat(item.quantity || 0) * parseFloat(item.rate || 0);
            this.calcTotals();
        },

        calcTotals() {
            this.subtotal = this.items.reduce((sum, i) => sum + parseFloat(i.amount || 0), 0);
            this.taxAmount = this.items.reduce((sum, i) => sum + (parseFloat(i.amount || 0) * parseFloat(i.tax_percent || 0) / 100), 0);
            this.totalAmount = this.subtotal + this.taxAmount - parseFloat(this.discountAmount || 0);
        }
    };
}
</script>
@endsection