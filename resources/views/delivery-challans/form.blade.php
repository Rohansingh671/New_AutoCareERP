@extends('layouts.app')

@section('title', isset($challan) ? 'Edit Delivery Challan' : 'Create Delivery Challan')

@section('content')
<div class="space-y-6" x-data="challanForm()">
    <!-- Header -->
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-white">{{ isset($challan) ? 'Edit Delivery Challan' : 'Create Delivery Challan' }}</h1>
            <p class="text-gray-500 dark:text-gray-400">{{ isset($challan) ? 'Update delivery challan details' : 'Create a new delivery challan' }}</p>
        </div>
        <a href="{{ route('delivery-challans.index') }}" class="px-4 py-2 text-gray-600 hover:text-gray-800 dark:text-white">
            <i class="fas fa-arrow-left mr-2"></i> Back
        </a>
    </div>

    <form action="{{ isset($challan) ? route('delivery-challans.update', $challan) : route('delivery-challans.store') }}" method="POST" class="space-y-6">
        @csrf
        @if(isset($challan))
        @method('PUT')
        @endif

        <!-- Bill Selection (optional) -->
        <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">Link to Bill (Optional)</h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Select Bill</label>
                    <select name="bill_id" x-model="billId" @change="loadBillData()"
                            class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                        <option value="">-- No Bill --</option>
                        @foreach($bills as $bill)
                        <option value="{{ $bill->id }}" 
                                data-customer="{{ $bill->customer_name }}" 
                                data-address="{{ $bill->customer_address }}" 
                                data-phone="{{ $bill->customer_phone }}"
                                {{ old('bill_id', $challan->bill_id ?? ($selectedBill->id ?? '')) == $bill->id ? 'selected' : '' }}>
                            {{ $bill->bill_number }} - {{ $bill->customer_name }}
                        </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Challan Number</label>
                    <input type="text" value="{{ $challan->challan_number ?? $nextNumber ?? '' }}" 
                           class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-gray-50 dark:bg-gray-600 text-gray-800 dark:text-white" readonly>
                </div>
            </div>
        </div>

        <!-- Customer Details -->
        <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">Customer Details</h3>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Customer Name *</label>
                    <input type="text" name="customer_name" x-model="customerName" required
                           class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                           placeholder="Customer name">
                    @error('customer_name')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Phone</label>
                    <input type="tel" name="customer_phone" x-model="customerPhone"
                           class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                           placeholder="Phone number">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Address</label>
                    <input type="text" name="customer_address" x-model="customerAddress"
                           class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                           placeholder="Customer address">
                </div>
            </div>
        </div>

        <!-- Delivery Details -->
        <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">Delivery Details</h3>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Delivery Date *</label>
                    <x-date-input name="delivery_date" :value="old('delivery_date', isset($challan) ? $challan->delivery_date->toDateString() : date('Y-m-d'))" required />
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Delivery Address</label>
                    <input type="text" name="delivery_address" value="{{ old('delivery_address', $challan->delivery_address ?? '') }}"
                           class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                           placeholder="Delivery address">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Vehicle Number</label>
                    <input type="text" name="vehicle_number" value="{{ old('vehicle_number', $challan->vehicle_number ?? '') }}"
                           class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                           placeholder="e.g. BA 1 KA 1234">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Driver Name</label>
                    <input type="text" name="driver_name" value="{{ old('driver_name', $challan->driver_name ?? '') }}"
                           class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                           placeholder="Driver name">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Driver Phone</label>
                    <input type="tel" name="driver_phone" value="{{ old('driver_phone', $challan->driver_phone ?? '') }}"
                           class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                           placeholder="Driver phone">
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
                            <th class="px-4 py-3 font-medium dark:text-white">Product Name</th>
                            <th class="px-4 py-3 font-medium dark:text-white w-28">Quantity</th>
                            <th class="px-4 py-3 font-medium dark:text-white w-28">Unit</th>
                            <th class="px-4 py-3 font-medium dark:text-white w-16"></th>
                        </tr>
                    </thead>
                    <tbody>
                        <template x-for="(item, index) in items" :key="index">
                            <tr class="border-b border-gray-100 dark:border-gray-700">
                                <td class="px-4 py-3">
                                    @include('partials.product-picker-cell', ['pickerEmitProductName' => false])
                                </td>
                                <td class="px-4 py-3">
                                    <input type="text" :name="'items['+index+'][product_name]'" x-model="item.product_name" required
                                           class="w-full px-3 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white text-sm focus:ring-2 focus:ring-primary-500 focus:border-transparent" placeholder="Product Name">
                                </td>
                                <td class="px-4 py-3">
                                    <input type="number" :name="'items['+index+'][quantity]'" x-model="item.quantity" step="0.01" min="0.01" required
                                           class="w-full px-3 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white text-sm focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                                </td>
                                <td class="px-4 py-3">
                                    <input type="text" :name="'items['+index+'][unit]'" x-model="item.unit"
                                           class="w-full px-3 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white text-sm focus:ring-2 focus:ring-primary-500 focus:border-transparent" placeholder="pcs">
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
        </div>

        <!-- Notes -->
        <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Notes</label>
            <textarea name="notes" rows="3" class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                      placeholder="Additional notes">{{ old('notes', $challan->notes ?? '') }}</textarea>
        </div>

        <!-- Submit -->
        <div class="flex justify-end gap-3">
            <a href="{{ route('delivery-challans.index') }}" class="px-6 py-2 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">Cancel</a>
            <button type="submit" class="px-6 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors">
                <i class="fas fa-save mr-2"></i> {{ isset($challan) ? 'Update' : 'Create' }} Challan
            </button>
        </div>
    </form>
