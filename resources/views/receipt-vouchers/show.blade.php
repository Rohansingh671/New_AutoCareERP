@extends('layouts.app')

@section('content')
<div class="space-y-6">
    {{-- Header --}}
    <div class="flex items-center justify-between">
        <div class="flex items-center space-x-4">
            <a href="#" @click.prevent="openTab('{{ route('receipt-vouchers.index') }}', 'Receipt Vouchers', 'fa-file-invoice')"
               class="text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-200">
                <i class="fa fa-arrow-left"></i>
            </a>
            <div>
                <h1 class="text-2xl font-bold text-gray-900 dark:text-white">{{ $receiptVoucher->voucher_number }}</h1>
            </div>
            <span class="px-3 py-1 text-sm font-medium rounded-full
                {{ $receiptVoucher->status === 'approved' ? 'bg-green-100 text-green-700 dark:bg-green-800 dark:text-green-300' : '' }}
                {{ $receiptVoucher->status === 'draft' ? 'bg-yellow-100 text-yellow-700 dark:bg-yellow-800 dark:text-yellow-300' : '' }}
                {{ $receiptVoucher->status === 'void' ? 'bg-red-100 text-red-700 dark:bg-red-800 dark:text-red-300' : '' }}">
                {{ ucfirst($receiptVoucher->status) }}
            </span>
        </div>

        <div class="flex items-center space-x-3">
            @if($receiptVoucher->status === 'draft')
                <form method="POST" action="{{ route('receipt-vouchers.approve', $receiptVoucher) }}" class="inline"
                      onsubmit="return confirm('Are you sure you want to approve this voucher?')">
                    @csrf
                    <button type="submit" class="px-4 py-2 bg-green-500 text-white rounded-lg hover:bg-green-600 transition-colors">
                        <i class="fa fa-check mr-2"></i>Approve
                    </button>
                </form>
                <form method="POST" action="{{ route('receipt-vouchers.void', $receiptVoucher) }}" class="inline"
                      onsubmit="return confirm('Are you sure you want to void this voucher?')">
                    @csrf
                    <button type="submit" class="px-4 py-2 bg-red-500 text-white rounded-lg hover:bg-red-600 transition-colors">
                        <i class="fa fa-ban mr-2"></i>Void
                    </button>
                </form>
            @endif
            <a href="{{ route('receipt-vouchers.pdf', $receiptVoucher) }}" target="_blank"
               class="px-4 py-2 bg-gray-500 text-white rounded-lg hover:bg-gray-600 transition-colors">
                <i class="fa fa-download mr-2"></i>PDF
            </a>
        </div>
    </div>

    {{-- Info Card --}}
    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700 p-6">
        <h2 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Voucher Details</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            <div>
                <p class="text-sm text-gray-500 dark:text-gray-400">Voucher Number</p>
                <p class="text-gray-900 dark:text-white font-medium font-mono">{{ $receiptVoucher->voucher_number }}</p>
            </div>
            <div>
                <p class="text-sm text-gray-500 dark:text-gray-400">Date</p>
                <p class="text-gray-900 dark:text-white font-medium">{{ $receiptVoucher->date }}</p>
            </div>
            <div>
                <p class="text-sm text-gray-500 dark:text-gray-400">Received From</p>
                <p class="text-gray-900 dark:text-white font-medium">{{ $receiptVoucher->received_from }}</p>
            </div>
            <div>
                <p class="text-sm text-gray-500 dark:text-gray-400">Receipt Method</p>
                <span class="inline-block mt-1 px-2 py-1 text-xs font-medium rounded-full
                    {{ $receiptVoucher->receipt_method === 'cash' ? 'bg-green-100 text-green-700 dark:bg-green-800 dark:text-green-300' : '' }}
                    {{ $receiptVoucher->receipt_method === 'cheque' ? 'bg-blue-100 text-blue-700 dark:bg-blue-800 dark:text-blue-300' : '' }}
                    {{ $receiptVoucher->receipt_method === 'bank_transfer' ? 'bg-purple-100 text-purple-700 dark:bg-purple-800 dark:text-purple-300' : '' }}
                    {{ $receiptVoucher->receipt_method === 'online' ? 'bg-indigo-100 text-indigo-700 dark:bg-indigo-800 dark:text-indigo-300' : '' }}">
                    {{ ucfirst(str_replace('_', ' ', $receiptVoucher->receipt_method)) }}
                </span>
            </div>
            <div>
                <p class="text-sm text-gray-500 dark:text-gray-400">Amount</p>
                <p class="text-xl font-bold text-gray-900 dark:text-white">Rs. {{ number_format($receiptVoucher->amount, 2) }}</p>
            </div>
            @if($receiptVoucher->bank_account_id)
                <div>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Bank Account</p>
                    <p class="text-gray-900 dark:text-white font-medium">{{ $receiptVoucher->bankAccount->bank_name ?? '-' }}</p>
                </div>
            @endif
            @if($receiptVoucher->cheque_number)
                <div>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Cheque Number</p>
                    <p class="text-gray-900 dark:text-white font-medium">{{ $receiptVoucher->cheque_number }}</p>
                </div>
                <div>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Cheque Date</p>
                    <p class="text-gray-900 dark:text-white font-medium">{{ $receiptVoucher->cheque_date }}</p>
                </div>
            @endif
            @if($receiptVoucher->description)
                <div class="md:col-span-2 lg:col-span-3">
                    <p class="text-sm text-gray-500 dark:text-gray-400">Description</p>
                    <p class="text-gray-900 dark:text-white">{{ $receiptVoucher->description }}</p>
                </div>
            @endif
        </div>
    </div>

    {{-- Journal Entry Lines --}}
    @if($receiptVoucher->journalEntry)
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700">
            <div class="p-6 border-b border-gray-100 dark:border-gray-700">
                <h2 class="text-lg font-semibold text-gray-900 dark:text-white">Journal Entry</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 dark:bg-gray-700">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Account</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Description</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Debit</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Credit</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                        @foreach($receiptVoucher->journalEntry->lines as $line)
                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-700">
                                <td class="px-6 py-4 text-gray-900 dark:text-white font-medium">
                                    {{ $line->account->code ?? '' }} - {{ $line->account->name ?? '' }}
                                </td>
                                <td class="px-6 py-4 text-gray-700 dark:text-gray-300">{{ $line->description }}</td>
                                <td class="px-6 py-4 text-right text-gray-700 dark:text-gray-300">
                                    {{ $line->debit > 0 ? 'Rs. ' . number_format($line->debit, 2) : '-' }}
                                </td>
                                <td class="px-6 py-4 text-right text-gray-700 dark:text-gray-300">
                                    {{ $line->credit > 0 ? 'Rs. ' . number_format($line->credit, 2) : '-' }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="bg-gray-50 dark:bg-gray-700">
                        <tr>
                            <td colspan="2" class="px-6 py-3 text-right font-semibold text-gray-900 dark:text-white">Total</td>
                            <td class="px-6 py-3 text-right font-semibold text-gray-900 dark:text-white">
                                Rs. {{ number_format($receiptVoucher->journalEntry->lines->sum('debit'), 2) }}
                            </td>
                            <td class="px-6 py-3 text-right font-semibold text-gray-900 dark:text-white">
                                Rs. {{ number_format($receiptVoucher->journalEntry->lines->sum('credit'), 2) }}
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    @endif
</div>
@endsection
