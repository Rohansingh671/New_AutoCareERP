@extends('layouts.app')

@section('title', 'Warranty Claims')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-white">Warranty</h1>
            <p class="text-gray-500 dark:text-gray-400">Track warranty claims and active warranties</p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('warranty.active') }}" class="inline-flex items-center px-4 py-2 bg-green-100 dark:bg-green-700 text-green-700 dark:text-green-300 rounded-lg hover:bg-green-200 dark:hover:bg-green-600 transition-colors">
                <i class="fas fa-shield-alt mr-2"></i> Active Warranties
            </a>
        </div>
    </div>

    <!-- Stats -->
    <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-4">
        <div class="bg-white dark:bg-gray-800 rounded-xl p-4 shadow-sm border border-gray-100 dark:border-gray-700">
            <div class="text-center">
                <div class="w-10 h-10 bg-blue-100 dark:bg-blue-900/30 rounded-lg flex items-center justify-center mx-auto mb-2">
                    <i class="fas fa-clipboard-list text-blue-600"></i>
                </div>
                <p class="text-xs text-gray-500 dark:text-gray-400">Total Claims</p>
                <p class="text-xl font-bold text-gray-800 dark:text-white">{{ $totalClaims }}</p>
            </div>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl p-4 shadow-sm border border-gray-100 dark:border-gray-700">
            <div class="text-center">
                <div class="w-10 h-10 bg-yellow-100 dark:bg-yellow-900/30 rounded-lg flex items-center justify-center mx-auto mb-2">
                    <i class="fas fa-clock text-yellow-600"></i>
                </div>
                <p class="text-xs text-gray-500 dark:text-gray-400">Pending</p>
                <p class="text-xl font-bold text-yellow-600">{{ $pendingClaims }}</p>
            </div>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl p-4 shadow-sm border border-gray-100 dark:border-gray-700">
            <div class="text-center">
                <div class="w-10 h-10 bg-indigo-100 dark:bg-indigo-900/30 rounded-lg flex items-center justify-center mx-auto mb-2">
                    <i class="fas fa-spinner text-indigo-600"></i>
                </div>
                <p class="text-xs text-gray-500 dark:text-gray-400">In Progress</p>
                <p class="text-xl font-bold text-indigo-600">{{ $inProgressClaims }}</p>
            </div>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl p-4 shadow-sm border border-gray-100 dark:border-gray-700">
            <div class="text-center">
                <div class="w-10 h-10 bg-green-100 dark:bg-green-900/30 rounded-lg flex items-center justify-center mx-auto mb-2">
                    <i class="fas fa-check-circle text-green-600"></i>
                </div>
                <p class="text-xs text-gray-500 dark:text-gray-400">Resolved</p>
                <p class="text-xl font-bold text-green-600">{{ $resolvedClaims }}</p>
            </div>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl p-4 shadow-sm border border-gray-100 dark:border-gray-700">
            <div class="text-center">
                <div class="w-10 h-10 bg-emerald-100 dark:bg-emerald-900/30 rounded-lg flex items-center justify-center mx-auto mb-2">
                    <i class="fas fa-shield-alt text-emerald-600"></i>
                </div>
                <p class="text-xs text-gray-500 dark:text-gray-400">Active Warranties</p>
                <p class="text-xl font-bold text-emerald-600">{{ $activeWarranties }}</p>
            </div>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl p-4 shadow-sm border border-gray-100 dark:border-gray-700">
            <div class="text-center">
                <div class="w-10 h-10 bg-orange-100 dark:bg-orange-900/30 rounded-lg flex items-center justify-center mx-auto mb-2">
                    <i class="fas fa-exclamation-triangle text-orange-600"></i>
                </div>
                <p class="text-xs text-gray-500 dark:text-gray-400">Expiring Soon</p>
                <p class="text-xl font-bold text-orange-600">{{ $expiringWarranties }}</p>
            </div>
        </div>
    </div>

    <!-- Filters -->
    <div class="bg-white dark:bg-gray-800 rounded-xl p-4 shadow-sm border border-gray-100 dark:border-gray-700">
        <form action="{{ route('warranty.index') }}" method="GET" class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Search by claim #, customer, serial..."
                    class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
            </div>
            <div>
                <select name="status" class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                    <option value="">All Status</option>
                    <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Pending</option>
                    <option value="in_progress" {{ request('status') === 'in_progress' ? 'selected' : '' }}>In Progress</option>
                    <option value="approved" {{ request('status') === 'approved' ? 'selected' : '' }}>Approved</option>
                    <option value="rejected" {{ request('status') === 'rejected' ? 'selected' : '' }}>Rejected</option>
                    <option value="completed" {{ request('status') === 'completed' ? 'selected' : '' }}>Completed</option>
                </select>
            </div>
            <div class="flex gap-2">
                <button type="submit" class="flex-1 px-4 py-2 bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300 rounded-lg hover:bg-gray-200 dark:hover:bg-gray-600 transition-colors">
                    <i class="fas fa-search mr-2"></i> Filter
                </button>
                <a href="{{ route('warranty.index') }}" class="px-4 py-2 text-gray-500 hover:text-gray-700 dark:text-gray-300">
                    <i class="fas fa-times"></i>
                </a>
            </div>
        </form>
    </div>

    <!-- Claims Table -->
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50 dark:bg-gray-700">
                    <tr class="text-left text-sm text-gray-500 dark:text-gray-400">
                        <th class="px-6 py-4 font-medium dark:text-white">Claim #</th>
                        <th class="px-6 py-4 font-medium dark:text-white">Customer</th>
                        <th class="px-6 py-4 font-medium dark:text-white">Product</th>
                        <th class="px-6 py-4 font-medium dark:text-white">Component</th>
                        <th class="px-6 py-4 font-medium dark:text-white">Serial #</th>
                        <th class="px-6 py-4 font-medium dark:text-white">Claim Date</th>
                        <th class="px-6 py-4 font-medium dark:text-white">Status</th>
                        <th class="px-6 py-4 font-medium dark:text-white">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    @forelse($claims as $claim)
                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                        <td class="px-6 py-4 font-medium text-gray-800 dark:text-white">{{ $claim->claim_number }}</td>
                        <td class="px-6 py-4">
                            <div>
                                <p class="font-medium text-gray-800 dark:text-white">{{ $claim->customer_name }}</p>
                                @if($claim->customer_phone)
                                <p class="text-sm text-gray-500 dark:text-gray-400">{{ $claim->customer_phone }}</p>
                                @endif
                            </div>
                        </td>
                        <td class="px-6 py-4 text-gray-800 dark:text-white">
                            {{ $claim->billItem->product_name ?? ($claim->product->name ?? 'N/A') }}
                        </td>
                        <td class="px-6 py-4">
                            <div class="flex flex-wrap gap-1">
                                @php $components = $claim->claimed_components ?? []; @endphp
                                @forelse($components as $component)
                                @php
                                $badgeColors = [
                                'battery' => 'bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-400',
                                'motor' => 'bg-purple-100 text-purple-800 dark:bg-purple-900/30 dark:text-purple-400',
                                'controller' => 'bg-indigo-100 text-indigo-800 dark:bg-indigo-900/30 dark:text-indigo-400',
                                'converter' => 'bg-cyan-100 text-cyan-800 dark:bg-cyan-900/30 dark:text-cyan-400',
                                ];
                                $color = $badgeColors[$component] ?? 'bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-400';
                                $labels = ['battery' => 'Battey', 'motor' => 'Motor', 'controller' => 'Controller', 'converter' => 'Converter'];
                                $shortLabel = $labels[$component] ?? ucfirst(substr($component, 0, 3));
                                @endphp
                                <span class="inline-block px-2 py-0.5 text-xs rounded-full {{ $color }}" title="{{ ucfirst($component) }}">
                                    {{ $shortLabel }}
                                </span>
                                @empty
                                <span class="text-xs text-gray-400">Full Product</span>
                                @endforelse
                            </div>
                        </td>
                        <td class="px-6 py-4 text-gray-600 dark:text-gray-400">
                            {{ $claim->component_number ?? '-' }}
                        </td>
                        <td class="px-6 py-4 text-gray-600 dark:text-gray-400">
                            {{ display_date(\Carbon\Carbon::parse($claim->claim_date), 'd M Y') }}
                        </td>
                        <td class="px-6 py-4">
                            @php
                            $statusColors = [
                            'pending' => 'bg-yellow-100 dark:bg-yellow-900/30 text-yellow-700 dark:text-yellow-400',
                            'in_progress' => 'bg-indigo-100 dark:bg-indigo-900/30 text-indigo-700 dark:text-indigo-400',
                            'approved' => 'bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400',
                            'rejected' => 'bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-400',
                            'completed' => 'bg-blue-100 dark:bg-blue-900/30 text-blue-700 dark:text-blue-400',
                            ];
                            $statusLabels = [
                            'pending' => 'Pending',
                            'in_progress' => 'In Progress',
                            'approved' => 'Approved',
                            'rejected' => 'Rejected',
                            'completed' => 'Completed',
                            ];
                            @endphp
                            <span class="px-3 py-1 text-sm font-medium rounded-full {{ $statusColors[$claim->status] ?? $statusColors['pending'] }}">
                                {{ $statusLabels[$claim->status] ?? ucfirst($claim->status) }}
                            </span>
                        </td>
                        <td class="px-6 py-4">
                            <div class="flex items-center space-x-2">
                                <a href="{{ route('warranty.show', $claim) }}" class="p-2 text-gray-500 hover:text-primary-500 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg" title="View">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <form action="{{ route('warranty.destroy', $claim) }}" method="POST" class="inline"
                                    onsubmit="return confirm('Delete this warranty claim?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="p-2 text-gray-500 hover:text-red-500 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg" title="Delete">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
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
                                <p class="text-gray-500 dark:text-gray-400 mb-4">No warranty claims found</p>
                                <a href="{{ route('warranty.create') }}" class="text-primary-500 hover:underline">File a warranty claim</a>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($claims->hasPages())
        <div class="px-6 py-4 border-t border-gray-100 dark:border-gray-700">
            {{ $claims->links() }}
        </div>
        @endif
    </div>

    <!-- Default Warranty Terms & Conditions Settings -->
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden" x-data="{ showSettings: false }">
        <button @click="showSettings = !showSettings" class="w-full flex items-center justify-between px-6 py-4 hover:bg-gray-50 dark:hover:bg-gray-700/50 transition-colors">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 bg-gray-100 dark:bg-gray-700 rounded-lg flex items-center justify-center">
                    <i class="fas fa-cog text-gray-500 dark:text-gray-400"></i>
                </div>
                <div class="text-left">
                    <h3 class="font-semibold text-gray-800 dark:text-white">Default Warranty Terms & Conditions</h3>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Set default terms that auto-fill when creating products with warranty</p>
                </div>
            </div>
            <i class="fas fa-chevron-down text-gray-400 transition-transform" :class="{ 'rotate-180': showSettings }"></i>
        </button>
        <div x-show="showSettings" x-collapse class="border-t border-gray-100 dark:border-gray-700">
            <form action="{{ route('warranty.update-terms') }}" method="POST" class="p-6 space-y-4">
                @csrf
                @method('PUT')
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Default Warranty Terms & Conditions</label>
                    <textarea name="default_warranty_terms" rows="6"
                        class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                        placeholder="Enter your standard warranty terms and conditions. These will be pre-filled when adding warranty to products.">{{ auth()->user()->company->settings['default_warranty_terms'] ?? '' }}</textarea>
                    <p class="mt-1 text-xs text-gray-400 dark:text-gray-500">These terms will be used as the default when setting up warranty on products.</p>
                </div>
                <div class="flex justify-end">
                    <button type="submit" class="px-6 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors">
                        <i class="fas fa-save mr-2"></i> Save Terms
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection