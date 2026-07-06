@extends('layouts.app')

@section('title', $supplier->name)

@section('content')
<div class="space-y-6">
    {{-- Header --}}
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-white">{{ $supplier->name }}</h1>
            <p class="text-gray-500 dark:text-gray-400 mt-1">Supplier Details</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('suppliers.edit', $supplier) }}" @click.prevent="openTab('{{ route('suppliers.edit', $supplier) }}', 'Edit Supplier', 'fa-truck')"
               class="inline-flex items-center px-4 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors">
                <i class="fas fa-edit mr-2"></i> Edit
            </a>
            <a href="{{ route('suppliers.index') }}" @click.prevent="openTab('{{ route('suppliers.index') }}', 'Suppliers', 'fa-truck')" class="text-gray-500 hover:text-gray-700 dark:text-gray-400">
                <i class="fas fa-arrow-left mr-2"></i>Back
            </a>
        </div>
    </div>

    {{-- Info Card --}}
    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700 p-6">
        <h2 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">Supplier Information</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            <div>
                <p class="text-xs text-gray-500 uppercase mb-1">Name</p>
                <p class="text-sm font-medium text-gray-800 dark:text-white">{{ $supplier->name }}</p>
            </div>
            <div>
                <p class="text-xs text-gray-500 uppercase mb-1">Contact Person</p>
                <p class="text-sm font-medium text-gray-800 dark:text-white">{{ $supplier->contact_person ?? '-' }}</p>
            </div>
            <div>
                <p class="text-xs text-gray-500 uppercase mb-1">Phone</p>
                <p class="text-sm font-medium text-gray-800 dark:text-white">{{ $supplier->phone ?? '-' }}</p>
            </div>
            <div>
                <p class="text-xs text-gray-500 uppercase mb-1">Email</p>
                <p class="text-sm font-medium text-gray-800 dark:text-white">{{ $supplier->email ?? '-' }}</p>
            </div>
            <div>
                <p class="text-xs text-gray-500 uppercase mb-1">Address</p>
                <p class="text-sm font-medium text-gray-800 dark:text-white">{{ $supplier->address ?? '-' }}</p>
            </div>
            <div>
                <p class="text-xs text-gray-500 uppercase mb-1">PAN Number</p>
                <p class="text-sm font-medium text-gray-800 dark:text-white">{{ $supplier->pan_number ?? '-' }}</p>
            </div>
            <div>
                <p class="text-xs text-gray-500 uppercase mb-1">VAT Number</p>
                <p class="text-sm font-medium text-gray-800 dark:text-white">{{ $supplier->vat_number ?? '-' }}</p>
            </div>
            <div>
                <p class="text-xs text-gray-500 uppercase mb-1">Type</p>
                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium {{ $supplier->type === 'business' ? 'bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-400' : 'bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-300' }}">
                    {{ ucfirst($supplier->type) }}
                </span>
            </div>
            <div>
                <p class="text-xs text-gray-500 uppercase mb-1">Credit Limit</p>
                <p class="text-sm font-medium text-gray-800 dark:text-white">Rs. {{ number_format($supplier->credit_limit, 2) }}</p>
            </div>
            <div>
                <p class="text-xs text-gray-500 uppercase mb-1">Payment Terms</p>
                <p class="text-sm font-medium text-gray-800 dark:text-white">{{ $supplier->payment_terms_days ? $supplier->payment_terms_days . ' days' : '-' }}</p>
            </div>
            <div>
                <p class="text-xs text-gray-500 uppercase mb-1">Opening Balance</p>
                <p class="text-sm font-medium text-gray-800 dark:text-white">Rs. {{ number_format($supplier->opening_balance, 2) }}</p>
            </div>
        </div>
    </div>

    {{-- Stats --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700 p-4">
            <p class="text-xs text-gray-500 uppercase">Total Purchases</p>
            <p class="text-xl font-bold text-gray-800 dark:text-white">Rs. {{ number_format($totalPurchases ?? 0, 2) }}</p>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700 p-4">
            <p class="text-xs text-gray-500 uppercase">Outstanding Balance</p>
            <p class="text-xl font-bold text-red-600">Rs. {{ number_format($outstandingBalance ?? 0, 2) }}</p>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700 p-4">
            <p class="text-xs text-gray-500 uppercase">Last Purchase</p>
            <p class="text-xl font-bold text-gray-800 dark:text-white">{{ $lastPurchase ? display_date_short($lastPurchase) : 'N/A' }}</p>
        </div>
    </div>

    {{-- Ledger Link --}}
    <div class="flex">
        <a href="{{ route('suppliers.ledger', $supplier) }}" @click.prevent="openTab('{{ route('suppliers.ledger', $supplier) }}', 'Supplier Ledger', 'fa-book')"
           class="inline-flex items-center px-4 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors">
            <i class="fas fa-book mr-2"></i> View Ledger
        </a>
    </div>

    {{-- Recent Purchases --}}
    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700">
        <div class="px-6 py-4 border-b border-gray-100 dark:border-gray-700">
            <h2 class="text-lg font-semibold text-gray-800 dark:text-white">Recent Purchases</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr class="bg-gray-50 dark:bg-gray-700/50">
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Purchase Number</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Date</th>
                        <th class="px-6 py-3 text-right text-xs font-semibold text-gray-500 uppercase">Total</th>
                        <th class="px-6 py-3 text-center text-xs font-semibold text-gray-500 uppercase">Payment Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    @forelse($recentPurchases ?? [] as $purchase)
                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/30">
                        <td class="px-6 py-3 text-sm font-medium text-primary-500">
                            <a href="{{ route('purchases.show', $purchase) }}" @click.prevent="openTab('{{ route('purchases.show', $purchase) }}', 'Purchase #{{ $purchase->purchase_number }}', 'fa-file-invoice')" class="hover:underline">
                                {{ $purchase->purchase_number }}
                            </a>
                        </td>
                        <td class="px-6 py-3 text-sm text-gray-600 dark:text-gray-300">{{ display_date_short(\Carbon\Carbon::parse($purchase->date)) }}</td>
                        <td class="px-6 py-3 text-sm text-right text-gray-800 dark:text-white font-medium">Rs. {{ number_format($purchase->total, 2) }}</td>
                        <td class="px-6 py-3 text-sm text-center">
                            @if($purchase->payment_status === 'paid')
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-400">Paid</span>
                            @elseif($purchase->payment_status === 'partial')
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-yellow-100 text-yellow-700 dark:bg-yellow-900/30 dark:text-yellow-400">Partial</span>
                            @else
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-400">Unpaid</span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="4" class="px-6 py-12 text-center text-gray-400">
                            <i class="fas fa-file-invoice text-4xl mb-3 block"></i>
                            No purchases found for this supplier.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
