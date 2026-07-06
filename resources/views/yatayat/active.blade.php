@extends('layouts.app')

@section('title', 'Active Yatayat Registrations')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-white">Active Yatayat Registrations</h1>
            <p class="text-gray-500 dark:text-gray-400">All vehicles with active registration and permits</p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('yatayat.expiring') }}" class="inline-flex items-center px-4 py-2 bg-orange-100 dark:bg-orange-900/30 text-orange-700 dark:text-orange-400 rounded-lg hover:bg-orange-200 dark:hover:bg-orange-900/50 transition-colors">
                <i class="fas fa-exclamation-triangle mr-2"></i> Expiring Soon
            </a>
            <a href="{{ route('yatayat.index') }}" class="inline-flex items-center px-4 py-2 bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300 rounded-lg hover:bg-gray-200 dark:hover:bg-gray-600 transition-colors">
                <i class="fas fa-arrow-left mr-2"></i> Back to All
            </a>
        </div>
    </div>

    <!-- Info Banner -->
    <div class="bg-green-50 dark:bg-green-900/20 rounded-xl p-4 border border-green-100 dark:border-green-800">
        <div class="flex items-center space-x-3">
            <div class="w-10 h-10 bg-green-100 dark:bg-green-900/30 rounded-lg flex items-center justify-center flex-shrink-0">
                <i class="fas fa-check-circle text-green-600"></i>
            </div>
            <div>
                <p class="text-sm text-green-800 dark:text-green-300">
                    <span class="font-semibold">{{ $registrations->total() }}</span> active registration(s) found
                </p>
                <p class="text-xs text-green-600 dark:text-green-400 mt-1">
                    Active registrations include both permanent and temporary registrations that haven't expired
                </p>
            </div>
        </div>
    </div>

    <!-- Filters -->
    <div class="bg-white dark:bg-gray-800 rounded-xl p-4 shadow-sm border border-gray-100 dark:border-gray-700">
        <form action="{{ route('yatayat.active') }}" method="GET" class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Search by registration #, vehicle..."
                       class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
            </div>
            <div>
                <select name="tax_status" class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                    <option value="">All Tax Status</option>
                    <option value="paid" {{ request('tax_status') === 'paid' ? 'selected' : '' }}>Paid</option>
                    <option value="unpaid" {{ request('tax_status') === 'unpaid' ? 'selected' : '' }}>Unpaid</option>
                    <option value="exempt" {{ request('tax_status') === 'exempt' ? 'selected' : '' }}>Exempt</option>
                </select>
            </div>
            <div class="flex gap-2">
                <button type="submit" class="flex-1 px-4 py-2 bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300 rounded-lg hover:bg-gray-200 dark:hover:bg-gray-600 transition-colors">
                    <i class="fas fa-search mr-2"></i> Filter
                </button>
                <a href="{{ route('yatayat.active') }}" class="px-4 py-2 text-gray-500 hover:text-gray-700 dark:text-gray-300">
                    <i class="fas fa-times"></i>
                </a>
            </div>
        </form>
    </div>

    <!-- Active Registrations Table -->
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50 dark:bg-gray-700">
                    <tr class="text-left text-sm text-gray-500 dark:text-gray-400">
                        <th class="px-6 py-4 font-medium dark:text-white">Vehicle</th>
                        <th class="px-6 py-4 font-medium dark:text-white">Registration #</th>
                        <th class="px-6 py-4 font-medium dark:text-white">Type</th>
                        <th class="px-6 py-4 font-medium dark:text-white">Registration Date</th>
                        <th class="px-6 py-4 font-medium dark:text-white">Expiry Date</th>
                        <th class="px-6 py-4 font-medium dark:text-white">Days Left</th>
                        <th class="px-6 py-4 font-medium dark:text-white">Tax Status</th>
                        <th class="px-6 py-4 font-medium dark:text-white">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    @forelse($registrations as $registration)
                    @php
                        $daysRemaining = 999;
                        $isExpiringSoon = false;
                        $progressPercentage = 0;
                        
                        if($registration->temporary_expiry_date) {
                            $expiryDate = \Carbon\Carbon::parse($registration->temporary_expiry_date);
                            $daysRemaining = (int) round(\Carbon\Carbon::now()->diffInDays($expiryDate, false));
                            $isExpiringSoon = ($daysRemaining <= 30 && $daysRemaining > 0);
                            
                            if($registration->registration_date && $daysRemaining > 0) {
                                $startDate = \Carbon\Carbon::parse($registration->registration_date);
                                $totalDays = $startDate->diffInDays($expiryDate);
                                if($totalDays > 0) {
                                    $progressPercentage = min(100, max(0, 100 - (($daysRemaining / $totalDays) * 100)));
                                }
                            }
                        }
                        
                        $registrationNumber = 'N/A';
                        if($registration->private_number) {
                            $registrationNumber = $registration->private_number;
                        } elseif($registration->public_number) {
                            $registrationNumber = $registration->public_number;
                        } elseif($registration->temporary_number) {
                            $registrationNumber = 'Temp: ' . $registration->temporary_number;
                        }
                    @endphp
                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                        <td class="px-6 py-4">
                            <div class="flex items-center space-x-3">
                                <div class="w-10 h-10 bg-gray-100 dark:bg-gray-700 rounded-lg flex items-center justify-center">
                                    <i class="fas fa-car text-gray-500"></i>
                                </div>
                                <div>
                                    <p class="font-medium text-gray-800 dark:text-white">{{ $registration->product->name ?? 'N/A' }}</p>
                                    @if($registration->product && $registration->product->sku)
                                    <p class="text-xs text-gray-500 dark:text-gray-400">SKU: {{ $registration->product->sku }}</p>
                                    @endif
                                </div>
                            </div>
                        </div>
                        <td class="px-6 py-4">
                            <p class="text-gray-800 dark:text-white font-mono text-sm">{{ $registrationNumber }}</p>
                            @if($registration->bluebook_number)
                            <p class="text-xs text-gray-500 dark:text-gray-400">Bluebook: {{ $registration->bluebook_number }}</p>
                            @endif
                        </div>
                        <td class="px-6 py-4">
                            @if($registration->private_number)
                                <span class="px-2 py-1 text-xs font-medium rounded-full bg-blue-100 dark:bg-blue-900/30 text-blue-700 dark:text-blue-400">
                                    <i class="fas fa-user mr-1"></i> Private
                                </span>
                            @elseif($registration->public_number)
                                <span class="px-2 py-1 text-xs font-medium rounded-full bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400">
                                    <i class="fas fa-bus mr-1"></i> Public
                                </span>
                            @else
                                <span class="px-2 py-1 text-xs font-medium rounded-full bg-yellow-100 dark:bg-yellow-900/30 text-yellow-700 dark:text-yellow-400">
                                    <i class="fas fa-clock mr-1"></i> Temporary
                                </span>
                            @endif
                        </div>
                        <td class="px-6 py-4 text-gray-600 dark:text-gray-400">
                            {{ $registration->registration_date ? display_date($registration->registration_date, 'd M Y') : '-' }}
                        </div>
                        <td class="px-6 py-4">
                            @if($registration->temporary_expiry_date)
                                <div>
                                    <p class="text-gray-600 dark:text-gray-400">{{ display_date($registration->temporary_expiry_date, 'd M Y') }}</p>
                                    @if($progressPercentage > 0)
                                    <div class="mt-1 w-24 bg-gray-200 dark:bg-gray-600 rounded-full h-1.5">
                                        <div class="bg-{{ $isExpiringSoon ? 'orange' : 'green' }}-500 h-1.5 rounded-full" style="width: {{ $progressPercentage }}%"></div>
                                    </div>
                                    @endif
                                </div>
                            @else
                                <span class="text-gray-500 dark:text-gray-400">No expiry</span>
                            @endif
                        </div>
                        <td class="px-6 py-4">
                            @if($registration->temporary_expiry_date)
                                @if($isExpiringSoon)
                                    <span class="text-orange-600 dark:text-orange-400 font-semibold">{{ $daysRemaining }}</span>
                                    <span class="text-xs text-gray-500 dark:text-gray-400"> days</span>
                                @elseif($daysRemaining > 0)
                                    <span class="text-green-600 dark:text-green-400 font-semibold">{{ $daysRemaining }}</span>
                                    <span class="text-xs text-gray-500 dark:text-gray-400"> days</span>
                                @else
                                    <span class="text-red-600 dark:text-red-400 font-semibold">Expired</span>
                                @endif
                            @else
                                <span class="text-green-600 dark:text-green-400">Permanent</span>
                            @endif
                        </div>
                        <td class="px-6 py-4">
                            @php
                                $taxColors = [
                                    'paid' => 'bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400',
                                    'unpaid' => 'bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-400',
                                    'exempt' => 'bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-400',
                                ];
                                $taxIcons = [
                                    'paid' => 'fa-check-circle',
                                    'unpaid' => 'fa-times-circle',
                                    'exempt' => 'fa-shield-alt',
                                ];
                                $currentTaxStatus = $registration->tax_payment_status ?? 'unpaid';
                            @endphp
                            <span class="inline-flex items-center px-2 py-1 text-xs font-medium rounded-full {{ $taxColors[$currentTaxStatus] }}">
                                <i class="fas {{ $taxIcons[$currentTaxStatus] }} mr-1"></i>
                                {{ ucfirst($currentTaxStatus) }}
                            </span>
                        </div>
                        <td class="px-6 py-4">
                            <div class="flex items-center space-x-2">
                                <a href="{{ route('yatayat.show', $registration) }}" class="p-2 text-gray-500 hover:text-primary-500 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg" title="View Details">
                                    <i class="fas fa-eye"></i>
                                </a>
                                @if($registration->product)
                                <a href="{{ route('products.show', $registration->product) }}" class="p-2 text-gray-500 hover:text-primary-500 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg" title="View Product">
                                    <i class="fas fa-box"></i>
                                </a>
                                @endif
                            </div>
                        </div>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="px-6 py-12 text-center">
                            <div class="flex flex-col items-center">
                                <div class="w-16 h-16 bg-gray-100 dark:bg-gray-700 rounded-full flex items-center justify-center mb-4">
                                    <i class="fas fa-check-circle text-gray-400 dark:text-gray-500 text-2xl"></i>
                                </div>
                                <p class="text-gray-500 dark:text-gray-400">No active registrations found</p>
                                <p class="text-sm text-gray-400 dark:text-gray-500 mt-1">Active registrations will appear here</p>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($registrations->hasPages())
        <div class="px-6 py-4 border-t border-gray-100 dark:border-gray-700">
            {{ $registrations->links() }}
        </div>
        @endif
    </div>
</div>
@endsection