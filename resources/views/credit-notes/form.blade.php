@extends('layouts.app')

@section('title', 'Create Credit Note')

@section('content')
<div class="space-y-6" x-data="creditNoteForm()">
    <!-- Header -->
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-white">Create Credit Note</h1>
            <p class="text-gray-500 dark:text-gray-400">Issue a credit note against a sales bill (return/adjustment)</p>
        </div>
        <a href="{{ route('credit-notes.index') }}" class="px-4 py-2 text-gray-600 hover:text-gray-800 dark:text-white">
            <i class="fas fa-arrow-left mr-2"></i> Back
        </a>
    </div>

    <form action="{{ route('credit-notes.store') }}" method="POST" class="space-y-6">
        @csrf

        <!-- Bill Selection -->
        <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">Reference Bill</h3>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Select Bill *</label>
                    <div x-data="{ search: '', open: false }" class="relative">
                        <input type="text" x-model="search" @focus="open = true" @click.away="open = false"
                               placeholder="Search bills by number or customer..."
                               class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                        <input type="hidden" name="bill_id" x-model="billId">
                        <div x-show="open" x-cloak class="absolute z-50 w-full mt-1 bg-white dark:bg-gray-700 border border-gray-200 dark:border-gray-600 rounded-lg shadow-lg max-h-60 overflow-y-auto">
                            @forelse($bills ?? [] as $b)
                            <div x-show="!search || '{{ strtolower($b->bill_number . ' ' . $b->customer_name) }}'.includes(search.toLowerCase())"
                                 @click="billId = '{{ $b->id }}'; search = '{{ $b->bill_number }} - {{ $b->customer_name }}'; open = false; loadBillDetails()"
                                 class="px-4 py-2 cursor-pointer hover:bg-primary-50 dark:hover:bg-gray-600 text-sm text-gray-700 dark:text-gray-200">
                                <span class="font-medium">{{ $b->bill_number }}</span> — {{ $b->customer_name }}
                                <span class="text-gray-400 ml-1">Rs. {{ number_format($b->total_amount, 2) }}</span>
                            </div>
                            @empty
                            <div class="px-4 py-3 text-sm text-gray-400">No bills found</div>
                            @endforelse
                        </div>
                    </div>
                    @error('bill_id')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Credit Note Date *</label>
                    <x-date-input name="credit_note_date" :value="old('credit_note_date', date('Y-m-d'))" required />
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Reason *</label>
                    <input type="text" name="reason" value="{{ old('reason') }}" required minlength="10"
                           class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                           placeholder="Reason for credit note (min 10 chars)">
                    @error('reason')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            @if($bill ?? false)
            <!-- Pre-selected bill info -->
            <div class="mt-4 p-4 bg-blue-50 dark:bg-blue-900/20 rounded-lg">
                <p class="text-sm text-blue-800 dark:text-blue-300">
                    <i class="fas fa-info-circle mr-1"></i>
                    Bill: <strong>{{ $bill->bill_number }}</strong> | 
                    Customer: <strong>{{ $bill->customer_name }}</strong> |
                    Amount: <strong>Rs. {{ number_format($bill->total_amount, 2) }}</strong>
                    @if($bill->customer_pan) | PAN: <strong>{{ $bill->customer_pan }}</strong>@endif
                </p>
                <input type="hidden" name="bill_id" value="{{ $bill->id }}">
            </div>
            @endif
        </div>

        <!-- Items -->
        <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white">Items to Credit</h3>
                <button type="button" @click="addItem()" class="px-3 py-1 bg-primary-500 text-white text-sm rounded-lg hover:bg-primary-600">
                    <i class="fas fa-plus mr-1"></i> Add Item
                </button>
            </div>

            <div class="mb-4" x-show="billItems.length > 0">
                <button type="button" @click="loadFromBill()" class="px-3 py-1 bg-gray-200 text-gray-700 dark:bg-gray-600 dark:text-white text-sm rounded-lg hover:bg-gray-300">
                    <i class="fas fa-copy mr-1"></i> Copy All Items from Bill
                </button>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 dark:bg-gray-700">
                        <tr>
                            <th class="px-3 py-2 text-left text-gray-600 dark:text-gray-300">Product</th>
                            <th class="px-3 py-2 text-right text-gray-600 dark:text-gray-300 w-24">Qty</th>
                            <th class="px-3 py-2 text-right text-gray-600 dark:text-gray-300 w-32">Unit Price</th>
                            <th class="px-3 py-2 text-right text-gray-600 dark:text-gray-300 w-24">Tax %</th>
                            <th class="px-3 py-2 text-right text-gray-600 dark:text-gray-300 w-32">Total</th>
                            <th class="px-3 py-2 w-10"></th>
                        </tr>
                    </thead>
                    <tbody>
                        <template x-for="(item, index) in items" :key="index">
                            <tr class="border-b dark:border-gray-700">
                                <td class="px-3 py-2">
                                    <input type="hidden" :name="'items['+index+'][bill_item_id]'" :value="item.bill_item_id">
                                    <input type="hidden" :name="'items['+index+'][product_id]'" :value="item.product_id">
                                    <div class="relative" x-data="{ open: false, search: '' }" x-effect="search = item.product_name">
                                        <input type="text"
                                               x-model="search"
                                               @input="item.product_name = search; open = true"
                                               @focus="open = true"
                                               @click.away="open = false"
                                               @keydown.escape="open = false"
                                               placeholder="Search or type product name..."
                                               class="w-full px-2 py-1 border border-gray-200 dark:border-gray-600 rounded bg-white dark:bg-gray-700 text-gray-800 dark:text-white text-sm">
                                        <input type="hidden" :name="'items['+index+'][product_name]'" :value="item.product_name">

                                        <!-- Dropdown for bill items -->
                                        <div x-show="open && billItems.length > 0" x-cloak
                                             class="absolute z-50 w-full mt-1 bg-white dark:bg-gray-700 border border-gray-200 dark:border-gray-600 rounded-lg shadow-lg max-h-48 overflow-y-auto">
                                            <template x-for="(bi, biIndex) in billItems.filter(b => !search || b.product_name.toLowerCase().includes(search.toLowerCase()))" :key="biIndex">
                                                <div @click="selectBillItem(index, bi); search = bi.product_name; open = false"
                                                     class="px-3 py-2 cursor-pointer hover:bg-primary-50 dark:hover:bg-gray-600 text-sm text-gray-700 dark:text-gray-200 flex justify-between">
                                                    <span x-text="bi.product_name"></span>
                                                    <span class="text-gray-400" x-text="'Rs. ' + parseFloat(bi.unit_price).toFixed(2)"></span>
                                                </div>
                                            </template>
                                            <div x-show="search && !billItems.some(b => b.product_name.toLowerCase().includes(search.toLowerCase()))"
                                                 class="px-3 py-2 text-sm text-gray-400 italic">
                                                No matching items. Custom product will be used.
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-3 py-2">
                                    <input type="number" :name="'items['+index+'][quantity]'" x-model="item.quantity" step="0.01" min="0.01" required
                                           @input="calculateItemTotal(index)"
                                           class="w-full px-2 py-1 border border-gray-200 dark:border-gray-600 rounded bg-white dark:bg-gray-700 text-gray-800 dark:text-white text-sm text-right">
                                </td>
                                <td class="px-3 py-2">
                                    <input type="number" :name="'items['+index+'][unit_price]'" x-model="item.unit_price" step="0.01" min="0" required
                                           @input="calculateItemTotal(index)"
                                           class="w-full px-2 py-1 border border-gray-200 dark:border-gray-600 rounded bg-white dark:bg-gray-700 text-gray-800 dark:text-white text-sm text-right">
                                </td>
                                <td class="px-3 py-2">
                                    <input type="number" :name="'items['+index+'][tax_rate]'" x-model="item.tax_rate" step="0.01" min="0" required
                                           @input="calculateItemTotal(index)"
                                           class="w-full px-2 py-1 border border-gray-200 dark:border-gray-600 rounded bg-white dark:bg-gray-700 text-gray-800 dark:text-white text-sm text-right">
                                </td>
                                <td class="px-3 py-2">
                                    <input type="number" :name="'items['+index+'][total]'" x-model="item.total" step="0.01" readonly
                                           class="w-full px-2 py-1 border border-gray-200 dark:border-gray-600 rounded bg-gray-50 dark:bg-gray-600 text-gray-800 dark:text-white text-sm text-right font-medium">
                                </td>
                                <td class="px-3 py-2">
                                    <button type="button" @click="removeItem(index)" class="text-red-500 hover:text-red-700">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>

            <!-- Totals -->
            <div class="mt-4 flex justify-end">
                <div class="w-72 space-y-2">
                    <div class="flex justify-between text-sm">
                        <span class="text-gray-600 dark:text-gray-400">Subtotal:</span>
                        <span class="font-medium text-gray-800 dark:text-white" x-text="'Rs. ' + parseFloat(subtotal).toFixed(2)"></span>
                        <input type="hidden" name="subtotal" :value="subtotal">
                    </div>
                    <div class="flex justify-between text-sm">
                        <span class="text-gray-600 dark:text-gray-400">Tax:</span>
                        <span class="font-medium text-gray-800 dark:text-white" x-text="'Rs. ' + parseFloat(taxAmount).toFixed(2)"></span>
                        <input type="hidden" name="tax_amount" :value="taxAmount">
                    </div>
                    <div class="flex justify-between text-lg font-bold border-t pt-2 dark:border-gray-600">
                        <span class="text-gray-800 dark:text-white">Total:</span>
                        <span class="text-primary-500" x-text="'Rs. ' + parseFloat(totalAmount).toFixed(2)"></span>
                        <input type="hidden" name="total_amount" :value="totalAmount">
                    </div>
                </div>
            </div>
        </div>

        <!-- Notes -->
        <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Notes</label>
            <textarea name="notes" rows="3"
                      class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                      placeholder="Additional notes...">{{ old('notes') }}</textarea>
        </div>

        <div class="flex justify-end gap-4">
            <a href="{{ route('credit-notes.index') }}" class="px-6 py-2 text-gray-600 hover:text-gray-800 dark:text-gray-300">Cancel</a>
            <button type="submit" class="px-6 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600">
                <i class="fas fa-save mr-2"></i> Create Credit Note
            </button>
        </div>
    </form>
