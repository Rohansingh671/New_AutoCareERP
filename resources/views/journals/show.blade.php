@extends('layouts.app')
@section('title', 'Journal: ' . $entry->voucher_number)
@section('content')
<div class="space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-white">{{ $entry->voucher_number }}</h1>
            <p class="text-gray-500 dark:text-gray-400 mt-1">{{ ucfirst(str_replace('_', ' ', $entry->voucher_type)) }} Voucher</p>
        </div>
        <a href="{{ route('journals.index') }}" @click.prevent="openTab('{{ route('journals.index') }}', 'Journal Entries', 'fa-book')" class="text-gray-500 hover:text-gray-700 dark:text-gray-400">
            <i class="fas fa-arrow-left mr-2"></i>Back
        </a>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 space-y-6">
            {{-- Entry Details --}}
            <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700 p-6">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">Entry Details</h3>
                <div class="grid grid-cols-2 gap-4 text-sm">
                    <div>
                        <span class="text-gray-500 dark:text-gray-400">Date:</span>
                        <span class="ml-2 font-medium text-gray-800 dark:text-white">{{ display_date_short($entry->date) }}</span>
                    </div>
                    <div>
                        <span class="text-gray-500 dark:text-gray-400">Status:</span>
                        @if($entry->is_posted)
                            <span class="ml-2 px-2 py-1 text-xs rounded-full bg-green-100 text-green-700">Posted</span>
                        @else
                            <span class="ml-2 px-2 py-1 text-xs rounded-full bg-yellow-100 text-yellow-700">Draft</span>
                        @endif
                    </div>
                    <div class="col-span-2">
                        <span class="text-gray-500 dark:text-gray-400">Description:</span>
                        <p class="mt-1 text-gray-800 dark:text-white">{{ $entry->description }}</p>
                    </div>
                    @if($entry->createdBy)
                    <div>
                        <span class="text-gray-500 dark:text-gray-400">Created By:</span>
                        <span class="ml-2 text-gray-800 dark:text-white">{{ $entry->createdBy->name }}</span>
                    </div>
                    @endif
                </div>
            </div>

            {{-- Lines --}}
            <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700">
                <div class="px-6 py-4 border-b border-gray-100 dark:border-gray-700">
                    <h3 class="font-semibold text-gray-800 dark:text-white">Journal Lines</h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead>
                            <tr class="bg-gray-50 dark:bg-gray-700/50">
                                <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Account</th>
                                <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Description</th>
                                <th class="px-6 py-3 text-right text-xs font-semibold text-gray-500 uppercase">Debit</th>
                                <th class="px-6 py-3 text-right text-xs font-semibold text-gray-500 uppercase">Credit</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                            @foreach($entry->lines as $line)
                            <tr>
                                <td class="px-6 py-3 text-sm">
                                    <span class="font-mono text-gray-500">{{ $line->account->code }}</span>
                                    <span class="ml-2 text-gray-800 dark:text-white">{{ $line->account->name }}</span>
                                </td>
                                <td class="px-6 py-3 text-sm text-gray-500">{{ $line->description ?? '-' }}</td>
                                <td class="px-6 py-3 text-sm text-right {{ $line->debit > 0 ? 'font-medium text-green-600' : 'text-gray-400' }}">
                                    {{ $line->debit > 0 ? number_format($line->debit, 2) : '-' }}
                                </td>
                                <td class="px-6 py-3 text-sm text-right {{ $line->credit > 0 ? 'font-medium text-red-600' : 'text-gray-400' }}">
                                    {{ $line->credit > 0 ? number_format($line->credit, 2) : '-' }}
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr class="bg-gray-50 dark:bg-gray-700/50 font-bold">
                                <td colspan="2" class="px-6 py-3 text-right text-sm text-gray-700 dark:text-gray-300">Total</td>
                                <td class="px-6 py-3 text-right text-sm text-green-600">{{ number_format($entry->lines->sum('debit'), 2) }}</td>
                                <td class="px-6 py-3 text-right text-sm text-red-600">{{ number_format($entry->lines->sum('credit'), 2) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>

        {{-- Sidebar --}}
        <div class="space-y-6">
            <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700 p-6">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">Summary</h3>
                <div class="space-y-3 text-sm">
                    <div class="flex justify-between">
                        <span class="text-gray-500">Total Amount</span>
                        <span class="font-bold text-gray-800 dark:text-white">Rs. {{ number_format($entry->total_amount, 2) }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-500">Lines</span>
                        <span class="text-gray-800 dark:text-white">{{ $entry->lines->count() }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-500">Created</span>
                        <span class="text-gray-800 dark:text-white">{{ $entry->created_at->format('Y-m-d H:i') }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
