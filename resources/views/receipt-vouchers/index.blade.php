@extends('layouts.app')

@section('content')
<div class="space-y-6">
    {{-- Header --}}
    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Receipt Vouchers</h1>
        <a href="#" @click.prevent="openTab('{{ route('receipt-vouchers.create') }}', 'New Receipt', 'fa-plus')"
           class="px-4 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors">
            <i class="fa fa-plus mr-2"></i>New Receipt
        </a>
    </div>

    {{-- Stats --}}
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700 p-6">
            <div class="flex items-center space-x-4">
                <div class="p-3 bg-green-100 dark:bg-green-800 rounded-lg">
                    <i class="fa fa-check-circle text-green-600 dark:text-green-300 text-xl"></i>
                </div>
                <div>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Total Approved</p>
                    <p class="text-2xl font-bold text-gray-900 dark:text-white">Rs. {{ number_format($totalApproved, 2) }}</p>
                </div>
            </div>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700 p-6">
            <div class="flex items-center space-x-4">
                <div class="p-3 bg-yellow-100 dark:bg-yellow-800 rounded-lg">
                    <i class="fa fa-file-alt text-yellow-600 dark:text-yellow-300 text-xl"></i>
                </div>
                <div>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Total Draft</p>
                    <p class="text-2xl font-bold text-gray-900 dark:text-white">Rs. {{ number_format($totalDraft, 2) }}</p>
                </div>
            </div>
        </div>
    </div>

    {{-- Filters --}}
    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700 p-4">
        <form method="GET" action="{{ route('receipt-vouchers.index') }}" class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <div>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Search vouchers..."
                       class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
            </div>
            <div>
                <select name="status"
                        class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                    <option value="">All Status</option>
                    <option value="draft" {{ request('status') === 'draft' ? 'selected' : '' }}>Draft</option>
                    <option value="approved" {{ request('status') === 'approved' ? 'selected' : '' }}>Approved</option>
                    <option value="void" {{ request('status') === 'void' ? 'selected' : '' }}>Void</option>
                </select>
            </div>
            <div>
                <select name="receipt_method"
                        class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                    <option value="">All Methods</option>
                    <option value="cash" {{ request('receipt_method') === 'cash' ? 'selected' : '' }}>Cash</option>
                    <option value="cheque" {{ request('receipt_method') === 'cheque' ? 'selected' : '' }}>Cheque</option>
                    <option value="bank_transfer" {{ request('receipt_method') === 'bank_transfer' ? 'selected' : '' }}>Bank Transfer</option>
                    <option value="online" {{ request('receipt_method') === 'online' ? 'selected' : '' }}>Online</option>
                </select>
            </div>
            <div>
                <button type="submit"
                        class="w-full px-4 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors">
                    <i class="fa fa-search mr-2"></i>Filter
                </button>
            </div>
        </form>
    </div>

    {{-- Table --}}
    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 dark:bg-gray-700">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Voucher No.</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Date</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Received From</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Method</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Amount</th>
                        <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Status</th>
                        <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    @forelse($vouchers as $voucher)
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-700">
                            <td class="px-6 py-4 font-mono text-gray-700 dark:text-gray-300">{{ $voucher->voucher_number }}</td>
                            <td class="px-6 py-4 text-gray-700 dark:text-gray-300">{{ $voucher->date }}</td>
                            <td class="px-6 py-4 text-gray-900 dark:text-white font-medium">{{ $voucher->received_from }}</td>
                            <td class="px-6 py-4">
                                <span class="px-2 py-1 text-xs font-medium rounded-full
                                    {{ $voucher->receipt_method === 'cash' ? 'bg-green-100 text-green-700 dark:bg-green-800 dark:text-green-300' : '' }}
                                    {{ $voucher->receipt_method === 'cheque' ? 'bg-blue-100 text-blue-700 dark:bg-blue-800 dark:text-blue-300' : '' }}
                                    {{ $voucher->receipt_method === 'bank_transfer' ? 'bg-purple-100 text-purple-700 dark:bg-purple-800 dark:text-purple-300' : '' }}
                                    {{ $voucher->receipt_method === 'online' ? 'bg-indigo-100 text-indigo-700 dark:bg-indigo-800 dark:text-indigo-300' : '' }}">
                                    {{ ucfirst(str_replace('_', ' ', $voucher->receipt_method)) }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-right font-medium text-gray-900 dark:text-white">Rs. {{ number_format($voucher->amount, 2) }}</td>
                            <td class="px-6 py-4 text-center">
                                <span class="px-2 py-1 text-xs font-medium rounded-full
                                    {{ $voucher->status === 'approved' ? 'bg-green-100 text-green-700 dark:bg-green-800 dark:text-green-300' : '' }}
                                    {{ $voucher->status === 'draft' ? 'bg-yellow-100 text-yellow-700 dark:bg-yellow-800 dark:text-yellow-300' : '' }}
                                    {{ $voucher->status === 'void' ? 'bg-red-100 text-red-700 dark:bg-red-800 dark:text-red-300' : '' }}">
                                    {{ ucfirst($voucher->status) }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-center">
                                <a href="#" @click.prevent="openTab('{{ route('receipt-vouchers.show', $voucher) }}', 'Receipt {{ $voucher->voucher_number }}', 'fa-file-invoice')"
                                   class="text-primary-500 hover:text-primary-700">
                                    <i class="fa fa-eye"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-12 text-center text-gray-500 dark:text-gray-400">
                                <i class="fa fa-file-invoice text-3xl mb-3 block"></i>
                                No receipt vouchers found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($vouchers->hasPages())
            <div class="p-4 border-t border-gray-100 dark:border-gray-700">
                {{ $vouchers->withQueryString()->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
