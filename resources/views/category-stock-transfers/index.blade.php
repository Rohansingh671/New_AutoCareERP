@extends('layouts.app')

@section('title', 'Category Stock Transfers')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-white">Category Stock Transfers</h1>
            <p class="text-gray-500 dark:text-gray-400">Record transfers between subcategories under one major category</p>
        </div>
        <a href="{{ route('category-stock-transfers.create') }}" class="inline-flex items-center px-4 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors">
            <i class="fas fa-plus mr-2"></i> New Category Transfer
        </a>
    </div>

    @if(session('success'))
    <div class="bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-800 text-green-700 dark:text-green-400 px-4 py-3 rounded-lg">
        {{ session('success') }}
    </div>
    @endif

    <!-- Filter Bar -->
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-4">
        <form method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
            <select name="major_category_id" class="px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500">
                <option value="">Major Category</option>
                @foreach($majorCategories as $category)
                <option value="{{ $category->id }}" {{ request('major_category_id') == $category->id ? 'selected' : '' }}>{{ $category->name }}</option>
                @endforeach
            </select>
            <select name="from_category_id" class="px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500">
                <option value="">From Subgroup</option>
                @foreach($subCategories as $category)
                <option value="{{ $category->id }}" {{ request('from_category_id') == $category->id ? 'selected' : '' }}>{{ $category->name }}</option>
                @endforeach
            </select>
            <select name="to_category_id" class="px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500">
                <option value="">To Subgroup</option>
                @foreach($subCategories as $category)
                <option value="{{ $category->id }}" {{ request('to_category_id') == $category->id ? 'selected' : '' }}>{{ $category->name }}</option>
                @endforeach
            </select>
            <select name="from_location_id" class="px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500">
                <option value="">From Location</option>
                @foreach($locations as $location)
                <option value="{{ $location->id }}" {{ request('from_location_id') == $location->id ? 'selected' : '' }}>{{ $location->name }}</option>
                @endforeach
            </select>
            <select name="to_location_id" class="px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500">
                <option value="">To Location</option>
                @foreach($locations as $location)
                <option value="{{ $location->id }}" {{ request('to_location_id') == $location->id ? 'selected' : '' }}>{{ $location->name }}</option>
                @endforeach
            </select>
                 <x-date-input name="date_from" :value="request('date_from')" placeholder="From Date" />
                 <x-date-input name="date_to" :value="request('date_to')" placeholder="To Date" />
            <div class="flex gap-2">
                <button type="submit" class="flex-1 px-4 py-2 bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300 rounded-lg hover:bg-gray-200 dark:hover:bg-gray-600">
                    <i class="fas fa-filter mr-1"></i> Filter
                </button>
                <a href="{{ route('category-stock-transfers.index') }}" class="px-4 py-2 text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200 rounded-lg">
                    <i class="fas fa-times"></i>
                </a>
            </div>
        </form>
    </div>

    <!-- Transfers Table -->
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50 dark:bg-gray-700">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">Transfer #</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">Date</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">Major</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">From</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">To</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">Locations</th>
                        <th class="px-6 py-3 text-center text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">Items</th>
                        <th class="px-6 py-3 text-right text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    @forelse($transfers as $transfer)
                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                        <td class="px-6 py-4">
                            <a href="{{ route('category-stock-transfers.show', $transfer) }}" class="font-medium text-primary-500 hover:underline">{{ $transfer->transfer_number }}</a>
                        </td>
                        <td class="px-6 py-4 text-gray-600 dark:text-gray-400">
                            {{ display_date($transfer->transfer_date) }}
                        </td>
                        <td class="px-6 py-4 text-gray-800 dark:text-white">
                            {{ $transfer->majorCategory->name ?? '-' }}
                        </td>
                        <td class="px-6 py-4 text-gray-800 dark:text-white">
                            {{ $transfer->fromCategory->name ?? '-' }}
                        </td>
                        <td class="px-6 py-4 text-gray-800 dark:text-white">
                            {{ $transfer->toCategory->name ?? '-' }}
                        </td>
                        <td class="px-6 py-4 text-gray-600 dark:text-gray-400">
                            {{ $transfer->fromLocation->name ?? '-' }} <i class="fas fa-arrow-right text-gray-400 mx-1"></i> {{ $transfer->toLocation->name ?? '-' }}
                        </td>
                        <td class="px-6 py-4 text-center text-gray-600 dark:text-gray-400">
                            {{ $transfer->items->count() }}
                        </td>
                        <td class="px-6 py-4 text-right">
                            <a href="{{ route('category-stock-transfers.show', $transfer) }}" class="p-2 text-blue-600 hover:bg-blue-50 dark:hover:bg-blue-900/20 rounded-lg" title="View">
                                <i class="fas fa-eye"></i>
                            </a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="px-6 py-12 text-center text-gray-500 dark:text-gray-400">
                            <i class="fas fa-sitemap text-4xl mb-3 text-gray-300 dark:text-gray-600"></i>
                            <p>No category stock transfers found.</p>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{ $transfers->links() }}
</div>
@endsection
