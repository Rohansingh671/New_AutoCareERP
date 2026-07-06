@extends('layouts.app')

@section('title', 'Return Register')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-white">Return Register</h1>
            <p class="text-gray-500 dark:text-gray-400">Unified register of all sales returns (credit notes) and purchase returns (debit notes)</p>
        </div>
    </div>

    <!-- Stats Cards -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div class="bg-white dark:bg-gray-800 rounded-xl p-5 shadow-sm border border-gray-100 dark:border-gray-700">
            <div class="flex items-center gap-4">
                <div class="w-12 h-12 rounded-xl bg-blue-100 dark:bg-blue-900/30 flex items-center justify-center">
                    <i class="fas fa-arrow-left text-blue-600 dark:text-blue-400 text-lg"></i>
                </div>
                <div>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Total Sales Returns</p>
                    <p class="text-xl font-bold text-gray-800 dark:text-white">Rs. {{ number_format($salesReturns, 2) }}</p>
                </div>
            </div>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl p-5 shadow-sm border border-gray-100 dark:border-gray-700">
            <div class="flex items-center gap-4">
                <div class="w-12 h-12 rounded-xl bg-orange-100 dark:bg-orange-900/30 flex items-center justify-center">
                    <i class="fas fa-arrow-right text-orange-600 dark:text-orange-400 text-lg"></i>
                </div>
                <div>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Total Purchase Returns</p>
                    <p class="text-xl font-bold text-gray-800 dark:text-white">Rs. {{ number_format($purchaseReturns, 2) }}</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters -->
    <div class="bg-white dark:bg-gray-800 rounded-xl p-4 shadow-sm border border-gray-100 dark:border-gray-700">
        <form action="{{ route('returns.index') }}" method="GET" class="grid grid-cols-1 md:grid-cols-6 gap-4">
            <div>
                <select name="type" class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                    <option value="">All Types</option>
                    <option value="sales_return" {{ request('type') === 'sales_return' ? 'selected' : '' }}>Sales Return</option>
                    <option value="purchase_return" {{ request('type') === 'purchase_return' ? 'selected' : '' }}>Purchase Return</option>
                </select>
            </div>
            <div>
                <input type="text" name="search" value="{{ request('search') }}"
                       placeholder="Search product or document..."
                       class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
            </div>
            <div>
                <x-date-input name="from_date" :value="request('from_date')" />
            </div>
            <div>
                <x-date-input name="to_date" :value="request('to_date')" />
            </div>
            <div class="flex gap-2">
                <button type="submit" class="flex-1 px-4 py-2 bg-gray-100 dark:bg-gray-600 text-gray-700 dark:text-gray-300 rounded-lg hover:bg-gray-200 dark:hover:bg-gray-500 transition-colors">
                    <i class="fas fa-search mr-2"></i> Filter
                </button>
                <a href="{{ route('returns.index') }}" class="px-4 py-2 text-gray-500 hover:text-gray-700 dark:text-gray-300 flex items-center">
                    <i class="fas fa-times"></i>
                </a>
            </div>
        </form>
    </div>

    <!-- Table -->
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50 dark:bg-gray-700">
                    <tr class="text-left text-sm text-gray-500 dark:text-gray-400">
                        <th class="px-6 py-4 font-medium dark:text-white">Date</th>
                        <th class="px-6 py-4 font-medium dark:text-white">Type</th>
                        <th class="px-6 py-4 font-medium dark:text-white">Product</th>
                        <th class="px-6 py-4 font-medium dark:text-white text-right">Total Amount</th>
                        <th class="px-6 py-4 font-medium dark:text-white text-center">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    @forelse($returns as $return)
                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                        <td class="px-6 py-4 text-gray-600 dark:text-gray-400">
                            {{ display_date(\Carbon\Carbon::parse($return->date)) }}
                            <br><span class="text-xs text-gray-400">{{ nepali_date($return->date) }}</span>
                        </td>
                        <td class="px-6 py-4">
                            @if($return->type === 'sales_return')
                            <span class="px-2 py-1 text-xs font-medium rounded-full bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-400">
                                Sales Return
                            </span>
                            @else
                            <span class="px-2 py-1 text-xs font-medium rounded-full bg-orange-100 text-orange-700 dark:bg-orange-900/30 dark:text-orange-400">
                                Purchase Return
                            </span>
                            @endif
                        </td>
                        <td class="px-6 py-4">
                            <p class="font-medium text-gray-800 dark:text-white">{{ $return->product_name }}</p>
                            <p class="text-xs text-gray-400">{{ $return->original_document_number }}</p>
                        </td>
                        <td class="px-6 py-4 text-right font-semibold text-gray-800 dark:text-white">Rs. {{ number_format($return->total_amount, 2) }}</td>
                        <td class="px-6 py-4 text-center">
                            <a href="#" @click.prevent="openTab('{{ route('returns.show', $return) }}', 'Return Detail', 'fa-eye')"
                               class="inline-flex items-center px-3 py-1.5 text-xs font-medium text-primary-600 dark:text-primary-400 bg-primary-50 dark:bg-primary-900/20 rounded-lg hover:bg-primary-100 dark:hover:bg-primary-900/40 transition-colors">
                                <i class="fas fa-eye mr-1.5"></i> View
                            </a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="px-6 py-12 text-center text-gray-500 dark:text-gray-400">
                            <i class="fas fa-undo text-4xl mb-4 block"></i>
                            <p>No return entries found</p>
                            <p class="text-sm mt-1">Returns are logged automatically when credit notes or debit notes are created.</p>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($returns->hasPages())
        <div class="px-6 py-4 border-t border-gray-100 dark:border-gray-700">
            {{ $returns->links() }}
        </div>
        @endif
    </div>
</div>
@endsection
