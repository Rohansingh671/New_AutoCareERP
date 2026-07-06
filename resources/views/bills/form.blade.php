@extends('layouts.app')

@section('title', isset($bill) && !isset($isDuplicate) ? 'Edit Bill' : 'Create Bill')

@section('content')
<div class="space-y-6" x-data="billForm()">
    <!-- Header -->
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-white">{{ isset($isDuplicate) ? 'Duplicate Bill' : (isset($bill) ? 'Edit Bill' : 'Create New Bill') }}</h1>
            <p class="text-gray-500 dark:text-gray-400">{{ isset($isDuplicate) ? 'Create a new bill from existing' : (isset($bill) ? 'Update bill details' : 'Create a new sales invoice') }}</p>
        </div>
        <a href="{{ route('bills.index') }}" class="px-4 py-2 text-gray-600 hover:text-gray-800 dark:text-white">
            <i class="fas fa-arrow-left mr-2"></i> Back to Bills
        </a>
    </div>

    <form action="{{ isset($bill) && !isset($isDuplicate) ? route('bills.update', $bill) : route('bills.store') }}" method="POST" class="space-y-6">
        @csrf
        @if(isset($bill) && !isset($isDuplicate))
        @method('PUT')
        @endif

        <!-- Customer Details -->
        <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">Customer Details</h3>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                <div x-data="customerAutocomplete()" class="relative">
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Customer Name *</label>
                    <input type="text" name="customer_name" x-model="customerNameInput" @input.debounce.300ms="searchCustomers()" @focus="showDropdown = customerNameInput.length >= 2 && results.length > 0" @keydown.escape="showDropdown = false" required
                           class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                           placeholder="Type to search customers..." autocomplete="off">
                    <input type="hidden" name="customer_id" x-model="customerId">
                    <!-- Autocomplete Dropdown -->
                    <div x-show="showDropdown && results.length > 0" @click.outside="showDropdown = false" x-cloak
                         class="absolute z-50 left-0 right-0 mt-1 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-lg shadow-lg max-h-48 overflow-y-auto">
                        <template x-for="c in results" :key="c.id">
                            <button type="button" @click="selectCustomer(c)"
                                    class="w-full text-left px-4 py-2 hover:bg-primary-50 dark:hover:bg-gray-700 border-b border-gray-100 dark:border-gray-700 last:border-0">
                                <div class="text-sm font-medium text-gray-800 dark:text-white" x-text="c.name"></div>
                                <div class="text-xs text-gray-500 dark:text-gray-400">
                                    <span x-show="c.phone" x-text="c.phone"></span>
                                    <span x-show="c.tax_number || c.pan_number || c.vat_number"> | PAN/VAT: <span x-text="c.tax_number || c.pan_number || c.vat_number"></span></span>
                                </div>
                            </button>
                        </template>
                    </div>
                    @error('customer_name')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Bill Name (if different)</label>
                    <input type="text" name="billing_name" value="{{ old('billing_name', $duplicateFrom->billing_name ?? $bill->billing_name ?? '') }}"
                           class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                           placeholder="Billing name for invoice">
                    @error('billing_name')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Phone</label>
                    <input type="tel" name="customer_phone" value="{{ old('customer_phone', $duplicateFrom->customer_phone ?? $bill->customer_phone ?? '') }}"
                           class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                           placeholder="Phone number">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Address</label>
                    <input type="text" name="customer_address" value="{{ old('customer_address', $duplicateFrom->customer_address ?? $bill->customer_address ?? '') }}"
                           class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                           placeholder="Address">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Email</label>
                    <input type="email" name="customer_email" value="{{ old('customer_email', $duplicateFrom->customer_email ?? $bill->customer_email ?? '') }}"
                           class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                           placeholder="Email address">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">PAN/VAT Number</label>
                    <input type="text" name="customer_tax_number" x-model="customerTaxNumber" value="{{ old('customer_tax_number', $duplicateFrom->customer_tax_number ?? $bill->customer_tax_number ?? $duplicateFrom->customer_pan ?? $bill->customer_pan ?? $duplicateFrom->customer_vat ?? $bill->customer_vat ?? '') }}"
                           maxlength="100"
                           class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                           placeholder="PAN/VAT or combined tax number">
                    @error('customer_tax_number')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>
            <!-- PAN Warning for bills > Rs. 5,000 -->
            <div x-show="grandTotal > 5000 && (!customerTaxNumber || customerTaxNumber.trim() === '')" x-cloak
                 class="mt-4 p-3 bg-yellow-50 dark:bg-yellow-900/20 border border-yellow-300 dark:border-yellow-700 rounded-lg flex items-center gap-3">
                <i class="fas fa-exclamation-triangle text-yellow-600 dark:text-yellow-400"></i>
                <span class="text-sm text-yellow-800 dark:text-yellow-300">{{ __('IRD requires PAN/VAT for bills exceeding Rs. 5,000. Please enter the customer\'s tax number.') }}</span>
            </div>
        </div>

        <!-- Bill Details -->
        <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">Bill Details</h3>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Bill Number</label>
                    <input type="text" name="bill_number" value="{{ old('bill_number', $bill->bill_number ?? $nextBillNumber ?? '') }}" 
                           class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-gray-50 dark:bg-gray-600 text-gray-800 dark:text-white" readonly>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Bill Date *</label>
                    <x-date-input name="bill_date" :value="old('bill_date', isset($bill) ? $bill->bill_date->toDateString() : date('Y-m-d'))" required />
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Due Date</label>
                    <x-date-input name="due_date" :value="old('due_date', isset($bill) && $bill->due_date ? $bill->due_date->toDateString() : '')" />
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
                        <tr class="text-left text-sm text-gray-500 dark:text-gray-400 border-b">
                            <th class="pb-3 font-medium w-12 text-center dark:text-white">S. No</th>
                            <th class="pb-3 font-medium dark:text-white">Category &amp; Product</th>
                            <th class="pb-3 font-medium w-32 dark:text-white">HS Code</th>
                            <th class="pb-3 font-medium w-20 text-center dark:text-white">Qty</th>
                            <th class="pb-3 font-medium w-32 text-right dark:text-white">Rate Excl. VAT</th>
                            <th class="pb-3 font-medium w-36 text-right dark:text-white">Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        <template x-for="(item, index) in items" :key="index">
                            <tr class="border-b border-gray-100 dark:border-gray-700">
                                <input type="hidden" :name="'items['+index+'][id]'" x-model="item.id">
                                <td class="py-3 pr-3 align-top text-center text-sm text-gray-500 dark:text-gray-400" x-text="index + 1"></td>
                                <td class="py-3 pr-3 align-top">
                                    <template x-if="isLockedItem(item)">
                                        <div class="w-full px-3 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-gray-50 dark:bg-gray-700/60 text-sm text-gray-800 dark:text-white">
                                            <div class="text-xs text-gray-500 dark:text-gray-400" x-text="item.category_name || 'Uncategorized'"></div>
                                            <div class="font-medium" x-text="item.product_name || '-'" ></div>
                                        </div>
                                    </template>
                                    <template x-if="!isLockedItem(item)">
                                        <div>
                                            @include('partials.product-picker-cell')
                                            <div class="mt-1 text-xs text-amber-600 dark:text-amber-400" x-show="!item.product_id && item.product_name">
                                                Saved product: <span class="font-medium" x-text="item.product_name"></span>
                                            </div>
                                        </div>
                                    </template>
                                    <template x-if="isLockedItem(item)">
                                        <div>
                                            <input type="hidden" :name="'items['+index+'][product_id]'" x-model="item.product_id">
                                            <input type="hidden" :name="'items['+index+'][product_name]'" x-model="item.product_name">
                                            <input type="hidden" :name="'items['+index+'][category_id]'" x-model="item.category_id">
                                            <input type="hidden" :name="'items['+index+'][category_name]'" x-model="item.category_name">
                                        </div>
                                    </template>
                                </td>
                                <td class="py-3 pr-3 align-top">
                                    <div class="w-full px-3 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-gray-50 dark:bg-gray-700/60 text-sm text-gray-800 dark:text-white"
                                         x-text="item.hs_code || '—'"></div>
                                    <input type="hidden" :name="'items['+index+'][description]'" x-model="item.description">
                                </td>
                                <td class="py-3 pr-3 align-top text-center">
                                    <template x-if="isLockedItem(item)">
                                        <div class="w-20 px-3 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-gray-50 dark:bg-gray-700/60 text-sm text-gray-800 dark:text-white text-center" x-text="formatStockQuantity(item.quantity)"></div>
                                    </template>
                                    <template x-if="!isLockedItem(item)">
                                        <div>
                                            <input type="number" :name="'items['+index+'][quantity]'" x-model="item.quantity" @input="calculateTotal(index)" min="1"
                                                   class="w-20 px-3 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-center text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                                            <div class="mt-1 text-xs text-gray-500 dark:text-gray-400" x-show="item.product_id">
                                                Stock: <span x-text="formatStockQuantity(item.stock_quantity)"></span>
                                            </div>
                                        </div>
                                    </template>
                                    <template x-if="isLockedItem(item)">
                                        <input type="hidden" :name="'items['+index+'][quantity]'" x-model="item.quantity">
                                    </template>
                                </td>
                                <td class="py-3 pr-3 align-top">
                                    <template x-if="isLockedItem(item)">
                                        <div class="w-full px-3 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-gray-50 dark:bg-gray-700/60 text-sm text-gray-800 dark:text-white text-right" x-text="formatCurrency(item.unit_price)"></div>
                                    </template>
                                    <template x-if="!isLockedItem(item)">
                                        <input type="number" :name="'items['+index+'][unit_price]'" x-model="item.unit_price" @input="calculateTotal(index)" step="0.01"
                                               class="w-full px-3 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-right text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                                    </template>
                                    <template x-if="isLockedItem(item)">
                                        <input type="hidden" :name="'items['+index+'][unit_price]'" x-model="item.unit_price">
                                    </template>
                                </td>
                                <td class="py-3 pr-3 align-top text-right">
                                    <template x-if="isLockedItem(item)">
                                        <div class="font-semibold" x-text="formatCurrency(item.total)"></div>
                                    </template>
                                    <template x-if="!isLockedItem(item)">
                                        <div class="font-semibold" x-text="'Rs. ' + item.total.toFixed(2)"></div>
                                    </template>
                                    <input type="hidden" :name="'items['+index+'][tax_rate]'" x-model="item.tax_rate">
                                    <input type="hidden" :name="'items['+index+'][total]'" x-model="item.total">
                                    <button type="button" @click="removeItem(index)" class="mt-2 inline-flex items-center gap-1 text-xs text-red-500 hover:text-red-600">
                                        <i class="fas fa-trash"></i>
                                        Remove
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

        <!-- Summary -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- Notes -->
            <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">Notes</h3>
                <textarea name="notes" rows="4"
                          class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                          placeholder="Add any notes or terms...">{{ old('notes', $duplicateFrom->notes ?? $bill->notes ?? ($defaultTerms ?? '')) }}</textarea>
            </div>

            <!-- Totals -->
            <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">Summary</h3>
                <div class="space-y-3">
                    <div class="flex justify-between">
                        <span class="text-gray-600 dark:text-gray-400">Total</span>
                        <span class="font-medium" x-text="'Rs. ' + subtotal.toFixed(2)"></span>
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="text-gray-600 dark:text-gray-400">Discount</span>
                        <input type="number" name="discount_amount" x-model="discount" @input="calculateGrandTotal()" step="0.01"
                               class="w-24 px-3 py-1 border border-gray-200 dark:border-gray-600 rounded-lg text-right bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-600 dark:text-gray-400">VAT Exempt Amount</span>
                        <span class="font-medium" x-text="'Rs. ' + vatExemptAmount.toFixed(2)"></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-600 dark:text-gray-400">Taxable Amount</span>
                        <span class="font-medium" x-text="'Rs. ' + taxableAmount.toFixed(2)"></span>
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="text-gray-600 dark:text-gray-400">VAT Rate (%)</span>
                        <div class="flex items-center gap-2">
                            <input type="number" name="vat_rate" x-model="vatRate" @input="calculateGrandTotal()" step="0.01" min="0" max="100"
                                   class="w-20 px-3 py-1 border border-gray-200 dark:border-gray-600 rounded-lg text-right bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                            <span class="text-gray-500">%</span>
                        </div>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-600 dark:text-gray-400">VAT</span>
                        <span class="font-medium" x-text="'Rs. ' + totalTax.toFixed(2)"></span>
                    </div>
                    <div class="border-t pt-3 flex justify-between">
                        <span class="text-lg font-semibold text-gray-800 dark:text-white">Grand Amount</span>
                        <span class="text-lg font-bold text-primary-500" x-text="'Rs. ' + grandTotal.toFixed(2)"></span>
                    </div>
                    <input type="hidden" name="subtotal" x-model="subtotal">
                    <input type="hidden" name="tax_amount" x-model="totalTax">
                    <input type="hidden" name="total_amount" x-model="grandTotal">
                </div>

                <div class="mt-6 space-y-3">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Payment Status</label>
                        <select name="payment_status" x-model="paymentStatus" @change="onPaymentStatusChange()"
                                class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                            <option value="unpaid">Unpaid</option>
                            <option value="partial">Partial</option>
                            <option value="paid">Paid</option>
                        </select>
                    </div>
                    <div x-show="paymentStatus !== 'unpaid'" x-transition>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Amount Paid</label>
                        <input type="number" name="paid_amount" x-model="paidAmount" @input="syncPaidToDownPayment()" step="0.01"
                               class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                    </div>
                </div>

                <div class="mt-6 space-y-3 border-t border-gray-100 dark:border-gray-700 pt-4">
                    <h4 class="text-sm font-semibold text-gray-700 dark:text-gray-300">Sales Details</h4>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                        <div>
                            <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1">Payment Method 1</label>
                            <select name="payment_method_1" x-model="paymentMethod1" @change="onPaymentMethodChange(1)" :disabled="paymentStatus === 'unpaid'" :class="{ 'opacity-60 cursor-not-allowed': paymentStatus === 'unpaid' }" class="w-full px-3 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-sm text-gray-800 dark:text-white">
                                <option value="">Select</option>
                                <option value="cash">Cash</option>
                                <option value="bank_transfer">Bank Transfer</option>
                                <option value="card">Card</option>
                                <option value="esewa">eSewa</option>
                                <option value="khalti">Khalti</option>
                                <option value="cheque">Cheque</option>
                            </select>
                            <div x-show="paymentMethod1" x-transition class="mt-2">
                                <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1">Amount</label>
                                <input type="number" name="payment_amount_1" x-model="paymentAmount1" @input="onPaymentAmountInput(1)" step="0.01" min="0" :disabled="paymentStatus === 'unpaid'" :class="{ 'opacity-60 cursor-not-allowed': paymentStatus === 'unpaid' }"
                                       class="w-full px-3 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-sm text-gray-800 dark:text-white"
                                       placeholder="0.00">
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1">Payment Method 2</label>
                            <select name="payment_method_2" x-model="paymentMethod2" @change="onPaymentMethodChange(2)" :disabled="paymentStatus === 'unpaid'" :class="{ 'opacity-60 cursor-not-allowed': paymentStatus === 'unpaid' }" class="w-full px-3 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-sm text-gray-800 dark:text-white">
                                <option value="">Select</option>
                                <option value="cash">Cash</option>
                                <option value="bank_transfer">Bank Transfer</option>
                                <option value="card">Card</option>
                                <option value="esewa">eSewa</option>
                                <option value="khalti">Khalti</option>
                                <option value="cheque">Cheque</option>
                            </select>
                            <div x-show="paymentMethod2" x-transition class="mt-2">
                                <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1">Amount</label>
                                <input type="number" name="payment_amount_2" x-model="paymentAmount2" @input="onPaymentAmountInput(2)" step="0.01" min="0" :disabled="paymentStatus === 'unpaid'" :class="{ 'opacity-60 cursor-not-allowed': paymentStatus === 'unpaid' }"
                                       class="w-full px-3 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-sm text-gray-800 dark:text-white"
                                       placeholder="0.00">
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1">Payment Method 3</label>
                            <select name="payment_method_3" x-model="paymentMethod3" @change="onPaymentMethodChange(3)" :disabled="paymentStatus === 'unpaid'" :class="{ 'opacity-60 cursor-not-allowed': paymentStatus === 'unpaid' }" class="w-full px-3 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-sm text-gray-800 dark:text-white">
                                <option value="">Select</option>
                                <option value="cash">Cash</option>
                                <option value="bank_transfer">Bank Transfer</option>
                                <option value="card">Card</option>
                                <option value="esewa">eSewa</option>
                                <option value="khalti">Khalti</option>
                                <option value="cheque">Cheque</option>
                            </select>
                            <div x-show="paymentMethod3" x-transition class="mt-2">
                                <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1">Amount</label>
                                <input type="number" name="payment_amount_3" x-model="paymentAmount3" @input="onPaymentAmountInput(3)" step="0.01" min="0" :disabled="paymentStatus === 'unpaid'" :class="{ 'opacity-60 cursor-not-allowed': paymentStatus === 'unpaid' }"
                                       class="w-full px-3 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-sm text-gray-800 dark:text-white"
                                       placeholder="0.00">
                            </div>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3 pt-2">
                        <div class="flex items-center justify-between text-sm">
                            <span class="text-gray-600 dark:text-gray-400">Total amount paid</span>
                            <span class="font-semibold dark:text-white" x-text="formatCurrency(paymentAmountTotal)"></span>
                        </div>
                        <div class="flex items-center justify-between text-sm">
                            <span class="text-gray-600 dark:text-gray-400">Due amount</span>
                            <span class="font-semibold text-red-600 dark:text-red-400" x-text="formatCurrency(paymentDueAmount)"></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- EMI Section -->
        <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white">
                    <i class="fas fa-calendar-alt mr-2 text-primary-500"></i>EMI / Installment Plan
                </h3>
                <label class="flex items-center space-x-3 cursor-pointer" x-show="paymentStatus !== 'paid'">
                    <input type="checkbox" name="has_emi" value="1" x-model="hasEmi" @change="onEmiToggle()"
                           class="w-5 h-5 rounded border-gray-300 text-primary-500 focus:ring-primary-500">
                    <span class="text-sm font-medium text-gray-700 dark:text-gray-300">Enable EMI</span>
                </label>
            </div>

            <!-- Blocked message when bill is fully paid -->
            <div x-show="paymentStatus === 'paid'" class="bg-green-50 dark:bg-green-900/20 rounded-lg p-4 border border-green-200 dark:border-green-800">
                <div class="flex items-start space-x-2">
                    <i class="fas fa-check-circle text-green-500 mt-0.5"></i>
                    <div class="text-sm text-green-700 dark:text-green-300">
                        <p class="font-medium">Bill is fully paid - EMI is not applicable.</p>
                        <p class="mt-1 text-green-600 dark:text-green-400">EMI plans can only be created for unpaid or partially paid bills.</p>
                    </div>
                </div>
            </div>

            <!-- Partial payment info -->
            <div x-show="paymentStatus === 'partial' && hasEmi" class="mb-4 bg-yellow-50 dark:bg-yellow-900/20 rounded-lg p-4 border border-yellow-200 dark:border-yellow-800">
                <div class="flex items-start space-x-2">
                    <i class="fas fa-info-circle text-yellow-500 mt-0.5"></i>
                    <div class="text-sm text-yellow-700 dark:text-yellow-300">
                        <p class="font-medium">Partial payment detected.</p>
                        <p class="mt-1 text-yellow-600 dark:text-yellow-400">
                            Paid amount (<span class="font-bold" x-text="'Rs. ' + parseFloat(paidAmount || 0).toFixed(2)"></span>) will be treated as down payment. 
                            EMI will be calculated on the remaining balance of <span class="font-bold" x-text="'Rs. ' + Math.max(0, grandTotal - parseFloat(paidAmount || 0)).toFixed(2)"></span>.
                        </p>
                    </div>
                </div>
            </div>

            <div x-show="hasEmi && paymentStatus !== 'paid'" x-transition class="space-y-4">
                <!-- EMI Template Selection -->
                @if(isset($emiTemplates) && $emiTemplates->count() > 0)
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Select EMI Plan</label>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                        <div class="border-2 rounded-lg p-3 cursor-pointer transition-all"
                             :class="emiTemplateId === '' ? 'border-primary-500 bg-primary-50 dark:bg-primary-900/20' : 'border-gray-200 dark:border-gray-600 hover:border-primary-300'"
                             @click="selectEmiTemplate('')">
                            <div class="text-sm font-semibold text-gray-800 dark:text-white">Custom EMI</div>
                            <div class="text-xs text-gray-500 dark:text-gray-400">Set your own terms</div>
                        </div>
                        @foreach($emiTemplates as $tmpl)
                        <div class="border-2 rounded-lg p-3 cursor-pointer transition-all"
                             :class="emiTemplateId == '{{ $tmpl->id }}' ? 'border-primary-500 bg-primary-50 dark:bg-primary-900/20' : 'border-gray-200 dark:border-gray-600 hover:border-primary-300'"
                             @click="selectEmiTemplate('{{ $tmpl->id }}', {{ $tmpl->interest_rate }}, '{{ $tmpl->interest_type }}', {{ $tmpl->tenure_months }}, {{ $tmpl->down_payment_percentage }}, {{ $tmpl->processing_fee }})">
                            <div class="text-sm font-semibold text-gray-800 dark:text-white">{{ $tmpl->name }}</div>
                            <div class="text-xs text-gray-500 dark:text-gray-400">
                                {{ $tmpl->tenure_months }} months @ {{ $tmpl->interest_rate }}% {{ ucfirst($tmpl->interest_type) }}
                                @if($tmpl->down_payment_percentage > 0)
                                    | {{ $tmpl->down_payment_percentage }}% down
                                @endif
                            </div>
                            @if($tmpl->description)
                            <div class="text-xs text-gray-400 mt-1">{{ $tmpl->description }}</div>
                            @endif
                        </div>
                        @endforeach
                    </div>
                    <input type="hidden" name="emi_template_id" x-model="emiTemplateId">
                </div>
                @endif

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Down Payment</label>
                        <div class="relative">
                            <span class="absolute left-3 top-2 text-gray-500 dark:text-gray-400">Rs</span>
                            <input type="number" name="emi_down_payment" x-model="emiDownPayment" @input="syncDownPaymentToPaid(); calculateEmi()" step="0.01"
                                   class="w-full pl-8 pr-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                                   placeholder="0.00">
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Interest Rate (%)</label>
                        <input type="number" name="emi_interest_rate" x-model="emiInterestRate" @input="calculateEmi()" step="0.01"
                               class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                               placeholder="0">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Interest Type</label>
                        <select name="emi_interest_type" x-model="emiInterestType" @change="calculateEmi()"
                                class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                            <option value="flat">Flat</option>
                            <option value="reducing">Reducing</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Tenure (Months)</label>
                        <input type="number" name="emi_tenure_months" x-model="emiTenureMonths" @input="calculateEmi()" min="1"
                               class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                               placeholder="12">
                    </div>
                </div>

                <!-- EMI Schedule Settings -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">EMI Start Date</label>
                        <x-date-input name="emi_start_date" x-model="emiStartDate" />
                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">When should the first EMI installment start?</p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Payment Day of Month</label>
                        <input type="hidden" name="emi_payment_day" x-model="emiPaymentDay">
                        <div class="p-3 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700">
                            <div class="grid grid-cols-7 gap-1 text-center">
                                <template x-for="day in 28" :key="day">
                                    <button type="button" 
                                            @click="emiPaymentDay = (emiPaymentDay == day) ? '' : day"
                                            :class="{
                                                'bg-primary-500 text-white': emiPaymentDay == day,
                                                'bg-gray-100 dark:bg-gray-600 text-gray-700 dark:text-gray-300 hover:bg-primary-100 dark:hover:bg-primary-900/30': emiPaymentDay != day
                                            }"
                                            class="w-8 h-8 rounded-full text-sm font-medium transition-all"
                                            x-text="day">
                                    </button>
                                </template>
                            </div>
                            <p class="mt-2 text-xs text-center" :class="emiPaymentDay ? 'text-primary-600 dark:text-primary-400' : 'text-gray-500 dark:text-gray-400'">
                                <span x-show="!emiPaymentDay">Click a day to set fixed payment date</span>
                                <span x-show="emiPaymentDay" x-text="'EMI due on ' + emiPaymentDay + (emiPaymentDay == 1 ? 'st' : emiPaymentDay == 2 ? 'nd' : emiPaymentDay == 3 ? 'rd' : 'th') + ' of every month'"></span>
                            </p>
                        </div>
                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Leave empty to use same day as start date</p>
                    </div>
                </div>

                <!-- EMI Preview -->
                <div x-show="emiAmount > 0" class="bg-gradient-to-r from-primary-50 to-orange-50 dark:from-primary-900/20 dark:to-orange-900/20 rounded-lg p-4 border border-primary-200 dark:border-primary-800">
                    <h4 class="font-semibold text-gray-800 dark:text-white mb-3">EMI Preview</h4>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 text-sm">
                        <div>
                            <span class="text-gray-500 dark:text-gray-400 block">Financed Amount</span>
                            <span class="font-bold text-gray-800 dark:text-white" x-text="'Rs. ' + emiFinancedAmount.toFixed(2)"></span>
                        </div>
                        <div>
                            <span class="text-gray-500 dark:text-gray-400 block">Monthly EMI</span>
                            <span class="font-bold text-primary-600 text-lg" x-text="'Rs. ' + emiAmount.toFixed(2)"></span>
                        </div>
                        <div>
                            <span class="text-gray-500 dark:text-gray-400 block">Total Interest</span>
                            <span class="font-bold text-gray-800 dark:text-white" x-text="'Rs. ' + emiTotalInterest.toFixed(2)"></span>
                        </div>
                        <div>
                            <span class="text-gray-500 dark:text-gray-400 block">Total Payable</span>
                            <span class="font-bold text-gray-800 dark:text-white" x-text="'Rs. ' + emiTotalPayable.toFixed(2)"></span>
                        </div>
                    </div>
                </div>
            </div>

            <div x-show="!hasEmi && paymentStatus !== 'paid'" class="text-center py-4 text-gray-400 dark:text-gray-500 text-sm">
                <i class="fas fa-info-circle mr-1"></i> Enable EMI to create an installment plan for this bill
            </div>
        </div>

        <!-- Warranty Activation -->
