@extends('layouts.app')

@section('content')
<div class="space-y-6">
    {{-- Header --}}
    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Fixed Assets</h1>
        <div class="flex items-center space-x-3">
            <form method="POST" action="{{ route('fixed-assets.run-depreciation') }}" class="inline"
                  onsubmit="return confirm('Are you sure you want to run depreciation for all active assets?')">
                @csrf
                <button type="submit"
                        class="px-4 py-2 bg-yellow-500 text-white rounded-lg hover:bg-yellow-600 transition-colors">
                    <i class="fa fa-calculator mr-2"></i>Run Depreciation
                </button>
            </form>
            <a href="#" @click.prevent="openTab('{{ route('fixed-assets.create') }}', 'Add Asset', 'fa-plus')"
               class="px-4 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors">
                <i class="fa fa-plus mr-2"></i>Add Asset
            </a>
        </div>
    </div>

    {{-- Stats --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700 p-6">
            <div class="flex items-center space-x-4">
                <div class="p-3 bg-blue-100 dark:bg-blue-800 rounded-lg">
                    <i class="fa fa-building text-blue-600 dark:text-blue-300 text-xl"></i>
                </div>
                <div>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Total Cost</p>
                    <p class="text-2xl font-bold text-gray-900 dark:text-white">Rs. {{ number_format($totalCost, 2) }}</p>
                </div>
            </div>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700 p-6">
            <div class="flex items-center space-x-4">
                <div class="p-3 bg-red-100 dark:bg-red-800 rounded-lg">
                    <i class="fa fa-chart-line text-red-600 dark:text-red-300 text-xl"></i>
                </div>
                <div>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Total Depreciation</p>
                    <p class="text-2xl font-bold text-gray-900 dark:text-white">Rs. {{ number_format($totalDepreciation, 2) }}</p>
                </div>
            </div>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700 p-6">
            <div class="flex items-center space-x-4">
                <div class="p-3 bg-green-100 dark:bg-green-800 rounded-lg">
                    <i class="fa fa-balance-scale text-green-600 dark:text-green-300 text-xl"></i>
                </div>
                <div>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Net Book Value</p>
                    <p class="text-2xl font-bold text-gray-900 dark:text-white">Rs. {{ number_format($netBookValue, 2) }}</p>
                </div>
            </div>
        </div>
    </div>

    {{-- Filters --}}
    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700 p-4">
        <form method="GET" action="{{ route('fixed-assets.index') }}" class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <div>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Search assets..."
                       class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
            </div>
            <div>
                <select name="category"
                        class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                    <option value="">All Categories</option>
                    @foreach($categories ?? [] as $key => $label)
                        <option value="{{ $key }}" {{ request('category') === $key ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <select name="status"
                        class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                    <option value="">All Status</option>
                    <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
                    <option value="disposed" {{ request('status') === 'disposed' ? 'selected' : '' }}>Disposed</option>
                    <option value="fully_depreciated" {{ request('status') === 'fully_depreciated' ? 'selected' : '' }}>Fully Depreciated</option>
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
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Asset Code</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Name</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Category</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Purchase Cost</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Accum. Depreciation</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Current Value</th>
                        <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Status</th>
                        <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    @forelse($fixedAssets as $asset)
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-700">
                            <td class="px-6 py-4 font-mono text-gray-700 dark:text-gray-300">{{ $asset->asset_code }}</td>
                            <td class="px-6 py-4 text-gray-900 dark:text-white font-medium">{{ $asset->name }}</td>
                            <td class="px-6 py-4 text-gray-700 dark:text-gray-300">{{ $asset->category_label ?? ucfirst(str_replace('_', ' ', $asset->category)) }}</td>
                            <td class="px-6 py-4 text-right text-gray-700 dark:text-gray-300">Rs. {{ number_format($asset->purchase_cost, 2) }}</td>
                            <td class="px-6 py-4 text-right text-gray-700 dark:text-gray-300">Rs. {{ number_format($asset->accumulated_depreciation, 2) }}</td>
                            <td class="px-6 py-4 text-right font-medium text-gray-900 dark:text-white">Rs. {{ number_format($asset->current_value, 2) }}</td>
                            <td class="px-6 py-4 text-center">
                                <span class="px-2 py-1 text-xs font-medium rounded-full
                                    {{ $asset->status === 'active' ? 'bg-green-100 text-green-700 dark:bg-green-800 dark:text-green-300' : '' }}
                                    {{ $asset->status === 'disposed' ? 'bg-red-100 text-red-700 dark:bg-red-800 dark:text-red-300' : '' }}
                                    {{ $asset->status === 'fully_depreciated' ? 'bg-gray-100 text-gray-700 dark:bg-gray-600 dark:text-gray-300' : '' }}">
                                    {{ ucfirst(str_replace('_', ' ', $asset->status)) }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-center space-x-2">
                                <a href="#" @click.prevent="openTab('{{ route('fixed-assets.show', $asset) }}', '{{ $asset->name }}', 'fa-building')"
                                   class="text-primary-500 hover:text-primary-700">
                                    <i class="fa fa-eye"></i>
                                </a>
                                <a href="#" @click.prevent="openTab('{{ route('fixed-assets.edit', $asset) }}', 'Edit {{ $asset->name }}', 'fa-edit')"
                                   class="text-yellow-500 hover:text-yellow-700">
                                    <i class="fa fa-edit"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-6 py-12 text-center text-gray-500 dark:text-gray-400">
                                <i class="fa fa-building text-3xl mb-3 block"></i>
                                No fixed assets found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($fixedAssets->hasPages())
            <div class="p-4 border-t border-gray-100 dark:border-gray-700">
                {{ $fixedAssets->withQueryString()->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
