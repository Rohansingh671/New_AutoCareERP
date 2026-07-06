@extends('layouts.app')

@section('title', 'Category Stock Adjustments')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-white">Category Stock Adjustments</h1>
            <p class="text-gray-500 dark:text-gray-400">Manage adjustments within subcategories</p>
        </div>
        <div class="flex items-center gap-3">
            <a href="{{ route('category-stock-adjustments.create', ['type' => 'increase']) }}" class="inline-flex items-center px-4 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors">
                <i class="fas fa-plus mr-2"></i> Category Adjustment
            </a>
            <a href="{{ route('category-stock-adjustments.create', ['type' => 'stock_take']) }}" class="inline-flex items-center px-4 py-2 bg-indigo-500 text-white rounded-lg hover:bg-indigo-600 transition-colors">
                <i class="fas fa-clipboard-check mr-2"></i> Category Stock Take
            </a>
        </div>
    </div>

    @if(session('success'))
    <div class="bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-800 text-green-700 dark:text-green-400 px-4 py-3 rounded-lg">
        {{ session('success') }}
    </div>
    @endif

    <!-- Filter Bar -->
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-4">
        <form method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
            <select name="type" class="px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500">
                <option value="">All Types</option>
                <option value="increase" {{ request('type') == 'increase' ? 'selected' : '' }}>Increase</option>
                <option value="decrease" {{ request('type') == 'decrease' ? 'selected' : '' }}>Decrease</option>
                <option value="write_off" {{ request('type') == 'write_off' ? 'selected' : '' }}>Write Off</option>
                <option value="stock_take" {{ request('type') == 'stock_take' ? 'selected' : '' }}>Stock Take</option>
            </select>
            <select name="category_id" class="px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500">
                <option value="">Subgroup</option>
                @foreach($categories as $category)
                <option value="{{ $category->id }}" {{ request('category_id') == $category->id ? 'selected' : '' }}>{{ $category->name }}</option>
                @endforeach
            </select>
                 <x-date-input name="date_from" :value="request('date_from')" placeholder="From Date" />
                 <x-date-input name="date_to" :value="request('date_to')" placeholder="To Date" />
            <div class="flex gap-2">
                <button type="submit" class="flex-1 px-4 py-2 bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300 rounded-lg hover:bg-gray-200 dark:hover:bg-gray-600">
                    <i class="fas fa-filter mr-1"></i> Filter
                </button>
                <a href="{{ route('category-stock-adjustments.index') }}" class="px-4 py-2 text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200 rounded-lg">
                    <i class="fas fa-times"></i>
                </a>
            </div>
        </form>
    </div>

    <!-- Adjustments Table -->
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50 dark:bg-gray-700">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">Adj #</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">Date</th>
                        <th class="px-6 py-3 text-center text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">Type</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">Subgroup</th>
                        <th class="px-6 py-3 text-center text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">Items</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">Created By</th>
                        <th class="px-6 py-3 text-right text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    @forelse($adjustments as $adjustment)
                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                        <td class="px-6 py-4">
                            <a href="{{ route('category-stock-adjustments.show', $adjustment) }}" class="font-medium text-primary-500 hover:underline">{{ $adjustment->adjustment_number }}</a>
                        </td>
                        <td class="px-6 py-4 text-gray-600 dark:text-gray-400">
                            {{ display_date($adjustment->adjustment_date) }}
                        </td>
                        <td class="px-6 py-4 text-center">
                            @php
                                $typeClasses = [
                                    'increase' => 'bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400',
                                    'decrease' => 'bg-orange-100 dark:bg-orange-900/30 text-orange-700 dark:text-orange-400',
                                    'write_off' => 'bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-400',
                                    'stock_take' => 'bg-blue-100 dark:bg-blue-900/30 text-blue-700 dark:text-blue-400',
                                ];
                                $typeLabels = [
                                    'increase' => 'Increase',
                                    'decrease' => 'Decrease',
                                    'write_off' => 'Write Off',
                                    'stock_take' => 'Stock Take',
                                ];
                            @endphp
                            <span class="px-2 py-1 text-xs font-medium rounded-full {{ $typeClasses[$adjustment->type] ?? 'bg-gray-100 text-gray-700' }}">
                                {{ $typeLabels[$adjustment->type] ?? ucfirst($adjustment->type) }}
                            </span>
                        </td>
                        <td class="px-6 py-4 text-gray-600 dark:text-gray-400">
                            {{ $adjustment->category->name ?? '-' }}
                        </td>
                        <td class="px-6 py-4 text-center text-gray-600 dark:text-gray-400">
                            {{ $adjustment->items->count() }}
                        </td>
                        <td class="px-6 py-4 text-gray-600 dark:text-gray-400">
                            {{ $adjustment->creator->name ?? '-' }}
                        </td>
                        <td class="px-6 py-4 text-right">
                            <a href="{{ route('category-stock-adjustments.show', $adjustment) }}" class="p-2 text-blue-600 hover:bg-blue-50 dark:hover:bg-blue-900/20 rounded-lg" title="View">
                                <i class="fas fa-eye"></i>
                            </a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="px-6 py-12 text-center text-gray-500 dark:text-gray-400">
                            <i class="fas fa-sliders-h text-4xl mb-3 text-gray-300 dark:text-gray-600"></i>
                            <p>No category stock adjustments found.</p>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{ $adjustments->links() }}
</div>
@endsection
