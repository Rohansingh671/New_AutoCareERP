@extends('layouts.app')

@section('title', isset($recurring) ? 'Edit Recurring Invoice' : 'Create Recurring Invoice')

@section('content')
<div class="space-y-6" x-data="recurringForm()">
    <!-- Header -->
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-white">{{ isset($recurring) ? 'Edit Recurring Invoice' : 'Create Recurring Invoice' }}</h1>
            <p class="text-gray-500 dark:text-gray-400">{{ isset($recurring) ? 'Update recurring invoice schedule' : 'Set up automated recurring billing' }}</p>
        </div>
        <a href="{{ route('recurring-invoices.index') }}" class="px-4 py-2 text-gray-600 hover:text-gray-800 dark:text-white">
            <i class="fas fa-arrow-left mr-2"></i> Back
        </a>
    </div>

    <form action="{{ isset($recurring) ? route('recurring-invoices.update', $recurring) : route('recurring-invoices.store') }}" method="POST" class="space-y-6">
        @csrf
        @if(isset($recurring))
        @method('PUT')
        @endif

        <!-- Customer Details -->
        <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">Customer Details</h3>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Customer Name *</label>
                    <input type="text" name="customer_name" value="{{ old('customer_name', $recurring->customer_name ?? '') }}" required
                           class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                           placeholder="Customer name">
                    @error('customer_name')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">PAN Number</label>
                    <input type="text" name="customer_pan" value="{{ old('customer_pan', $recurring->customer_pan ?? '') }}"
                           class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                           placeholder="PAN Number">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Phone</label>
                    <input type="tel" name="customer_phone" value="{{ old('customer_phone', $recurring->customer_phone ?? '') }}"
                           class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                           placeholder="Phone number">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Address</label>
                    <input type="text" name="customer_address" value="{{ old('customer_address', $recurring->customer_address ?? '') }}"
                           class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                           placeholder="Customer address">
                </div>
            </div>
        </div>

        <!-- Schedule -->
        <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">Schedule</h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Frequency *</label>
                    <select name="frequency" required
                            class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                        <option value="weekly" {{ old('frequency', $recurring->frequency ?? '') === 'weekly' ? 'selected' : '' }}>Weekly</option>
                        <option value="monthly" {{ old('frequency', $recurring->frequency ?? 'monthly') === 'monthly' ? 'selected' : '' }}>Monthly</option>
                        <option value="quarterly" {{ old('frequency', $recurring->frequency ?? '') === 'quarterly' ? 'selected' : '' }}>Quarterly</option>
                        <option value="yearly" {{ old('frequency', $recurring->frequency ?? '') === 'yearly' ? 'selected' : '' }}>Yearly</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">First/Next Invoice Date *</label>
                    <x-date-input name="next_invoice_date" :value="old('next_invoice_date', isset($recurring) ? $recurring->next_invoice_date->toDateString() : date('Y-m-d'))" required />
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
                            <th class="px-4 py-3 font-medium dark:text-white">Description</th>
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
                                    <input type="text" :name="'items['+index+'][description]'" x-model="item.description" required
                                           class="w-full px-3 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white text-sm focus:ring-2 focus:ring-primary-500 focus:border-transparent" placeholder="Description">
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

        <!-- Notes -->
        <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Notes</label>
            <textarea name="notes" rows="3" class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                      placeholder="Additional notes for generated invoices">{{ old('notes', $recurring->notes ?? '') }}</textarea>
        </div>

        <!-- Submit -->
        <div class="flex justify-end gap-3">
            <a href="{{ route('recurring-invoices.index') }}" class="px-6 py-2 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">Cancel</a>
            <button type="submit" class="px-6 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors">
                <i class="fas fa-save mr-2"></i> {{ isset($recurring) ? 'Update' : 'Create' }} Recurring Invoice
            </button>
        </div>
    </form>
</div>

@php
    $existingItems = isset($recurring) ? $recurring->items->map(function($i) {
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
function recurringForm() {
    const existingItems = @json($existingItems);

    return {
        ...window.productPicker(@json($pickerCategories), @json($pickerProducts)),
        items: existingItems.length ? existingItems : [{ product_id: '', category_path: [], category_id: '', category_name: '', product_name: '', description: '', quantity: 1, rate: 0, tax_percent: 13, amount: 0 }],
        discountAmount: {{ old('discount_amount', $recurring->discount_amount ?? 0) }},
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
