@extends('layouts.app')

@section('title', 'Insurance Details - Bill #' . $bill->bill_number)

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-white">
                Insurance Details
                <span class="text-base font-normal text-gray-500 dark:text-gray-400 ml-2">
                    Bill #{{ $bill->bill_number }}
                </span>
            </h1>
            <p class="text-gray-500 dark:text-gray-400">
                <i class="fas fa-user mr-1"></i> {{ $bill->customer_name }}
                @if($bill->customer_phone)
                    | <i class="fas fa-phone mr-1"></i> {{ $bill->customer_phone }}
                @endif
                @if($bill->customer_email)
                    | <i class="fas fa-envelope mr-1"></i> {{ $bill->customer_email }}
                @endif
            </p>
            <p class="text-sm text-gray-400 dark:text-gray-500 mt-1">
                <i class="fas fa-calendar-alt mr-1"></i> Bill Date: {{ display_date($bill->bill_date, 'd M Y') }}
                @if($bill->due_date)
                    | Due Date: {{ display_date($bill->due_date, 'd M Y') }}
                @endif
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <button onclick="window.print()" 
                    class="inline-flex items-center px-4 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors">
                <i class="fas fa-print mr-2"></i> Print
            </button>
        </div>
    </div>

    @if($insuredItems->isEmpty())
        <div class="bg-white dark:bg-gray-800 rounded-xl p-12 text-center shadow-sm border border-gray-100 dark:border-gray-700">
            <div class="flex flex-col items-center">
                <div class="w-20 h-20 bg-gray-100 dark:bg-gray-700 rounded-full flex items-center justify-center mb-4">
                    <i class="fas fa-shield-alt text-gray-400 dark:text-gray-500 text-3xl"></i>
                </div>
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-2">No Insurance Found</h3>
                <p class="text-gray-500 dark:text-gray-400">This bill does not have any insurance policies attached.</p>
            </div>
        </div>
    @else
        <!-- Insurance Items -->
        @foreach($insuredItems as $index => $item)
        <div id="policy-{{ $item->id }}" class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden scroll-mt-4">
            <!-- Header -->
            <div class="px-6 py-4 bg-gradient-to-r from-blue-50 to-indigo-50 dark:from-gray-700/50 dark:to-gray-700/30 border-b border-gray-100 dark:border-gray-700">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h3 class="text-lg font-semibold text-gray-800 dark:text-white">
                            <i class="fas fa-shield-alt mr-2 text-primary-500"></i>
                            Insurance Policy #{{ $index + 1 }}
                        </h3>
                        <p class="text-sm text-gray-600 dark:text-gray-400">
                            <span class="font-medium">{{ $item->product_name }}</span>
                            @if($item->product && $item->product->sku)
                                <span class="text-gray-400 dark:text-gray-500 ml-2">(SKU: {{ $item->product->sku }})</span>
                            @endif
                        </p>
                    </div>
                    <div class="flex items-center gap-2">
                        @php
                            $isActive = $item->insurance_expiry_date && \Carbon\Carbon::parse($item->insurance_expiry_date)->isFuture();
                            $isExpiringSoon = $isActive && $item->insurance_is_expiring_soon;
                            $daysRemaining = $isActive ? (int) round(\Carbon\Carbon::now()->diffInDays(\Carbon\Carbon::parse($item->insurance_expiry_date), false)) : 0;
                        @endphp
                        <span class="px-3 py-1 text-sm font-medium rounded-full flex items-center gap-1
                            @if($isActive && $isExpiringSoon)
                                bg-orange-100 dark:bg-orange-900/30 text-orange-700 dark:text-orange-400
                            @elseif($isActive)
                                bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400
                            @else
                                bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-400
                            @endif
                        ">
                            @if($isActive && $isExpiringSoon)
                                <i class="fas fa-exclamation-triangle"></i> Expiring Soon
                            @elseif($isActive)
                                <i class="fas fa-check-circle"></i> Active
                            @else
                                <i class="fas fa-times-circle"></i> Expired
                            @endif
                        </span>
                        @if($isActive && $daysRemaining > 0)
                            <span class="text-xs text-gray-500 dark:text-gray-400">
                                {{ $daysRemaining }} days remaining
                            </span>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Details -->
            <div class="p-6">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <!-- Left Column -->
                    <div class="space-y-4">
                        <div>
                            <label class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Policy Number</label>
                            <p class="text-base font-semibold text-gray-800 dark:text-white font-mono">
                                {{ $item->policy_number ?? '-' }}
                            </p>
                        </div>

                        <div>
                            <label class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Insurance Company</label>
                            <p class="text-base font-medium text-gray-800 dark:text-white">
                                {{ $item->insurance_company_name ?? '-' }}
                            </p>
                        </div>

                        <div>
                            <label class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Insurance Type</label>
                            <p class="text-base font-medium text-gray-800 dark:text-white">
                                @php
                                    $typeLabels = [
                                        'comprehensive' => 'Comprehensive',
                                        'third_party' => 'Third Party',
                                        'collision' => 'Collision',
                                        'liability' => 'Liability',
                                    ];
                                @endphp
                                {{ $typeLabels[$item->insurance_type] ?? ucfirst($item->insurance_type) ?? '-' }}
                            </p>
                        </div>

                        <div>
                            <label class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Renewal Status</label>
                            <p class="text-base font-medium text-gray-800 dark:text-white">
                                @php
                                    $renewalLabels = [
                                        'not_due' => 'Not Due',
                                        'due' => 'Due for Renewal',
                                        'renewed' => 'Renewed',
                                    ];
                                @endphp
                                <span class="px-2 py-1 text-sm rounded-full 
                                    @if($item->insurance_renewal_status === 'due')
                                        bg-yellow-100 dark:bg-yellow-900/30 text-yellow-700 dark:text-yellow-400
                                    @elseif($item->insurance_renewal_status === 'renewed')
                                        bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400
                                    @else
                                        bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-400
                                    @endif
                                ">
                                    {{ $renewalLabels[$item->insurance_renewal_status] ?? ucfirst($item->insurance_renewal_status) ?? '-' }}
                                </span>
                            </p>
                        </div>
                    </div>

                    <!-- Right Column -->
                    <div class="space-y-4">
                        <div>
                            <label class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Coverage Amount</label>
                            <p class="text-base font-semibold text-gray-800 dark:text-white">
                                {{ $item->insurance_amount ? 'Rs. ' . number_format($item->insurance_amount, 2) : '-' }}
                            </p>
                        </div>

                        <div>
                            <label class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Premium Amount</label>
                            <p class="text-base font-semibold text-gray-800 dark:text-white">
                                {{ $item->premium_amount ? 'Rs. ' . number_format($item->premium_amount, 2) : '-' }}
                            </p>
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Start Date</label>
                                <p class="text-base font-medium text-gray-800 dark:text-white">
                                    {{ $item->insurance_start_date ? display_date($item->insurance_start_date, 'd M Y') : '-' }}
                                </p>
                            </div>
                            <div>
                                <label class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Expiry Date</label>
                                <p class="text-base font-medium text-gray-800 dark:text-white">
                                    {{ $item->insurance_expiry_date ? display_date($item->insurance_expiry_date, 'd M Y') : '-' }}
                                </p>
                            </div>
                        </div>

                        @if($item->insurance_expiry_date && \Carbon\Carbon::parse($item->insurance_expiry_date)->isFuture())
                            <div class="bg-blue-50 dark:bg-blue-900/20 rounded-lg p-3">
                                <div class="flex items-center gap-2 text-sm text-blue-700 dark:text-blue-300">
                                    <i class="fas fa-info-circle"></i>
                                    <span>
                                        Policy is active for <strong>{{ $daysRemaining }}</strong> more days
                                        @if($isExpiringSoon)
                                            <span class="text-orange-600 dark:text-orange-400">(Expiring soon!)</span>
                                        @endif
                                    </span>
                                </div>
                            </div>
                        @elseif($item->insurance_expiry_date)
                            <div class="bg-red-50 dark:bg-red-900/20 rounded-lg p-3">
                                <div class="flex items-center gap-2 text-sm text-red-700 dark:text-red-300">
                                    <i class="fas fa-exclamation-circle"></i>
                                    <span>Policy has expired</span>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>

                <!-- Terms & Conditions -->
                @if($item->insurance_terms)
                <div class="mt-6 pt-6 border-t border-gray-200 dark:border-gray-700">
                    <label class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider block mb-2">Terms & Conditions</label>
                    <div class="bg-gray-50 dark:bg-gray-700/30 rounded-lg p-4">
                        <p class="text-sm text-gray-700 dark:text-gray-300 whitespace-pre-wrap">{{ $item->insurance_terms }}</p>
                    </div>
                </div>
                @endif

                <!-- Actions -->
                <div class="mt-6 pt-6 border-t border-gray-200 dark:border-gray-700">
                    <div class="flex flex-wrap items-center gap-3">
                        @if($isActive)
                            @php
                                $existingClaim = \App\Models\InsuranceClaim::where('bill_item_id', $item->id)
                                    ->whereIn('status', ['pending', 'in_progress', 'approved'])
                                    ->first();
                            @endphp
                            @if($existingClaim)
                                <a href="{{ route('insurance.show', $existingClaim->id) }}" 
                                   class="inline-flex items-center px-4 py-2 bg-purple-50 dark:bg-purple-900/30 text-purple-600 dark:text-purple-400 rounded-lg hover:bg-purple-100 dark:hover:bg-purple-900/50 transition-colors">
                                    <i class="fas fa-gavel mr-2"></i> View Claim
                                </a>
                            @else
                                <a href="{{ route('insurance.create', ['bill_item_id' => $item->id]) }}" 
                                   class="inline-flex items-center px-4 py-2 bg-primary-50 dark:bg-primary-900/30 text-primary-600 dark:text-primary-400 rounded-lg hover:bg-primary-100 dark:hover:bg-primary-900/50 transition-colors">
                                    <i class="fas fa-plus-circle mr-2"></i> File Claim
                                </a>
                            @endif
                        @endif

                        @if($item->insurance_policy_document)
                            <a href="{{ Storage::url($item->insurance_policy_document) }}" target="_blank"
                               class="inline-flex items-center px-4 py-2 bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300 rounded-lg hover:bg-gray-200 dark:hover:bg-gray-600 transition-colors">
                                <i class="fas fa-file-pdf mr-2"></i> View Document
                            </a>
                        @endif
                    </div>
                </div>
            </div>
        </div>
        @endforeach
    @endif
</div>

<style>
@media print {
    .no-print {
        display: none !important;
    }
    .bg-white {
        background: white !important;
    }
    .dark\:bg-gray-800 {
        background: white !important;
    }
    .text-gray-800, .text-gray-700, .text-gray-600 {
        color: #1a1a1a !important;
    }
    .dark\:text-white {
        color: #1a1a1a !important;
    }
    .dark\:text-gray-400, .dark\:text-gray-500 {
        color: #666 !important;
    }
    .shadow-sm {
        box-shadow: none !important;
    }
    .border {
        border-color: #ddd !important;
    }
}
</style>
@endsection