@extends('layouts.app')

@section('title', isset($job) && !isset($isDuplicate) ? 'Edit Job Bill' : 'Create Job Bill')

@section('content')
<div class="space-y-6" x-data="jobBillForm()">
    <!-- Header -->
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-white">{{ isset($isDuplicate) ? 'Duplicate Job Bill' : (isset($job) ? 'Edit Job Bill' : 'Create New Job Bill') }}</h1>
            <p class="text-gray-500 dark:text-gray-400">{{ isset($isDuplicate) ? 'Create a new job bill from existing' : (isset($job) ? 'Update job bill details' : 'Create a new job sales invoice') }}</p>
        </div>
        <a href="{{ route('jobs.index') }}" class="px-4 py-2 text-gray-600 hover:text-gray-800 dark:text-white">
            <i class="fas fa-arrow-left mr-2"></i> Back to Jobs
        </a>
    </div>

    <form action="{{ isset($job) && !isset($isDuplicate) ? route('jobs.update', $job) : route('jobs.store') }}" method="POST" class="space-y-6">
        @csrf
        @if(isset($job) && !isset($isDuplicate))
        @method('PUT')
        @endif

        <!-- Search Ticket -->
        <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">Search Ticket</h3>
            <div x-data="ticketAutocomplete()" class="relative">
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Ticket Number</label>
                <input type="text" x-model="ticketNumberInput" @input.debounce.400ms="searchTickets()" @focus="showDropdown = ticketNumberInput.length >= 2 && results.length > 0" @keydown.escape="showDropdown = false"
                    class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                    placeholder="Type to search ticket number..." autocomplete="off">
                <input type="hidden" name="ticket_id" x-model="ticketId">

                <div x-show="showDropdown && results.length > 0" @click.outside="showDropdown = false" x-cloak
                    class="absolute z-50 left-0 right-0 mt-1 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-lg shadow-lg max-h-60 overflow-y-auto">
                    <template x-for="ticket in results" :key="ticket.id">
                        <button type="button" @click="selectTicket(ticket)"
                            class="w-full text-left px-4 py-2 hover:bg-primary-50 dark:hover:bg-gray-700 border-b border-gray-100 dark:border-gray-700 last:border-0">
                            <div class="text-sm font-medium text-gray-800 dark:text-white">
                                <span x-text="ticket.ticket_number"></span> - <span x-text="ticket.register_number || 'No Reg.'"></span>
                            </div>
                            <div class="text-xs text-gray-500 dark:text-gray-400">
                                <span x-text="ticket.customer_name || 'No customer'"></span>
                                <span x-show="ticket.contact_number"> | <span x-text="ticket.contact_number"></span></span>
                            </div>
                        </button>
                    </template>
                </div>
            </div>
        </div>

        <!-- Customer & Vehicle Details -->
        <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">Customer & Vehicle Details</h3>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Customer Name *</label>
                    <input type="text" name="customer_name" x-model="customerName" required
                        class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                        placeholder="Customer name">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Contact Number</label>
                    <input type="text" name="contact_number" x-model="contactNumber"
                        class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                        placeholder="Contact number">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Address</label>
                    <input type="text" name="customer_address" x-model="customerAddress"
                        class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                        placeholder="Customer address">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Registration Number</label>
                    <input type="text" name="register_number" x-model="registerNumber"
                        class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                        placeholder="Registration number">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Vehicle Brand</label>
                    <input type="text" name="vehicle_brand" x-model="vehicleBrand"
                        class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                        placeholder="Vehicle brand">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Vehicle Model</label>
                    <input type="text" name="vehicle_model" x-model="vehicleModel"
                        class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                        placeholder="Vehicle model">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Engine/Motor No.</label>
                    <input type="text" name="engine_number" x-model="engineNumber"
                        class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                        placeholder="Engine or motor number">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">VIN No.</label>
                    <input type="text" name="vin_number" x-model="vinNumber"
                        class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                        placeholder="Vehicle Identification Number">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Fuel/Battery</label>
                    <input type="text" name="fuel_battery_type" x-model="fuelBatteryType"
                        class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                        placeholder="Fuel or battery type">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">PAN/VAT Number</label>
                    <input type="text" name="customer_vat" x-model="customerVat"
                        class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                        placeholder="PAN/VAT number">
                </div>
            </div>

            <div x-show="grandTotal > 5000 && (!customerVat || customerVat.trim() === '')" x-cloak
                class="mt-4 p-3 bg-yellow-50 dark:bg-yellow-900/20 border border-yellow-300 dark:border-yellow-700 rounded-lg flex items-center gap-3">
                <i class="fas fa-exclamation-triangle text-yellow-600 dark:text-yellow-400"></i>
                <span class="text-sm text-yellow-800 dark:text-yellow-300">IRD requires PAN/VAT for bills exceeding Rs. 5,000. Please enter the customer's tax number.</span>
            </div>
        </div>

        <!-- Bill Details -->
        <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">Bill Details</h3>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Bill Number</label>
                    <input type="text" name="bill_number" value="{{ old('bill_number', $job->bill_number ?? $nextBillNumber ?? '') }}"
                        class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-gray-50 dark:bg-gray-600 text-gray-800 dark:text-white" readonly>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Bill Date *</label>
                    <x-date-input name="bill_date" :value="old('bill_date', isset($job) ? $job->bill_date->toDateString() : date('Y-m-d'))" required />
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Due Date</label>
                    <x-date-input name="due_date" :value="old('due_date', isset($job) && $job->due_date ? $job->due_date->toDateString() : '')" />
                </div>
            </div>
        </div>

        <!-- Items Section -->
        <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white">Items</h3>
                <div class="flex gap-2">
                    <button type="button" @click="addItem()" class="px-4 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors">
                        <i class="fas fa-plus mr-2"></i> Add Product
                    </button>
                    <button type="button" @click="openCustomItemModal()" class="px-4 py-2 bg-emerald-500 text-white rounded-lg hover:bg-emerald-600 transition-colors">
                        <i class="fas fa-plus mr-2"></i> Add Custom Item
                    </button>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="text-left text-sm text-gray-500 dark:text-gray-400 border-b">
                            <th class="pb-3 font-medium w-12 text-center">S. No</th>
                            <th class="pb-3 font-medium">Category &amp; Product</th>
                            <th class="pb-3 font-medium w-32">HS Code</th>
                            <th class="pb-3 font-medium w-20 text-center">Qty</th>
                            <th class="pb-3 font-medium w-32 text-right">Rate Excl. VAT</th>
                            <th class="pb-3 font-medium w-36 text-right">Amount</th>
                            <th class="pb-3 font-medium w-10"></th>
                        </tr>
                    </thead>
                    <tbody>
                        <template x-for="(item, index) in items" :key="index">
                            <tr class="border-b border-gray-100 dark:border-gray-700">
                                <input type="hidden" :name="'items['+index+'][id]'" x-model="item.id">
                                <input type="hidden" :name="'items['+index+'][item_type]'" x-model="item.item_type">
                                <input type="hidden" :name="'items['+index+'][product_id]'" :value="item.product_id || ''">

                                <td class="py-3 pr-3 align-top text-center text-sm text-gray-500" x-text="index + 1"></td>

                                <td class="py-3 pr-3 align-top">
                                    <!-- Custom Item (Editable in form) -->
                                    <template x-if="item.item_type === 'custom'">
                                        <div class="space-y-2">
                                            <select :name="'items['+index+'][category_name]'" x-model="item.category_name"
                                                class="w-full px-3 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-sm text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500">
                                                <option value="">Select Category</option>
                                                <option value="Lubricant">Lubricant</option>
                                                <option value="Spare Parts">Spare Parts</option>
                                                <option value="Dent/Paint">Dent/Paint</option>
                                                <option value="Labour">Labour</option>
                                            </select>
                                            <input type="text" :name="'items['+index+'][product_name]'" x-model="item.product_name"
                                                class="w-full px-3 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-sm text-gray-800 dark:text-white"
                                                placeholder="Item name">
                                            <!-- Hidden inputs for custom items -->
                                            <input type="hidden" :name="'items['+index+'][description]'" x-model="item.description">
                                        </div>
                                    </template>

                                    <!-- Regular Product (Uses picker) -->
                                    <template x-if="item.item_type !== 'custom'">
                                        <div>
                                            @include('partials.product-picker-cell')
                                            <div class="mt-1 text-xs text-amber-600 dark:text-amber-400" x-show="!item.product_id && item.product_name">
                                                Saved product: <span class="font-medium" x-text="item.product_name"></span>
                                            </div>
                                            <!-- CRITICAL: All hidden inputs MUST be here -->
                                            <input type="hidden" :name="'items['+index+'][category_id]'" x-model="item.category_id">
                                            <input type="hidden" :name="'items['+index+'][category_name]'" x-model="item.category_name">
                                            <input type="hidden" :name="'items['+index+'][description]'" x-model="item.description">
                                            <input type="hidden" :name="'items['+index+'][vat_type]'" x-model="item.vat_type">
                                        </div>
                                    </template>
                                </td>

                                <!-- HS Code Column -->
                                <td class="py-3 pr-3 align-top">
                                    <template x-if="item.item_type === 'custom'">
                                        <input type="text" :name="'items['+index+'][hs_code]'" x-model="item.hs_code"
                                            class="w-full px-3 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-sm text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500"
                                            placeholder="HS Code">
                                    </template>
                                    <template x-if="item.item_type !== 'custom'">
                                        <div class="w-full px-3 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-gray-50 dark:bg-gray-700/60 text-sm text-gray-800 dark:text-white"
                                            x-text="item.hs_code || '—'"></div>
                                    </template>
                                </td>

                                <!-- Quantity Column -->
                                <td class="py-3 pr-3 align-top text-center">
                                    <input type="number" :name="'items['+index+'][quantity]'" x-model="item.quantity" @input="calculateTotal(index)" min="1" step="any"
                                        class="w-20 px-3 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-center text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                                    <div class="mt-1 text-xs text-gray-500" x-show="item.item_type !== 'custom' && item.product_id">
                                        Stock: <span x-text="formatStockQuantity(item.stock_quantity)"></span>
                                    </div>
                                </td>

                                <!-- Rate Column -->
                                <td class="py-3 pr-3 align-top">
                                    <input type="number" :name="'items['+index+'][unit_price]'" x-model="item.unit_price" @input="calculateTotal(index)" step="0.01"
                                        class="w-full px-3 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-right text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                                </td>

                                <!-- Amount Column -->
                                <td class="py-3 pr-3 align-top text-right">
                                    <div class="font-semibold" x-text="'Rs. ' + item.total.toFixed(2)"></div>
                                    <input type="hidden" :name="'items['+index+'][tax_rate]'" x-model="item.tax_rate">
                                    <input type="hidden" :name="'items['+index+'][total]'" x-model="item.total">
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
                <p>No items added yet. Click "Add Product" to select from inventory or "Add Custom Item" to create manual items.</p>
            </div>
        </div>

        <!-- Custom Item Modal (Same as main bill form style) -->
        <div x-show="showCustomModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto" style="display: none;">
            <div class="flex items-center justify-center min-h-screen px-4">
                <div class="fixed inset-0 bg-gray-500 bg-opacity-75 dark:bg-gray-900 dark:bg-opacity-75 transition-opacity" @click="showCustomModal = false"></div>
                <div class="relative bg-white dark:bg-gray-800 rounded-lg shadow-xl max-w-md w-full">
                    <div class="p-4 border-b border-gray-200 dark:border-gray-700 flex justify-between items-center">
                        <h3 class="text-lg font-semibold text-gray-800 dark:text-white">Add Custom Item</h3>
                        <button type="button" @click="showCustomModal = false" class="text-gray-400 hover:text-gray-500">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                    <div class="p-4 space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Category *</label>
                            <select x-model="customItem.category" class="w-full px-3 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700">
                                <option value="">Select Category</option>
                                <option value="Lubricant">Lubricant</option>
                                <option value="Spare Parts">Spare Parts</option>
                                <option value="Dent/Paint">Dent/Paint</option>
                                <option value="Labour">Labour</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Item Name *</label>
                            <input type="text" x-model="customItem.name" class="w-full px-3 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700" placeholder="Enter item name">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">HS Code</label>
                            <input type="text" x-model="customItem.hs_code" class="w-full px-3 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700" placeholder="HS Code (optional)">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Description</label>
                            <textarea x-model="customItem.description" rows="2" class="w-full px-3 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700" placeholder="Item description (optional)"></textarea>
                        </div>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Quantity *</label>
                                <input type="number" x-model="customItem.quantity" min="1" step="any" class="w-full px-3 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Rate (excl. VAT) *</label>
                                <input type="number" x-model="customItem.rate" step="0.01" min="0" class="w-full px-3 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700">
                            </div>
                        </div>
                    </div>
                    <div class="p-4 border-t border-gray-200 dark:border-gray-700 flex justify-end gap-3">
                        <button type="button" @click="showCustomModal = false" class="px-4 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50 dark:border-gray-600 dark:text-gray-300 dark:hover:bg-gray-700">
                            Cancel
                        </button>
                        <button type="button" @click="addCustomItem()" class="px-4 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600">
                            Add Item
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Summary Section -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">Notes</h3>
                <textarea name="notes" rows="4"
                    class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                    placeholder="Add any notes or terms...">{{ old('notes', $duplicateFrom->notes ?? $job->notes ?? ($defaultTerms ?? '')) }}</textarea>
            </div>

            <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">Summary</h3>
                <div class="space-y-3">
                    <div class="flex justify-between">
                        <span class="text-gray-600 dark:text-gray-400">Subtotal</span>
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
                        <input type="number" name="paid_amount" x-model="paidAmount" @input="syncPaidAmount()" step="0.01"
                            class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                    </div>
                </div>

                <div class="mt-6 space-y-3 border-t border-gray-100 dark:border-gray-700 pt-4">
                    <h4 class="text-sm font-semibold text-gray-700 dark:text-gray-300">Payment Breakdown</h4>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                        <div>
                            <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1">Payment Method 1</label>
                            <select name="payment_method_1" x-model="paymentMethod1" @change="onPaymentMethodChange(1)" :disabled="paymentStatus === 'unpaid'"
                                class="w-full px-3 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-sm text-gray-800 dark:text-white">
                                <option value="">Select</option>
                                <option value="cash">Cash</option>
                                <option value="bank_transfer">Bank Transfer</option>
                                <option value="card">Card</option>
                                <option value="esewa">eSewa</option>
                                <option value="khalti">Khalti</option>
                                <option value="cheque">Cheque</option>
                            </select>
                            <div x-show="paymentMethod1" x-transition class="mt-2">
                                <input type="number" name="payment_amount_1" x-model="paymentAmount1" @input="onPaymentAmountInput(1)" step="0.01" min="0"
                                    class="w-full px-3 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-sm text-gray-800 dark:text-white"
                                    placeholder="0.00">
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1">Payment Method 2</label>
                            <select name="payment_method_2" x-model="paymentMethod2" @change="onPaymentMethodChange(2)" :disabled="paymentStatus === 'unpaid'"
                                class="w-full px-3 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-sm text-gray-800 dark:text-white">
                                <option value="">Select</option>
                                <option value="cash">Cash</option>
                                <option value="bank_transfer">Bank Transfer</option>
                                <option value="card">Card</option>
                                <option value="esewa">eSewa</option>
                                <option value="khalti">Khalti</option>
                                <option value="cheque">Cheque</option>
                            </select>
                            <div x-show="paymentMethod2" x-transition class="mt-2">
                                <input type="number" name="payment_amount_2" x-model="paymentAmount2" @input="onPaymentAmountInput(2)" step="0.01" min="0"
                                    class="w-full px-3 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-sm text-gray-800 dark:text-white"
                                    placeholder="0.00">
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1">Payment Method 3</label>
                            <select name="payment_method_3" x-model="paymentMethod3" @change="onPaymentMethodChange(3)" :disabled="paymentStatus === 'unpaid'"
                                class="w-full px-3 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-sm text-gray-800 dark:text-white">
                                <option value="">Select</option>
                                <option value="cash">Cash</option>
                                <option value="bank_transfer">Bank Transfer</option>
                                <option value="card">Card</option>
                                <option value="esewa">eSewa</option>
                                <option value="khalti">Khalti</option>
                                <option value="cheque">Cheque</option>
                            </select>
                            <div x-show="paymentMethod3" x-transition class="mt-2">
                                <input type="number" name="payment_amount_3" x-model="paymentAmount3" @input="onPaymentAmountInput(3)" step="0.01" min="0"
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

        <!-- Actions -->
        <div class="flex justify-end space-x-4">
            <a href="{{ route('jobs.index') }}" class="px-6 py-3 border border-gray-200 dark:border-gray-600 text-gray-600 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                Cancel
            </a>
            <button type="submit" class="px-6 py-3 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors">
                <i class="fas fa-save mr-2"></i> {{ isset($job) && !isset($isDuplicate) ? 'Update Bill' : 'Create Bill' }}
            </button>
        </div>
    </form>
