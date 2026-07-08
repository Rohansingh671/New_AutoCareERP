@extends('layouts.app')

@section('title', 'Active Insurance Policies')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-white">Active Insurance Policies</h1>
            <p class="text-gray-500 dark:text-gray-400">All products with active insurance coverage</p>
        </div>
        <a href="{{ route('insurance.index') }}" class="inline-flex items-center px-4 py-2 bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300 rounded-lg hover:bg-gray-200 dark:hover:bg-gray-600 transition-colors">
            <i class="fas fa-arrow-left mr-2"></i> Back to Claims
        </a>
    </div>

    <!-- Filters -->
    <div class="bg-white dark:bg-gray-800 rounded-xl p-4 shadow-sm border border-gray-100 dark:border-gray-700">
        <form action="{{ route('insurance.active') }}" method="GET" class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Search by policy #, company, product..."
                    class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
            </div>
            <div>
                <select name="insurance_status" class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                    <option value="">All Policies</option>
                    <option value="active" {{ request('insurance_status') === 'active' ? 'selected' : '' }}>Active</option>
                    <option value="expiring_soon" {{ request('insurance_status') === 'expiring_soon' ? 'selected' : '' }}>
                        Expiring Soon ({{ $expiryThreshold ?? 30 }} days)
                    </option>
                    <option value="claimed" {{ request('insurance_status') === 'claimed' ? 'selected' : '' }}>Claimed</option>
                    <option value="expired" {{ request('insurance_status') === 'expired' ? 'selected' : '' }}>Expired</option>
                </select>
            </div>
            <div class="flex gap-2">
                <button type="submit" class="flex-1 px-4 py-2 bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300 rounded-lg hover:bg-gray-200 dark:hover:bg-gray-600 transition-colors">
                    <i class="fas fa-search mr-2"></i> Filter
                </button>
                <a href="{{ route('insurance.active') }}" class="px-4 py-2 text-gray-500 hover:text-gray-700 dark:text-gray-300">
                    <i class="fas fa-times"></i>
                </a>
            </div>
        </form>
    </div>

    <!-- Policies Table -->
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50 dark:bg-gray-700">
                    <tr class="text-left text-sm text-gray-500 dark:text-gray-400">
                        <th class="px-6 py-4 font-medium dark:text-white">Product</th>
                        <th class="px-6 py-4 font-medium dark:text-white">Policy #</th>
                        <th class="px-6 py-4 font-medium dark:text-white">Insurance Company</th>
                        <th class="px-6 py-4 font-medium dark:text-white">Type</th>
                        <th class="px-6 py-4 font-medium dark:text-white">Start Date</th>
                        <th class="px-6 py-4 font-medium dark:text-white">Expiry Date</th>
                        <th class="px-6 py-4 font-medium dark:text-white">Status</th>
                        <th class="px-6 py-4 font-medium dark:text-white">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    @forelse($policies as $policy)
                    @php
                    $isActive = $policy->insurance_expiry_date && \Carbon\Carbon::parse($policy->insurance_expiry_date)->isFuture();
                    $daysRemaining = $isActive ? (int) round(\Carbon\Carbon::now()->diffInDays(\Carbon\Carbon::parse($policy->insurance_expiry_date), false)) : 0;
                    // Use the model's accessor for expiring soon (which respects company settings)
                    $isExpiringSoon = $policy->insurance_is_expiring_soon;

                    // Check if there's an existing claim for this insurance policy
                    $existingClaim = \App\Models\InsuranceClaim::where('bill_item_id', $policy->id)
                    ->whereIn('status', ['pending', 'in_progress', 'approved'])
                    ->first();
                    $isClaimed = $existingClaim !== null;
                    @endphp
                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                        <td class="px-6 py-4">
                            <p class="font-medium text-gray-800 dark:text-white">{{ $policy->product->name ?? 'N/A' }}</p>
                            @if($policy->product && $policy->product->sku)
                            <p class="text-sm text-gray-500 dark:text-gray-400">SKU: {{ $policy->product->sku }}</p>
                            @endif
                        </td>
                        <td class="px-6 py-4">
                            @if($policy->bill_id)
                            <a href="{{ route('bills.insurance.details', $policy->bill_id) }}"
                                class="text-blue-600 dark:text-blue-400 hover:text-blue-800 dark:hover:text-blue-300 hover:underline transition-colors font-mono"
                                title="View Insurance Details for this policy">
                                {{ $policy->policy_number ?? '-' }}
                            </a>
                            @else
                            <p class="text-gray-800 dark:text-white font-mono">{{ $policy->policy_number ?? '-' }}</p>
                            @endif
                        </td>
                        <td class="px-6 py-4 text-gray-800 dark:text-white">{{ $policy->insurance_company_name ?? '-' }}</td>
                        <td class="px-6 py-4">
                            @php
                            $typeLabels = [
                            'comprehensive' => 'Comprehensive',
                            'third_party' => 'Third Party',
                            'collision' => 'Collision',
                            'liability' => 'Liability',
                            ];
                            @endphp
                            <span class="px-2 py-1 text-xs font-medium rounded-full bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-400">
                                {{ $typeLabels[$policy->insurance_type] ?? ucfirst($policy->insurance_type) }}
                            </span>
                        </td>
                        <td class="px-6 py-4 text-gray-600 dark:text-gray-400">
                            {{ $policy->insurance_start_date ? display_date($policy->insurance_start_date, 'd M Y') : '-' }}
                        </td>
                        <td class="px-6 py-4 text-gray-600 dark:text-gray-400">
                            {{ $policy->insurance_expiry_date ? display_date($policy->insurance_expiry_date, 'd M Y') : '-' }}
                        </td>
                        <td class="px-6 py-4">
                            @if($isClaimed)
                            <span class="px-3 py-1 text-sm font-medium rounded-full bg-purple-100 dark:bg-purple-900/30 text-purple-700 dark:text-purple-400">
                                Claimed
                            </span>
                            @elseif($isExpiringSoon)
                            <span class="px-3 py-1 text-sm font-medium rounded-full bg-orange-100 dark:bg-orange-900/30 text-orange-700 dark:text-orange-400">
                                Expiring Soon
                            </span>
                            <p class="text-xs text-gray-500 mt-1">{{ $daysRemaining }} days left</p>
                            @elseif($isActive)
                            <span class="px-3 py-1 text-sm font-medium rounded-full bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400">
                                Active
                            </span>
                            <p class="text-xs text-gray-500 mt-1">{{ $daysRemaining }} days left</p>
                            @else
                            <span class="px-3 py-1 text-sm font-medium rounded-full bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-400">
                                Expired
                            </span>
                            @endif
                        </td>
                        <td class="px-6 py-4">
                            <div class="flex items-center space-x-2">
                                @if($isClaimed && $existingClaim)
                                <a href="{{ route('insurance.show', $existingClaim->id) }}"
                                    class="inline-flex items-center px-3 py-1.5 text-sm bg-purple-50 dark:bg-purple-900/30 text-purple-600 dark:text-purple-400 rounded-lg hover:bg-purple-100 dark:hover:bg-purple-900/50 transition-colors"
                                    title="View Claim">
                                    <i class="fas fa-eye mr-1.5"></i> Claim
                                </a>
                                @elseif($isActive && !$isClaimed)
                                <a href="{{ route('insurance.create', ['bill_item_id' => $policy->id]) }}"
                                    class="inline-flex items-center px-3 py-1.5 text-sm bg-primary-50 dark:bg-primary-900/30 text-primary-600 dark:text-primary-400 rounded-lg hover:bg-primary-100 dark:hover:bg-primary-900/50 transition-colors"
                                    title="File Claim">
                                    <i class="fas fa-plus-circle mr-1.5"></i> Claim
                                </a>
                                @endif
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
                                <p class="text-gray-500 dark:text-gray-400">No insurance policies found</p>
                                <p class="text-sm text-gray-400 dark:text-gray-500 mt-1">Insurance policies are created when products with insurance are added</p>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($policies->hasPages())
        <div class="px-6 py-4 border-t border-gray-100 dark:border-gray-700">
            {{ $policies->links() }}
        </div>
        @endif
    </div>
</div>
@endsection