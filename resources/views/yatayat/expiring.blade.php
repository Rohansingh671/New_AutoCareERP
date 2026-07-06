@extends('layouts.app')

@section('title', 'Yatayat Registrations Expiring Soon')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-white">Registrations Expiring Soon</h1>
            <p class="text-gray-500 dark:text-gray-400">Vehicle registrations that will expire within 30 days</p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('yatayat.active') }}" class="inline-flex items-center px-4 py-2 bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400 rounded-lg hover:bg-green-200 dark:hover:bg-green-900/50 transition-colors">
                <i class="fas fa-check-circle mr-2"></i> Active Registrations
            </a>
            <a href="{{ route('yatayat.index') }}" class="inline-flex items-center px-4 py-2 bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300 rounded-lg hover:bg-gray-200 dark:hover:bg-gray-600 transition-colors">
                <i class="fas fa-arrow-left mr-2"></i> Back to All
            </a>
        </div>
    </div>

    <!-- Warning Banner -->
    <div class="bg-orange-50 dark:bg-orange-900/20 rounded-xl p-5 border border-orange-100 dark:border-orange-800">
        <div class="flex items-start space-x-4">
            <div class="w-12 h-12 bg-orange-100 dark:bg-orange-900/30 rounded-full flex items-center justify-center flex-shrink-0">
                <i class="fas fa-exclamation-triangle text-orange-600 text-xl"></i>
            </div>
            <div>
                <h3 class="font-semibold text-orange-800 dark:text-orange-300 text-lg">Attention Required</h3>
                <p class="text-sm text-orange-700 dark:text-orange-400 mt-1">
                    <span class="font-bold">{{ $registrations->total() }}</span> registration(s) will expire within the next 30 days.
                    Please take necessary action to renew these registrations to avoid penalties.
                </p>
                <div class="mt-3 flex flex-wrap gap-2">
                    <span class="inline-flex items-center px-2 py-1 text-xs rounded-full bg-red-200 dark:bg-red-900/50 text-red-800 dark:text-red-300">
                        <i class="fas fa-calendar-week mr-1"></i> 0-7 days: Urgent
                    </span>
                    <span class="inline-flex items-center px-2 py-1 text-xs rounded-full bg-yellow-200 dark:bg-yellow-900/50 text-yellow-800 dark:text-yellow-300">
                        <i class="fas fa-calendar-day mr-1"></i> 8-15 days: Warning
                    </span>
                    <span class="inline-flex items-center px-2 py-1 text-xs rounded-full bg-blue-200 dark:bg-blue-900/50 text-blue-800 dark:text-blue-300">
                        <i class="fas fa-calendar mr-1"></i> 16-30 days: Notice
                    </span>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters -->
    <div class="bg-white dark:bg-gray-800 rounded-xl p-4 shadow-sm border border-gray-100 dark:border-gray-700">
        <form action="{{ route('yatayat.expiring') }}" method="GET" class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Search by registration #, vehicle..."
                       class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
            </div>
            <div>
                <select name="urgency" class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                    <option value="">All Urgency Levels</option>
                    <option value="urgent" {{ request('urgency') === 'urgent' ? 'selected' : '' }}>Urgent (0-7 days)</option>
                    <option value="warning" {{ request('urgency') === 'warning' ? 'selected' : '' }}>Warning (8-15 days)</option>
                    <option value="notice" {{ request('urgency') === 'notice' ? 'selected' : '' }}>Notice (16-30 days)</option>
                </select>
            </div>
            <div class="flex gap-2">
                <button type="submit" class="flex-1 px-4 py-2 bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300 rounded-lg hover:bg-gray-200 dark:hover:bg-gray-600 transition-colors">
                    <i class="fas fa-search mr-2"></i> Filter
                </button>
                <a href="{{ route('yatayat.expiring') }}" class="px-4 py-2 text-gray-500 hover:text-gray-700 dark:text-gray-300">
                    <i class="fas fa-times"></i>
                </a>
            </div>
        </form>
    </div>

    <!-- Expiring Registrations Table -->
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50 dark:bg-gray-700">
                    <tr class="text-left text-sm text-gray-500 dark:text-gray-400">
                        <th class="px-6 py-4 font-medium dark:text-white">Vehicle</th>
                        <th class="px-6 py-4 font-medium dark:text-white">Registration #</th>
                        <th class="px-6 py-4 font-medium dark:text-white">Type</th>
                        <th class="px-6 py-4 font-medium dark:text-white">Expiry Date</th>
                        <th class="px-6 py-4 font-medium dark:text-white">Days Left</th>
                        <th class="px-6 py-4 font-medium dark:text-white">Urgency</th>
                        <th class="px-6 py-4 font-medium dark:text-white">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    @forelse($registrations as $registration)
                    @php
                        $daysRemaining = 0;
                        $urgencyLevel = 'notice';
                        $progressPercentage = 0;
                        $registrationNumber = 'N/A';
                        
                        if($registration->temporary_expiry_date) {
                            $expiryDate = \Carbon\Carbon::parse($registration->temporary_expiry_date);
                            $daysRemaining = (int) round(\Carbon\Carbon::now()->diffInDays($expiryDate, false));
                            
                            if($daysRemaining <= 7) {
                                $urgencyLevel = 'urgent';
                            } elseif($daysRemaining <= 15) {
                                $urgencyLevel = 'warning';
                            } else {
                                $urgencyLevel = 'notice';
                            }
                            
                            $progressPercentage = min(100, max(0, 100 - (($daysRemaining / 30) * 100)));
                        }
                        
                        if($registration->private_number) {
                            $registrationNumber = $registration->private_number;
                        } elseif($registration->public_number) {
                            $registrationNumber = $registration->public_number;
                        } elseif($registration->temporary_number) {
                            $registrationNumber = 'Temp: ' . $registration->temporary_number;
                        }
                        
                        $urgencyColors = [
                            'urgent' => 'bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-400',
                            'warning' => 'bg-yellow-100 dark:bg-yellow-900/30 text-yellow-700 dark:text-yellow-400',
                            'notice' => 'bg-blue-100 dark:bg-blue-900/30 text-blue-700 dark:text-blue-400',
                        ];
                        $urgencyIcons = [
                            'urgent' => 'fa-exclamation-circle',
                            'warning' => 'fa-clock',
                            'notice' => 'fa-info-circle',
                        ];
                        $urgencyLabels = [
                            'urgent' => 'Urgent',
                            'warning' => 'Warning',
                            'notice' => 'Notice',
                        ];
                    @endphp
                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                        <td class="px-6 py-4">
                            <div class="flex items-center space-x-3">
                                <div class="w-10 h-10 bg-gray-100 dark:bg-gray-700 rounded-lg flex items-center justify-center">
                                    <i class="fas fa-car text-gray-500"></i>
                                </div>
                                <div>
                                    <p class="font-medium text-gray-800 dark:text-white">{{ $registration->product->name ?? 'N/A' }}</p>
                                    @if($registration->product && $registration->product->vehicle_model)
                                    <p class="text-xs text-gray-500 dark:text-gray-400">Model: {{ $registration->product->vehicle_model }}</p>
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
                                    Private
                                </span>
                            @elseif($registration->public_number)
                                <span class="px-2 py-1 text-xs font-medium rounded-full bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400">
                                    Public
                                </span>
                            @else
                                <span class="px-2 py-1 text-xs font-medium rounded-full bg-yellow-100 dark:bg-yellow-900/30 text-yellow-700 dark:text-yellow-400">
                                    Temporary
                                </span>
                            @endif
                        </div>
                        <td class="px-6 py-4">
                            <div>
                                <p class="text-gray-800 dark:text-white font-semibold">{{ display_date($registration->temporary_expiry_date, 'd M Y') }}</p>
                                <div class="mt-1 w-32 bg-gray-200 dark:bg-gray-600 rounded-full h-2">
                                    <div class="bg-{{ $urgencyLevel === 'urgent' ? 'red' : ($urgencyLevel === 'warning' ? 'yellow' : 'blue') }}-500 h-2 rounded-full" style="width: {{ $progressPercentage }}%"></div>
                                </div>
                            </div>
                        </div>
                        <td class="px-6 py-4">
                            <div class="text-center">
                                <span class="text-2xl font-bold {{ $urgencyLevel === 'urgent' ? 'text-red-600' : ($urgencyLevel === 'warning' ? 'text-yellow-600' : 'text-blue-600') }}">
                                    {{ $daysRemaining }}
                                </span>
                                <span class="text-xs text-gray-500 dark:text-gray-400 block">days</span>
                            </div>
                        </div>
                        <td class="px-6 py-4">
                            <span class="inline-flex items-center px-3 py-1 text-sm font-medium rounded-full {{ $urgencyColors[$urgencyLevel] }}">
                                <i class="fas {{ $urgencyIcons[$urgencyLevel] }} mr-1"></i>
                                {{ $urgencyLabels[$urgencyLevel] }}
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
                        <td colspan="7" class="px-6 py-12 text-center">
                            <div class="flex flex-col items-center">
                                <div class="w-16 h-16 bg-green-100 dark:bg-green-900/30 rounded-full flex items-center justify-center mb-4">
                                    <i class="fas fa-check-circle text-green-600 text-2xl"></i>
                                </div>
                                <p class="text-gray-500 dark:text-gray-400">No registrations expiring soon</p>
                                <p class="text-sm text-gray-400 dark:text-gray-500 mt-1">All active registrations have more than 30 days remaining</p>
                                <a href="{{ route('yatayat.active') }}" class="mt-4 inline-flex items-center px-4 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors">
                                    <i class="fas fa-check-circle mr-2"></i> View Active Registrations
                                </a>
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