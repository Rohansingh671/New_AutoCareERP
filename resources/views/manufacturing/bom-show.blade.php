@extends('layouts.app')

@section('title', 'BOM: ' . $bom->name)

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-white">{{ $bom->name }}</h1>
            <p class="text-gray-500 dark:text-gray-400">Bill of Material Details</p>
        </div>
        <div class="flex items-center gap-3">
            <a href="{{ route('manufacturing.bom.edit', $bom->id) }}" class="inline-flex items-center px-4 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors">
                <i class="fas fa-edit mr-2"></i> Edit
            </a>
            <a href="{{ route('manufacturing.bom.index') }}" class="inline-flex items-center px-4 py-2 bg-gray-200 dark:bg-gray-600 text-gray-700 dark:text-gray-200 rounded-lg hover:bg-gray-300 dark:hover:bg-gray-500 transition-colors">
                <i class="fas fa-arrow-left mr-2"></i> Back
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- BOM Info -->
        <div class="lg:col-span-1">
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6 space-y-4">
                <h2 class="text-lg font-semibold text-gray-800 dark:text-white mb-2">
                    <i class="fas fa-info-circle mr-2 text-primary-500"></i> BOM Info
                </h2>

                <div>
                    <p class="text-xs text-gray-500 dark:text-gray-400 uppercase">Finished Product</p>
                    <p class="text-sm font-medium text-gray-800 dark:text-white mt-1">
                        <i class="fas fa-box mr-1 text-primary-500"></i>
                        {{ $bom->product->name ?? '—' }}
                        @if($bom->product && $bom->product->sku)
                        <span class="text-gray-400 dark:text-gray-500 ml-1">({{ $bom->product->sku }})</span>
                        @endif
                    </p>
                </div>

                @if($bom->description)
                <div>
                    <p class="text-xs text-gray-500 dark:text-gray-400 uppercase">Description</p>
                    <p class="text-sm text-gray-600 dark:text-gray-300 mt-1">{{ $bom->description }}</p>
                </div>
                @endif

                <div>
                    <p class="text-xs text-gray-500 dark:text-gray-400 uppercase">Status</p>
                    <p class="mt-1">
                        @if($bom->is_active)
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400">
                            <i class="fas fa-check-circle mr-1"></i> Active
                        </span>
                        @else
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 dark:bg-gray-600 text-gray-600 dark:text-gray-300">
                            <i class="fas fa-pause-circle mr-1"></i> Inactive
                        </span>
                        @endif
                    </p>
                </div>

                <div>
                    <p class="text-xs text-gray-500 dark:text-gray-400 uppercase">Total Components</p>
                    <p class="text-sm font-medium text-gray-800 dark:text-white mt-1">{{ $bom->items->count() }} items</p>
                </div>

                <div>
                    <p class="text-xs text-gray-500 dark:text-gray-400 uppercase">Created</p>
                    <p class="text-sm text-gray-600 dark:text-gray-300 mt-1">{{ display_date($bom->created_at) }}</p>
                </div>
            </div>
        </div>

        <!-- Raw Materials Table -->
        <div class="lg:col-span-2">
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700">
                <div class="px-6 py-4 border-b border-gray-100 dark:border-gray-700">
                    <h2 class="text-lg font-semibold text-gray-800 dark:text-white">
                        <i class="fas fa-cubes mr-2 text-primary-500"></i> Raw Materials / Components
                    </h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-gray-50 dark:bg-gray-700">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">#</th>
                                <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">Material</th>
                                <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">SKU</th>
                                <th class="px-6 py-3 text-right text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">Quantity</th>
                                <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">Unit</th>
                                <th class="px-6 py-3 text-right text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">Wastage %</th>
                                <th class="px-6 py-3 text-right text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">Effective Qty</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                            @forelse($bom->items as $index => $item)
                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                                <td class="px-6 py-3 text-gray-500 dark:text-gray-400">{{ $index + 1 }}</td>
                                <td class="px-6 py-3">
                                    <span class="font-medium text-gray-800 dark:text-white">{{ $item->rawMaterial->name ?? 'Unknown' }}</span>
                                </td>
                                <td class="px-6 py-3 text-gray-500 dark:text-gray-400">
                                    {{ $item->rawMaterial->sku ?? '—' }}
                                </td>
                                <td class="px-6 py-3 text-right text-gray-800 dark:text-white font-medium">
                                    {{ number_format($item->quantity, 2) }}
                                </td>
                                <td class="px-6 py-3 text-gray-600 dark:text-gray-300">
                                    {{ $item->unit }}
                                </td>
                                <td class="px-6 py-3 text-right">
                                    @if($item->wastage_percent > 0)
                                    <span class="text-yellow-600 dark:text-yellow-400">{{ number_format($item->wastage_percent, 1) }}%</span>
                                    @else
                                    <span class="text-gray-400">0%</span>
                                    @endif
                                </td>
                                <td class="px-6 py-3 text-right font-medium text-gray-800 dark:text-white">
                                    {{ number_format($item->quantity * (1 + ($item->wastage_percent ?? 0) / 100), 2) }}
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="7" class="px-6 py-8 text-center text-gray-400">
                                    No raw materials defined for this BOM.
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
