@extends('layouts.app')

@section('title', 'Edit Yatayat Registration')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <!-- Header -->
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-white">Edit Yatayat Registration</h1>
            <p class="text-gray-500 dark:text-gray-400">Update registration details for {{ $product->name ?? $productItemsYatayatInsurance->product->name }}</p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('yatayat.show', $productItemsYatayatInsurance) }}" class="inline-flex items-center px-4 py-2 text-gray-600 dark:text-gray-300 bg-gray-100 dark:bg-gray-700 rounded-lg hover:bg-gray-200 dark:hover:bg-gray-600 transition-colors">
                <i class="fas fa-arrow-left mr-2"></i> Back to Details
            </a>
        </div>
    </div>

    <form action="{{ route('yatayat.update', $productItemsYatayatInsurance) }}" method="POST" enctype="multipart/form-data" class="space-y-6">
        @csrf
        @method('PUT')
        
        <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">
                <i class="fas fa-car-side mr-2 text-green-500"></i> Yatayat Registration Details
            </h3>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Temporary Number</label>
                    <input type="text" name="temporary_number" value="{{ old('temporary_number', $productItemsYatayatInsurance->temporary_number) }}"
                           class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                           placeholder="e.g. 123456">
                    @error('temporary_number')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Temporary Number Date</label>
                    <x-date-input name="temporary_number_date" :value="old('temporary_number_date', $productItemsYatayatInsurance->temporary_number_date?->toDateString())" />
                    @error('temporary_number_date')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Temporary Expiry Date</label>
                    <x-date-input name="temporary_expiry_date" :value="old('temporary_expiry_date', $productItemsYatayatInsurance->temporary_expiry_date?->toDateString())" />
                    @error('temporary_expiry_date')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Private Number</label>
                    <input type="text" name="private_number" value="{{ old('private_number', $productItemsYatayatInsurance->private_number) }}"
                           class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                           placeholder="e.g. BA 1 JA 1234">
                    @error('private_number')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Public Number</label>
                    <input type="text" name="public_number" value="{{ old('public_number', $productItemsYatayatInsurance->public_number) }}"
                           class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                           placeholder="e.g. BA 1 KHA 1234">
                    @error('public_number')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Registration Date</label>
                    <x-date-input name="registration_date" :value="old('registration_date', $productItemsYatayatInsurance->registration_date?->toDateString())" />
                    @error('registration_date')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Registration Office</label>
                    <input type="text" name="registration_office" value="{{ old('registration_office', $productItemsYatayatInsurance->registration_office) }}"
                           class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                           placeholder="Registration office name">
                    @error('registration_office')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Bluebook Number</label>
                    <input type="text" name="bluebook_number" value="{{ old('bluebook_number', $productItemsYatayatInsurance->bluebook_number) }}"
                           class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                           placeholder="e.g. 123456">
                    @error('bluebook_number')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Tax Payment Status</label>
                    <select name="tax_payment_status" class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                        <option value="paid" {{ old('tax_payment_status', $productItemsYatayatInsurance->tax_payment_status) === 'paid' ? 'selected' : '' }}>Paid</option>
                        <option value="unpaid" {{ old('tax_payment_status', $productItemsYatayatInsurance->tax_payment_status) === 'unpaid' ? 'selected' : '' }}>Unpaid</option>
                        <option value="exempt" {{ old('tax_payment_status', $productItemsYatayatInsurance->tax_payment_status) === 'exempt' ? 'selected' : '' }}>Exempt</option>
                    </select>
                    @error('tax_payment_status')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Renewal Date</label>
                    <x-date-input name="renewal_date" :value="old('renewal_date', $productItemsYatayatInsurance->renewal_date?->toDateString())" />
                    @error('renewal_date')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Fitness Date</label>
                    <x-date-input name="fitness_date" :value="old('fitness_date', $productItemsYatayatInsurance->fitness_date?->toDateString())" />
                    @error('fitness_date')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
                
                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Route Permit Details</label>
                    <textarea name="route_permit_details" rows="3"
                              class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                              placeholder="Describe the route permit details...">{{ old('route_permit_details', $productItemsYatayatInsurance->route_permit_details) }}</textarea>
                    @error('route_permit_details')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
                
                <!-- Documents Section -->
                <div class="col-span-2">
                    <h4 class="text-md font-medium text-gray-700 dark:text-gray-300 mb-4 flex items-center gap-2">
                        <i class="fas fa-file-upload text-primary-500"></i> Yatayat Documents
                    </h4>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Bluebook Copy</label>
                            <input type="file" name="bluebook_copy" accept="image/*,application/pdf"
                                class="w-full text-sm text-gray-500 dark:text-gray-400 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-medium file:bg-primary-50 dark:file:bg-primary-900/20 file:text-primary-600 hover:file:bg-primary-100">
                            @if($productItemsYatayatInsurance->bluebook_copy)
                            <p class="mt-1 text-xs text-green-600 dark:text-green-400">
                                <i class="fas fa-check-circle"></i> Current file uploaded
                            </p>
                            @endif
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Tax Receipt</label>
                            <input type="file" name="tax_receipt" accept="image/*,application/pdf"
                                class="w-full text-sm text-gray-500 dark:text-gray-400 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-medium file:bg-primary-50 dark:file:bg-primary-900/20 file:text-primary-600 hover:file:bg-primary-100">
                            @if($productItemsYatayatInsurance->tax_receipt)
                            <p class="mt-1 text-xs text-green-600 dark:text-green-400">
                                <i class="fas fa-check-circle"></i> Current file uploaded
                            </p>
                            @endif
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Registration Certificate</label>
                            <input type="file" name="registration_certificate" accept="image/*"
                                class="w-full text-sm text-gray-500 dark:text-gray-400 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-medium file:bg-primary-50 dark:file:bg-primary-900/20 file:text-primary-600 hover:file:bg-primary-100">
                            @if($productItemsYatayatInsurance->registration_certificate)
                            <p class="mt-1 text-xs text-green-600 dark:text-green-400">
                                <i class="fas fa-check-circle"></i> Current file uploaded
                            </p>
                            @endif
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Route Permit Copy</label>
                            <input type="file" name="route_permit_copy" accept="image/*"
                                class="w-full text-sm text-gray-500 dark:text-gray-400 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-medium file:bg-primary-50 dark:file:bg-primary-900/20 file:text-primary-600 hover:file:bg-primary-100">
                            @if($productItemsYatayatInsurance->route_permit_copy)
                            <p class="mt-1 text-xs text-green-600 dark:text-green-400">
                                <i class="fas fa-check-circle"></i> Current file uploaded
                            </p>
                            @endif
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Number Plate Photo</label>
                            <input type="file" name="number_plate_photo" accept="image/*"
                                class="w-full text-sm text-gray-500 dark:text-gray-400 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-medium file:bg-primary-50 dark:file:bg-primary-900/20 file:text-primary-600 hover:file:bg-primary-100">
                            @if($productItemsYatayatInsurance->number_plate_photo)
                            <p class="mt-1 text-xs text-green-600 dark:text-green-400">
                                <i class="fas fa-check-circle"></i> Current file uploaded
                            </p>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="flex justify-end space-x-3">
            <a href="{{ route('yatayat.show', $productItemsYatayatInsurance) }}" class="px-6 py-2 border border-gray-200 dark:border-gray-600 text-gray-600 dark:text-gray-300 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                Cancel
            </a>
            <button type="submit" class="px-6 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors">
                <i class="fas fa-save mr-2"></i> Save Changes
            </button>
        </div>
    </form>
</div>
@endsection