<div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
    <div class="flex items-center justify-between mb-4">
        <h3 class="text-lg font-semibold text-gray-800 dark:text-white">
            <i class="fas fa-shield-alt mr-2 text-green-500"></i>Warranty
        </h3>
        <label class="flex items-center space-x-3 cursor-pointer">
            <input type="checkbox" name="activate_warranty" value="1" x-model="activateWarranty"
                   class="w-5 h-5 rounded border-gray-300 text-green-500 focus:ring-green-500">
            <span class="text-sm font-medium text-gray-700 dark:text-gray-300">Activate Warranty</span>
        </label>
    </div>

    <div x-show="activateWarranty" x-transition class="space-y-4">
        <div class="bg-green-50 dark:bg-green-900/20 rounded-lg p-4 border border-green-200 dark:border-green-800">
            <div class="flex items-start space-x-2">
                <i class="fas fa-check-circle text-green-500 mt-0.5"></i>
                <div class="text-sm text-green-700 dark:text-green-300">
                    <p class="font-medium">Warranty will be activated for eligible products in this bill.</p>
                </div>
            </div>
        </div>

        <!-- Warranty Settings -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Warranty Start Date</label>
                <x-date-input name="warranty_start_date" x-model="warrantyStartDate" />
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Defaults to bill date. End dates calculated per product.</p>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Global Warranty Terms</label>
                <textarea name="warranty_description" x-model="warrantyDescription" rows="2"
                          class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-green-500 focus:border-transparent"
                          placeholder="Enter warranty terms or leave empty to use product defaults..."></textarea>
            </div>
        </div>

       <!-- Per-Product Component Warranty Details -->
