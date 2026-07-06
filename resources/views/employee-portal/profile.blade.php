@extends('layouts.app')

@section('title', 'My Profile')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-white">My Profile</h1>
            <p class="text-gray-500 dark:text-gray-400">View and update your personal information</p>
        </div>
        <a href="{{ route('employee-portal.dashboard') }}" class="inline-flex items-center px-4 py-2 bg-gray-200 dark:bg-gray-600 text-gray-700 dark:text-gray-200 rounded-lg hover:bg-gray-300 dark:hover:bg-gray-500 transition-colors">
            <i class="fas fa-arrow-left mr-2"></i> Dashboard
        </a>
    </div>

    @if(session('success'))
    <div class="bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-800 text-green-700 dark:text-green-400 px-4 py-3 rounded-lg">
        {{ session('success') }}
    </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Read-Only Info -->
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6">
            <h2 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">
                <i class="fas fa-id-card mr-2 text-primary-500"></i> Employee Information
            </h2>
            <div class="space-y-4">
                <div class="flex items-center gap-4 pb-4 border-b border-gray-100 dark:border-gray-700">
                    <div class="w-16 h-16 bg-primary-100 dark:bg-primary-900/30 rounded-full flex items-center justify-center">
                        @if($employee->photo)
                        <img src="{{ asset('storage/' . $employee->photo) }}" class="w-16 h-16 rounded-full object-cover" alt="{{ $employee->name }}">
                        @else
                        <i class="fas fa-user text-2xl text-primary-500"></i>
                        @endif
                    </div>
                    <div>
                        <h3 class="text-xl font-bold text-gray-800 dark:text-white">{{ $employee->name }}</h3>
                        <p class="text-sm text-primary-500">{{ $employee->employee_id ?? 'N/A' }}</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                    <div>
                        <span class="text-gray-500 dark:text-gray-400 block">Email</span>
                        <span class="text-gray-800 dark:text-white font-medium">{{ $employee->email ?? '—' }}</span>
                    </div>
                    <div>
                        <span class="text-gray-500 dark:text-gray-400 block">Gender</span>
                        <span class="text-gray-800 dark:text-white font-medium">{{ ucfirst($employee->gender ?? '—') }}</span>
                    </div>
                    <div>
                        <span class="text-gray-500 dark:text-gray-400 block">Position</span>
                        <span class="text-gray-800 dark:text-white font-medium">{{ $employee->position ?? '—' }}</span>
                    </div>
                    <div>
                        <span class="text-gray-500 dark:text-gray-400 block">Designation</span>
                        <span class="text-gray-800 dark:text-white font-medium">{{ $employee->designation ?? '—' }}</span>
                    </div>
                    <div>
                        <span class="text-gray-500 dark:text-gray-400 block">Department</span>
                        <span class="text-gray-800 dark:text-white font-medium">{{ $employee->departmentModel->name ?? $employee->department ?? '—' }}</span>
                    </div>
                    <div>
                        <span class="text-gray-500 dark:text-gray-400 block">Date of Birth</span>
                        <span class="text-gray-800 dark:text-white font-medium">{{ $employee->date_of_birth?->format('M d, Y') ?? '—' }}</span>
                    </div>
                    <div>
                        <span class="text-gray-500 dark:text-gray-400 block">Joining Date</span>
                        <span class="text-gray-800 dark:text-white font-medium">{{ $employee->joining_date?->format('M d, Y') ?? $employee->hire_date?->format('M d, Y') ?? '—' }}</span>
                    </div>
                    <div>
                        <span class="text-gray-500 dark:text-gray-400 block">Blood Group</span>
                        <span class="text-gray-800 dark:text-white font-medium">{{ $employee->blood_group ?? '—' }}</span>
                    </div>
                    <div>
                        <span class="text-gray-500 dark:text-gray-400 block">Status</span>
                        @if($employee->is_active)
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400">Active</span>
                        @else
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-400">Inactive</span>
                        @endif
                    </div>
                    <div>
                        <span class="text-gray-500 dark:text-gray-400 block">PAN</span>
                        <span class="text-gray-800 dark:text-white font-medium">{{ $employee->pan_number ?? '—' }}</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Editable Fields -->
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6">
            <h2 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">
                <i class="fas fa-edit mr-2 text-primary-500"></i> Update Information
            </h2>

            <form action="{{ route('employee-portal.update-profile') }}" method="POST">
                @csrf
                @method('PUT')

                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Phone</label>
                        <input type="text" name="phone" value="{{ old('phone', $employee->phone) }}"
                            class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500"
                            placeholder="Enter phone number">
                        @error('phone')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Address</label>
                        <textarea name="address" rows="3"
                            class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500"
                            placeholder="Enter your address">{{ old('address', $employee->address) }}</textarea>
                        @error('address')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Bank Details -->
                    <div class="pt-4 border-t border-gray-100 dark:border-gray-700">
                        <h3 class="text-sm font-semibold text-gray-700 dark:text-gray-300 mb-3">
                            <i class="fas fa-university mr-1 text-primary-500"></i> Bank Details
                        </h3>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Bank Name</label>
                                <input type="text" name="bank_name" value="{{ old('bank_name', $employee->bank_name) }}"
                                    class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500"
                                    placeholder="e.g. Nepal Bank Ltd">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Account Number</label>
                                <input type="text" name="bank_account_number" value="{{ old('bank_account_number', $employee->bank_account_number) }}"
                                    class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500"
                                    placeholder="Account number">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Account Name</label>
                                <input type="text" name="bank_account_name" value="{{ old('bank_account_name', $employee->bank_account_name) }}"
                                    class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500"
                                    placeholder="Name on account">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Branch</label>
                                <input type="text" name="bank_branch" value="{{ old('bank_branch', $employee->bank_branch) }}"
                                    class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500"
                                    placeholder="Branch name">
                            </div>
                        </div>
                    </div>

                    <!-- Emergency Contact -->
                    <div class="pt-4 border-t border-gray-100 dark:border-gray-700">
                        <h3 class="text-sm font-semibold text-gray-700 dark:text-gray-300 mb-3">
                            <i class="fas fa-phone-alt mr-1 text-primary-500"></i> Emergency Contact
                        </h3>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Contact Name</label>
                                <input type="text" name="emergency_contact_name" value="{{ old('emergency_contact_name', $employee->emergency_contact_name) }}"
                                    class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500"
                                    placeholder="Emergency contact name">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Contact Phone</label>
                                <input type="text" name="emergency_contact_phone" value="{{ old('emergency_contact_phone', $employee->emergency_contact_phone) }}"
                                    class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500"
                                    placeholder="Emergency contact phone">
                            </div>
                        </div>
                    </div>

                    <div class="pt-4">
                        <button type="submit" class="w-full px-6 py-2.5 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors font-medium">
                            <i class="fas fa-save mr-2"></i> Update Profile
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