</div>

<script>
function creditNoteForm() {
    return {
        billId: '{{ $bill->id ?? old("bill_id", "") }}',
        billItems: [
            @if($bill ?? false)
                @foreach($bill->items as $item)
                {
                    id: '{{ $item->id }}',
                    product_id: '{{ $item->product_id }}',
                    product_name: '{{ addslashes($item->product_name) }}',
                    quantity: {{ $item->quantity }},
                    unit_price: {{ $item->unit_price }},
                    tax_rate: {{ $item->tax_rate ?? 0 }},
                    total: {{ $item->total }}
                },
                @endforeach
            @endif
        ],
        items: [
            @if($bill ?? false)
                @foreach($bill->items as $item)
                {
                    bill_item_id: '{{ $item->id }}',
                    product_id: '{{ $item->product_id }}',
                    product_name: '{{ addslashes($item->product_name) }}',
                    quantity: {{ $item->quantity }},
                    unit_price: {{ $item->unit_price }},
                    tax_rate: {{ $item->tax_rate ?? 0 }},
                    total: {{ $item->total }}
                },
                @endforeach
            @else
                { bill_item_id: '', product_id: '', product_name: '', quantity: 1, unit_price: 0, tax_rate: 0, total: 0 }
            @endif
        ],
        get subtotal() {
            return this.items.reduce((sum, item) => sum + (parseFloat(item.quantity) * parseFloat(item.unit_price) || 0), 0).toFixed(2);
        },
        get taxAmount() {
            return this.items.reduce((sum, item) => {
                let base = parseFloat(item.quantity) * parseFloat(item.unit_price) || 0;
                return sum + (base * (parseFloat(item.tax_rate) || 0) / 100);
            }, 0).toFixed(2);
        },
        get totalAmount() {
            return (parseFloat(this.subtotal) + parseFloat(this.taxAmount)).toFixed(2);
        },
        addItem() {
            this.items.push({ bill_item_id: '', product_id: '', product_name: '', quantity: 1, unit_price: 0, tax_rate: 0, total: 0 });
        },
        removeItem(index) {
            if (this.items.length > 1) this.items.splice(index, 1);
        },
        selectBillItem(itemIndex, billItem) {
            this.items[itemIndex].bill_item_id = billItem.id;
            this.items[itemIndex].product_id = billItem.product_id;
            this.items[itemIndex].product_name = billItem.product_name;
            this.items[itemIndex].quantity = billItem.quantity;
            this.items[itemIndex].unit_price = billItem.unit_price;
            this.items[itemIndex].tax_rate = billItem.tax_rate;
            this.calculateItemTotal(itemIndex);
        },
        calculateItemTotal(index) {
            let item = this.items[index];
            let base = parseFloat(item.quantity) * parseFloat(item.unit_price) || 0;
            let tax = base * (parseFloat(item.tax_rate) || 0) / 100;
            item.total = (base + tax).toFixed(2);
        },
        loadFromBill() {
            // Copy all bill items
            this.items = this.billItems.map(bi => ({
                bill_item_id: bi.id,
                product_id: bi.product_id,
                product_name: bi.product_name,
                quantity: bi.quantity,
                unit_price: bi.unit_price,
                tax_rate: bi.tax_rate,
                total: bi.total
            }));
        },
        async loadBillDetails() {
            if (!this.billId) return;
            try {
                const response = await fetch(`/api/bills/${this.billId}/items`);
                if (response.ok) {
                    const data = await response.json();
                    this.billItems = data.items || [];
                    // Reset items to empty row so user can select
                    this.items = [{ bill_item_id: '', product_id: '', product_name: '', quantity: 1, unit_price: 0, tax_rate: 0, total: 0 }];
                }
            } catch (e) {
                console.error('Failed to load bill items:', e);
            }
        }
    }
}
</script>
@endsection
