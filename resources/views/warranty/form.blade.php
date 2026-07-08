@extends('layouts.app')

@section('title', 'File Warranty Claim')

@section('content')
<div class="max-w-3xl mx-auto space-y-6">
    <!-- Header -->
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-white">File Warranty Claim</h1>
            <p class="text-gray-500 dark:text-gray-400">Submit a new warranty claim for a product</p>
        </div>
        <a href="{{ route('warranty.index') }}" class="inline-flex items-center px-4 py-2 text-gray-600 dark:text-gray-300 bg-gray-100 dark:bg-gray-700 rounded-lg hover:bg-gray-200 dark:hover:bg-gray-600 transition-colors">
            <i class="fas fa-arrow-left mr-2"></i> Back
        </a>
    </div>

    <form action="{{ route('warranty.store') }}" method="POST" enctype="multipart/form-data" class="space-y-6">
        @csrf

        @if($billItem && $bill)
        <!-- Pre-filled Product Info -->
        <div class="bg-blue-50 dark:bg-blue-900/20 rounded-xl p-5 border border-blue-100 dark:border-blue-800">
            <div class="flex items-start space-x-3">
                <div class="w-10 h-10 bg-blue-100 dark:bg-blue-900/30 rounded-lg flex items-center justify-center flex-shrink-0">
                    <i class="fas fa-info-circle text-blue-600"></i>
                </div>
                <div>
                    <h4 class="font-semibold text-blue-800 dark:text-blue-300">Claiming warranty for:</h4>
                    <div class="mt-2 grid grid-cols-2 gap-2 text-sm text-blue-700 dark:text-blue-400">
                        <div><span class="font-medium">Product:</span> {{ $billItem->product_name }}</div>
                        <div><span class="font-medium">Bill:</span> {{ $bill->bill_number }}</div>
                        <div><span class="font-medium">Customer:</span> {{ $bill->customer_name }}</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Component Being Claimed (Preselected from previous page) -->
        <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">
                <i class="fas fa-shield-alt mr-2 text-green-500"></i> Component Being Claimed
            </h3>

            @if($preselectedComponent)
            @php
            $componentLabels = [
            'battery' => ['label' => 'Battery', 'icon' => 'fa-car-battery', 'color' => 'blue'],
            'motor' => ['label' => 'Motor', 'icon' => 'fa-microchip', 'color' => 'purple'],
            'controller' => ['label' => 'Controller', 'icon' => 'fa-gamepad', 'color' => 'indigo'],
            'converter' => ['label' => 'Converter', 'icon' => 'fa-exchange-alt', 'color' => 'cyan'],
            ];
            $comp = $componentLabels[$preselectedComponent] ?? ['label' => ucfirst($preselectedComponent), 'icon' => 'fa-microchip', 'color' => 'gray'];
            @endphp

            <div class="p-5 rounded-xl border-2 border-{{ $comp['color'] }}-500 bg-{{ $comp['color'] }}-50 dark:bg-{{ $comp['color'] }}-900/20">
                <div class="flex items-center justify-between">
                    <div class="flex items-center space-x-3">
                        <div class="w-12 h-12 rounded-lg bg-{{ $comp['color'] }}-100 dark:bg-{{ $comp['color'] }}-900/30 flex items-center justify-center">
                            <i class="fas {{ $comp['icon'] }} text-2xl text-{{ $comp['color'] }}-600"></i>
                        </div>
                        <div>
                            <p class="text-sm text-gray-500 dark:text-gray-400">Claiming</p>
                            <p class="text-xl font-bold text-gray-800 dark:text-white">{{ $comp['label'] }} Component</p>
                            @if($preselectedSerialNumber)
                            <p class="text-sm font-mono text-gray-600 dark:text-gray-400 mt-1">
                                <i class="fas fa-barcode mr-1"></i>
                                @if($preselectedComponent == 'battery')
                                Battery Serial Number:
                                @elseif($preselectedComponent == 'motor')
                                Motor Number:
                                @elseif($preselectedComponent == 'controller')
                                Controller Number:
                                @elseif($preselectedComponent == 'converter')
                                Converter Number:
                                @endif
                                {{ $preselectedSerialNumber }}
                            </p>
                            @endif
                        </div>
                    </div>
                    <div class="text-right">
                        @php
                        $durationField = $preselectedComponent . '_warranty_duration';
                        $endDateField = $preselectedComponent . '_warranty_end_date';
                        $warrantyDuration = $billItem->$durationField ?? 0;
                        $endDate = $billItem->$endDateField ? \Carbon\Carbon::parse($billItem->$endDateField) : null;
                        $daysLeft = $endDate && $endDate->isFuture() ? (int) round(now()->diffInDays($endDate, true)) : 0;
                        @endphp
                        <p class="text-xs text-gray-500 dark:text-gray-400">Warranty Period</p>
                        <p class="text-sm font-semibold text-gray-800 dark:text-white">{{ $warrantyDuration }} months</p>
                        @if($endDate)
                        <p class="text-xs text-gray-500 mt-1">Valid until {{ display_date($billItem->$endDateField, 'd M Y') }}</p>
                        <p class="text-xs {{ $daysLeft <= 30 ? 'text-orange-500' : 'text-green-500' }}">{{ $daysLeft }} days remaining</p>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Hidden fields for preselected component -->
            <input type="hidden" name="claimed_components[]" value="{{ $preselectedComponent }}">
            @if($preselectedSerialNumber)
            <input type="hidden" name="claimed_serial_number" value="{{ $preselectedSerialNumber }}">
            <input type="hidden" name="component_number" value="{{ $preselectedSerialNumber }}">
            @endif

            <!-- Show other available components (optional) -->
            @php
            $otherComponents = [];
            $allComponents = ['battery', 'motor', 'controller', 'converter'];
            foreach ($allComponents as $compKey) {
            if ($compKey !== $preselectedComponent) {
            $durationField = $compKey . '_warranty_duration';
            $endDateField = $compKey . '_warranty_end_date';
            $hasWarranty = $billItem->$durationField && $billItem->$endDateField;
            $isActive = $hasWarranty && \Carbon\Carbon::parse($billItem->$endDateField)->isFuture();
            if ($isActive) {
            $otherComponents[] = $compKey;
            }
            }
            }
            @endphp

            @if(!empty($otherComponents))
            <div class="mt-4 p-3 bg-gray-50 dark:bg-gray-700/50 rounded-lg">
                <div class="flex items-start space-x-2">
                    <i class="fas fa-info-circle text-blue-500 mt-0.5"></i>
                    <div class="text-sm text-gray-600 dark:text-gray-400">
                        <p><strong>Other active warranties:</strong>
                            @foreach($otherComponents as $compKey)
                            <span class="inline-flex items-center px-2 py-0.5 rounded text-xs bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-400 ml-1">
                                {{ ucfirst($compKey) }}
                            </span>
                            @endforeach
                        </p>
                        <p class="text-xs mt-1">You can file separate claims for other components from the product warranties page.</p>
                    </div>
                </div>
            </div>
            @endif

            @else
            <!-- Original component selection grid (when no component is preselected) -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                @php
                $components = [
                'battery' => ['label' => 'Battery', 'icon' => 'fa-car-battery', 'color' => 'blue'],
                'motor' => ['label' => 'Motor', 'icon' => 'fa-microchip', 'color' => 'purple'],
                'controller' => ['label' => 'Controller', 'icon' => 'fa-gamepad', 'color' => 'indigo'],
                'converter' => ['label' => 'Converter', 'icon' => 'fa-exchange-alt', 'color' => 'cyan'],
                ];
                @endphp

                @foreach($components as $key => $comp)
                @php
                $durationField = $key . '_warranty_duration';
                $endDateField = $key . '_warranty_end_date';
                $hasWarranty = $billItem->$durationField && $billItem->$endDateField;
                $isActive = $hasWarranty && \Carbon\Carbon::parse($billItem->$endDateField)->isFuture();
                $endDate = $isActive ? \Carbon\Carbon::parse($billItem->$endDateField) : null;
                $daysLeft = $endDate && $endDate->isFuture() ? (int) round(now()->diffInDays($endDate, true)) : 0;
                $isExpiringSoon = $isActive && $daysLeft <= 30;
                    @endphp

                    <label class="relative cursor-pointer {{ !$isActive ? 'opacity-60 cursor-not-allowed' : '' }}">
                    <input type="checkbox" name="claimed_components[]" value="{{ $key }}"
                        class="peer hidden" {{ !$isActive ? 'disabled' : '' }}
                        {{ old('claimed_components') && in_array($key, old('claimed_components')) ? 'checked' : '' }}>
                    <div class="p-4 rounded-xl border-2 transition-all
                            {{ !$isActive ? 'bg-gray-50 dark:bg-gray-800/50 border-gray-200 dark:border-gray-700' : 'border-gray-200 dark:border-gray-600 peer-checked:border-' . $comp['color'] . '-500 peer-checked:bg-' . $comp['color'] . '-50 dark:peer-checked:bg-' . $comp['color'] . '-900/20 cursor-pointer hover:border-' . $comp['color'] . '-300' }}">
                        <div class="flex items-center justify-between mb-3">
                            <div class="w-10 h-10 rounded-lg flex items-center justify-center
                                    {{ $isActive ? ($isExpiringSoon ? 'bg-orange-100 dark:bg-orange-900/30' : 'bg-' . $comp['color'] . '-100 dark:bg-' . $comp['color'] . '-900/30') : 'bg-gray-100 dark:bg-gray-700' }}">
                                <i class="fas {{ $comp['icon'] }} text-lg {{ $isActive ? ($isExpiringSoon ? 'text-orange-600' : 'text-' . $comp['color'] . '-600') : 'text-gray-400' }}"></i>
                            </div>
                            @if($isActive)
                            <span class="text-xs font-medium px-2 py-1 rounded-full {{ $isExpiringSoon ? 'bg-orange-100 text-orange-700 dark:bg-orange-900/30 dark:text-orange-400' : 'bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-400' }}">
                                {{ $isExpiringSoon ? "$daysLeft days left" : "Active" }}
                            </span>
                            @else
                            <span class="text-xs font-medium px-2 py-1 rounded-full bg-gray-100 text-gray-500">
                                No Warranty
                            </span>
                            @endif
                        </div>
                        <p class="font-semibold text-gray-800 dark:text-white">{{ $comp['label'] }}</p>
                        @if($isActive)
                        <p class="text-xs text-gray-500 mt-1">Until {{  display_date($billItem->$endDateField, 'd M Y') }}</p>
                        <p class="text-xs text-gray-400">{{ $billItem->$durationField }} months warranty</p>
                        @elseif($hasWarranty && !$isActive)
                        <p class="text-xs text-red-500 mt-1">Expired</p>
                        @else
                        <p class="text-xs text-gray-400 mt-1">Not covered</p>
                        @endif
                    </div>
                    </label>
                    @endforeach
            </div>

            @error('claimed_components')
            <p class="mt-3 text-sm text-red-600">{{ $message }}</p>
            @enderror

            <div class="mt-4 p-3 bg-yellow-50 dark:bg-yellow-900/20 rounded-lg border border-yellow-200 dark:border-yellow-800">
                <div class="flex items-start space-x-2">
                    <i class="fas fa-info-circle text-yellow-600 dark:text-yellow-400 mt-0.5"></i>
                    <p class="text-xs text-yellow-700 dark:text-yellow-300">
                        <strong>Note:</strong> You can select multiple components if they are all having issues.
                        Each component will be evaluated under its own warranty period.
                    </p>
                </div>
            </div>
            @endif
        </div>
        @endif

        <!-- Bill & Item Selection (if not pre-filled) -->
        @if(!$billItem)
        <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700" x-data="warrantySelect()">
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">Select Bill & Product</h3>
            <div class="space-y-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Bill Number *</label>
                    <input type="text" x-model="billSearch" @input.debounce.300ms="searchBills()" placeholder="Type bill number to search..."
                        class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                    <input type="hidden" name="bill_id" :value="selectedBillId">

                    <div x-show="billResults.length > 0" class="mt-2 bg-white dark:bg-gray-700 border border-gray-200 dark:border-gray-600 rounded-lg shadow-lg max-h-40 overflow-y-auto">
                        <template x-for="bill in billResults" :key="bill.id">
                            <button type="button" @click="selectBill(bill)" class="w-full text-left px-4 py-2 hover:bg-gray-50 dark:hover:bg-gray-600 text-sm">
                                <span class="font-medium text-gray-800 dark:text-white" x-text="bill.bill_number"></span>
                                <span class="text-gray-500 dark:text-gray-400" x-text="' - ' + bill.customer_name"></span>
                            </button>
                        </template>
                    </div>
                    @error('bill_id')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div x-show="billItems.length > 0">
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Product (with warranty) *</label>
                    <select name="bill_item_id" x-model="selectedBillItemId"
                        class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                        <option value="">Select product...</option>
                        <template x-for="item in billItems" :key="item.id">
                            <option :value="item.id" x-text="item.product_name"></option>
                        </template>
                    </select>
                    @error('bill_item_id')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>
        </div>
        @else
        <input type="hidden" name="bill_id" value="{{ $bill->id }}">
        <input type="hidden" name="bill_item_id" value="{{ $billItem->id }}">
        @endif

        <!-- Claim Details -->
        <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">Claim Details</h3>
            <div class="space-y-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Claim Date *</label>
                    <x-date-input name="claim_date" :value="old('claim_date', date('Y-m-d'))" required />
                    @error('claim_date')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Issue Description *</label>
                    <textarea name="issue_description" rows="4" required minlength="10"
                        class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                        placeholder="Describe the issue in detail...">{{ old('issue_description') }}</textarea>
                    @error('issue_description')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Additional Notes</label>
                    <textarea name="notes" rows="2"
                        class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                        placeholder="Any additional notes...">{{ old('notes') }}</textarea>
                </div>

                <!-- Image Uploads -->
                <div x-data="imageUploader()">
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Photos <span class="text-gray-400 font-normal">(Max 5 images, 2MB each)</span>
                    </label>
                    <div class="border-2 border-dashed border-gray-300 dark:border-gray-600 rounded-lg p-4 text-center cursor-pointer hover:border-primary-400 dark:hover:border-primary-500 transition-colors"
                        @click="$refs.fileInput.click()"
                        @dragover.prevent="dragOver = true"
                        @dragleave.prevent="dragOver = false"
                        @drop.prevent="handleDrop($event)"
                        :class="{ 'border-primary-400 bg-primary-50 dark:bg-primary-900/10': dragOver }">
                        <input type="file" name="images[]" multiple accept="image/jpeg,image/jpg,image/png,image/webp"
                            x-ref="fileInput" class="hidden" @change="handleFiles($event)">
                        <div x-show="previews.length === 0">
                            <i class="fas fa-cloud-upload-alt text-3xl text-gray-400 dark:text-gray-500 mb-2"></i>
                            <p class="text-sm text-gray-500 dark:text-gray-400">Click or drag images here to upload</p>
                            <p class="text-xs text-gray-400 dark:text-gray-500 mt-1">JPEG, PNG, WebP supported</p>
                        </div>
                    </div>
                    <div x-show="previews.length > 0" class="mt-3 grid grid-cols-2 sm:grid-cols-3 gap-3">
                        <template x-for="(preview, index) in previews" :key="index">
                            <div class="relative group rounded-lg overflow-hidden border border-gray-200 dark:border-gray-600">
                                <img :src="preview.url" class="w-full h-24 object-cover">
                                <div class="absolute inset-0 bg-black/40 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center">
                                    <button type="button" @click="removeImage(index)" class="text-white bg-red-500 hover:bg-red-600 rounded-full w-7 h-7 flex items-center justify-center">
                                        <i class="fas fa-times text-xs"></i>
                                    </button>
                                </div>
                                <p class="absolute bottom-0 left-0 right-0 bg-black/50 text-white text-xs px-2 py-1 truncate" x-text="preview.name"></p>
                            </div>
                        </template>
                    </div>
                    @error('images')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                    @error('images.*')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>
        </div>

        <!-- Actions -->
        <div class="flex items-center justify-end space-x-3">
            <a href="{{ route('warranty.index') }}" class="px-6 py-2 border border-gray-200 dark:border-gray-600 text-gray-600 dark:text-gray-300 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                Cancel
            </a>
            <button type="submit" class="px-6 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors">
                <i class="fas fa-paper-plane mr-2"></i> Submit Claim
            </button>
        </div>
    </form>