<div class="mt-4">
    <h4 class="text-md font-semibold text-gray-800 dark:text-white mb-3 flex items-center">
        <i class="fas fa-microchip mr-2 text-primary-500"></i>
        Component Warranty Details by Product
    </h4>
    <div class="space-y-4">
        <template x-for="(item, idx) in items" :key="idx">
            <div x-show="item.has_warranty || item.has_battery_warranty || item.has_motor_warranty || item.has_controller_warranty || item.has_converter_warranty" class="border border-gray-200 dark:border-gray-700 rounded-lg overflow-hidden">
                <!-- Product Header -->
                <div class="bg-gray-50 dark:bg-gray-700/50 px-4 py-3 border-b border-gray-200 dark:border-gray-700">
                    <div class="flex items-center justify-between">
                        <div>
                            <span class="font-semibold text-gray-800 dark:text-white" x-text="item.product_name || 'Product ' + (idx + 1)"></span>
                            <span class="ml-2 text-xs text-gray-500 dark:text-gray-400" x-show="item.serial_number">SN: <span x-text="item.serial_number"></span></span>
                        </div>
                        <button type="button" @click="toggleProductWarrantyDetails(idx)" class="text-primary-500 hover:text-primary-600">
                            <i class="fas" :class="expandedWarrantyItems.has(idx) ? 'fa-chevron-up' : 'fa-chevron-down'"></i>
                        </button>
                    </div>
                    <div x-show="item.warranty_duration && !item.battery_warranty_duration && !item.motor_warranty_duration && !item.controller_warranty_duration && !item.converter_warranty_duration" 
                         class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                        Standard Warranty: <span x-text="item.warranty_duration + ' months'"></span>
                    </div>
                </div>

                <!-- Component Warranty Details - UI only (visible when expanded) -->
                <div x-show="expandedWarrantyItems.has(idx)" x-collapse class="p-4 space-y-4">
                    <!-- Battery Warranty UI -->
                    <div class="border-t border-gray-100 dark:border-gray-700 pt-3">
                        <div class="flex items-center justify-between mb-2">
                            <label class="flex items-center">
                                <i class="fas fa-car-battery text-yellow-600 mr-2"></i>
                                <span class="font-medium text-gray-800 dark:text-white">Battery Warranty</span>
                            </label>
                            <label class="flex items-center space-x-2">
                                <input type="checkbox" 
                                       :checked="item.has_battery_warranty"
                                       @change="toggleComponentWarranty(idx, 'battery', $event.target.checked)"
                                       class="rounded border-gray-300 text-green-500">
                                <span class="text-sm text-gray-600 dark:text-gray-400">Enable</span>
                            </label>
                        </div>
                        <div x-show="item.has_battery_warranty" x-collapse class="grid grid-cols-1 md:grid-cols-2 gap-3 mt-2">
                            <div>
                                <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1">Battery Serial Numbers (6 numbers)</label>
                                <textarea 
                                    :name="'items['+idx+'][battery_serial_numbers]'"
                                    x-model="item.battery_serial_numbers"
                                    rows="3"
                                    class="w-full px-3 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white font-mono text-sm focus:ring-2 focus:ring-green-500 focus:border-transparent"
                                    placeholder="Enter 6 battery serial numbers, one per line:&#10;BAT-001&#10;BAT-002&#10;BAT-003&#10;BAT-004&#10;BAT-005&#10;BAT-006"></textarea>
                                <p class="text-xs text-gray-400 mt-1">One serial number per line (max 6 batteries)</p>
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1">Battery Warranty Duration (months)</label>
                                <div class="flex items-center gap-2">
                                    <input type="number" 
       :name="'items['+idx+'][battery_warranty_duration]'"
       x-model="item.battery_warranty_duration"
       @input="updateComponentWarrantyEndDate(idx, 'battery')"
       min="0"
       step="1"
       class="w-32 px-3 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-green-500 focus:border-transparent">
                                    <span class="text-gray-500">months</span>
                                </div>
                                <p x-show="item.battery_warranty_end_date" class="text-xs text-gray-500 mt-1">
                                    Expires: <span x-text="item.battery_warranty_end_date"></span>
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Motor Warranty UI -->
                    <div class="border-t border-gray-100 dark:border-gray-700 pt-3">
                        <div class="flex items-center justify-between mb-2">
                            <label class="flex items-center">
                                <i class="fas fa-motorcycle text-blue-600 mr-2"></i>
                                <span class="font-medium text-gray-800 dark:text-white">Motor Warranty</span>
                            </label>
                            <label class="flex items-center space-x-2">
                                <input type="checkbox" 
                                       :checked="item.has_motor_warranty"
                                       @change="toggleComponentWarranty(idx, 'motor', $event.target.checked)"
                                       class="rounded border-gray-300 text-green-500">
                                <span class="text-sm text-gray-600 dark:text-gray-400">Enable</span>
                            </label>
                        </div>
                        <div x-show="item.has_motor_warranty" x-collapse class="grid grid-cols-1 md:grid-cols-2 gap-3 mt-2">
                            <div>
                                <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1">Motor Number</label>
                                <input type="text" 
                                       x-model="item.motor_number"
                                       class="w-full px-3 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-green-500 focus:border-transparent"
                                       placeholder="Enter motor number">
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1">Motor Warranty Duration (months)</label>
                                <div class="flex items-center gap-2">
                                    <input type="number" 
                                           :name="'items['+idx+'][motor_warranty_duration]'"
                                           x-model="item.motor_warranty_duration"
                                           @input="updateComponentWarrantyEndDate(idx, 'motor')"
                                           min="0"
                                           step="1"
                                           class="w-32 px-3 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-green-500 focus:border-transparent">
                                    <span class="text-gray-500">months</span>
                                </div>
                                <p x-show="item.motor_warranty_end_date" class="text-xs text-gray-500 mt-1">
                                    Expires: <span x-text="item.motor_warranty_end_date"></span>
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Controller Warranty UI -->
                    <div class="border-t border-gray-100 dark:border-gray-700 pt-3">
                        <div class="flex items-center justify-between mb-2">
                            <label class="flex items-center">
                                <i class="fas fa-microchip text-purple-600 mr-2"></i>
                                <span class="font-medium text-gray-800 dark:text-white">Controller Warranty</span>
                            </label>
                            <label class="flex items-center space-x-2">
                                <input type="checkbox" 
                                       :checked="item.has_controller_warranty"
                                       @change="toggleComponentWarranty(idx, 'controller', $event.target.checked)"
                                       class="rounded border-gray-300 text-green-500">
                                <span class="text-sm text-gray-600 dark:text-gray-400">Enable</span>
                            </label>
                        </div>
                        <div x-show="item.has_controller_warranty" x-collapse class="grid grid-cols-1 md:grid-cols-2 gap-3 mt-2">
                            <div>
                                <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1">Controller Number</label>
                                <input type="text" 
                                       :name="'items['+idx+'][controller_number]'"
                                       x-model="item.controller_number"
                                       class="w-full px-3 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-green-500 focus:border-transparent"
                                       placeholder="Enter controller number">
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1">Controller Warranty Duration (months)</label>
                                <div class="flex items-center gap-2">
                                    <input type="number" 
                                           :name="'items['+idx+'][controller_warranty_duration]'"
                                           x-model="item.controller_warranty_duration"
                                           @input="updateComponentWarrantyEndDate(idx, 'controller')"
                                           min="0"
                                           step="1"
                                           class="w-32 px-3 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-green-500 focus:border-transparent">
                                    <span class="text-gray-500">months</span>
                                </div>
                                <p x-show="item.controller_warranty_end_date" class="text-xs text-gray-500 mt-1">
                                    Expires: <span x-text="item.controller_warranty_end_date"></span>
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Converter Warranty UI -->
                    <div class="border-t border-gray-100 dark:border-gray-700 pt-3">
                        <div class="flex items-center justify-between mb-2">
                            <label class="flex items-center">
                                <i class="fas fa-exchange-alt text-orange-600 mr-2"></i>
                                <span class="font-medium text-gray-800 dark:text-white">Converter Warranty</span>
                            </label>
                            <label class="flex items-center space-x-2">
                                <input type="checkbox" 
                                       :checked="item.has_converter_warranty"
                                       @change="toggleComponentWarranty(idx, 'converter', $event.target.checked)"
                                       class="rounded border-gray-300 text-green-500">
                                <span class="text-sm text-gray-600 dark:text-gray-400">Enable</span>
                            </label>
                        </div>
                        <div x-show="item.has_converter_warranty" x-collapse class="grid grid-cols-1 md:grid-cols-2 gap-3 mt-2">
                            <div>
                                <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1">Converter Number</label>
                                <input type="text" 
                                       :name="'items['+idx+'][converter_number]'"
                                       x-model="item.converter_number"
                                       class="w-full px-3 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-green-500 focus:border-transparent"
                                       placeholder="Enter converter number">
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1">Converter Warranty Duration (months)</label>
                                <div class="flex items-center gap-2">
                                    <input type="number" 
                                           :name="'items['+idx+'][converter_warranty_duration]'"
                                           x-model="item.converter_warranty_duration"
                                           @input="updateComponentWarrantyEndDate(idx, 'converter')"
                                           min="0"
                                           step="1"
                                           class="w-32 px-3 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-green-500 focus:border-transparent">
                                    <span class="text-gray-500">months</span>
                                </div>
                                <p x-show="item.converter_warranty_end_date" class="text-xs text-gray-500 mt-1">
                                    Expires: <span x-text="item.converter_warranty_end_date"></span>
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- ALWAYS SUBMIT THESE HIDDEN FIELDS - Outside x-show -->
                <input type="hidden" :name="'items['+idx+'][has_battery_warranty]'" :value="item.has_battery_warranty ? 1 : 0">
                <input type="hidden" :name="'items['+idx+'][has_motor_warranty]'" :value="item.has_motor_warranty ? 1 : 0">
                <input type="hidden" :name="'items['+idx+'][has_controller_warranty]'" :value="item.has_controller_warranty ? 1 : 0">
                <input type="hidden" :name="'items['+idx+'][has_converter_warranty]'" :value="item.has_converter_warranty ? 1 : 0">
                <input type="hidden" :name="'items['+idx+'][battery_warranty_end_date]'" x-model="item.battery_warranty_end_date">
                <input type="hidden" :name="'items['+idx+'][motor_warranty_end_date]'" x-model="item.motor_warranty_end_date">
                <input type="hidden" :name="'items['+idx+'][controller_warranty_end_date]'" x-model="item.controller_warranty_end_date">
                <input type="hidden" :name="'items['+idx+'][converter_warranty_end_date]'" x-model="item.converter_warranty_end_date">
                <input type="hidden" :name="'items['+idx+'][battery_warranty_duration]'" x-model="item.battery_warranty_duration">
                <input type="hidden" :name="'items['+idx+'][motor_warranty_duration]'" x-model="item.motor_warranty_duration">
                <input type="hidden" :name="'items['+idx+'][controller_warranty_duration]'" x-model="item.controller_warranty_duration">
                <input type="hidden" :name="'items['+idx+'][converter_warranty_duration]'" x-model="item.converter_warranty_duration">
                <input type="hidden" :name="'items['+idx+'][battery_serial_numbers]'" x-model="item.battery_serial_numbers">
                <input type="hidden" :name="'items['+idx+'][motor_number]'" x-model="item.motor_number">
                <input type="hidden" :name="'items['+idx+'][controller_number]'" x-model="item.controller_number">
                <input type="hidden" :name="'items['+idx+'][converter_number]'" x-model="item.converter_number">
                <input type="hidden" :name="'items['+idx+'][serial_number]'" x-model="item.serial_number">
            </div>
        </template>
    </div>
    <p x-show="warrantyEligibleCount === 0" class="text-center py-4 text-gray-400 dark:text-gray-500 text-sm">
        <i class="fas fa-info-circle mr-1"></i>
        None of the selected products have warranty configured. You can set up warranty for products in the <a href="{{ route('products.index') }}" class="underline">Products section</a>.
    </p>
