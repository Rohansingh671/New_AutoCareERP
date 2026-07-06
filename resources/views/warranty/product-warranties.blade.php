@extends('layouts.app')

@section('title', 'Component Warranties')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-white">Component Warranties</h1>
            <p class="text-gray-500 dark:text-gray-400">View and claim warranties for {{ $billItem->product_name }}</p>
        </div>
        <div class="flex items-center space-x-3">
            @if($billItem->bill)
            <a href="{{ route('bills.show', $billItem->bill) }}" class="inline-flex items-center px-4 py-2 bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300 rounded-lg hover:bg-gray-200 dark:hover:bg-gray-600 transition-colors">
                <i class="fas fa-file-invoice mr-2"></i> View Bill
            </a>
            @endif
            <a href="{{ route('warranty.active') }}" class="inline-flex items-center px-4 py-2 bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300 rounded-lg hover:bg-gray-200 dark:hover:bg-gray-600 transition-colors">
                <i class="fas fa-arrow-left mr-2"></i> Back to Warranties
            </a>
        </div>
    </div>

    <!-- Product Info Card -->
    <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
        <div class="flex items-start justify-between">
            <div>
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white">{{ $billItem->product_name }}</h3>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
                    Bill #{{ $billItem->bill->bill_number ?? 'N/A' }} |
                    Customer: {{ $billItem->bill->customer_name ?? 'N/A' }}
                </p>
                @if($billItem->serial_number)
                <p class="text-xs text-gray-400 mt-2">Product Serial: {{ $billItem->serial_number }}</p>
                @endif
            </div>
            @if($billItem->warranty_terms)
            <div class="text-right">
                <span class="inline-flex items-center px-2 py-1 text-xs bg-gray-100 dark:bg-gray-700 rounded">
                    <i class="fas fa-file-contract mr-1"></i> Warranty Terms Available
                </span>
            </div>
            @endif
        </div>
    </div>

    @php
    // Get all claimed components for this bill item
    $claimedComponents = \App\Models\WarrantyClaim::where('bill_item_id', $billItem->id)
        ->whereIn('status', ['pending', 'in_progress', 'approved'])
        ->get();
    
    $claimedMap = [];
    foreach ($claimedComponents as $claim) {
        foreach ($claim->claimed_components as $component) {
            if ($component === 'battery' && $claim->component_number) {
                $claimedMap['battery_' . $claim->component_number] = $claim;
            } else {
                $claimedMap[$component] = $claim;
            }
        }
    }
    @endphp

    <!-- Battery Warranty Section -->
    @if(isset($components['battery']))
    @php $battery = $components['battery']; @endphp
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100 dark:border-gray-700 bg-gradient-to-r from-blue-50 to-transparent dark:from-blue-900/10">
            <div class="flex items-center justify-between">
                <div class="flex items-center space-x-2">
                    <i class="fas fa-car-battery text-blue-500 text-xl"></i>
                    <h3 class="text-lg font-semibold text-gray-800 dark:text-white">Battery Warranty</h3>
                    <span class="text-xs text-gray-500">({{ $battery['duration'] }} months)</span>
                </div>
                @if($battery['is_active'])
                @php
                $daysLeft = now()->diffInDays($battery['end_date']);
                @endphp
                @if($daysLeft <= 30)
                    <span class="inline-flex items-center px-3 py-1 bg-orange-100 dark:bg-orange-900/30 text-orange-700 dark:text-orange-400 rounded-full text-sm">
                    <i class="fas fa-clock mr-1"></i> {{ $daysLeft }} days remaining
                    </span>
                    @else
                    <span class="inline-flex items-center px-3 py-1 bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400 rounded-full text-sm">
                        <i class="fas fa-check-circle mr-1"></i> Active
                    </span>
                    @endif
                    @else
                    <span class="inline-flex items-center px-3 py-1 bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-400 rounded-full text-sm">
                        <i class="fas fa-exclamation-circle mr-1"></i> Expired
                    </span>
                    @endif
            </div>
        </div>
        <div class="p-6">
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 dark:bg-gray-700">
                        <tr class="text-left text-gray-500 dark:text-gray-400">
                            <th class="px-4 py-3 font-medium dark:text-white rounded-l-lg">#</th>
                            <th class="px-4 py-3 font-medium dark:text-white">Battery Serial Number</th>
                            <th class="px-4 py-3 font-medium dark:text-white">Warranty Duration</th>
                            <th class="px-4 py-3 font-medium dark:text-white">Valid Until</th>
                            <th class="px-4 py-3 font-medium dark:text-white">Status</th>
                            <th class="px-4 py-3 font-medium dark:text-white rounded-r-lg">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                        @foreach($battery['serial_numbers'] as $index => $batterySn)
                        @php
                        $isActive = $battery['is_active'];
                        $daysLeft = $isActive && $battery['end_date'] ? now()->diffInDays($battery['end_date']) : 0;
                        $isExpiringSoon = $isActive && $daysLeft <= 30;
                        $isClaimed = isset($claimedMap['battery_' . $batterySn]);
                        $claim = $isClaimed ? $claimedMap['battery_' . $batterySn] : null;
                        @endphp
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                            <td class="px-4 py-3 text-gray-500 dark:text-gray-400">{{ $index + 1 }}.</td>
                            <td class="px-4 py-3 font-mono text-sm text-gray-700 dark:text-gray-300">{{ $batterySn }}</td>
                            <td class="px-4 py-3 text-gray-600 dark:text-gray-400">{{ $battery['duration'] }} months</td>
                            <td class="px-4 py-3 text-gray-600 dark:text-gray-400">
                                {{ $battery['end_date'] ? display_date($battery['end_date'], 'd M Y') : 'N/A' }}
                            </td>
                            <td class="px-4 py-3">
                                @if($isClaimed)
                                <span class="inline-flex items-center px-2 py-1 bg-purple-100 dark:bg-purple-900/30 text-purple-700 dark:text-purple-400 rounded-full text-xs">
                                    <i class="fas fa-file-alt mr-1"></i> Claimed
                                </span>
                                @elseif($isActive)
                                    @if($isExpiringSoon)
                                    <span class="inline-flex items-center px-2 py-1 bg-orange-100 dark:bg-orange-900/30 text-orange-700 dark:text-orange-400 rounded-full text-xs">
                                        <i class="fas fa-clock mr-1"></i> {{ $daysLeft }} days left
                                    </span>
                                    @else
                                    <span class="inline-flex items-center px-2 py-1 bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400 rounded-full text-xs">
                                        <i class="fas fa-check-circle mr-1"></i> Active
                                    </span>
                                    @endif
                                @else
                                <span class="inline-flex items-center px-2 py-1 bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-400 rounded-full text-xs">
                                    <i class="fas fa-exclamation-circle mr-1"></i> Expired
                                </span>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                @if($isClaimed)
                                <a href="{{ route('warranty.show', $claim->id) }}" 
                                   class="inline-flex items-center px-3 py-1.5 text-sm bg-purple-50 dark:bg-purple-900/30 text-purple-600 dark:text-purple-400 rounded-lg hover:bg-purple-100 dark:hover:bg-purple-900/50 transition-colors">
                                    <i class="fas fa-eye mr-1.5"></i> View Claim
                                </a>
                                @elseif($isActive)
                                <a href="{{ route('warranty.create', ['bill_item_id' => $billItem->id, 'component' => 'battery', 'serial_number' => $batterySn]) }}"
                                    class="inline-flex items-center px-3 py-1.5 text-sm bg-primary-50 dark:bg-primary-900/30 text-primary-600 dark:text-primary-400 rounded-lg hover:bg-primary-100 dark:hover:bg-primary-900/50 transition-colors">
                                    <i class="fas fa-file-alt mr-1.5"></i> File Claim
                                </a>
                                @else
                                <span class="text-sm text-gray-400">-</span>
                                @endif
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    @endif

    <!-- Motor Warranty Section -->
    @if(isset($components['motor']))
    @php $motor = $components['motor']; 
    $isMotorClaimed = isset($claimedMap['motor']);
    $motorClaim = $isMotorClaimed ? $claimedMap['motor'] : null;
    @endphp
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100 dark:border-gray-700 bg-gradient-to-r from-purple-50 to-transparent dark:from-purple-900/10">
            <div class="flex items-center justify-between">
                <div class="flex items-center space-x-2">
                    <i class="fas fa-microchip text-purple-500 text-xl"></i>
                    <h3 class="text-lg font-semibold text-gray-800 dark:text-white">Motor Warranty</h3>
                    <span class="text-xs text-gray-500">({{ $motor['duration'] }} months)</span>
                </div>
            </div>
        </div>
        <div class="p-6">
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 dark:bg-gray-700">
                        <tr class="text-left text-gray-500 dark:text-gray-400">
                            <th class="px-4 py-3 font-medium dark:text-white rounded-l-lg">#</th>
                            <th class="px-4 py-3 font-medium dark:text-white">Motor Number</th>
                            <th class="px-4 py-3 font-medium dark:text-white">Warranty Duration</th>
                            <th class="px-4 py-3 font-medium dark:text-white">Valid Until</th>
                            <th class="px-4 py-3 font-medium dark:text-white">Status</th>
                            <th class="px-4 py-3 font-medium dark:text-white rounded-r-lg">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                        @php
                        $motorIsActive = $motor['is_active'];
                        $motorDaysLeft = $motorIsActive ? now()->diffInDays($motor['end_date']) : 0;
                        $motorIsExpiringSoon = $motorIsActive && $motorDaysLeft <= 30;
                        @endphp
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                            <td class="px-4 py-3 text-gray-500 dark:text-gray-400">1.</td>
                            <td class="px-4 py-3 font-mono text-sm text-gray-700 dark:text-gray-300">{{ $motor['serial_number'] }}</td>
                            <td class="px-4 py-3 text-gray-600 dark:text-gray-400">{{ $motor['duration'] }} months</td>
                            <td class="px-4 py-3 text-gray-600 dark:text-gray-400">
                                {{ $motor['end_date'] ? display_date($motor['end_date'], 'd M Y') : 'N/A' }}
                            </td>
                            <td class="px-4 py-3">
                                @if($isMotorClaimed)
                                <span class="inline-flex items-center px-2 py-1 bg-purple-100 dark:bg-purple-900/30 text-purple-700 dark:text-purple-400 rounded-full text-xs">
                                    <i class="fas fa-file-alt mr-1"></i> Claimed
                                </span>
                                @elseif($motorIsActive)
                                    @if($motorIsExpiringSoon)
                                    <span class="inline-flex items-center px-2 py-1 bg-orange-100 dark:bg-orange-900/30 text-orange-700 dark:text-orange-400 rounded-full text-xs">
                                        <i class="fas fa-clock mr-1"></i> {{ $motorDaysLeft }} days left
                                    </span>
                                    @else
                                    <span class="inline-flex items-center px-2 py-1 bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400 rounded-full text-xs">
                                        <i class="fas fa-check-circle mr-1"></i> Active
                                    </span>
                                    @endif
                                @else
                                <span class="inline-flex items-center px-2 py-1 bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-400 rounded-full text-xs">
                                    <i class="fas fa-exclamation-circle mr-1"></i> Expired
                                </span>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                @if($isMotorClaimed)
                                <a href="{{ route('warranty.show', $motorClaim->id) }}" 
                                   class="inline-flex items-center px-3 py-1.5 text-sm bg-purple-50 dark:bg-purple-900/30 text-purple-600 dark:text-purple-400 rounded-lg hover:bg-purple-100 dark:hover:bg-purple-900/50 transition-colors">
                                    <i class="fas fa-eye mr-1.5"></i> View Claim
                                </a>
                                @elseif($motorIsActive)
                                <a href="{{ route('warranty.create', [ 'bill_item_id' => $billItem->id,  'component' => 'motor',  'serial_number' => $motor['serial_number']]) }}"
                                    class="inline-flex items-center px-3 py-1.5 text-sm bg-primary-50 dark:bg-primary-900/30 text-primary-600 dark:text-primary-400 rounded-lg hover:bg-primary-100 dark:hover:bg-primary-900/50 transition-colors">
                                    <i class="fas fa-file-alt mr-1.5"></i> File Claim
                                </a>
                                @else
                                <span class="text-sm text-gray-400">-</span>
                                @endif
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    @endif

    <!-- Controller Warranty Section -->
    @if(isset($components['controller']))
    @php $controller = $components['controller'];
    $isControllerClaimed = isset($claimedMap['controller']);
    $controllerClaim = $isControllerClaimed ? $claimedMap['controller'] : null;
    @endphp
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100 dark:border-gray-700 bg-gradient-to-r from-indigo-50 to-transparent dark:from-indigo-900/10">
            <div class="flex items-center justify-between">
                <div class="flex items-center space-x-2">
                    <i class="fas fa-gamepad text-indigo-500 text-xl"></i>
                    <h3 class="text-lg font-semibold text-gray-800 dark:text-white">Controller Warranty</h3>
                    <span class="text-xs text-gray-500">({{ $controller['duration'] }} months)</span>
                </div>
            </div>
        </div>
        <div class="p-6">
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 dark:bg-gray-700">
                        <tr class="text-left text-gray-500 dark:text-gray-400">
                            <th class="px-4 py-3 font-medium dark:text-white rounded-l-lg">#</th>
                            <th class="px-4 py-3 font-medium dark:text-white">Controller Number</th>
                            <th class="px-4 py-3 font-medium dark:text-white">Warranty Duration</th>
                            <th class="px-4 py-3 font-medium dark:text-white">Valid Until</th>
                            <th class="px-4 py-3 font-medium dark:text-white">Status</th>
                            <th class="px-4 py-3 font-medium dark:text-white rounded-r-lg">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                        @php
                        $controllerIsActive = $controller['is_active'];
                        $controllerDaysLeft = $controllerIsActive ? now()->diffInDays($controller['end_date']) : 0;
                        $controllerIsExpiringSoon = $controllerIsActive && $controllerDaysLeft <= 30;
                        @endphp
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                            <td class="px-4 py-3 text-gray-500 dark:text-gray-400">1.</td>
                            <td class="px-4 py-3 font-mono text-sm text-gray-700 dark:text-gray-300">{{ $controller['serial_number'] }}</td>
                            <td class="px-4 py-3 text-gray-600 dark:text-gray-400">{{ $controller['duration'] }} months</td>
                            <td class="px-4 py-3 text-gray-600 dark:text-gray-400">
                                {{ $controller['end_date'] ? display_date($controller['end_date'], 'd M Y') : 'N/A' }}
                            </td>
                            <td class="px-4 py-3">
                                @if($isControllerClaimed)
                                <span class="inline-flex items-center px-2 py-1 bg-purple-100 dark:bg-purple-900/30 text-purple-700 dark:text-purple-400 rounded-full text-xs">
                                    <i class="fas fa-file-alt mr-1"></i> Claimed
                                </span>
                                @elseif($controllerIsActive)
                                    @if($controllerIsExpiringSoon)
                                    <span class="inline-flex items-center px-2 py-1 bg-orange-100 dark:bg-orange-900/30 text-orange-700 dark:text-orange-400 rounded-full text-xs">
                                        <i class="fas fa-clock mr-1"></i> {{ $controllerDaysLeft }} days left
                                    </span>
                                    @else
                                    <span class="inline-flex items-center px-2 py-1 bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400 rounded-full text-xs">
                                        <i class="fas fa-check-circle mr-1"></i> Active
                                    </span>
                                    @endif
                                @else
                                <span class="inline-flex items-center px-2 py-1 bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-400 rounded-full text-xs">
                                    <i class="fas fa-exclamation-circle mr-1"></i> Expired
                                </span>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                @if($isControllerClaimed)
                                <a href="{{ route('warranty.show', $controllerClaim->id) }}" 
                                   class="inline-flex items-center px-3 py-1.5 text-sm bg-purple-50 dark:bg-purple-900/30 text-purple-600 dark:text-purple-400 rounded-lg hover:bg-purple-100 dark:hover:bg-purple-900/50 transition-colors">
                                    <i class="fas fa-eye mr-1.5"></i> View Claim
                                </a>
                                @elseif($controllerIsActive)
                                <a href="{{ route('warranty.create', ['bill_item_id' => $billItem->id, 'component' => 'controller', 'serial_number' => $controller['serial_number']]) }}"
                                    class="inline-flex items-center px-3 py-1.5 text-sm bg-primary-50 dark:bg-primary-900/30 text-primary-600 dark:text-primary-400 rounded-lg hover:bg-primary-100 dark:hover:bg-primary-900/50 transition-colors">
                                    <i class="fas fa-file-alt mr-1.5"></i> File Claim
                                </a>
                                @else
                                <span class="text-sm text-gray-400">-</span>
                                @endif
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    @endif

    <!-- Converter Warranty Section -->
    @if(isset($components['converter']))
    @php $converter = $components['converter'];
    $isConverterClaimed = isset($claimedMap['converter']);
    $converterClaim = $isConverterClaimed ? $claimedMap['converter'] : null;
    @endphp
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100 dark:border-gray-700 bg-gradient-to-r from-cyan-50 to-transparent dark:from-cyan-900/10">
            <div class="flex items-center justify-between">
                <div class="flex items-center space-x-2">
                    <i class="fas fa-exchange-alt text-cyan-500 text-xl"></i>
                    <h3 class="text-lg font-semibold text-gray-800 dark:text-white">Converter Warranty</h3>
                    <span class="text-xs text-gray-500">({{ $converter['duration'] }} months)</span>
                </div>
            </div>
        </div>
        <div class="p-6">
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 dark:bg-gray-700">
                        <tr class="text-left text-gray-500 dark:text-gray-400">
                            <th class="px-4 py-3 font-medium dark:text-white rounded-l-lg">#</th>
                            <th class="px-4 py-3 font-medium dark:text-white">Converter Number</th>
                            <th class="px-4 py-3 font-medium dark:text-white">Warranty Duration</th>
                            <th class="px-4 py-3 font-medium dark:text-white">Valid Until</th>
                            <th class="px-4 py-3 font-medium dark:text-white">Status</th>
                            <th class="px-4 py-3 font-medium dark:text-white rounded-r-lg">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                        @php
                        $converterIsActive = $converter['is_active'];
                        $converterDaysLeft = $converterIsActive ? now()->diffInDays($converter['end_date']) : 0;
                        $converterIsExpiringSoon = $converterIsActive && $converterDaysLeft <= 30;
                        @endphp
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                            <td class="px-4 py-3 text-gray-500 dark:text-gray-400">1.</td>
                            <td class="px-4 py-3 font-mono text-sm text-gray-700 dark:text-gray-300">{{ $converter['serial_number'] }}</td>
                            <td class="px-4 py-3 text-gray-600 dark:text-gray-400">{{ $converter['duration'] }} months</td>
                            <td class="px-4 py-3 text-gray-600 dark:text-gray-400">
                                {{ $converter['end_date'] ? display_date($converter['end_date'], 'd M Y') : 'N/A' }}
                            </td>
                            <td class="px-4 py-3">
                                @if($isConverterClaimed)
                                <span class="inline-flex items-center px-2 py-1 bg-purple-100 dark:bg-purple-900/30 text-purple-700 dark:text-purple-400 rounded-full text-xs">
                                    <i class="fas fa-file-alt mr-1"></i> Claimed
                                </span>
                                @elseif($converterIsActive)
                                    @if($converterIsExpiringSoon)
                                    <span class="inline-flex items-center px-2 py-1 bg-orange-100 dark:bg-orange-900/30 text-orange-700 dark:text-orange-400 rounded-full text-xs">
                                        <i class="fas fa-clock mr-1"></i> {{ $converterDaysLeft }} days left
                                    </span>
                                    @else
                                    <span class="inline-flex items-center px-2 py-1 bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400 rounded-full text-xs">
                                        <i class="fas fa-check-circle mr-1"></i> Active
                                    </span>
                                    @endif
                                @else
                                <span class="inline-flex items-center px-2 py-1 bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-400 rounded-full text-xs">
                                    <i class="fas fa-exclamation-circle mr-1"></i> Expired
                                </span>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                @if($isConverterClaimed)
                                <a href="{{ route('warranty.show', $converterClaim->id) }}" 
                                   class="inline-flex items-center px-3 py-1.5 text-sm bg-purple-50 dark:bg-purple-900/30 text-purple-600 dark:text-purple-400 rounded-lg hover:bg-purple-100 dark:hover:bg-purple-900/50 transition-colors">
                                    <i class="fas fa-eye mr-1.5"></i> View Claim
                                </a>
                                @elseif($converterIsActive)
                                <a href="{{ route('warranty.create', ['bill_item_id' => $billItem->id, 'component' => 'converter', 'serial_number' => $converter['serial_number']]) }}"
                                    class="inline-flex items-center px-3 py-1.5 text-sm bg-primary-50 dark:bg-primary-900/30 text-primary-600 dark:text-primary-400 rounded-lg hover:bg-primary-100 dark:hover:bg-primary-900/50 transition-colors">
                                    <i class="fas fa-file-alt mr-1.5"></i> File Claim
                                </a>
                                @else
                                <span class="text-sm text-gray-400">-</span>
                                @endif
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    @endif

    <!-- Warranty Terms -->
    @if($billItem->warranty_terms)
    <div class="bg-gray-50 dark:bg-gray-800/50 rounded-xl p-6 border border-gray-100 dark:border-gray-700">
        <h3 class="text-md font-semibold text-gray-800 dark:text-white mb-2">
            <i class="fas fa-file-contract mr-2 text-gray-500"></i> Warranty Terms & Conditions
        </h3>
        <p class="text-sm text-gray-600 dark:text-gray-400 whitespace-pre-line">{{ $billItem->warranty_terms }}</p>
    </div>
    @endif
</div>
@endsection