</div>

@php
    $existingItems = [];
    if (isset($challan) && $challan->items) {
        $existingItems = $challan->items->map(function($i) {
            return [
                'product_id' => $i->product_id ?? '',
                'category_path' => [],
                'category_id' => '',
                'category_name' => '',
                'product_name' => $i->product_name,
                'quantity' => $i->quantity,
                'unit' => $i->unit ?? 'pcs',
            ];
        })->values()->toArray();
    } elseif (isset($billItems) && count($billItems)) {
        $existingItems = $billItems;
    }
@endphp
@include('partials.product-picker-scripts')
<script>
function challanForm() {
    const existingItems = @json($existingItems);

    return {
        ...window.productPicker(@json($pickerCategories), @json($pickerProducts)),
        billId: '{{ old('bill_id', $challan->bill_id ?? ($selectedBill->id ?? '')) }}',
        customerName: '{{ old('customer_name', $challan->customer_name ?? ($selectedBill->customer_name ?? '')) }}',
        customerPhone: '{{ old('customer_phone', $challan->customer_phone ?? ($selectedBill->customer_phone ?? '')) }}',
        customerAddress: '{{ old('customer_address', $challan->customer_address ?? ($selectedBill->customer_address ?? '')) }}',
        items: existingItems.length ? existingItems : [{ product_id: '', category_path: [], category_id: '', category_name: '', product_name: '', quantity: 1, unit: 'pcs' }],

        init() {
            this.items.forEach((item) => this.initPickerItem(item));
        },

        addItem() {
            this.items.push({ product_id: '', category_path: [], category_id: '', category_name: '', product_name: '', quantity: 1, unit: 'pcs' });
        },

        removeItem(index) {
            this.items.splice(index, 1);
        },

        // Picker hook: product chosen — fill the product name + unit.
        onPickerProductSelected(item, index, prod) {
            if (!prod) return;
            item.product_name = prod.name || '';
            item.unit = prod.unit || 'pcs';
        },

        loadBillData() {
            const sel = document.querySelector('[name="bill_id"]');
            const opt = sel.options[sel.selectedIndex];
            if (opt.value) {
                this.customerName = opt.dataset.customer || '';
                this.customerAddress = opt.dataset.address || '';
                this.customerPhone = opt.dataset.phone || '';
            }
        }
    };
}
</script>
@endsection
