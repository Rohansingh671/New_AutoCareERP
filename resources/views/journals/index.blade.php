@extends('layouts.app')
@section('title', 'Journal Entries')
@section('content')
<div class="space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-white">Journal Entries</h1>
            <p class="text-gray-500 dark:text-gray-400 mt-1">View and manage journal entries</p>
        </div>
        <a href="{{ route('journals.create') }}" @click.prevent="openTab('{{ route('journals.create') }}', 'New Journal', 'fa-plus')" class="px-4 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors">
            <i class="fas fa-plus mr-2"></i>New Journal Entry
        </a>
    </div>

    {{-- Filters --}}
    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700 p-4">
        <form method="GET" class="grid grid-cols-1 md:grid-cols-5 gap-4 items-end">
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Search</label>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Voucher or description..."
                    class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Voucher Type</label>
                <select name="voucher_type" class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500">
                    <option value="">All Types</option>
                    @foreach(['journal','sales','purchase','receipt','payment','contra','credit_note','debit_note','salary','expense','income','depreciation','opening'] as $type)
                    <option value="{{ $type }}" {{ request('voucher_type') === $type ? 'selected' : '' }}>{{ ucfirst(str_replace('_', ' ', $type)) }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">From</label>
                <x-date-input name="from_date" :value="request('from_date')" />
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">To</label>
                <x-date-input name="to_date" :value="request('to_date')" />
            </div>
            <div class="flex gap-2">
                <button type="submit" class="px-4 py-2 bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300 rounded-lg hover:bg-gray-200 dark:hover:bg-gray-600">
                    <i class="fas fa-filter mr-1"></i>Filter
                </button>
                <a href="{{ route('journals.index') }}" class="px-4 py-2 text-gray-500 hover:text-gray-700">Clear</a>
            </div>
        </form>
    </div>

    {{-- Table --}}
    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700">
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr class="bg-gray-50 dark:bg-gray-700/50">
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Voucher #</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Date</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Type</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Description</th>
                        <th class="px-6 py-3 text-right text-xs font-semibold text-gray-500 uppercase">Amount</th>
                        <th class="px-6 py-3 text-center text-xs font-semibold text-gray-500 uppercase">Status</th>
                        <th class="px-6 py-3 text-right text-xs font-semibold text-gray-500 uppercase">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    @forelse($entries as $entry)
                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/30">
                        <td class="px-6 py-3 text-sm font-mono text-primary-500">{{ $entry->voucher_number }}</td>
                        <td class="px-6 py-3 text-sm text-gray-600 dark:text-gray-300">{{ display_date_short($entry->date) }}</td>
                        <td class="px-6 py-3 text-sm">
                            <span class="px-2 py-1 text-xs rounded-full bg-blue-100 dark:bg-blue-900/30 text-blue-700 dark:text-blue-400">
                                {{ ucfirst(str_replace('_', ' ', $entry->voucher_type)) }}
                            </span>
                        </td>
                        <td class="px-6 py-3 text-sm text-gray-600 dark:text-gray-300 max-w-xs truncate">{{ $entry->description }}</td>
                        <td class="px-6 py-3 text-sm text-right font-medium text-gray-800 dark:text-white">Rs. {{ number_format($entry->total_amount, 2) }}</td>
                        <td class="px-6 py-3 text-center">
                            @if($entry->is_posted)
                                <span class="px-2 py-1 text-xs rounded-full bg-green-100 dark:bg-green-900/30 text-green-700">Posted</span>
                            @else
                                <span class="px-2 py-1 text-xs rounded-full bg-yellow-100 dark:bg-yellow-900/30 text-yellow-700">Draft</span>
                            @endif
                        </td>
                        <td class="px-6 py-3 text-right">
                            <a href="{{ route('journals.show', $entry) }}" @click.prevent="openTab('{{ route('journals.show', $entry) }}', '{{ $entry->voucher_number }}', 'fa-book')" class="p-2 text-gray-500 hover:text-blue-500 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg">
                                <i class="fas fa-eye"></i>
                            </a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="px-6 py-12 text-center">
                            <i class="fas fa-book text-4xl text-gray-300 dark:text-gray-600 mb-4 block"></i>
                            <p class="text-gray-500 text-lg">No journal entries found</p>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($entries->hasPages())
        <div class="px-6 py-4 border-t border-gray-100 dark:border-gray-700">
            {{ $entries->links() }}
        </div>
        @endif
    </div>
</div>
@endsection
