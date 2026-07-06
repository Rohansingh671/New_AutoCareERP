@extends('layouts.app')

@section('title', 'Active Warranties')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-white">Active Warranties</h1>
            <p class="text-gray-500 dark:text-gray-400">Track warranty coverage by component</p>
        </div>
        <a href="{{ route('warranty.index') }}" class="inline-flex items-center px-4 py-2 bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300 rounded-lg hover:bg-gray-200 dark:hover:bg-gray-600 transition-colors">
            <i class="fas fa-arrow-left mr-2"></i> Back to Claims
        </a>
    </div>

    <!-- Component Stats -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="bg-white dark:bg-gray-800 rounded-xl p-4 shadow-sm border border-gray-100 dark:border-gray-700">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Active Components</p>
                    <p class="text-2xl font-bold text-green-600">{{ $stats['total_active'] ?? 0 }}</p>
                </div>
                <div class="w-10 h-10 bg-green-100 dark:bg-green-900/30 rounded-lg flex items-center justify-center">
                    <i class="fas fa-check-circle text-green-600"></i>
                </div>
            </div>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl p-4 shadow-sm border border-gray-100 dark:border-gray-700">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Expiring Soon</p>
                    <p class="text-2xl font-bold text-orange-600">{{ $stats['expiring_soon'] ?? 0 }}</p>
                </div>
                <div class="w-10 h-10 bg-orange-100 dark:bg-orange-900/30 rounded-lg flex items-center justify-center">
                    <i class="fas fa-clock text-orange-600"></i>
                </div>
            </div>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl p-4 shadow-sm border border-gray-100 dark:border-gray-700">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Expired</p>
                    <p class="text-2xl font-bold text-red-600">{{ $stats['expired'] ?? 0 }}</p>
                </div>
                <div class="w-10 h-10 bg-red-100 dark:bg-red-900/30 rounded-lg flex items-center justify-center">
                    <i class="fas fa-exclamation-circle text-red-600"></i>
                </div>
            </div>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl p-4 shadow-sm border border-gray-100 dark:border-gray-700">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Total Products</p>
                    <p class="text-2xl font-bold text-blue-600">{{ $warranties->total() }}</p>
                </div>
                <div class="w-10 h-10 bg-blue-100 dark:bg-blue-900/30 rounded-lg flex items-center justify-center">
                    <i class="fas fa-box text-blue-600"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters -->
    <div class="bg-white dark:bg-gray-800 rounded-xl p-4 shadow-sm border border-gray-100 dark:border-gray-700">
        <form action="{{ route('warranty.active') }}" method="GET" class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Search by product, serial #, customer..."
                    class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
            </div>
            <div>
                <select name="warranty_status" class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                    <option value="">All Warranties</option>
                    <option value="active" {{ request('warranty_status') === 'active' ? 'selected' : '' }}>Active</option>
                    <option value="expired" {{ request('warranty_status') === 'expired' ? 'selected' : '' }}>Expired</option>
                    <option value="expiring_soon" {{ request('warranty_status') === 'expiring_soon' ? 'selected' : '' }}>Expiring Soon (30 days)</option>
                </select>
            </div>
            <div class="flex gap-2">
                <button type="submit" class="flex-1 px-4 py-2 bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300 rounded-lg hover:bg-gray-200 dark:hover:bg-gray-600 transition-colors">
                    <i class="fas fa-search mr-2"></i> Filter
                </button>
                <a href="{{ route('warranty.active') }}" class="px-4 py-2 text-gray-500 hover:text-gray-700 dark:text-gray-300">
                    <i class="fas fa-times"></i>
                </a>
            </div>
        </form>
    </div>

    <!-- Warranties Table with Component Breakdown -->
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50 dark:bg-gray-700">
                    <tr class="text-left text-sm text-gray-500 dark:text-gray-400">
                        <th class="px-6 py-4 font-medium dark:text-white">Product / Customer</th>
                        <th class="px-6 py-4 font-medium dark:text-white">Battery</th>
                        <th class="px-6 py-4 font-medium dark:text-white">Motor</th>
                        <th class="px-6 py-4 font-medium dark:text-white">Controller</th>
                        <th class="px-6 py-4 font-medium dark:text-white">Converter</th>
                        <th class="px-6 py-4 font-medium dark:text-white">Type</th>
                        <th class="px-6 py-4 font-medium dark:text-white">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    @forelse($warranties as $item)
                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                        <td class="px-6 py-4">
                            <p class="font-medium text-gray-800 dark:text-white">{{ $item->product_name }}</p>
                            <p class="text-sm text-gray-500 dark:text-gray-400">Bill: {{ $item->bill->bill_number ?? 'N/A' }}</p>
                            <p class="text-sm text-gray-600 dark:text-gray-400 mt-1">{{ $item->bill->customer_name ?? '-' }} @if($item->bill && $item->bill->customer_phone) ({{ $item->bill->customer_phone }}) @endif</p>
                        </td>

                        <!-- Battery Warranty -->
                        <td class="px-6 py-4">
                            @if($item->battery_warranty_duration)
                            @php $batteryStatus = $item->getComponentWarrantyStatus('battery'); @endphp
                            <div class="space-y-1">
                                <span class="inline-block px-2 py-1 text-xs font-medium rounded-full 
                                        @if($batteryStatus['color'] === 'green') bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-400
                                        @elseif($batteryStatus['color'] === 'orange') bg-orange-100 text-orange-700 dark:bg-orange-900/30 dark:text-orange-400
                                        @else bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-400 @endif">
                                    {{ $batteryStatus['label'] }}
                                </span>
                                @if($batteryStatus['status'] !== 'expired')
                                <p class="text-xs text-gray-500">{{ $batteryStatus['days_remaining'] }} days left</p>
                                @endif
                                <p class="text-xs text-gray-400">Until {{ display_date($item->battery_warranty_end_date, 'd M Y') }}</p>
                            </div>
                            @else
                            <span class="text-sm text-gray-400">No warranty</span>
                            @endif
                        </td>

                        <!-- Motor Warranty -->
                        <td class="px-6 py-4">
                            @if($item->motor_warranty_duration)
                            @php $motorStatus = $item->getComponentWarrantyStatus('motor'); @endphp
                            <div class="space-y-1">
                                <span class="inline-block px-2 py-1 text-xs font-medium rounded-full 
                                        @if($motorStatus['color'] === 'green') bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-400
                                        @elseif($motorStatus['color'] === 'orange') bg-orange-100 text-orange-700 dark:bg-orange-900/30 dark:text-orange-400
                                        @else bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-400 @endif">
                                    {{ $motorStatus['label'] }}
                                </span>
                                @if($motorStatus['status'] !== 'expired')
                                <p class="text-xs text-gray-500">{{ $motorStatus['days_remaining'] }} days left</p>
                                @endif
                                <p class="text-xs text-gray-400">Until {{ display_date($item->motor_warranty_end_date, 'd M Y') }}</p>
                            </div>
                            @else
                            <span class="text-sm text-gray-400">No warranty</span>
                            @endif
                        </td>

                        <!-- Controller Warranty -->
                        <td class="px-6 py-4">
                            @if($item->controller_warranty_duration)
                            @php $controllerStatus = $item->getComponentWarrantyStatus('controller'); @endphp
                            <div class="space-y-1">
                                <span class="inline-block px-2 py-1 text-xs font-medium rounded-full 
                                        @if($controllerStatus['color'] === 'green') bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-400
                                        @elseif($controllerStatus['color'] === 'orange') bg-orange-100 text-orange-700 dark:bg-orange-900/30 dark:text-orange-400
                                        @else bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-400 @endif">
                                    {{ $controllerStatus['label'] }}
                                </span>
                                @if($controllerStatus['status'] !== 'expired')
                                <p class="text-xs text-gray-500">{{ $controllerStatus['days_remaining'] }} days left</p>
                                @endif
                                <p class="text-xs text-gray-400">Until {{ display_date($item->controller_warranty_end_date, 'd M Y') }}</p>
                            </div>
                            @else
                            <span class="text-sm text-gray-400">No warranty</span>
                            @endif
                        </td>

                        <!-- Converter Warranty -->
                        <td class="px-6 py-4">
                            @if($item->converter_warranty_duration)
                            @php $converterStatus = $item->getComponentWarrantyStatus('converter'); @endphp
                            <div class="space-y-1">
                                <span class="inline-block px-2 py-1 text-xs font-medium rounded-full 
                                        @if($converterStatus['color'] === 'green') bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-400
                                        @elseif($converterStatus['color'] === 'orange') bg-orange-100 text-orange-700 dark:bg-orange-900/30 dark:text-orange-400
                                        @else bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-400 @endif">
                                    {{ $converterStatus['label'] }}
                                </span>
                                @if($converterStatus['status'] !== 'expired')
                                <p class="text-xs text-gray-500">{{ $converterStatus['days_remaining'] }} days left</p>
                                @endif
                                <p class="text-xs text-gray-400">Until {{ display_date($item->converter_warranty_end_date, 'd M Y') }}</p>
                            </div>
                            @else
                            <span class="text-sm text-gray-400">No warranty</span>
                            @endif
                        </td>

                        <td class="px-6 py-4">
                            <span class="px-2 py-1 text-xs font-medium rounded-full bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-400">
                                {{ ucfirst($item->warranty_type ?? 'N/A') }}
                            </span>
                        </td>

                        <td class="px-6 py-4">
                            <div class="flex items-center space-x-2">
                                @if($item->bill)
                                <a href="{{ route('bills.show', $item->bill) }}"
                                    class="inline-flex items-center px-3 py-1.5 text-sm bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-400 rounded-lg hover:bg-gray-200 dark:hover:bg-gray-600 transition-colors"
                                    title="View Bill">
                                    <i class="fas fa-eye mr-1.5"></i> View
                                </a>
                                @endif
                                @if($item->hasActiveComponentWarranty())
                                <a href="{{ route('warranty.product-warranties', $item->id) }}"
                                    class="inline-flex items-center px-3 py-1.5 text-sm bg-primary-50 dark:bg-primary-900/30 text-primary-600 dark:text-primary-400 rounded-lg hover:bg-primary-100 dark:hover:bg-primary-900/50 transition-colors"
                                    title="View Warranties">
                                    <i class="fas fa-shield-alt mr-1.5"></i> View Warranties
                                </a>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="px-6 py-12 text-center">
                            <div class="flex flex-col items-center">
                                <div class="w-16 h-16 bg-gray-100 dark:bg-gray-700 rounded-full flex items-center justify-center mb-4">
                                    <i class="fas fa-shield-alt text-gray-400 dark:text-gray-500 text-2xl"></i>
                                </div>
                                <p class="text-gray-500 dark:text-gray-400">No warranties found</p>
                                <p class="text-sm text-gray-400 dark:text-gray-500 mt-1">Warranties are automatically created when products with warranty are billed</p>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($warranties->hasPages())
        <div class="px-6 py-4 border-t border-gray-100 dark:border-gray-700">
            {{ $warranties->links() }}
        </div>
        @endif
    </div>
</div>
@endsection