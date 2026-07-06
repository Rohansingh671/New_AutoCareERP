@extends('layouts.app')

@section('title', 'Insurance Claim #' . $claim->claim_number)

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-white">
                Insurance Claim #{{ $claim->claim_number }}
            </h1>
            <p class="text-gray-500 dark:text-gray-400">
                Filed on {{ display_date(\Carbon\Carbon::parse($claim->claim_date), 'd M Y') }}
            </p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('insurance.index') }}" class="inline-flex items-center px-4 py-2 text-gray-600 dark:text-gray-300 bg-gray-100 dark:bg-gray-700 rounded-lg hover:bg-gray-200 dark:hover:bg-gray-600 transition-colors">
                <i class="fas fa-arrow-left mr-2"></i> Back
            </a>
            <a href="{{ route('insurance.edit', $claim) }}" class="inline-flex items-center px-4 py-2 text-primary-600 bg-primary-50 dark:bg-primary-900/20 rounded-lg hover:bg-primary-100 dark:hover:bg-primary-900/40 transition-colors">
                <i class="fas fa-edit mr-2"></i> Edit
            </a>
            <form action="{{ route('insurance.destroy', $claim) }}" method="POST" class="inline"
                  onsubmit="return confirm('Delete this claim permanently?')">
                @csrf
                @method('DELETE')
                <button type="submit" class="inline-flex items-center px-4 py-2 text-red-600 bg-red-50 dark:bg-red-900/20 rounded-lg hover:bg-red-100 dark:hover:bg-red-900/40 transition-colors">
                    <i class="fas fa-trash mr-2"></i> Delete
                </button>
            </form>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Main Content -->
        <div class="lg:col-span-2 space-y-6">
            <!-- Status Banner -->
            @php
                $statusConfig = [
                    'pending' => ['bg' => 'bg-yellow-50 dark:bg-yellow-900/20', 'border' => 'border-yellow-200 dark:border-yellow-800', 'text' => 'text-yellow-800 dark:text-yellow-300', 'icon' => 'fa-clock', 'label' => 'Pending Review'],
                    'approved' => ['bg' => 'bg-green-50 dark:bg-green-900/20', 'border' => 'border-green-200 dark:border-green-800', 'text' => 'text-green-800 dark:text-green-300', 'icon' => 'fa-check-circle', 'label' => 'Approved'],
                    'rejected' => ['bg' => 'bg-red-50 dark:bg-red-900/20', 'border' => 'border-red-200 dark:border-red-800', 'text' => 'text-red-800 dark:text-red-300', 'icon' => 'fa-times-circle', 'label' => 'Rejected'],
                ];
                $sc = $statusConfig[$claim->status] ?? $statusConfig['pending'];
            @endphp
            <div class="{{ $sc['bg'] }} {{ $sc['border'] }} border rounded-xl p-4 flex items-center space-x-3">
                <i class="fas {{ $sc['icon'] }} {{ $sc['text'] }} text-xl"></i>
                <div>
                    <p class="font-semibold {{ $sc['text'] }}">Status: {{ $sc['label'] }}</p>
                    @if($claim->approved_amount)
                    <p class="text-sm {{ $sc['text'] }} opacity-75">Approved Amount: Rs. {{ number_format($claim->approved_amount, 2) }}</p>
                    @endif
                </div>
            </div>

            <!-- Issue Description -->
            <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-3">Accident & Damage Details</h3>
                <p class="text-gray-700 dark:text-gray-300 whitespace-pre-line">{{ $claim->description ?: 'No description provided.' }}</p>
            </div>

            <!-- Workshop Details -->
            <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-3">Workshop Information</h3>
                <p class="text-gray-700 dark:text-gray-300">
                    <span class="font-medium">Workshop Name:</span> {{ $claim->workshop_name }}
                </p>
                <p class="text-gray-700 dark:text-gray-300 mt-2">
                    <span class="font-medium">Accident Date:</span> {{ display_date($claim->accident_date, 'd M Y') }}
                </p>
            </div>

            <!-- Notes -->
            @if($claim->notes)
            <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-3">Additional Notes</h3>
                <p class="text-gray-700 dark:text-gray-300 whitespace-pre-line">{{ $claim->notes }}</p>
            </div>
            @endif

            <!-- Documents Gallery -->
            @php
                $documents = [
                    'insurance_policy' => ['label' => 'Insurance Policy', 'icon' => 'fa-file-pdf', 'color' => 'red'],
                    'claim_form' => ['label' => 'Claim Form', 'icon' => 'fa-file-alt', 'color' => 'blue'],
                    'fir_copy' => ['label' => 'FIR Copy', 'icon' => 'fa-gavel', 'color' => 'purple'],
                    'survey_report' => ['label' => 'Survey Report', 'icon' => 'fa-chart-line', 'color' => 'green'],
                    'repair_bill' => ['label' => 'Repair Bill', 'icon' => 'fa-receipt', 'color' => 'orange'],
                ];
                $hasDocuments = false;
                foreach ($documents as $field => $doc) {
                    if ($claim->$field) {
                        $hasDocuments = true;
                        break;
                    }
                }
            @endphp

            @if($hasDocuments)
            <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">
                    <i class="fas fa-file-alt mr-2 text-primary-500"></i> Documents
                </h3>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    @foreach($documents as $field => $doc)
                        @if($claim->$field)
                        <a href="{{ asset('storage/' . $claim->$field) }}" target="_blank" 
                           class="flex items-center space-x-3 p-3 bg-gray-50 dark:bg-gray-700 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-600 transition-colors group">
                            <div class="w-10 h-10 bg-{{ $doc['color'] }}-100 dark:bg-{{ $doc['color'] }}-900/30 rounded-lg flex items-center justify-center">
                                <i class="fas {{ $doc['icon'] }} text-{{ $doc['color'] }}-600"></i>
                            </div>
                            <div class="flex-1">
                                <p class="text-sm font-medium text-gray-700 dark:text-gray-300">{{ $doc['label'] }}</p>
                                <p class="text-xs text-gray-500 dark:text-gray-400">Click to view/download</p>
                            </div>
                            <i class="fas fa-external-link-alt text-gray-400 group-hover:text-primary-500 transition-colors"></i>
                        </a>
                        @endif
                    @endforeach
                </div>
            </div>
            @endif

            <!-- Accident Photos Gallery -->
            @if($claim->accident_photos && count($claim->accident_photos) > 0)
            <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">
                    <i class="fas fa-camera mr-2 text-primary-500"></i> Accident Photos ({{ count($claim->accident_photos) }})
                </h3>
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                    @foreach($claim->accident_photos as $index => $photoPath)
                    <div class="relative group">
                        <a href="{{ asset('storage/' . $photoPath) }}" target="_blank">
                            <img src="{{ asset('storage/' . $photoPath) }}" alt="Accident photo {{ $index + 1 }}" 
                                 class="w-full h-32 object-cover rounded-lg border border-gray-200 dark:border-gray-600 cursor-pointer hover:opacity-90 transition-opacity">
                        </a>
                        <form action="{{ route('insurance.delete-photo', $claim) }}" method="POST" class="absolute top-1 right-1 opacity-0 group-hover:opacity-100 transition-opacity"
                              onsubmit="return confirm('Remove this photo?')">
                            @csrf
                            @method('DELETE')
                            <input type="hidden" name="photo_index" value="{{ $index }}">
                            <button type="submit" class="w-6 h-6 bg-red-500 text-white rounded-full flex items-center justify-center hover:bg-red-600 shadow">
                                <i class="fas fa-times text-xs"></i>
                            </button>
                        </form>
                    </div>
                    @endforeach
                </div>
            </div>
            @endif

            <!-- Update Status -->
            <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">Update Status</h3>
                <form action="{{ route('insurance.update', $claim) }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    @method('PUT')

                    <!-- Add hidden fields with existing data -->
                    <input type="hidden" name="accident_date" value="{{ $claim->accident_date->toDateString() }}">
                    <input type="hidden" name="estimated_amount" value="{{ $claim->estimated_amount }}">
                    <input type="hidden" name="description" value="{{ $claim->description }}">
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Claim Status</label>
                            <select name="status" class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                                <option value="pending" {{ $claim->status === 'pending' ? 'selected' : '' }}>Pending</option>
                                <option value="approved" {{ $claim->status === 'approved' ? 'selected' : '' }}>Approved</option>
                                <option value="rejected" {{ $claim->status === 'rejected' ? 'selected' : '' }}>Rejected</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Approved Amount</label>
                            <input type="number" name="approved_amount" value="{{ old('approved_amount', $claim->approved_amount) }}"
                                   class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                                   placeholder="0.00" step="0.01">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Workshop Name</label>
                            <input type="text" name="workshop_name" value="{{ old('workshop_name', $claim->workshop_name) }}"
                                   class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Additional Comments</label>
                        <textarea name="notes" rows="3"
                                  class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                                  placeholder="Add any comments or resolution details...">{{ old('notes', $claim->notes) }}</textarea>
                    </div>
                    <div class="flex justify-end">
                        <button type="submit" class="px-6 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors">
                            <i class="fas fa-save mr-2"></i> Update Claim
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Sidebar -->
        <div class="space-y-6">
            <!-- Claim Summary -->
            <div class="bg-white dark:bg-gray-800 rounded-xl p-5 shadow-sm border border-gray-100 dark:border-gray-700">
                <h4 class="font-semibold text-gray-800 dark:text-white mb-3">
                    <i class="fas fa-chart-pie mr-2 text-primary-500"></i> Claim Summary
                </h4>
                <dl class="space-y-3 text-sm">
                    <div>
                        <dt class="text-gray-500 dark:text-gray-400">Estimated Amount</dt>
                        <dd class="font-medium text-gray-800 dark:text-white">Rs. {{ number_format($claim->estimated_amount, 2) }}</dd>
                    </div>
                    @if($claim->approved_amount)
                    <div>
                        <dt class="text-gray-500 dark:text-gray-400">Approved Amount</dt>
                        <dd class="font-medium text-green-600">Rs. {{ number_format($claim->approved_amount, 2) }}</dd>
                    </div>
                    @endif
                    <div>
                        <dt class="text-gray-500 dark:text-gray-400">Claim Date</dt>
                        <dd class="font-medium text-gray-800 dark:text-white">{{ display_date($claim->claim_date, 'd M Y') }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500 dark:text-gray-400">Accident Date</dt>
                        <dd class="font-medium text-gray-800 dark:text-white">{{ display_date($claim->accident_date, 'd M Y') }}</dd>
                    </div>
                </dl>
            </div>

            <!-- Product Details -->
            <div class="bg-white dark:bg-gray-800 rounded-xl p-5 shadow-sm border border-gray-100 dark:border-gray-700">
                <h4 class="font-semibold text-gray-800 dark:text-white mb-3">
                    <i class="fas fa-car mr-2 text-primary-500"></i> Product Details
                </h4>
                <dl class="space-y-3 text-sm">
                    <div>
                        <dt class="text-gray-500 dark:text-gray-400">Product</dt>
                        <dd class="font-medium text-gray-800 dark:text-white">{{ $claim->product_name ?? 'N/A' }}</dd>
                    </div>
                    @if($claim->billItem)
                    <div>
                        <dt class="text-gray-500 dark:text-gray-400">Policy Number</dt>
                        <dd class="font-medium font-mono text-gray-800 dark:text-white">{{ $claim->billItem->policy_number ?? 'N/A' }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500 dark:text-gray-400">Insurance Company</dt>
                        <dd class="font-medium text-gray-800 dark:text-white">{{ $claim->billItem->insurance_company_name ?? 'N/A' }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500 dark:text-gray-400">Insurance Type</dt>
                        <dd class="font-medium text-gray-800 dark:text-white">
                            @php
                                $typeLabels = [
                                    'comprehensive' => 'Comprehensive',
                                    'third_party' => 'Third Party',
                                    'collision' => 'Collision',
                                    'liability' => 'Liability',
                                ];
                            @endphp
                            {{ $typeLabels[$claim->billItem->insurance_type] ?? ucfirst($claim->billItem->insurance_type ?? 'N/A') }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-gray-500 dark:text-gray-400">Insurance Period</dt>
                        <dd class="font-medium text-gray-800 dark:text-white">
                            {{ $claim->billItem->insurance_start_date ? display_date($claim->billItem->insurance_start_date, 'd M Y') : '' }}
                            -
                            {{ $claim->billItem->insurance_expiry_date ? display_date($claim->billItem->insurance_expiry_date, 'd M Y') : '' }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-gray-500 dark:text-gray-400">Insurance Status</dt>
                        <dd>
                            @if($claim->billItem->isInsuranceActive())
                                @if($claim->billItem->insurance_days_remaining && $claim->billItem->insurance_days_remaining <= 30)
                                    <span class="px-2 py-0.5 text-xs font-medium rounded-full bg-orange-100 dark:bg-orange-900/30 text-orange-700 dark:text-orange-400">Expiring Soon</span>
                                @else
                                    <span class="px-2 py-0.5 text-xs font-medium rounded-full bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400">Active</span>
                                @endif
                            @else
                                <span class="px-2 py-0.5 text-xs font-medium rounded-full bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-400">Expired</span>
                            @endif
                        </dd>
                    </div>
                    @endif
                </dl>
            </div>

            <!-- Customer Details -->
            <div class="bg-white dark:bg-gray-800 rounded-xl p-5 shadow-sm border border-gray-100 dark:border-gray-700">
                <h4 class="font-semibold text-gray-800 dark:text-white mb-3">
                    <i class="fas fa-user mr-2 text-primary-500"></i> Customer
                </h4>
                <dl class="space-y-3 text-sm">
                    <div>
                        <dt class="text-gray-500 dark:text-gray-400">Name</dt>
                        <dd class="font-medium text-gray-800 dark:text-white">{{ $claim->customer_name ?? 'N/A' }}</dd>
                    </div>
                    @if($claim->customer_phone)
                    <div>
                        <dt class="text-gray-500 dark:text-gray-400">Phone</dt>
                        <dd class="font-medium text-gray-800 dark:text-white">{{ $claim->customer_phone }}</dd>
                    </div>
                    @endif
                    @if($claim->customer_email)
                    <div>
                        <dt class="text-gray-500 dark:text-gray-400">Email</dt>
                        <dd class="font-medium text-gray-800 dark:text-white">{{ $claim->customer_email }}</dd>
                    </div>
                    @endif
                    @if($claim->customer_address)
                    <div>
                        <dt class="text-gray-500 dark:text-gray-400">Address</dt>
                        <dd class="font-medium text-gray-800 dark:text-white">{{ $claim->customer_address }}</dd>
                    </div>
                    @endif
                </dl>
            </div>

            <!-- Bill Reference -->
            @if($claim->bill)
            <div class="bg-white dark:bg-gray-800 rounded-xl p-5 shadow-sm border border-gray-100 dark:border-gray-700">
                <h4 class="font-semibold text-gray-800 dark:text-white mb-3">
                    <i class="fas fa-file-invoice mr-2 text-primary-500"></i> Bill Reference
                </h4>
                <dl class="space-y-3 text-sm">
                    <div>
                        <dt class="text-gray-500 dark:text-gray-400">Bill Number</dt>
                        <dd class="font-medium text-gray-800 dark:text-white">{{ $claim->bill->bill_number }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500 dark:text-gray-400">Bill Date</dt>
                        <dd class="font-medium text-gray-800 dark:text-white">{{ display_date($claim->bill->bill_date, 'd M Y') }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500 dark:text-gray-400">Bill Total</dt>
                        <dd class="font-medium text-gray-800 dark:text-white">Rs. {{ number_format($claim->bill->total_amount, 2) }}</dd>
                    </div>
                </dl>
                <a href="{{ route('bills.show', $claim->bill) }}" class="mt-3 inline-flex items-center text-sm text-primary-500 hover:underline">
                    <i class="fas fa-external-link-alt mr-1"></i> View Bill
                </a>
            </div>
            @endif
        </div>
    </div>
</div>
@endsection