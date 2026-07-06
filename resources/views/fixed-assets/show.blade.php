@extends('layouts.app')

@section('content')
<div class="space-y-6">
    {{-- Header --}}
    <div class="flex items-center justify-between">
        <div class="flex items-center space-x-4">
            <a href="#" @click.prevent="openTab('{{ route('fixed-assets.index') }}', 'Fixed Assets', 'fa-building')"
               class="text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-200">
                <i class="fa fa-arrow-left"></i>
            </a>
            <div>
                <h1 class="text-2xl font-bold text-gray-900 dark:text-white">{{ $fixedAsset->name }}</h1>
                <p class="text-sm text-gray-500 dark:text-gray-400 font-mono">{{ $fixedAsset->asset_code }}</p>
            </div>
            <span class="px-3 py-1 text-sm font-medium rounded-full
                {{ $fixedAsset->status === 'active' ? 'bg-green-100 text-green-700 dark:bg-green-800 dark:text-green-300' : '' }}
                {{ $fixedAsset->status === 'disposed' ? 'bg-red-100 text-red-700 dark:bg-red-800 dark:text-red-300' : '' }}
                {{ $fixedAsset->status === 'fully_depreciated' ? 'bg-gray-100 text-gray-700 dark:bg-gray-600 dark:text-gray-300' : '' }}">
                {{ ucfirst(str_replace('_', ' ', $fixedAsset->status)) }}
            </span>
        </div>
        <a href="#" @click.prevent="openTab('{{ route('fixed-assets.edit', $fixedAsset) }}', 'Edit {{ $fixedAsset->name }}', 'fa-edit')"
           class="px-4 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors">
            <i class="fa fa-edit mr-2"></i>Edit
        </a>
    </div>

    {{-- Info Card --}}
    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700 p-6">
        <h2 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Asset Details</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            <div>
                <p class="text-sm text-gray-500 dark:text-gray-400">Asset Name</p>
                <p class="text-gray-900 dark:text-white font-medium">{{ $fixedAsset->name }}</p>
            </div>
            <div>
                <p class="text-sm text-gray-500 dark:text-gray-400">Asset Code</p>
                <p class="text-gray-900 dark:text-white font-medium font-mono">{{ $fixedAsset->asset_code }}</p>
            </div>
            <div>
                <p class="text-sm text-gray-500 dark:text-gray-400">Category</p>
                <p class="text-gray-900 dark:text-white font-medium">{{ $fixedAsset->category_label ?? ucfirst(str_replace('_', ' ', $fixedAsset->category)) }}</p>
            </div>
            <div>
                <p class="text-sm text-gray-500 dark:text-gray-400">Purchase Date</p>
                <p class="text-gray-900 dark:text-white font-medium">{{ $fixedAsset->purchase_date }}</p>
            </div>
            <div>
                <p class="text-sm text-gray-500 dark:text-gray-400">Purchase Cost</p>
                <p class="text-gray-900 dark:text-white font-medium">Rs. {{ number_format($fixedAsset->purchase_cost, 2) }}</p>
            </div>
            <div>
                <p class="text-sm text-gray-500 dark:text-gray-400">Salvage Value</p>
                <p class="text-gray-900 dark:text-white font-medium">Rs. {{ number_format($fixedAsset->salvage_value, 2) }}</p>
            </div>
            <div>
                <p class="text-sm text-gray-500 dark:text-gray-400">Depreciation Rate</p>
                <p class="text-gray-900 dark:text-white font-medium">{{ $fixedAsset->depreciation_rate }}%</p>
            </div>
            <div>
                <p class="text-sm text-gray-500 dark:text-gray-400">Accumulated Depreciation</p>
                <p class="text-gray-900 dark:text-white font-medium">Rs. {{ number_format($fixedAsset->accumulated_depreciation, 2) }}</p>
            </div>
            <div>
                <p class="text-sm text-gray-500 dark:text-gray-400">Current Value</p>
                <p class="text-xl font-bold text-gray-900 dark:text-white">Rs. {{ number_format($fixedAsset->current_value, 2) }}</p>
            </div>
            @if($fixedAsset->description)
                <div class="md:col-span-2 lg:col-span-3">
                    <p class="text-sm text-gray-500 dark:text-gray-400">Description</p>
                    <p class="text-gray-900 dark:text-white">{{ $fixedAsset->description }}</p>
                </div>
            @endif
        </div>
    </div>

    {{-- Depreciation History --}}
    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700">
        <div class="p-6 border-b border-gray-100 dark:border-gray-700">
            <h2 class="text-lg font-semibold text-gray-900 dark:text-white">Depreciation History</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 dark:bg-gray-700">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Fiscal Year</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Opening Value</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Depreciation Amount</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Closing Value</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    @forelse($fixedAsset->depreciationEntries as $entry)
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-700">
                            <td class="px-6 py-4 text-gray-700 dark:text-gray-300">{{ $entry->fiscal_year }}</td>
                            <td class="px-6 py-4 text-right text-gray-700 dark:text-gray-300">Rs. {{ number_format($entry->opening_value, 2) }}</td>
                            <td class="px-6 py-4 text-right text-red-600 dark:text-red-400 font-medium">Rs. {{ number_format($entry->depreciation_amount, 2) }}</td>
                            <td class="px-6 py-4 text-right font-medium text-gray-900 dark:text-white">Rs. {{ number_format($entry->closing_value, 2) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-6 py-12 text-center text-gray-500 dark:text-gray-400">
                                <i class="fa fa-history text-3xl mb-3 block"></i>
                                No depreciation entries yet.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Dispose Asset --}}
    @if($fixedAsset->status === 'active')
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700 p-6">
            <h2 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Dispose Asset</h2>
            <form method="POST" action="{{ route('fixed-assets.dispose', $fixedAsset) }}"
                  onsubmit="return confirm('Are you sure you want to dispose this asset? This action cannot be undone.')">
                @csrf
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label for="disposal_date" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                            Disposal Date <span class="text-red-500">*</span>
                        </label>
                        <x-date-input name="disposal_date" :value="old('disposal_date', date('Y-m-d'))" required />
                        @error('disposal_date')
                            <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label for="disposal_amount" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                            Disposal Amount <span class="text-red-500">*</span>
                        </label>
                        <input type="number" name="disposal_amount" id="disposal_amount" step="0.01"
                               value="{{ old('disposal_amount') }}"
                               class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                               required>
                        @error('disposal_amount')
                            <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
                <div class="mt-6">
                    <button type="submit"
                            class="px-4 py-2 bg-red-500 text-white rounded-lg hover:bg-red-600 transition-colors">
                        <i class="fa fa-trash mr-2"></i>Dispose Asset
                    </button>
                </div>
            </form>
        </div>
    @endif
</div>
@endsection
