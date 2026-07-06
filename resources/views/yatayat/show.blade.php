@extends('layouts.app')

@section('title', 'Yatayat Registration Details')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-white">Yatayat Registration Details</h1>
            <p class="text-gray-500 dark:text-gray-400">View complete registration and permit information</p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('yatayat.edit', $productItemsYatayatInsurance) }}" class="inline-flex items-center px-4 py-2 text-sm bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-300 rounded-lg hover:bg-red-200 dark:hover:bg-red-900/50 transition-colors">
                <i class="fas fa-edit mr-2"></i> Edit Registration
            </a>
            <a href="{{ route('yatayat.index') }}" class="inline-flex items-center px-4 py-2 bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300 rounded-lg hover:bg-gray-200 dark:hover:bg-gray-600 transition-colors">
                <i class="fas fa-arrow-left mr-2"></i> Back
            </a>
        </div>
    </div>

    @php
    $registrationNumber = $productItemsYatayatInsurance->private_number ??
    $productItemsYatayatInsurance->public_number ??
    ($productItemsYatayatInsurance->temporary_number ? 'Temp: ' . $productItemsYatayatInsurance->temporary_number : 'N/A');
    $isActive = !$productItemsYatayatInsurance->temporary_expiry_date || \Carbon\Carbon::parse($productItemsYatayatInsurance->temporary_expiry_date)->isFuture();
    $daysRemaining = $isActive && $productItemsYatayatInsurance->temporary_expiry_date ?
    (int) round(\Carbon\Carbon::now()->diffInDays(\Carbon\Carbon::parse($productItemsYatayatInsurance->temporary_expiry_date), false)) : 0;
    @endphp

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="space-y-6">
            <!-- Registration Details -->
            <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4 flex items-center gap-2">
                    <i class="fas fa-id-card text-primary-500"></i> Registration Details
                </h3>
                <div class="space-y-3">
                    <div class="flex justify-between py-2 border-b border-gray-100 dark:border-gray-700">
                        <span class="text-gray-500 dark:text-gray-400">Registration Type:</span>
                        <span class="font-medium text-gray-800 dark:text-white">
                            @if($productItemsYatayatInsurance->private_number)
                            Private Vehicle
                            @elseif($productItemsYatayatInsurance->public_number)
                            Public Vehicle
                            @else
                            Temporary Registration
                            @endif
                        </span>
                    </div>
                    @if($productItemsYatayatInsurance->private_number)
                    <div class="flex justify-between py-2 border-b border-gray-100 dark:border-gray-700">
                        <span class="text-gray-500 dark:text-gray-400">Private Number:</span>
                        <span class="font-medium text-gray-800 dark:text-white">{{ $productItemsYatayatInsurance->private_number }}</span>
                    </div>
                    @endif
                    @if($productItemsYatayatInsurance->public_number)
                    <div class="flex justify-between py-2 border-b border-gray-100 dark:border-gray-700">
                        <span class="text-gray-500 dark:text-gray-400">Public Number:</span>
                        <span class="font-medium text-gray-800 dark:text-white">{{ $productItemsYatayatInsurance->public_number }}</span>
                    </div>
                    @endif
                    @if($productItemsYatayatInsurance->temporary_number)
                    <div class="flex justify-between py-2 border-b border-gray-100 dark:border-gray-700">
                        <span class="text-gray-500 dark:text-gray-400">Temporary Number:</span>
                        <span class="font-medium text-gray-800 dark:text-white">{{ $productItemsYatayatInsurance->temporary_number }}</span>
                    </div>
                    <div class="flex justify-between py-2 border-b border-gray-100 dark:border-gray-700">
                        <span class="text-gray-500 dark:text-gray-400">Temporary Issue Date:</span>
                        <span class="font-medium text-gray-800 dark:text-white">{{ display_date($productItemsYatayatInsurance->temporary_number_date, 'd M Y') }}</span>
                    </div>
                    @endif
                    <div class="flex justify-between py-2 border-b border-gray-100 dark:border-gray-700">
                        <span class="text-gray-500 dark:text-gray-400">Registration Date:</span>
                        <span class="font-medium text-gray-800 dark:text-white">{{ display_date($productItemsYatayatInsurance->registration_date, 'd M Y') }}</span>
                    </div>
                    <div class="flex justify-between py-2 border-b border-gray-100 dark:border-gray-700">
                        <span class="text-gray-500 dark:text-gray-400">Registration Office:</span>
                        <span class="font-medium text-gray-800 dark:text-white">{{ $productItemsYatayatInsurance->registration_office ?? 'N/A' }}</span>
                    </div>
                    <div class="flex justify-between py-2 border-b border-gray-100 dark:border-gray-700">
                        <span class="text-gray-500 dark:text-gray-400">Bluebook Number:</span>
                        <span class="font-medium text-gray-800 dark:text-white">{{ $productItemsYatayatInsurance->bluebook_number ?? 'N/A' }}</span>
                    </div>
                </div>
            </div>

            <!-- Tax & Compliance -->
            <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4 flex items-center gap-2">
                    <i class="fas fa-file-invoice-dollar text-primary-500"></i> Tax & Compliance
                </h3>
                <div class="space-y-3">
                    <div class="flex justify-between py-2 border-b border-gray-100 dark:border-gray-700">
                        <span class="text-gray-500 dark:text-gray-400">Tax Payment Status:</span>
                        <span>
                            @php
                            $taxColors = [
                            'paid' => 'text-green-600',
                            'unpaid' => 'text-red-600',
                            'exempt' => 'text-gray-600',
                            ];
                            $taxLabels = [
                            'paid' => 'Paid',
                            'unpaid' => 'Unpaid',
                            'exempt' => 'Exempt',
                            ];
                            @endphp
                            <span class="font-medium {{ $taxColors[$productItemsYatayatInsurance->tax_payment_status] ?? 'text-gray-600' }}">
                                {{ $taxLabels[$productItemsYatayatInsurance->tax_payment_status] ?? 'Not Set' }}
                            </span>
                        </span>
                    </div>
                    <div class="flex justify-between py-2 border-b border-gray-100 dark:border-gray-700">
                        <span class="text-gray-500 dark:text-gray-400">Renewal Date:</span>
                        <span class="font-medium text-gray-800 dark:text-white">{{ display_date($productItemsYatayatInsurance->renewal_date, 'd M Y') }}</span>
                    </div>
                    <div class="flex justify-between py-2 border-b border-gray-100 dark:border-gray-700">
                        <span class="text-gray-500 dark:text-gray-400">Fitness Certificate Date:</span>
                        <span class="font-medium text-gray-800 dark:text-white">{{ display_date($productItemsYatayatInsurance->fitness_date, 'd M Y') }}</span>
                    </div>
                    @if($productItemsYatayatInsurance->temporary_expiry_date)
                    <div class="flex justify-between py-2">
                        <span class="text-gray-500 dark:text-gray-400">Temporary Expiry Date:</span>
                        <span class="font-medium {{ $daysRemaining <= 0 ? 'text-red-600' : ($daysRemaining <= 30 ? 'text-orange-600' : 'text-green-600') }}">
                            {{ display_date($productItemsYatayatInsurance->temporary_expiry_date, 'd M Y') }}
                            @if($daysRemaining > 0 && $daysRemaining <= 30)
                                <span class="text-xs ml-1">(Expires in {{ $daysRemaining }} days)</span>
                        @elseif($daysRemaining <= 0)
                            <span class="text-xs ml-1">(Expired)</span>
                            @endif
                            </span>
                    </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- Right Column -->
        <div class="space-y-6">
            <!-- Vehicle Information -->
            @if($productItemsYatayatInsurance->product)
            <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4 flex items-center gap-2">
                    <i class="fas fa-car text-primary-500"></i> Vehicle Information
                </h3>
                <div class="space-y-3">
                    <div class="flex justify-between py-2 border-b border-gray-100 dark:border-gray-700">
                        <span class="text-gray-500 dark:text-gray-400">Vehicle Name:</span>
                        <span class="font-medium text-gray-800 dark:text-white">{{ $productItemsYatayatInsurance->product->name }}</span>
                    </div>
                    @if($productItemsYatayatInsurance->product->vehicle_model)
                    <div class="flex justify-between py-2 border-b border-gray-100 dark:border-gray-700">
                        <span class="text-gray-500 dark:text-gray-400">Model:</span>
                        <span class="font-medium text-gray-800 dark:text-white">{{ $productItemsYatayatInsurance->product->vehicle_model }}</span>
                    </div>
                    @endif
                    @if($productItemsYatayatInsurance->product->vehicle_type)
                    <div class="flex justify-between py-2 border-b border-gray-100 dark:border-gray-700">
                        <span class="text-gray-500 dark:text-gray-400">Vehicle Type:</span>
                        <span class="font-medium text-gray-800 dark:text-white">{{ ucfirst($productItemsYatayatInsurance->product->vehicle_type) }}</span>
                    </div>
                    @endif
                    @if($productItemsYatayatInsurance->product->color)
                    <div class="flex justify-between py-2 border-b border-gray-100 dark:border-gray-700">
                        <span class="text-gray-500 dark:text-gray-400">Color:</span>
                        <span class="font-medium text-gray-800 dark:text-white">{{ $productItemsYatayatInsurance->product->color }}</span>
                    </div>
                    @endif
                    @if($productItemsYatayatInsurance->product->chassis_number)
                    <div class="flex justify-between py-2 border-b border-gray-100 dark:border-gray-700">
                        <span class="text-gray-500 dark:text-gray-400">Chassis Number:</span>
                        <span class="font-medium text-gray-800 dark:text-white font-mono text-sm">{{ $productItemsYatayatInsurance->product->chassis_number }}</span>
                    </div>
                    @endif
                    @if($productItemsYatayatInsurance->product->motor_number)
                    <div class="flex justify-between py-2">
                        <span class="text-gray-500 dark:text-gray-400">Motor Number:</span>
                        <span class="font-medium text-gray-800 dark:text-white font-mono text-sm">{{ $productItemsYatayatInsurance->product->motor_number }}</span>
                    </div>
                    @endif
                </div>
                <div class="mt-4 pt-3 border-t border-gray-100 dark:border-gray-700">
                    <a href="{{ route('products.show', $productItemsYatayatInsurance->product) }}" class="text-primary-500 hover:text-primary-600 text-sm">
                        <i class="fas fa-external-link-alt mr-1"></i> View Full Product Details
                    </a>
                </div>
            </div>
            @endif

            <!-- Route Permit Details -->
            @if($productItemsYatayatInsurance->route_permit_details)
            <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4 flex items-center gap-2">
                    <i class="fas fa-route text-primary-500"></i> Route Permit Details
                </h3>
                <div class="prose dark:prose-invert max-w-none">
                    {!! nl2br(e($productItemsYatayatInsurance->route_permit_details)) !!}
                </div>
            </div>
            @endif

            <!-- Documents -->
            @php
            $documents = [
            'bluebook_copy' => ['name' => 'Bluebook Copy', 'icon' => 'fa-book', 'color' => 'blue'],
            'tax_receipt' => ['name' => 'Tax Receipt', 'icon' => 'fa-receipt', 'color' => 'green'],
            'registration_certificate' => ['name' => 'Registration Certificate', 'icon' => 'fa-certificate', 'color' => 'purple'],
            'route_permit_copy' => ['name' => 'Route Permit Copy', 'icon' => 'fa-route', 'color' => 'orange'],
            'number_plate_photo' => ['name' => 'Number Plate Photo', 'icon' => 'fa-image', 'color' => 'pink'],
            ];
            $hasDocuments = false;
            foreach ($documents as $field => $doc) {
            if ($productItemsYatayatInsurance->$field) {
            $hasDocuments = true;
            break;
            }
            }
            @endphp

            @if($hasDocuments)
            <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4 flex items-center gap-2">
                    <i class="fas fa-file-alt text-primary-500"></i> Documents
                </h3>
                <div class="grid grid-cols-1 gap-3">
                    @foreach($documents as $field => $doc)
                    @if($productItemsYatayatInsurance->$field)
                    <a href="{{ asset('storage/' . $productItemsYatayatInsurance->$field) }}" target="_blank"
                        class="flex items-center space-x-3 p-3 bg-gray-50 dark:bg-gray-700 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-600 transition-colors group">
                        <div class="w-10 h-10 bg-{{ $doc['color'] }}-100 dark:bg-{{ $doc['color'] }}-900/30 rounded-lg flex items-center justify-center">
                            <i class="fas {{ $doc['icon'] }} text-{{ $doc['color'] }}-600"></i>
                        </div>
                        <div class="flex-1">
                            <p class="text-sm font-medium text-gray-700 dark:text-gray-300">{{ $doc['name'] }}</p>
                            <p class="text-xs text-gray-500 dark:text-gray-400">Click to view/download</p>
                        </div>
                        <i class="fas fa-external-link-alt text-gray-400 group-hover:text-primary-500 transition-colors"></i>
                    </a>
                    @endif
                    @endforeach
                </div>
            </div>
            @endif
        </div>
    </div>
</div>
@endsection