</div>
    </div>

    <div x-show="!activateWarranty" class="text-center py-4 text-gray-400 dark:text-gray-500 text-sm">
        <i class="fas fa-info-circle mr-1"></i> Enable to activate product warranties for items in this bill
    </div>
</div>

          <!-- Insurance Activation -->
        <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white">
                    <i class="fas fa-shield-virus mr-2 text-blue-500"></i>Insurance
                </h3>
                <label class="flex items-center space-x-3 cursor-pointer">
                    <input type="checkbox" name="activate_insurance" value="1" x-model="activateInsurance"
                        class="w-5 h-5 rounded border-gray-300 text-blue-500 focus:ring-blue-500">
                    <span class="text-sm font-medium text-gray-700 dark:text-gray-300">Activate Insurance</span>
                </label>
            </div>

            <div x-show="activateInsurance" x-transition class="space-y-4">
                <div class="bg-blue-50 dark:bg-blue-900/20 rounded-lg p-4 border border-blue-200 dark:border-blue-800">
                    <div class="flex items-start space-x-2">
                        <i class="fas fa-info-circle text-blue-500 mt-0.5"></i>
                        <div class="text-sm text-blue-700 dark:text-blue-300">
                            <p class="font-medium">Insurance details will be applied to all items in this bill.</p>
                            <p class="mt-1 text-blue-600 dark:text-blue-400">Fill in the insurance information below - it will be saved for each product in this bill.</p>
                        </div>
                    </div>
                </div>

                <!-- Insurance Details -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Insurance Company Name *</label>
                        <input type="text" name="insurance_company_name" x-model="insuranceCompanyName"
                            class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                            placeholder="e.g. Sagarmatha Insurance">
                        @error('insurance_company_name')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Policy Number *</label>
                        <input type="text" name="policy_number" x-model="policyNumber"
                            class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                            placeholder="e.g. POL-2024-001234">
                        @error('policy_number')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Insurance Type</label>
                        <select name="insurance_type" x-model="insuranceType"
                            class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                            <option value="comprehensive">Comprehensive</option>
                            <option value="third_party">Third Party</option>
                            <option value="collision">Collision</option>
                            <option value="liability">Liability</option>
                        </select>
                        @error('insurance_type')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Insurance Amount (Coverage)</label>
                        <input type="number" name="insurance_amount" x-model="insuranceAmount"
                            class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                            placeholder="Rs 0.00" step="0.01">
                        @error('insurance_amount')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Premium Amount</label>
                        <input type="number" name="premium_amount" x-model="premiumAmount"
                            class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                            placeholder="Rs 0.00" step="0.01">
                        @error('premium_amount')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Insurance Start Date</label>
                        <x-date-input name="insurance_start_date" x-model="insuranceStartDate" />
                        @error('insurance_start_date')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Insurance Expiry Date</label>
                        <x-date-input name="insurance_expiry_date" x-model="insuranceExpiryDate" />
                        @error('insurance_expiry_date')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Renewal Status</label>
                        <select name="insurance_renewal_status" x-model="insuranceRenewalStatus"
                            class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                            <option value="not_due">Not Due</option>
                            <option value="due">Due for Renewal</option>
                            <option value="renewed">Renewed</option>
                        </select>
                        @error('insurance_renewal_status')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Insurance Terms & Conditions</label>
                    <textarea name="insurance_terms" x-model="insuranceTerms" rows="2"
                        class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                        placeholder="Enter insurance terms or leave empty..."></textarea>
                    @error('insurance_terms')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Insurance Preview -->
                <div x-show="activateInsurance" class="bg-gray-50 dark:bg-gray-700 rounded-lg p-4">
                    <h4 class="text-sm font-semibold text-gray-700 dark:text-gray-300 mb-3">
                        <i class="fas fa-list-check mr-2"></i>Insurance will be applied to:
                    </h4>
                    <div class="space-y-2">
                        <template x-for="(item, idx) in items" :key="idx">
                            <div class="flex items-center justify-between text-sm p-2 bg-white dark:bg-gray-600 rounded border border-gray-200 dark:border-gray-500">
                                <span class="font-medium text-gray-800 dark:text-white" x-text="item.product_name || 'New Item'"></span>
                                <span class="text-xs text-blue-600 dark:text-blue-400">
                                    <i class="fas fa-shield-virus mr-1"></i> Insurance Included
                                </span>
                            </div>
                        </template>
                    </div>
                    <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">
                        <i class="fas fa-info-circle mr-1"></i>
                        Insurance will be saved for each product in this bill.
                    </p>
                </div>
            </div>

            <div x-show="!activateInsurance" class="text-center py-4 text-gray-400 dark:text-gray-500 text-sm">
                <i class="fas fa-info-circle mr-1"></i> Enable to add insurance coverage for items in this bill
            </div>
        </div>

        <!-- Actions -->
        <div class="flex justify-end space-x-4">
            <a href="{{ route('bills.index') }}" class="px-6 py-3 border border-gray-200 dark:border-gray-600 text-gray-600 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                Cancel
            </a>
            <button type="submit" class="px-6 py-3 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors">
                <i class="fas fa-save mr-2"></i> {{ isset($bill) && !isset($isDuplicate) ? 'Update Bill' : 'Create Bill' }}
            </button>
        </div>
    </form>
