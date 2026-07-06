@extends('layouts.app')

@section('title', isset($customer) ? 'Edit Customer' : 'Add Customer')

@section('content')
<div class="space-y-6">
    {{-- Header --}}
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-white">{{ isset($customer) ? 'Edit Customer' : 'Add Customer' }}</h1>
            <p class="text-gray-500 dark:text-gray-400 mt-1">{{ isset($customer) ? 'Update customer information' : 'Create a new customer record' }}</p>
        </div>
        <a href="{{ route('customers.index') }}" @click.prevent="openTab('{{ route('customers.index') }}', 'Customers', 'fa-users')" class="text-gray-500 hover:text-gray-700 dark:text-gray-400">
            <i class="fas fa-arrow-left mr-2"></i>Back
        </a>
    </div>

    {{-- Form --}}
    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700 p-6">
        <form method="POST" action="{{ isset($customer) ? route('customers.update', $customer) : route('customers.store') }}" enctype="multipart/form-data">
        @csrf
        @if(isset($customer))
        @method('PUT')
        @endif

        {{-- Customer Details Card --}}
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-visible">
            <div class="px-6 py-4 border-b border-gray-100 dark:border-gray-700 bg-gray-50 dark:bg-gray-900/30">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white flex items-center gap-2">
                    <i class="fas fa-user text-primary-500"></i> Customer Details
                </h3>
            </div>
            <div class="p-6">
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                    {{-- Customer ID --}}
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Customer ID</label>
                        <input type="text" name="customer_id" value="{{ old('customer_id', $customer->customer_id ?? '') }}"
                            class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-gray-50 dark:bg-gray-700/50 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                            placeholder="Auto-generated" readonly>
                    </div>

                    {{-- Full Name --}}
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Full Name <span class="text-red-500">*</span></label>
                        <input type="text" name="name" value="{{ old('name', $customer->name ?? '') }}" required
                            class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                            placeholder="Enter full name">
                        @error('name')
                        <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Father's Name --}}
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Father's Name</label>
                        <input type="text" name="father_name" value="{{ old('father_name', $customer->father_name ?? '') }}"
                            class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                            placeholder="Enter father's name">
                        @error('father_name')
                        <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Grandfather's Name --}}
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Grandfather's Name</label>
                        <input type="text" name="grandfather_name" value="{{ old('grandfather_name', $customer->grandfather_name ?? '') }}"
                            class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                            placeholder="Enter grandfather's name">
                        @error('grandfather_name')
                        <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Spouse Name --}}
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Husband/Wife Name</label>
                        <input type="text" name="spouse_name" value="{{ old('spouse_name', $customer->spouse_name ?? '') }}"
                            class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                            placeholder="Enter spouse name">
                        @error('spouse_name')
                        <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Date of Birth --}}
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Date of Birth <span class="text-red-500">*</span></label>
                        <x-date-input name="date_of_birth" :value="old('date_of_birth', isset($customer) && $customer->date_of_birth ? $customer->date_of_birth->toDateString() : '')" required />
                        @error('date_of_birth')
                        <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Gender --}}
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Gender</label>
                        <select name="gender" class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                            <option value="">Select Gender</option>
                            <option value="male" {{ old('gender', $customer->gender ?? '') == 'male' ? 'selected' : '' }}>Male</option>
                            <option value="female" {{ old('gender', $customer->gender ?? '') == 'female' ? 'selected' : '' }}>Female</option>
                            <option value="other" {{ old('gender', $customer->gender ?? '') == 'other' ? 'selected' : '' }}>Other</option>
                        </select>
                        @error('gender')
                        <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Contact Number --}}
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Contact Number <span class="text-red-500">*</span></label>
                        <input type="tel" name="phone" value="{{ old('phone', $customer->phone ?? '') }}" required
                            class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                            placeholder="Enter contact number">
                        @error('phone')
                        <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Alternate Contact Number --}}
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Alternate Contact Number</label>
                        <input type="tel" name="alternate_contact_number" value="{{ old('alternate_contact_number', $customer->alternate_contact_number ?? '') }}"
                            class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                            placeholder="Alternate contact number">
                        @error('alternate_contact_number')
                        <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Email --}}
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Email Address</label>
                        <input type="email" name="email" value="{{ old('email', $customer->email ?? '') }}"
                            class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                            placeholder="email@example.com">
                        @error('email')
                        <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Present Address --}}
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Present Address</label>
                        <input type="text" name="present_address" value="{{ old('present_address', $customer->present_address ?? '') }}"
                            class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                            placeholder="Present address">
                        @error('present_address')
                        <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Permanent Address --}}
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Permanent Address</label>
                        <input type="text" name="permanent_address" value="{{ old('permanent_address', $customer->permanent_address ?? '') }}"
                            class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                            placeholder="Permanent address">
                        @error('permanent_address')
                        <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Province --}}
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Province</label>
                        <input type="text" name="province" value="{{ old('province', $customer->province ?? '') }}"
                            class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                            placeholder="Province">
                        @error('province')
                        <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- District --}}
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">District</label>
                        <input type="text" name="district" value="{{ old('district', $customer->district ?? '') }}"
                            class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                            placeholder="District">
                        @error('district')
                        <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Municipality --}}
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Municipality</label>
                        <input type="text" name="municipality" value="{{ old('municipality', $customer->municipality ?? '') }}"
                            class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                            placeholder="Municipality">
                        @error('municipality')
                        <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Ward --}}
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Ward No.</label>
                        <input type="number" name="ward" value="{{ old('ward', $customer->ward ?? '') }}"
                            class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                            placeholder="Ward number">
                        @error('ward')
                        <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Occupation --}}
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Occupation</label>
                        <input type="text" name="occupation" value="{{ old('occupation', $customer->occupation ?? '') }}"
                            class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                            placeholder="Occupation">
                        @error('occupation')
                        <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Monthly Income --}}
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Monthly Income (Rs)</label>
                        <input type="number" name="monthly_income" step="0.01" value="{{ old('monthly_income', $customer->monthly_income ?? '') }}"
                            class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                            placeholder="Monthly income amount">
                        @error('monthly_income')
                        <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Business Details --}}
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Business Details</label>
                        <input type="text" name="business_details" value="{{ old('business_details', $customer->business_details ?? '') }}"
                            class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                            placeholder="Business details">
                        @error('business_details')
                        <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- PAN/VAT Number --}}
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">PAN/VAT Number</label>
                        <input type="text" name="tax_number" value="{{ old('tax_number', $customer->tax_number ?? '') }}"
                            class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                            placeholder="PAN/VAT number">
                        @error('tax_number')
                        <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Type --}}
                    <div>
                        <label for="type" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Type</label>
                        <select name="type" id="type"
                            class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                            <option value="individual" {{ old('type', $customer->type ?? '') === 'individual' ? 'selected' : '' }}>Individual</option>
                            <option value="business" {{ old('type', $customer->type ?? '') === 'business' ? 'selected' : '' }}>Business</option>
                        </select>
                        @error('type')
                        <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Firm/Company Name --}}
                    <div>
                        <label for="firm_name" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Firm/Company Name (if any)</label>
                        <input type="text" name="firm_name" id="firm_name" value="{{ old('firm_name', $customer->firm_name ?? '') }}"
                            class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent" placeholder="Firm/Company name">
                        @error('firm_name')
                        <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Credit Limit --}}
                    <div>
                        <label for="credit_limit" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Credit Limit</label>
                        <input type="number" name="credit_limit" id="credit_limit" step="0.01" value="{{ old('credit_limit', $customer->credit_limit ?? '0') }}"
                            class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                        @error('credit_limit')
                        <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Payment Terms Days --}}
                    <div>
                        <label for="payment_terms_days" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Payment Terms (Days)</label>
                        <input type="number" name="payment_terms_days" id="payment_terms_days" value="{{ old('payment_terms_days', $customer->payment_terms_days ?? '') }}"
                            class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent" placeholder="Number of days for payment terms" min="0">
                        @error('payment_terms_days')
                        <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Opening Balance --}}
                    <div>
                        <label for="opening_balance" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Opening Balance</label>
                        <input type="number" name="opening_balance" id="opening_balance" step="0.01" value="{{ old('opening_balance', $customer->opening_balance ?? '0') }}"
                            class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                        @error('opening_balance')
                        <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Citizenship Number --}}
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Citizenship Number</label>
                        <input type="text" name="citizenship_number" value="{{ old('citizenship_number', $customer->citizenship_number ?? '') }}"
                            class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                            placeholder="Citizenship number">
                        @error('citizenship_number')
                        <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Citizenship Issued Date --}}
                    <div>
                        <label for="citizenship_issued_date" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Citizenship Issued Date</label>
                        <x-date-input name="citizenship_issued_date" :value="old('citizenship_issued_date', isset($customer) && $customer->citizenship_issued_date ? $customer->citizenship_issued_date->toDateString() : '')" />
                        @error('citizenship_issued_date')
                            <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Citizenship Issued Location --}}
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Citizenship Issued Location</label>
                        <input type="text" name="citizenship_issued_location" value="{{ old('citizenship_issued_location', $customer->citizenship_issued_location ?? '') }}"
                            class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                            placeholder="Issued district/location">
                        @error('citizenship_issued_location')
                        <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Passport Number --}}
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Passport Number (Optional)</label>
                        <input type="text" name="passport_number" value="{{ old('passport_number', $customer->passport_number ?? '') }}"
                            class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                            placeholder="Passport number">
                        @error('passport_number')
                        <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </div>
        </div>

        {{-- Guarantor Details Card --}}
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden mt-6">
            <div class="px-6 py-4 border-b border-gray-100 dark:border-gray-700 bg-gray-50 dark:bg-gray-900/30">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white flex items-center gap-2">
                    <i class="fas fa-handshake text-primary-500"></i> Guarantor Details
                </h3>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Information about the guarantor (if applicable)</p>
            </div>
            <div class="p-6">
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                    {{-- Guarantor Full Name --}}
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Guarantor Full Name</label>
                        <input type="text" name="guarantor_name" value="{{ old('guarantor_name', $customer->guarantor_name ?? '') }}"
                            class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                            placeholder="Enter guarantor full name">
                        @error('guarantor_name')
                        <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Guarantor Mobile Number --}}
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Mobile Number</label>
                        <input type="tel" name="guarantor_phone" value="{{ old('guarantor_phone', $customer->guarantor_phone ?? '') }}"
                            class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                            placeholder="Guarantor mobile number">
                        @error('guarantor_phone')
                        <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Guarantor Address --}}
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Address</label>
                        <input type="text" name="guarantor_address" value="{{ old('guarantor_address', $customer->guarantor_address ?? '') }}"
                            class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                            placeholder="Guarantor address">
                        @error('guarantor_address')
                        <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Guarantor Citizenship Number --}}
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Citizenship Number</label>
                        <input type="text" name="guarantor_citizenship" value="{{ old('guarantor_citizenship', $customer->guarantor_citizenship ?? '') }}"
                            class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                            placeholder="Guarantor citizenship number">
                        @error('guarantor_citizenship')
                        <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Relation With Customer --}}
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Relation With Customer</label>
                        <select name="guarantor_relation" class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                            <option value="">Select Relation</option>
                            <option value="father" {{ old('guarantor_relation', $customer->guarantor_relation ?? '') == 'father' ? 'selected' : '' }}>Father</option>
                            <option value="mother" {{ old('guarantor_relation', $customer->guarantor_relation ?? '') == 'mother' ? 'selected' : '' }}>Mother</option>
                            <option value="brother" {{ old('guarantor_relation', $customer->guarantor_relation ?? '') == 'brother' ? 'selected' : '' }}>Brother</option>
                            <option value="sister" {{ old('guarantor_relation', $customer->guarantor_relation ?? '') == 'sister' ? 'selected' : '' }}>Sister</option>
                            <option value="spouse" {{ old('guarantor_relation', $customer->guarantor_relation ?? '') == 'spouse' ? 'selected' : '' }}>Spouse</option>
                            <option value="relative" {{ old('guarantor_relation', $customer->guarantor_relation ?? '') == 'relative' ? 'selected' : '' }}>Relative</option>
                            <option value="friend" {{ old('guarantor_relation', $customer->guarantor_relation ?? '') == 'friend' ? 'selected' : '' }}>Friend</option>
                            <option value="other" {{ old('guarantor_relation', $customer->guarantor_relation ?? '') == 'other' ? 'selected' : '' }}>Other</option>
                        </select>
                        @error('guarantor_relation')
                        <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Guarantor Occupation --}}
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Occupation</label>
                        <input type="text" name="guarantor_occupation" value="{{ old('guarantor_occupation', $customer->guarantor_occupation ?? '') }}"
                            class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                            placeholder="Guarantor occupation">
                        @error('guarantor_occupation')
                        <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                {{-- Guarantor Documents Section --}}
                <div class="mt-6 pt-6 border-t border-gray-100 dark:border-gray-700">
                    <h4 class="text-md font-medium text-gray-700 dark:text-gray-300 mb-4 flex items-center gap-2">
                        <i class="fas fa-file-upload text-primary-500"></i> Guarantor Documents
                    </h4>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Citizenship Front</label>
                            <input type="file" name="guarantor_citizenship_front" accept="image/*,application/pdf"
                                class="w-full text-sm text-gray-500 dark:text-gray-400 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-medium file:bg-primary-50 dark:file:bg-primary-900/20 file:text-primary-600 hover:file:bg-primary-100">
                            @if(isset($customer) && $customer->guarantor_citizenship_front)
                            <p class="mt-1 text-xs text-green-600 dark:text-green-400">
                                <i class="fas fa-check-circle"></i> File uploaded
                            </p>
                            @endif
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Citizenship Back</label>
                            <input type="file" name="guarantor_citizenship_back" accept="image/*,application/pdf"
                                class="w-full text-sm text-gray-500 dark:text-gray-400 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-medium file:bg-primary-50 dark:file:bg-primary-900/20 file:text-primary-600 hover:file:bg-primary-100">
                            @if(isset($customer) && $customer->guarantor_citizenship_back)
                            <p class="mt-1 text-xs text-green-600 dark:text-green-400">
                                <i class="fas fa-check-circle"></i> File uploaded
                            </p>
                            @endif
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Passport Size Photo</label>
                            <input type="file" name="guarantor_photo" accept="image/*"
                                class="w-full text-sm text-gray-500 dark:text-gray-400 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-medium file:bg-primary-50 dark:file:bg-primary-900/20 file:text-primary-600 hover:file:bg-primary-100">
                            @if(isset($customer) && $customer->guarantor_photo)
                            <p class="mt-1 text-xs text-green-600 dark:text-green-400">
                                <i class="fas fa-check-circle"></i> File uploaded
                            </p>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Customer Documents Card --}}
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden mt-6">
            <div class="px-6 py-4 border-b border-gray-100 dark:border-gray-700 bg-gray-50 dark:bg-gray-900/30">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white flex items-center gap-2">
                    <i class="fas fa-id-card text-primary-500"></i> Customer Documents
                </h3>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Upload customer photos and supporting documents</p>
            </div>
            <div class="p-6">
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Customer Photo</label>
                        <input type="file" name="customer_photo" accept="image/*"
                            class="w-full text-sm text-gray-500  dark:text-gray-400 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-medium file:bg-primary-50 dark:file:bg-primary-900/20 file:text-primary-600 hover:file:bg-primary-100">
                            @if(isset($customer) && $customer->customer_photo)
                            <p class="mt-1 text-xs text-green-600 dark:text-green-400">
                                <i class="fas fa-check-circle"></i> File uploaded
                            </p>
                            @endif
                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">JPG, PNG up to 2MB</p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Citizenship Front</label>
                        <input type="file" name="citizenship_front" accept="image/*,application/pdf"
                            class="w-full text-sm text-gray-500 dark:text-gray-400 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-medium file:bg-primary-50 dark:file:bg-primary-900/20 file:text-primary-600 hover:file:bg-primary-100">
                            @if(isset($customer) && $customer->citizenship_front)
                            <p class="mt-1 text-xs text-green-600 dark:text-green-400">
                                <i class="fas fa-check-circle"></i> File uploaded
                            </p>
                            @endif
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Citizenship Back</label>
                        <input type="file" name="citizenship_back" accept="image/*,application/pdf"
                            class="w-full text-sm text-gray-500 dark:text-gray-400 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-medium file:bg-primary-50 dark:file:bg-primary-900/20 file:text-primary-600 hover:file:bg-primary-100">
                            @if(isset($customer) && $customer->citizenship_back)
                            <p class="mt-1 text-xs text-green-600 dark:text-green-400">
                                <i class="fas fa-check-circle"></i> File uploaded
                            </p>
                            @endif
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">License Copy</label>
                        <input type="file" name="license_copy" accept="image/*,application/pdf"
                            class="w-full text-sm text-gray-500 dark:text-gray-400 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-medium file:bg-primary-50 dark:file:bg-primary-900/20 file:text-primary-600 hover:file:bg-primary-100">
                            @if(isset($customer) && $customer->license_copy)
                            <p class="mt-1 text-xs text-green-600 dark:text-green-400">
                                <i class="fas fa-check-circle"></i> File uploaded
                            </p>
                            @endif
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">PAN Copy</label>
                        <input type="file" name="pan_copy" accept="image/*,application/pdf"
                            class="w-full text-sm text-gray-500 dark:text-gray-400 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-medium file:bg-primary-50 dark:file:bg-primary-900/20 file:text-primary-600 hover:file:bg-primary-100">
                            @if(isset($customer) && $customer->pan_copy)
                            <p class="mt-1 text-xs text-green-600 dark:text-green-400">
                                <i class="fas fa-check-circle"></i> File uploaded
                            </p>
                            @endif
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Passport Size Photo</label>
                        <input type="file" name="passport_photo" accept="image/*"
                            class="w-full text-sm text-gray-500 dark:text-gray-400 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-medium file:bg-primary-50 dark:file:bg-primary-900/20 file:text-primary-600 hover:file:bg-primary-100">
                            @if(isset($customer) && $customer->passport_photo)
                            <p class="mt-1 text-xs text-green-600 dark:text-green-400">
                                <i class="fas fa-check-circle"></i> File uploaded
                            </p>
                            @endif
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Agreement Papers</label>
                        <input type="file" name="agreement_papers" accept=".pdf,.doc,.docx"
                            class="w-full text-sm text-gray-500 dark:text-gray-400 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-medium file:bg-primary-50 dark:file:bg-primary-900/20 file:text-primary-600 hover:file:bg-primary-100">
                            @if(isset($customer) && $customer->agreement_papers)
                            <p class="mt-1 text-xs text-green-600 dark:text-green-400">
                                <i class="fas fa-check-circle"></i> File uploaded
                            </p>
                            @endif
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Finance Documents</label>
                        <input type="file" name="finance_documents" accept=".pdf,.doc,.docx"
                            class="w-full text-sm text-gray-500 dark:text-gray-400 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-medium file:bg-primary-50 dark:file:bg-primary-900/20 file:text-primary-600 hover:file:bg-primary-100">
                            @if(isset($customer) && $customer->finance_documents)
                            <p class="mt-1 text-xs text-green-600 dark:text-green-400">
                                <i class="fas fa-check-circle"></i> File uploaded
                            </p>
                            @endif
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Cheque Copy</label>
                        <input type="file" name="cheque_copy" accept="image/*,application/pdf"
                            class="w-full text-sm text-gray-500 dark:text-gray-400 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-medium file:bg-primary-50 dark:file:bg-primary-900/20 file:text-primary-600 hover:file:bg-primary-100">
                            @if(isset($customer) && $customer->cheque_copy)
                            <p class="mt-1 text-xs text-green-600 dark:text-green-400">
                                <i class="fas fa-check-circle"></i> File uploaded
                            </p>
                            @endif
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Land Documents</label>
                        <input type="file" name="land_documents" accept=".pdf,.doc,.docx"
                            class="w-full text-sm text-gray-500 dark:text-gray-400 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-medium file:bg-primary-50 dark:file:bg-primary-900/20 file:text-primary-600 hover:file:bg-primary-100">
                            @if(isset($customer) && $customer->land_documents)
                            <p class="mt-1 text-xs text-green-600 dark:text-green-400">
                                <i class="fas fa-check-circle"></i> File uploaded
                            </p>
                            @endif
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Electricity Bill</label>
                        <input type="file" name="electricity_bill" accept="image/*,application/pdf"
                            class="w-full text-sm text-gray-500 dark:text-gray-400 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-medium file:bg-primary-50 dark:file:bg-primary-900/20 file:text-primary-600 hover:file:bg-primary-100">
                            @if(isset($customer) && $customer->electricity_bill)
                            <p class="mt-1 text-xs text-green-600 dark:text-green-400">
                                <i class="fas fa-check-circle"></i> File uploaded
                            </p>
                            @endif
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">BillBook Copy</label>
                        <input type="file" name="billbook_copy" accept="image/*,application/pdf"
                            class="w-full text-sm text-gray-500 dark:text-gray-400 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-medium file:bg-primary-50 dark:file:bg-primary-900/20 file:text-primary-600 hover:file:bg-primary-100">
                            @if(isset($customer) && $customer->billbook_copy)
                            <p class="mt-1 text-xs text-green-600 dark:text-green-400">
                                <i class="fas fa-check-circle"></i> File uploaded
                            </p>
                            @endif
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Jachpass Copy</label>
                        <input type="file" name="jachpass_copy" accept="image/*,application/pdf"
                            class="w-full text-sm text-gray-500 dark:text-gray-400 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-medium file:bg-primary-50 dark:file:bg-primary-900/20 file:text-primary-600 hover:file:bg-primary-100">
                            @if(isset($customer) && $customer->jachpass_copy)
                            <p class="mt-1 text-xs text-green-600 dark:text-green-400">
                                <i class="fas fa-check-circle"></i> File uploaded
                            </p>
                            @endif
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Insurance Copy</label>
                        <input type="file" name="insurance_copy" accept="image/*,application/pdf"
                            class="w-full text-sm text-gray-500 dark:text-gray-400 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-medium file:bg-primary-50 dark:file:bg-primary-900/20 file:text-primary-600 hover:file:bg-primary-100">
                            @if(isset($customer) && $customer->insurance_copy)
                            <p class="mt-1 text-xs text-green-600 dark:text-green-400">
                                <i class="fas fa-check-circle"></i> File uploaded
                            </p>
                            @endif
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Other Supporting Documents</label>
                        <input type="file" name="other_documents[]" multiple accept=".pdf,.doc,.docx,.jpg,.jpeg,.png"
                            class="w-full text-sm text-gray-500 dark:text-gray-400 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-medium file:bg-primary-50 dark:file:bg-primary-900/20 file:text-primary-600 hover:file:bg-primary-100">
                            @if(isset($customer) && $customer->other_documents)
                            <p class="mt-1 text-xs text-green-600 dark:text-green-400">
                                <i class="fas fa-check-circle"></i> Files uploaded
                            </p>
                            @endif
                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">You can select multiple files</p>
                    </div>
                </div>
            </div>
        </div>

        {{-- Customer Status Card --}}
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden mt-6">
            <div class="px-6 py-4 border-b border-gray-100 dark:border-gray-700 bg-gray-50 dark:bg-gray-900/30">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white flex items-center gap-2">
                    <i class="fas fa-chart-line text-primary-500"></i> Customer Status
                </h3>
            </div>
            <div class="p-6">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Customer Status</label>
                        <select name="customer_status" class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                            <option value="active" {{ old('customer_status', $customer->customer_status ?? '') == 'active' ? 'selected' : '' }}>Active</option>
                            <option value="closed" {{ old('customer_status', $customer->customer_status ?? '') == 'closed' ? 'selected' : '' }}>Closed</option>
                            <option value="blacklisted" {{ old('customer_status', $customer->customer_status ?? '') == 'blacklisted' ? 'selected' : '' }}>Blacklisted</option>
                            <option value="pending_verification" {{ old('customer_status', $customer->customer_status ?? '') == 'pending_verification' ? 'selected' : '' }}>Pending Verification</option>
                        </select>
                        @error('customer_status')
                        <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Status Notes (Optional)</label>
                        <textarea name="status_notes" rows="3" class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent" placeholder="Add any notes about the customer status...">{{ old('status_notes', $customer->status_notes ?? '') }}</textarea>
                        @error('status_notes')
                        <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </div>
        </div>

        {{-- Actions --}}
        <div class="flex items-center justify-end gap-3 mt-6">
            <a href="{{ route('customers.index') }}"
                class="px-4 py-2 border border-gray-200 dark:border-gray-600 text-gray-600 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                Cancel
            </a>
            <button type="submit" class="px-4 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors">
                <i class="fas fa-save mr-2"></i>{{ isset($customer) ? 'Update Customer' : 'Save Customer' }}
            </button>
        </div>
    </form>
    </div>
</div>
@endsection
