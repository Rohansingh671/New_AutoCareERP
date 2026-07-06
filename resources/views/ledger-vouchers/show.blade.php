@extends('layouts.app')

@section('title', 'Ledger Voucher Details')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="flex items-center space-x-4">
            <a href="{{ route('ledger-vouchers.index') }}" class="p-2 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg transition-colors">
                <i class="fas fa-arrow-left text-gray-600 dark:text-gray-400"></i>
            </a>
            <div>
                <h1 class="text-2xl font-bold text-gray-800 dark:text-white">Ledger Voucher</h1>
                <p class="text-gray-500 dark:text-gray-400">{{ $ledgerVoucher->voucher_number }}</p>
            </div>
        </div>
        <div class="flex items-center space-x-3">
            <a href="{{ route('ledger-vouchers.edit', $ledgerVoucher) }}"
               class="px-4 py-2 border border-gray-200 dark:border-gray-600 text-gray-700 dark:text-gray-300 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                <i class="fas fa-edit mr-2"></i> Edit
            </a>
            <a href="{{ route('ledger-vouchers.pdf', $ledgerVoucher) }}"
               class="px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700 transition-colors">
                <i class="fas fa-file-pdf mr-2"></i> PDF
            </a>
        </div>
    </div>

    <!-- Voucher Details -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Main Content -->
        <div class="lg:col-span-2 space-y-6">
            <!-- Voucher Info -->
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700">
                <div class="px-6 py-4 border-b border-gray-100 dark:border-gray-700">
                    <h3 class="text-lg font-semibold text-gray-800 dark:text-white">Voucher Details</h3>
                </div>
                <div class="p-6">
                    <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <dt class="text-sm text-gray-500 dark:text-gray-400">Voucher Number</dt>
                            <dd class="mt-1 text-gray-800 dark:text-white font-medium">{{ $ledgerVoucher->voucher_number }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm text-gray-500 dark:text-gray-400">Date</dt>
                            <dd class="mt-1 text-gray-800 dark:text-white">{{ display_date($ledgerVoucher->date) }}</dd>
                        </div>
                        <div class="sm:col-span-2">
                            <dt class="text-sm text-gray-500 dark:text-gray-400">Account</dt>
                            <dd class="mt-1">
                                <a href="{{ route('ledger-vouchers.account-ledger', $ledgerVoucher->account) }}"
                                   class="text-primary-600 hover:text-primary-800">
                                    <span class="font-mono text-xs text-gray-500 mr-2">{{ $ledgerVoucher->account->code }}</span>
                                    {{ $ledgerVoucher->account->name }}
                                </a>
                            </dd>
                        </div>
                        @if($ledgerVoucher->description)
                        <div class="sm:col-span-2">
                            <dt class="text-sm text-gray-500 dark:text-gray-400">Description</dt>
                            <dd class="mt-1 text-gray-800 dark:text-white">{{ $ledgerVoucher->description }}</dd>
                        </div>
                        @endif
                    </dl>
                </div>
            </div>

            <!-- Amount Details -->
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700">
                <div class="px-6 py-4 border-b border-gray-100 dark:border-gray-700">
                    <h3 class="text-lg font-semibold text-gray-800 dark:text-white">Amount Details</h3>
                </div>
                <div class="p-6">
                    <table class="w-full">
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                            <tr>
                                <td class="py-3 text-gray-600 dark:text-gray-400">Debit Amount</td>
                                <td class="py-3 text-right text-green-600 font-bold text-lg">
                                    Rs. {{ number_format($ledgerVoucher->debit, 2) }}
                                </td>
                            </tr>
                            <tr>
                                <td class="py-3 text-gray-600 dark:text-gray-400">Credit Amount</td>
                                <td class="py-3 text-right text-blue-600 font-bold text-lg">
                                    Rs. {{ number_format($ledgerVoucher->credit, 2) }}
                                </td>
                            </tr>
                            <tr class="bg-gray-50 dark:bg-gray-700/50">
                                <td class="py-3 font-semibold text-gray-800 dark:text-white">Net Effect</td>
                                <td class="py-3 text-right font-bold text-xl {{ $ledgerVoucher->balance >= 0 ? 'text-green-600' : 'text-red-600' }}">
                                    Rs. {{ number_format(abs($ledgerVoucher->balance), 2) }}
                                    <span class="text-sm font-normal">{{ $ledgerVoucher->balance >= 0 ? 'Dr' : 'Cr' }}</span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Sidebar -->
        <div class="space-y-6">
            <!-- Created Info -->
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6">
                <h4 class="font-semibold text-gray-800 dark:text-white mb-4">Created Info</h4>
                <div class="space-y-3 text-sm">
                    <div class="flex justify-between">
                        <span class="text-gray-500 dark:text-gray-400">Created By</span>
                        <span class="text-gray-800 dark:text-white">{{ $ledgerVoucher->createdBy->name ?? 'N/A' }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-500 dark:text-gray-400">Created At</span>
                        <span class="text-gray-800 dark:text-white">{{ $ledgerVoucher->created_at->format('M d, Y H:i') }}</span>
                    </div>
                    @if($ledgerVoucher->updated_at != $ledgerVoucher->created_at)
                    <div class="flex justify-between">
                        <span class="text-gray-500 dark:text-gray-400">Last Updated</span>
                        <span class="text-gray-800 dark:text-white">{{ $ledgerVoucher->updated_at->format('M d, Y H:i') }}</span>
                    </div>
                    @endif
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6">
                <h4 class="font-semibold text-gray-800 dark:text-white mb-4">Quick Actions</h4>
                <div class="space-y-2">
                    <a href="{{ route('ledger-vouchers.account-ledger', $ledgerVoucher->account) }}"
                       class="block w-full px-4 py-2 text-center border border-gray-200 dark:border-gray-600 text-gray-700 dark:text-gray-300 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                        View Account Ledger
                    </a>
                    <a href="{{ route('ledger-vouchers.create') }}"
                       class="block w-full px-4 py-2 text-center bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors">
                        Create Another Voucher
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