</div>

@include('partials.product-picker-scripts')

@push('scripts')
<script>
    function jobBillForm() {
    return {
        // Initialize product picker (same as main bill form)
        ...window.productPicker(@json($pickerCategories), @json($pickerProducts)),

        items: @json($jobItems ?? []),
        lockExistingItems: {{ isset($job) && !isset($isDuplicate) ? 'true' : 'false' }},

        ticketId: '{{ old('ticket_id', $ticketData['ticket_id'] ?? $duplicateFrom->ticket_id ?? $job->ticket_id ?? '') }}',
        ticketNumberInput: '{{ old('ticket_number', $ticketData['ticket_number'] ?? $duplicateFrom->ticket_number ?? $job->ticket_number ?? '') }}',

        // Customer fields - FIXED: All on one line
        customerName: '{{ old('customer_name', $duplicateFrom->customer_name ?? $job->customer_name ?? '') }}',
        contactNumber: '{{ old('contact_number', $duplicateFrom->contact_number ?? $job->contact_number ?? '') }}',
        customerAddress: '{{ old('customer_address', $duplicateFrom->customer_address ?? $job->customer_address ?? '') }}',
        registerNumber: '{{ old('register_number', $duplicateFrom->register_number ?? $job->register_number ?? '') }}',
        vehicleBrand: '{{ old('vehicle_brand', $duplicateFrom->vehicle_brand ?? $job->vehicle_brand ?? '') }}',
        vehicleModel: '{{ old('vehicle_model', $duplicateFrom->vehicle_model ?? $job->vehicle_model ?? '') }}',
        engineNumber: '{{ old('engine_number', $duplicateFrom->engine_number ?? $job->engine_number ?? '') }}',
        vinNumber: '{{ old('vin_number', $duplicateFrom->vin_number ?? $job->vin_number ?? '') }}',
        fuelBatteryType: '{{ old('fuel_battery_type', $duplicateFrom->fuel_battery_type ?? $job->fuel_battery_type ?? '') }}',
        customerVat: '{{ old('customer_vat', $duplicateFrom->customer_vat ?? $job->customer_vat ?? '') }}',

        // Financial fields - FIXED
        discount: {{ old('discount_amount', $job->discount_amount ?? 0) }},
        vatRate: {{ old('vat_rate', $job->vat_rate ?? (auth()->user()->company->settings['default_vat_rate'] ?? 13)) }},
        subtotal: 0,
        totalTax: 0,
        vatExemptAmount: 0,
        taxableAmount: 0,
        grandTotal: 0,

        // Payment fields - FIXED
        paymentStatus: '{{ old('payment_status', $job->payment_status ?? 'unpaid') }}',
        paidAmount: {{ old('paid_amount', $job->paid_amount ?? 0) }},
        paymentMethod1: '{{ old('payment_method_1', $job->payment_method_1 ?? '') }}',
        paymentMethod2: '{{ old('payment_method_2', $job->payment_method_2 ?? '') }}',
        paymentMethod3: '{{ old('payment_method_3', $job->payment_method_3 ?? '') }}',
        paymentAmount1: '{{ old('payment_amount_1', $job->payment_amount_1 ?? '') }}',
        paymentAmount2: '{{ old('payment_amount_2', $job->payment_amount_2 ?? '') }}',
        paymentAmount3: '{{ old('payment_amount_3', $job->payment_amount_3 ?? '') }}',
        paymentAmountTotal: 0,
        paymentDueAmount: 0,

        // Custom item modal
        showCustomModal: false,
        customItem: {
            category: '',
            name: '',
            hs_code: '',
            description: '',
            quantity: 1,
            rate: 0
        },

        init() {
            this.normalizeItems();

            // Initialize picker for each item
            this.items.forEach((item) => {
                if (item.item_type !== 'custom') {
                    this.initPickerItem(item);
                }
            });

            // Prefill ticket search when editing
            if (this.ticketId && this.ticketNumberInput) {
                this.$nextTick(() => {
                    this.prefillTicketData();
                });
            }

            // Reset payment methods if unpaid
            if (this.paymentStatus === 'unpaid') {
                this.paymentMethod1 = '';
                this.paymentMethod2 = '';
                this.paymentMethod3 = '';
                this.paymentAmount1 = '';
                this.paymentAmount2 = '';
                this.paymentAmount3 = '';
            }

            this.calculateGrandTotal();
            this.calculatePaymentSummary();
        },

        prefillTicketData() {
            console.log('Ticket prefill:', this.ticketNumberInput, this.ticketId);
        },

        normalizeItems() {
            const defaultTaxRate = parseFloat(this.vatRate) || 0;
            this.items = this.items.map((item) => {
                const quantity = parseFloat(item.quantity) || 0;
                const unitPrice = parseFloat(item.unit_price) || 0;
                const productId = item.product_id ? String(item.product_id) : '';
                const productMeta = this.pkProduct ? this.pkProduct(productId) : null;

                return {
                    ...item,
                    id: item.id || '',
                    item_type: item.item_type || (productId ? 'product' : 'custom'),
                    product_id: productId,
                    category_name: item.category_name || (productMeta?.category?.name || ''),
                    category_id: item.category_id ? String(item.category_id) : '',
                    category_path: Array.isArray(item.category_path) ? item.category_path : [],
                    product_name: item.product_name || (productMeta ? productMeta.name : ''),
                    hs_code: item.hs_code || (productMeta ? productMeta.hs_code : ''),
                    description: item.description ?? (productMeta ? productMeta.description : ''),
                    quantity: quantity || 1,
                    unit_price: unitPrice,
                    tax_rate: item.tax_rate !== undefined && item.tax_rate !== null && item.tax_rate !== '' ?
                        parseFloat(item.tax_rate) : defaultTaxRate,
                    total: quantity * unitPrice,
                    stock_quantity: parseFloat(item.stock_quantity) || (productMeta ? parseFloat(productMeta.stock_quantity) : 0),
                    vat_type: item.vat_type || (productMeta ? productMeta.vat_type : ''),
                };
            });

            // Ensure product picker data is loaded for existing items
            this.items.forEach((item) => {
                if (item.item_type !== 'custom' && item.product_id) {
                    this.$nextTick(() => {
                        this.initPickerItem(item);
                    });
                }
            });
        },

        addItem() {
            this.items.push({
                id: '',
                item_type: 'product',
                product_id: '',
                category_path: [],
                category_id: '',
                category_name: '',
                product_name: '',
                description: '',
                hs_code: '',
                vat_type: '',
                stock_quantity: 0,
                quantity: 1,
                unit_price: 0,
                tax_rate: parseFloat(this.vatRate) || 0,
                total: 0
            });
        },

        openCustomItemModal() {
            this.customItem = {
                category: '',
                name: '',
                hs_code: '',
                description: '',
                quantity: 1,
                rate: 0
            };
            this.showCustomModal = true;
        },

        addCustomItem() {
    if (!this.customItem.category) {
        alert('Please select a category');
        return;
    }
    if (!this.customItem.name) {
        alert('Please enter item name');
        return;
    }
    if (!this.customItem.quantity || this.customItem.quantity <= 0) {
        alert('Please enter valid quantity');
        return;
    }
    if (this.customItem.rate < 0) {
        alert('Please enter valid rate');
        return;
    }

    const total = this.customItem.quantity * this.customItem.rate;

    this.items.push({
        id: '',
        item_type: 'custom',
        product_id: '',
        product_name: this.customItem.name,
        category_name: this.customItem.category,  // From modal select
        hs_code: this.customItem.hs_code || '',   // From modal input
        description: this.customItem.description || '', // From modal textarea
        quantity: parseFloat(this.customItem.quantity),
        unit_price: parseFloat(this.customItem.rate),
        tax_rate: parseFloat(this.vatRate) || 0,
        total: total,
        stock_quantity: 0
    });

    this.showCustomModal = false;
    this.calculateGrandTotal();
},

        onPickerProductSelected(item, index, product) {
            if (!product) {
                this.onPickerProductCleared(item);
                return;
            }

            // Set all product-related fields
            item.item_type = 'product';
            item.product_id = product.id;
            item.product_name = product.name;
            item.unit_price = product.selling_price || 0;
            item.hs_code = product.hs_code || '';
            item.category_name = product.category_name || '';
            item.description = product.description || '';
            item.vat_type = product.vat_type || '';
            item.tax_rate = parseFloat(this.vatRate) || 0;
            item.stock_quantity = parseFloat(product.stock_quantity) || 0;

            // Calculate total
            if (item.quantity && item.unit_price) {
                item.total = item.quantity * item.unit_price;
            }

            this.calculateGrandTotal();
        },

        onPickerProductCleared(item) {
            item.product_id = '';
            item.product_name = '';
            item.unit_price = 0;
            item.hs_code = '';
            item.category_name = '';
            item.description = '';
            item.vat_type = '';
            item.stock_quantity = 0;
            item.total = (item.quantity || 0) * 0;
            this.calculateGrandTotal();
        },

        formatStockQuantity(value) {
            const qty = parseFloat(value);
            if (!Number.isFinite(qty)) return '0';
            return qty % 1 === 0 ? String(qty) : qty.toFixed(2);
        },

        calculateTotal(index) {
            const item = this.items[index];
            item.total = (item.quantity || 0) * (item.unit_price || 0);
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
            this.totalTax = this.taxableAmount * normalizedVatRate / 100;
            this.grandTotal = this.subtotal + this.totalTax - this.discount;

            this.calculatePaymentSummary();
        },

        isVatExempt(item) {
            const rate = parseFloat(item.tax_rate) || 0;
            const vatType = (item.vat_type || '').toLowerCase();
            return rate === 0 || ['exempt', 'zero_rated', 'non_taxable'].includes(vatType);
        },

        removeItem(index) {
            this.items.splice(index, 1);
            this.calculateGrandTotal();
        },

        onPaymentStatusChange() {
            if (this.paymentStatus === 'paid') {
                this.paidAmount = this.grandTotal;
            } else if (this.paymentStatus === 'unpaid') {
                this.paidAmount = 0;
                this.paymentMethod1 = '';
                this.paymentMethod2 = '';
                this.paymentMethod3 = '';
                this.paymentAmount1 = '';
                this.paymentAmount2 = '';
                this.paymentAmount3 = '';
            }
            this.calculatePaymentSummary();
        },

        syncPaidAmount() {
            if (this.paymentStatus === 'partial') {
                const paid = parseFloat(this.paidAmount) || 0;
                if (paid > this.grandTotal) {
                    this.paidAmount = this.grandTotal;
                }
                this.calculatePaymentSummary();
            }
        },

        onPaymentMethodChange(slot) {
            if (slot === 1 && !this.paymentMethod1) this.paymentAmount1 = '';
            if (slot === 2 && !this.paymentMethod2) this.paymentAmount2 = '';
            if (slot === 3 && !this.paymentMethod3) this.paymentAmount3 = '';
            this.calculatePaymentSummary();
        },

        normalizePaymentAmount(value) {
            const amount = parseFloat(value);
            return Number.isFinite(amount) ? Math.max(amount, 0) : 0;
        },

        hasPaymentBreakdown() {
            return [this.paymentAmount1, this.paymentAmount2, this.paymentAmount3].some(v => v !== null && v !== undefined && v !== '');
        },

        paymentBreakdownTotal() {
            return this.normalizePaymentAmount(this.paymentAmount1) +
                this.normalizePaymentAmount(this.paymentAmount2) +
                this.normalizePaymentAmount(this.paymentAmount3);
        },

        calculatePaymentSummary() {
            if (this.paymentStatus === 'unpaid') {
                this.paymentAmountTotal = 0;
                this.paymentDueAmount = Math.max(this.grandTotal, 0);
                this.paidAmount = 0;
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
        },

        onPaymentAmountInput(slot) {
            if (this.paymentStatus === 'unpaid') return;

            const allowedTotal = Math.max(this.grandTotal, 0);
            const currentTotal = this.paymentBreakdownTotal();

            if (allowedTotal > 0 && currentTotal > allowedTotal) {
                const over = currentTotal - allowedTotal;
                if (slot === 1) {
                    this.paymentAmount1 = Math.max(this.normalizePaymentAmount(this.paymentAmount1) - over, 0);
                }
                if (slot === 2) {
                    this.paymentAmount2 = Math.max(this.normalizePaymentAmount(this.paymentAmount2) - over, 0);
                }
                if (slot === 3) {
                    this.paymentAmount3 = Math.max(this.normalizePaymentAmount(this.paymentAmount3) - over, 0);
                }
            }

            this.calculatePaymentSummary();
        },

        formatCurrency(value) {
            return 'Rs. ' + this.normalizePaymentAmount(value).toFixed(2);
        }
    }
}

    function ticketAutocomplete() {
    return {
        ticketNumberInput: {!! json_encode(old('ticket_number', $duplicateFrom->ticket_number ?? $job->ticket_number ?? '')) !!},
        ticketId: '{{ old('ticket_id', $duplicateFrom->ticket_id ?? $job->ticket_id ?? '') }}',
        results: [],
        showDropdown: false,

        async searchTickets() {
            if (this.ticketNumberInput.length < 2) {
                this.results = [];
                this.showDropdown = false;
                return;
            }
            try {
                const res = await fetch(`{{ route('tickets.search') }}?query=${encodeURIComponent(this.ticketNumberInput)}`);
                this.results = await res.json();
                this.showDropdown = this.results.length > 0;
            } catch (e) {
                console.error('Search error:', e);
                this.results = [];
            }
        },

        selectTicket(ticket) {
            this.ticketNumberInput = ticket.ticket_number;
            this.ticketId = ticket.id;
            this.showDropdown = false;
            
            // Get the form and the Alpine component
            const form = this.$el.closest('form');
            const jobFormEl = document.querySelector('[x-data*="jobBillForm"]');
            
            // Update form input elements directly
            const fieldMappings = {
                'customer_name': ticket.customer_name,
                'contact_number': ticket.contact_number,
                'customer_address': ticket.customer_address,
                'register_number': ticket.register_number,
                'vehicle_brand': ticket.vehicle_brand,
                'vehicle_model': ticket.vehicle_model,
                'engine_number': ticket.engine_number,
                'vin_number': ticket.vin_number,
                'fuel_battery_type': ticket.fuel_battery_type,
                'customer_vat': ticket.customer_vat
            };
            
            // Update all form input elements
            for (const [fieldName, value] of Object.entries(fieldMappings)) {
                const input = form.querySelector(`[name="${fieldName}"]`);
                if (input && value) {
                    input.value = value;
                    input.dispatchEvent(new Event('input', { bubbles: true }));
                }
            }
            
            // Update Alpine component data
            if (jobFormEl && jobFormEl.__x) {
                const jobForm = jobFormEl.__x.$data;
                if (ticket.customer_name) jobForm.customerName = ticket.customer_name;
                if (ticket.contact_number) jobForm.contactNumber = ticket.contact_number;
                if (ticket.customer_address) jobForm.customerAddress = ticket.customer_address;
                if (ticket.register_number) jobForm.registerNumber = ticket.register_number;
                if (ticket.vehicle_brand) jobForm.vehicleBrand = ticket.vehicle_brand;
                if (ticket.vehicle_model) jobForm.vehicleModel = ticket.vehicle_model;
                if (ticket.engine_number) jobForm.engineNumber = ticket.engine_number;
                if (ticket.vin_number) jobForm.vinNumber = ticket.vin_number;
                if (ticket.fuel_battery_type) jobForm.fuelBatteryType = ticket.fuel_battery_type;
                if (ticket.customer_vat) jobForm.customerVat = ticket.customer_vat;
            }
            
            // Dispatch custom event
            window.dispatchEvent(new CustomEvent('ticket-selected', {
                detail: { ticket: ticket, fields: fieldMappings }
            }));
        },
        
        // ADD THIS: Method to manually set ticket data when editing
        setTicketData(ticketNumber, ticketId) {
            this.ticketNumberInput = ticketNumber;
            this.ticketId = ticketId;
        }
    }
}
</script>
@endpush
@endsection