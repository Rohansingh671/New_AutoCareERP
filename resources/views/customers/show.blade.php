@extends('layouts.app')

@section('title', $customer->name)

@section('content')
<div class="space-y-6">
    {{-- Header --}}
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-white">{{ $customer->name }}</h1>
            <p class="text-gray-500 dark:text-gray-400 mt-1">Customer Details</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('customers.edit', $customer) }}" @click.prevent="openTab('{{ route('customers.edit', $customer) }}', 'Edit Customer', 'fa-user-edit')"
                class="inline-flex items-center px-4 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors">
                <i class="fas fa-edit mr-2"></i> Edit
            </a>
            <a href="{{ route('customers.index') }}" @click.prevent="openTab('{{ route('customers.index') }}', 'Customers', 'fa-users')" class="text-gray-500 hover:text-gray-700 dark:text-gray-400">
                <i class="fas fa-arrow-left mr-2"></i>Back
            </a>
        </div>
    </div>

    {{-- Customer Status Badge --}}
    <div class="flex items-center gap-2">
        {!! $customer->status_badge !!}
        @if(!$customer->is_active)
        <span class="px-2 py-1 text-xs rounded-full bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-400">Inactive</span>
        @endif
    </div>

    {{-- Customer Information Card --}}
    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700 p-6">
        <h2 class="text-lg font-semibold text-gray-800 dark:text-white mb-4 flex items-center gap-2">
            <i class="fas fa-user-circle text-primary-500"></i> Customer Information
        </h2>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
            <div>
                <p class="text-xs text-gray-500 uppercase mb-1">Customer ID</p>
                <p class="text-sm font-medium text-gray-800 dark:text-white">{{ $customer->customer_id ?? '-' }}</p>
            </div>
            <div>
                <p class="text-xs text-gray-500 uppercase mb-1">Full Name</p>
                <p class="text-sm font-medium text-gray-800 dark:text-white">{{ $customer->name }}</p>
            </div>
            <div>
                <p class="text-xs text-gray-500 uppercase mb-1">Type</p>
                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium {{ $customer->type === 'business' ? 'bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-400' : 'bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-300' }}">
                    {{ ucfirst($customer->type) }}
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
                <p class="text-xs text-gray-500 uppercase mb-1">Husband/Wife Name</p>
                <p class="text-sm font-medium text-gray-800 dark:text-white">{{ $customer->spouse_name ?? '-' }}</p>
            </div>
            <div>
                <p class="text-xs text-gray-500 uppercase mb-1">Date of Birth</p>
                <p class="text-sm font-medium text-gray-800 dark:text-white">{{ $customer->date_of_birth ? display_date($customer->date_of_birth) : '-' }}</p>
            </div>
            <div>
                <p class="text-xs text-gray-500 uppercase mb-1">Gender</p>
                <p class="text-sm font-medium text-gray-800 dark:text-white">{{ ucfirst($customer->gender ?? '-') }}</p>
            </div>
            <div>
                <p class="text-xs text-gray-500 uppercase mb-1">Contact Number</p>
                <p class="text-sm font-medium text-gray-800 dark:text-white">{{ $customer->phone ?? '-' }}</p>
            </div>
            <div>
                <p class="text-xs text-gray-500 uppercase mb-1">Alternate Contact</p>
                <p class="text-sm font-medium text-gray-800 dark:text-white">{{ $customer->alternate_contact_number ?? '-' }}</p>
            </div>
            <div>
                <p class="text-xs text-gray-500 uppercase mb-1">Email</p>
                <p class="text-sm font-medium text-gray-800 dark:text-white">{{ $customer->email ?? '-' }}</p>
            </div>
        </div>
    </div>

    {{-- Address Information Card --}}
    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700 p-6">
        <h2 class="text-lg font-semibold text-gray-800 dark:text-white mb-4 flex items-center gap-2">
            <i class="fas fa-map-marker-alt text-primary-500"></i> Address Information
        </h2>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            <div>
                <p class="text-xs text-gray-500 uppercase mb-1">Present Address</p>
                <p class="text-sm font-medium text-gray-800 dark:text-white">{{ $customer->present_address ?? '-' }}</p>
            </div>
            <div>
                <p class="text-xs text-gray-500 uppercase mb-1">Permanent Address</p>
                <p class="text-sm font-medium text-gray-800 dark:text-white">{{ $customer->permanent_address ?? '-' }}</p>
            </div>
            <div>
                <p class="text-xs text-gray-500 uppercase mb-1">Short Address (Legacy)</p>
                <p class="text-sm font-medium text-gray-800 dark:text-white">{{ $customer->address ?? '-' }}</p>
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
    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700 p-6">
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
                <p class="text-sm font-medium text-gray-800 dark:text-white">{{ $customer->monthly_income ? 'Rs. ' . number_format($customer->monthly_income, 2) : '-' }}</p>
            </div>
            <div>
                <p class="text-xs text-gray-500 uppercase mb-1">Business Details</p>
                <p class="text-sm font-medium text-gray-800 dark:text-white">{{ $customer->business_details ?? '-' }}</p>
            </div>
            <div>
                <p class="text-xs text-gray-500 uppercase mb-1">PAN/VAT Number</p>
                <p class="text-sm font-medium text-gray-800 dark:text-white">{{ $customer->tax_number ?? '-' }}</p>
            </div>
            <div>
                <p class="text-xs text-gray-500 uppercase mb-1">Credit Limit</p>
                <p class="text-sm font-medium text-gray-800 dark:text-white">Rs. {{ number_format($customer->credit_limit, 2) }}</p>
            </div>
            <div>
                <p class="text-xs text-gray-500 uppercase mb-1">Payment Terms</p>
                <p class="text-sm font-medium text-gray-800 dark:text-white">{{ $customer->payment_terms_days ? $customer->payment_terms_days . ' days' : '-' }}</p>
            </div>
            <div>
                <p class="text-xs text-gray-500 uppercase mb-1">Opening Balance</p>
                <p class="text-sm font-medium text-gray-800 dark:text-white">Rs. {{ number_format($customer->opening_balance, 2) }}</p>
            </div>
            <div>
                <p class="text-xs text-gray-500 uppercase mb-1">Notes</p>
                <p class="text-sm font-medium text-gray-800 dark:text-white">{{ $customer->status_notes ?? '-' }}</p>
            </div>
        </div>
    </div>

    {{-- Citizenship Information Card --}}
    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700 p-6">
        <h2 class="text-lg font-semibold text-gray-800 dark:text-white mb-4 flex items-center gap-2">
            <i class="fas fa-id-card text-primary-500"></i> Citizenship & Passport Information
        </h2>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            <div>
                <p class="text-xs text-gray-500 uppercase mb-1">Citizenship Number</p>
                <p class="text-sm font-medium text-gray-800 dark:text-white">{{ $customer->citizenship_number ?? '-' }}</p>
            </div>
            <div>
                <p class="text-xs text-gray-500 uppercase mb-1">Citizenship Issued Date</p>
                <p class="text-sm font-medium text-gray-800 dark:text-white">{{ $customer->citizenship_issued_date ? display_date($customer->citizenship_issued_date) : '-' }}</p>
            </div>
            <div>
                <p class="text-xs text-gray-500 uppercase mb-1">Issued District/Location</p>
                <p class="text-sm font-medium text-gray-800 dark:text-white">{{ $customer->citizenship_issued_location ?? '-' }}</p>
            </div>
            <div>
                <p class="text-xs text-gray-500 uppercase mb-1">Passport Number</p>
                <p class="text-sm font-medium text-gray-800 dark:text-white">{{ $customer->passport_number ?? '-' }}</p>
            </div>
        </div>
    </div>

    {{-- Guarantor Information Card --}}
    @if($customer->guarantor_name || $customer->guarantor_phone || $customer->guarantor_address)
    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700 p-6">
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

    {{-- Stats --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700 p-4">
            <p class="text-xs text-gray-500 uppercase">Total Purchases</p>
            <p class="text-xl font-bold text-gray-800 dark:text-white">Rs. {{ number_format($totalPurchases ?? 0, 2) }}</p>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700 p-4">
            <p class="text-xs text-gray-500 uppercase">Outstanding Balance</p>
            <p class="text-xl font-bold text-red-600">Rs. {{ number_format($outstandingBalance ?? 0, 2) }}</p>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700 p-4">
            <p class="text-xs text-gray-500 uppercase">Last Purchase</p>
            <p class="text-xl font-bold text-gray-800 dark:text-white">{{ ($lastPurchaseDate ?? null) ? display_date_short($lastPurchaseDate) : 'N/A' }}</p>
        </div>
    </div>

    {{-- Documents Section --}}
    @php
    $hasDocuments = $customer->customer_photo || $customer->citizenship_front || $customer->citizenship_back ||
    $customer->license_copy || $customer->pan_copy || $customer->passport_photo ||
    $customer->agreement_papers || $customer->finance_documents || $customer->cheque_copy ||
    $customer->land_documents || $customer->electricity_bill || $customer->billbook_copy ||
    $customer->jachpass_copy || $customer->insurance_copy || $customer->other_documents ||
    $customer->guarantor_citizenship_front || $customer->guarantor_citizenship_back || $customer->guarantor_photo;
    @endphp

    @if($hasDocuments)
    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700 p-6">
        <h2 class="text-lg font-semibold text-gray-800 dark:text-white mb-4 flex items-center gap-2">
            <i class="fas fa-file-alt text-primary-500"></i> Documents
        </h2>
        <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-3">
            @if($customer->customer_photo)
            <a href="{{ Storage::url($customer->customer_photo) }}" target="_blank" class="flex items-center gap-2 p-2 bg-gray-50 dark:bg-gray-700/30 rounded-lg hover:bg-primary-50 dark:hover:bg-primary-900/20 transition-colors">
                <i class="fas fa-image text-blue-500"></i>
                <span class="text-sm text-gray-600 dark:text-gray-400">Customer Photo</span>
            </a>
            @endif
            @if($customer->citizenship_front)
            <a href="{{ Storage::url($customer->citizenship_front) }}" target="_blank" class="flex items-center gap-2 p-2 bg-gray-50 dark:bg-gray-700/30 rounded-lg hover:bg-primary-50 dark:hover:bg-primary-900/20 transition-colors">
                <i class="fas fa-id-card text-green-500"></i>
                <span class="text-sm text-gray-600 dark:text-gray-400">Citizenship Front</span>
            </a>
            @endif
            @if($customer->citizenship_back)
            <a href="{{ Storage::url($customer->citizenship_back) }}" target="_blank" class="flex items-center gap-2 p-2 bg-gray-50 dark:bg-gray-700/30 rounded-lg hover:bg-primary-50 dark:hover:bg-primary-900/20 transition-colors">
                <i class="fas fa-id-card text-green-500"></i>
                <span class="text-sm text-gray-600 dark:text-gray-400">Citizenship Back</span>
            </a>
            @endif
            @if($customer->license_copy)
            <a href="{{ Storage::url($customer->license_copy) }}" target="_blank" class="flex items-center gap-2 p-2 bg-gray-50 dark:bg-gray-700/30 rounded-lg hover:bg-primary-50 dark:hover:bg-primary-900/20 transition-colors">
                <i class="fas fa-id-card text-yellow-500"></i>
                <span class="text-sm text-gray-600 dark:text-gray-400">License Copy</span>
            </a>
            @endif
            @if($customer->pan_copy)
            <a href="{{ Storage::url($customer->pan_copy) }}" target="_blank" class="flex items-center gap-2 p-2 bg-gray-50 dark:bg-gray-700/30 rounded-lg hover:bg-primary-50 dark:hover:bg-primary-900/20 transition-colors">
                <i class="fas fa-file-invoice text-purple-500"></i>
                <span class="text-sm text-gray-600 dark:text-gray-400">PAN Copy</span>
            </a>
            @endif
            @if($customer->passport_photo)
            <a href="{{ Storage::url($customer->passport_photo) }}" target="_blank" class="flex items-center gap-2 p-2 bg-gray-50 dark:bg-gray-700/30 rounded-lg hover:bg-primary-50 dark:hover:bg-primary-900/20 transition-colors">
                <i class="fas fa-passport text-indigo-500"></i>
                <span class="text-sm text-gray-600 dark:text-gray-400">Passport Photo</span>
            </a>
            @endif
            @if($customer->agreement_papers)
            <a href="{{ Storage::url($customer->agreement_papers) }}" target="_blank" class="flex items-center gap-2 p-2 bg-gray-50 dark:bg-gray-700/30 rounded-lg hover:bg-primary-50 dark:hover:bg-primary-900/20 transition-colors">
                <i class="fas fa-file-pdf text-red-500"></i>
                <span class="text-sm text-gray-600 dark:text-gray-400">Agreement Papers</span>
            </a>
            @endif
            @if($customer->finance_documents)
            <a href="{{ Storage::url($customer->finance_documents) }}" target="_blank" class="flex items-center gap-2 p-2 bg-gray-50 dark:bg-gray-700/30 rounded-lg hover:bg-primary-50 dark:hover:bg-primary-900/20 transition-colors">
                <i class="fas fa-chart-line text-orange-500"></i>
                <span class="text-sm text-gray-600 dark:text-gray-400">Finance Documents</span>
            </a>
            @endif
            @if($customer->cheque_copy)
            <a href="{{ Storage::url($customer->cheque_copy) }}" target="_blank" class="flex items-center gap-2 p-2 bg-gray-50 dark:bg-gray-700/30 rounded-lg hover:bg-primary-50 dark:hover:bg-primary-900/20 transition-colors">
                <i class="fas fa-money-check-alt text-teal-500"></i>
                <span class="text-sm text-gray-600 dark:text-gray-400">Cheque Copy</span>
            </a>
            @endif
            @if($customer->land_documents)
            <a href="{{ Storage::url($customer->land_documents) }}" target="_blank" class="flex items-center gap-2 p-2 bg-gray-50 dark:bg-gray-700/30 rounded-lg hover:bg-primary-50 dark:hover:bg-primary-900/20 transition-colors">
                <i class="fas fa-landmark text-emerald-500"></i>
                <span class="text-sm text-gray-600 dark:text-gray-400">Land Documents</span>
            </a>
            @endif
            @if($customer->electricity_bill)
            <a href="{{ Storage::url($customer->electricity_bill) }}" target="_blank" class="flex items-center gap-2 p-2 bg-gray-50 dark:bg-gray-700/30 rounded-lg hover:bg-primary-50 dark:hover:bg-primary-900/20 transition-colors">
                <i class="fas fa-bolt text-yellow-500"></i>
                <span class="text-sm text-gray-600 dark:text-gray-400">Electricity Bill</span>
            </a>
            @endif
            @if($customer->billbook_copy)
            <a href="{{ Storage::url($customer->billbook_copy) }}" target="_blank" class="flex items-center gap-2 p-2 bg-gray-50 dark:bg-gray-700/30 rounded-lg hover:bg-primary-50 dark:hover:bg-primary-900/20 transition-colors">
                <i class="fas fa-book text-blue-500"></i>
                <span class="text-sm text-gray-600 dark:text-gray-400">BillBook Copy</span>
            </a>
            @endif
            @if($customer->jachpass_copy)
            <a href="{{ Storage::url($customer->jachpass_copy) }}" target="_blank" class="flex items-center gap-2 p-2 bg-gray-50 dark:bg-gray-700/30 rounded-lg hover:bg-primary-50 dark:hover:bg-primary-900/20 transition-colors">
                <i class="fas fa-file-alt text-pink-500"></i>
                <span class="text-sm text-gray-600 dark:text-gray-400">Jachpass Copy</span>
            </a>
            @endif
            @if($customer->insurance_copy)
            <a href="{{ Storage::url($customer->insurance_copy) }}" target="_blank" class="flex items-center gap-2 p-2 bg-gray-50 dark:bg-gray-700/30 rounded-lg hover:bg-primary-50 dark:hover:bg-primary-900/20 transition-colors">
                <i class="fas fa-shield-alt text-cyan-500"></i>
                <span class="text-sm text-gray-600 dark:text-gray-400">Insurance Copy</span>
            </a>
            @endif
            @if($customer->guarantor_citizenship_front)
            <a href="{{ Storage::url($customer->guarantor_citizenship_front) }}" target="_blank" class="flex items-center gap-2 p-2 bg-gray-50 dark:bg-gray-700/30 rounded-lg hover:bg-primary-50 dark:hover:bg-primary-900/20 transition-colors">
                <i class="fas fa-id-card text-green-500"></i>
                <span class="text-sm text-gray-600 dark:text-gray-400">Guarantor Citizenship Front</span>
            </a>
            @endif
            @if($customer->guarantor_citizenship_back)
            <a href="{{ Storage::url($customer->guarantor_citizenship_back) }}" target="_blank" class="flex items-center gap-2 p-2 bg-gray-50 dark:bg-gray-700/30 rounded-lg hover:bg-primary-50 dark:hover:bg-primary-900/20 transition-colors">
                <i class="fas fa-id-card text-green-500"></i>
                <span class="text-sm text-gray-600 dark:text-gray-400">Guarantor Citizenship Back</span>
            </a>
            @endif
            @if($customer->guarantor_photo)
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

    {{-- Ledger Link --}}
    <div class="flex">
        <a href="{{ route('customers.ledger', $customer) }}" @click.prevent="openTab('{{ route('customers.ledger', $customer) }}', 'Customer Ledger', 'fa-book')"
            class="inline-flex items-center px-4 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors">
            <i class="fas fa-book mr-2"></i> View Ledger
        </a>
    </div>

    {{-- Recent Bills --}}
    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700">
        <div class="px-6 py-4 border-b border-gray-100 dark:border-gray-700">
            <h2 class="text-lg font-semibold text-gray-800 dark:text-white">Recent Bills</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr class="bg-gray-50 dark:bg-gray-700/50">
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Bill Number</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Date</th>
                        <th class="px-6 py-3 text-right text-xs font-semibold text-gray-500 uppercase">Total</th>
                        <th class="px-6 py-3 text-center text-xs font-semibold text-gray-500 uppercase">Payment Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    @forelse($recentBills ?? [] as $bill)
                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/30">
                        <td class="px-6 py-3 text-sm font-medium text-primary-500">
                            <a href="{{ route('bills.show', $bill) }}" @click.prevent="openTab('{{ route('bills.show', $bill) }}', 'Bill #{{ $bill->bill_number }}', 'fa-file-invoice')" class="hover:underline">
                                {{ $bill->bill_number }}
                            </a>
                        </td>
                        <td class="px-6 py-3 text-sm text-gray-600 dark:text-gray-300">{{ display_date_short($bill->bill_date) }}</td>
                        <td class="px-6 py-3 text-sm text-right text-gray-800 dark:text-white font-medium">Rs. {{ number_format($bill->total_amount, 2) }}</td>
                        <td class="px-6 py-3 text-sm text-center">
                            @if($bill->payment_status === 'paid')
                            <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-400">Paid</span>
                            @elseif($bill->payment_status === 'partial')
                            <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-yellow-100 text-yellow-700 dark:bg-yellow-900/30 dark:text-yellow-400">Partial</span>
                            @else
                            <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-400">Unpaid</span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="4" class="px-6 py-12 text-center text-gray-400">
                            <i class="fas fa-file-invoice text-4xl mb-3 block"></i>
                            No bills found for this customer.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection