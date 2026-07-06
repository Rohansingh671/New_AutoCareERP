{{-- List Widget --}}
<div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
    <div class="flex items-center justify-between mb-4">
        <h3 class="text-lg font-semibold text-gray-800 dark:text-white">{{ $wTitle }}</h3>
    </div>
    <div class="space-y-3">
        @switch($wId)
        @case('top_products')
        @forelse($widgetData['top_products'] ?? [] as $product)
        <div class="flex items-center justify-between">
            <div class="flex items-center space-x-3">
                <div class="w-10 h-10 {{ $product->source === 'service' ? 'bg-purple-100 dark:bg-purple-900/30' : 'bg-gray-100 dark:bg-gray-700' }} rounded-lg flex items-center justify-center">
                    <i class="fas {{ $product->source === 'service' ? 'fa-wrench text-purple-500 dark:text-purple-400' : 'fa-box text-gray-500 dark:text-gray-400' }}"></i>
                </div>
                <div>
                    <p class="font-medium text-gray-800 dark:text-white text-sm">
                        {{ $product->name }}
                        @if($product->source === 'service')
                        <span class="text-xs text-purple-500 ml-1">(Service)</span>
                        @endif
                    </p>
                    <p class="text-xs text-gray-500 dark:text-gray-400">{{ $product->sold_count ?? 0 }} sold</p>
                </div>
            </div>
            <span class="font-semibold text-gray-800 dark:text-white text-sm">Rs. {{ number_format($product->selling_price ?? 0, 2) }}</span>
        </div>
        @empty
        <p class="text-gray-500 dark:text-gray-400 text-center py-4 text-sm">No products or services sold yet</p>
        @endforelse
        @break

        @case('top_customers')
        @forelse($widgetData['top_customers'] ?? [] as $customer)
        <div class="flex items-center justify-between">
            <div class="flex items-center space-x-3">
                <div class="w-10 h-10 bg-cyan-100 dark:bg-cyan-900/30 rounded-lg flex items-center justify-center">
                    <i class="fas fa-user text-cyan-500 dark:text-cyan-400"></i>
                </div>
                <div>
                    <p class="font-medium text-gray-800 dark:text-white text-sm">{{ $customer->name }}</p>
                    <p class="text-xs text-gray-500 dark:text-gray-400">{{ $customer->phone ?? '' }}</p>
                </div>
            </div>
            <span class="font-semibold text-gray-800 dark:text-white text-sm">Rs. {{ number_format($customer->total_spent ?? 0, 2) }}</span>
        </div>
        @empty
        <p class="text-gray-500 dark:text-gray-400 text-center py-4 text-sm">No customers yet</p>
        @endforelse
        @break

        @case('recent_expenses')
        @forelse($widgetData['recent_expenses'] ?? [] as $expense)
        <div class="flex items-center justify-between p-3 bg-gray-50 dark:bg-gray-700 rounded-lg">
            <div class="flex items-center space-x-3">
                <div class="w-10 h-10 bg-red-100 dark:bg-red-900/30 rounded-lg flex items-center justify-center">
                    <i class="fas fa-receipt text-red-500 dark:text-red-400"></i>
                </div>
                <div>
                    <p class="font-medium text-gray-800 dark:text-white text-sm">{{ $expense->category }}</p>
                    <p class="text-xs text-gray-500 dark:text-gray-400">{{ $expense->expense_date ? display_date($expense->expense_date) : '' }}</p>
                </div>
            </div>
            <span class="font-semibold text-red-600 dark:text-red-400 text-sm">-Rs. {{ number_format($expense->amount, 2) }}</span>
        </div>
        @empty
        <p class="text-gray-500 dark:text-gray-400 text-center py-4 text-sm">No expenses recorded</p>
        @endforelse
        @break

        @case('recent_payments')
        @forelse($widgetData['recent_payments'] ?? [] as $payment)
        <div class="flex items-center justify-between p-3 bg-gray-50 dark:bg-gray-700 rounded-lg">
            <div class="flex items-center space-x-3">
                <div class="w-10 h-10 bg-blue-100 dark:bg-blue-900/30 rounded-lg flex items-center justify-center">
                    <i class="fas fa-credit-card text-blue-500 dark:text-blue-400"></i>
                </div>
                <div>
                    <p class="font-medium text-gray-800 dark:text-white text-sm">{{ $payment->voucher_number ?? $payment->id }}</p>
                    <p class="text-xs text-gray-500 dark:text-gray-400">{{ $payment->date ? display_date($payment->date) : '' }}</p>
                </div>
            </div>
            <span class="font-semibold text-gray-800 dark:text-white text-sm">Rs. {{ number_format($payment->amount ?? 0, 2) }}</span>
        </div>
        @empty
        <p class="text-gray-500 dark:text-gray-400 text-center py-4 text-sm">No payments recorded</p>
        @endforelse
        @break

        @case('upcoming_holidays')
        @forelse($widgetData['upcoming_holidays'] ?? [] as $holiday)
        <div class="flex items-center justify-between p-3 bg-gray-50 dark:bg-gray-700 rounded-lg">
            <div class="flex items-center space-x-3">
                <div class="w-10 h-10 bg-amber-100 dark:bg-amber-900/30 rounded-lg flex items-center justify-center">
                    <i class="fas fa-umbrella-beach text-amber-500 dark:text-amber-400"></i>
                </div>
                <div>
                    <p class="font-medium text-gray-800 dark:text-white text-sm">{{ $holiday->name }}</p>
                    <p class="text-xs text-gray-500 dark:text-gray-400">{{ $holiday->date ? display_date($holiday->date) : '' }}</p>
                </div>
            </div>
            <span class="text-xs text-gray-400">{{ $holiday->date ? \Carbon\Carbon::parse($holiday->date)->diffForHumans() : '' }}</span>
        </div>
        @empty
        <p class="text-gray-500 dark:text-gray-400 text-center py-4 text-sm">No upcoming holidays</p>
        @endforelse
        @break

        @default
        <p class="text-gray-500 dark:text-gray-400 text-center py-4 text-sm">No data available</p>
        @endswitch
    </div>
</div>