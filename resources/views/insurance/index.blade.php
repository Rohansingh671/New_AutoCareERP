@extends('layouts.app')

@section('title', 'Insurance Claims')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-white">Insurance Claims</h1>
            <p class="text-gray-500 dark:text-gray-400">Manage vehicle insurance claims</p>
        </div>
        <div class="flex gap-2">
            <button type="button" @click.prevent="openTab('{{ route('insurance.active') }}', 'Active Insurance Policies', 'fa-shield-alt')" class="inline-flex items-center px-4 py-2 bg-green-100 dark:bg-green-700 text-green-700 dark:text-green-300 rounded-lg hover:bg-green-200 dark:hover:bg-green-600 transition-colors">
                <i class="fas fa-shield-alt mr-2"></i> Active Policies
            </button>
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
                <div class="w-10 h-10 bg-green-100 dark:bg-green-900/30 rounded-lg flex items-center justify-center mx-auto mb-2">
                    <i class="fas fa-check-circle text-green-600"></i>
                </div>
                <p class="text-xs text-gray-500 dark:text-gray-400">Approved</p>
                <p class="text-xl font-bold text-green-600">{{ $approvedClaims }}</p>
            </div>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl p-4 shadow-sm border border-gray-100 dark:border-gray-700">
            <div class="text-center">
                <div class="w-10 h-10 bg-red-100 dark:bg-red-900/30 rounded-lg flex items-center justify-center mx-auto mb-2">
                    <i class="fas fa-times-circle text-red-600"></i>
                </div>
                <p class="text-xs text-gray-500 dark:text-gray-400">Rejected</p>
                <p class="text-xl font-bold text-red-600">{{ $rejectedClaims }}</p>
            </div>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl p-4 shadow-sm border border-gray-100 dark:border-gray-700">
            <div class="text-center">
                <div class="w-10 h-10 bg-emerald-100 dark:bg-emerald-900/30 rounded-lg flex items-center justify-center mx-auto mb-2">
                    <i class="fas fa-shield-alt text-emerald-600"></i>
                </div>
                <p class="text-xs text-gray-500 dark:text-gray-400">Active Policies</p>
                <p class="text-xl font-bold text-emerald-600">{{ $activePolicies }}</p>
            </div>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl p-4 shadow-sm border border-gray-100 dark:border-gray-700">
            <div class="text-center">
                <div class="w-10 h-10 bg-orange-100 dark:bg-orange-900/30 rounded-lg flex items-center justify-center mx-auto mb-2">
                    <i class="fas fa-exclamation-triangle text-orange-600"></i>
                </div>
                <p class="text-xs text-gray-500 dark:text-gray-400">Expiring Soon</p>
                <p class="text-xl font-bold text-orange-600">{{ $expiringPolicies }}</p>
                <p class="text-xs text-gray-400">(within {{ $expiryThreshold ?? 30 }} days)</p>
            </div>
        </div>
    </div>

    <!-- Filters -->
    <div class="bg-white dark:bg-gray-800 rounded-xl p-4 shadow-sm border border-gray-100 dark:border-gray-700">
        <form action="{{ route('insurance.index') }}" method="GET" class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Search by claim #, customer, workshop..."
                    class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
            </div>
            <div>
                <select name="status" class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                    <option value="">All Status</option>
                    <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Pending</option>
                    <option value="approved" {{ request('status') === 'approved' ? 'selected' : '' }}>Approved</option>
                    <option value="rejected" {{ request('status') === 'rejected' ? 'selected' : '' }}>Rejected</option>
                </select>
            </div>
            <div class="flex gap-2">
                <button type="submit" class="flex-1 px-4 py-2 bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300 rounded-lg hover:bg-gray-200 dark:hover:bg-gray-600 transition-colors">
                    <i class="fas fa-search mr-2"></i> Filter
                </button>
                <a href="{{ route('insurance.index') }}" class="px-4 py-2 text-gray-500 hover:text-gray-700 dark:text-gray-300">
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
                        <th class="px-6 py-4 font-medium dark:text-white">Workshop</th>
                        <th class="px-6 py-4 font-medium dark:text-white">Accident Date</th>
                        <th class="px-6 py-4 font-medium dark:text-white">Est. Amount</th>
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
                                <p class="font-medium text-gray-800 dark:text-white">{{ $claim->customer_name ?? 'N/A' }}</p>
                                @if($claim->customer_phone)
                                <p class="text-sm text-gray-500 dark:text-gray-400">{{ $claim->customer_phone }}</p>
                                @endif
                            </div>
                        </td>
                        <td class="px-6 py-4 text-gray-800 dark:text-white">{{ $claim->product_name ?? 'N/A' }}</td>
                        <td class="px-6 py-4 text-gray-600 dark:text-gray-400">{{ $claim->workshop_name }}</td>
                        <td class="px-6 py-4 text-gray-600 dark:text-gray-400">{{ display_date($claim->accident_date, 'd M Y') }}</td>
                        <td class="px-6 py-4 text-gray-800 dark:text-white">Rs {{ number_format($claim->estimated_amount, 2) }}</td>
                        <td class="px-6 py-4">
                            @php
                            $statusColors = [
                            'pending' => 'bg-yellow-100 dark:bg-yellow-900/30 text-yellow-700 dark:text-yellow-400',
                            'approved' => 'bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400',
                            'rejected' => 'bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-400',
                            ];
                            $statusLabels = [
                            'pending' => 'Pending',
                            'approved' => 'Approved',
                            'rejected' => 'Rejected',
                            ];
                            @endphp
                            <span class="px-3 py-1 text-sm font-medium rounded-full {{ $statusColors[$claim->status] }}">
                                {{ $statusLabels[$claim->status] }}
                            </span>
                        </td>
                        <td class="px-6 py-4">
                            <div class="flex items-center space-x-2">
                                <a href="{{ route('insurance.show', $claim) }}" class="p-2 text-gray-500 hover:text-primary-500 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg" title="View">
                                    <i class="fas fa-eye"></i>
                                </a>

                                <a href="{{ route('insurance.edit', $claim) }}" class="p-2 text-gray-500 hover:text-primary-500 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg" title="Edit">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <form action="{{ route('insurance.destroy', $claim) }}" method="POST" class="inline"
                                    onsubmit="return confirm('Delete this insurance claim?')">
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
                        <td colspan="8" class="px-6 py-12 text-center">
                            <div class="flex flex-col items-center">
                                <div class="w-16 h-16 bg-gray-100 dark:bg-gray-700 rounded-full flex items-center justify-center mb-4">
                                    <i class="fas fa-shield-alt text-gray-400 dark:text-gray-500 text-2xl"></i>
                                </div>
                                <p class="text-gray-500 dark:text-gray-400">No insurance claims found</p>
                                <p class="text-sm text-gray-400 dark:text-gray-500 mt-1">Claims will appear here once filed</p>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
        </div>
        @if($claims->hasPages())
        <div class="px-6 py-4 border-t border-gray-100 dark:border-gray-700">
            {{ $claims->links() }}
        </div>
        @endif
    </div>
</div>
@endsection