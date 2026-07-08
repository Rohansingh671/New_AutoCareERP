@extends('layouts.app')

@section('title', 'Bill Details')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-white">Bill #{{ $bill->bill_number }}</h1>
            <p class="text-gray-500 dark:text-gray-400">
                Created on {{ display_date($bill->created_at) }}
                <span class="text-xs">(BS: {{ nepali_date($bill->bill_date) }})</span>
            </p>
            @if($bill->is_locked)
            <span class="inline-flex items-center px-2 py-1 mt-1 text-xs font-medium bg-orange-100 text-orange-700 dark:bg-orange-900/30 dark:text-orange-400 rounded-full">
                <i class="fas fa-lock mr-1"></i> Locked — Immutable
            </span>
            @endif
        </div>
        <div class="flex items-center space-x-3">
            <a href="{{ route('bills.pdf', $bill) }}" target="_blank" class="px-4 py-2 bg-green-500 dark:bg-green-600 text-white rounded-lg hover:bg-green-600 dark:hover:bg-green-700 transition-colors">
                <i class="fas fa-file-pdf mr-2"></i> Download PDF
                @if($bill->print_count > 0)<span class="text-xs opacity-75">(#{{ $bill->print_count }})</span>@endif
            </a>
            @if(!$bill->is_locked)
            <a href="{{ route('bills.edit', $bill) }}" class="px-4 py-2 bg-blue-500 dark:bg-blue-600 text-white rounded-lg hover:bg-blue-600 dark:hover:bg-blue-700 transition-colors">
                <i class="fas fa-edit mr-2"></i> Edit
            </a>
            @endif
            @if($bill->status !== 'cancelled' && auth()->user()->hasPermission('credit-notes.create'))
            <a href="{{ route('credit-notes.create', ['bill_id' => $bill->id]) }}" class="px-4 py-2 bg-red-500 dark:bg-red-600 text-white rounded-lg hover:bg-red-600 dark:hover:bg-red-700 transition-colors">
                <i class="fas fa-file-invoice mr-2"></i> Credit Note
            </a>
            @endif
            <a href="{{ route('bills.index') }}" class="px-4 py-2 text-gray-600 hover:text-gray-800 dark:text-white">
                <i class="fas fa-arrow-left mr-2"></i> Back
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Main Content -->
        <div class="lg:col-span-2 space-y-6">
            <!-- Bill Info Card -->
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden">
                <div class="p-6 border-b border-gray-100 dark:border-gray-700">
                    @php
                    $billDisplayName = $bill->billing_name ?: $bill->customer_name;
                    $showCustomerName = $bill->billing_name && $bill->billing_name !== $bill->customer_name;
                    $billTaxNumber = $bill->customer_tax_number;
                    if (!$billTaxNumber) {
                    $legacyParts = array_filter([$bill->customer_pan ?? null, $bill->customer_vat ?? null]);
                    $billTaxNumber = $legacyParts ? implode(' | ', $legacyParts) : null;
                    }
                    @endphp
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-lg font-semibold text-gray-800 dark:text-white">{{ $billDisplayName }}</h3>
                            @if($showCustomerName)
                            <p class="text-xs text-gray-500 dark:text-gray-400">Customer: {{ $bill->customer_name }}</p>
                            @endif
                            @if($bill->customer_phone)
                            <p class="text-gray-500 dark:text-gray-400">{{ $bill->customer_phone }}</p>
                            @endif
                            @if($bill->customer_email)
                            <p class="text-gray-500 dark:text-gray-400">{{ $bill->customer_email }}</p>
                            @endif
                            @if($billTaxNumber)
                            <p class="text-sm text-gray-500 dark:text-gray-400"><span class="font-medium">PAN/VAT:</span> {{ $billTaxNumber }}</p>
                            @endif
                        </div>
                        @if($bill->status === 'cancelled')
                        <span class="px-4 py-2 bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-400 rounded-full font-medium">Cancelled</span>
                        @elseif($bill->payment_status === 'paid')
                        <span class="px-4 py-2 bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400 rounded-full font-medium dark:text-white">Paid</span>
                        @elseif($bill->payment_status === 'partial')
                        <span class="px-4 py-2 bg-yellow-100 dark:bg-yellow-900/30 text-yellow-700 dark:text-yellow-400 rounded-full font-medium dark:text-white">Partial</span>
                        @else
                        <span class="px-4 py-2 bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-400 rounded-full font-medium dark:text-white">Unpaid</span>
                        @endif
                    </div>
                    @if($bill->customer_address || $bill->customer_alternate_contact_number)
                    <p class="mt-2 text-gray-600 dark:text-gray-400">
                        {{ $bill->customer_address }}
                        @if($bill->customer_alternate_contact_number)
                        <br>Alt: {{ $bill->customer_alternate_contact_number }}
                        @endif
                    </p>
                    @endif
                </div>

                <!-- Items Table -->
                @php
                $vatExemptAmount = $bill->items->reduce(function ($carry, $item) use ($bill) {
                $itemTaxRate = $item->tax_rate ?? ($bill->vat_rate ?? 0);
                $vatType = data_get($item, 'product.vat_type');
                $isExempt = ((float) $itemTaxRate) === 0.0 || in_array($vatType, ['exempt', 'zero_rated', 'non_taxable'], true);
                $lineTotal = (float) $item->quantity * (float) $item->unit_price;
                return $carry + ($isExempt ? $lineTotal : 0.0);
                }, 0.0);
                $taxableAmount = max((float) $bill->subtotal - $vatExemptAmount, 0.0);
                @endphp
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-gray-50 dark:bg-gray-700">
                            <tr class="text-left text-sm text-gray-500 dark:text-gray-400">
                                <th class="px-4 py-3 font-medium text-center dark:text-white">S. No</th>
                                <th class="px-4 py-3 font-medium dark:text-white">Product Category</th>
                                <th class="px-4 py-3 font-medium dark:text-white">Product Name</th>
                                <th class="px-4 py-3 font-medium dark:text-white">HS Code</th>
                                <th class="px-4 py-3 font-medium text-center">Qty</th>
                                <th class="px-4 py-3 font-medium text-right">Rate Excl. VAT</th>
                                <th class="px-4 py-3 font-medium text-right">Amount</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                            @foreach($bill->items as $index => $item)
                            @php
                            $categoryName = data_get($item, 'product.category.name');
                            $chassisNumber = data_get($item, 'product.chassis_number');
                            $selectedName = data_get($item, 'selected_name');
                            @endphp
                            <tr>
                                <td class="px-4 py-4 text-center text-gray-500 dark:text-gray-400">{{ $index + 1 }}</td>
                                <td class="px-4 py-4 text-gray-600 dark:text-gray-400">{{ $categoryName ?: '—' }}</td>
                                <td class="px-4 py-4">
                                    <p class="font-medium text-gray-800 dark:text-white">{{ $item->product_name }}</p>
                                    @if($selectedName)
                                    <p class="text-xs text-gray-500 dark:text-gray-400">Selected: {{ $selectedName }}</p>
                                    @endif
                                    @if($chassisNumber)
                                    <p class="text-xs text-gray-500 dark:text-gray-400">Chassis No: {{ $chassisNumber }}</p>
                                    @endif
                                </td>
                                <td class="px-4 py-4 text-gray-600 dark:text-gray-400">{{ data_get($item, 'product.hs_code') ?: '—' }}</td>
                                <td class="px-4 py-4 text-center text-gray-600 dark:text-gray-400">{{ $item->quantity }}</td>
                                <td class="px-4 py-4 text-right text-gray-600 dark:text-gray-400">Rs. {{ number_format($item->unit_price, 2) }}</td>
                                <td class="px-4 py-4 text-right font-medium text-gray-800 dark:text-white">Rs. {{ number_format($item->quantity * $item->unit_price, 2) }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="flex justify-end mt-4">
                    <div class="w-full max-w-sm space-y-2 text-sm px-4 pb-4">
                        <div class="flex justify-between">
                            <span class="text-gray-600 dark:text-gray-400">Total</span>
                            <span class="font-medium text-gray-800 dark:text-white">Rs. {{ number_format($bill->subtotal, 2) }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-600 dark:text-gray-400">Discount</span>
                            <span class="font-medium text-gray-800 dark:text-white">Rs. {{ number_format($bill->discount_amount ?? 0, 2) }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-600 dark:text-gray-400">VAT Exempt Amount</span>
                            <span class="font-medium text-gray-800 dark:text-white">Rs. {{ number_format($vatExemptAmount, 2) }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-600 dark:text-gray-400">Taxable Amount</span>
                            <span class="font-medium text-gray-800 dark:text-white">Rs. {{ number_format($taxableAmount, 2) }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-600 dark:text-gray-400">VAT</span>
                            <span class="font-medium text-gray-800 dark:text-white">Rs. {{ number_format($bill->tax_amount, 2) }}</span>
                        </div>
                        <div class="border-t border-gray-200 dark:border-gray-600 pt-3 flex justify-between text-base">
                            <span class="font-semibold text-gray-800 dark:text-white">Grand Amount</span>
                            <span class="font-bold text-primary-500">Rs. {{ number_format($bill->total_amount, 2) }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Notes -->
            @if($bill->notes)
            <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-3">Notes</h3>
                <p class="text-gray-600 dark:text-gray-400 whitespace-pre-line">{{ $bill->notes }}</p>
            </div>
            @endif

            <!-- Yatayat Registration Information -->
            @php
            use App\Models\ProductItemsYatayatInsurance;

            // Get all product IDs from bill items
            $productIds = $bill->items->pluck('product_id')->filter()->unique()->values()->toArray();

            // Fetch yatayat registrations for these product IDs
            $yatayatRegistrations = ProductItemsYatayatInsurance::whereIn('product_id', $productIds)
            ->with('product') // Eager load product relationship if needed
            ->get()
            ->keyBy('product_id'); // Key by product_id for easy lookup

            // Map bill items to their yatayat registration
            $yatayatItems = $bill->items->filter(function($item) use ($yatayatRegistrations) {
            return $item->product_id && $yatayatRegistrations->has($item->product_id);
            })->map(function($item) use ($yatayatRegistrations) {
            return [
            'product_name' => $item->product_name,
            'product_id' => $item->product_id,
            'yatayat' => $yatayatRegistrations->get($item->product_id)
            ];
            });
            @endphp

            @if($yatayatItems->count() > 0)
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">
                    <i class="fas fa-car-side mr-2 text-blue-500"></i>Yatayat Registration Information
                </h3>

                @foreach($yatayatItems as $yatayatData)
                @php
                $yatayat = $yatayatData['yatayat'];
                $registrationNumber = $yatayat->private_number ?? $yatayat->public_number ?? ($yatayat->temporary_number ? 'Temp: ' . $yatayat->temporary_number : 'N/A');
                $isActive = !$yatayat->temporary_expiry_date || \Carbon\Carbon::parse($yatayat->temporary_expiry_date)->isFuture();
                $daysRemaining = $isActive && $yatayat->temporary_expiry_date ?
                (int) round(\Carbon\Carbon::now()->diffInDays(\Carbon\Carbon::parse($yatayat->temporary_expiry_date), false)) : 0;
                @endphp

                <div class="mb-6 last:mb-0 border-b border-gray-100 dark:border-gray-700 pb-6 last:border-0 last:pb-0">
                    <h4 class="font-semibold text-gray-800 dark:text-white mb-3 text-md">{{ $yatayatData['product_name'] }}</h4>

                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                        <div class="p-4 bg-blue-50 dark:bg-blue-900/20 rounded-lg">
                            <p class="text-sm text-blue-600 dark:text-blue-400">Registration Number</p>
                            <p class="text-lg font-bold text-blue-700 dark:text-blue-300 font-mono">{{ $registrationNumber }}</p>
                        </div>
                        <div class="p-4 bg-blue-50 dark:bg-blue-900/20 rounded-lg">
                            <p class="text-sm text-blue-600 dark:text-blue-400">Registration Date</p>
                            <p class="text-lg font-bold text-blue-700 dark:text-blue-300">{{ $yatayat->registration_date ? display_date($yatayat->registration_date, 'd M Y') : 'N/A' }}</p>
                        </div>
                        <div class="p-4 bg-blue-50 dark:bg-blue-900/20 rounded-lg">
                            <p class="text-sm text-blue-600 dark:text-blue-400">Registration Office</p>
                            <p class="text-lg font-bold text-blue-700 dark:text-blue-300">{{ $yatayat->registration_office ?? 'N/A' }}</p>
                        </div>
                        <div class="p-4 bg-blue-50 dark:bg-blue-900/20 rounded-lg">
                            <p class="text-sm text-blue-600 dark:text-blue-400">Bluebook Number</p>
                            <p class="text-lg font-bold text-blue-700 dark:text-blue-300 font-mono">{{ $yatayat->bluebook_number ?? 'N/A' }}</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mt-4">
                        <div class="p-4 {{ $isActive ? 'bg-green-50 dark:bg-green-900/20' : 'bg-red-50 dark:bg-red-900/20' }} rounded-lg">
                            <p class="text-sm {{ $isActive ? 'text-green-600 dark:text-green-400' : 'text-red-600 dark:text-red-400' }}">Registration Status</p>
                            <p class="text-xl font-bold {{ $isActive ? 'text-green-700 dark:text-green-300' : 'text-red-700 dark:text-red-300' }}">
                                @if($isActive)
                                <i class="fas fa-check-circle mr-1"></i> Active
                                @else
                                <i class="fas fa-times-circle mr-1"></i> Expired
                                @endif
                            </p>
                            @if($yatayat->temporary_expiry_date && $isActive)
                            <p class="text-xs {{ $daysRemaining <= 30 ? 'text-orange-500' : 'text-green-500' }} mt-1">{{ $daysRemaining }} days remaining</p>
                            @endif
                        </div>
                        <div class="p-4 bg-purple-50 dark:bg-purple-900/20 rounded-lg">
                            <p class="text-sm text-purple-600 dark:text-purple-400">Tax Payment Status</p>
                            <p class="text-xl font-bold text-purple-700 dark:text-purple-300">
                                @php
                                $taxLabels = ['paid' => 'Paid', 'unpaid' => 'Unpaid', 'exempt' => 'Exempt'];
                                $taxIcons = ['paid' => 'fa-check-circle', 'unpaid' => 'fa-times-circle', 'exempt' => 'fa-shield-alt'];
                                $taxIcon = $taxIcons[$yatayat->tax_payment_status] ?? 'fa-question-circle';
                                @endphp
                                <i class="fas {{ $taxIcon }} mr-1"></i>
                                {{ $taxLabels[$yatayat->tax_payment_status] ?? 'Not Set' }}
                            </p>
                        </div>
                        <div class="p-4 bg-indigo-50 dark:bg-indigo-900/20 rounded-lg">
                            <p class="text-sm text-indigo-600 dark:text-indigo-400">Registration Type</p>
                            <p class="text-xl font-bold text-indigo-700 dark:text-indigo-300">
                                @if($yatayat->private_number)
                                <i class="fas fa-user mr-1"></i> Private
                                @elseif($yatayat->public_number)
                                <i class="fas fa-bus mr-1"></i> Public
                                @else
                                <i class="fas fa-clock mr-1"></i> Temporary
                                @endif
                            </p>
                        </div>
                    </div>

                    @if($yatayat->route_permit_details)
                    <div class="mt-4 p-4 bg-gray-50 dark:bg-gray-700 rounded-lg">
                        <p class="text-sm font-medium text-gray-600 dark:text-gray-400 mb-2">Route Permit Details</p>
                        <p class="text-gray-700 dark:text-gray-300 whitespace-pre-line text-sm">{{ $yatayat->route_permit_details }}</p>
                    </div>
                    @endif

                    <div class="mt-4 flex justify-end gap-2">
                        <a href="{{ route('yatayat.show', $yatayat) }}" class="inline-flex items-center px-4 py-2 text-sm bg-blue-100 dark:bg-blue-900/30 text-blue-700 dark:text-blue-300 rounded-lg hover:bg-blue-200 dark:hover:bg-blue-900/50 transition-colors">
                            <i class="fas fa-eye mr-2"></i> View Full Registration Details
                        </a>
                        <a href="{{ route('yatayat.edit', $yatayat) }}" class="inline-flex items-center px-4 py-2 text-sm bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-300 rounded-lg hover:bg-red-200 dark:hover:bg-red-900/50 transition-colors">
                            <i class="fas fa-edit mr-2"></i> Edit Registration Details
                        </a>
                    </div>
                </div>
                @endforeach
            </div>
            @endif

            <!-- Warranty Info - Component Based -->
            @php
            $warrantyItems = $bill->items->filter(fn($item) =>
            $item->battery_warranty_duration ||
            $item->motor_warranty_duration ||
            $item->controller_warranty_duration ||
            $item->converter_warranty_duration
            );
            @endphp

            @if($warrantyItems->count() > 0)
            <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">
                    <i class="fas fa-shield-alt mr-2 text-green-500"></i>Warranty Details
                </h3>

                @foreach($warrantyItems as $wItem)
                @php
                $claimedComponents = \App\Models\WarrantyClaim::getClaimedComponents($wItem->id);
                @endphp
                <div class="mb-8 last:mb-0 border-b border-gray-100 dark:border-gray-700 last:border-0 pb-6 last:pb-0">
                    <div class="flex items-center justify-between mb-4">
                        <h4 class="font-semibold text-gray-800 dark:text-white text-lg">{{ $wItem->product_name }}</h4>
                        @if($wItem->serial_number)
                        <span class="text-xs text-gray-500 bg-gray-100 dark:bg-gray-700 px-2 py-1 rounded">Serial: {{ $wItem->serial_number }}</span>
                        @endif
                    </div>

                    <div class="space-y-6">
                        <!-- Battery Warranty Section -->
                        @php
                        $batterySerialNumbers = $wItem->battery_serial_numbers ? explode("\n", trim($wItem->battery_serial_numbers)) : [];
                        $batterySerialNumbers = array_filter(array_map('trim', $batterySerialNumbers));
                        @endphp

                        @if($wItem->battery_warranty_duration && count($batterySerialNumbers) > 0)
                        @php
                        $batteryEndDate = $wItem->battery_warranty_end_date ? \Carbon\Carbon::parse($wItem->battery_warranty_end_date) : null;
                        @endphp
                        <div>
                            <div class="flex items-center justify-between mb-3">
                                <div class="flex items-center space-x-2">
                                    <i class="fas fa-car-battery text-blue-500"></i>
                                    <h5 class="font-medium text-gray-800 dark:text-white">Battery Warranty</h5>
                                    <span class="text-xs text-gray-500">({{ $wItem->battery_warranty_duration }} months)</span>
                                </div>
                            </div>

                            <div class="overflow-x-auto">
                                <table class="w-full text-sm">
                                    <thead class="bg-gray-50 dark:bg-gray-700">
                                        <tr class="text-left text-gray-500 dark:text-gray-400">
                                            <th class="px-3 py-2 font-medium dark:text-white rounded-l-lg">#</th>
                                            <th class="px-3 py-2 font-medium dark:text-white">Battery Serial Number</th>
                                            <th class="px-3 py-2 font-medium dark:text-white">Valid Until</th>
                                            <th class="px-3 py-2 font-medium dark:text-white">Status</th>
                                            <th class="px-3 py-2 font-medium dark:text-white rounded-r-lg">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                                        @foreach($batterySerialNumbers as $index => $batterySn)
                                        @php
                                        $isActive = $batteryEndDate && $batteryEndDate->isFuture();
                                        $daysLeft = $isActive ? now()->diffInDays($batteryEndDate) : 0;
                                        $isExpiringSoon = $isActive && $daysLeft <= 30;
                                            $isClaimed=isset($claimedComponents['battery_' . $batterySn]);
                                            $claimInfo=$isClaimed ? $claimedComponents['battery_' . $batterySn] : null;
                                            @endphp
                                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                                            <td class="px-3 py-2 text-gray-500 dark:text-gray-400">{{ $index + 1 }}.</td>
                                            <td class="px-3 py-2 font-mono text-xs text-gray-700 dark:text-gray-300">{{ $batterySn }}</td>
                                            <td class="px-3 py-2 text-gray-600 dark:text-gray-400">
                                                {{ $batteryEndDate ? display_date($batteryEndDate, 'd M Y') : 'N/A' }}
                                            </td>
                                            <td class="px-3 py-2">
                                                @if($isClaimed)
                                                <span class="inline-flex items-center px-2 py-1 bg-purple-100 dark:bg-purple-900/30 text-purple-700 dark:text-purple-400 rounded-full text-xs font-medium">
                                                    <i class="fas fa-file-alt mr-1 text-xs"></i> Claimed
                                                </span>
                                                @elseif($isActive)
                                                @if($isExpiringSoon)
                                                <span class="inline-flex items-center px-2 py-1 bg-orange-100 dark:bg-orange-900/30 text-orange-700 dark:text-orange-400 rounded-full text-xs font-medium">
                                                    <i class="fas fa-clock mr-1 text-xs"></i> {{ $daysLeft }} days left
                                                </span>
                                                @else
                                                <span class="inline-flex items-center px-2 py-1 bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400 rounded-full text-xs font-medium">
                                                    <i class="fas fa-check-circle mr-1 text-xs"></i> Active
                                                </span>
                                                @endif
                                                @else
                                                <span class="inline-flex items-center px-2 py-1 bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-400 rounded-full text-xs font-medium">
                                                    <i class="fas fa-exclamation-circle mr-1 text-xs"></i> Expired
                                                </span>
                                                @endif
                                            </td>
                                            <td class="px-3 py-2">
                                                @if($isClaimed)
                                                <a href="{{ route('warranty.show', $claimInfo['claim_id']) }}"
                                                    class="text-xs text-purple-500 hover:underline inline-flex items-center">
                                                    <i class="fas fa-eye mr-1"></i> View Claim
                                                </a>
                                                @elseif($isActive)
                                                <a href="{{ route('warranty.create', ['bill_item_id' => $wItem->id, 'component' => 'battery', 'serial_number' => $batterySn]) }}"
                                                    class="text-xs text-primary-500 hover:underline inline-flex items-center">
                                                    <i class="fas fa-file-alt mr-1"></i> File Claim
                                                </a>
                                                @else
                                                <span class="text-xs text-gray-400">-</span>
                                                @endif
                                            </td>
                                            </tr>
                                            @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        @endif

                        @php
                        $hasMotor = $wItem->motor_warranty_duration && $wItem->motor_number;
                        $hasController = $wItem->controller_warranty_duration && $wItem->controller_number;
                        $hasConverter = $wItem->converter_warranty_duration && $wItem->converter_number;
                        @endphp

                        @if($hasMotor || $hasController || $hasConverter)
                        <div>
                            <div class="flex items-center space-x-2 mb-3">
                                <i class="fas fa-microchip text-purple-500"></i>
                                <h5 class="font-medium text-gray-800 dark:text-white">Other Components Warranty</h5>
                            </div>

                            <div class="overflow-x-auto">
                                <table class="w-full text-sm">
                                    <thead class="bg-gray-50 dark:bg-gray-700">
                                        <tr class="text-left text-gray-500 dark:text-gray-400">
                                            <th class="px-3 py-2 font-medium dark:text-white rounded-l-lg">#</th>
                                            <th class="px-3 py-2 font-medium dark:text-white">Component</th>
                                            <th class="px-3 py-2 font-medium dark:text-white">Serial/Number</th>
                                            <th class="px-3 py-2 font-medium dark:text-white">Duration</th>
                                            <th class="px-3 py-2 font-medium dark:text-white">Valid Until</th>
                                            <th class="px-3 py-2 font-medium dark:text-white">Status</th>
                                            <th class="px-3 py-2 font-medium dark:text-white rounded-r-lg">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                                        @php $counter = 1; @endphp

                                        <!-- Motor Row -->
                                        @if($hasMotor)
                                        @php
                                        $motorEndDate = $wItem->motor_warranty_end_date ? \Carbon\Carbon::parse($wItem->motor_warranty_end_date) : null;
                                        $motorIsActive = $motorEndDate && $motorEndDate->isFuture();
                                        $motorDaysLeft = $motorIsActive ? now()->diffInDays($motorEndDate) : 0;
                                        $motorIsExpiringSoon = $motorIsActive && $motorDaysLeft <= 30;
                                            $isMotorClaimed=isset($claimedComponents['motor']);
                                            $motorClaimInfo=$isMotorClaimed ? $claimedComponents['motor'] : null;
                                            @endphp
                                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                                            <td class="px-3 py-2 text-gray-500 dark:text-gray-400">{{ $counter++ }}.</td>
                                            <td class="px-3 py-2">
                                                <div class="flex items-center space-x-2">
                                                    <i class="fas fa-microchip text-purple-500"></i>
                                                    <span class="font-medium text-gray-800 dark:text-white">Motor</span>
                                                </div>
                                            </td>
                                            <td class="px-3 py-2 font-mono text-xs text-gray-700 dark:text-gray-300">{{ $wItem->motor_number }}</td>
                                            <td class="px-3 py-2 text-gray-600 dark:text-gray-400">{{ $wItem->motor_warranty_duration }} months</td>
                                            <td class="px-3 py-2 text-gray-600 dark:text-gray-400">
                                                {{ $motorEndDate ? display_date($motorEndDate, 'd M Y') : 'N/A' }}
                                            </td>
                                            <td class="px-3 py-2">
                                                @if($isMotorClaimed)
                                                <span class="inline-flex items-center px-2 py-1 bg-purple-100 dark:bg-purple-900/30 text-purple-700 dark:text-purple-400 rounded-full text-xs font-medium">
                                                    <i class="fas fa-file-alt mr-1 text-xs"></i> Claimed
                                                </span>
                                                @elseif($motorIsActive)
                                                @if($motorIsExpiringSoon)
                                                <span class="inline-flex items-center px-2 py-1 bg-orange-100 dark:bg-orange-900/30 text-orange-700 dark:text-orange-400 rounded-full text-xs font-medium">
                                                    <i class="fas fa-clock mr-1 text-xs"></i> {{ $motorDaysLeft }} days left
                                                </span>
                                                @else
                                                <span class="inline-flex items-center px-2 py-1 bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400 rounded-full text-xs font-medium">
                                                    <i class="fas fa-check-circle mr-1 text-xs"></i> Active
                                                </span>
                                                @endif
                                                @else
                                                <span class="inline-flex items-center px-2 py-1 bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-400 rounded-full text-xs font-medium">
                                                    <i class="fas fa-exclamation-circle mr-1 text-xs"></i> Expired
                                                </span>
                                                @endif
                                            </td>
                                            <td class="px-3 py-2">
                                                @if($isMotorClaimed)
                                                <a href="{{ route('warranty.show', $motorClaimInfo['claim_id']) }}"
                                                    class="text-xs text-purple-500 hover:underline inline-flex items-center">
                                                    <i class="fas fa-eye mr-1"></i> View Claim
                                                </a>
                                                @elseif($motorIsActive)
                                                <a href="{{ route('warranty.create', ['bill_item_id' => $wItem->id, 'component' => 'motor', 'serial_number' => $wItem->motor_number]) }}"
                                                    class="text-xs text-primary-500 hover:underline inline-flex items-center">
                                                    <i class="fas fa-file-alt mr-1"></i> File Claim
                                                </a>
                                                @else
                                                <span class="text-xs text-gray-400">-</span>
                                                @endif
                                            </td>
                                            </tr>
                                            @endif

                                            <!-- Controller Row -->
                                            @if($hasController)
                                            @php
                                            $controllerEndDate = $wItem->controller_warranty_end_date ? \Carbon\Carbon::parse($wItem->controller_warranty_end_date) : null;
                                            $controllerIsActive = $controllerEndDate && $controllerEndDate->isFuture();
                                            $controllerDaysLeft = $controllerIsActive ? now()->diffInDays($controllerEndDate) : 0;
                                            $controllerIsExpiringSoon = $controllerIsActive && $controllerDaysLeft <= 30;
                                                $isControllerClaimed=isset($claimedComponents['controller']);
                                                $controllerClaimInfo=$isControllerClaimed ? $claimedComponents['controller'] : null;
                                                @endphp
                                                <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                                                <td class="px-3 py-2 text-gray-500 dark:text-gray-400">{{ $counter++ }}.</td>
                                                <td class="px-3 py-2">
                                                    <div class="flex items-center space-x-2">
                                                        <i class="fas fa-gamepad text-indigo-500"></i>
                                                        <span class="font-medium text-gray-800 dark:text-white">Controller</span>
                                                    </div>
                                                </td>
                                                <td class="px-3 py-2 font-mono text-xs text-gray-700 dark:text-gray-300">{{ $wItem->controller_number }}</td>
                                                <td class="px-3 py-2 text-gray-600 dark:text-gray-400">{{ $wItem->controller_warranty_duration }} months</td>
                                                <td class="px-3 py-2 text-gray-600 dark:text-gray-400">
                                                    {{ $controllerEndDate ? display_date($controllerEndDate, 'd M Y') : 'N/A' }}
                                                </td>
                                                <td class="px-3 py-2">
                                                    @if($isControllerClaimed)
                                                    <span class="inline-flex items-center px-2 py-1 bg-purple-100 dark:bg-purple-900/30 text-purple-700 dark:text-purple-400 rounded-full text-xs font-medium">
                                                        <i class="fas fa-file-alt mr-1 text-xs"></i> Claimed
                                                    </span>
                                                    @elseif($controllerIsActive)
                                                    @if($controllerIsExpiringSoon)
                                                    <span class="inline-flex items-center px-2 py-1 bg-orange-100 dark:bg-orange-900/30 text-orange-700 dark:text-orange-400 rounded-full text-xs font-medium">
                                                        <i class="fas fa-clock mr-1 text-xs"></i> {{ $controllerDaysLeft }} days left
                                                    </span>
                                                    @else
                                                    <span class="inline-flex items-center px-2 py-1 bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400 rounded-full text-xs font-medium">
                                                        <i class="fas fa-check-circle mr-1 text-xs"></i> Active
                                                    </span>
                                                    @endif
                                                    @else
                                                    <span class="inline-flex items-center px-2 py-1 bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-400 rounded-full text-xs font-medium">
                                                        <i class="fas fa-exclamation-circle mr-1 text-xs"></i> Expired
                                                    </span>
                                                    @endif
                                                </td>
                                                <td class="px-3 py-2">
                                                    @if($isControllerClaimed)
                                                    <a href="{{ route('warranty.show', $controllerClaimInfo['claim_id']) }}"
                                                        class="text-xs text-purple-500 hover:underline inline-flex items-center">
                                                        <i class="fas fa-eye mr-1"></i> View Claim
                                                    </a>
                                                    @elseif($controllerIsActive)
                                                    <a href="{{ route('warranty.create', ['bill_item_id' => $wItem->id, 'component' => 'controller', 'serial_number' => $wItem->controller_number]) }}"
                                                        class="text-xs text-primary-500 hover:underline inline-flex items-center">
                                                        <i class="fas fa-file-alt mr-1"></i> File Claim
                                                    </a>
                                                    @else
                                                    <span class="text-xs text-gray-400">-</span>
                                                    @endif
                                                </td>
                                                </tr>
                                                @endif

                                                <!-- Converter Row -->
                                                @if($hasConverter)
                                                @php
                                                $converterEndDate = $wItem->converter_warranty_end_date ? \Carbon\Carbon::parse($wItem->converter_warranty_end_date) : null;
                                                $converterIsActive = $converterEndDate && $converterEndDate->isFuture();
                                                $converterDaysLeft = $converterIsActive ? now()->diffInDays($converterEndDate) : 0;
                                                $converterIsExpiringSoon = $converterIsActive && $converterDaysLeft <= 30;
                                                    $isConverterClaimed=isset($claimedComponents['converter']);
                                                    $converterClaimInfo=$isConverterClaimed ? $claimedComponents['converter'] : null;
                                                    @endphp
                                                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                                                    <td class="px-3 py-2 text-gray-500 dark:text-gray-400">{{ $counter++ }}.</td>
                                                    <td class="px-3 py-2">
                                                        <div class="flex items-center space-x-2">
                                                            <i class="fas fa-exchange-alt text-cyan-500"></i>
                                                            <span class="font-medium text-gray-800 dark:text-white">Converter</span>
                                                        </div>
                                                    </td>
                                                    <td class="px-3 py-2 font-mono text-xs text-gray-700 dark:text-gray-300">{{ $wItem->converter_number }}</td>
                                                    <td class="px-3 py-2 text-gray-600 dark:text-gray-400">{{ $wItem->converter_warranty_duration }} months</td>
                                                    <td class="px-3 py-2 text-gray-600 dark:text-gray-400">
                                                        {{ $converterEndDate ? display_date($converterEndDate, 'd M Y') : 'N/A' }}
                                                    </td>
                                                    <td class="px-3 py-2">
                                                        @if($isConverterClaimed)
                                                        <span class="inline-flex items-center px-2 py-1 bg-purple-100 dark:bg-purple-900/30 text-purple-700 dark:text-purple-400 rounded-full text-xs font-medium">
                                                            <i class="fas fa-file-alt mr-1 text-xs"></i> Claimed
                                                        </span>
                                                        @elseif($converterIsActive)
                                                        @if($converterIsExpiringSoon)
                                                        <span class="inline-flex items-center px-2 py-1 bg-orange-100 dark:bg-orange-900/30 text-orange-700 dark:text-orange-400 rounded-full text-xs font-medium">
                                                            <i class="fas fa-clock mr-1 text-xs"></i> {{ $converterDaysLeft }} days left
                                                        </span>
                                                        @else
                                                        <span class="inline-flex items-center px-2 py-1 bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400 rounded-full text-xs font-medium">
                                                            <i class="fas fa-check-circle mr-1 text-xs"></i> Active
                                                        </span>
                                                        @endif
                                                        @else
                                                        <span class="inline-flex items-center px-2 py-1 bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-400 rounded-full text-xs font-medium">
                                                            <i class="fas fa-exclamation-circle mr-1 text-xs"></i> Expired
                                                        </span>
                                                        @endif
                                                    </td>
                                                    <td class="px-3 py-2">
                                                        @if($isConverterClaimed)
                                                        <a href="{{ route('warranty.show', $converterClaimInfo['claim_id']) }}"
                                                            class="text-xs text-purple-500 hover:underline inline-flex items-center">
                                                            <i class="fas fa-eye mr-1"></i> View Claim
                                                        </a>
                                                        @elseif($converterIsActive)
                                                        <a href="{{ route('warranty.create', ['bill_item_id' => $wItem->id, 'component' => 'converter', 'serial_number' => $wItem->converter_number]) }}"
                                                            class="text-xs text-primary-500 hover:underline inline-flex items-center">
                                                            <i class="fas fa-file-alt mr-1"></i> File Claim
                                                        </a>
                                                        @else
                                                        <span class="text-xs text-gray-400">-</span>
                                                        @endif
                                                    </td>
                                                    </tr>
                                                    @endif
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        @endif
                    </div>

                    <!-- Warranty Terms -->
                    @if($wItem->warranty_terms)
                    <div class="mt-4 p-3 bg-gray-50 dark:bg-gray-700/50 rounded-lg">
                        <div class="flex items-start space-x-2">
                            <i class="fas fa-file-contract text-gray-400 mt-0.5 text-xs"></i>
                            <p class="text-xs text-gray-500 dark:text-gray-400">{{ $wItem->warranty_terms }}</p>
                        </div>
                    </div>
                    @endif
                </div>
                @endforeach
            </div>
            @endif

            <!-- Insurance Info -->
            @php
            $insuranceItems = $bill->items->filter(fn($item) => $item->has_insurance);
            @endphp
            @if($insuranceItems->count() > 0)
            <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-semibold text-gray-800 dark:text-white">
                        <i class="fas fa-shield-virus mr-2 text-blue-500"></i>Insurance Details
                    </h3>
                    <a href="{{ route('bills.insurance.details', $bill) }}"
                        class="inline-flex items-center px-3 py-1.5 text-sm bg-blue-50 dark:bg-blue-900/30 text-blue-600 dark:text-blue-400 rounded-lg hover:bg-blue-100 dark:hover:bg-blue-900/50 transition-colors">
                        <i class="fas fa-eye mr-2"></i> View Full Insurance Details
                    </a>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-gray-50 dark:bg-gray-700">
                            <tr class="text-left text-gray-500 dark:text-gray-400">
                                <th class="px-4 py-2 font-medium dark:text-white">Product</th>
                                <th class="px-4 py-2 font-medium">Policy #</th>
                                <th class="px-4 py-2 font-medium">Insurance Company</th>
                                <th class="px-4 py-2 font-medium">Type</th>
                                <th class="px-4 py-2 font-medium">Valid Until</th>
                                <th class="px-4 py-2 font-medium">Status</th>
                                <th class="px-4 py-2 font-medium"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                            @foreach($insuranceItems as $insItem)
                            @php
                            $isActive = $insItem->isInsuranceActive();
                            $daysRemaining = $insItem->insurance_days_remaining;

                            // Check if there's an existing insurance claim
                            $existingClaim = \App\Models\InsuranceClaim::where('bill_item_id', $insItem->id)
                            ->whereIn('status', ['pending', 'in_progress', 'approved'])
                            ->first();
                            $isClaimed = $existingClaim !== null;
                            @endphp
                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                                <td class="px-4 py-3 font-medium text-gray-800 dark:text-white">{{ $insItem->product_name }}</td>
                                <td class="px-4 py-3 text-gray-600 dark:text-gray-400 font-mono text-sm">{{ $insItem->policy_number ?? 'N/A' }}</td>
                                <td class="px-4 py-3 text-gray-600 dark:text-gray-400">{{ $insItem->insurance_company_name ?? 'N/A' }}</td>
                                <td class="px-4 py-3 text-gray-600 dark:text-gray-400">
                                    @php
                                    $typeLabels = [
                                    'comprehensive' => 'Comprehensive',
                                    'third_party' => 'Third Party',
                                    'collision' => 'Collision',
                                    'liability' => 'Liability',
                                    ];
                                    @endphp
                                    {{ $typeLabels[$insItem->insurance_type] ?? ucfirst($insItem->insurance_type ?? 'N/A') }}
                                </td>
                                <td class="px-4 py-3 text-gray-600 dark:text-gray-400">
                                    {{ $insItem->insurance_expiry_date ? display_date($insItem->insurance_expiry_date) : 'No Expiry' }}
                                    @if($isActive && $daysRemaining && $daysRemaining <= 30)
                                        <span class="ml-1 text-xs text-orange-500">({{ $daysRemaining }} days left)</span>
                                        @endif
                                </td>
                                <td class="px-4 py-3">
                                    @if($isClaimed)
                                    <span class="px-2 py-1 bg-purple-100 dark:bg-purple-900/30 text-purple-700 dark:text-purple-400 rounded-full text-xs font-medium">
                                        Claimed
                                    </span>
                                    @elseif($isActive)
                                    @if($daysRemaining && $daysRemaining <= 30)
                                        <span class="px-2 py-1 bg-orange-100 dark:bg-orange-900/30 text-orange-700 dark:text-orange-400 rounded-full text-xs font-medium">
                                        Expiring Soon
                                        </span>
                                        @else
                                        <span class="px-2 py-1 bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400 rounded-full text-xs font-medium">
                                            Active
                                        </span>
                                        @endif
                                        @else
                                        <span class="px-2 py-1 bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-400 rounded-full text-xs font-medium">
                                            Expired
                                        </span>
                                        @endif
                                </td>
                                <td class="px-4 py-3">
                                    @if($isClaimed && $existingClaim)
                                    <a href="{{ route('insurance.show', $existingClaim->id) }}"
                                        class="text-xs text-purple-500 hover:underline inline-flex items-center">
                                         View Claim
                                    </a>
                                    @elseif($isActive && !$isClaimed)
                                    <a href="{{ route('insurance.create', ['bill_item_id' => $insItem->id]) }}"
                                        class="text-xs text-primary-500 hover:underline inline-flex items-center">
                                         File Claim
                                    </a>
                                    @else
                                    <span class="text-xs text-gray-400">-</span>
                                    @endif
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
            @endif

            <!-- EMI Details -->
            @if($bill->has_emi && $bill->emi)
            <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-semibold text-gray-800 dark:text-white">
                        <i class="fas fa-calendar-alt mr-2 text-primary-500"></i>EMI Schedule
                    </h3>
                    <a href="{{ route('emis.show', $bill->emi) }}" class="inline-flex items-center px-3 py-1.5 text-sm bg-blue-50 dark:bg-blue-900/30 text-blue-600 dark:text-blue-400 rounded-lg hover:bg-blue-100 dark:hover:bg-blue-900/50 transition-colors">
                        <i class="fas fa-eye mr-2"></i> View Full EMI Details
                    </a>
                </div>

                <!-- EMI Summary -->
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 mb-4">
                    @if($bill->emi_down_payment > 0)
                    <div class="bg-purple-50 dark:bg-purple-900/20 rounded-lg p-3">
                        <span class="text-xs text-purple-600 dark:text-purple-400 block">Down Payment</span>
                        <span class="text-lg font-bold text-purple-700 dark:text-purple-300">Rs. {{ number_format($bill->emi_down_payment, 2) }}</span>
                    </div>
                    @endif
                    <div class="bg-gray-50 dark:bg-gray-700 rounded-lg p-3">
                        <span class="text-xs text-gray-500 dark:text-gray-400 block">Monthly EMI</span>
                        <span class="text-lg font-bold text-primary-500">Rs. {{ number_format($bill->emi->emi_amount, 2) }}</span>
                    </div>
                    <div class="bg-gray-50 dark:bg-gray-700 rounded-lg p-3">
                        <span class="text-xs text-gray-500 dark:text-gray-400 block">Remaining</span>
                        <span class="text-lg font-bold text-gray-800 dark:text-white">Rs. {{ number_format($bill->emi->total_remaining, 2) }}</span>
                    </div>
                    <div class="bg-gray-50 dark:bg-gray-700 rounded-lg p-3">
                        <span class="text-xs text-gray-500 dark:text-gray-400 block">Paid</span>
                        <span class="text-lg font-bold text-green-600">{{ $bill->emi->paid_installments }}/{{ $bill->emi->tenure_months }}</span>
                    </div>
                    <div class="bg-gray-50 dark:bg-gray-700 rounded-lg p-3">
                        <span class="text-xs text-gray-500 dark:text-gray-400 block">Status</span>
                        <span class="text-lg font-bold {{ $bill->emi->status === 'active' ? 'text-blue-600' : ($bill->emi->status === 'completed' ? 'text-green-600' : 'text-red-600') }}">
                            {{ ucfirst($bill->emi->status) }}
                        </span>
                    </div>
                </div>

                <!-- Progress Bar -->
                <div class="w-full bg-gray-200 dark:bg-gray-700 rounded-full h-2 mb-4">
                    <div class="bg-primary-500 h-2 rounded-full" style="width: {{ $bill->emi->progress_percentage }}%"></div>
                </div>
                <div class="text-xs text-gray-500 dark:text-gray-400 text-right">{{ $bill->emi->progress_percentage }}% complete</div>
            </div>
            @endif
        </div>

        <!-- Sidebar -->
        <div class="space-y-6">
            <!-- Payment Summary -->
            <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">Payment Summary</h3>
                <div class="space-y-4">
                    <div class="flex justify-between">
                        <span class="text-gray-600 dark:text-gray-400">Total Amount</span>
                        <span class="font-semibold">Rs. {{ number_format($bill->total_amount, 2) }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-600 dark:text-gray-400">Paid Amount</span>
                        <span class="font-semibold text-green-600">Rs. {{ number_format($bill->paid_amount, 2) }}</span>
                    </div>
                    <div class="border-t pt-4 flex justify-between">
                        <span class="font-medium text-gray-800 dark:text-white">Balance Due</span>
                        <span class="font-bold text-red-600">Rs. {{ number_format($bill->total_amount - $bill->paid_amount, 2) }}</span>
                    </div>
                </div>

                @if($bill->payment_status !== 'paid')
                <form action="{{ route('bills.payment', $bill) }}" method="POST" class="mt-6 space-y-3">
                    @csrf
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Record Payment</label>
                        <input type="number" name="amount" step="0.01" max="{{ $bill->total_amount - $bill->paid_amount }}"
                            class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                            placeholder="Enter amount">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Payment Method</label>
                        <select name="payment_method" class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                            <option value="cash">Cash</option>
                            <option value="bank_transfer">Bank Transfer</option>
                            <option value="card">Card</option>
                            <option value="esewa">eSewa</option>
                            <option value="khalti">Khalti</option>
                            <option value="cheque">Cheque</option>
                        </select>
                    </div>
                    <button type="submit" class="w-full px-4 py-2 bg-green-500 dark:bg-green-600 text-white rounded-lg hover:bg-green-600 dark:hover:bg-green-700 transition-colors">
                        <i class="fas fa-money-bill mr-2"></i> Record Payment
                    </button>
                </form>
                @endif
            </div>

            <!-- Bill Details -->
            <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">Bill Details</h3>
                <div class="space-y-3">
                    <div class="flex justify-between">
                        <span class="text-gray-600 dark:text-gray-400">Bill Number</span>
                        <span class="font-medium dark:text-white">{{ $bill->bill_number }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-600 dark:text-gray-400">Bill Date</span>
                        <span class="font-medium dark:text-white">{{ display_date($bill->bill_date) }}</span>
                    </div>
                    @if($bill->due_date)
                    <div class="flex justify-between">
                        <span class="text-gray-600 dark:text-gray-400">Due Date</span>
                        <span class="font-medium {{ $bill->due_date->isPast() && $bill->payment_status !== 'paid' ? 'text-red-600' : '' }}">
                            {{ display_date($bill->due_date) }}
                        </span>
                    </div>
                    @endif
                    <div class="flex justify-between">
                        <span class="text-gray-600 dark:text-gray-400">Items Count</span>
                        <span class="font-medium dark:text-white">{{ $bill->items->count() }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-600 dark:text-gray-400">Payment Facility</span>
                        <span class="font-medium dark:text-white">{{ ucfirst($bill->payment_facility ?? 'cash') }}</span>
                    </div>
                    @if($bill->payment_method_1 || $bill->payment_method_2 || $bill->payment_method_3)
                    <div class="flex justify-between">
                        <span class="text-gray-600 dark:text-gray-400">Payment Methods</span>
                        <span class="font-medium dark:text-white text-right">
                            {{ collect([$bill->payment_method_1, $bill->payment_method_2, $bill->payment_method_3])->filter()->map(fn($method) => ucfirst(str_replace('_', ' ', $method)))->join(', ') }}
                        </span>
                    </div>
                    @endif
                    @php
                    $paymentBreakdown = collect([
                    ['method' => $bill->payment_method_1, 'amount' => $bill->payment_amount_1],
                    ['method' => $bill->payment_method_2, 'amount' => $bill->payment_amount_2],
                    ['method' => $bill->payment_method_3, 'amount' => $bill->payment_amount_3],
                    ])->filter(fn ($entry) => $entry['method'] && $entry['amount'] !== null && $entry['amount'] !== '');
                    @endphp
                    @if($paymentBreakdown->isNotEmpty())
                    <div class="flex justify-between">
                        <span class="text-gray-600 dark:text-gray-400">Payment Breakdown</span>
                        <span class="font-medium dark:text-white text-right space-y-1">
                            @foreach($paymentBreakdown as $entry)
                            <span class="block">{{ ucfirst(str_replace('_', ' ', $entry['method'])) }}: Rs. {{ number_format((float) $entry['amount'], 2) }}</span>
                            @endforeach
                        </span>
                    </div>
                    @endif
                    @if($bill->payment_facility === 'finance')
                    <div class="flex justify-between">
                        <span class="text-gray-600 dark:text-gray-400">Down Payment</span>
                        <span class="font-medium dark:text-white">Rs. {{ number_format($bill->down_payment_amount ?? 0, 2) }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-600 dark:text-gray-400">Finance Amount</span>
                        <span class="font-medium dark:text-white">Rs. {{ number_format($bill->finance_amount ?? 0, 2) }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-600 dark:text-gray-400">Financed By</span>
                        <span class="font-medium dark:text-white">{{ $bill->financed_by ?: '-' }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-600 dark:text-gray-400">Interest Rate</span>
                        <span class="font-medium dark:text-white">{{ $bill->finance_interest_rate !== null ? number_format($bill->finance_interest_rate, 2) . '%' : '-' }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-600 dark:text-gray-400">Finance Period</span>
                        <span class="font-medium dark:text-white">{{ $bill->finance_period_months ? $bill->finance_period_months . ' months' : '-' }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-600 dark:text-gray-400">Monthly Installment</span>
                        <span class="font-medium dark:text-white">{{ $bill->monthly_installment !== null ? 'Rs. ' . number_format($bill->monthly_installment, 2) : '-' }}</span>
                    </div>
                    @endif
                </div>
            </div>

            <!-- Actions -->
            <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">Actions</h3>
                <div class="space-y-3">
                    <a href="{{ route('bills.duplicate', $bill) }}" class="flex items-center justify-center w-full px-4 py-2 border border-gray-200 dark:border-gray-600 text-gray-600 dark:text-gray-300 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                        <i class="fas fa-copy mr-2"></i> Duplicate Bill
                    </a>
                    @if($bill->status !== 'cancelled')
                    <button
                        type="button"
                        @click="window.dispatchEvent(new CustomEvent('open-cancel-modal', { detail: { billId: {{ $bill->id }}, billNumber: '{{ $bill->bill_number }}' } }))"
                        class="flex items-center justify-center w-full px-4 py-2 border border-orange-200 dark:border-orange-800 text-orange-600 rounded-lg hover:bg-orange-50 dark:hover:bg-orange-900/20 transition-colors">
                        <i class="fas fa-ban mr-2"></i> Cancel Bill
                    </button>
                    @else
                    <div class="bg-orange-50 dark:bg-orange-900/20 border border-orange-200 dark:border-orange-800 rounded-lg p-4">
                        <div class="flex items-start space-x-3">
                            <i class="fas fa-ban text-orange-600 dark:text-orange-400 mt-0.5"></i>
                            <div class="flex-1">
                                <p class="font-medium text-orange-900 dark:text-orange-300 mb-1">Bill Cancelled</p>
                                <p class="text-sm text-orange-800 dark:text-orange-400 mb-2">{{ $bill->cancelled_at ? $bill->cancelled_at->format('M d, Y h:i A') : '' }}</p>
                                <p class="text-sm text-gray-700 dark:text-gray-300"><strong>Reason:</strong></p>
                                <p class="text-sm text-gray-600 dark:text-gray-400 mt-1">{{ $bill->cancellation_reason }}</p>
                            </div>
                        </div>
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Cancel Bill Modal -->
    @include('components.cancel-bill-modal')
</div>
@endsection