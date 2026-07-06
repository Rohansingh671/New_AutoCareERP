@extends('layouts.app')

@section('title', 'Sale Details - Bill #' . $bill->bill_number)

@section('content')
<div class="space-y-6">
    {{-- Header --}}
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-white">Sale #{{ $bill->bill_number }}</h1>
            <p class="text-gray-500 dark:text-gray-400 mt-1">
                Sale Details & Customer Information
            </p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('sales.index') }}"
                class="text-gray-500 hover:text-gray-700 dark:text-gray-400">
                <i class="fas fa-arrow-left mr-2"></i> Back
            </a>
        </div>
    </div>

    {{-- Tabs Navigation with Status Badges on the right --}}
    <div x-data="{ activeTab: 'customer' }" class="bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700 overflow-hidden">
        <div class="border-b border-gray-100 dark:border-gray-700 px-6">
            <div class="flex items-center justify-between">
                <nav class="flex space-x-6 -mb-px overflow-x-auto">
                    <button @click="activeTab = 'customer'"
                        :class="{ 'border-primary-500 text-primary-600 dark:text-primary-400': activeTab === 'customer', 'border-transparent text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-300': activeTab !== 'customer' }"
                        class="py-3 px-1 border-b-2 font-medium text-sm transition-colors whitespace-nowrap">
                        <i class="fas fa-user mr-2"></i> Customer Details
                    </button>
                    <button @click="activeTab = 'products'"
                        :class="{ 'border-primary-500 text-primary-600 dark:text-primary-400': activeTab === 'products', 'border-transparent text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-300': activeTab !== 'products' }"
                        class="py-3 px-1 border-b-2 font-medium text-sm transition-colors whitespace-nowrap">
                        <i class="fas fa-box mr-2"></i> Product Details ({{ $purchasedProducts->count() }})
                    </button>
                    <button @click="activeTab = 'bill'"
                        :class="{ 'border-primary-500 text-primary-600 dark:text-primary-400': activeTab === 'bill', 'border-transparent text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-300': activeTab !== 'bill' }"
                        class="py-3 px-1 border-b-2 font-medium text-sm transition-colors whitespace-nowrap">
                        <i class="fas fa-file-invoice mr-2"></i> Bill Details
                    </button>
                    @if(($warrantyData['active_warranties'] ?? collect())->count() > 0 || ($warrantyData['claims'] ?? collect())->count() > 0)
                    <button @click="activeTab = 'warranty'"
                        :class="{ 'border-primary-500 text-primary-600 dark:text-primary-400': activeTab === 'warranty', 'border-transparent text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-300': activeTab !== 'warranty' }"
                        class="py-3 px-1 border-b-2 font-medium text-sm transition-colors whitespace-nowrap">
                        <i class="fas fa-shield-alt mr-2"></i> Warranty Details
                    </button>
                    @endif
                    @if(($insuranceData['active_policies'] ?? collect())->count() > 0 || ($insuranceData['claims'] ?? collect())->count() > 0)
                    <button @click="activeTab = 'insurance'"
                        :class="{ 'border-primary-500 text-primary-600 dark:text-primary-400': activeTab === 'insurance', 'border-transparent text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-300': activeTab !== 'insurance' }"
                        class="py-3 px-1 border-b-2 font-medium text-sm transition-colors whitespace-nowrap">
                        <i class="fas fa-shield-heart mr-2"></i> Insurance Details
                    </button>
                    @endif
                </nav>

                {{-- Status Badges - Right Side --}}
                <div class="flex items-center gap-2 flex-wrap py-2">
                    @php
                    $statusBadge = $customer->status_badge ?? '<span class="px-2 py-1 text-xs rounded-full bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-300">Guest Customer</span>';
                    if(is_array($statusBadge)) {
                    $statusBadge = '<span class="px-2 py-1 text-xs rounded-full bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-300">Guest Customer</span>';
                    }
                    @endphp
                    {!! $statusBadge !!}
                    @if(isset($customer->is_active) && !$customer->is_active)
                    <span class="px-2 py-1 text-xs rounded-full bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-400">Inactive</span>
                    @endif
                    @if($bill->status === 'cancelled')
                    <span class="px-2 py-1 text-xs rounded-full bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-400">Cancelled</span>
                    @endif
                    @if($bill->is_locked)
                    <span class="inline-flex items-center px-2 py-1 text-xs font-medium bg-orange-100 text-orange-700 dark:bg-orange-900/30 dark:text-orange-400 rounded-full">
                        <i class="fas fa-lock mr-1"></i> Locked
                    </span>
                    @endif
                    @if($bill->payment_status === 'paid')
                    <span class="px-2 py-1 text-xs rounded-full bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-400">Paid</span>
                    @elseif($bill->payment_status === 'partial')
                    <span class="px-2 py-1 text-xs rounded-full bg-yellow-100 text-yellow-700 dark:bg-yellow-900/30 dark:text-yellow-400">Partial</span>
                    @else
                    <span class="px-2 py-1 text-xs rounded-full bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-400">Unpaid</span>
                    @endif
                </div>
            </div>
        </div>

        <div class="p-6">
            {{-- ==================== TAB 1: CUSTOMER DETAILS ==================== --}}
            <div x-show="activeTab === 'customer'" x-cloak>
                {{-- Customer Information Card --}}
                <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700 p-6 mb-6">
                    <h2 class="text-lg font-semibold text-gray-800 dark:text-white mb-4 flex items-center gap-2">
                        <i class="fas fa-user-circle text-primary-500"></i> Customer Information
                    </h2>
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                        <div>
                            <p class="text-xs text-gray-500 uppercase mb-1">Customer ID</p>
                            <p class="text-sm font-medium text-gray-800 dark:text-white">{{ $customer->customer_id ?? $customer->id ?? '-' }}</p>
                        </div>
                        <div>
                            <p class="text-xs text-gray-500 uppercase mb-1">Full Name</p>
                            <p class="text-sm font-medium text-gray-800 dark:text-white">{{ $customer->name ?? $bill->customer_name }}</p>
                        </div>
                        <div>
                            <p class="text-xs text-gray-500 uppercase mb-1">Type</p>
                            <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium {{ ($customer->type ?? 'individual') === 'business' ? 'bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-400' : 'bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-300' }}">
                                {{ ucfirst($customer->type ?? 'Individual') }}
                            </span>
                        </div>
                        <div>
                            <p class="text-xs text-gray-500 uppercase mb-1">Firm/Company Name</p>
                            <p class="text-sm font-medium text-gray-800 dark:text-white">{{ $customer->firm_name ?? '-' }}</p>
                        </div>
                        <div>
                            <p class="text-xs text-gray-500 uppercase mb-1">Father's Name</p>
                            <p class="text-sm font-medium text-gray-800 dark:text-white">{{ $customer->father_name ?? '-' }}</p>
                        </div>
                        <div>
                            <p class="text-xs text-gray-500 uppercase mb-1">Grandfather's Name</p>
                            <p class="text-sm font-medium text-gray-800 dark:text-white">{{ $customer->grandfather_name ?? '-' }}</p>
                        </div>
                        <div>
                            <p class="text-xs text-gray-500 uppercase mb-1">Spouse Name</p>
                            <p class="text-sm font-medium text-gray-800 dark:text-white">{{ $customer->spouse_name ?? '-' }}</p>
                        </div>
                        <div>
                            <p class="text-xs text-gray-500 uppercase mb-1">Date of Birth</p>
                            <p class="text-sm font-medium text-gray-800 dark:text-white">{{ isset($customer->date_of_birth) ? display_date($customer->date_of_birth) : '-' }}</p>
                        </div>
                        <div>
                            <p class="text-xs text-gray-500 uppercase mb-1">Gender</p>
                            <p class="text-sm font-medium text-gray-800 dark:text-white">{{ ucfirst($customer->gender ?? '-') }}</p>
                        </div>
                        <div>
                            <p class="text-xs text-gray-500 uppercase mb-1">Contact Number</p>
                            <p class="text-sm font-medium text-gray-800 dark:text-white">{{ $customer->phone ?? $bill->customer_phone ?? '-' }}</p>
                        </div>
                        <div>
                            <p class="text-xs text-gray-500 uppercase mb-1">Alternate Contact</p>
                            <p class="text-sm font-medium text-gray-800 dark:text-white">{{ $customer->alternate_contact_number ?? $bill->customer_alternate_contact_number ?? '-' }}</p>
                        </div>
                        <div>
                            <p class="text-xs text-gray-500 uppercase mb-1">Email</p>
                            <p class="text-sm font-medium text-gray-800 dark:text-white">{{ $customer->email ?? $bill->customer_email ?? '-' }}</p>
                        </div>
                    </div>
                </div>

                {{-- Address Information Card --}}
                <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700 p-6 mb-6">
                    <h2 class="text-lg font-semibold text-gray-800 dark:text-white mb-4 flex items-center gap-2">
                        <i class="fas fa-map-marker-alt text-primary-500"></i> Address Information
                    </h2>
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                        <div>
                            <p class="text-xs text-gray-500 uppercase mb-1">Present Address</p>
                            <p class="text-sm font-medium text-gray-800 dark:text-white">{{ $customer->present_address ?? $bill->customer_present_address ?? '-' }}</p>
                        </div>
                        <div>
                            <p class="text-xs text-gray-500 uppercase mb-1">Permanent Address</p>
                            <p class="text-sm font-medium text-gray-800 dark:text-white">{{ $customer->permanent_address ?? $bill->customer_permanent_address ?? '-' }}</p>
                        </div>
                        <div>
                            <p class="text-xs text-gray-500 uppercase mb-1">Short Address</p>
                            <p class="text-sm font-medium text-gray-800 dark:text-white">{{ $customer->address ?? $bill->customer_address ?? '-' }}</p>
                        </div>
                        <div>
                            <p class="text-xs text-gray-500 uppercase mb-1">Province</p>
                            <p class="text-sm font-medium text-gray-800 dark:text-white">{{ $customer->province ?? '-' }}</p>
                        </div>
                        <div>
                            <p class="text-xs text-gray-500 uppercase mb-1">District</p>
                            <p class="text-sm font-medium text-gray-800 dark:text-white">{{ $customer->district ?? '-' }}</p>
                        </div>
                        <div>
                            <p class="text-xs text-gray-500 uppercase mb-1">Municipality</p>
                            <p class="text-sm font-medium text-gray-800 dark:text-white">{{ $customer->municipality ?? '-' }}</p>
                        </div>
                        <div>
                            <p class="text-xs text-gray-500 uppercase mb-1">Ward No.</p>
                            <p class="text-sm font-medium text-gray-800 dark:text-white">{{ $customer->ward ?? '-' }}</p>
                        </div>
                    </div>
                </div>

                {{-- Professional Information Card --}}
                <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700 p-6 mb-6">
                    <h2 class="text-lg font-semibold text-gray-800 dark:text-white mb-4 flex items-center gap-2">
                        <i class="fas fa-briefcase text-primary-500"></i> Professional Information
                    </h2>
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                        <div>
                            <p class="text-xs text-gray-500 uppercase mb-1">Occupation</p>
                            <p class="text-sm font-medium text-gray-800 dark:text-white">{{ $customer->occupation ?? '-' }}</p>
                        </div>
                        <div>
                            <p class="text-xs text-gray-500 uppercase mb-1">Monthly Income</p>
                            <p class="text-sm font-medium text-gray-800 dark:text-white">{{ isset($customer->monthly_income) ? 'Rs. ' . number_format($customer->monthly_income, 2) : '-' }}</p>
                        </div>
                        <div>
                            <p class="text-xs text-gray-500 uppercase mb-1">Business Details</p>
                            <p class="text-sm font-medium text-gray-800 dark:text-white">{{ $customer->business_details ?? '-' }}</p>
                        </div>
                        <div>
                            <p class="text-xs text-gray-500 uppercase mb-1">PAN/VAT Number</p>
                            <p class="text-sm font-medium text-gray-800 dark:text-white">{{ $customer->tax_number ?? $bill->customer_tax_number ?? '-' }}</p>
                        </div>
                        <div>
                            <p class="text-xs text-gray-500 uppercase mb-1">Credit Limit</p>
                            <p class="text-sm font-medium text-gray-800 dark:text-white">Rs. {{ number_format($customer->credit_limit ?? 0, 2) }}</p>
                        </div>
                        <div>
                            <p class="text-xs text-gray-500 uppercase mb-1">Payment Terms</p>
                            <p class="text-sm font-medium text-gray-800 dark:text-white">{{ ($customer->payment_terms_days ?? 0) ? $customer->payment_terms_days . ' days' : '-' }}</p>
                        </div>
                        <div>
                            <p class="text-xs text-gray-500 uppercase mb-1">Opening Balance</p>
                            <p class="text-sm font-medium text-gray-800 dark:text-white">Rs. {{ number_format($customer->opening_balance ?? 0, 2) }}</p>
                        </div>
                        <div>
                            <p class="text-xs text-gray-500 uppercase mb-1">Notes</p>
                            <p class="text-sm font-medium text-gray-800 dark:text-white">{{ $customer->status_notes ?? '-' }}</p>
                        </div>
                    </div>
                </div>

                {{-- Citizenship Information Card --}}
                @if(($customer->citizenship_number ?? $bill->customer_citizenship_number) || ($customer->citizenship_issued_date ?? $bill->customer_citizenship_issued_date) || ($customer->citizenship_issued_location ?? $bill->customer_citizenship_issued_location) || ($customer->passport_number ?? null))
                <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700 p-6 mb-6">
                    <h2 class="text-lg font-semibold text-gray-800 dark:text-white mb-4 flex items-center gap-2">
                        <i class="fas fa-id-card text-primary-500"></i> Citizenship & Passport Information
                    </h2>
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                        <div>
                            <p class="text-xs text-gray-500 uppercase mb-1">Citizenship Number</p>
                            <p class="text-sm font-medium text-gray-800 dark:text-white">{{ $customer->citizenship_number ?? $bill->customer_citizenship_number ?? '-' }}</p>
                        </div>
                        <div>
                            <p class="text-xs text-gray-500 uppercase mb-1">Citizenship Issued Date</p>
                            <p class="text-sm font-medium text-gray-800 dark:text-white">{{ isset($customer->citizenship_issued_date) ? display_date($customer->citizenship_issued_date) : (isset($bill->customer_citizenship_issued_date) ? display_date($bill->customer_citizenship_issued_date) : '-') }}</p>
                        </div>
                        <div>
                            <p class="text-xs text-gray-500 uppercase mb-1">Issued Location</p>
                            <p class="text-sm font-medium text-gray-800 dark:text-white">{{ $customer->citizenship_issued_location ?? $bill->customer_citizenship_issued_location ?? '-' }}</p>
                        </div>
                        <div>
                            <p class="text-xs text-gray-500 uppercase mb-1">Passport Number</p>
                            <p class="text-sm font-medium text-gray-800 dark:text-white">{{ $customer->passport_number ?? '-' }}</p>
                        </div>
                    </div>
                </div>
                @endif

                {{-- Guarantor Information Card --}}
                @if(($customer->guarantor_name ?? null) || ($customer->guarantor_phone ?? null) || ($customer->guarantor_address ?? null))
                <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700 p-6 mb-6">
                    <h2 class="text-lg font-semibold text-gray-800 dark:text-white mb-4 flex items-center gap-2">
                        <i class="fas fa-handshake text-primary-500"></i> Guarantor Information
                    </h2>
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                        <div>
                            <p class="text-xs text-gray-500 uppercase mb-1">Guarantor Full Name</p>
                            <p class="text-sm font-medium text-gray-800 dark:text-white">{{ $customer->guarantor_name ?? '-' }}</p>
                        </div>
                        <div>
                            <p class="text-xs text-gray-500 uppercase mb-1">Mobile Number</p>
                            <p class="text-sm font-medium text-gray-800 dark:text-white">{{ $customer->guarantor_phone ?? '-' }}</p>
                        </div>
                        <div>
                            <p class="text-xs text-gray-500 uppercase mb-1">Address</p>
                            <p class="text-sm font-medium text-gray-800 dark:text-white">{{ $customer->guarantor_address ?? '-' }}</p>
                        </div>
                        <div>
                            <p class="text-xs text-gray-500 uppercase mb-1">Citizenship Number</p>
                            <p class="text-sm font-medium text-gray-800 dark:text-white">{{ $customer->guarantor_citizenship ?? '-' }}</p>
                        </div>
                        <div>
                            <p class="text-xs text-gray-500 uppercase mb-1">Relation With Customer</p>
                            <p class="text-sm font-medium text-gray-800 dark:text-white">{{ ucfirst($customer->guarantor_relation ?? '-') }}</p>
                        </div>
                        <div>
                            <p class="text-xs text-gray-500 uppercase mb-1">Occupation</p>
                            <p class="text-sm font-medium text-gray-800 dark:text-white">{{ $customer->guarantor_occupation ?? '-' }}</p>
                        </div>
                    </div>
                </div>
                @endif

                {{-- Documents Section --}}
                @php
                $hasDocuments = ($customer->customer_photo ?? false) || ($customer->citizenship_front ?? false) || ($customer->citizenship_back ?? false) ||
                ($customer->license_copy ?? false) || ($customer->pan_copy ?? false) || ($customer->passport_photo ?? false) ||
                ($customer->agreement_papers ?? false) || ($customer->finance_documents ?? false) || ($customer->cheque_copy ?? false) ||
                ($customer->land_documents ?? false) || ($customer->electricity_bill ?? false) || ($customer->billbook_copy ?? false) ||
                ($customer->jachpass_copy ?? false) || ($customer->insurance_copy ?? false) || ($customer->other_documents ?? false) ||
                ($customer->guarantor_citizenship_front ?? false) || ($customer->guarantor_citizenship_back ?? false) || ($customer->guarantor_photo ?? false);
                @endphp

                @if($hasDocuments)
                <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700 p-6">
                    <h2 class="text-lg font-semibold text-gray-800 dark:text-white mb-4 flex items-center gap-2">
                        <i class="fas fa-file-alt text-primary-500"></i> Documents
                    </h2>
                    <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-3">
                        @if($customer->customer_photo ?? false)
                        <a href="{{ Storage::url($customer->customer_photo) }}" target="_blank" class="flex items-center gap-2 p-2 bg-gray-50 dark:bg-gray-700/30 rounded-lg hover:bg-primary-50 dark:hover:bg-primary-900/20 transition-colors">
                            <i class="fas fa-image text-blue-500"></i>
                            <span class="text-sm text-gray-600 dark:text-gray-400">Customer Photo</span>
                        </a>
                        @endif
                        @if($customer->citizenship_front ?? false)
                        <a href="{{ Storage::url($customer->citizenship_front) }}" target="_blank" class="flex items-center gap-2 p-2 bg-gray-50 dark:bg-gray-700/30 rounded-lg hover:bg-primary-50 dark:hover:bg-primary-900/20 transition-colors">
                            <i class="fas fa-id-card text-green-500"></i>
                            <span class="text-sm text-gray-600 dark:text-gray-400">Citizenship Front</span>
                        </a>
                        @endif
                        @if($customer->citizenship_back ?? false)
                        <a href="{{ Storage::url($customer->citizenship_back) }}" target="_blank" class="flex items-center gap-2 p-2 bg-gray-50 dark:bg-gray-700/30 rounded-lg hover:bg-primary-50 dark:hover:bg-primary-900/20 transition-colors">
                            <i class="fas fa-id-card text-green-500"></i>
                            <span class="text-sm text-gray-600 dark:text-gray-400">Citizenship Back</span>
                        </a>
                        @endif
                        @if($customer->license_copy ?? false)
                        <a href="{{ Storage::url($customer->license_copy) }}" target="_blank" class="flex items-center gap-2 p-2 bg-gray-50 dark:bg-gray-700/30 rounded-lg hover:bg-primary-50 dark:hover:bg-primary-900/20 transition-colors">
                            <i class="fas fa-id-card text-yellow-500"></i>
                            <span class="text-sm text-gray-600 dark:text-gray-400">License Copy</span>
                        </a>
                        @endif
                        @if($customer->pan_copy ?? false)
                        <a href="{{ Storage::url($customer->pan_copy) }}" target="_blank" class="flex items-center gap-2 p-2 bg-gray-50 dark:bg-gray-700/30 rounded-lg hover:bg-primary-50 dark:hover:bg-primary-900/20 transition-colors">
                            <i class="fas fa-file-invoice text-purple-500"></i>
                            <span class="text-sm text-gray-600 dark:text-gray-400">PAN Copy</span>
                        </a>
                        @endif
                        @if($customer->passport_photo ?? false)
                        <a href="{{ Storage::url($customer->passport_photo) }}" target="_blank" class="flex items-center gap-2 p-2 bg-gray-50 dark:bg-gray-700/30 rounded-lg hover:bg-primary-50 dark:hover:bg-primary-900/20 transition-colors">
                            <i class="fas fa-passport text-indigo-500"></i>
                            <span class="text-sm text-gray-600 dark:text-gray-400">Passport Photo</span>
                        </a>
                        @endif
                        @if($customer->agreement_papers ?? false)
                        <a href="{{ Storage::url($customer->agreement_papers) }}" target="_blank" class="flex items-center gap-2 p-2 bg-gray-50 dark:bg-gray-700/30 rounded-lg hover:bg-primary-50 dark:hover:bg-primary-900/20 transition-colors">
                            <i class="fas fa-file-pdf text-red-500"></i>
                            <span class="text-sm text-gray-600 dark:text-gray-400">Agreement Papers</span>
                        </a>
                        @endif
                        @if($customer->finance_documents ?? false)
                        <a href="{{ Storage::url($customer->finance_documents) }}" target="_blank" class="flex items-center gap-2 p-2 bg-gray-50 dark:bg-gray-700/30 rounded-lg hover:bg-primary-50 dark:hover:bg-primary-900/20 transition-colors">
                            <i class="fas fa-chart-line text-orange-500"></i>
                            <span class="text-sm text-gray-600 dark:text-gray-400">Finance Documents</span>
                        </a>
                        @endif
                        @if($customer->cheque_copy ?? false)
                        <a href="{{ Storage::url($customer->cheque_copy) }}" target="_blank" class="flex items-center gap-2 p-2 bg-gray-50 dark:bg-gray-700/30 rounded-lg hover:bg-primary-50 dark:hover:bg-primary-900/20 transition-colors">
                            <i class="fas fa-money-check-alt text-teal-500"></i>
                            <span class="text-sm text-gray-600 dark:text-gray-400">Cheque Copy</span>
                        </a>
                        @endif
                        @if($customer->land_documents ?? false)
                        <a href="{{ Storage::url($customer->land_documents) }}" target="_blank" class="flex items-center gap-2 p-2 bg-gray-50 dark:bg-gray-700/30 rounded-lg hover:bg-primary-50 dark:hover:bg-primary-900/20 transition-colors">
                            <i class="fas fa-landmark text-emerald-500"></i>
                            <span class="text-sm text-gray-600 dark:text-gray-400">Land Documents</span>
                        </a>
                        @endif
                        @if($customer->electricity_bill ?? false)
                        <a href="{{ Storage::url($customer->electricity_bill) }}" target="_blank" class="flex items-center gap-2 p-2 bg-gray-50 dark:bg-gray-700/30 rounded-lg hover:bg-primary-50 dark:hover:bg-primary-900/20 transition-colors">
                            <i class="fas fa-bolt text-yellow-500"></i>
                            <span class="text-sm text-gray-600 dark:text-gray-400">Electricity Bill</span>
                        </a>
                        @endif
                        @if($customer->billbook_copy ?? false)
                        <a href="{{ Storage::url($customer->billbook_copy) }}" target="_blank" class="flex items-center gap-2 p-2 bg-gray-50 dark:bg-gray-700/30 rounded-lg hover:bg-primary-50 dark:hover:bg-primary-900/20 transition-colors">
                            <i class="fas fa-book text-blue-500"></i>
                            <span class="text-sm text-gray-600 dark:text-gray-400">BillBook Copy</span>
                        </a>
                        @endif
                        @if($customer->jachpass_copy ?? false)
                        <a href="{{ Storage::url($customer->jachpass_copy) }}" target="_blank" class="flex items-center gap-2 p-2 bg-gray-50 dark:bg-gray-700/30 rounded-lg hover:bg-primary-50 dark:hover:bg-primary-900/20 transition-colors">
                            <i class="fas fa-file-alt text-pink-500"></i>
                            <span class="text-sm text-gray-600 dark:text-gray-400">Jachpass Copy</span>
                        </a>
                        @endif
                        @if($customer->insurance_copy ?? false)
                        <a href="{{ Storage::url($customer->insurance_copy) }}" target="_blank" class="flex items-center gap-2 p-2 bg-gray-50 dark:bg-gray-700/30 rounded-lg hover:bg-primary-50 dark:hover:bg-primary-900/20 transition-colors">
                            <i class="fas fa-shield-alt text-cyan-500"></i>
                            <span class="text-sm text-gray-600 dark:text-gray-400">Insurance Copy</span>
                        </a>
                        @endif
                        @if($customer->guarantor_citizenship_front ?? false)
                        <a href="{{ Storage::url($customer->guarantor_citizenship_front) }}" target="_blank" class="flex items-center gap-2 p-2 bg-gray-50 dark:bg-gray-700/30 rounded-lg hover:bg-primary-50 dark:hover:bg-primary-900/20 transition-colors">
                            <i class="fas fa-id-card text-green-500"></i>
                            <span class="text-sm text-gray-600 dark:text-gray-400">Guarantor Citizenship Front</span>
                        </a>
                        @endif
                        @if($customer->guarantor_citizenship_back ?? false)
                        <a href="{{ Storage::url($customer->guarantor_citizenship_back) }}" target="_blank" class="flex items-center gap-2 p-2 bg-gray-50 dark:bg-gray-700/30 rounded-lg hover:bg-primary-50 dark:hover:bg-primary-900/20 transition-colors">
                            <i class="fas fa-id-card text-green-500"></i>
                            <span class="text-sm text-gray-600 dark:text-gray-400">Guarantor Citizenship Back</span>
                        </a>
                        @endif
                        @if($customer->guarantor_photo ?? false)
                        <a href="{{ Storage::url($customer->guarantor_photo) }}" target="_blank" class="flex items-center gap-2 p-2 bg-gray-50 dark:bg-gray-700/30 rounded-lg hover:bg-primary-50 dark:hover:bg-primary-900/20 transition-colors">
                            <i class="fas fa-user-circle text-purple-500"></i>
                            <span class="text-sm text-gray-600 dark:text-gray-400">Guarantor Photo</span>
                        </a>
                        @endif
                        @if($customer->other_documents)
                        @foreach($customer->other_documents as $index => $doc)
                        <a href="{{ Storage::url($doc) }}" target="_blank" class="flex items-center gap-2 p-2 bg-gray-50 dark:bg-gray-700/30 rounded-lg hover:bg-primary-50 dark:hover:bg-primary-900/20 transition-colors">
                            <i class="fas fa-file text-gray-500"></i>
                            <span class="text-sm text-gray-600 dark:text-gray-400">Other Document {{ $index + 1 }}</span>
                        </a>
                        @endforeach
                        @endif
                    </div>
                </div>
                @endif
            </div>

            {{-- ==================== TAB 2: PRODUCTS DETAILS ==================== --}}
            <div x-show="activeTab === 'products'" x-cloak>
                @forelse($purchasedProducts as $product)
                <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 mb-6 overflow-hidden">
                    {{-- Product Header --}}
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 p-6 border-b border-gray-100 dark:border-gray-700 bg-gradient-to-r from-gray-50 to-white dark:from-gray-800 dark:to-gray-800">
                        <div class="flex items-center space-x-4">
                            <div class="w-16 h-16 bg-gray-100 dark:bg-gray-700 rounded-xl flex items-center justify-center">
                                @if(isset($product->image) && $product->image)
                                <img src="{{ Storage::url($product->image) }}" alt="{{ $product->name }}" class="w-14 h-14 object-cover rounded-lg">
                                @else
                                <i class="fas fa-box text-gray-400 text-2xl"></i>
                                @endif
                            </div>
                            <div>
                                <h2 class="text-xl font-bold text-gray-800 dark:text-white">{{ $product->name }}</h2>
                                <p class="text-sm text-gray-500 dark:text-gray-400">SKU: {{ $product->sku ?? 'N/A' }}</p>
                                @if(isset($product->category) && $product->category)
                                <div class="mt-1">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-400">
                                        <i class="fas fa-folder-open mr-1 text-xs"></i> {{ is_object($product->category) ? $product->category->name : $product->category }}
                                    </span>
                                </div>
                                @endif
                            </div>
                        </div>
                        <div class="flex items-center space-x-3">
                            @if($product->has_warranty)
                            <span class="px-3 py-1 text-sm font-medium rounded-full bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400">
                                <i class="fas fa-shield-alt mr-1"></i> Warranty Included
                            </span>
                            @endif
                            @if(isset($product->stock_quantity))
                            <span class="px-3 py-1 text-sm font-medium rounded-full {{ $product->stock_quantity > 0 ? 'bg-blue-100 dark:bg-blue-900/30 text-blue-700 dark:text-blue-400' : 'bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-400' }}">
                                <i class="fas fa-boxes mr-1"></i> Stock: {{ $product->stock_quantity }}
                            </span>
                            @endif
                        </div>
                    </div>

                    {{-- Product Details Grid --}}
                    <div class="p-6">
                        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                            {{-- Left Column - Main Details (2/3 width) --}}
                            <div class="lg:col-span-2 space-y-6">
                                {{-- Pricing Information --}}
                                <div>
                                    <h3 class="text-md font-semibold text-gray-800 dark:text-white mb-3 flex items-center gap-2">
                                        <i class="fas fa-tag text-primary-500"></i> Pricing Information
                                    </h3>
                                    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                                        <div class="bg-gradient-to-br from-green-50 to-green-100 dark:from-green-900/20 dark:to-green-900/10 rounded-lg p-3 text-center">
                                            <p class="text-xs text-green-600 dark:text-green-400 uppercase mb-1">Sale Price</p>
                                            <p class="text-xl font-bold text-green-700 dark:text-green-300">Rs. {{ number_format($product->selling_price ?? 0, 2) }}</p>
                                        </div>
                                        @if(isset($product->purchase_price) && $product->purchase_price)
                                        <div class="bg-gradient-to-br from-gray-50 to-gray-100 dark:from-gray-700/30 dark:to-gray-700/10 rounded-lg p-3 text-center">
                                            <p class="text-xs text-gray-500 dark:text-gray-400 uppercase mb-1">Cost Price</p>
                                            <p class="text-xl font-medium text-gray-700 dark:text-gray-300">Rs. {{ number_format($product->purchase_price, 2) }}</p>
                                        </div>
                                        @endif
                                        @if(isset($product->selling_price) && isset($product->purchase_price) && $product->purchase_price > 0)
                                        <div class="bg-gradient-to-br from-purple-50 to-purple-100 dark:from-purple-900/20 dark:to-purple-900/10 rounded-lg p-3 text-center">
                                            <p class="text-xs text-purple-600 dark:text-purple-400 uppercase mb-1">Profit</p>
                                            <p class="text-xl font-bold text-purple-700 dark:text-purple-300">Rs. {{ number_format($product->selling_price - $product->purchase_price, 2) }}</p>
                                        </div>
                                        <div class="bg-gradient-to-br from-indigo-50 to-indigo-100 dark:from-indigo-900/20 dark:to-indigo-900/10 rounded-lg p-3 text-center">
                                            <p class="text-xs text-indigo-600 dark:text-indigo-400 uppercase mb-1">Margin</p>
                                            <p class="text-xl font-bold text-indigo-700 dark:text-indigo-300">{{ number_format((($product->selling_price - $product->purchase_price) / $product->selling_price) * 100, 1) }}%</p>
                                        </div>
                                        @endif
                                    </div>
                                </div>

                                {{-- Product Specifications --}}
                                <div>
                                    <h3 class="text-md font-semibold text-gray-800 dark:text-white mb-3 flex items-center gap-2">
                                        <i class="fas fa-microchip text-primary-500"></i> Product Specifications
                                    </h3>
                                    <div class="grid grid-cols-2 md:grid-cols-3 gap-3">
                                        @if(isset($product->brand_name) && $product->brand_name)
                                        <div class="bg-gray-50 dark:bg-gray-700/30 rounded-lg p-2">
                                            <p class="text-2xs text-gray-500 uppercase">Brand</p>
                                            <p class="text-sm font-medium text-gray-800 dark:text-white">{{ $product->brand_name }}</p>
                                        </div>
                                        @endif
                                        @if(isset($product->color) && $product->color)
                                        <div class="bg-gray-50 dark:bg-gray-700/30 rounded-lg p-2">
                                            <p class="text-2xs text-gray-500 uppercase">Color</p>
                                            <p class="text-sm font-medium text-gray-800 dark:text-white">
                                                <span class="inline-block w-3 h-3 rounded-full mr-1" style="background-color: {{ strtolower($product->color) }};"></span>
                                                {{ $product->color }}
                                            </p>
                                        </div>
                                        @endif
                                        @if(isset($product->unit) && $product->unit)
                                        <div class="bg-gray-50 dark:bg-gray-700/30 rounded-lg p-2">
                                            <p class="text-2xs text-gray-500 uppercase">Unit</p>
                                            <p class="text-sm font-medium text-gray-800 dark:text-white">{{ $product->unit }}</p>
                                        </div>
                                        @endif
                                        @if(isset($product->manufacturing_year) && $product->manufacturing_year)
                                        <div class="bg-gray-50 dark:bg-gray-700/30 rounded-lg p-2">
                                            <p class="text-2xs text-gray-500 uppercase">Manufacturing Year</p>
                                            <p class="text-sm font-medium text-gray-800 dark:text-white">{{ $product->manufacturing_year }}</p>
                                        </div>
                                        @endif
                                        @if(isset($product->vehicle_capacity) && $product->vehicle_capacity)
                                        <div class="bg-gray-50 dark:bg-gray-700/30 rounded-lg p-2">
                                            <p class="text-2xs text-gray-500 uppercase">Vehicle Capacity</p>
                                            <p class="text-sm font-medium text-gray-800 dark:text-white">{{ $product->vehicle_capacity }}</p>
                                        </div>
                                        @endif
                                        @if(isset($product->battery_capacity) && $product->battery_capacity)
                                        <div class="bg-gray-50 dark:bg-gray-700/30 rounded-lg p-2">
                                            <p class="text-2xs text-gray-500 uppercase">Battery Capacity</p>
                                            <p class="text-sm font-medium text-gray-800 dark:text-white">{{ $product->battery_capacity }}</p>
                                        </div>
                                        @endif
                                    </div>
                                </div>

                                {{-- Identification Numbers --}}
                                @if(isset($product->chassis_number) && $product->chassis_number)
                                <div>
                                    <h3 class="text-md font-semibold text-gray-800 dark:text-white mb-3 flex items-center gap-2">
                                        <i class="fas fa-qrcode text-primary-500"></i> Identification Numbers
                                    </h3>
                                    <div class="grid grid-cols-2 gap-3">
                                        <div class="bg-gray-50 dark:bg-gray-700/30 rounded-lg p-2">
                                            <p class="text-2xs text-gray-500 uppercase">Chassis Number</p>
                                            <p class="text-sm font-mono font-medium text-gray-800 dark:text-white break-all">{{ $product->chassis_number }}</p>
                                        </div>
                                        @if(isset($product->key_number) && $product->key_number)
                                        <div class="bg-gray-50 dark:bg-gray-700/30 rounded-lg p-2">
                                            <p class="text-2xs text-gray-500 uppercase">Key Number</p>
                                            <p class="text-sm font-mono font-medium text-gray-800 dark:text-white">{{ $product->key_number }}</p>
                                        </div>
                                        @endif
                                    </div>
                                </div>
                                @endif

                                {{-- Warranty Information --}}
                                @if($product->has_warranty)
                                <div class="bg-gradient-to-r from-green-50 to-emerald-50 dark:from-green-900/20 dark:to-emerald-900/20 rounded-xl p-4 border border-green-100 dark:border-green-800">
                                    <h3 class="text-md font-semibold text-gray-800 dark:text-white mb-3 flex items-center gap-2">
                                        <i class="fas fa-shield-alt text-green-500"></i> Warranty Coverage
                                    </h3>
                                    <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                                        @if(isset($product->battery_warranty_duration) && $product->battery_warranty_duration)
                                        <div class="bg-white dark:bg-gray-800 rounded-lg p-2 text-center">
                                            <i class="fas fa-car-battery text-green-500 mb-1 block"></i>
                                            <p class="text-2xs text-green-600 dark:text-green-400">Battery</p>
                                            <p class="text-sm font-bold text-green-700 dark:text-green-300">{{ $product->battery_warranty_duration }} mo</p>
                                        </div>
                                        @endif
                                        @if(isset($product->motor_warranty_duration) && $product->motor_warranty_duration)
                                        <div class="bg-white dark:bg-gray-800 rounded-lg p-2 text-center">
                                            <i class="fas fa-microchip text-green-500 mb-1 block"></i>
                                            <p class="text-2xs text-green-600 dark:text-green-400">Motor</p>
                                            <p class="text-sm font-bold text-green-700 dark:text-green-300">{{ $product->motor_warranty_duration }} mo</p>
                                        </div>
                                        @endif
                                        @if(isset($product->controller_warranty_duration) && $product->controller_warranty_duration)
                                        <div class="bg-white dark:bg-gray-800 rounded-lg p-2 text-center">
                                            <i class="fas fa-gamepad text-green-500 mb-1 block"></i>
                                            <p class="text-2xs text-green-600 dark:text-green-400">Controller</p>
                                            <p class="text-sm font-bold text-green-700 dark:text-green-300">{{ $product->controller_warranty_duration }} mo</p>
                                        </div>
                                        @endif
                                        @if(isset($product->converter_warranty_duration) && $product->converter_warranty_duration)
                                        <div class="bg-white dark:bg-gray-800 rounded-lg p-2 text-center">
                                            <i class="fas fa-exchange-alt text-green-500 mb-1 block"></i>
                                            <p class="text-2xs text-green-600 dark:text-green-400">Converter</p>
                                            <p class="text-sm font-bold text-green-700 dark:text-green-300">{{ $product->converter_warranty_duration }} mo</p>
                                        </div>
                                        @endif
                                    </div>
                                    @if(isset($product->warranty_type) && $product->warranty_type)
                                    <div class="mt-3 text-center">
                                        <span class="inline-flex items-center px-2 py-1 rounded text-xs font-medium bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400">
                                            <i class="fas fa-certificate mr-1"></i> {{ ucfirst($product->warranty_type) }} Warranty
                                        </span>
                                    </div>
                                    @endif
                                </div>
                                @endif

                                {{-- Yatayat Registration Information (Full Details) --}}
                                @if(isset($product->yatayat_registration) && $product->yatayat_registration && $product->yatayat_registration->has_yatayat_registration)
                                @php
                                $yatayat = $product->yatayat_registration;
                                $registrationNumber = $yatayat->private_number ??
                                $yatayat->public_number ??
                                ($yatayat->temporary_number ? 'Temp: ' . $yatayat->temporary_number : 'N/A');
                                $isActive = !$yatayat->temporary_expiry_date || \Carbon\Carbon::parse($yatayat->temporary_expiry_date)->isFuture();
                                $daysRemaining = $isActive && $yatayat->temporary_expiry_date ?
                                (int) round(\Carbon\Carbon::now()->diffInDays(\Carbon\Carbon::parse($yatayat->temporary_expiry_date), false)) : 0;
                                @endphp

                                <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 overflow-hidden shadow-sm">
                                    {{-- Header --}}
                                    <div class="px-5 py-4 border-b border-gray-200 dark:border-gray-700 bg-gradient-to-r from-blue-50 to-indigo-50 dark:from-blue-900/20 dark:to-indigo-900/20">
                                        <h3 class="text-base font-semibold text-gray-800 dark:text-white flex items-center gap-2">
                                            <i class="fas fa-car-side text-blue-600 dark:text-blue-400"></i>
                                            Yatayat Registration Details
                                        </h3>
                                    </div>

                                    <div class="p-5">
                                        {{-- Two Column Layout --}}
                                        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

                                            {{-- LEFT COLUMN: Registration Details --}}
                                            <div class="bg-gray-50 dark:bg-gray-700/30 rounded-lg p-4">
                                                <h4 class="text-sm font-semibold text-gray-700 dark:text-gray-300 flex items-center gap-2 mb-4 pb-2 border-b border-gray-200 dark:border-gray-600">
                                                    <i class="fas fa-id-card text-blue-500"></i>
                                                    Registration Details
                                                </h4>
                                                <div class="space-y-3">
                                                    {{-- Registration Type --}}
                                                    <div class="flex justify-between items-center">
                                                        <span class="text-sm font-medium text-gray-600 dark:text-gray-400">Registration Type</span>
                                                        <span class="text-sm font-semibold text-gray-800 dark:text-white">
                                                            @if($yatayat->private_number)
                                                            <span class="px-2 py-0.5 bg-blue-100 dark:bg-blue-900/30 text-blue-700 dark:text-blue-300 rounded">Private Vehicle</span>
                                                            @elseif($yatayat->public_number)
                                                            <span class="px-2 py-0.5 bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-300 rounded">Public Vehicle</span>
                                                            @else
                                                            <span class="px-2 py-0.5 bg-yellow-100 dark:bg-yellow-900/30 text-yellow-700 dark:text-yellow-300 rounded">Temporary Registration</span>
                                                            @endif
                                                        </span>
                                                    </div>

                                                    @if($yatayat->private_number)
                                                    <div class="flex justify-between items-center py-2 border-t border-gray-200 dark:border-gray-700">
                                                        <span class="text-sm font-medium text-gray-600 dark:text-gray-400">Private Number</span>
                                                        <span class="text-sm font-semibold text-gray-800 dark:text-white font-mono">{{ $yatayat->private_number }}</span>
                                                    </div>
                                                    @endif

                                                    @if($yatayat->public_number)
                                                    <div class="flex justify-between items-center py-2 border-t border-gray-200 dark:border-gray-700">
                                                        <span class="text-sm font-medium text-gray-600 dark:text-gray-400">Public Number</span>
                                                        <span class="text-sm font-semibold text-gray-800 dark:text-white font-mono">{{ $yatayat->public_number }}</span>
                                                    </div>
                                                    @endif

                                                    @if($yatayat->temporary_number)
                                                    <div class="flex justify-between items-center py-2 border-t border-gray-200 dark:border-gray-700">
                                                        <span class="text-sm font-medium text-gray-600 dark:text-gray-400">Temporary Number</span>
                                                        <span class="text-sm font-semibold text-gray-800 dark:text-white font-mono">{{ $yatayat->temporary_number }}</span>
                                                    </div>
                                                    <div class="flex justify-between items-center py-2 border-t border-gray-200 dark:border-gray-700">
                                                        <span class="text-sm font-medium text-gray-600 dark:text-gray-400">Temporary Issue Date</span>
                                                        <span class="text-sm font-medium text-gray-800 dark:text-white">{{ $yatayat->temporary_number_date ? display_date($yatayat->temporary_number_date, 'd M Y') : 'N/A' }}</span>
                                                    </div>
                                                    @endif

                                                    <div class="flex justify-between items-center py-2 border-t border-gray-200 dark:border-gray-700">
                                                        <span class="text-sm font-medium text-gray-600 dark:text-gray-400">Registration Date</span>
                                                        <span class="text-sm font-medium text-gray-800 dark:text-white">{{ $yatayat->registration_date ? display_date($yatayat->registration_date, 'd M Y') : 'N/A' }}</span>
                                                    </div>

                                                    <div class="flex justify-between items-center py-2 border-t border-gray-200 dark:border-gray-700">
                                                        <span class="text-sm font-medium text-gray-600 dark:text-gray-400">Registration Office</span>
                                                        <span class="text-sm font-medium text-gray-800 dark:text-white">{{ $yatayat->registration_office ?? 'N/A' }}</span>
                                                    </div>

                                                    <div class="flex justify-between items-center py-2 border-t border-gray-200 dark:border-gray-700">
                                                        <span class="text-sm font-medium text-gray-600 dark:text-gray-400">Bluebook Number</span>
                                                        <span class="text-sm font-semibold text-gray-800 dark:text-white font-mono">{{ $yatayat->bluebook_number ?? 'N/A' }}</span>
                                                    </div>
                                                </div>
                                            </div>

                                            {{-- RIGHT COLUMN: Tax & Compliance + Vehicle Information --}}
                                            <div class="space-y-4">
                                                {{-- Tax & Compliance Card --}}
                                                <div class="bg-gray-50 dark:bg-gray-700/30 rounded-lg p-4">
                                                    <h4 class="text-sm font-semibold text-gray-700 dark:text-gray-300 flex items-center gap-2 mb-4 pb-2 border-b border-gray-200 dark:border-gray-600">
                                                        <i class="fas fa-file-invoice-dollar text-blue-500"></i>
                                                        Tax & Compliance
                                                    </h4>
                                                    <div class="space-y-3">
                                                        <div class="flex justify-between items-center">
                                                            <span class="text-sm font-medium text-gray-600 dark:text-gray-400">Tax Payment Status</span>
                                                            <span>
                                                                @php
                                                                $taxColors = [
                                                                'paid' => 'bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-300',
                                                                'unpaid' => 'bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-300',
                                                                'exempt' => 'bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300',
                                                                ];
                                                                $taxLabels = [
                                                                'paid' => 'Paid',
                                                                'unpaid' => 'Unpaid',
                                                                'exempt' => 'Exempt',
                                                                ];
                                                                @endphp
                                                                <span class="px-2 py-1 text-xs font-semibold rounded-full {{ $taxColors[$yatayat->tax_payment_status] ?? 'bg-gray-100 text-gray-700' }}">
                                                                    {{ $taxLabels[$yatayat->tax_payment_status] ?? 'Not Set' }}
                                                                </span>
                                                            </span>
                                                        </div>

                                                        <div class="flex justify-between items-center py-2 border-t border-gray-200 dark:border-gray-700">
                                                            <span class="text-sm font-medium text-gray-600 dark:text-gray-400">Renewal Date</span>
                                                            <span class="text-sm font-medium text-gray-800 dark:text-white">{{ $yatayat->renewal_date ? display_date($yatayat->renewal_date, 'd M Y') : 'N/A' }}</span>
                                                        </div>

                                                        <div class="flex justify-between items-center py-2 border-t border-gray-200 dark:border-gray-700">
                                                            <span class="text-sm font-medium text-gray-600 dark:text-gray-400">Fitness Certificate Date</span>
                                                            <span class="text-sm font-medium text-gray-800 dark:text-white">{{ $yatayat->fitness_date ? display_date($yatayat->fitness_date, 'd M Y') : 'N/A' }}</span>
                                                        </div>

                                                        @if($yatayat->temporary_expiry_date)
                                                        <div class="flex justify-between items-center py-2 border-t border-gray-200 dark:border-gray-700">
                                                            <span class="text-sm font-medium text-gray-600 dark:text-gray-400">Temporary Expiry Date</span>
                                                            <span class="text-sm font-medium {{ $daysRemaining <= 0 ? 'text-red-600' : ($daysRemaining <= 30 ? 'text-orange-600' : 'text-green-600') }}">
                                                                {{ display_date($yatayat->temporary_expiry_date, 'd M Y') }}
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

                                                {{-- Vehicle Information Card --}}
                                                <div class="bg-gray-50 dark:bg-gray-700/30 rounded-lg p-4">
                                                    <h4 class="text-sm font-semibold text-gray-700 dark:text-gray-300 flex items-center gap-2 mb-4 pb-2 border-b border-gray-200 dark:border-gray-600">
                                                        <i class="fas fa-car text-blue-500"></i>
                                                        Vehicle Information
                                                    </h4>
                                                    <div class="space-y-3">
                                                        <div class="flex justify-between items-center">
                                                            <span class="text-sm font-medium text-gray-600 dark:text-gray-400">Vehicle Name</span>
                                                            <span class="text-sm font-semibold text-gray-800 dark:text-white">{{ $yatayat->product->name }}</span>
                                                        </div>

                                                        @if($yatayat->product->vehicle_model)
                                                        <div class="flex justify-between items-center py-2 border-t border-gray-200 dark:border-gray-700">
                                                            <span class="text-sm font-medium text-gray-600 dark:text-gray-400">Model</span>
                                                            <span class="text-sm font-medium text-gray-800 dark:text-white">{{ $yatayat->product->vehicle_model }}</span>
                                                        </div>
                                                        @endif

                                                        @if($yatayat->product->vehicle_type)
                                                        <div class="flex justify-between items-center py-2 border-t border-gray-200 dark:border-gray-700">
                                                            <span class="text-sm font-medium text-gray-600 dark:text-gray-400">Vehicle Type</span>
                                                            <span class="text-sm font-medium text-gray-800 dark:text-white">{{ ucfirst($yatayat->product->vehicle_type) }}</span>
                                                        </div>
                                                        @endif

                                                        @if($yatayat->product->chassis_number)
                                                        <div class="flex justify-between items-center py-2 border-t border-gray-200 dark:border-gray-700">
                                                            <span class="text-sm font-medium text-gray-600 dark:text-gray-400">Chassis Number</span>
                                                            <span class="text-sm font-semibold text-gray-800 dark:text-white font-mono">{{ $yatayat->product->chassis_number }}</span>
                                                        </div>
                                                        @endif
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        {{-- Route Permit Details - Full Width --}}
                                        @if($yatayat->route_permit_details)
                                        <div class="mt-4 bg-amber-50 dark:bg-amber-900/10 rounded-lg p-4 border border-amber-100 dark:border-amber-800">
                                            <h4 class="text-sm font-semibold text-gray-700 dark:text-gray-300 flex items-center gap-2 mb-3">
                                                <i class="fas fa-route text-amber-600 dark:text-amber-400"></i>
                                                Route Permit Details
                                            </h4>
                                            <div class="text-sm text-gray-700 dark:text-gray-300 leading-relaxed bg-white dark:bg-gray-800 rounded-md p-3">
                                                {!! nl2br(e($yatayat->route_permit_details)) !!}
                                            </div>
                                        </div>
                                        @endif

                                        {{-- Yatayat Documents --}}
                                        @php
                                        $yatayatDocuments = [
                                        'bluebook_copy' => ['name' => 'Bluebook Copy', 'icon' => 'fa-book', 'color' => 'blue'],
                                        'tax_receipt' => ['name' => 'Tax Receipt', 'icon' => 'fa-receipt', 'color' => 'green'],
                                        'registration_certificate' => ['name' => 'Registration Certificate', 'icon' => 'fa-certificate', 'color' => 'purple'],
                                        'route_permit_copy' => ['name' => 'Route Permit Copy', 'icon' => 'fa-route', 'color' => 'orange'],
                                        'number_plate_photo' => ['name' => 'Number Plate Photo', 'icon' => 'fa-image', 'color' => 'pink'],
                                        ];
                                        $hasYatayatDocuments = false;
                                        foreach ($yatayatDocuments as $field => $doc) {
                                        if ($yatayat->$field) {
                                        $hasYatayatDocuments = true;
                                        break;
                                        }
                                        }
                                        @endphp

                                        @if($hasYatayatDocuments)
                                        <div class="mt-4 pt-4 border-t border-gray-200 dark:border-gray-700">
                                            <h4 class="text-sm font-semibold text-gray-700 dark:text-gray-300 flex items-center gap-2 mb-3">
                                                <i class="fas fa-file-alt text-blue-500"></i>
                                                Yatayat Documents
                                            </h4>
                                            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3">
                                                @foreach($yatayatDocuments as $field => $doc)
                                                @if($yatayat->$field)
                                                <a href="{{ asset('storage/' . $yatayat->$field) }}" target="_blank"
                                                    class="flex items-center gap-3 p-3 bg-gray-50 dark:bg-gray-700/50 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700 transition-all group border border-gray-200 dark:border-gray-700">
                                                    <div class="w-10 h-10 rounded-lg flex items-center justify-center bg-{{ $doc['color'] }}-100 dark:bg-{{ $doc['color'] }}-900/30">
                                                        <i class="fas {{ $doc['icon'] }} text-{{ $doc['color'] }}-600 dark:text-{{ $doc['color'] }}-400"></i>
                                                    </div>
                                                    <div class="flex-1">
                                                        <p class="text-sm font-medium text-gray-700 dark:text-gray-300">{{ $doc['name'] }}</p>
                                                        <p class="text-xs text-gray-400">Click to view</p>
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
                                @endif

                                {{-- Vehicle Documents --}}
                                @php
                                $vehicleDocs = [
                                'bill_book' => ['name' => 'Bill Book', 'icon' => 'fa-book', 'color' => 'purple', 'description' => 'Vehicle document'],
                                'customs_paper' => ['name' => 'Customs Paper', 'icon' => 'fa-passport', 'color' => 'yellow', 'description' => 'Import/Export document'],
                                'tax_invoice' => ['name' => 'Tax Invoice', 'icon' => 'fa-file-invoice', 'color' => 'red', 'description' => 'Tax document'],
                                'warranty_card' => ['name' => 'Warranty Card', 'icon' => 'fa-shield-alt', 'color' => 'green', 'description' => 'Warranty document'],
                                'insurance_copy' => ['name' => 'Insurance Copy', 'icon' => 'fa-shield-heart', 'color' => 'blue', 'description' => 'Insurance document'],
                                'yatayat_documents' => ['name' => 'Yatayat Documents', 'icon' => 'fa-truck-moving', 'color' => 'indigo', 'description' => 'Transport document'],
                                ];
                                $hasVehicleDocs = false;
                                foreach ($vehicleDocs as $field => $doc) {
                                if (isset($product->$field) && $product->$field) {
                                $hasVehicleDocs = true;
                                break;
                                }
                                }

                                // Service History Documents
                                $serviceHistory = isset($product->service_history) ? ($product->service_history ?? []) : [];
                                if (is_string($serviceHistory)) {
                                $serviceHistory = json_decode($serviceHistory, true) ?: [];
                                }
                                $hasServiceHistory = !empty($serviceHistory);
                                @endphp

                                @if($hasVehicleDocs || $hasServiceHistory)
                                <div class="bg-gradient-to-r from-gray-50 to-gray-100 dark:from-gray-800 dark:to-gray-800/50 rounded-xl border border-gray-100 dark:border-gray-700 overflow-hidden">
                                    <div class="p-4 border-b border-gray-100 dark:border-gray-700 bg-gray-100/50 dark:bg-gray-700/30">
                                        <h3 class="text-md font-semibold text-gray-800 dark:text-white flex items-center gap-2">
                                            <i class="fas fa-file-alt text-primary-500"></i> Vehicle Documents
                                        </h3>
                                    </div>
                                    <div class="p-4">
                                        @if($hasVehicleDocs)
                                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                            @foreach($vehicleDocs as $field => $doc)
                                            @if(isset($product->$field) && $product->$field)
                                            <a href="{{ asset('storage/' . $product->$field) }}" target="_blank"
                                                class="flex items-center space-x-3 p-2 bg-white dark:bg-gray-800 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors group border border-gray-100 dark:border-gray-700">
                                                <div class="w-8 h-8 bg-{{ $doc['color'] }}-100 dark:bg-{{ $doc['color'] }}-900/30 rounded-lg flex items-center justify-center">
                                                    <i class="fas {{ $doc['icon'] }} text-{{ $doc['color'] }}-600 text-sm"></i>
                                                </div>
                                                <div class="flex-1">
                                                    <p class="text-xs font-medium text-gray-700 dark:text-gray-300">{{ $doc['name'] }}</p>
                                                    <p class="text-2xs text-gray-400">{{ $doc['description'] }}</p>
                                                </div>
                                                <i class="fas fa-external-link-alt text-gray-400 group-hover:text-primary-500 transition-colors text-xs"></i>
                                            </a>
                                            @endif
                                            @endforeach
                                        </div>
                                        @endif

                                        @if($hasServiceHistory)
                                        <div class="{{ $hasVehicleDocs ? 'mt-4' : '' }}">
                                            <div class="flex items-center gap-2 mb-3">
                                                <i class="fas fa-history text-orange-500"></i>
                                                <p class="text-sm font-medium text-gray-700 dark:text-gray-300">Service History Documents</p>
                                                <span class="text-2xs text-gray-500 bg-gray-100 dark:bg-gray-700 px-2 py-0.5 rounded-full">{{ count($serviceHistory) }} files</span>
                                            </div>
                                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                                @foreach($serviceHistory as $index => $file)
                                                <a href="{{ asset('storage/' . $file) }}" target="_blank"
                                                    class="flex items-center space-x-3 p-2 bg-white dark:bg-gray-800 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors group border border-gray-100 dark:border-gray-700">
                                                    <div class="w-8 h-8 bg-orange-100 dark:bg-orange-900/30 rounded-lg flex items-center justify-center">
                                                        <i class="fas fa-file-pdf text-orange-600 text-sm"></i>
                                                    </div>
                                                    <div class="flex-1">
                                                        <p class="text-xs font-medium text-gray-700 dark:text-gray-300">Service Record #{{ $loop->iteration }}</p>
                                                        <p class="text-2xs text-gray-400 truncate">{{ basename($file) }}</p>
                                                    </div>
                                                    <i class="fas fa-external-link-alt text-gray-400 group-hover:text-primary-500 transition-colors text-xs"></i>
                                                </a>
                                                @endforeach
                                            </div>
                                        </div>
                                        @endif
                                    </div>
                                </div>
                                @endif

                                {{-- Product Description --}}
                                @if(isset($product->description) && $product->description)
                                <div>
                                    <h3 class="text-md font-semibold text-gray-800 dark:text-white mb-3 flex items-center gap-2">
                                        <i class="fas fa-align-left text-primary-500"></i> Description
                                    </h3>
                                    <div class="bg-gray-50 dark:bg-gray-700/30 rounded-lg p-4">
                                        <div class="product-description text-sm text-gray-700 dark:text-gray-300 leading-relaxed">
                                            {!! $product->description !!}
                                        </div>
                                    </div>
                                </div>
                                @endif
                            </div>

                            {{-- Right Column - Purchase History & Stock (1/3 width) --}}
                            <div class="space-y-6">
                                {{-- Purchase History --}}
                                <div class="bg-gradient-to-br from-gray-50 to-gray-100 dark:from-gray-800 dark:to-gray-800/50 rounded-xl p-4 border border-gray-100 dark:border-gray-700">
                                    <h3 class="text-md font-semibold text-gray-800 dark:text-white mb-3 flex items-center gap-2">
                                        <i class="fas fa-history text-primary-500"></i> Purchase History
                                        <span class="text-xs text-gray-500">(from this sale)</span>
                                    </h3>
                                    <div class="space-y-3">
                                        @forelse($product->purchase_history ?? [] as $purchase)
                                        <div class="flex justify-between items-center text-sm border-b border-gray-200 dark:border-gray-700 pb-2 last:border-0">
                                            <div>
                                                <a href="{{ route('sales.show', $purchase['bill_number'] ?? '#') }}" class="text-primary-500 hover:underline font-medium">
                                                    {{ $purchase['bill_number'] ?? 'N/A' }}
                                                </a>
                                                <p class="text-2xs text-gray-500">{{ isset($purchase['bill_date']) ? display_date_short($purchase['bill_date']) : '' }}</p>
                                            </div>
                                            <div class="text-right">
                                                <p class="font-medium text-gray-800 dark:text-white">
                                                    <span class="text-xs text-gray-500">Qty:</span> {{ $purchase['quantity'] ?? 1 }}
                                                </p>
                                                <p class="text-sm text-green-600 dark:text-green-400 font-medium">
                                                    Rs. {{ number_format($purchase['total'] ?? 0, 2) }}
                                                </p>
                                            </div>
                                        </div>
                                        @empty
                                        <p class="text-sm text-gray-500 text-center py-4">No purchase history available</p>
                                        @endforelse
                                    </div>
                                </div>

                                {{-- Stock Information --}}
                                @if(isset($product->stock_quantity))
                                <div class="bg-gradient-to-br from-blue-50 to-cyan-50 dark:from-blue-900/20 dark:to-cyan-900/20 rounded-xl p-4 border border-blue-100 dark:border-blue-800">
                                    <h3 class="text-md font-semibold text-gray-800 dark:text-white mb-3 flex items-center gap-2">
                                        <i class="fas fa-boxes text-primary-500"></i> Stock Information
                                    </h3>
                                    <div class="space-y-3">
                                        <div class="flex justify-between items-center">
                                            <span class="text-gray-600 dark:text-gray-400">Current Stock</span>
                                            <span class="text-xl font-bold {{ $product->stock_quantity <= 0 ? 'text-red-600' : 'text-gray-800 dark:text-white' }}">
                                                {{ $product->stock_quantity }} {{ $product->unit ?? 'units' }}
                                            </span>
                                        </div>
                                        @if(isset($product->min_stock_level))
                                        <div class="flex justify-between items-center">
                                            <span class="text-gray-600 dark:text-gray-400">Min Stock Level</span>
                                            <span class="font-medium text-gray-800 dark:text-white">{{ $product->min_stock_level }} {{ $product->unit ?? 'units' }}</span>
                                        </div>
                                        @endif

                                        {{-- Progress Bar for Stock Level --}}
                                        @if(isset($product->min_stock_level) && $product->min_stock_level > 0)
                                        @php
                                        $maxStock = max($product->stock_quantity, $product->min_stock_level) * 2;
                                        $stockPercentage = min(100, ($product->stock_quantity / $maxStock) * 100);
                                        @endphp
                                        <div class="mt-2">
                                            <div class="flex justify-between text-2xs text-gray-500 mb-1">
                                                <span>Stock Level</span>
                                                <span>{{ round($stockPercentage) }}%</span>
                                            </div>
                                            <div class="w-full bg-gray-200 dark:bg-gray-700 rounded-full h-2">
                                                <div class="h-2 rounded-full {{ $product->stock_quantity <= $product->min_stock_level ? 'bg-yellow-500' : 'bg-green-500' }}"
                                                    style="width: {{ $stockPercentage }}%"></div>
                                            </div>
                                        </div>
                                        @endif

                                        @if(isset($product->stock_quantity) && isset($product->min_stock_level) && $product->stock_quantity <= $product->min_stock_level)
                                            <div class="mt-3 p-2 bg-yellow-100 dark:bg-yellow-900/30 rounded-lg text-center">
                                                <p class="text-2xs text-yellow-700 dark:text-yellow-400">
                                                    <i class="fas fa-exclamation-triangle mr-1"></i> Low Stock Alert - Reorder recommended
                                                </p>
                                            </div>
                                            @endif

                                            @if($product->stock_quantity <= 0)
                                                <div class="mt-3 p-2 bg-red-100 dark:bg-red-900/30 rounded-lg text-center">
                                                <p class="text-2xs text-red-700 dark:text-red-400">
                                                    <i class="fas fa-times-circle mr-1"></i> Out of Stock
                                                </p>
                                    </div>
                                    @endif
                                </div>
                            </div>
                            @endif

                            {{-- Tax Information --}}
                            <div class="bg-gray-50 dark:bg-gray-700/30 rounded-xl p-4">
                                <h3 class="text-md font-semibold text-gray-800 dark:text-white mb-3 flex items-center gap-2">
                                    <i class="fas fa-file-invoice-dollar text-primary-500"></i> Tax Information
                                </h3>
                                <div class="space-y-2">
                                    <div class="flex justify-between">
                                        <span class="text-gray-600 dark:text-gray-400">Tax Rate</span>
                                        <span class="font-medium text-gray-800 dark:text-white">{{ $product->tax_rate ?? 0 }}%</span>
                                    </div>
                                    <div class="flex justify-between">
                                        <span class="text-gray-600 dark:text-gray-400">VAT Type</span>
                                        <span class="font-medium text-gray-800 dark:text-white">{{ ucfirst(str_replace('_', ' ', $product->vat_type ?? 'Taxable')) }}</span>
                                    </div>
                                    @if(isset($product->hs_code) && $product->hs_code)
                                    <div class="flex justify-between">
                                        <span class="text-gray-600 dark:text-gray-400">HS Code</span>
                                        <span class="font-mono text-sm text-gray-800 dark:text-white">{{ $product->hs_code }}</span>
                                    </div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            @empty
            <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700 p-12 text-center">
                <i class="fas fa-box-open text-5xl text-gray-300 dark:text-gray-600 mb-4 block"></i>
                <p class="text-gray-500 dark:text-gray-400">No products found for this sale.</p>
            </div>
            @endforelse
        </div>

        {{-- ==================== TAB 3: BILL DETAILS ==================== --}}
        <div x-show="activeTab === 'bill'" x-cloak>
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                {{-- Main Content - Bill Items --}}
                <div class="lg:col-span-2 space-y-6">
                    {{-- Bill Info Card --}}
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
                            <div class="flex items-center justify-between flex-wrap gap-4">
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
                                <div class="text-right">
                                    <p class="text-sm text-gray-500">Bill Date: {{ display_date($bill->bill_date) }}</p>
                                    @if($bill->due_date)
                                    <p class="text-sm text-gray-500">Due Date: {{ display_date($bill->due_date) }}</p>
                                    @endif
                                </div>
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

                        {{-- Items Table --}}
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
                                        <th class="px-4 py-3 font-medium text-center dark:text-white">S.No</th>
                                        <th class="px-4 py-3 font-medium dark:text-white">Product Name</th>
                                        <th class="px-4 py-3 font-medium dark:text-white">Description</th>
                                        <th class="px-4 py-3 font-medium text-center dark:text-white">Qty</th>
                                        <th class="px-4 py-3 font-medium text-right dark:text-white">Unit Price</th>
                                        <th class="px-4 py-3 font-medium text-right dark:text-white">Total</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                                    @foreach($bill->items as $index => $item)
                                    <tr>
                                        <td class="px-4 py-4 text-center text-gray-500 dark:text-gray-400">{{ $index + 1 }} </td>
                                        <td class="px-4 py-4">
                                            <p class="font-medium text-gray-800 dark:text-white">{{ $item->product_name }}</p>
                                            @if($item->serial_number)
                                            <p class="text-xs text-gray-500 dark:text-gray-400">SN: {{ $item->serial_number }}</p>
                                            @endif
                                        </td>
                                        <td class="px-4 py-4 text-gray-600 dark:text-gray-400">{{ $item->description ?? '-' }}</td>
                                        <td class="px-4 py-4 text-center text-gray-600 dark:text-gray-400">{{ $item->quantity }}</td>
                                        <td class="px-4 py-4 text-right text-gray-600 dark:text-gray-400">Rs. {{ number_format($item->unit_price, 2) }} </td>
                                        <td class="px-4 py-4 text-right font-medium text-gray-800 dark:text-white">Rs. {{ number_format($item->quantity * $item->unit_price, 2) }} </td>
                                        </td>
                                        @endforeach
                                </tbody>
                                <tfoot class="bg-gray-50 dark:bg-gray-700/50">
                                    <tr>
                                        <td colspan="5" class="px-4 py-3 text-right font-medium text-gray-600 dark:text-gray-400">Subtotal:</td>
                                        <td class="px-4 py-3 text-right font-medium text-gray-800 dark:text-white">Rs. {{ number_format($bill->subtotal, 2) }} </td>
                                    </tr>
                                    <tr>
                                        <td colspan="5" class="px-4 py-3 text-right font-medium text-gray-600 dark:text-gray-400">Discount:</td>
                                        <td class="px-4 py-3 text-right font-medium text-red-600">- Rs. {{ number_format($bill->discount_amount ?? 0, 2) }} </td>
                                    </tr>
                                    <tr>
                                        <td colspan="5" class="px-4 py-3 text-right font-medium text-gray-600 dark:text-gray-400">Taxable Amount:</td>
                                        <td class="px-4 py-3 text-right font-medium text-gray-800 dark:text-white">Rs. {{ number_format($taxableAmount, 2) }} </td>
                                    </tr>
                                    <tr>
                                        <td colspan="5" class="px-4 py-3 text-right font-medium text-gray-600 dark:text-gray-400">VAT ({{ $bill->vat_rate ?? 13 }}%):</td>
                                        <td class="px-4 py-3 text-right font-medium text-gray-800 dark:text-white">Rs. {{ number_format($bill->tax_amount, 2) }} </td>
                                    </tr>
                                    <tr class="border-t border-gray-200 dark:border-gray-600">
                                        <td colspan="5" class="px-4 py-3 text-right font-bold text-gray-800 dark:text-white">Grand Total:</td>
                                        <td class="px-4 py-3 text-right font-bold text-primary-500 text-lg">Rs. {{ number_format($bill->total_amount, 2) }} </td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>

                    {{-- Notes --}}
                    @if($bill->notes)
                    <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                        <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-3">Notes</h3>
                        <p class="text-gray-600 dark:text-gray-400 whitespace-pre-line">{{ $bill->notes }}</p>
                    </div>
                    @endif

                    {{-- EMI Details --}}
                    @if($bill->has_emi && $bill->emi)
                    <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                        <div class="flex items-center justify-between mb-4 flex-wrap gap-2">
                            <h3 class="text-lg font-semibold text-gray-800 dark:text-white">
                                <i class="fas fa-calendar-alt mr-2 text-primary-500"></i>EMI Schedule
                            </h3>
                            <a href="{{ route('emis.show', $bill->emi) }}" class="text-sm text-primary-500 hover:underline">
                                View Full Details <i class="fas fa-arrow-right ml-1"></i>
                            </a>
                        </div>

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

                        <div class="w-full bg-gray-200 dark:bg-gray-700 rounded-full h-2 mb-2">
                            <div class="bg-primary-500 h-2 rounded-full" style="width: {{ $bill->emi->progress_percentage }}%"></div>
                        </div>
                        <div class="text-xs text-gray-500 dark:text-gray-400 text-right">{{ $bill->emi->progress_percentage }}% complete</div>
                    </div>
                    @endif
                </div>

                {{-- Sidebar - Payment Summary & Details --}}
                <div class="space-y-6">
                    {{-- Payment Summary --}}
                    <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                        <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">Payment Summary</h3>
                        <div class="space-y-3">
                            <div class="flex justify-between">
                                <span class="text-gray-600 dark:text-gray-400">Total Amount</span>
                                <span class="font-semibold">Rs. {{ number_format($bill->total_amount, 2) }}</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-600 dark:text-gray-400">Paid Amount</span>
                                <span class="font-semibold text-green-600">Rs. {{ number_format($bill->paid_amount, 2) }}</span>
                            </div>
                            <div class="border-t pt-3 flex justify-between">
                                <span class="font-medium text-gray-800 dark:text-white">Balance Due</span>
                                <span class="font-bold text-red-600">Rs. {{ number_format($bill->total_amount - $bill->paid_amount, 2) }}</span>
                            </div>
                        </div>

                        @if($bill->payment_status !== 'paid' && $bill->status !== 'cancelled')
                        <form action="{{ route('sales.payment', $bill) }}" method="POST" class="mt-6 space-y-3">
                            @csrf
                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Record Payment</label>
                                <input type="number" name="amount" step="0.01" max="{{ $bill->total_amount - $bill->paid_amount }}"
                                    class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                                    placeholder="Enter amount" required>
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

                    {{-- Bill Details --}}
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

                    {{-- Actions --}}
                    @if($bill->status !== 'cancelled')
                    <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                        <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">Actions</h3>
                        <div class="space-y-3">
                            <a href="{{ route('sales.duplicate', $bill) }}" class="flex items-center justify-center w-full px-4 py-2 border border-gray-200 dark:border-gray-600 text-gray-600 dark:text-gray-300 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                                <i class="fas fa-copy mr-2"></i> Duplicate Bill
                            </a>
                            <button type="button" onclick="confirmCancel()" class="flex items-center justify-center w-full px-4 py-2 border border-red-200 dark:border-red-800 text-red-600 rounded-lg hover:bg-red-50 dark:hover:bg-red-900/20 transition-colors">
                                <i class="fas fa-ban mr-2"></i> Cancel Bill
                            </button>
                        </div>
                    </div>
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

        {{-- ==================== TAB 4: WARRANTY DETAILS ==================== --}}
        @if(($warrantyData['active_warranties'] ?? collect())->count() > 0 || ($warrantyData['claims'] ?? collect())->count() > 0)
        <div x-show="activeTab === 'warranty'" x-cloak>

            {{-- Active Warranties Section --}}
            @if(($warrantyData['active_warranties'] ?? collect())->count() > 0)
            <div class="space-y-4 mb-8">
                <h2 class="text-lg font-semibold text-gray-800 dark:text-white flex items-center gap-2">
                    <i class="fas fa-shield-alt text-green-500"></i>
                    Active Warranties
                    <span class="text-xs text-gray-500 font-normal">({{ $warrantyData['active_warranties']->count() }} products with warranties)</span>
                </h2>

                @foreach($warrantyData['active_warranties'] as $warranty)
                {{-- Battery Warranty Section --}}
                @foreach($warranty['components'] as $component)
                @if($component['name'] === 'Battery')
                <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden">
                    <div class="px-6 py-4 border-b border-gray-100 dark:border-gray-700 bg-gradient-to-r from-blue-50 to-transparent dark:from-blue-900/10">
                        <div class="flex items-center justify-between flex-wrap gap-3">
                            <div class="flex items-center space-x-2">
                                <i class="fas fa-car-battery text-blue-500 text-xl"></i>
                                <h3 class="text-lg font-semibold text-gray-800 dark:text-white">Battery Warranty</h3>
                                <span class="text-xs text-gray-500">({{ $component['duration'] ?? $component['warranty_duration'] ?? '-' }} months)</span>
                            </div>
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
                                    @php $batterySerials = $component['serial_numbers'] ?? [$component['serial_number'] ?? '-']; @endphp
                                    @foreach($batterySerials as $index => $batterySn)
                                    @php
                                    $isActive = $component['is_active'];
                                    $daysLeft = $isActive && isset($component['end_date']) && $component['end_date'] ? now()->diffInDays($component['end_date']) : 0;
                                    $isExpiringSoon = $isActive && $daysLeft <= 30 && $daysLeft> 0;
                                        $isClaimed = $component['is_claimed'] ?? false;
                                        $claimId = $component['claim_id'] ?? null;
                                        $claimStatus = $component['claim_status'] ?? null;
                                        @endphp
                                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                                            <td class="px-4 py-3 text-gray-500 dark:text-gray-400">{{ $index + 1 }}.</td>
                                            <td class="px-4 py-3 font-mono text-sm text-gray-700 dark:text-gray-300">{{ $batterySn }}</td>
                                            <td class="px-4 py-3 text-gray-600 dark:text-gray-400">{{ $component['duration'] ?? $component['warranty_duration'] ?? '-' }} months</td>
                                            <td class="px-4 py-3 text-gray-600 dark:text-gray-400">
                                                {{ $component['end_date'] ? display_date($component['end_date'], 'd M Y') : 'N/A' }}
                                            </td>
                                            <td class="px-4 py-3">
                                                @if($isClaimed)
                                                @if($claimStatus === 'pending')
                                                <span class="inline-flex items-center px-2 py-1 bg-yellow-100 dark:bg-yellow-900/30 text-yellow-700 dark:text-yellow-400 rounded-full text-xs">
                                                    <i class="fas fa-clock mr-1"></i> Claim Pending
                                                </span>
                                                @elseif($claimStatus === 'in_progress')
                                                <span class="inline-flex items-center px-2 py-1 bg-indigo-100 dark:bg-indigo-900/30 text-indigo-700 dark:text-indigo-400 rounded-full text-xs">
                                                    <i class="fas fa-spinner mr-1"></i> In Progress
                                                </span>
                                                @elseif($claimStatus === 'approved')
                                                <span class="inline-flex items-center px-2 py-1 bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400 rounded-full text-xs">
                                                    <i class="fas fa-check-circle mr-1"></i> Claim Approved
                                                </span>
                                                @else
                                                <span class="inline-flex items-center px-2 py-1 bg-purple-100 dark:bg-purple-900/30 text-purple-700 dark:text-purple-400 rounded-full text-xs">
                                                    <i class="fas fa-file-alt mr-1"></i> Claimed
                                                </span>
                                                @endif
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
                                                @if($isClaimed && $claimId)
                                                <a href="{{ route('warranty.show', $claimId) }}"
                                                    class="inline-flex items-center px-3 py-1.5 text-sm bg-purple-50 dark:bg-purple-900/30 text-purple-600 dark:text-purple-400 rounded-lg hover:bg-purple-100 dark:hover:bg-purple-900/50 transition-colors">
                                                    <i class="fas fa-eye mr-1.5"></i> Claim
                                                </a>
                                                @elseif($isActive && !$isClaimed)
                                                <a href="{{ route('warranty.create', ['bill_item_id' => $bill->items->first()->id ?? $warranty['bill_item_id'] ?? 0, 'component' => 'battery', 'serial_number' => $batterySn]) }}"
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
                @endforeach

                {{-- Motor Warranty Section --}}
                @foreach($warranty['components'] as $component)
                @if($component['name'] === 'Motor')
                <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden">
                    <div class="px-6 py-4 border-b border-gray-100 dark:border-gray-700 bg-gradient-to-r from-purple-50 to-transparent dark:from-purple-900/10">
                        <div class="flex items-center justify-between flex-wrap gap-3">
                            <div class="flex items-center space-x-2">
                                <i class="fas fa-microchip text-purple-500 text-xl"></i>
                                <h3 class="text-lg font-semibold text-gray-800 dark:text-white">Motor Warranty</h3>
                                <span class="text-xs text-gray-500">({{ $component['duration'] ?? $component['warranty_duration'] ?? '-' }} months)</span>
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
                                    $motorNumber = $component['serial_number'] ?? $component['number'] ?? '-';
                                    $isActive = $component['is_active'];
                                    $daysLeft = $isActive && isset($component['end_date']) && $component['end_date'] ? now()->diffInDays($component['end_date']) : 0;
                                    $isExpiringSoon = $isActive && $daysLeft <= 30 && $daysLeft> 0;
                                        $isClaimed = $component['is_claimed'] ?? false;
                                        $claimId = $component['claim_id'] ?? null;
                                        $claimStatus = $component['claim_status'] ?? null;
                                        @endphp
                                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                                            <td class="px-4 py-3 text-gray-500 dark:text-gray-400">1.</td>
                                            <td class="px-4 py-3 font-mono text-sm text-gray-700 dark:text-gray-300">{{ $motorNumber }}</td>
                                            <td class="px-4 py-3 text-gray-600 dark:text-gray-400">{{ $component['duration'] ?? $component['warranty_duration'] ?? '-' }} months</td>
                                            <td class="px-4 py-3 text-gray-600 dark:text-gray-400">
                                                {{ $component['end_date'] ? display_date($component['end_date'], 'd M Y') : 'N/A' }}
                                            <td class="px-4 py-3">
                                                @if($isClaimed)
                                                @if($claimStatus === 'pending')
                                                <span class="inline-flex items-center px-2 py-1 bg-yellow-100 dark:bg-yellow-900/30 text-yellow-700 dark:text-yellow-400 rounded-full text-xs">
                                                    <i class="fas fa-clock mr-1"></i> Claim Pending
                                                </span>
                                                @elseif($claimStatus === 'in_progress')
                                                <span class="inline-flex items-center px-2 py-1 bg-indigo-100 dark:bg-indigo-900/30 text-indigo-700 dark:text-indigo-400 rounded-full text-xs">
                                                    <i class="fas fa-spinner mr-1"></i> In Progress
                                                </span>
                                                @elseif($claimStatus === 'approved')
                                                <span class="inline-flex items-center px-2 py-1 bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400 rounded-full text-xs">
                                                    <i class="fas fa-check-circle mr-1"></i> Claim Approved
                                                </span>
                                                @else
                                                <span class="inline-flex items-center px-2 py-1 bg-purple-100 dark:bg-purple-900/30 text-purple-700 dark:text-purple-400 rounded-full text-xs">
                                                    <i class="fas fa-file-alt mr-1"></i> Claimed
                                                </span>
                                                @endif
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
                                                @if($isClaimed && $claimId)
                                                <a href="{{ route('warranty.show', $claimId) }}"
                                                    class="inline-flex items-center px-3 py-1.5 text-sm bg-purple-50 dark:bg-purple-900/30 text-purple-600 dark:text-purple-400 rounded-lg hover:bg-purple-100 dark:hover:bg-purple-900/50 transition-colors">
                                                    <i class="fas fa-eye mr-1.5"></i> View Claim
                                                </a>
                                                @elseif($isActive && !$isClaimed)
                                                <a href="{{ route('warranty.create', ['bill_item_id' => $warranty['bill_item_id'], 'component' => 'motor', 'serial_number' => $motorNumber]) }}"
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
                @endforeach

                {{-- Controller Warranty Section --}}
                @foreach($warranty['components'] as $component)
                @if($component['name'] === 'Controller')
                <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden">
                    <div class="px-6 py-4 border-b border-gray-100 dark:border-gray-700 bg-gradient-to-r from-indigo-50 to-transparent dark:from-indigo-900/10">
                        <div class="flex items-center justify-between flex-wrap gap-3">
                            <div class="flex items-center space-x-2">
                                <i class="fas fa-gamepad text-indigo-500 text-xl"></i>
                                <h3 class="text-lg font-semibold text-gray-800 dark:text-white">Controller Warranty</h3>
                                <span class="text-xs text-gray-500">({{ $component['duration'] ?? $component['warranty_duration'] ?? '-' }} months)</span>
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
                                    $controllerNumber = $component['serial_number'] ?? $component['number'] ?? '-';
                                    $isActive = $component['is_active'];
                                    $daysLeft = $isActive && isset($component['end_date']) && $component['end_date'] ? now()->diffInDays($component['end_date']) : 0;
                                    $isExpiringSoon = $isActive && $daysLeft <= 30 && $daysLeft> 0;
                                        $isClaimed = $component['is_claimed'] ?? false;
                                        $claimId = $component['claim_id'] ?? null;
                                        $claimStatus = $component['claim_status'] ?? null;
                                        @endphp
                                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                                            <td class="px-4 py-3 text-gray-500 dark:text-gray-400">1.</td>
                                            <td class="px-4 py-3 font-mono text-sm text-gray-700 dark:text-gray-300">{{ $controllerNumber }}</td>
                                            <td class="px-4 py-3 text-gray-600 dark:text-gray-400">{{ $component['duration'] ?? $component['warranty_duration'] ?? '-' }} months</td>
                                            <td class="px-4 py-3 text-gray-600 dark:text-gray-400">
                                                {{ $component['end_date'] ? display_date($component['end_date'], 'd M Y') : 'N/A' }}
                                            </td>
                                            <td class="px-4 py-3">
                                                @if($isClaimed)
                                                @if($claimStatus === 'pending')
                                                <span class="inline-flex items-center px-2 py-1 bg-yellow-100 dark:bg-yellow-900/30 text-yellow-700 dark:text-yellow-400 rounded-full text-xs">
                                                    <i class="fas fa-clock mr-1"></i> Claim Pending
                                                </span>
                                                @elseif($claimStatus === 'in_progress')
                                                <span class="inline-flex items-center px-2 py-1 bg-indigo-100 dark:bg-indigo-900/30 text-indigo-700 dark:text-indigo-400 rounded-full text-xs">
                                                    <i class="fas fa-spinner mr-1"></i> In Progress
                                                </span>
                                                @elseif($claimStatus === 'approved')
                                                <span class="inline-flex items-center px-2 py-1 bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400 rounded-full text-xs">
                                                    <i class="fas fa-check-circle mr-1"></i> Claim Approved
                                                </span>
                                                @else
                                                <span class="inline-flex items-center px-2 py-1 bg-purple-100 dark:bg-purple-900/30 text-purple-700 dark:text-purple-400 rounded-full text-xs">
                                                    <i class="fas fa-file-alt mr-1"></i> Claimed
                                                </span>
                                                @endif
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
                                                @if($isClaimed && $claimId)
                                                <a href="{{ route('warranty.show', $claimId) }}"
                                                    class="inline-flex items-center px-3 py-1.5 text-sm bg-purple-50 dark:bg-purple-900/30 text-purple-600 dark:text-purple-400 rounded-lg hover:bg-purple-100 dark:hover:bg-purple-900/50 transition-colors">
                                                    <i class="fas fa-eye mr-1.5"></i> View Claim
                                                </a>
                                                @elseif($isActive && !$isClaimed)
                                                <a href="{{ route('warranty.create', ['bill_item_id' => $bill->items->first()->id ?? $warranty['bill_item_id'] ?? 0, 'component' => 'controller', 'serial_number' => $controllerNumber]) }}"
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
                @endforeach

                {{-- Converter Warranty Section --}}
                @foreach($warranty['components'] as $component)
                @if($component['name'] === 'Converter')
                <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden">
                    <div class="px-6 py-4 border-b border-gray-100 dark:border-gray-700 bg-gradient-to-r from-cyan-50 to-transparent dark:from-cyan-900/10">
                        <div class="flex items-center justify-between flex-wrap gap-3">
                            <div class="flex items-center space-x-2">
                                <i class="fas fa-exchange-alt text-cyan-500 text-xl"></i>
                                <h3 class="text-lg font-semibold text-gray-800 dark:text-white">Converter Warranty</h3>
                                <span class="text-xs text-gray-500">({{ $component['duration'] ?? $component['warranty_duration'] ?? '-' }} months)</span>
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
                                    $converterNumber = $component['serial_number'] ?? $component['number'] ?? '-';
                                    $isActive = $component['is_active'];
                                    $daysLeft = $isActive && isset($component['end_date']) && $component['end_date'] ? now()->diffInDays($component['end_date']) : 0;
                                    $isExpiringSoon = $isActive && $daysLeft <= 30 && $daysLeft> 0;
                                        $isClaimed = $component['is_claimed'] ?? false;
                                        $claimId = $component['claim_id'] ?? null;
                                        $claimStatus = $component['claim_status'] ?? null;
                                        @endphp
                                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                                            <td class="px-4 py-3 text-gray-500 dark:text-gray-400">1.</td>
                                            <td class="px-4 py-3 font-mono text-sm text-gray-700 dark:text-gray-300">{{ $converterNumber }}</td>
                                            <td class="px-4 py-3 text-gray-600 dark:text-gray-400">{{ $component['duration'] ?? $component['warranty_duration'] ?? '-' }} months</td>
                                            <td class="px-4 py-3 text-gray-600 dark:text-gray-400">
                                                {{ $component['end_date'] ? display_date($component['end_date'], 'd M Y') : 'N/A' }}
                                            </td>
                                            <td class="px-4 py-3">
                                                @if($isClaimed)
                                                @if($claimStatus === 'pending')
                                                <span class="inline-flex items-center px-2 py-1 bg-yellow-100 dark:bg-yellow-900/30 text-yellow-700 dark:text-yellow-400 rounded-full text-xs">
                                                    <i class="fas fa-clock mr-1"></i> Claim Pending
                                                </span>
                                                @elseif($claimStatus === 'in_progress')
                                                <span class="inline-flex items-center px-2 py-1 bg-indigo-100 dark:bg-indigo-900/30 text-indigo-700 dark:text-indigo-400 rounded-full text-xs">
                                                    <i class="fas fa-spinner mr-1"></i> In Progress
                                                </span>
                                                @elseif($claimStatus === 'approved')
                                                <span class="inline-flex items-center px-2 py-1 bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400 rounded-full text-xs">
                                                    <i class="fas fa-check-circle mr-1"></i> Claim Approved
                                                </span>
                                                @else
                                                <span class="inline-flex items-center px-2 py-1 bg-purple-100 dark:bg-purple-900/30 text-purple-700 dark:text-purple-400 rounded-full text-xs">
                                                    <i class="fas fa-file-alt mr-1"></i> Claimed
                                                </span>
                                                @endif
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
                                                @if($isClaimed && $claimId)
                                                <a href="{{ route('warranty.show', $claimId) }}"
                                                    class="inline-flex items-center px-3 py-1.5 text-sm bg-purple-50 dark:bg-purple-900/30 text-purple-600 dark:text-purple-400 rounded-lg hover:bg-purple-100 dark:hover:bg-purple-900/50 transition-colors">
                                                    <i class="fas fa-eye mr-1.5"></i> View Claim
                                                </a>
                                                @elseif($isActive && !$isClaimed)
                                                <a href="{{ route('warranty.create', ['bill_item_id' => $bill->items->first()->id ?? $warranty['bill_item_id'] ?? 0, 'component' => 'converter', 'serial_number' => $converterNumber]) }}"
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
                @endforeach
                @endforeach
            </div>
            @endif

            {{-- Warranty Claims Section --}}
            @if(($warrantyData['claims'] ?? collect())->count() > 0)
            <div class="mt-8">
                <h2 class="text-lg font-semibold text-gray-800 dark:text-white flex items-center gap-2 mb-4">
                    <i class="fas fa-file-alt text-primary-500"></i>
                    Warranty Claims
                    <span class="text-xs text-gray-500 font-normal">({{ $warrantyData['claims']->count() }} claims)</span>
                </h2>

                <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="w-full">
                            <thead class="bg-gray-50 dark:bg-gray-700">
                                <tr class="text-left text-sm text-gray-500 dark:text-gray-400">
                                    <th class="px-6 py-4 font-medium dark:text-white">Claim #</th>
                                    <th class="px-6 py-4 font-medium dark:text-white">Customer</th>
                                    <th class="px-6 py-4 font-medium dark:text-white">Product</th>
                                    <th class="px-6 py-4 font-medium dark:text-white">Component</th>
                                    <th class="px-6 py-4 font-medium dark:text-white">Serial #</th>
                                    <th class="px-6 py-4 font-medium dark:text-white">Claim Date</th>
                                    <th class="px-6 py-4 font-medium dark:text-white">Status</th>
                                    <th class="px-6 py-4 font-medium dark:text-white">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                                @foreach($warrantyData['claims'] as $claim)
                                <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                                    <td class="px-6 py-4 font-medium text-gray-800 dark:text-white">{{ $claim['claim_number'] }}</td>
                                    <td class="px-6 py-4">
                                        <div>
                                            <p class="font-medium text-gray-800 dark:text-white">{{ $claim['customer_name'] ?? 'N/A' }}</p>
                                            @if(isset($claim['customer_phone']) && $claim['customer_phone'])
                                            <p class="text-sm text-gray-500 dark:text-gray-400">{{ $claim['customer_phone'] }}</p>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 text-gray-800 dark:text-white">{{ $claim['product_name'] }}</td>
                                    <td class="px-6 py-4">
                                        <div class="flex flex-wrap gap-1">
                                            @php
                                            $components = is_array($claim['claimed_components']) ? $claim['claimed_components'] : [$claim['claimed_components']];
                                            $badgeColors = [
                                            'battery' => 'bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-400',
                                            'motor' => 'bg-purple-100 text-purple-800 dark:bg-purple-900/30 dark:text-purple-400',
                                            'controller' => 'bg-indigo-100 text-indigo-800 dark:bg-indigo-900/30 dark:text-indigo-400',
                                            'converter' => 'bg-cyan-100 text-cyan-800 dark:bg-cyan-900/30 dark:text-cyan-400',
                                            ];
                                            $labels = ['battery' => 'Battery', 'motor' => 'Motor', 'controller' => 'Controller', 'converter' => 'Converter'];
                                            @endphp
                                            @foreach($components as $component)
                                            @php $color = $badgeColors[$component] ?? 'bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-400'; @endphp
                                            <span class="inline-block px-2.5 py-1 text-xs font-medium rounded-full {{ $color }}">
                                                {{ $labels[$component] ?? ucfirst($component) }}
                                            </span>
                                            @endforeach
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 text-gray-600 dark:text-gray-400 font-mono text-sm">
                                        {{ $claim['component_number'] ?? '-' }}
                                    </td>
                                    <td class="px-6 py-4 text-gray-600 dark:text-gray-400">
                                        {{ display_date_short($claim['claim_date']) }}
                                    </td>
                                    <td class="px-6 py-4">
                                        <span class="inline-flex px-3 py-1 text-sm font-medium rounded-full {{ $claim['status_color'] }}">
                                            <i class="fas {{ $claim['status'] === 'pending' ? 'fa-clock' : ($claim['status'] === 'approved' ? 'fa-check-circle' : ($claim['status'] === 'rejected' ? 'fa-times-circle' : 'fa-spinner')) }} mr-1.5"></i>
                                            {{ $claim['status_label'] }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="flex items-center space-x-2">
                                            <a href="{{ route('warranty.show', $claim['id'] ?? '#') }}"
                                                class="p-2 text-gray-500 hover:text-primary-500 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg transition-colors"
                                                title="View Claim">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            @if(($claim['status'] ?? 'pending') === 'pending')
                                            <a href="{{ route('warranty.edit', $claim['id'] ?? '#') }}"
                                                class="p-2 text-gray-500 hover:text-primary-500 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg transition-colors"
                                                title="Edit">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            @endif

            @if(($warrantyData['active_warranties'] ?? collect())->count() == 0 && ($warrantyData['claims'] ?? collect())->count() == 0)
            <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700 p-12 text-center">
                <div class="flex flex-col items-center">
                    <div class="w-20 h-20 bg-gray-100 dark:bg-gray-700 rounded-full flex items-center justify-center mb-4">
                        <i class="fas fa-shield-alt text-gray-400 dark:text-gray-500 text-3xl"></i>
                    </div>
                    <p class="text-gray-500 dark:text-gray-400 text-lg">No warranty information available</p>
                    <p class="text-sm text-gray-400 dark:text-gray-500 mt-1">Warranties are automatically created when products with warranty are sold</p>
                </div>
            </div>
            @endif
        </div>
        @endif

        {{-- ==================== TAB 5: INSURANCE DETAILS ==================== --}}
        @if(($insuranceData['active_policies'] ?? collect())->count() > 0 || ($insuranceData['claims'] ?? collect())->count() > 0)
        <div x-show="activeTab === 'insurance'" x-cloak>

            {{-- Active Insurance Policies Section --}}
            @if(($insuranceData['active_policies'] ?? collect())->count() > 0)
            <div class="mb-8">
                <h2 class="text-lg font-semibold text-gray-800 dark:text-white flex items-center gap-2 mb-4">
                    <i class="fas fa-shield-heart text-blue-500"></i>
                    Active Insurance Policies
                    <span class="text-xs text-gray-500 font-normal">({{ $insuranceData['active_policies']->count() }} policies)</span>
                </h2>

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
                                @foreach($insuranceData['active_policies'] as $policy)
                                @php
                                $isActive = $policy['is_active'];
                                $daysRemaining = $policy['days_remaining'];
                                $isExpiringSoon = $policy['is_expiring_soon'];
                                $isClaimed = $policy['is_claimed'];
                                @endphp
                                <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                                    <td class="px-6 py-4">
                                        <p class="font-medium text-gray-800 dark:text-white">{{ $policy['product_name'] }}</p>
                                    </td>
                                    <td class="px-6 py-4">
                                        <p class="text-gray-800 dark:text-white font-mono text-sm">{{ $policy['policy_number'] ?? '-' }}</p>
                                    </td>
                                    <td class="px-6 py-4 text-gray-800 dark:text-white">{{ $policy['insurance_company_name'] ?? '-' }}</td>
                                    <td class="px-6 py-4">
                                        @php
                                        $typeLabels = [
                                        'comprehensive' => 'Comprehensive',
                                        'third_party' => 'Third Party',
                                        'collision' => 'Collision',
                                        'liability' => 'Liability',
                                        ];
                                        @endphp
                                        <span class="px-2.5 py-1 text-xs font-medium rounded-full bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-400">
                                            {{ $typeLabels[$policy['insurance_type']] ?? ucfirst($policy['insurance_type']) }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-gray-600 dark:text-gray-400">
                                        {{ isset($policy['start_date']) ? display_date_short($policy['start_date']) : '-' }}
                                    </td>
                                    <td class="px-6 py-4 text-gray-600 dark:text-gray-400">
                                        {{ isset($policy['expiry_date']) ? display_date_short($policy['expiry_date']) : '-' }}
                                    </td>
                                    <td class="px-6 py-4">
                                        @if($isClaimed)
                                        <span class="inline-flex items-center px-3 py-1 text-sm font-medium rounded-full bg-purple-100 dark:bg-purple-900/30 text-purple-700 dark:text-purple-400">
                                            <i class="fas fa-file-alt mr-1.5"></i> Claimed
                                        </span>
                                        @if($policy['claim_status'] === 'pending')
                                        <p class="text-xs text-orange-500 mt-1">Claim Pending</p>
                                        @elseif($policy['claim_status'] === 'approved')
                                        <p class="text-xs text-green-500 mt-1">Claim Approved</p>
                                        @endif
                                        @elseif($isExpiringSoon)
                                        <span class="inline-flex items-center px-3 py-1 text-sm font-medium rounded-full bg-orange-100 dark:bg-orange-900/30 text-orange-700 dark:text-orange-400">
                                            <i class="fas fa-clock mr-1.5"></i> Expiring Soon
                                        </span>
                                        @if($daysRemaining > 0)
                                        <p class="text-xs text-gray-500 mt-1">{{ $daysRemaining }} days left</p>
                                        @endif
                                        @elseif($isActive)
                                        <span class="inline-flex items-center px-3 py-1 text-sm font-medium rounded-full bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400">
                                            <i class="fas fa-check-circle mr-1.5"></i> Active
                                        </span>
                                        @if($daysRemaining > 0)
                                        <p class="text-xs text-gray-500 mt-1">{{ $daysRemaining }} days left</p>
                                        @endif
                                        @else
                                        <span class="inline-flex items-center px-3 py-1 text-sm font-medium rounded-full bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-400">
                                            <i class="fas fa-exclamation-circle mr-1.5"></i> Expired
                                        </span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="flex items-center space-x-2">
                                            @if($isClaimed && $policy['claim_id'])
                                            <a href="{{ route('insurance.show', $policy['claim_id']) }}"
                                                class="inline-flex items-center px-3 py-1.5 text-sm bg-purple-50 dark:bg-purple-900/30 text-purple-600 dark:text-purple-400 rounded-lg hover:bg-purple-100 dark:hover:bg-purple-900/50 transition-colors"
                                                title="View Claim">
                                                <i class="fas fa-eye mr-1.5"></i> Claim
                                            </a>
                                            @elseif($isActive && !$isClaimed)
                                            <a href="{{ route('insurance.create', ['bill_item_id' => $policy['id']]) }}"
                                                class="inline-flex items-center px-3 py-1.5 text-sm bg-primary-50 dark:bg-primary-900/30 text-primary-600 dark:text-primary-400 rounded-lg hover:bg-primary-100 dark:hover:bg-primary-900/50 transition-colors"
                                                title="File Claim">
                                                <i class="fas fa-plus-circle mr-1.5"></i> File Claim
                                            </a>
                                            @elseif($isExpiringSoon && !$isClaimed)
                                            <a href="{{ route('insurance.create', ['bill_item_id' => $policy['id']]) }}"
                                                class="inline-flex items-center px-3 py-1.5 text-sm bg-orange-50 dark:bg-orange-900/30 text-orange-600 dark:text-orange-400 rounded-lg hover:bg-orange-100 dark:hover:bg-orange-900/50 transition-colors"
                                                title="File Claim">
                                                <i class="fas fa-exclamation-triangle mr-1.5"></i> File Claim
                                            </a>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            @endif

            {{-- Insurance Claims Section --}}
            @if(($insuranceData['claims'] ?? collect())->count() > 0)
            <div class="mt-8">
                <h2 class="text-lg font-semibold text-gray-800 dark:text-white flex items-center gap-2 mb-4">
                    <i class="fas fa-file-invoice text-primary-500"></i>
                    Insurance Claims
                    <span class="text-xs text-gray-500 font-normal">({{ $insuranceData['claims']->count() }} claims)</span>
                </h2>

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
                                @foreach($insuranceData['claims'] as $claim)
                                @php
                                $statusColors = [
                                'pending' => 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/30 dark:text-yellow-400',
                                'approved' => 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-400',
                                'rejected' => 'bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-400',
                                ];
                                $statusIcons = [
                                'pending' => 'fa-clock',
                                'approved' => 'fa-check-circle',
                                'rejected' => 'fa-times-circle',
                                ];
                                @endphp
                                <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                                    <td class="px-6 py-4 font-medium text-gray-800 dark:text-white">{{ $claim['claim_number'] }}</td>
                                    <td class="px-6 py-4">
                                        <div>
                                            <p class="font-medium text-gray-800 dark:text-white">{{ $claim['customer_name'] ?? 'N/A' }}</p>
                                            @if(isset($claim['customer_phone']) && $claim['customer_phone'])
                                            <p class="text-sm text-gray-500 dark:text-gray-400">{{ $claim['customer_phone'] }}</p>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 text-gray-800 dark:text-white">{{ $claim['product_name'] }}</td>
                                    <td class="px-6 py-4 text-gray-600 dark:text-gray-400">{{ $claim['workshop_name'] ?? '-' }}</td>
                                    <td class="px-6 py-4 text-gray-600 dark:text-gray-400">{{ display_date_short($claim['accident_date']) }}</td>
                                    <td class="px-6 py-4 text-gray-800 dark:text-white font-medium">Rs {{ number_format($claim['estimated_amount'], 2) }}</td>
                                    <td class="px-6 py-4">
                                        <span class="inline-flex items-center px-3 py-1 text-sm font-medium rounded-full {{ $statusColors[$claim['status']] ?? $statusColors['pending'] }}">
                                            <i class="fas {{ $statusIcons[$claim['status']] ?? 'fa-spinner' }} mr-1.5"></i>
                                            {{ $claim['status_label'] }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="flex items-center space-x-2">
                                            <a href="{{ route('insurance.show', $claim['id']) }}"
                                                class="p-2 text-gray-500 hover:text-primary-500 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg transition-colors"
                                                title="View Claim">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            @if(($claim['status'] ?? 'pending') === 'pending')
                                            <a href="{{ route('insurance.edit', $claim['id']) }}"
                                                class="p-2 text-gray-500 hover:text-primary-500 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg transition-colors"
                                                title="Edit Claim">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            @endif

            @if(($insuranceData['active_policies'] ?? collect())->count() == 0 && ($insuranceData['claims'] ?? collect())->count() == 0)
            <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700 p-12 text-center">
                <div class="flex flex-col items-center">
                    <div class="w-20 h-20 bg-gray-100 dark:bg-gray-700 rounded-full flex items-center justify-center mb-4">
                        <i class="fas fa-shield-heart text-gray-400 dark:text-gray-500 text-3xl"></i>
                    </div>
                    <p class="text-gray-500 dark:text-gray-400 text-lg">No insurance information available</p>
                    <p class="text-sm text-gray-400 dark:text-gray-500 mt-1">Insurance policies are automatically created when products with insurance are sold</p>
                </div>
            </div>
            @endif
        </div>
        @endif
    </div>
</div>
</div>

{{-- Cancel Bill Modal --}}
<div id="cancelModal" class="fixed inset-0 z-50 hidden overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
    <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
        <div class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity" aria-hidden="true"></div>
        <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>
        <div class="inline-block align-bottom bg-white dark:bg-gray-800 rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full">
            <form action="{{ route('sales.cancel', $bill) }}" method="POST">
                @csrf
                <div class="bg-white dark:bg-gray-800 px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
                    <div class="sm:flex sm:items-start">
                        <div class="mx-auto flex-shrink-0 flex items-center justify-center h-12 w-12 rounded-full bg-red-100 dark:bg-red-900/30 sm:mx-0 sm:h-10 sm:w-10">
                            <i class="fas fa-exclamation-triangle text-red-600"></i>
                        </div>
                        <div class="mt-3 text-center sm:mt-0 sm:ml-4 sm:text-left">
                            <h3 class="text-lg leading-6 font-medium text-gray-900 dark:text-white" id="modal-title">
                                Cancel Bill #{{ $bill->bill_number }}
                            </h3>
                            <div class="mt-2">
                                <p class="text-sm text-gray-500 dark:text-gray-400">
                                    Are you sure you want to cancel this bill? This action cannot be undone.
                                    Stock will be restored for all products.
                                </p>
                                <div class="mt-3">
                                    <label for="cancellation_reason" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Cancellation Reason</label>
                                    <textarea name="cancellation_reason" id="cancellation_reason" rows="3" required
                                        class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white shadow-sm focus:border-red-500 focus:ring-red-500"></textarea>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="bg-gray-50 dark:bg-gray-700/50 px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse">
                    <button type="submit" class="w-full inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-red-600 text-base font-medium text-white hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-red-500 sm:ml-3 sm:w-auto sm:text-sm">
                        Cancel Bill
                    </button>
                    <button type="button" onclick="closeCancelModal()" class="mt-3 w-full inline-flex justify-center rounded-md border border-gray-300 dark:border-gray-600 shadow-sm px-4 py-2 bg-white dark:bg-gray-800 text-base font-medium text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary-500 sm:mt-0 sm:ml-3 sm:w-auto sm:text-sm">
                        Close
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('styles')
<style>
    [x-cloak] {
        display: none !important;
    }
</style>
@endpush

@push('scripts')
<script>
    function confirmCancel() {
        document.getElementById('cancelModal').classList.remove('hidden');
    }

    function closeCancelModal() {
        document.getElementById('cancelModal').classList.add('hidden');
    }

    // Close modal on escape key
    document.addEventListener('keydown', function(event) {
        if (event.key === 'Escape') {
            closeCancelModal();
        }
    });
</script>
@endpush
@endsection