@extends('layouts.app')

@section('title', isset($claim) ? 'Edit Insurance Claim' : 'File Insurance Claim')

@section('content')
<div class="max-w-3xl mx-auto space-y-6">
    <!-- Header -->
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-white">{{ isset($claim) ? 'Edit Insurance Claim' : 'File Insurance Claim' }}</h1>
            <p class="text-gray-500 dark:text-gray-400">{{ isset($claim) ? 'Update claim details and documents' : 'Submit a new insurance claim for a product' }}</p>
        </div>
        <a href="{{ isset($claim) ? route('insurance.show', $claim) : route('insurance.active') }}" class="inline-flex items-center px-4 py-2 text-gray-600 dark:text-gray-300 bg-gray-100 dark:bg-gray-700 rounded-lg hover:bg-gray-200 dark:hover:bg-gray-600 transition-colors">
            <i class="fas fa-arrow-left mr-2"></i> Back
        </a>
    </div>

    <!-- Pre-filled Product Info (coming from active policies or bill show) -->
    @if(isset($billItem) && isset($bill))
    <div class="bg-green-50 dark:bg-green-900/20 rounded-xl p-5 border border-green-100 dark:border-green-800">
        <div class="flex items-start space-x-3">
            <div class="w-10 h-10 bg-green-100 dark:bg-green-900/30 rounded-lg flex items-center justify-center flex-shrink-0">
                <i class="fas fa-check-circle text-green-600"></i>
            </div>
            <div>
                <h4 class="font-semibold text-green-800 dark:text-green-300">Claiming insurance for:</h4>
                <div class="mt-2 grid grid-cols-2 gap-2 text-sm text-green-700 dark:text-green-400">
                    <div><span class="font-medium">Product:</span> {{ $billItem->product_name }}</div>
                    <div><span class="font-medium">Bill:</span> {{ $bill->bill_number }}</div>
                    <div><span class="font-medium">Customer:</span> {{ $bill->customer_name }}</div>
                    <div><span class="font-medium">Policy:</span> {{ $billItem->policy_number ?? 'N/A' }}</div>
                    <div><span class="font-medium">Insurance Expiry:</span> {{ $billItem->insurance_expiry_date ? display_date($billItem->insurance_expiry_date, 'd M Y') : 'N/A' }}</div>
                    <div>
                        <span class="font-medium">Status:</span>
                        @if($billItem->isInsuranceActive())
                            <span class="text-green-600 font-medium">Active</span>
                        @else
                            <span class="text-red-600 font-medium">Expired</span>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
    @endif

    <form action="{{ isset($insuranceClaim) ? route('insurance.update', $insuranceClaim) : route('insurance.store') }}" method="POST" enctype="multipart/form-data" class="space-y-6">
        @csrf
        @if(isset($insuranceClaim))
            @method('PUT')
        @endif

        <!-- Hidden fields for pre-filled bill/item -->
        @if(isset($billItem) && isset($bill))
        <input type="hidden" name="bill_id" value="{{ $bill->id }}">
        <input type="hidden" name="bill_item_id" value="{{ $billItem->id }}">
        @endif

        <!-- Claim Details -->
        <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">Claim Details</h3>
            <div class="space-y-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Accident Date *</label>
                    <x-date-input name="accident_date" :value="old('accident_date', isset($insuranceClaim) ? $insuranceClaim->accident_date->toDateString() : date('Y-m-d'))" required />
                    @error('accident_date')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Workshop Name *</label>
                    <input type="text" name="workshop_name" value="{{ old('workshop_name', isset($insuranceClaim) ? $insuranceClaim->workshop_name : '') }}"
                           class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent" required>
                    @error('workshop_name')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Estimated Amount (Rs) *</label>
                        <input type="number" name="estimated_amount" value="{{ old('estimated_amount', isset($insuranceClaim) ? $insuranceClaim->estimated_amount : '') }}"
                               class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent" step="0.01" required>
                        @error('estimated_amount')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Approved Amount (Rs)</label>
                        <input type="number" name="approved_amount" value="{{ old('approved_amount', isset($insuranceClaim) ? $insuranceClaim->approved_amount : '') }}"
                               class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent" step="0.01">
                        @error('approved_amount')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Claim Status *</label>
                    <select name="status" class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent" required>
                        <option value="pending" {{ old('status', isset($insuranceClaim) ? $insuranceClaim->status : 'pending') === 'pending' ? 'selected' : '' }}>Pending</option>
                        <option value="approved" {{ old('status', isset($insuranceClaim) ? $insuranceClaim->status : '') === 'approved' ? 'selected' : '' }}>Approved</option>
                        <option value="rejected" {{ old('status', isset($insuranceClaim) ? $insuranceClaim->status : '') === 'rejected' ? 'selected' : '' }}>Rejected</option>
                    </select>
                    @error('status')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Issue Description</label>
                    <textarea name="description" rows="4"
                              class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                              placeholder="Describe the accident and damage details...">{{ old('description', isset($insuranceClaim) ? $insuranceClaim->description : '') }}</textarea>
                    @error('description')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Additional Notes</label>
                    <textarea name="notes" rows="2"
                              class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                              placeholder="Any additional notes...">{{ old('notes', isset($insuranceClaim) ? $insuranceClaim->notes : '') }}</textarea>
                </div>
                
                <!-- Insurance Documents Upload -->
                <div x-data="insuranceDocuments()">
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Insurance Policy</label>
                    <input type="file" name="insurance_policy" accept="image/*,application/pdf" @change="handleFileUpload($event, 'insurance_policy')"
                           class="w-full text-sm text-gray-500 dark:text-gray-400 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-medium file:bg-primary-50 dark:file:bg-primary-900/20 file:text-primary-600 hover:file:bg-primary-100">
                    <template x-if="insurancePolicyPreview">
                        <div class="mt-2 flex items-center justify-between p-2 bg-gray-50 dark:bg-gray-700 rounded">
                            <span class="text-sm text-gray-600 dark:text-gray-400" x-text="insurancePolicyPreview.name"></span>
                            <button type="button" @click="removeFile('insurance_policy')" class="text-red-500 hover:text-red-700">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                    </template>
                    @if(isset($insuranceClaim) && $insuranceClaim->insurance_policy)
                    <p class="mt-1 text-xs text-green-600 dark:text-green-400">
                        <i class="fas fa-check-circle"></i> Current file uploaded
                    </p>
                    @endif
                </div>

                <div x-data="insuranceDocuments()">
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Claim Form</label>
                    <input type="file" name="claim_form" accept="image/*,application/pdf" @change="handleFileUpload($event, 'claim_form')"
                           class="w-full text-sm text-gray-500 dark:text-gray-400 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-medium file:bg-primary-50 dark:file:bg-primary-900/20 file:text-primary-600 hover:file:bg-primary-100">
                    <template x-if="claimFormPreview">
                        <div class="mt-2 flex items-center justify-between p-2 bg-gray-50 dark:bg-gray-700 rounded">
                            <span class="text-sm text-gray-600 dark:text-gray-400" x-text="claimFormPreview.name"></span>
                            <button type="button" @click="removeFile('claim_form')" class="text-red-500 hover:text-red-700">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                    </template>
                    @if(isset($insuranceClaim) && $insuranceClaim->claim_form)
                    <p class="mt-1 text-xs text-green-600 dark:text-green-400">
                        <i class="fas fa-check-circle"></i> Current file uploaded
                    </p>
                    @endif
                </div>

                <div x-data="insuranceDocuments()">
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">FIR Copy</label>
                    <input type="file" name="fir_copy" accept="image/*,application/pdf" @change="handleFileUpload($event, 'fir_copy')"
                           class="w-full text-sm text-gray-500 dark:text-gray-400 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-medium file:bg-primary-50 dark:file:bg-primary-900/20 file:text-primary-600 hover:file:bg-primary-100">
                    <template x-if="firCopyPreview">
                        <div class="mt-2 flex items-center justify-between p-2 bg-gray-50 dark:bg-gray-700 rounded">
                            <span class="text-sm text-gray-600 dark:text-gray-400" x-text="firCopyPreview.name"></span>
                            <button type="button" @click="removeFile('fir_copy')" class="text-red-500 hover:text-red-700">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                    </template>
                    @if(isset($insuranceClaim) && $insuranceClaim->fir_copy)
                    <p class="mt-1 text-xs text-green-600 dark:text-green-400">
                        <i class="fas fa-check-circle"></i> Current file uploaded
                    </p>
                    @endif
                </div>

                <div x-data="insuranceDocuments()">
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Survey Report</label>
                    <input type="file" name="survey_report" accept="image/*,application/pdf" @change="handleFileUpload($event, 'survey_report')"
                           class="w-full text-sm text-gray-500 dark:text-gray-400 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-medium file:bg-primary-50 dark:file:bg-primary-900/20 file:text-primary-600 hover:file:bg-primary-100">
                    <template x-if="surveyReportPreview">
                        <div class="mt-2 flex items-center justify-between p-2 bg-gray-50 dark:bg-gray-700 rounded">
                            <span class="text-sm text-gray-600 dark:text-gray-400" x-text="surveyReportPreview.name"></span>
                            <button type="button" @click="removeFile('survey_report')" class="text-red-500 hover:text-red-700">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                    </template>
                    @if(isset($insuranceClaim) && $insuranceClaim->survey_report)
                    <p class="mt-1 text-xs text-green-600 dark:text-green-400">
                        <i class="fas fa-check-circle"></i> Current file uploaded
                    </p>
                    @endif
                </div>

                <div x-data="insuranceDocuments()">
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Repair Bill</label>
                    <input type="file" name="repair_bill" accept="image/*,application/pdf" @change="handleFileUpload($event, 'repair_bill')"
                           class="w-full text-sm text-gray-500 dark:text-gray-400 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-medium file:bg-primary-50 dark:file:bg-primary-900/20 file:text-primary-600 hover:file:bg-primary-100">
                    <template x-if="repairBillPreview">
                        <div class="mt-2 flex items-center justify-between p-2 bg-gray-50 dark:bg-gray-700 rounded">
                            <span class="text-sm text-gray-600 dark:text-gray-400" x-text="repairBillPreview.name"></span>
                            <button type="button" @click="removeFile('repair_bill')" class="text-red-500 hover:text-red-700">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                    </template>
                    @if(isset($insuranceClaim) && $insuranceClaim->repair_bill)
                    <p class="mt-1 text-xs text-green-600 dark:text-green-400">
                        <i class="fas fa-check-circle"></i> Current file uploaded
                    </p>
                    @endif
                </div>

                <!-- Accident Photos (Multiple) -->
                <div x-data="accidentPhotosUploader({{ isset($insuranceClaim) && $insuranceClaim->accident_photos ? 'true' : 'false' }})">
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                        Accident Photos <span class="text-gray-400 font-normal">(Max 10 images, 5MB each)</span>
                    </label>
                    <div class="border-2 border-dashed border-gray-300 dark:border-gray-600 rounded-lg p-4 text-center cursor-pointer hover:border-primary-400 dark:hover:border-primary-500 transition-colors"
                         @click="$refs.fileInput.click()"
                         @dragover.prevent="dragOver = true"
                         @dragleave.prevent="dragOver = false"
                         @drop.prevent="handleDrop($event)"
                         :class="{ 'border-primary-400 bg-primary-50 dark:bg-primary-900/10': dragOver }">
                        <input type="file" name="accident_photos[]" multiple accept="image/jpeg,image/jpg,image/png,image/webp" 
                               x-ref="fileInput" class="hidden" @change="handleFiles($event)">
                        <div x-show="previews.length === 0 && !hasExistingPhotos">
                            <i class="fas fa-cloud-upload-alt text-3xl text-gray-400 dark:text-gray-500 mb-2"></i>
                            <p class="text-sm text-gray-500 dark:text-gray-400">Click or drag images here to upload</p>
                            <p class="text-xs text-gray-400 dark:text-gray-500 mt-1">JPEG, PNG, WebP supported</p>
                        </div>
                    </div>
                    
                    <!-- New Image Previews -->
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
                    
                    <!-- Existing Photos Info -->
                    @if(isset($insuranceClaim) && $insuranceClaim->accident_photos && count($insuranceClaim->accident_photos) > 0)
                    <div class="mt-2">
                        <p class="text-xs text-green-600 dark:text-green-400">
                            <i class="fas fa-check-circle"></i> {{ count($insuranceClaim->accident_photos) }} photo(s) currently uploaded
                        </p>
                    </div>
                    @endif
                    
                    @error('accident_photos')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                    @error('accident_photos.*')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>
        </div>

        <!-- Actions -->
        <div class="flex items-center justify-end space-x-3">
            <a href="{{ isset($insuranceClaim) ? route('insurance.show', $insuranceClaim) : route('insurance.index') }}" class="px-6 py-2 border border-gray-200 dark:border-gray-600 text-gray-600 dark:text-gray-300 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                Cancel
            </a>
            <button type="submit" class="px-6 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors">
                <i class="fas fa-paper-plane mr-2"></i> {{ isset($insuranceClaim) ? 'Update Claim' : 'Submit Claim' }}
            </button>
        </div>
    </form>
