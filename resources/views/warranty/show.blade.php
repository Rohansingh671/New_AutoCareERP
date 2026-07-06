@extends('layouts.app')

@section('title', 'Warranty Claim #' . $claim->claim_number)

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-white">
                Warranty Claim #{{ $claim->claim_number }}
            </h1>
            <p class="text-gray-500 dark:text-gray-400">
                Filed on {{ display_date(\Carbon\Carbon::parse($claim->claim_date), 'd M Y') }}
            </p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('warranty.index') }}" class="inline-flex items-center px-4 py-2 text-gray-600 dark:text-gray-300 bg-gray-100 dark:bg-gray-700 rounded-lg hover:bg-gray-200 dark:hover:bg-gray-600 transition-colors">
                <i class="fas fa-arrow-left mr-2"></i> Back
            </a>
            <form action="{{ route('warranty.destroy', $claim) }}" method="POST" class="inline"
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
                'in_progress' => ['bg' => 'bg-indigo-50 dark:bg-indigo-900/20', 'border' => 'border-indigo-200 dark:border-indigo-800', 'text' => 'text-indigo-800 dark:text-indigo-300', 'icon' => 'fa-spinner', 'label' => 'In Progress'],
                'approved' => ['bg' => 'bg-green-50 dark:bg-green-900/20', 'border' => 'border-green-200 dark:border-green-800', 'text' => 'text-green-800 dark:text-green-300', 'icon' => 'fa-check-circle', 'label' => 'Approved'],
                'rejected' => ['bg' => 'bg-red-50 dark:bg-red-900/20', 'border' => 'border-red-200 dark:border-red-800', 'text' => 'text-red-800 dark:text-red-300', 'icon' => 'fa-times-circle', 'label' => 'Rejected'],
                'completed' => ['bg' => 'bg-blue-50 dark:bg-blue-900/20', 'border' => 'border-blue-200 dark:border-blue-800', 'text' => 'text-blue-800 dark:text-blue-300', 'icon' => 'fa-check-double', 'label' => 'Completed'],
            ];
            $sc = $statusConfig[$claim->status] ?? $statusConfig['pending'];
            @endphp
            <div class="{{ $sc['bg'] }} {{ $sc['border'] }} border rounded-xl p-4 flex items-center space-x-3">
                <i class="fas {{ $sc['icon'] }} {{ $sc['text'] }} text-xl"></i>
                <div>
                    <p class="font-semibold {{ $sc['text'] }}">Status: {{ $sc['label'] }}</p>
                    @if($claim->resolved_date)
                    <p class="text-sm {{ $sc['text'] }} opacity-75">Resolved on {{ display_date(\Carbon\Carbon::parse($claim->resolved_date), 'd M Y') }}</p>
                    @endif
                </div>
            </div>

            <!-- Issue Description -->
            <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-3">Issue Description</h3>
                <p class="text-gray-700 dark:text-gray-300 whitespace-pre-line">{{ $claim->issue_description }}</p>
            </div>

            <!-- Resolution (if any) -->
            @if($claim->resolution)
            <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-3">Resolution</h3>
                <p class="text-gray-700 dark:text-gray-300 whitespace-pre-line">{{ $claim->resolution }}</p>
            </div>
            @endif

            @if($claim->notes)
            <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-3">Notes</h3>
                <p class="text-gray-700 dark:text-gray-300 whitespace-pre-line">{{ $claim->notes }}</p>
            </div>
            @endif

            <!-- Images Gallery -->
            @if(!empty($claim->images))
            <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">
                    <i class="fas fa-images mr-2 text-primary-500"></i> Photos ({{ count($claim->images) }})
                </h3>
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-3" x-data="{ lightbox: null }">
                    @foreach($claim->images as $index => $imagePath)
                    <div class="relative group">
                        <a href="{{ Storage::url($imagePath) }}" target="_blank">
                            <img src="{{ Storage::url($imagePath) }}" alt="Claim image {{ $index + 1 }}"
                                class="w-full h-32 object-cover rounded-lg border border-gray-200 dark:border-gray-600 cursor-pointer hover:opacity-90 transition-opacity">
                        </a>
                        <form action="{{ route('warranty.delete-image', $claim) }}" method="POST" class="absolute top-1 right-1 opacity-0 group-hover:opacity-100 transition-opacity"
                            onsubmit="return confirm('Remove this image?')">
                            @csrf
                            @method('DELETE')
                            <input type="hidden" name="image_index" value="{{ $index }}">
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
                <form action="{{ route('warranty.update-status', $claim) }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    @method('PATCH')
                    <div class="grid grid-cols-1 md:grid-cols-5 gap-2">
                        @php
                        $statusOptions = [
                            'pending' => ['label' => 'Pending', 'color' => 'yellow'],
                            'in_progress' => ['label' => 'In Progress', 'color' => 'indigo'],
                            'approved' => ['label' => 'Approved', 'color' => 'green'],
                            'rejected' => ['label' => 'Rejected', 'color' => 'red'],
                            'completed' => ['label' => 'Completed', 'color' => 'blue'],
                        ];
                        @endphp
                        @foreach($statusOptions as $value => $opt)
                        <label class="cursor-pointer">
                            <input type="radio" name="status" value="{{ $value }}" class="peer hidden" {{ $claim->status === $value ? 'checked' : '' }}>
                            <div class="px-3 py-2 text-center text-sm font-medium rounded-lg border-2 border-gray-200 dark:border-gray-600 
                                        peer-checked:border-{{ $opt['color'] }}-500 peer-checked:bg-{{ $opt['color'] }}-50 dark:peer-checked:bg-{{ $opt['color'] }}-900/20
                                        peer-checked:text-{{ $opt['color'] }}-700 dark:peer-checked:text-{{ $opt['color'] }}-400
                                        text-gray-600 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                                {{ $opt['label'] }}
                            </div>
                        </label>
                        @endforeach
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Resolution / Comments</label>
                        <textarea name="resolution" rows="3"
                            class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                            placeholder="Describe how the issue was resolved...">{{ old('resolution', $claim->resolution) }}</textarea>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                            Add Photos <span class="text-gray-400 font-normal">(optional, max 5)</span>
                        </label>
                        <input type="file" name="images[]" multiple accept="image/jpeg,image/jpg,image/png,image/webp"
                            class="w-full text-sm text-gray-500 dark:text-gray-400 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-medium file:bg-primary-50 file:text-primary-600 dark:file:bg-primary-900/20 dark:file:text-primary-400 hover:file:bg-primary-100 dark:hover:file:bg-primary-900/30">
                    </div>
                    <div class="flex justify-end">
                        <button type="submit" class="px-6 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors">
                            <i class="fas fa-save mr-2"></i> Update Status
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Sidebar -->
        <div class="space-y-6">
            <!-- Product Details -->
            <div class="bg-white dark:bg-gray-800 rounded-xl p-5 shadow-sm border border-gray-100 dark:border-gray-700">
                <h4 class="font-semibold text-gray-800 dark:text-white mb-3">
                    <i class="fas fa-box mr-2 text-primary-500"></i> Product Details
                </h4>
                <dl class="space-y-3 text-sm">
                    <div>
                        <dt class="text-gray-500 dark:text-gray-400">Product</dt>
                        <dd class="font-medium text-gray-800 dark:text-white">{{ $claim->billItem->product_name ?? 'N/A' }}</dd>
                    </div>
                    
                    <!-- Claimed Components -->
                    <div>
                        <dt class="text-gray-500 dark:text-gray-400">Claimed Components</dt>
                        <dd class="font-medium text-gray-800 dark:text-white">
                            <div class="flex flex-wrap gap-2 mt-1">
                                @php
                                $componentLabels = [
                                    'battery' => ['label' => 'Battery', 'color' => 'blue'],
                                    'motor' => ['label' => 'Motor', 'color' => 'purple'],
                                    'controller' => ['label' => 'Controller', 'color' => 'indigo'],
                                    'converter' => ['label' => 'Converter', 'color' => 'cyan'],
                                ];
                                $components = $claim->claimed_components ?? [];
                                @endphp
                                @forelse($components as $component)
                                @php $compConfig = $componentLabels[$component] ?? ['label' => ucfirst($component), 'color' => 'gray']; @endphp
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-{{ $compConfig['color'] }}-100 text-{{ $compConfig['color'] }}-800 dark:bg-{{ $compConfig['color'] }}-900/30 dark:text-{{ $compConfig['color'] }}-400">
                                    @if($component === 'battery')
                                        <i class="fas fa-car-battery mr-1 text-xs"></i>
                                    @elseif($component === 'motor')
                                        <i class="fas fa-microchip mr-1 text-xs"></i>
                                    @elseif($component === 'controller')
                                        <i class="fas fa-gamepad mr-1 text-xs"></i>
                                    @elseif($component === 'converter')
                                        <i class="fas fa-exchange-alt mr-1 text-xs"></i>
                                    @endif
                                    {{ $compConfig['label'] }}
                                    @if($component === 'battery' && $claim->component_number)
                                        <span class="ml-1 font-mono text-xs">({{ $claim->component_number }})</span>
                                    @endif
                                </span>
                                @empty
                                <span class="text-gray-500">Full Product</span>
                                @endforelse
                            </div>
                        </dd>
                    </div>

                    <!-- Component Number (for motor, controller, converter) -->
                    @if($claim->component_number && count($components) === 1 && $components[0] !== 'battery')
                    <div>
                        <dt class="text-gray-500 dark:text-gray-400">
                            @if($components[0] === 'motor') Motor Number
                            @elseif($components[0] === 'controller') Controller Number
                            @elseif($components[0] === 'converter') Converter Number
                            @endif
                        </dt>
                        <dd class="font-mono text-sm text-gray-800 dark:text-white">{{ $claim->component_number }}</dd>
                    </div>
                    @endif

                    <!-- Battery Claim Details (for single battery) -->
                    @if($claim->component_number && isset($components[0]) && $components[0] === 'battery')
                    <div>
                        <dt class="text-gray-500 dark:text-gray-400">Claimed Battery Serial</dt>
                        <dd class="font-mono text-sm text-gray-800 dark:text-white">{{ $claim->component_number }}</dd>
                    </div>
                    @endif

                    <!-- Component Warranty Status -->
                    <div>
                        <dt class="text-gray-500 dark:text-gray-400">Warranty Status</dt>
                        <dd class="mt-1">
                            <div class="space-y-2">
                                @foreach($claim->claimed_components_status as $component => $status)
                                <div class="flex items-center justify-between text-sm p-2 rounded-lg {{ $status['status'] === 'expired' ? 'bg-red-50 dark:bg-red-900/20' : ($status['status'] === 'expiring_soon' ? 'bg-orange-50 dark:bg-orange-900/20' : 'bg-green-50 dark:bg-green-900/20') }}">
                                    <div>
                                        <span class="font-medium">
                                            @if($component === 'battery')
                                                <i class="fas fa-car-battery mr-1"></i>
                                            @elseif($component === 'motor')
                                                <i class="fas fa-microchip mr-1"></i>
                                            @elseif($component === 'controller')
                                                <i class="fas fa-gamepad mr-1"></i>
                                            @elseif($component === 'converter')
                                                <i class="fas fa-exchange-alt mr-1"></i>
                                            @endif
                                            {{ $status['label'] }}
                                            @if(isset($status['component_number']) && $status['component_number'])
                                            <span class="text-xs font-mono text-gray-500">({{ $status['component_number'] }})</span>
                                            @endif
                                        </span>
                                    </div>
                                    <div>
                                        @if($status['status'] === 'active')
                                        <span class="text-green-600 text-xs">{{ $status['days_remaining'] }} days left</span>
                                        @elseif($status['status'] === 'expiring_soon')
                                        <span class="text-orange-600 text-xs">{{ $status['days_remaining'] }} days left</span>
                                        @elseif($status['status'] === 'expired')
                                        <span class="text-red-600 text-xs">Expired</span>
                                        @endif
                                    </div>
                                </div>
                                @endforeach
                            </div>
                        </dd>
                    </div>

                    @if($claim->billItem && $claim->billItem->warranty_type)
                    <div>
                        <dt class="text-gray-500 dark:text-gray-400">Warranty Type</dt>
                        <dd class="font-medium text-gray-800 dark:text-white">{{ ucfirst($claim->billItem->warranty_type) }}</dd>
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
                        <dd class="font-medium text-gray-800 dark:text-white">{{ $claim->customer_name }}</dd>
                    </div>
                    @if($claim->customer_phone)
                    <div>
                        <dt class="text-gray-500 dark:text-gray-400">Phone</dt>
                        <dd class="font-medium text-gray-800 dark:text-white">{{ $claim->customer_phone }}</dd>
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
                        <dd class="font-medium text-gray-800 dark:text-white">{{ display_date(\Carbon\Carbon::parse($claim->bill->bill_date), 'd M Y') }}</dd>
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