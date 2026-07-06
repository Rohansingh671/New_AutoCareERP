@extends('layouts.app')

@section('title', 'Job Bill Details')

@section('content')
<div class="space-y-6" x-data="{ openDownloadModal: false }">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-white">Job Bill #{{ $job->bill_number }}</h1>
            <p class="text-gray-500 dark:text-gray-400">
                Created on {{ display_date($job->created_at) }}
                <span class="text-xs">(BS: {{ nepali_date($job->bill_date) }})</span>
            </p>
            @if($job->is_locked)
            <span class="inline-flex items-center px-2 py-1 mt-1 text-xs font-medium bg-orange-100 text-orange-700 dark:bg-orange-900/30 dark:text-orange-400 rounded-full">
                <i class="fas fa-lock mr-1"></i> Locked — Immutable
            </span>
            @endif
        </div>
        <div class="flex items-center space-x-3">
            <!-- Download PDF Button with Bottom Sheet -->
            @if($job->isEditable())
            <button type="button"
                @click="openDownloadModal = true"
                class="px-4 py-2 bg-green-500 dark:bg-green-600 text-white rounded-lg hover:bg-green-600 dark:hover:bg-green-700 transition-colors">
                <i class="fas fa-file-pdf mr-2"></i> Download PDF
                @if($job->print_count > 0)<span class="text-xs opacity-75">(#{{ $job->print_count }})</span>@endif
            </button>
            @endif

            @if($job->isEditable())
            <a href="{{ route('jobs.edit', $job) }}" class="px-4 py-2 bg-blue-500 dark:bg-blue-600 text-white rounded-lg hover:bg-blue-600 dark:hover:bg-blue-700 transition-colors">
                <i class="fas fa-edit mr-2"></i> Edit
            </a>
            @endif
            <a href="{{ route('jobs.index') }}" class="px-4 py-2 text-gray-600 hover:text-gray-800 dark:text-white">
                <i class="fas fa-arrow-left mr-2"></i> Back
            </a>
        </div>
    </div>

    <!-- Download PDF Bottom Sheet Modal -->
    <div x-show="openDownloadModal"
        x-cloak
        class="fixed inset-0 z-50 overflow-y-auto"
        aria-labelledby="modal-title"
        role="dialog"
        aria-modal="true">

        <!-- Overlay -->
        <div x-show="openDownloadModal"
            x-transition:enter="transition ease-out duration-300"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="transition ease-in duration-200"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            class="fixed inset-0 bg-gray-500 bg-opacity-75 dark:bg-gray-900 dark:bg-opacity-75 transition-opacity"
            @click="openDownloadModal = false">
        </div>

        <!-- Modal Panel -->
        <div class="fixed inset-0 z-10 overflow-y-auto">
            <div class="flex min-h-full items-end justify-center p-4 text-center sm:items-center sm:p-0">
                <div x-show="openDownloadModal"
                    x-transition:enter="transition ease-out duration-300"
                    x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                    x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                    x-transition:leave="transition ease-in duration-200"
                    x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                    x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                    class="relative transform overflow-hidden rounded-lg bg-white dark:bg-gray-800 px-4 pb-4 pt-5 text-left shadow-xl transition-all sm:my-8 sm:w-full sm:max-w-lg sm:p-6">

                    <div class="absolute right-0 top-0 hidden pr-4 pt-4 sm:block">
                        <button type="button"
                            @click="openDownloadModal = false"
                            class="rounded-md bg-white dark:bg-gray-800 text-gray-400 hover:text-gray-500 dark:hover:text-gray-300 focus:outline-none">
                            <span class="sr-only">Close</span>
                            <i class="fas fa-times text-xl"></i>
                        </button>
                    </div>

                    <div class="sm:flex sm:items-start">
                        <div class="mx-auto flex h-12 w-12 flex-shrink-0 items-center justify-center rounded-full bg-green-100 dark:bg-green-900/30 sm:mx-0 sm:h-10 sm:w-10">
                            <i class="fas fa-file-pdf text-green-600 dark:text-green-400 text-xl"></i>
                        </div>
                        <div class="mt-3 text-center sm:ml-4 sm:mt-0 sm:text-left w-full">
                            <h3 class="text-base font-semibold leading-6 text-gray-900 dark:text-white" id="modal-title">
                                Download Invoice
                            </h3>
                            <div class="mt-4 space-y-3">
                                <p class="text-sm text-gray-500 dark:text-gray-400">
                                    Choose the type of document you want to download:
                                </p>

                                <!-- Proforma Button - Full page reload -->
                                <a href="{{ route('jobs.proforma', $job) }}"
                                    @click="openDownloadModal = false"
                                    class="flex items-center justify-between w-full px-4 py-3 border border-gray-200 dark:border-gray-600 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                                    <div class="flex items-center">
                                        <i class="fas fa-file-invoice text-blue-500 text-lg mr-3"></i>
                                        <div>
                                            <p class="font-medium text-gray-800 dark:text-white">Proforma Invoice</p>
                                            <p class="text-xs text-gray-500 dark:text-gray-400">Generate and view proforma invoice</p>
                                        </div>
                                    </div>
                                    <i class="fas fa-chevron-right text-gray-400"></i>
                                </a>

                                <!-- Invoice Button - Full page reload -->
                                <a href="{{ route('jobs.invoice', $job) }}"
                                    @click="openDownloadModal = false"
                                    class="flex items-center justify-between w-full px-4 py-3 border border-gray-200 dark:border-gray-600 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                                    <div class="flex items-center">
                                        <i class="fas fa-file-invoice-dollar text-green-500 text-lg mr-3"></i>
                                        <div>
                                            <p class="font-medium text-gray-800 dark:text-white">Tax Invoice</p>
                                            <p class="text-xs text-gray-500 dark:text-gray-400">Generate and view tax invoice</p>
                                        </div>
                                    </div>
                                    <i class="fas fa-chevron-right text-gray-400"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Main Content -->
        <div class="lg:col-span-2 space-y-6">
            <!-- Customer & Vehicle Info Card -->
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden">
                <div class="p-6 border-b border-gray-100 dark:border-gray-700">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-lg font-semibold text-gray-800 dark:text-white">{{ $job->customer_name }}</h3>
                            @if($job->contact_number)
                            <p class="text-gray-500 dark:text-gray-400">{{ $job->contact_number }}</p>
                            @endif
                            @if($job->customer_vat)
                            <p class="text-sm text-gray-500 dark:text-gray-400"><span class="font-medium">PAN/VAT:</span> {{ $job->customer_vat }}</p>
                            @endif
                        </div>
                        <div class="flex items-center space-x-3">

                            <!-- Proforma Number (if exists) -->
                            @if($job->proforma_number)
                            <span class="px-3 py-2 bg-blue-100 dark:bg-blue-900/30 text-blue-700 dark:text-blue-400 rounded-full text-sm font-medium whitespace-nowrap">
                                <i class="fas fa-file-invoice mr-1"></i> {{ $job->proforma_number }}
                            </span>
                            @endif

                            <!-- Invoice Number (if exists) -->
                            @if($job->invoice_number)
                            <span class="px-3 py-2 bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400 rounded-full text-sm font-medium whitespace-nowrap">
                                <i class="fas fa-file-invoice-dollar mr-1"></i> {{ $job->invoice_number }}
                            </span>
                            @endif
                            <!-- Status Badge -->
                            @if($job->status === 'cancelled')
                            <span class="px-4 py-2 bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-400 rounded-full font-medium">Cancelled</span>
                            @elseif($job->payment_status === 'paid')
                            <span class="px-4 py-2 bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400 rounded-full font-medium">Paid</span>
                            @elseif($job->payment_status === 'partial')
                            <span class="px-4 py-2 bg-yellow-100 dark:bg-yellow-900/30 text-yellow-700 dark:text-yellow-400 rounded-full font-medium">Partial</span>
                            @else
                            <span class="px-4 py-2 bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-400 rounded-full font-medium">Unpaid</span>
                            @endif
                        </div>
                    </div>
                    @if($job->customer_address)
                    <p class="mt-2 text-gray-600 dark:text-gray-400">{{ $job->customer_address }}</p>
                    @endif
                </div>

                <!-- Vehicle Details -->
                <div class="p-6 border-b border-gray-100 dark:border-gray-700 bg-gray-50 dark:bg-gray-700/30">
                    <h4 class="text-sm font-semibold text-gray-700 dark:text-gray-300 mb-3">Vehicle Details</h4>
                    <div class="grid grid-cols-2 md:grid-cols-3 gap-4 text-sm">
                        <div>
                            <span class="text-gray-500 dark:text-gray-400 block text-xs">Registration No.</span>
                            <span class="font-medium text-gray-800 dark:text-white">{{ $job->register_number ?? '-' }}</span>
                        </div>
                        <div>
                            <span class="text-gray-500 dark:text-gray-400 block text-xs">Vehicle Brand</span>
                            <span class="font-medium text-gray-800 dark:text-white">{{ $job->vehicle_brand ?? '-' }}</span>
                        </div>
                        <div>
                            <span class="text-gray-500 dark:text-gray-400 block text-xs">Vehicle Model</span>
                            <span class="font-medium text-gray-800 dark:text-white">{{ $job->vehicle_model ?? '-' }}</span>
                        </div>
                        <div>
                            <span class="text-gray-500 dark:text-gray-400 block text-xs">Engine/Motor No.</span>
                            <span class="font-medium text-gray-800 dark:text-white">{{ $job->engine_number ?? '-' }}</span>
                        </div>
                        <div>
                            <span class="text-gray-500 dark:text-gray-400 block text-xs">VIN No.</span>
                            <span class="font-medium text-gray-800 dark:text-white">{{ $job->vin_number ?? '-' }}</span>
                        </div>
                        <div>
                            <span class="text-gray-500 dark:text-gray-400 block text-xs">Fuel/Battery Type</span>
                            <span class="font-medium text-gray-800 dark:text-white">{{ $job->fuel_battery_type ?? '-' }}</span>
                        </div>
                        @if($job->year)
                        <div>
                            <span class="text-gray-500 dark:text-gray-400 block text-xs">Year</span>
                            <span class="font-medium text-gray-800 dark:text-white">{{ $job->year }}</span>
                        </div>
                        @endif
                        @if($job->millage)
                        <div>
                            <span class="text-gray-500 dark:text-gray-400 block text-xs">Millage</span>
                            <span class="font-medium text-gray-800 dark:text-white">{{ $job->millage }} km</span>
                        </div>
                        @endif
                        @if($job->power_value)
                        <div>
                            <span class="text-gray-500 dark:text-gray-400 block text-xs">Power/Battery Level</span>
                            <span class="font-medium text-gray-800 dark:text-white">{{ $job->power_value }}%</span>
                        </div>
                        @endif
                    </div>
                </div>

                <!-- Items Table -->
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-gray-50 dark:bg-gray-700">
                            <tr class="text-left text-sm text-gray-500 dark:text-gray-400">
                                <th class="px-4 py-3 font-medium text-center dark:text-white">S. No</th>
                                <th class="px-4 py-3 font-medium dark:text-white">Type</th>
                                <th class="px-4 py-3 font-medium dark:text-white">Category & Product</th>
                                <th class="px-4 py-3 font-medium dark:text-white">HS Code</th>
                                <th class="px-4 py-3 font-medium text-center">Qty</th>
                                <th class="px-4 py-3 font-medium text-right">Rate Excl. VAT</th>
                                <th class="px-4 py-3 font-medium text-right">Amount</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                            @php $counter = 1; @endphp

                            {{-- Regular Items --}}
                            @foreach($job->items as $item)
                            <tr>
                                <td class="px-4 py-4 text-center text-gray-500 dark:text-gray-400">{{ $counter++ }}</td>
                                <td class="px-4 py-4">
                                    <span class="px-2 py-1 text-xs rounded-full bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-300">
                                        Product
                                    </span>
                                </td>
                                <td class="px-4 py-4">
                                    <p class="font-medium text-gray-800 dark:text-white">{{ $item->product_name }}</p>
                                    @if($item->category_name)
                                    <p class="text-xs text-gray-500 dark:text-gray-400">{{ $item->category_name }}</p>
                                    @endif
                                    @if($item->description)
                                    <p class="text-xs text-gray-400 mt-1">{{ $item->description }}</p>
                                    @endif
                                </td>
                                <td class="px-4 py-4 text-gray-600 dark:text-gray-400">{{ $item->hs_code ?: '—' }}</td>
                                <td class="px-4 py-4 text-center text-gray-600 dark:text-gray-400">{{ $item->quantity }}</td>
                                <td class="px-4 py-4 text-right text-gray-600 dark:text-gray-400">Rs. {{ number_format($item->unit_price, 2) }}</td>
                                <td class="px-4 py-4 text-right font-medium text-gray-800 dark:text-white">Rs. {{ number_format($item->total, 2) }}</td>
                            </tr>
                            @endforeach

                            {{-- Custom Items --}}
                            @foreach($job->customItems as $item)
                            <tr>
                                <td class="px-4 py-4 text-center text-gray-500 dark:text-gray-400">{{ $counter++ }}</td>
                                <td class="px-4 py-4">
                                    <span class="px-2 py-1 text-xs rounded-full bg-emerald-100 text-emerald-800 dark:bg-emerald-900/30 dark:text-emerald-300">
                                        Custom
                                    </span>
                                </td>
                                <td class="px-4 py-4">
                                    <p class="font-medium text-gray-800 dark:text-white">{{ $item->product_name }}</p>
                                    @if($item->category_name)
                                    <p class="text-xs text-gray-500 dark:text-gray-400">{{ $item->category_name }}</p>
                                    @endif
                                    @if($item->description)
                                    <p class="text-xs text-gray-400 mt-1">{{ $item->description }}</p>
                                    @endif
                                </td>
                                <td class="px-4 py-4 text-gray-600 dark:text-gray-400">{{ $item->hs_code ?: '—' }}</td>
                                <td class="px-4 py-4 text-center text-gray-600 dark:text-gray-400">{{ $item->quantity }}</td>
                                <td class="px-4 py-4 text-right text-gray-600 dark:text-gray-400">Rs. {{ number_format($item->unit_price, 2) }}</td>
                                <td class="px-4 py-4 text-right font-medium text-gray-800 dark:text-white">Rs. {{ number_format($item->total, 2) }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <!-- Totals -->
                @php
                $vatExemptAmount = 0;
                $taxableAmount = 0;

                // Calculate VAT exempt and taxable amounts from items
                foreach($job->items as $item) {
                $itemTaxRate = $item->tax_rate ?? ($job->vat_rate ?? 0);
                $isExempt = ((float) $itemTaxRate) === 0.0;
                $lineTotal = (float) $item->quantity * (float) $item->unit_price;

                if ($isExempt) {
                $vatExemptAmount += $lineTotal;
                } else {
                $taxableAmount += $lineTotal;
                }
                }

                // Also check custom items
                foreach($job->customItems as $item) {
                $itemTaxRate = $item->tax_rate ?? ($job->vat_rate ?? 0);
                $isExempt = ((float) $itemTaxRate) === 0.0;
                $lineTotal = (float) $item->quantity * (float) $item->unit_price;

                if ($isExempt) {
                $vatExemptAmount += $lineTotal;
                } else {
                $taxableAmount += $lineTotal;
                }
                }
                @endphp

                <div class="flex justify-end mt-4">
                    <div class="w-full max-w-sm space-y-2 text-sm px-4 pb-4">
                        <div class="flex justify-between">
                            <span class="text-gray-600 dark:text-gray-400">Total</span>
                            <span class="font-medium text-gray-800 dark:text-white">Rs. {{ number_format($job->subtotal, 2) }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-600 dark:text-gray-400">Discount</span>
                            <span class="font-medium text-gray-800 dark:text-white">Rs. {{ number_format($job->discount_amount ?? 0, 2) }}</span>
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
                            <span class="text-gray-600 dark:text-gray-400">VAT ({{ $job->vat_rate ?? 13 }}%)</span>
                            <span class="font-medium text-gray-800 dark:text-white">Rs. {{ number_format($job->tax_amount, 2) }}</span>
                        </div>
                        <div class="border-t border-gray-200 dark:border-gray-600 pt-3 flex justify-between text-base">
                            <span class="font-semibold text-gray-800 dark:text-white">Grand Amount</span>
                            <span class="font-bold text-primary-500">Rs. {{ number_format($job->total_amount, 2) }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Service Details -->
            @if($job->reported_defects || $job->completed_actions || $job->pending_defects || $job->inspection_report)
            <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">
                    <i class="fas fa-tools mr-2 text-primary-500"></i>Service Details
                </h3>
                <div class="space-y-4">
                    @if($job->reported_defects)
                    <div>
                        <h4 class="text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1">Reported Defects</h4>
                        <p class="text-gray-600 dark:text-gray-400">{{ $job->reported_defects }}</p>
                    </div>
                    @endif
                    @if($job->completed_actions)
                    <div>
                        <h4 class="text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1">Completed Actions</h4>
                        <p class="text-gray-600 dark:text-gray-400">{{ $job->completed_actions }}</p>
                    </div>
                    @endif
                    @if($job->pending_defects)
                    <div>
                        <h4 class="text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1">Pending Defects</h4>
                        <p class="text-gray-600 dark:text-gray-400">{{ $job->pending_defects }}</p>
                    </div>
                    @endif
                    @if($job->inspection_report)
                    <div>
                        <h4 class="text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1">Inspection Report</h4>
                        <p class="text-gray-600 dark:text-gray-400">{{ $job->inspection_report }}</p>
                    </div>
                    @endif
                </div>
            </div>
            @endif

            <!-- Staff Details -->
            @if($job->technician_name || $job->supervisor || $job->contact_person || $job->person_contact_number)
            <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">
                    <i class="fas fa-users mr-2 text-primary-500"></i>Staff & Contact Details
                </h3>
                <div class="grid grid-cols-2 gap-4">
                    @if($job->technician_name)
                    <div>
                        <span class="text-gray-500 dark:text-gray-400 block text-xs">Technician</span>
                        <span class="font-medium text-gray-800 dark:text-white">{{ $job->technician_name }}</span>
                    </div>
                    @endif
                    @if($job->supervisor)
                    <div>
                        <span class="text-gray-500 dark:text-gray-400 block text-xs">Supervisor</span>
                        <span class="font-medium text-gray-800 dark:text-white">{{ $job->supervisor }}</span>
                    </div>
                    @endif
                    @if($job->contact_person)
                    <div>
                        <span class="text-gray-500 dark:text-gray-400 block text-xs">Contact Person</span>
                        <span class="font-medium text-gray-800 dark:text-white">{{ $job->contact_person }}</span>
                    </div>
                    @endif
                    @if($job->person_contact_number)
                    <div>
                        <span class="text-gray-500 dark:text-gray-400 block text-xs">Person Contact No.</span>
                        <span class="font-medium text-gray-800 dark:text-white">{{ $job->person_contact_number }}</span>
                    </div>
                    @endif
                </div>
            </div>
            @endif

            <!-- Purpose -->
            @if($job->purpose)
            <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-3">Purpose</h3>
                <div class="flex flex-wrap gap-2">
                    @if(is_array($job->purpose))
                    @foreach($job->purpose as $purpose)
                    <span class="px-3 py-1 bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300 rounded-full text-sm">{{ $purpose }}</span>
                    @endforeach
                    @else
                    <p class="text-gray-600 dark:text-gray-400">{{ $job->purpose }}</p>
                    @endif
                </div>
            </div>
            @endif

            <!-- Notes -->
            @if($job->notes)
            <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-3">Notes</h3>
                <p class="text-gray-600 dark:text-gray-400 whitespace-pre-line">{{ $job->notes }}</p>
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
                        <span class="font-semibold">Rs. {{ number_format($job->total_amount, 2) }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-600 dark:text-gray-400">Paid Amount</span>
                        <span class="font-semibold text-green-600">Rs. {{ number_format($job->paid_amount, 2) }}</span>
                    </div>
                    <div class="border-t pt-4 flex justify-between">
                        <span class="font-medium text-gray-800 dark:text-white">Balance Due</span>
                        <span class="font-bold text-red-600">Rs. {{ number_format($job->total_amount - $job->paid_amount, 2) }}</span>
                    </div>
                </div>

                @if($job->payment_status !== 'paid' && $job->status !== 'cancelled')
                <form action="{{ route('jobs.payment', $job) }}" method="POST" class="mt-6 space-y-3">
                    @csrf
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Record Payment</label>
                        <input type="number" name="amount" step="0.01" max="{{ $job->total_amount - $job->paid_amount }}"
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
                        <span class="font-medium dark:text-white">{{ $job->bill_number }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-600 dark:text-gray-400">Bill Date</span>
                        <span class="font-medium dark:text-white">{{ display_date($job->bill_date) }}</span>
                    </div>
                    @if($job->due_date)
                    <div class="flex justify-between">
                        <span class="text-gray-600 dark:text-gray-400">Due Date</span>
                        <span class="font-medium {{ $job->due_date->isPast() && $job->payment_status !== 'paid' ? 'text-red-600' : '' }}">
                            {{ display_date($job->due_date) }}
                        </span>
                    </div>
                    @endif
                    <div class="flex justify-between">
                        <span class="text-gray-600 dark:text-gray-400">Regular Items</span>
                        <span class="font-medium dark:text-white">{{ $job->items->count() }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-600 dark:text-gray-400">Custom Items</span>
                        <span class="font-medium dark:text-white">{{ $job->customItems->count() }}</span>
                    </div>
                    @if($job->payment_method_1 || $job->payment_method_2 || $job->payment_method_3)
                    <div class="flex justify-between">
                        <span class="text-gray-600 dark:text-gray-400">Payment Methods</span>
                        <span class="font-medium dark:text-white text-right">
                            {{ collect([$job->payment_method_1, $job->payment_method_2, $job->payment_method_3])->filter()->map(fn($method) => ucfirst(str_replace('_', ' ', $method)))->join(', ') }}
                        </span>
                    </div>
                    @endif
                    @php
                    $paymentBreakdown = collect([
                    ['method' => $job->payment_method_1, 'amount' => $job->payment_amount_1],
                    ['method' => $job->payment_method_2, 'amount' => $job->payment_amount_2],
                    ['method' => $job->payment_method_3, 'amount' => $job->payment_amount_3],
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
                    @if($job->ticket)
                    <div class="flex justify-between">
                        <span class="text-gray-600 dark:text-gray-400">Ticket No.</span>
                        <span class="font-medium dark:text-white">
                            <a href="{{ route('tickets.show', $job->ticket) }}" class="text-primary-500 hover:underline">{{ $job->ticket->ticket_number }}</a>
                        </span>
                    </div>
                    @endif
                </div>
            </div>

            <!-- Actions -->
            <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">Actions</h3>
                <div class="space-y-3">
                    <a href="{{ route('jobs.duplicate', $job) }}" class="flex items-center justify-center w-full px-4 py-2 border border-gray-200 dark:border-gray-600 text-gray-600 dark:text-gray-300 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                        <i class="fas fa-copy mr-2"></i> Duplicate Bill
                    </a>
                    @if($job->status !== 'cancelled' && $job->isEditable())
                    <button
                        type="button"
                        @click="window.dispatchEvent(new CustomEvent('open-cancel-modal', { detail: { jobId: {{ $job->id }}, jobNumber: '{{ $job->bill_number }}' } }))"
                        class="flex items-center justify-center w-full px-4 py-2 border border-orange-200 dark:border-orange-800 text-orange-600 rounded-lg hover:bg-orange-50 dark:hover:bg-orange-900/20 transition-colors">
                        <i class="fas fa-ban mr-2"></i> Cancel Bill
                    </button>
                    @elseif($job->status === 'cancelled')
                    <div class="bg-orange-50 dark:bg-orange-900/20 border border-orange-200 dark:border-orange-800 rounded-lg p-4">
                        <div class="flex items-start space-x-3">
                            <i class="fas fa-ban text-orange-600 dark:text-orange-400 mt-0.5"></i>
                            <div class="flex-1">
                                <p class="font-medium text-orange-900 dark:text-orange-300 mb-1">Bill Cancelled</p>
                                <p class="text-sm text-orange-800 dark:text-orange-400 mb-2">{{ $job->cancelled_at ? $job->cancelled_at->format('M d, Y h:i A') : '' }}</p>
                                <p class="text-sm text-gray-700 dark:text-gray-300"><strong>Reason:</strong></p>
                                <p class="text-sm text-gray-600 dark:text-gray-400 mt-1">{{ $job->cancellation_reason }}</p>
                            </div>
                        </div>
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Cancel Bill Modal -->
    @include('components.cancel-job-modal')
</div>
@endsection