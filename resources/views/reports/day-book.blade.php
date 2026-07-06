@extends('layouts.app')

@section('title', __('messages.day_book'))

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="flex items-center space-x-4">
            <a href="{{ route('accounting-reports.trial-balance') }}" class="p-2 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg transition-colors">
                <i class="fas fa-arrow-left text-gray-600 dark:text-gray-400"></i>
            </a>
            <div>
                <h1 class="text-2xl font-bold text-gray-800 dark:text-white">{{ __('messages.day_book') }}</h1>
                <p class="text-gray-500 dark:text-gray-400">
                    @if(isset($dateSystem) && $dateSystem === 'bs')
                    {{ nepali_date($fromDate, 'Y/m/d') }} - {{ nepali_date($toDate, 'Y/m/d') }}
                    @else
                    {{ display_date($fromDate) }} - {{ display_date($toDate) }}
                    @endif
                </p>
            </div>
        </div>
        <div class="flex items-center space-x-3">
            <button onclick="window.print()" class="px-4 py-2 border border-gray-200 dark:border-gray-600 text-gray-700 dark:text-gray-300 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                <i class="fas fa-print mr-2"></i> Print
            </button>
            <a href="{{ route('accounting-reports.day-book.pdf', ['from_date' => request('from_date'), 'to_date' => request('to_date'), 'voucher_type' => request('voucher_type')]) }}"
                class="px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700 transition-colors">
                <i class="fas fa-file-pdf mr-2"></i> PDF
            </a>
        </div>
    </div>

    <!-- Date Filter -->
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6">
        <form action="{{ route('accounting-reports.day-book') }}" method="GET" class="flex flex-wrap items-end gap-4">
            <div class="flex-1 min-w-[150px]">
                <x-date-input name="from_date" :value="$fromDate->toDateString()" label="From Date" />
            </div>
            <div class="flex-1 min-w-[150px]">
                <x-date-input name="to_date" :value="$toDate->toDateString()" label="To Date" />
            </div>
            <div class="flex-1 min-w-[200px]">
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Voucher Type</label>
                <select name="voucher_type"
                    class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                    @foreach($voucherTypes as $value => $label)
                    <option value="{{ $value }}" {{ $voucherType == $value ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="px-6 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors">
                <i class="fas fa-filter mr-2"></i> Filter
            </button>
        </form>
    </div>

    <!-- Summary Cards -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-4">
            <p class="text-sm text-gray-500 dark:text-gray-400">Total Vouchers</p>
            <p class="text-2xl font-bold text-gray-800 dark:text-white">{{ number_format($totalVouchers) }}</p>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-4">
            <p class="text-sm text-gray-500 dark:text-gray-400">Total Debit</p>
            <p class="text-2xl font-bold text-green-600">Rs. {{ number_format($totalDebit, 2) }}</p>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-4">
            <p class="text-sm text-gray-500 dark:text-gray-400">Total Credit</p>
            <p class="text-2xl font-bold text-blue-600">Rs. {{ number_format($totalCredit, 2) }}</p>
        </div>
    </div>

    <!-- Day Book Table -->
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr class="bg-gray-50 dark:bg-gray-700">
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Date</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Voucher #</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Type</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Reference</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Description</th>
                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Debit (Rs.)</th>
                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Credit (Rs.)</th>
                        <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    @forelse($entriesByDate as $date => $dayEntries)
                    <tr class="bg-gray-100 dark:bg-gray-700/50">
                        <td colspan="8" class="px-4 py-2">
                            <span class="font-semibold text-gray-700 dark:text-gray-300">
                                @if(isset($dateSystem) && $dateSystem === 'bs')
                                {{ nepali_date_long(\Carbon\Carbon::parse($date)) }}
                                <span class="text-sm font-normal text-gray-500 dark:text-gray-400 ml-2">
                                    ({{ display_date(\Carbon\Carbon::parse($date)) }})
                                </span>
                                @else
                                {{ display_date_long(\Carbon\Carbon::parse($date)) }}
                                <span class="text-sm font-normal text-gray-500 dark:text-gray-400 ml-2">
                                    ({{ nepali_date(\Carbon\Carbon::parse($date)) }})
                                </span>
                                @endif
                            </span>
                            <span class="float-right text-sm text-gray-500 dark:text-gray-400">
                                {{ $dayEntries->count() }} voucher(s)
                            </span>
                        </td>
                    </tr>
                    @foreach($dayEntries as $entry)
                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                        <td class="px-4 py-3 text-gray-600 dark:text-gray-400 text-sm">
                            @if(isset($dateSystem) && $dateSystem === 'bs')
                            {{ nepali_date($entry->date, 'Y/m/d') }}
                            @else
                            {{ display_date_short($entry->date) }}
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            <a href="{{ route('journals.show', $entry->id) }}" class="text-primary-500 hover:text-primary-700 font-medium text-sm">
                                {{ $entry->voucher_number }}
                            </a>
                        </td>
                        <td class="px-4 py-3">
                            @php
                            // Check if this is a job entry
                            $isJobEntry = $entry->reference_type === 'App\\Models\\Job';
                            $isBillEntry = $entry->reference_type === 'App\\Models\\Bill';

                            // Determine the type label
                            if ($isJobEntry) {
                            $typeLabel = 'Job Sale';
                            $colorClass = 'bg-purple-100 text-purple-700 dark:bg-purple-900/30 dark:text-purple-400';
                            } elseif ($entry->voucher_type === 'sales' && $isBillEntry) {
                            $typeLabel = 'Sales';
                            $colorClass = 'bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-400';
                            } else {
                            $typeColors = [
                            'sales' => 'bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-400',
                            'job_sale' => 'bg-purple-100 text-purple-700 dark:bg-purple-900/30 dark:text-purple-400',
                            'purchase' => 'bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-400',
                            'payment' => 'bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-400',
                            'receipt' => 'bg-cyan-100 text-cyan-700 dark:bg-cyan-900/30 dark:text-cyan-400',
                            'journal' => 'bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-300',
                            'expense' => 'bg-orange-100 text-orange-700 dark:bg-orange-900/30 dark:text-orange-400',
                            'income' => 'bg-teal-100 text-teal-700 dark:bg-teal-900/30 dark:text-teal-400',
                            'salary' => 'bg-yellow-100 text-yellow-700 dark:bg-yellow-900/30 dark:text-yellow-400',
                            'credit_note' => 'bg-pink-100 text-pink-700 dark:bg-pink-900/30 dark:text-pink-400',
                            'debit_note' => 'bg-indigo-100 text-indigo-700 dark:bg-indigo-900/30 dark:text-indigo-400',
                            ];
                            $colorClass = $typeColors[$entry->voucher_type] ?? 'bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-300';
                            $typeLabel = ucfirst(str_replace('_', ' ', $entry->voucher_type));
                            }
                            @endphp
                            <span class="px-2 py-1 text-xs font-medium rounded-full {{ $colorClass }}">
                                {{ $typeLabel }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-gray-600 dark:text-gray-400 text-sm">
                            @if($entry->reference_type === 'App\\Models\\Bill')
                            <a href="{{ route('bills.show', $entry->reference_id) }}" class="text-primary-500 hover:underline text-sm">
                                Bill #{{ $entry->reference_number }}
                            </a>
                            @elseif($entry->reference_type === 'App\\Models\\Job')
                            <a href="{{ route('jobs.show', $entry->reference_id) }}" class="text-purple-500 hover:underline text-sm">
                                Job #{{ $entry->reference_number }}
                            </a>
                            @else
                            {{ $entry->reference_number ?? '-' }}
                            @endif
                        </td>
                        <td class="px-4 py-3 text-gray-800 dark:text-white text-sm max-w-xs truncate">
                            {{ $entry->description ?: '-' }}
                        </td>
                        <td class="px-4 py-3 text-right text-green-600 font-medium text-sm">
                            {{ number_format($entry->getTotalDebit(), 2) }}
                        </td>
                        <td class="px-4 py-3 text-right text-blue-600 font-medium text-sm">
                            {{ number_format($entry->getTotalCredit(), 2) }}
                        </td>
                        <td class="px-4 py-3 text-center">
                            <a href="{{ route('journals.show', $entry->id) }}"
                                class="p-2 text-gray-500 hover:text-primary-500 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg inline-block"
                                title="View Details">
                                <i class="fas fa-eye"></i>
                            </a>
                        </td>
                    </tr>
                    @endforeach
                    <!-- Daily Subtotal -->
                    <tr class="bg-gray-50 dark:bg-gray-700/30">
                        <td colspan="5" class="px-4 py-2 text-right text-sm font-medium text-gray-600 dark:text-gray-400">
                            @if(isset($dateSystem) && $dateSystem === 'bs')
                            Daily Total ({{ nepali_date(\Carbon\Carbon::parse($date), 'Y/m/d') }}):
                            @else
                            Daily Total ({{ \Carbon\Carbon::parse($date)->format('M d') }}):
                            @endif
                        </td>
                        <td class="px-4 py-2 text-right text-green-600 font-bold text-sm">
                            {{ number_format($dayEntries->sum(fn($e) => $e->getTotalDebit()), 2) }}
                        </td>
                        <td class="px-4 py-2 text-right text-blue-600 font-bold text-sm">
                            {{ number_format($dayEntries->sum(fn($e) => $e->getTotalCredit()), 2) }}
                        </td>
                        <td></td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="px-6 py-12 text-center text-gray-500 dark:text-gray-400">
                            <i class="fas fa-calendar-alt text-4xl mb-3 text-gray-300 dark:text-gray-600"></i>
                            <p>No transactions found for this period</p>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
                @if(isset($entries) && $entries->count() > 0)
                <tfoot>
                    <tr class="bg-gray-100 dark:bg-gray-700 font-bold">
                        <td colspan="5" class="px-4 py-3 text-gray-800 dark:text-white text-right">GRAND TOTAL:</td>
                        <td class="px-4 py-3 text-right text-green-600 text-lg">{{ number_format($totalDebit, 2) }}</td>
                        <td class="px-4 py-3 text-right text-blue-600 text-lg">{{ number_format($totalCredit, 2) }}</td>
                        <td></td>
                    </tr>
                </tfoot>
                @endif
            </table>
        </div>
    </div>
</div>
@endsection