{{-- resources/views/components/cancel-job-modal.blade.php --}}
<div x-data="{ show: false, jobId: null, jobNumber: '', reason: '' }" 
     x-on:open-cancel-modal.window="show = true; jobId = $event.detail.jobId; jobNumber = $event.detail.jobNumber; reason = ''"
     x-show="show" 
     x-cloak
     class="fixed inset-0 z-50 overflow-y-auto"
     style="display: none;">
    <div class="flex items-center justify-center min-h-screen px-4">
        <div class="fixed inset-0 bg-gray-500 bg-opacity-75 dark:bg-gray-900 dark:bg-opacity-75 transition-opacity" @click="show = false"></div>
        
        <div class="relative bg-white dark:bg-gray-800 rounded-lg shadow-xl max-w-md w-full">
            <div class="p-4 border-b border-gray-200 dark:border-gray-700 flex justify-between items-center">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white">Cancel Job Bill</h3>
                <button type="button" @click="show = false" class="text-gray-400 hover:text-gray-500">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <form :action="'{{ route('jobs.cancel', '') }}/' + jobId" method="POST">
                @csrf
                @method('PUT')
                
                <div class="p-4 space-y-4">
                    <div class="bg-yellow-50 dark:bg-yellow-900/20 border border-yellow-200 dark:border-yellow-800 rounded-lg p-3">
                        <p class="text-sm text-yellow-800 dark:text-yellow-300">
                            <i class="fas fa-exclamation-triangle mr-2"></i>
                            Are you sure you want to cancel <strong x-text="jobNumber"></strong>?
                        </p>
                        <p class="text-xs text-yellow-700 dark:text-yellow-400 mt-1">
                            This will restore stock for all products in this bill. This action cannot be undone.
                        </p>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Cancellation Reason *</label>
                        <textarea x-model="reason" name="cancellation_reason" rows="3" required
                                  class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                                  placeholder="Please provide a reason for cancellation..."></textarea>
                    </div>
                </div>
                
                <div class="p-4 border-t border-gray-200 dark:border-gray-700 flex justify-end gap-3">
                    <button type="button" @click="show = false" class="px-4 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50 dark:border-gray-600 dark:text-gray-300 dark:hover:bg-gray-700">
                        Cancel
                    </button>
                    <button type="submit" :disabled="!reason.trim()" 
                            class="px-4 py-2 bg-red-500 text-white rounded-lg hover:bg-red-600 transition-colors disabled:opacity-50 disabled:cursor-not-allowed">
                        <i class="fas fa-ban mr-2"></i> Confirm Cancellation
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>