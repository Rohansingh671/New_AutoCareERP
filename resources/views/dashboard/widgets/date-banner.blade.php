{{-- Date & Fiscal Year Banner --}}
<div class="bg-gradient-to-r from-primary-500 to-primary-600 rounded-xl p-4 shadow-sm flex flex-col sm:flex-row items-center justify-between text-white">
    <div class="flex items-center gap-4">
        <div class="w-10 h-10 bg-white/20 rounded-lg flex items-center justify-center">
            <i class="fas fa-calendar-alt text-lg"></i>
        </div>
        <div>
            <p class="text-sm text-white/80">{{ __("Today's Date (BS)") }}</p>
            <p class="text-xl font-bold">{{ $nepaliToday ?? '' }}</p>
        </div>
    </div>
    <div class="flex items-center gap-4 mt-3 sm:mt-0">
        <div class="w-10 h-10 bg-white/20 rounded-lg flex items-center justify-center">
            <i class="fas fa-briefcase text-lg"></i>
        </div>
        <div>
            <p class="text-sm text-white/80">{{ __('Current Fiscal Year') }}</p>
            <p class="text-xl font-bold">{{ $currentFiscalYear ?? '' }}</p>
        </div>
    </div>
</div>