</div>

@if(!$billItem)
@push('scripts')
<script>
    function warrantySelect() {
        return {
            billSearch: '',
            billResults: [],
            selectedBillId: '',
            billItems: [],
            selectedBillItemId: '',
            async searchBills() {
                if (this.billSearch.length < 2) {
                    this.billResults = [];
                    return;
                }
                try {
                    const response = await fetch(`/api/bills/search?q=${encodeURIComponent(this.billSearch)}`);
                    const data = await response.json();
                    this.billResults = data.bills || [];
                } catch (e) {
                    this.billResults = [];
                }
            },
            async selectBill(bill) {
                this.selectedBillId = bill.id;
                this.billSearch = bill.bill_number + ' - ' + bill.customer_name;
                this.billResults = [];
                try {
                    const response = await fetch(`/api/bills/${bill.id}/warranty-items`);
                    const data = await response.json();
                    this.billItems = data.items || [];
                } catch (e) {
                    this.billItems = [];
                }
            }
        }
    }
</script>
@endpush
@endif

@push('scripts')
<script>
    function imageUploader() {
        return {
            previews: [],
            dragOver: false,
            handleFiles(event) {
                const files = Array.from(event.target.files);
                this.addFiles(files);
            },
            handleDrop(event) {
                this.dragOver = false;
                const files = Array.from(event.dataTransfer.files).filter(f => f.type.startsWith('image/'));
                this.addFiles(files);
                const dt = new DataTransfer();
                this.previews.forEach(p => dt.items.add(p.file));
                this.$refs.fileInput.files = dt.files;
            },
            addFiles(files) {
                const maxFiles = 5;
                const maxSize = 2 * 1024 * 1024;
                files.forEach(file => {
                    if (this.previews.length >= maxFiles) return;
                    if (file.size > maxSize) {
                        alert(file.name + ' is too large. Maximum size is 2MB.');
                        return;
                    }
                    const reader = new FileReader();
                    reader.onload = (e) => {
                        this.previews.push({
                            url: e.target.result,
                            name: file.name,
                            file: file
                        });
                    };
                    reader.readAsDataURL(file);
                });
                this.$nextTick(() => {
                    const dt = new DataTransfer();
                    this.previews.forEach(p => dt.items.add(p.file));
                    this.$refs.fileInput.files = dt.files;
                });
            },
            removeImage(index) {
                this.previews.splice(index, 1);
                const dt = new DataTransfer();
                this.previews.forEach(p => dt.items.add(p.file));
                this.$refs.fileInput.files = dt.files;
            }
        }
    }
</script>
@endpush
@endsection