</div>

@include('partials.product-picker-scripts')

@push('scripts')
@php
    $warrantySourceBill = $duplicateFrom ?? $bill ?? null;
    $warrantyItem = null;
    $billWarrantyDescription = '';
    $billWarrantyStartDate = null;
    $billHasWarranty = false; 

    if ($warrantySourceBill && $warrantySourceBill->relationLoaded('items')) {
        $warrantyItem = $warrantySourceBill->items->first(fn ($item) => $item->has_warranty);
        $billHasWarranty = (bool) $warrantyItem;
        $billWarrantyDescription = $warrantySourceBill->items
            ->first(fn ($item) => $item->has_warranty && filled($item->warranty_terms))
            ?->warranty_terms ?? '';
        $billWarrantyStartDate = $warrantyItem?->warranty_start_date?->toDateString();
    }

    $defaultWarrantyDescription = auth()->user()->company->settings['default_warranty_terms'] ?? '';
@endphp
<script>
function billForm() {
    return {
        ...window.productPicker(@json($pickerCategories), @json($pickerProducts)),
        items: @json($billItems ?? []),
        lockExistingItems: {{ isset($bill) && !isset($isDuplicate) ? 'true' : 'false' }},
        discount: {{ old('discount_amount', $bill->discount_amount ?? 0) }},
        vatRate: {{ old('vat_rate', $bill->vat_rate ?? (auth()->user()->company->settings['default_vat_rate'] ?? 13)) }},
        subtotal: 0,
        totalTax: 0,
        vatExemptAmount: 0,
        taxableAmount: 0,
        grandTotal: 0,
        paymentStatus: '{{ old('payment_status', $bill->payment_status ?? 'unpaid') }}',
        paidAmount: {{ old('paid_amount', $bill->paid_amount ?? 0) }},
        paymentFacility: '{{ old('payment_facility', $bill->payment_facility ?? ((isset($bill) && $bill->has_emi) ? 'finance' : 'cash')) }}',
        downPaymentAmount: {{ old('down_payment_amount', $bill->down_payment_amount ?? $bill->emi_down_payment ?? 0) }},
        financeAmount: {{ old('finance_amount', $bill->finance_amount ?? $bill->emi_financed_amount ?? 0) }},
        financedBy: {!! json_encode(old('financed_by', $bill->financed_by ?? '')) !!},
        financeInterestRate: {{ old('finance_interest_rate', $bill->finance_interest_rate ?? (isset($bill) && $bill->emi ? $bill->emi->interest_rate : 0)) }},
        financePeriodMonths: {{ old('finance_period_months', $bill->finance_period_months ?? (isset($bill) && $bill->emi ? $bill->emi->tenure_months : 12)) }},
        monthlyInstallment: {{ old('monthly_installment', $bill->monthly_installment ?? (isset($bill) && $bill->emi ? $bill->emi->emi_amount : 0)) }},
        remainingDueAmount: {{ old('remaining_due_amount', isset($bill) ? ($bill->remaining_due_amount ?? ($bill->total_amount - $bill->paid_amount)) : 0) }},
        paymentMethod1: {!! json_encode(old('payment_method_1', $bill->payment_method_1 ?? '')) !!},
        paymentMethod2: {!! json_encode(old('payment_method_2', $bill->payment_method_2 ?? '')) !!},
        paymentMethod3: {!! json_encode(old('payment_method_3', $bill->payment_method_3 ?? '')) !!},
        paymentAmount1: {!! json_encode(old('payment_amount_1', $bill->payment_amount_1 ?? '')) !!},
        paymentAmount2: {!! json_encode(old('payment_amount_2', $bill->payment_amount_2 ?? '')) !!},
        paymentAmount3: {!! json_encode(old('payment_amount_3', $bill->payment_amount_3 ?? '')) !!},
        paymentAmountTotal: 0,
        paymentDueAmount: 0,
        customerTaxNumber: {!! json_encode(old('customer_tax_number', $bill->customer_tax_number ?? ($bill->customer_pan ?? $bill->customer_vat ?? ''))) !!},

        // Warranty
        activateWarranty: {{ old('activate_warranty', $billHasWarranty ? '1' : null) ? 'true' : 'false' }},
        warrantyEligibleCount: 0,
        warrantyStartDate: {!! json_encode(old('warranty_start_date', $billWarrantyStartDate ?? (isset($bill) ? $bill->bill_date->toDateString() : date('Y-m-d')))) !!},
        warrantyDescription: {!! json_encode(old('warranty_description', $billWarrantyDescription ?: $defaultWarrantyDescription)) !!},

        // Insurance properties - Use insuranceData if available
        activateInsurance: {{ isset($insuranceData['activate_insurance']) && $insuranceData['activate_insurance'] ? 'true' : (old('activate_insurance', false) ? 'true' : 'false') }},
        insuranceCompanyName: {!! json_encode(old('insurance_company_name', $insuranceData['insurance_company_name'] ?? '')) !!},
        policyNumber: {!! json_encode(old('policy_number', $insuranceData['policy_number'] ?? '')) !!},
        insuranceType: {!! json_encode(old('insurance_type', $insuranceData['insurance_type'] ?? 'comprehensive')) !!},
        insuranceAmount: {{ old('insurance_amount', $insuranceData['insurance_amount'] ?? 0) }},
        premiumAmount: {{ old('premium_amount', $insuranceData['premium_amount'] ?? 0) }},
        insuranceStartDate: {!! json_encode(old('insurance_start_date', $insuranceData['insurance_start_date'] ?? (isset($bill) ? $bill->bill_date->toDateString() : date('Y-m-d')))) !!},
        insuranceExpiryDate: {!! json_encode(old('insurance_expiry_date', $insuranceData['insurance_expiry_date'] ?? '')) !!},
        insuranceRenewalStatus: {!! json_encode(old('insurance_renewal_status', $insuranceData['insurance_renewal_status'] ?? 'not_due')) !!},
        insuranceTerms: {!! json_encode(old('insurance_terms', $insuranceData['insurance_terms'] ?? '')) !!},

        // EMI fields
        hasEmi: {{ old('has_emi', isset($bill) && $bill->has_emi ? 'true' : 'false') }},
        emiTemplateId: '{{ old('emi_template_id', $bill->emi_template_id ?? '') }}',
        emiDownPayment: {{ old('emi_down_payment', $bill->emi_down_payment ?? 0) }},
        emiInterestRate: {{ old('emi_interest_rate', isset($bill) && $bill->emi ? $bill->emi->interest_rate : 0) }},
        emiInterestType: '{{ old('emi_interest_type', isset($bill) && $bill->emi ? $bill->emi->interest_type : 'flat') }}',
        emiTenureMonths: {{ old('emi_tenure_months', isset($bill) && $bill->emi ? $bill->emi->tenure_months : 12) }},
        emiStartDate: '{{ old('emi_start_date', isset($bill) && $bill->emi ? $bill->emi->start_date->toDateString() : date('Y-m-d')) }}',
        emiPaymentDay: '{{ old('emi_payment_day', isset($bill) && $bill->emi ? $bill->emi->payment_day : '') }}',
        emiAmount: 0,
        emiFinancedAmount: 0,
        emiTotalInterest: 0,
        emiTotalPayable: 0,

        // Warranty UI State
        expandedWarrantyItems: new Set(),

        init() {
    this.normalizeItems();
    this.items.forEach((item, idx) => {
        this.initPickerItem(item);
        this.initWarrantyForItem(item, this.pkProduct(item.product_id));
        
        // AUTO-EXPAND if item has any warranty component data
        if (this.hasAnyWarrantyData(item)) {
            this.expandedWarrantyItems.add(idx);
        }
    });
    if (this.paymentStatus === 'unpaid') {
        this.paymentMethod1 = '';
        this.paymentMethod2 = '';
        this.paymentMethod3 = '';
        this.paymentAmount1 = '';
        this.paymentAmount2 = '';
        this.paymentAmount3 = '';
    }
    this.calculateGrandTotal();
    this.countWarrantyEligible();
    this.onPaymentFacilityChange();
    if (this.hasEmi) {
        this.calculateEmi();
    }

    this.$watch('warrantyStartDate', (value) => {
        if (value) {
            this.updateWarrantyStartDate(value);
        }
    });
},

// Add this method to your billForm() return object
hasAnyWarrantyData(item) {
    // Check for any warranty component data that should cause expansion
    return (
        // Component warranty flags are true
        item.has_battery_warranty === true ||
        item.has_motor_warranty === true ||
        item.has_controller_warranty === true ||
        item.has_converter_warranty === true ||
        
        // Or any warranty durations are set
        (item.battery_warranty_duration && item.battery_warranty_duration > 0) ||
        (item.motor_warranty_duration && item.motor_warranty_duration > 0) ||
        (item.controller_warranty_duration && item.controller_warranty_duration > 0) ||
        (item.converter_warranty_duration && item.converter_warranty_duration > 0) ||
        
        // Or any serial numbers are filled
        (item.battery_serial_numbers && item.battery_serial_numbers.trim() !== '') ||
        (item.motor_number && item.motor_number.trim() !== '') ||
        (item.controller_number && item.controller_number.trim() !== '') ||
        (item.converter_number && item.converter_number.trim() !== '') ||
        (item.serial_number && item.serial_number.trim() !== '')
    );
},

        isLockedItem(item) {
            if (!this.lockExistingItems) {
                return false;
            }
            const id = item && item.id !== undefined && item.id !== null ? String(item.id) : '';
            return id !== '';
        },

        onPaymentStatusChange() {
            if (this.paymentStatus === 'paid') {
                this.paidAmount = this.grandTotal;
                this.hasEmi = false;
                if (this.paymentFacility === 'finance') {
                    this.paymentFacility = 'cash';
                }
            } else if (this.paymentStatus === 'unpaid') {
                this.paidAmount = 0;
                this.paymentMethod1 = '';
                this.paymentMethod2 = '';
                this.paymentMethod3 = '';
                this.paymentAmount1 = '';
                this.paymentAmount2 = '';
                this.paymentAmount3 = '';
            }
            if (this.hasEmi) {
                this.syncPaidToDownPayment();
                this.calculateEmi();
            }
            this.calculateGrandTotal();
        },

        onPaymentFacilityChange() {
            if (this.paymentFacility === 'finance') {
                if (this.downPaymentAmount <= 0 && this.paymentStatus === 'partial') {
                    this.downPaymentAmount = parseFloat(this.paidAmount) || 0;
                }
                if (this.hasEmi) {
                    this.calculateEmi();
                }
            } else {
                this.financedBy = '';
                this.financeInterestRate = this.hasEmi ? this.financeInterestRate : 0;
                this.financePeriodMonths = this.hasEmi ? this.financePeriodMonths : '';
                this.monthlyInstallment = this.hasEmi ? this.monthlyInstallment : 0;
            }
            this.calculateGrandTotal();
        },

        onPaymentMethodChange(slot) {
            if (slot === 1 && !this.paymentMethod1) {
                this.paymentAmount1 = '';
            }
            if (slot === 2 && !this.paymentMethod2) {
                this.paymentAmount2 = '';
            }
            if (slot === 3 && !this.paymentMethod3) {
                this.paymentAmount3 = '';
            }
            this.calculatePaymentSummary();
        },

        normalizePaymentAmount(value) {
            const amount = parseFloat(value);
            return Number.isFinite(amount) ? Math.max(amount, 0) : 0;
        },

        hasPaymentBreakdown() {
            return [this.paymentAmount1, this.paymentAmount2, this.paymentAmount3].some((value) =>
                value !== null && value !== undefined && value !== ''
            );
        },

        paymentBreakdownTotal() {
            return this.normalizePaymentAmount(this.paymentAmount1)
                + this.normalizePaymentAmount(this.paymentAmount2)
                + this.normalizePaymentAmount(this.paymentAmount3);
        },

        calculatePaymentSummary() {
            if (this.paymentStatus === 'unpaid') {
                this.paymentAmountTotal = 0;
                this.paymentDueAmount = Math.max(this.grandTotal, 0);
                this.paidAmount = 0;
                this.remainingDueAmount = this.paymentDueAmount;
                return;
            }

            const breakdownTotal = this.paymentBreakdownTotal();
            const hasBreakdown = this.hasPaymentBreakdown();

            if (hasBreakdown) {
                this.paymentAmountTotal = breakdownTotal;
                this.paidAmount = breakdownTotal;
            } else {
                this.paymentAmountTotal = this.normalizePaymentAmount(this.paidAmount);
            }

            this.paymentDueAmount = Math.max(this.grandTotal - this.paymentAmountTotal, 0);
            this.remainingDueAmount = this.paymentDueAmount;
        },

        onPaymentAmountInput(slot) {
            if (this.paymentStatus === 'unpaid') {
                return;
            }

            const allowedTotal = Math.max(this.grandTotal, 0);
            const currentTotal = this.paymentBreakdownTotal();

            if (allowedTotal > 0 && currentTotal > allowedTotal) {
                const over = currentTotal - allowedTotal;
                if (slot === 1) {
                    const adjusted = Math.max(this.normalizePaymentAmount(this.paymentAmount1) - over, 0);
                    this.paymentAmount1 = Math.round(adjusted * 100) / 100;
                }
                if (slot === 2) {
                    const adjusted = Math.max(this.normalizePaymentAmount(this.paymentAmount2) - over, 0);
                    this.paymentAmount2 = Math.round(adjusted * 100) / 100;
                }
                if (slot === 3) {
                    const adjusted = Math.max(this.normalizePaymentAmount(this.paymentAmount3) - over, 0);
                    this.paymentAmount3 = Math.round(adjusted * 100) / 100;
                }
            }

            this.calculatePaymentSummary();
        },

        formatCurrency(value) {
            return 'Rs. ' + this.normalizePaymentAmount(value).toFixed(2);
        },

        onEmiToggle() {
            if (this.hasEmi) {
                this.paymentFacility = 'finance';
                const paidAmt = parseFloat(this.paidAmount) || 0;
                if (paidAmt > 0 && this.paymentStatus === 'partial') {
                    this.emiDownPayment = paidAmt;
                    this.downPaymentAmount = paidAmt;
                }
                this.calculateEmi();
            }
        },

         normalizeItems() {
                const defaultTaxRate = parseFloat(this.vatRate) || 0;
                this.items = this.items.map((item) => {
                    const quantity = parseFloat(item.quantity) || 0;
                    const unitPrice = parseFloat(item.unit_price) || 0;
                    const productId = item.product_id ? String(item.product_id) : '';
                    const productMeta = this.pkProduct(productId);
                    const stockQuantity = productMeta ?
                        (parseFloat(productMeta.stock_quantity) || 0) :
                        (parseFloat(item.stock_quantity) || 0);

                    const vatType = item.vat_type || (productMeta ? productMeta.vat_type : '');
                    const productName = item.product_name || (productMeta ? productMeta.name : '');

                    return {
                        ...item,
                        id: item.id || '',
                        product_id: productId,
                        category_path: Array.isArray(item.category_path) ? item.category_path : [],
                        category_id: item.category_id ? String(item.category_id) : '',
                        description: item.description ?? '',
                        category_name: item.category_name || '',
                        vat_type: vatType,
                        product_name: productName,
                        hs_code: item.hs_code || (productMeta ? productMeta.hs_code : ''),
                        chassis_number: item.chassis_number || (productMeta ? productMeta.chassis_number : ''),
                        has_warranty: item.has_warranty !== undefined ? [true, 1, '1', 'true'].includes(item.has_warranty) : (productMeta ? Boolean(productMeta.has_warranty) : false),
                        warranty_duration: item.warranty_duration || (productMeta ? productMeta.warranty_duration : 0),
                        warranty_type: item.warranty_type || (productMeta ? productMeta.warranty_type : ''),
                        stock_quantity: stockQuantity,
                        quantity: quantity || 1,
                        unit_price: unitPrice,
                        tax_rate: item.tax_rate !== undefined && item.tax_rate !== null && item.tax_rate !== '' ?
                            parseFloat(item.tax_rate) : defaultTaxRate,
                        total: quantity * unitPrice,

                        // PRESERVE EXISTING WARRANTY COMPONENT FIELDS from server
                        serial_number: item.serial_number || '',
                        battery_serial_numbers: item.battery_serial_numbers || '',
                        motor_number: item.motor_number || '',
                        controller_number: item.controller_number || '',
                        converter_number: item.converter_number || '',

                        // PRESERVE component warranty durations from server
                        battery_warranty_duration: item.battery_warranty_duration || 0,
                        motor_warranty_duration: item.motor_warranty_duration || 0,
                        controller_warranty_duration: item.controller_warranty_duration || 0,
                        converter_warranty_duration: item.converter_warranty_duration || 0,

                        // PRESERVE component warranty end dates from server
                        battery_warranty_end_date: item.battery_warranty_end_date || null,
                        motor_warranty_end_date: item.motor_warranty_end_date || null,
                        controller_warranty_end_date: item.controller_warranty_end_date || null,
                        converter_warranty_end_date: item.converter_warranty_end_date || null,

                        // PRESERVE component flags from server
                        has_battery_warranty: item.has_battery_warranty === true || item.has_battery_warranty === 1 || item.has_battery_warranty === '1' || item.has_battery_warranty === 'true',
                        has_motor_warranty: item.has_motor_warranty === true || item.has_motor_warranty === 1 || item.has_motor_warranty === '1' || item.has_motor_warranty === 'true',
                        has_controller_warranty: item.has_controller_warranty === true || item.has_controller_warranty === 1 || item.has_controller_warranty === '1' || item.has_controller_warranty === 'true',
                        has_converter_warranty: item.has_converter_warranty === true || item.has_converter_warranty === 1 || item.has_converter_warranty === '1' || item.has_converter_warranty === 'true',

                        // ========== ADD INSURANCE FIELDS PRESERVATION ==========
                        has_insurance: item.has_insurance === true || item.has_insurance === 1 || item.has_insurance === '1' || item.has_insurance === 'true',
                        insurance_company_name: item.insurance_company_name || '',
                        policy_number: item.policy_number || '',
                        insurance_type: item.insurance_type || 'comprehensive',
                        insurance_amount: item.insurance_amount || 0,
                        premium_amount: item.premium_amount || 0,
                        insurance_start_date: item.insurance_start_date || null,
                        insurance_expiry_date: item.insurance_expiry_date || null,
                        insurance_renewal_status: item.insurance_renewal_status || 'not_due',
                        insurance_terms: item.insurance_terms || '',
                    };
                });
            },

        addItem() {
                this.items.push({
                    product_id: '',
                    id: '',
                    category_path: [],
                    category_id: '',
                    product_name: '',
                    description: '',
                    category_name: '',
                    vat_type: '',
                    hs_code: '',
                    has_warranty: false,
                    warranty_duration: 0,
                    warranty_type: '',
                    stock_quantity: 0,
                    quantity: 1,
                    unit_price: 0,
                    tax_rate: parseFloat(this.vatRate) || 0,
                    total: 0,
                    // Warranty fields
                    serial_number: '',
                    has_battery_warranty: false,
                    battery_warranty_duration: 0,
                    battery_serial_numbers: '',
                    battery_warranty_end_date: null,
                    has_motor_warranty: false,
                    motor_warranty_duration: 0,
                    motor_number: '',
                    motor_warranty_end_date: null,
                    has_controller_warranty: false,
                    controller_warranty_duration: 0,
                    controller_number: '',
                    controller_warranty_end_date: null,
                    has_converter_warranty: false,
                    converter_warranty_duration: 0,
                    converter_number: '',
                    converter_warranty_end_date: null,
                    // ========== ADD INSURANCE FIELDS ==========
                    has_insurance: false,
                    insurance_company_name: '',
                    policy_number: '',
                    insurance_type: 'comprehensive',
                    insurance_amount: 0,
                    premium_amount: 0,
                    insurance_start_date: null,
                    insurance_expiry_date: null,
                    insurance_renewal_status: 'not_due',
                    insurance_terms: '',
                });
                const newIndex = this.items.length - 1;
                // Don't auto-expand new items
            },

        removeItem(index) {
            this.items.splice(index, 1);
            this.calculateGrandTotal();
            this.countWarrantyEligible();
        },

        onPickerProductSelected(item, index, prod) {
    if (!prod) {
        this.onPickerProductCleared(item);
        return;
    }
    item.unit_price = parseFloat(prod.selling_price) || 0;
    item.hs_code = prod.hs_code || '';
    item.chassis_number = prod.chassis_number || '';
    item.vat_type = prod.vat_type || '';
    item.tax_rate = parseFloat(this.vatRate) || 0;
    item.has_warranty = Boolean(prod.has_warranty);
    item.warranty_duration = prod.warranty_duration || 0;
    item.warranty_type = prod.warranty_type || '';
    item.stock_quantity = parseFloat(prod.stock_quantity) || 0;
    
    this.initWarrantyForItem(item, prod);
    
    // CRITICAL FIX: has_warranty might be updated by initWarrantyForItem
    // So ensure it's set correctly
    item.has_warranty = item.has_warranty || 
                        item.has_battery_warranty || 
                        item.has_motor_warranty || 
                        item.has_controller_warranty || 
                        item.has_converter_warranty;

    // Auto-expand if the product has any warranty components
    if (this.hasAnyWarrantyData(item)) {
        this.expandedWarrantyItems.add(index);
    }
    
    this.calculateGrandTotal();
    this.countWarrantyEligible();
},

        // REPLACED onPickerProductCleared method
        onPickerProductCleared(item) {
            item.unit_price = 0;
            item.vat_type = '';
            item.hs_code = '';
            item.has_warranty = false;
            item.warranty_duration = 0;
            item.warranty_type = '';
            item.stock_quantity = 0;
            
            // Reset warranty fields
            item.serial_number = '';
            item.has_battery_warranty = false;
            item.battery_warranty_duration = 0;
            item.battery_serial_numbers = '';
            item.battery_warranty_end_date = null;
            item.has_motor_warranty = false;
            item.motor_warranty_duration = 0;
            item.motor_number = '';
            item.motor_warranty_end_date = null;
            item.has_controller_warranty = false;
            item.controller_warranty_duration = 0;
            item.controller_number = '';
            item.controller_warranty_end_date = null;
            item.has_converter_warranty = false;
            item.converter_warranty_duration = 0;
            item.converter_number = '';
            item.converter_warranty_end_date = null;
            
            this.calculateGrandTotal();
            this.countWarrantyEligible();
        },

        formatStockQuantity(value) {
            const qty = parseFloat(value);
            if (!Number.isFinite(qty)) {
                return '0';
            }
            return qty % 1 === 0 ? String(qty) : qty.toFixed(2);
        },

        calculateTotal(index) {
            const item = this.items[index];
            item.total = item.quantity * item.unit_price;
            this.calculateGrandTotal();
        },

        calculateGrandTotal() {
            const normalizedVatRate = parseFloat(this.vatRate) || 0;

            this.items.forEach((item) => {
                item.tax_rate = normalizedVatRate;
            });

            this.subtotal = this.items.reduce((sum, item) => {
                const lineTotal = (parseFloat(item.quantity) || 0) * (parseFloat(item.unit_price) || 0);
                item.total = lineTotal;
                return sum + lineTotal;
            }, 0);
            this.vatExemptAmount = this.items.reduce((sum, item) => {
                const lineTotal = (parseFloat(item.quantity) || 0) * (parseFloat(item.unit_price) || 0);
                return sum + (this.isVatExempt(item) ? lineTotal : 0);
            }, 0);
            this.taxableAmount = Math.max(this.subtotal - this.vatExemptAmount, 0);
            this.totalTax = this.subtotal * normalizedVatRate / 100;
            this.grandTotal = this.subtotal + this.totalTax - this.discount;

            if (this.paymentFacility === 'finance') {
                const down = parseFloat(this.downPaymentAmount) || 0;
                this.financeAmount = Math.max(this.grandTotal - down, 0);
            } else {
                this.financeAmount = 0;
            }
            if (this.hasEmi) {
                this.calculateEmi();
            }
            this.calculatePaymentSummary();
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
        },

        // NEW WARRANTY METHODS
        toggleProductWarrantyDetails(index) {
            if (this.expandedWarrantyItems.has(index)) {
                this.expandedWarrantyItems.delete(index);
            } else {
                this.expandedWarrantyItems.add(index);
            }
            this.$forceUpdate();
        },

       toggleComponentWarranty(itemIndex, component, enabled) {
    const item = this.items[itemIndex];
    const flagField = `has_${component}_warranty`;
    const durationField = `${component}_warranty_duration`;
    const numberField = `${component}_number`;
    const serialNumbersField = component === 'battery' ? 'battery_serial_numbers' : null;
    
    item[flagField] = enabled;
    
    if (enabled) {
        if (item[durationField] === undefined || item[durationField] === null || item[durationField] === 0) {
            const productMeta = this.pkProduct(item.product_id);
            if (productMeta && productMeta[durationField]) {
                item[durationField] = productMeta[durationField];
            } else {
                item[durationField] = 12;
            }
        }
        if (component === 'battery' && !item[serialNumbersField]) {
            item[serialNumbersField] = '';
        }
        if (component !== 'battery' && !item[numberField]) {
            item[numberField] = '';
        }
    } else {
        item[durationField] = 0;
    }
    
    // CRITICAL FIX: Update has_warranty based on component warranties
    item.has_warranty = item.has_battery_warranty || 
                        item.has_motor_warranty || 
                        item.has_controller_warranty || 
                        item.has_converter_warranty;
    
    this.updateComponentWarrantyEndDate(itemIndex, component);
    this.countWarrantyEligible();
},

        updateComponentWarrantyEndDate(itemIndex, component) {
            const item = this.items[itemIndex];
            const durationField = `${component}_warranty_duration`;
            const endDateField = `${component}_warranty_end_date`;
            const duration = parseInt(item[durationField]) || 0;
            
            if (duration > 0 && this.warrantyStartDate) {
                const startDate = new Date(this.warrantyStartDate);
                const endDate = new Date(startDate);
                endDate.setMonth(endDate.getMonth() + duration);
                item[endDateField] = endDate.toISOString().split('T')[0];
            } else {
                item[endDateField] = null;
            }
        },

        // REPLACED countWarrantyEligible method
        countWarrantyEligible() {
            this.warrantyEligibleCount = this.items.filter(item => 
                item.has_warranty || 
                item.has_battery_warranty || 
                item.has_motor_warranty || 
                item.has_controller_warranty || 
                item.has_converter_warranty
            ).length;
        },

   initWarrantyForItem(item, product) {
    // If item already has component warranty data from server, preserve it
    if (item.has_battery_warranty !== undefined && item.has_battery_warranty !== null) {
        // Flags already set from normalizeItems, just ensure durations are set
        if (item.has_battery_warranty && (!item.battery_warranty_duration || item.battery_warranty_duration === 0)) {
            item.battery_warranty_duration = product?.battery_warranty_duration || 12;
        }
        if (item.has_motor_warranty && (!item.motor_warranty_duration || item.motor_warranty_duration === 0)) {
            item.motor_warranty_duration = product?.motor_warranty_duration || 12;
        }
        if (item.has_controller_warranty && (!item.controller_warranty_duration || item.controller_warranty_duration === 0)) {
            item.controller_warranty_duration = product?.controller_warranty_duration || 12;
        }
        if (item.has_converter_warranty && (!item.converter_warranty_duration || item.converter_warranty_duration === 0)) {
            item.converter_warranty_duration = product?.converter_warranty_duration || 12;
        }
    } else if (product) {
        // New product - use product defaults
        item.battery_warranty_duration = product.battery_warranty_duration || 0;
        item.motor_warranty_duration = product.motor_warranty_duration || 0;
        item.controller_warranty_duration = product.controller_warranty_duration || 0;
        item.converter_warranty_duration = product.converter_warranty_duration || 0;

        item.has_battery_warranty = (item.battery_warranty_duration > 0);
        item.has_motor_warranty = (item.motor_warranty_duration > 0);
        item.has_controller_warranty = (item.controller_warranty_duration > 0);
        item.has_converter_warranty = (item.converter_warranty_duration > 0);
    } else {
        // No product - set defaults
        if (item.has_battery_warranty === undefined) item.has_battery_warranty = false;
        if (item.has_motor_warranty === undefined) item.has_motor_warranty = false;
        if (item.has_controller_warranty === undefined) item.has_controller_warranty = false;
        if (item.has_converter_warranty === undefined) item.has_converter_warranty = false;
        
        if (item.battery_warranty_duration === undefined) item.battery_warranty_duration = 0;
        if (item.motor_warranty_duration === undefined) item.motor_warranty_duration = 0;
        if (item.controller_warranty_duration === undefined) item.controller_warranty_duration = 0;
        if (item.converter_warranty_duration === undefined) item.converter_warranty_duration = 0;
    }

    // CRITICAL FIX: Set has_warranty to true if ANY component warranty is enabled
    item.has_warranty = item.has_warranty || 
                        item.has_battery_warranty || 
                        item.has_motor_warranty || 
                        item.has_controller_warranty || 
                        item.has_converter_warranty;

    // Ensure end dates are set if needed
    if (item.battery_warranty_end_date === undefined) item.battery_warranty_end_date = null;
    if (item.motor_warranty_end_date === undefined) item.motor_warranty_end_date = null;
    if (item.controller_warranty_end_date === undefined) item.controller_warranty_end_date = null;
    if (item.converter_warranty_end_date === undefined) item.converter_warranty_end_date = null;
    
    // Ensure serial numbers are set
    if (item.battery_serial_numbers === undefined) item.battery_serial_numbers = '';
    if (item.motor_number === undefined) item.motor_number = '';
    if (item.controller_number === undefined) item.controller_number = '';
    if (item.converter_number === undefined) item.converter_number = '';
    if (item.serial_number === undefined) item.serial_number = '';

    // Update end dates based on warranty start date
    if (this.warrantyStartDate) {
        const idx = this.items.indexOf(item);
        if (item.has_battery_warranty && item.battery_warranty_duration) {
            this.updateComponentWarrantyEndDate(idx, 'battery');
        }
        if (item.has_motor_warranty && item.motor_warranty_duration) {
            this.updateComponentWarrantyEndDate(idx, 'motor');
        }
        if (item.has_controller_warranty && item.controller_warranty_duration) {
            this.updateComponentWarrantyEndDate(idx, 'controller');
        }
        if (item.has_converter_warranty && item.converter_warranty_duration) {
            this.updateComponentWarrantyEndDate(idx, 'converter');
        }
    }
},

        updateWarrantyStartDate(date) {
            this.warrantyStartDate = date;
            this.items.forEach((item, idx) => {
                if (item.has_battery_warranty && item.battery_warranty_duration) {
                    this.updateComponentWarrantyEndDate(idx, 'battery');
                }
                if (item.has_motor_warranty && item.motor_warranty_duration) {
                    this.updateComponentWarrantyEndDate(idx, 'motor');
                }
                if (item.has_controller_warranty && item.controller_warranty_duration) {
                    this.updateComponentWarrantyEndDate(idx, 'controller');
                }
                if (item.has_converter_warranty && item.converter_warranty_duration) {
                    this.updateComponentWarrantyEndDate(idx, 'converter');
                }
            });
        },

        selectEmiTemplate(id, rate, type, tenure, downPct, processingFee) {
            this.emiTemplateId = id;
            if (id) {
                this.emiInterestRate = rate || 0;
                this.emiInterestType = type || 'flat';
                this.emiTenureMonths = tenure || 12;
                if (downPct > 0) {
                    this.emiDownPayment = Math.round(this.grandTotal * (downPct / 100) * 100) / 100;
                    if (this.paymentStatus === 'partial') {
                        this.paidAmount = this.emiDownPayment;
                    }
                }
            }
            this.calculateEmi();
        },

        syncPaidToDownPayment() {
            if (this.hasEmi && this.paymentStatus === 'partial') {
                this.emiDownPayment = parseFloat(this.paidAmount) || 0;
                this.downPaymentAmount = this.emiDownPayment;
                this.calculateEmi();
                return;
            }
            if (this.paymentFacility === 'finance' && this.paymentStatus === 'partial') {
                this.downPaymentAmount = parseFloat(this.paidAmount) || 0;
            }
            this.calculateGrandTotal();
        },

        syncDownPaymentToPaid() {
            const downPayment = this.hasEmi ? parseFloat(this.emiDownPayment) || 0 : parseFloat(this.downPaymentAmount) || 0;
            this.downPaymentAmount = downPayment;
            if (this.hasEmi) {
                this.emiDownPayment = downPayment;
            }
            if (this.paymentStatus === 'partial') {
                this.paidAmount = downPayment;
            }
            this.calculateGrandTotal();
        },

        calculateEmi() {
            if (!this.hasEmi || this.grandTotal <= 0 || this.emiTenureMonths <= 0 || this.paymentStatus === 'paid') {
                this.emiAmount = 0;
                this.emiFinancedAmount = 0;
                this.emiTotalInterest = 0;
                this.emiTotalPayable = 0;
                if (this.paymentFacility !== 'finance') {
                    this.monthlyInstallment = 0;
                }
                return;
            }

            let downPayment = parseFloat(this.emiDownPayment) || 0;
            
            if (this.paymentStatus === 'partial') {
                const paidAmt = parseFloat(this.paidAmount) || 0;
                if (paidAmt > downPayment) {
                    downPayment = paidAmt;
                    this.emiDownPayment = paidAmt;
                }
            }
            
            this.emiFinancedAmount = this.grandTotal - downPayment;
            this.downPaymentAmount = downPayment;
            this.financeAmount = this.emiFinancedAmount;
            this.financeInterestRate = parseFloat(this.emiInterestRate) || 0;
            this.financePeriodMonths = parseInt(this.emiTenureMonths) || 0;

            if (this.emiFinancedAmount <= 0) {
                this.emiAmount = 0;
                this.emiTotalInterest = 0;
                this.emiTotalPayable = 0;
                this.monthlyInstallment = 0;
                return;
            }

            const principal = this.emiFinancedAmount;
            const annualRate = parseFloat(this.emiInterestRate) || 0;
            const tenure = parseInt(this.emiTenureMonths) || 12;

            if (this.emiInterestType === 'reducing') {
                if (annualRate === 0) {
                    this.emiAmount = principal / tenure;
                    this.emiTotalInterest = 0;
                    this.emiTotalPayable = principal + downPayment;
                } else {
                    const monthlyRate = annualRate / (12 * 100);
                    const power = Math.pow(1 + monthlyRate, tenure);
                    this.emiAmount = principal * monthlyRate * power / (power - 1);
                    const totalAmt = this.emiAmount * tenure;
                    this.emiTotalInterest = totalAmt - principal;
                    this.emiTotalPayable = totalAmt + downPayment;
                }
            } else {
                const totalInterest = (principal * annualRate * tenure) / (12 * 100);
                const totalAmt = principal + totalInterest;
                this.emiAmount = totalAmt / tenure;
                this.emiTotalInterest = totalInterest;
                this.emiTotalPayable = totalAmt + downPayment;
            }

            this.emiAmount = Math.round(this.emiAmount * 100) / 100;
            this.emiTotalInterest = Math.round(this.emiTotalInterest * 100) / 100;
            this.emiTotalPayable = Math.round(this.emiTotalPayable * 100) / 100;
            this.monthlyInstallment = this.emiAmount;
        }
    }
}

