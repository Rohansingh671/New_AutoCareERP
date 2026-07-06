@extends('layouts.app')

@section('title', 'Return Detail')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="flex items-center space-x-4">
            <a href="#" @click.prevent="openTab('{{ route('returns.index') }}', 'Return Register', 'fa-undo')"
               class="text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-200">
                <i class="fa fa-arrow-left"></i>
            </a>
            <div>
                <h1 class="text-2xl font-bold text-gray-800 dark:text-white">Return Detail</h1>
                <p class="text-gray-500 dark:text-gray-400">{{ $return->original_document_number }}</p>
            </div>
        </div>
        <div>
            @if($return->type === 'sales_return')
                <span class="px-3 py-1.5 text-sm font-medium rounded-full bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-400">
                    <i class="fas fa-arrow-left mr-1"></i> Sales Return
                </span>
            @else
                <span class="px-3 py-1.5 text-sm font-medium rounded-full bg-orange-100 text-orange-700 dark:bg-orange-900/30 dark:text-orange-400">
                    <i class="fas fa-arrow-right mr-1"></i> Purchase Return
                </span>
            @endif
        </div>
    </div>

    <!-- Detail Cards -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div class="bg-white dark:bg-gray-800 rounded-xl p-5 shadow-sm border border-gray-100 dark:border-gray-700">
            <div class="flex items-center gap-3 mb-3">
                <div class="w-10 h-10 rounded-lg bg-gray-100 dark:bg-gray-700 flex items-center justify-center">
                    <i class="fas fa-calendar text-gray-500 dark:text-gray-400"></i>
                </div>
                <p class="text-sm text-gray-500 dark:text-gray-400">Date</p>
            </div>
            <p class="text-lg font-bold text-gray-800 dark:text-white">{{ display_date(\Carbon\Carbon::parse($return->date)) }}</p>
            <p class="text-sm text-gray-400">{{ nepali_date($return->date) }}</p>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl p-5 shadow-sm border border-gray-100 dark:border-gray-700">
            <div class="flex items-center gap-3 mb-3">
                <div class="w-10 h-10 rounded-lg bg-gray-100 dark:bg-gray-700 flex items-center justify-center">
                    <i class="fas fa-box text-gray-500 dark:text-gray-400"></i>
                </div>
                <p class="text-sm text-gray-500 dark:text-gray-400">Product</p>
            </div>
            <p class="text-lg font-bold text-gray-800 dark:text-white">{{ $return->product_name }}</p>
            @if($return->product)
                <p class="text-sm text-gray-400">SKU: {{ $return->product->sku ?? '-' }}</p>
            @endif
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl p-5 shadow-sm border border-gray-100 dark:border-gray-700">
            <div class="flex items-center gap-3 mb-3">
                <div class="w-10 h-10 rounded-lg bg-green-100 dark:bg-green-900/30 flex items-center justify-center">
                    <i class="fas fa-rupee-sign text-green-600 dark:text-green-400"></i>
                </div>
                <p class="text-sm text-gray-500 dark:text-gray-400">Total Amount</p>
            </div>
            <p class="text-2xl font-bold text-gray-800 dark:text-white">Rs. {{ number_format($return->total_amount, 2) }}</p>
        </div>
    </div>

    <!-- Full Details -->
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100 dark:border-gray-700">
            <h2 class="text-lg font-bold text-gray-800 dark:text-white">Return Information</h2>
        </div>
        <div class="divide-y divide-gray-100 dark:divide-gray-700">
            <div class="px-6 py-4 grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <p class="text-sm text-gray-500 dark:text-gray-400 mb-1">Original Document</p>
                    <p class="font-medium text-gray-800 dark:text-white">{{ $return->original_document_number }}</p>
                </div>
                <div>
                    <p class="text-sm text-gray-500 dark:text-gray-400 mb-1">Return Type</p>
                    <p class="font-medium text-gray-800 dark:text-white">{{ $return->type === 'sales_return' ? 'Sales Return' : 'Purchase Return' }}</p>
                </div>
            </div>
            <div class="px-6 py-4 grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <p class="text-sm text-gray-500 dark:text-gray-400 mb-1">Quantity</p>
                    <p class="font-medium text-gray-800 dark:text-white">{{ number_format($return->quantity, 2) }}</p>
                </div>
                <div>
                    <p class="text-sm text-gray-500 dark:text-gray-400 mb-1">Unit Price</p>
                    <p class="font-medium text-gray-800 dark:text-white">Rs. {{ number_format($return->unit_price, 2) }}</p>
                </div>
                <div>
                    <p class="text-sm text-gray-500 dark:text-gray-400 mb-1">Total Amount</p>
                    <p class="font-semibold text-gray-800 dark:text-white">Rs. {{ number_format($return->total_amount, 2) }}</p>
                </div>
            </div>
            <div class="px-6 py-4">
                <p class="text-sm text-gray-500 dark:text-gray-400 mb-1">Reason</p>
                <p class="text-gray-800 dark:text-white">{{ $return->reason ?: '-' }}</p>
            </div>
        </div>
    </div>

    <!-- Linked Note -->
    @if(($return->type === 'sales_return' && $return->creditNote) || ($return->type === 'purchase_return' && $return->debitNote))
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100 dark:border-gray-700">
            <h2 class="text-lg font-bold text-gray-800 dark:text-white">Linked Document</h2>
        </div>
        <div class="px-6 py-4">
            @if($return->type === 'sales_return' && $return->creditNote)
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-500 dark:text-gray-400">Credit Note</p>
                        <p class="font-medium text-gray-800 dark:text-white">{{ $return->creditNote->credit_note_number }}</p>
                    </div>
                    <a href="#" @click.prevent="openTab('{{ route('credit-notes.show', $return->credit_note_id) }}', 'Credit Note {{ $return->creditNote->credit_note_number }}', 'fa-file-invoice')"
                       class="px-4 py-2 text-sm text-primary-600 dark:text-primary-400 bg-primary-50 dark:bg-primary-900/20 rounded-lg hover:bg-primary-100 dark:hover:bg-primary-900/40 transition-colors">
                        <i class="fas fa-external-link-alt mr-1"></i> View Credit Note
                    </a>
                </div>
            @elseif($return->type === 'purchase_return' && $return->debitNote)
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-500 dark:text-gray-400">Debit Note</p>
                        <p class="font-medium text-gray-800 dark:text-white">{{ $return->debitNote->debit_note_number }}</p>
                    </div>
                    <a href="#" @click.prevent="openTab('{{ route('debit-notes.show', $return->debit_note_id) }}', 'Debit Note {{ $return->debitNote->debit_note_number }}', 'fa-file-invoice-dollar')"
                       class="px-4 py-2 text-sm text-primary-600 dark:text-primary-400 bg-primary-50 dark:bg-primary-900/20 rounded-lg hover:bg-primary-100 dark:hover:bg-primary-900/40 transition-colors">
                        <i class="fas fa-external-link-alt mr-1"></i> View Debit Note
                    </a>
                </div>
            @endif
        </div>
    </div>
    @endif
</div>
@endsection
