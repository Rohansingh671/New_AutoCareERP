@extends('layouts.app')

@section('title', 'Create Debit Note')

@section('content')
<div class="space-y-6" x-data="debitNoteForm()">
    <!-- Header -->
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-white">Create Debit Note</h1>
            <p class="text-gray-500 dark:text-gray-400">Issue a debit note against a purchase (return to supplier)</p>
        </div>
        <a href="{{ route('debit-notes.index') }}" class="px-4 py-2 text-gray-600 hover:text-gray-800 dark:text-white">
            <i class="fas fa-arrow-left mr-2"></i> Back
        </a>
    </div>

    <form action="{{ route('debit-notes.store') }}" method="POST" class="space-y-6">
        @csrf

        <!-- Purchase Selection -->
        <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">Reference Purchase</h3>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Select Purchase *</label>
                    @if($purchase ?? false)
                    <input type="text" value="{{ $purchase->purchase_number }} - {{ $purchase->supplier_name }}" readonly
                           class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-gray-50 dark:bg-gray-600 text-gray-800 dark:text-white">
                    <input type="hidden" name="purchase_id" value="{{ $purchase->id }}">
                    @else
                    <div x-data="{ search: '', open: false }" class="relative">
                        <input type="text" x-model="search" @focus="open = true" @click.away="open = false"
                               placeholder="Search purchases by number or supplier..."
                               class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                        <input type="hidden" name="purchase_id" :value="purchaseId">
                        <div x-show="open" x-cloak class="absolute z-50 w-full mt-1 bg-white dark:bg-gray-700 border border-gray-200 dark:border-gray-600 rounded-lg shadow-lg max-h-60 overflow-y-auto">
                            @forelse($purchases ?? [] as $p)
                            <div x-show="!search || '{{ strtolower($p->purchase_number . ' ' . $p->supplier_name) }}'.includes(search.toLowerCase())"
                                 @click="purchaseId = '{{ $p->id }}'; search = '{{ $p->purchase_number }} - {{ $p->supplier_name }}'; open = false"
                                 class="px-4 py-2 cursor-pointer hover:bg-primary-50 dark:hover:bg-gray-600 text-sm text-gray-700 dark:text-gray-200">
                                <span class="font-medium">{{ $p->purchase_number }}</span> — {{ $p->supplier_name }}
                                <span class="text-gray-400 ml-1">Rs. {{ number_format($p->total_amount, 2) }}</span>
                            </div>
                            @empty
                            <div class="px-4 py-3 text-sm text-gray-400">No purchases found</div>
                            @endforelse
                        </div>
                    </div>
                    @endif
                    @error('purchase_id')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Debit Note Date *</label>
                    <x-date-input name="debit_note_date" :value="old('debit_note_date', date('Y-m-d'))" required />
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Reason *</label>
                    <input type="text" name="reason" value="{{ old('reason') }}" required minlength="10"
                           class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                           placeholder="Reason for debit note (min 10 chars)">
                    @error('reason')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            @if($purchase ?? false)
            <div class="mt-4 p-4 bg-blue-50 dark:bg-blue-900/20 rounded-lg">
                <p class="text-sm text-blue-800 dark:text-blue-300">
                    <i class="fas fa-info-circle mr-1"></i>
                    Purchase: <strong>{{ $purchase->purchase_number }}</strong> | 
                    Supplier: <strong>{{ $purchase->supplier_name }}</strong> |
                    Amount: <strong>Rs. {{ number_format($purchase->total_amount, 2) }}</strong>
                    @if($purchase->supplier_pan) | PAN: <strong>{{ $purchase->supplier_pan }}</strong>@endif
                </p>
            </div>
            @endif
        </div>

        <!-- Items -->
        <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white">Items to Debit</h3>
                <button type="button" @click="addItem()" class="px-3 py-1 bg-primary-500 text-white text-sm rounded-lg hover:bg-primary-600">
                    <i class="fas fa-plus mr-1"></i> Add Item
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
                                    <input type="hidden" :name="'items['+index+'][purchase_item_id]'" :value="item.purchase_item_id">
                                    <input type="hidden" :name="'items['+index+'][product_id]'" :value="item.product_id">
                                    <input type="text" :name="'items['+index+'][product_name]'" x-model="item.product_name" required
                                           class="w-full px-2 py-1 border border-gray-200 dark:border-gray-600 rounded bg-white dark:bg-gray-700 text-gray-800 dark:text-white text-sm">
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
            <a href="{{ route('debit-notes.index') }}" class="px-6 py-2 text-gray-600 hover:text-gray-800 dark:text-gray-300">Cancel</a>
            <button type="submit" class="px-6 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600">
                <i class="fas fa-save mr-2"></i> Create Debit Note
            </button>
        </div>
    </form>
</div>

<script>
function debitNoteForm() {
    return {
        purchaseId: @js(old('purchase_id', ($purchase->id ?? ''))),
        items: [
            @if($purchase ?? false)
                @foreach($purchase->items as $item)
                {
                    purchase_item_id: '{{ $item->id }}',
                    product_id: '{{ $item->product_id }}',
                    product_name: '{{ addslashes($item->product_name) }}',
                    quantity: {{ $item->quantity }},
                    unit_price: {{ $item->unit_price }},
                    tax_rate: {{ $item->tax_rate ?? 0 }},
                    total: {{ $item->total }}
                },
                @endforeach
            @else
                { purchase_item_id: '', product_id: '', product_name: '', quantity: 1, unit_price: 0, tax_rate: 0, total: 0 }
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
            this.items.push({ purchase_item_id: '', product_id: '', product_name: '', quantity: 1, unit_price: 0, tax_rate: 0, total: 0 });
        },
        removeItem(index) {
            if (this.items.length > 1) this.items.splice(index, 1);
        },
        calculateItemTotal(index) {
            let item = this.items[index];
            let base = parseFloat(item.quantity) * parseFloat(item.unit_price) || 0;
            let tax = base * (parseFloat(item.tax_rate) || 0) / 100;
            item.total = (base + tax).toFixed(2);
        }
    }
}
</script>
@endsection