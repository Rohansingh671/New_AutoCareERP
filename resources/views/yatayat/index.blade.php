@extends('layouts.app')

@section('title', 'Yatayat Registrations')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-white">Yatayat Registrations</h1>
            <p class="text-gray-500 dark:text-gray-400">Manage vehicle registrations and permits</p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('yatayat.active') }}" class="inline-flex items-center px-4 py-2 bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300 rounded-lg hover:bg-gray-200 dark:hover:bg-gray-600 transition-colors">
                <i class="fas fa-check-circle mr-2"></i> Active Registrations
            </a>
            <a href="{{ route('yatayat.expiring') }}" class="inline-flex items-center px-4 py-2 bg-orange-100 dark:bg-orange-900/30 text-orange-700 dark:text-orange-400 rounded-lg hover:bg-orange-200 dark:hover:bg-orange-900/50 transition-colors">
                <i class="fas fa-exclamation-triangle mr-2"></i> Expiring Soon
            </a>
        </div>
    </div>

    <!-- Stats -->
    <div class="grid grid-cols-2 md:grid-cols-5 gap-4">
        <div class="bg-white dark:bg-gray-800 rounded-xl p-4 shadow-sm border border-gray-100 dark:border-gray-700">
            <div class="text-center">
                <div class="w-10 h-10 bg-blue-100 dark:bg-blue-900/30 rounded-lg flex items-center justify-center mx-auto mb-2">
                    <i class="fas fa-car-side text-blue-600"></i>
                </div>
                <p class="text-xs text-gray-500 dark:text-gray-400">Total Registrations</p>
                <p class="text-xl font-bold text-gray-800 dark:text-white">{{ $totalRegistrations }}</p>
            </div>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl p-4 shadow-sm border border-gray-100 dark:border-gray-700">
            <div class="text-center">
                <div class="w-10 h-10 bg-green-100 dark:bg-green-900/30 rounded-lg flex items-center justify-center mx-auto mb-2">
                    <i class="fas fa-check-circle text-green-600"></i>
                </div>
                <p class="text-xs text-gray-500 dark:text-gray-400">Active</p>
                <p class="text-xl font-bold text-green-600">{{ $activeRegistrations }}</p>
            </div>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl p-4 shadow-sm border border-gray-100 dark:border-gray-700">
            <div class="text-center">
                <div class="w-10 h-10 bg-yellow-100 dark:bg-yellow-900/30 rounded-lg flex items-center justify-center mx-auto mb-2">
                    <i class="fas fa-clock text-yellow-600"></i>
                </div>
                <p class="text-xs text-gray-500 dark:text-gray-400">Expiring Soon</p>
                <p class="text-xl font-bold text-yellow-600">{{ $expiringRegistrations }}</p>
            </div>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl p-4 shadow-sm border border-gray-100 dark:border-gray-700">
            <div class="text-center">
                <div class="w-10 h-10 bg-red-100 dark:bg-red-900/30 rounded-lg flex items-center justify-center mx-auto mb-2">
                    <i class="fas fa-times-circle text-red-600"></i>
                </div>
                <p class="text-xs text-gray-500 dark:text-gray-400">Expired</p>
                <p class="text-xl font-bold text-red-600">{{ $expiredRegistrations }}</p>
            </div>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl p-4 shadow-sm border border-gray-100 dark:border-gray-700">
            <div class="text-center">
                <div class="w-10 h-10 bg-purple-100 dark:bg-purple-900/30 rounded-lg flex items-center justify-center mx-auto mb-2">
                    <i class="fas fa-file-invoice-dollar text-purple-600"></i>
                </div>
                <p class="text-xs text-gray-500 dark:text-gray-400">Tax Paid</p>
                <p class="text-xl font-bold text-purple-600">{{ $taxPaid }}</p>
            </div>
        </div>
    </div>

    <!-- Filters -->
    <div class="bg-white dark:bg-gray-800 rounded-xl p-4 shadow-sm border border-gray-100 dark:border-gray-700">
        <form action="{{ route('yatayat.index') }}" method="GET" class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <div>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Search by registration #, vehicle..."
                       class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
            </div>
            <div>
                <select name="registration_status" class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                    <option value="">All Status</option>
                    <option value="active" {{ request('registration_status') === 'active' ? 'selected' : '' }}>Active</option>
                    <option value="expired" {{ request('registration_status') === 'expired' ? 'selected' : '' }}>Expired</option>
                    <option value="expiring_soon" {{ request('registration_status') === 'expiring_soon' ? 'selected' : '' }}>Expiring Soon</option>
                </select>
            </div>
            <div>
                <select name="tax_status" class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                    <option value="">Tax Status</option>
                    <option value="paid" {{ request('tax_status') === 'paid' ? 'selected' : '' }}>Paid</option>
                    <option value="unpaid" {{ request('tax_status') === 'unpaid' ? 'selected' : '' }}>Unpaid</option>
                    <option value="exempt" {{ request('tax_status') === 'exempt' ? 'selected' : '' }}>Exempt</option>
                </select>
            </div>
            <div class="flex gap-2">
                <button type="submit" class="flex-1 px-4 py-2 bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300 rounded-lg hover:bg-gray-200 dark:hover:bg-gray-600 transition-colors">
                    <i class="fas fa-search mr-2"></i> Filter
                </button>
                <a href="{{ route('yatayat.index') }}" class="px-4 py-2 text-gray-500 hover:text-gray-700 dark:text-gray-300">
                    <i class="fas fa-times"></i>
                </a>
            </div>
        </form>
    </div>

    <!-- Registrations Table -->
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
                        <th class="px-6 py-4 font-medium dark:text-white">Tax Status</th>
                        <th class="px-6 py-4 font-medium dark:text-white">Status</th>
                        <th class="px-6 py-4 font-medium dark:text-white">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    @forelse($registrations as $registration)
                    @php
                        $isActive = !$registration->temporary_expiry_date || \Carbon\Carbon::parse($registration->temporary_expiry_date)->isFuture();
                        $daysRemaining = $isActive && $registration->temporary_expiry_date ? (int) round(\Carbon\Carbon::now()->diffInDays(\Carbon\Carbon::parse($registration->temporary_expiry_date), false)) : 0;
                        $isExpiringSoon = $isActive && $daysRemaining <= 30 && $daysRemaining > 0;
                        $registrationNumber = $registration->private_number ?? $registration->public_number ?? ($registration->temporary_number ? 'Temp: ' . $registration->temporary_number : 'N/A');
                    @endphp
                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                        <td class="px-6 py-4">
                            <p class="font-medium text-gray-800 dark:text-white">{{ $registration->product->name ?? 'N/A' }}</p>
                            @if($registration->product && $registration->product->sku)
                            <p class="text-sm text-gray-500 dark:text-gray-400">SKU: {{ $registration->product->sku }}</p>
                            @endif
                        </td>
                        <td class="px-6 py-4">
                            <p class="text-gray-800 dark:text-white">{{ $registrationNumber }}</p>
                            @if($registration->bluebook_number)
                            <p class="text-xs text-gray-500 dark:text-gray-400">Bluebook: {{ $registration->bluebook_number }}</p>
                            @endif
                        </td>
                        <td class="px-6 py-4">
                            @if($registration->private_number)
                                <span class="px-2 py-1 text-xs font-medium rounded-full bg-blue-100 dark:bg-blue-900/30 text-blue-700 dark:text-blue-400">Private</span>
                            @elseif($registration->public_number)
                                <span class="px-2 py-1 text-xs font-medium rounded-full bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400">Public</span>
                            @else
                                <span class="px-2 py-1 text-xs font-medium rounded-full bg-yellow-100 dark:bg-yellow-900/30 text-yellow-700 dark:text-yellow-400">Temporary</span>
                            @endif
                        </td>
                        <td class="px-6 py-4 text-gray-600 dark:text-gray-400">
                            {{ $registration->registration_date ? display_date($registration->registration_date, 'd M Y') : '-' }}
                        </td>
                        <td class="px-6 py-4 text-gray-600 dark:text-gray-400">
                            {{ $registration->temporary_expiry_date ? display_date($registration->temporary_expiry_date, 'd M Y') : 'No expiry' }}
                        </td>
                        <td class="px-6 py-4">
                            @php
                                $taxColors = [
                                    'paid' => 'bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400',
                                    'unpaid' => 'bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-400',
                                    'exempt' => 'bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-400',
                                ];
                                $taxLabels = [
                                    'paid' => 'Paid',
                                    'unpaid' => 'Unpaid',
                                    'exempt' => 'Exempt',
                                ];
                            @endphp
                            <span class="px-2 py-1 text-xs font-medium rounded-full {{ $taxColors[$registration->tax_payment_status] ?? $taxColors['unpaid'] }}">
                                {{ $taxLabels[$registration->tax_payment_status] ?? 'Not Set' }}
                            </span>
                        </td>
                        <td class="px-6 py-4">
                            @if($isExpiringSoon)
                                <span class="px-3 py-1 text-sm font-medium rounded-full bg-orange-100 dark:bg-orange-900/30 text-orange-700 dark:text-orange-400">
                                    Expiring Soon
                                </span>
                                <p class="text-xs text-gray-500 mt-1">{{ $daysRemaining }} days left</p>
                            @elseif($isActive)
                                <span class="px-3 py-1 text-sm font-medium rounded-full bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400">
                                    Active
                                </span>
                            @else
                                <span class="px-3 py-1 text-sm font-medium rounded-full bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-400">
                                    Expired
                                </span>
                            @endif
                        </td>
                        <td class="px-6 py-4">
                            <div class="flex items-center space-x-2">
                                <a href="{{ route('yatayat.show', $registration) }}" class="p-2 text-gray-500 hover:text-primary-500 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg" title="View">
                                    <i class="fas fa-eye"></i>
                                </a>
                                @if($registration->product)
                                <a href="{{ route('products.show', $registration->product) }}" class="p-2 text-gray-500 hover:text-primary-500 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg" title="View Product">
                                    <i class="fas fa-box"></i>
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
                                    <i class="fas fa-car-side text-gray-400 dark:text-gray-500 text-2xl"></i>
                                </div>
                                <p class="text-gray-500 dark:text-gray-400">No Yatayat registrations found</p>
                                <p class="text-sm text-gray-400 dark:text-gray-500 mt-1">Registrations are created when products with Yatayat registration are added</p>
                            </div>
                        </div>
                    60
                    @endforelse
                </tbody>
            </div>
        @if($registrations->hasPages())
        <div class="px-6 py-4 border-t border-gray-100 dark:border-gray-700">
            {{ $registrations->links() }}
        </div>
        @endif
    </div>
</div>
@endsection