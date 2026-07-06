@extends('layouts.app')

@section('title', $product->name)

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="flex items-center space-x-4">
            <a href="{{ route('products.index') }}" class="p-2 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg transition-colors">
                <i class="fas fa-arrow-left text-gray-600 dark:text-gray-400"></i>
            </a>
            <div>
                <h1 class="text-2xl font-bold text-gray-800 dark:text-white">{{ $product->name }}</h1>
                <p class="text-gray-500 dark:text-gray-400">SKU: {{ $product->sku }}</p>
            </div>
        </div>
        <div class="flex items-center space-x-3">
            <span class="px-3 py-1 text-sm font-medium rounded-full {{ $product->is_active ? 'bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400' : 'bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-400' }}">
                {{ $product->is_active ? 'Active' : 'Inactive' }}
            </span>
            <a href="{{ route('products.edit', $product) }}"
                class="px-4 py-2 border border-gray-200 dark:border-gray-600 text-gray-700 dark:text-gray-300 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                <i class="fas fa-edit mr-2"></i> Edit
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Left Column - Main Details -->
        <div class="lg:col-span-2 space-y-6">
            <!-- Product Info -->
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6">
                <div class="flex flex-col md:flex-row gap-6">
                    <!-- Product Image -->
                    <div class="flex-shrink-0">
                        @if($product->image)
                        <img src="{{ \Storage::url($product->image) }}" alt="{{ $product->name }}"
                            class="w-48 h-48 object-cover rounded-xl">
                        @else
                        <div class="w-48 h-48 bg-gray-100 dark:bg-gray-700 rounded-xl flex items-center justify-center">
                            <i class="fas fa-box text-gray-400 text-4xl"></i>
                        </div>
                        @endif
                    </div>

                    <!-- Product Details -->
                    <div class="flex-1 space-y-4">
                        <div>
                            <h2 class="text-xl font-bold text-gray-800 dark:text-white">{{ $product->name }}</h2>
                            @if($product->category)
                            <div class="mt-2">
                                {{-- Category breadcrumb trail --}}
                                @php $breadcrumb = $product->category->getBreadcrumb(); @endphp
                                <div class="flex items-center flex-wrap gap-1 text-sm">
                                    <i class="fas fa-folder-tree text-gray-400 mr-1"></i>
                                    @foreach($breadcrumb as $i => $crumb)
                                    @if($i > 0)
                                    <i class="fas fa-chevron-right text-gray-300 dark:text-gray-600 text-xs"></i>
                                    @endif
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium
                                            {{ $loop->last ? 'bg-primary-100 dark:bg-primary-900/30 text-primary-700 dark:text-primary-400' : 'bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300' }}">
                                        {{ $crumb->name }}
                                    </span>
                                    @endforeach
                                </div>
                            </div>
                            @endif
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <p class="text-sm text-gray-500 dark:text-gray-400">Sale Price</p>
                                <p class="text-2xl font-bold text-primary-500">Rs. {{ number_format($product->selling_price, 2) }}</p>
                            </div>
                            @if($product->purchase_price)
                            <div>
                                <p class="text-sm text-gray-500 dark:text-gray-400">Cost Price</p>
                                <p class="text-xl font-medium text-gray-700 dark:text-gray-300">Rs. {{ number_format($product->purchase_price, 2) }}</p>
                            </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <!-- Stock & Inventory -->
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">
                    <i class="fas fa-boxes mr-2 text-primary-500"></i>Stock & Inventory
                </h3>
                <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                    <div class="p-4 bg-gray-50 dark:bg-gray-700 rounded-lg text-center">
                        <p class="text-sm text-gray-500 dark:text-gray-400">Current Stock</p>
                        <p class="text-2xl font-bold {{ $product->stock_quantity <= 0 ? 'text-red-600' : ($product->stock_quantity <= $product->min_stock_level ? 'text-yellow-600' : 'text-gray-800') }}">
                            {{ $product->stock_quantity }}
                        </p>
                        <p class="text-xs text-gray-500 dark:text-gray-400">{{ $product->unit }}</p>
                    </div>
                    <div class="p-4 bg-gray-50 dark:bg-gray-700 rounded-lg text-center">
                        <p class="text-sm text-gray-500 dark:text-gray-400">Min Stock</p>
                        <p class="text-2xl font-bold text-gray-800 dark:text-white">{{ $product->min_stock_level }}</p>
                        <p class="text-xs text-gray-500 dark:text-gray-400">{{ $product->unit }}</p>
                    </div>
                    <div class="p-4 bg-gray-50 dark:bg-gray-700 rounded-lg text-center">
                        <p class="text-sm text-gray-500 dark:text-gray-400">Stock Value</p>
                        <p class="text-2xl font-bold text-gray-800 dark:text-white">Rs. {{ number_format($product->stock_quantity * $product->purchase_price, 2) }}</p>
                    </div>
                    <div class="p-4 bg-gray-50 dark:bg-gray-700 rounded-lg text-center">
                        <p class="text-sm text-gray-500 dark:text-gray-400">Potential Revenue</p>
                        <p class="text-2xl font-bold text-green-600">Rs. {{ number_format($product->stock_quantity * $product->selling_price, 2) }}</p>
                    </div>
                </div>

                @if($product->stock_quantity <= $product->min_stock_level)
                    <div class="mt-4 p-4 bg-yellow-50 border border-yellow-200 rounded-lg flex items-center space-x-3">
                        <i class="fas fa-exclamation-triangle text-yellow-600"></i>
                        <div>
                            <p class="font-medium text-yellow-800">Low Stock Alert</p>
                            <p class="text-sm text-yellow-700">This product is running low on stock. Consider reordering soon.</p>
                        </div>
                    </div>
                    @endif
            </div>

            <!-- Product Description -->
            @if($product->description)
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">
                    <i class="fas fa-align-left mr-2 text-primary-500"></i>Description
                </h3>
                <div class="product-description text-gray-700 dark:text-gray-300 leading-relaxed">
                    {!! $product->description !!}
                </div>
            </div>
            @endif

            <!-- Recent Sales -->
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-100 dark:border-gray-700 flex items-center justify-between">
                    <h3 class="font-semibold text-gray-800 dark:text-white">
                        <i class="fas fa-chart-line mr-2 text-primary-500"></i>Recent Sales
                    </h3>
                    <span class="text-sm text-gray-500 dark:text-gray-400">Last 10 transactions</span>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-gray-50 dark:bg-gray-700">
                            <tr class="text-left text-sm text-gray-500 dark:text-gray-400">
                                <th class="px-6 py-3 font-medium dark:text-white">Date</th>
                                <th class="px-6 py-3 font-medium dark:text-white">Bill #</th>
                                <th class="px-6 py-3 font-medium dark:text-white">Customer</th>
                                <th class="px-6 py-3 font-medium text-right">Qty</th>
                                <th class="px-6 py-3 font-medium text-right">Price</th>
                                <th class="px-6 py-3 font-medium text-right">Total</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                            @forelse($recentSales as $sale)
                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                                <td class="px-6 py-4 text-gray-500 dark:text-gray-400">{{ display_date($sale->bill->bill_date) }}</td>
                                <td class="px-6 py-4">
                                    <a href="{{ route('bills.show', $sale->bill) }}" class="text-primary-500 hover:underline">
                                        {{ $sale->bill->bill_number }}
                                    </a>
                                </td>
                                <td class="px-6 py-4 text-gray-800 dark:text-white">{{ $sale->bill->customer_name }}</td>
                                <td class="px-6 py-4 text-right text-gray-600 dark:text-gray-400">{{ $sale->quantity }} {{ $product->unit }}</td>
                                <td class="px-6 py-4 text-right text-gray-600 dark:text-gray-400">Rs. {{ number_format($sale->price, 2) }}</td>
                                <td class="px-6 py-4 text-right font-medium text-gray-800 dark:text-white">Rs. {{ number_format($sale->total, 2) }}</td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="6" class="px-6 py-8 text-center text-gray-500 dark:text-gray-400">
                                    No sales recorded yet
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Warranty Information -->
            @if($product->has_warranty)
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">
                    <i class="fas fa-shield-alt mr-2 text-green-500"></i>Warranty Information
                </h3>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    @if($product->battery_warranty_duration)
                    <div class="p-4 bg-green-50 dark:bg-green-900/20 rounded-lg">
                        <p class="text-sm text-green-600 dark:text-green-400">BatteryDuration</p>
                        <p class="text-xl font-bold text-green-700 dark:text-green-300">{{ $product->battery_warranty_duration }} months</p>
                    </div>
                    @endif

                    @if($product->motor_warranty_duration)
                    <div class="p-4 bg-green-50 dark:bg-green-900/20 rounded-lg">
                        <p class="text-sm text-green-600 dark:text-green-400">Motor Duration</p>
                        <p class="text-xl font-bold text-green-700 dark:text-green-300">{{ $product->motor_warranty_duration }} months</p>
                    </div>
                    @endif

                    @if($product->controller_warranty_duration)
                    <div class="p-4 bg-green-50 dark:bg-green-900/20 rounded-lg">
                        <p class="text-sm text-green-600 dark:text-green-400">Controller Duration</p>
                        <p class="text-xl font-bold text-green-700 dark:text-green-300">{{ $product->controller_warranty_duration }} months</p>
                    </div>
                    @endif

                    @if($product->converter_warranty_duration)
                    <div class="p-4 bg-green-50 dark:bg-green-900/20 rounded-lg">
                        <p class="text-sm text-green-600 dark:text-green-400">Converter Duration</p>
                        <p class="text-xl font-bold text-green-700 dark:text-green-300">{{ $product->converter_warranty_duration }} months</p>
                    </div>
                    @endif
                    
                    <div class="p-4 bg-green-50 dark:bg-green-900/20 rounded-lg">
                        <p class="text-sm text-green-600 dark:text-green-400">Type</p>
                        <p class="text-xl font-bold text-green-700 dark:text-green-300">{{ ucfirst($product->warranty_type ?? 'N/A') }}</p>
                    </div>
                    <div class="p-4 bg-green-50 dark:bg-green-900/20 rounded-lg">
                        <p class="text-sm text-green-600 dark:text-green-400">Status</p>
                        <p class="text-xl font-bold text-green-700 dark:text-green-300">
                            <i class="fas fa-check-circle mr-1"></i> Active
                        </p>
                    </div>
                </div>
                @if($product->warranty_terms)
                <div class="mt-4 p-4 bg-gray-50 dark:bg-gray-700 rounded-lg">
                    <p class="text-sm font-medium text-gray-600 dark:text-gray-400 mb-2">Warranty Terms</p>
                    <p class="text-gray-700 dark:text-gray-300 whitespace-pre-line text-sm">{{ $product->warranty_terms }}</p>
                </div>
                @endif
            </div>
            @endif

            <!-- Yatayat Registration Information -->
            @if(isset($product_items_yatayat_insurance) && $product_items_yatayat_insurance && $product_items_yatayat_insurance->has_yatayat_registration)
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">
                    <i class="fas fa-car-side mr-2 text-blue-500"></i>Yatayat Registration Information
                </h3>

                @php
                $registrationNumber = $product_items_yatayat_insurance->private_number ??
                $product_items_yatayat_insurance->public_number ??
                ($product_items_yatayat_insurance->temporary_number ? 'Temp: ' . $product_items_yatayat_insurance->temporary_number : 'N/A');
                $isActive = !$product_items_yatayat_insurance->temporary_expiry_date || \Carbon\Carbon::parse($product_items_yatayat_insurance->temporary_expiry_date)->isFuture();
                $daysRemaining = $isActive && $product_items_yatayat_insurance->temporary_expiry_date ?
                (int) round(\Carbon\Carbon::now()->diffInDays(\Carbon\Carbon::parse($product_items_yatayat_insurance->temporary_expiry_date), false)) : 0;
                @endphp

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                    <div class="p-4 bg-blue-50 dark:bg-blue-900/20 rounded-lg">
                        <p class="text-sm text-blue-600 dark:text-blue-400">Registration Number</p>
                        <p class="text-lg font-bold text-blue-700 dark:text-blue-300 font-mono">{{ $registrationNumber }}</p>
                    </div>
                    <div class="p-4 bg-blue-50 dark:bg-blue-900/20 rounded-lg">
                        <p class="text-sm text-blue-600 dark:text-blue-400">Registration Date</p>
                        <p class="text-lg font-bold text-blue-700 dark:text-blue-300">{{ $product_items_yatayat_insurance->registration_date ? display_date($product_items_yatayat_insurance->registration_date, 'd M Y') : 'N/A' }}</p>
                    </div>
                    <div class="p-4 bg-blue-50 dark:bg-blue-900/20 rounded-lg">
                        <p class="text-sm text-blue-600 dark:text-blue-400">Registration Office</p>
                        <p class="text-lg font-bold text-blue-700 dark:text-blue-300">{{ $product_items_yatayat_insurance->registration_office ?? 'N/A' }}</p>
                    </div>
                    <div class="p-4 bg-blue-50 dark:bg-blue-900/20 rounded-lg">
                        <p class="text-sm text-blue-600 dark:text-blue-400">Bluebook Number</p>
                        <p class="text-lg font-bold text-blue-700 dark:text-blue-300 font-mono">{{ $product_items_yatayat_insurance->bluebook_number ?? 'N/A' }}</p>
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
                        @if($product_items_yatayat_insurance->temporary_expiry_date && $isActive)
                        <p class="text-xs {{ $daysRemaining <= 30 ? 'text-orange-500' : 'text-green-500' }} mt-1">{{ $daysRemaining }} days remaining</p>
                        @endif
                    </div>
                    <div class="p-4 bg-purple-50 dark:bg-purple-900/20 rounded-lg">
                        <p class="text-sm text-purple-600 dark:text-purple-400">Tax Payment Status</p>
                        <p class="text-xl font-bold text-purple-700 dark:text-purple-300">
                            @php
                            $taxLabels = ['paid' => 'Paid', 'unpaid' => 'Unpaid', 'exempt' => 'Exempt'];
                            $taxColors = ['paid' => 'text-green-600', 'unpaid' => 'text-red-600', 'exempt' => 'text-gray-600'];
                            @endphp
                            <i class="fas {{ $product_items_yatayat_insurance->tax_payment_status == 'paid' ? 'fa-check-circle' : ($product_items_yatayat_insurance->tax_payment_status == 'unpaid' ? 'fa-times-circle' : 'fa-shield-alt') }} mr-1 {{ $taxColors[$product_items_yatayat_insurance->tax_payment_status] ?? 'text-gray-600' }}"></i>
                            {{ $taxLabels[$product_items_yatayat_insurance->tax_payment_status] ?? 'Not Set' }}
                        </p>
                    </div>
                    <div class="p-4 bg-indigo-50 dark:bg-indigo-900/20 rounded-lg">
                        <p class="text-sm text-indigo-600 dark:text-indigo-400">Registration Type</p>
                        <p class="text-xl font-bold text-indigo-700 dark:text-indigo-300">
                            @if($product_items_yatayat_insurance->private_number)
                            <i class="fas fa-user mr-1"></i> Private
                            @elseif($product_items_yatayat_insurance->public_number)
                            <i class="fas fa-bus mr-1"></i> Public
                            @else
                            <i class="fas fa-clock mr-1"></i> Temporary
                            @endif
                        </p>
                    </div>
                </div>

                @if($product_items_yatayat_insurance->route_permit_details)
                <div class="mt-4 p-4 bg-gray-50 dark:bg-gray-700 rounded-lg">
                    <p class="text-sm font-medium text-gray-600 dark:text-gray-400 mb-2">Route Permit Details</p>
                    <p class="text-gray-700 dark:text-gray-300 whitespace-pre-line text-sm">{{ $product_items_yatayat_insurance->route_permit_details }}</p>
                </div>
                @endif

                <div class="mt-4 flex justify-end">
                    <a href="{{ route('yatayat.show', $product_items_yatayat_insurance) }}" class="inline-flex items-center px-4 py-2 text-sm bg-blue-100 dark:bg-blue-900/30 text-blue-700 dark:text-blue-300 rounded-lg hover:bg-blue-200 dark:hover:bg-blue-900/50 transition-colors">
                        <i class="fas fa-eye mr-2"></i> View Full Registration Details
                    </a>
                </div>
            </div>
            @endif

            <!-- Vehicle Documents Section -->
            @php
            $hasAnyDocument = $product->bill_book || $product->customs_paper || $product->tax_invoice ||
            $product->warranty_card || $product->insurance_copy || $product->yatayat_documents ||
            ($product->service_history && count(json_decode($product->service_history, true) ?: []) > 0);
            @endphp
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">
                    <i class="fas fa-file mr-2 text-green-500"></i>Vehicle Documents
                </h3>
                @if($hasAnyDocument)
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <!-- Bill Book -->
                    @if($product->bill_book)
                    <div class="flex items-center justify-between p-3 bg-purple-50 dark:bg-purple-900/20 rounded-lg">
                        <div class="flex items-center gap-3">
                            <i class="fas fa-book text-purple-500 text-lg"></i>
                            <div>
                                <p class="text-sm font-medium text-gray-700 dark:text-gray-300">Bill Book</p>
                                <p class="text-xs text-gray-500 dark:text-gray-400">Vehicle document</p>
                            </div>
                        </div>
                        <a href="{{ asset('storage/' . $product->bill_book) }}" target="_blank"
                            class="px-3 py-1 bg-purple-100 dark:bg-purple-800/30 text-purple-700 dark:text-purple-300 rounded-md text-sm hover:bg-purple-200 transition-colors">
                            <i class="fas fa-eye mr-1"></i> View
                        </a>
                    </div>
                    @endif

                    <!-- Customs Paper -->
                    @if($product->customs_paper)
                    <div class="flex items-center justify-between p-3 bg-yellow-50 dark:bg-yellow-900/20 rounded-lg">
                        <div class="flex items-center gap-3">
                            <i class="fas fa-passport text-yellow-500 text-lg"></i>
                            <div>
                                <p class="text-sm font-medium text-gray-700 dark:text-gray-300">Customs Paper</p>
                                <p class="text-xs text-gray-500 dark:text-gray-400">Import/Export document</p>
                            </div>
                        </div>
                        <a href="{{ asset('storage/' . $product->customs_paper) }}" target="_blank"
                            class="px-3 py-1 bg-yellow-100 dark:bg-yellow-800/30 text-yellow-700 dark:text-yellow-300 rounded-md text-sm hover:bg-yellow-200 transition-colors">
                            <i class="fas fa-eye mr-1"></i> View
                        </a>
                    </div>
                    @endif

                    <!-- Tax Invoice -->
                    @if($product->tax_invoice)
                    <div class="flex items-center justify-between p-3 bg-red-50 dark:bg-red-900/20 rounded-lg">
                        <div class="flex items-center gap-3">
                            <i class="fas fa-file-invoice text-red-500 text-lg"></i>
                            <div>
                                <p class="text-sm font-medium text-gray-700 dark:text-gray-300">Tax Invoice</p>
                                <p class="text-xs text-gray-500 dark:text-gray-400">Tax document</p>
                            </div>
                        </div>
                        <a href="{{ asset('storage/' . $product->tax_invoice) }}" target="_blank"
                            class="px-3 py-1 bg-red-100 dark:bg-red-800/30 text-red-700 dark:text-red-300 rounded-md text-sm hover:bg-red-200 transition-colors">
                            <i class="fas fa-eye mr-1"></i> View
                        </a>
                    </div>
                    @endif

                    <!-- Warranty Card -->
                    @if($product->warranty_card)
                    <div class="flex items-center justify-between p-3 bg-green-50 dark:bg-green-900/20 rounded-lg">
                        <div class="flex items-center gap-3">
                            <i class="fas fa-shield-alt text-green-500 text-lg"></i>
                            <div>
                                <p class="text-sm font-medium text-gray-700 dark:text-gray-300">Warranty Card</p>
                                <p class="text-xs text-gray-500 dark:text-gray-400">Warranty document</p>
                            </div>
                        </div>
                        <a href="{{ asset('storage/' . $product->warranty_card) }}" target="_blank"
                            class="px-3 py-1 bg-green-100 dark:bg-green-800/30 text-green-700 dark:text-green-300 rounded-md text-sm hover:bg-green-200 transition-colors">
                            <i class="fas fa-eye mr-1"></i> View
                        </a>
                    </div>
                    @endif

                    <!-- Insurance Copy -->
                    @if($product->insurance_copy)
                    <div class="flex items-center justify-between p-3 bg-blue-50 dark:bg-blue-900/20 rounded-lg">
                        <div class="flex items-center gap-3">
                            <i class="fas fa-shield-heart text-blue-500 text-lg"></i>
                            <div>
                                <p class="text-sm font-medium text-gray-700 dark:text-gray-300">Insurance Copy</p>
                                <p class="text-xs text-gray-500 dark:text-gray-400">Insurance document</p>
                            </div>
                        </div>
                        <a href="{{ asset('storage/' . $product->insurance_copy) }}" target="_blank"
                            class="px-3 py-1 bg-blue-100 dark:bg-blue-800/30 text-blue-700 dark:text-blue-300 rounded-md text-sm hover:bg-blue-200 transition-colors">
                            <i class="fas fa-eye mr-1"></i> View
                        </a>
                    </div>
                    @endif

                    <!-- Yatayat Documents -->
                    @if($product->yatayat_documents)
                    <div class="flex items-center justify-between p-3 bg-indigo-50 dark:bg-indigo-900/20 rounded-lg">
                        <div class="flex items-center gap-3">
                            <i class="fas fa-truck-moving text-indigo-500 text-lg"></i>
                            <div>
                                <p class="text-sm font-medium text-gray-700 dark:text-gray-300">Yatayat Documents</p>
                                <p class="text-xs text-gray-500 dark:text-gray-400">Transport document</p>
                            </div>
                        </div>
                        <a href="{{ asset('storage/' . $product->yatayat_documents) }}" target="_blank"
                            class="px-3 py-1 bg-indigo-100 dark:bg-indigo-800/30 text-indigo-700 dark:text-indigo-300 rounded-md text-sm hover:bg-indigo-200 transition-colors">
                            <i class="fas fa-eye mr-1"></i> View
                        </a>
                    </div>
                    @endif
                </div>
                @endif

                <!-- Service History Documents -->
                @php
                $serviceHistory = $product->service_history ?? []; if (is_string($serviceHistory)) { $serviceHistory = json_decode($serviceHistory, true) ?: [];}
                @endphp
                @if(!empty($serviceHistory))
                <div class="mt-4">
                    <div class="flex items-center gap-2 mb-3">
                        <i class="fas fa-history text-orange-500"></i>
                        <p class="text-sm font-medium text-gray-700 dark:text-gray-300">Service History Documents</p>
                        <span class="text-xs text-gray-500 bg-gray-100 dark:bg-gray-700 px-2 py-0.5 rounded-full">{{ count($serviceHistory) }} files</span>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                        @foreach($serviceHistory as $index => $file)
                        <div class="flex items-center justify-between p-3 bg-orange-50 dark:bg-orange-900/20 rounded-lg">
                            <div class="flex items-center gap-3">
                                <i class="fas fa-file-pdf text-orange-500 text-lg"></i>
                                <div>
                                    <p class="text-sm font-medium text-gray-700 dark:text-gray-300">Service Record #{{ $loop->iteration }}</p>
                                    <p class="text-xs text-gray-500 dark:text-gray-400">
                                        {{ $product->getTruncatedFilename($file) }}
                                    </p>
                                </div>
                            </div>
                            <a href="{{ asset('storage/' . $file) }}" target="_blank"
                                class="px-3 py-1 bg-orange-100 dark:bg-orange-800/30 text-orange-700 dark:text-orange-300 rounded-md text-sm hover:bg-orange-200 transition-colors">
                                <i class="fas fa-eye mr-1"></i> View
                            </a>
                        </div>
                        @endforeach
                    </div>
                </div>
                @endif

                @if(!$hasAnyDocument && empty($serviceHistory))
                <div class="text-center py-6 text-gray-400 dark:text-gray-500">
                    <i class="fas fa-file-alt text-3xl mb-2"></i>
                    <p class="text-sm">No documents uploaded yet</p>
                </div>
                @endif
            </div>
        </div>

        <!-- Right Column -->
        <div class="space-y-6">
            <!-- Quick Stats -->
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">Product Details</h3>
                <div class="space-y-4">
                    @if($product->category)
                    <div class="flex justify-between items-center">
                        <span class="text-gray-500 dark:text-gray-400">Category</span>
                        <span class="font-medium text-gray-800 dark:text-white">{{ $product->category->name }}</span>
                    </div>
                    @endif

                    <div class="flex justify-between items-center">
                        <span class="text-gray-500 dark:text-gray-400">SKU</span>
                        <span class="font-medium text-gray-800 dark:text-white">{{ $product->sku }}</span>
                    </div>

                    @if($product->hsn_code || $product->hs_code)
                    <div class="flex justify-between items-center">
                        <span class="text-gray-500 dark:text-gray-400">HS Code</span>
                        <span class="font-medium text-gray-800 dark:text-white">{{ $product->hs_code ?? $product->hsn_code }}</span>
                    </div>
                    @endif

                    @if($product->barcode || $product->barcode)
                    <div class="flex justify-between items-center">
                        <span class="text-gray-500 dark:text-gray-400">Barcode</span>
                        <span class="font-medium text-gray-800 dark:text-white">{{ $product->barcode ?? $product->barcode }}</span>
                    </div>
                    @endif

                    <!-- Vehicle Details Section -->
                    @if($product->brand_name)
                    <div class="border-t border-gray-100 dark:border-gray-700 pt-3 mt-2">
                        <h4 class="text-sm font-semibold text-gray-700 dark:text-gray-300 mb-3">Vehicle Information</h4>
                        <div class="space-y-3">

                            @if($product->brand_name)
                            <div class="flex justify-between items-center">
                                <span class="text-gray-500 dark:text-gray-400 text-sm">Brand</span>
                                <span class="font-medium text-gray-800 dark:text-white text-sm">{{ $product->brand_name }}</span>
                            </div>
                            @endif

                            @if($product->color)
                            <div class="flex justify-between items-center">
                                <span class="text-gray-500 dark:text-gray-400 text-sm">Color</span>
                                <span class="font-medium text-gray-800 dark:text-white text-sm">
                                    <span class="inline-block w-3 h-3 rounded-full mr-1" style="background-color: {{ strtolower($product->color) }};"></span>
                                    {{ $product->color }}
                                </span>
                            </div>
                            @endif

                            @if($product->manufacturing_year)
                            <div class="flex justify-between items-center">
                                <span class="text-gray-500 dark:text-gray-400 text-sm">Manufacturing Year</span>
                                <span class="font-medium text-gray-800 dark:text-white text-sm">{{ $product->manufacturing_year }}</span>
                            </div>
                            @endif

                            @if($product->vehicle_capacity)
                            <div class="flex justify-between items-center">
                                <span class="text-gray-500 dark:text-gray-400 text-sm">Vehicle Capacity</span>
                                <span class="font-medium text-gray-800 dark:text-white text-sm">{{ $product->vehicle_capacity }}</span>
                            </div>
                            @endif

                            @if($product->battery_capacity)
                            <div class="flex justify-between items-center">
                                <span class="text-gray-500 dark:text-gray-400 text-sm">Battery Capacity</span>
                                <span class="font-medium text-gray-800 dark:text-white text-sm">{{ $product->battery_capacity }}</span>
                            </div>
                            @endif

                            @if($product->vehicle_status)
                            <div class="flex justify-between items-center">
                                <span class="text-gray-500 dark:text-gray-400 text-sm">Vehicle Status</span>
                                <span class="px-2 py-1 text-xs font-medium rounded-full 
                        @if($product->vehicle_status == 'in_stock') bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400
                        @elseif($product->vehicle_status == 'sold') bg-gray-100 dark:bg-gray-900/30 text-gray-700 dark:text-gray-400
                        @elseif($product->vehicle_status == 'reserved') bg-yellow-100 dark:bg-yellow-900/30 text-yellow-700 dark:text-yellow-400
                        @elseif($product->vehicle_status == 'service_center') bg-blue-100 dark:bg-blue-900/30 text-blue-700 dark:text-blue-400
                        @else bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-400
                        @endif">
                                    {{ ucfirst(str_replace('_', ' ', $product->vehicle_status)) }}
                                </span>
                            </div>
                            @endif
                        </div>
                    </div>
                    @endif

                    <!-- Chassis & Numbers Section -->
                    @if($product->chassis_number)
                    <div class="border-t border-gray-100 dark:border-gray-700 pt-3 mt-2">
                        <h4 class="text-sm font-semibold text-gray-700 dark:text-gray-300 mb-3">Identification Numbers</h4>
                        <div class="space-y-3">
                            @if($product->chassis_number)
                            <div class="flex justify-between items-center">
                                <span class="text-gray-500 dark:text-gray-400 text-sm">Chassis Number</span>
                                <span class="font-mono text-xs text-gray-800 dark:text-white">{{ $product->chassis_number }}</span>
                            </div>
                            @endif

                            @if($product->key_number)
                            <div class="flex justify-between items-center">
                                <span class="text-gray-500 dark:text-gray-400 text-sm">Key Number</span>
                                <span class="font-mono text-xs text-gray-800 dark:text-white">{{ $product->key_number }}</span>
                            </div>
                            @endif
                        </div>
                    </div>
                    @endif

                    <!-- Pricing & Stock Section -->
                    <div class="border-t border-gray-100 dark:border-gray-700 pt-3 mt-2">
                        <div class="space-y-3">
                            <div class="flex justify-between items-center">
                                <span class="text-gray-500 dark:text-gray-400">Unit</span>
                                <span class="font-medium text-gray-800 dark:text-white">{{ $product->unit }}</span>
                            </div>

                            <div class="flex justify-between items-center">
                                <span class="text-gray-500 dark:text-gray-400">Tax Rate</span>
                                <span class="font-medium text-gray-800 dark:text-white">{{ $product->tax_rate }}%</span>
                            </div>

                            <div class="flex justify-between items-center">
                                <span class="text-gray-500 dark:text-gray-400">VAT Type</span>
                                <span class="font-medium text-gray-800 dark:text-white">{{ ucfirst(str_replace('_', ' ', $product->vat_type ?? 'Taxable')) }}</span>
                            </div>

                            <div class="flex justify-between items-center">
                                <span class="text-gray-500 dark:text-gray-400">Stock Status</span>
                                <span class="px-2 py-1 text-xs font-medium rounded-full 
                        @if($product->stock_quantity > $product->min_stock_level) bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400
                        @elseif($product->stock_quantity > 0) bg-yellow-100 dark:bg-yellow-900/30 text-yellow-700 dark:text-yellow-400
                        @else bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-400
                        @endif">
                                    @if($product->stock_quantity > $product->min_stock_level) In Stock
                                    @elseif($product->stock_quantity > 0) Low Stock
                                    @else Out of Stock
                                    @endif
                                    ({{ $product->stock_quantity }} units)
                                </span>
                            </div>

                            <div class="flex justify-between items-center">
                                <span class="text-gray-500 dark:text-gray-400">Status</span>
                                <span class="px-2 py-1 text-xs font-medium rounded-full {{ $product->is_active ? 'bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400' : 'bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-400' }}">
                                    {{ $product->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </div>

                            @if($product->purchase_price && $product->selling_price)
                            <div class="flex justify-between items-center pt-2 border-t border-gray-100 dark:border-gray-700">
                                <span class="text-gray-500 dark:text-gray-400">Profit Margin</span>
                                <span class="font-medium text-green-600 dark:text-green-400">
                                    {{ number_format((($product->selling_price - $product->purchase_price) / $product->selling_price) * 100, 1) }}%
                                </span>
                            </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <!-- Sales Summary -->
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">Sales Summary</h3>
                <div class="space-y-4">
                    <div class="flex justify-between items-center">
                        <span class="text-gray-500 dark:text-gray-400">Total Sold</span>
                        <span class="font-medium text-gray-800 dark:text-white">{{ number_format($salesSummary['total_quantity']) }} {{ $product->unit }}</span>
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="text-gray-500 dark:text-gray-400">Total Revenue</span>
                        <span class="font-medium text-green-600">Rs. {{ number_format($salesSummary['total_revenue'], 2) }}</span>
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="text-gray-500 dark:text-gray-400">Orders Count</span>
                        <span class="font-medium text-gray-800 dark:text-white">{{ $salesSummary['orders_count'] }}</span>
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="text-gray-500 dark:text-gray-400">Avg. Qty/Order</span>
                        <span class="font-medium text-gray-800 dark:text-white">{{ number_format($salesSummary['avg_quantity'], 1) }}</span>
                    </div>
                </div>
            </div>

            <!-- Actions -->
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">Actions</h3>
                <div class="space-y-3">
                    <a href="{{ route('products.edit', $product) }}"
                        class="block w-full px-4 py-2 border border-gray-200 dark:border-gray-600 text-gray-700 dark:text-gray-300 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors text-center">
                        <i class="fas fa-edit mr-2"></i> Edit Product
                    </a>
                    <a href="{{ route('bills.create', ['product_id' => $product->id]) }}"
                        class="block w-full px-4 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors text-center">
                        <i class="fas fa-plus mr-2"></i> Create Bill with This Product
                    </a>
                    <form action="{{ route('products.destroy', $product) }}" method="POST">
                        @csrf
                        @method('DELETE')
                        <button type="submit"
                            onclick="return confirm('Are you sure you want to delete this product?')"
                            class="w-full px-4 py-2 border border-red-200 dark:border-red-800 text-red-600 rounded-lg hover:bg-red-50 dark:hover:bg-red-900/20 transition-colors">
                            <i class="fas fa-trash-alt mr-2"></i> Delete Product
                        </button>
                    </form>
                </div>
            </div>

            <!-- Created/Updated Info -->
            <div class="bg-gray-50 rounded-xl p-4 text-sm text-gray-500 dark:text-gray-400">
                <p>Created: {{ $product->created_at->format('M d, Y H:i') }}</p>
                <p>Updated: {{ $product->updated_at->format('M d, Y H:i') }}</p>
            </div>
        </div>
    </div>
</div>

@push('styles')
<style>
    .product-description h1 {
        font-size: 1.5em;
        font-weight: 700;
        margin: 0.5em 0;
    }

    .product-description h2 {
        font-size: 1.25em;
        font-weight: 600;
        margin: 0.5em 0;
    }

    .product-description h3 {
        font-size: 1.1em;
        font-weight: 600;
        margin: 0.5em 0;
    }

    .product-description p {
        margin: 0.4em 0;
    }

    .product-description ul {
        list-style: disc;
        padding-left: 1.5em;
        margin: 0.4em 0;
    }

    .product-description ol {
        list-style: decimal;
        padding-left: 1.5em;
        margin: 0.4em 0;
    }

    .product-description li {
        margin: 0.2em 0;
    }

    .product-description blockquote {
        border-left: 3px solid #d1d5db;
        padding-left: 1em;
        margin: 0.5em 0;
        color: #6b7280;
        font-style: italic;
    }

    .dark .product-description blockquote {
        border-color: #4b5563;
        color: #9ca3af;
    }

    .product-description strong {
        font-weight: 700;
    }

    .product-description em {
        font-style: italic;
    }

    .product-description a {
        color: #3b82f6;
        text-decoration: underline;
    }

    .product-description u {
        text-decoration: underline;
    }

    .product-description s {
        text-decoration: line-through;
    }

    /* Table styles for rich text descriptions */
    .product-description table {
        width: 100%;
        border-collapse: collapse;
        margin: 0.75em 0;
        font-size: 0.9em;
    }

    .product-description table th,
    .product-description table td {
        border: 1px solid #d1d5db;
        padding: 0.5em 0.75em;
        text-align: left;
    }

    .product-description table th {
        background-color: #f3f4f6;
        font-weight: 600;
    }

    .product-description table tr:nth-child(even) {
        background-color: #f9fafb;
    }

    .dark .product-description table th,
    .dark .product-description table td {
        border-color: #4b5563;
    }

    .dark .product-description table th {
        background-color: #374151;
    }

    .dark .product-description table tr:nth-child(even) {
        background-color: #1f2937;
    }
</style>
@endpush
@endsection