</div>

@push('scripts')
<script>
function insuranceDocuments() {
    return {
        insurancePolicyPreview: null,
        claimFormPreview: null,
        firCopyPreview: null,
        surveyReportPreview: null,
        repairBillPreview: null,
        
        handleFileUpload(event, field) {
            const file = event.target.files[0];
            if (!file) return;
            
            if (file.size > 5 * 1024 * 1024) {
                alert('File size must be less than 5MB');
                event.target.value = '';
                return;
            }
            
            const previewField = field + 'Preview';
            this[previewField] = { name: file.name, file: file };
        },
        
        removeFile(field) {
            const previewField = field + 'Preview';
            this[previewField] = null;
            const input = document.querySelector(`input[name="${field}"]`);
            if (input) input.value = '';
        }
    }
}

function accidentPhotosUploader(hasExisting = false) {
    return {
        previews: [],
        dragOver: false,
        hasExistingPhotos: hasExisting,
        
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
            const maxFiles = 10;
            const maxSize = 5 * 1024 * 1024;
            files.forEach(file => {
                if (this.previews.length >= maxFiles) return;
                if (file.size > maxSize) {
                    alert(file.name + ' is too large. Maximum size is 5MB.');
                    return;
                }
                const reader = new FileReader();
                reader.onload = (e) => {
                    this.previews.push({ url: e.target.result, name: file.name, file: file });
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