function customerAutocomplete() {
    return {
        customerNameInput: {!! json_encode(old('customer_name', $duplicateFrom->customer_name ?? $bill->customer_name ?? '')) !!},
        customerId: '',
        results: [],
        showDropdown: false,

        async searchCustomers() {
            if (this.customerNameInput.length < 2) {
                this.results = [];
                this.showDropdown = false;
                return;
            }
            try {
                const res = await fetch(`{{ route('customers.search') }}?q=${encodeURIComponent(this.customerNameInput)}`);
                this.results = await res.json();
                this.showDropdown = this.results.length > 0;
            } catch (e) {
                this.results = [];
            }
        },

        selectCustomer(c) {
            this.customerNameInput = c.name;
            this.customerId = c.id;
            this.showDropdown = false;
            const form = this.$el.closest('form');
            const phoneInput = form.querySelector('[name="customer_phone"]');
            const addressInput = form.querySelector('[name="customer_address"]');
            const emailInput = form.querySelector('[name="customer_email"]');
            const taxInput = form.querySelector('[name="customer_tax_number"]');
            if (phoneInput && c.phone) phoneInput.value = c.phone;
            const address = c.present_address || c.address;
            if (addressInput && address) addressInput.value = address;
            if (emailInput && c.email) emailInput.value = c.email;
            const taxNumber = c.tax_number || c.pan_number || c.vat_number || '';
            if (taxInput && taxNumber) {
                taxInput.value = taxNumber;
                taxInput.dispatchEvent(new Event('input'));
            }
            const billFormEl = document.querySelector('[x-data*="billForm"]');
            if (billFormEl && billFormEl.__x) {
                billFormEl.__x.$data.customerTaxNumber = taxNumber;
            }
        }
    }
}
</script>
@endpush
@endsection