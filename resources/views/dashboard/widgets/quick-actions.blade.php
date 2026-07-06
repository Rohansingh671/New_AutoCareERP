{{-- Quick Actions Widget --}}
<div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
    <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4"><i class="fas fa-bolt text-amber-500 mr-2"></i>Quick Actions</h3>
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
        <a href="{{ route('bills.create') }}" class="flex flex-col items-center gap-2 p-3 rounded-xl hover:bg-gray-50 dark:hover:bg-gray-700 transition text-center group">
            <div class="w-10 h-10 bg-green-100 dark:bg-green-900/30 rounded-lg flex items-center justify-center group-hover:scale-110 transition">
                <i class="fas fa-file-invoice text-green-600 dark:text-green-400"></i>
            </div>
            <span class="text-xs font-medium text-gray-600 dark:text-gray-400">New Bill</span>
        </a>
        <a href="{{ route('customers.create') }}" class="flex flex-col items-center gap-2 p-3 rounded-xl hover:bg-gray-50 dark:hover:bg-gray-700 transition text-center group">
            <div class="w-10 h-10 bg-blue-100 dark:bg-blue-900/30 rounded-lg flex items-center justify-center group-hover:scale-110 transition">
                <i class="fas fa-user-plus text-blue-600 dark:text-blue-400"></i>
            </div>
            <span class="text-xs font-medium text-gray-600 dark:text-gray-400">Add Customer</span>
        </a>
        <a href="{{ route('products.create') }}" class="flex flex-col items-center gap-2 p-3 rounded-xl hover:bg-gray-50 dark:hover:bg-gray-700 transition text-center group">
            <div class="w-10 h-10 bg-purple-100 dark:bg-purple-900/30 rounded-lg flex items-center justify-center group-hover:scale-110 transition">
                <i class="fas fa-box text-purple-600 dark:text-purple-400"></i>
            </div>
            <span class="text-xs font-medium text-gray-600 dark:text-gray-400">Add Product</span>
        </a>
        <a href="{{ route('expenses.create') }}" class="flex flex-col items-center gap-2 p-3 rounded-xl hover:bg-gray-50 dark:hover:bg-gray-700 transition text-center group">
            <div class="w-10 h-10 bg-red-100 dark:bg-red-900/30 rounded-lg flex items-center justify-center group-hover:scale-110 transition">
                <i class="fas fa-receipt text-red-600 dark:text-red-400"></i>
            </div>
            <span class="text-xs font-medium text-gray-600 dark:text-gray-400">Add Expense</span>
        </a>
        <a href="{{ route('purchases.create') }}" class="flex flex-col items-center gap-2 p-3 rounded-xl hover:bg-gray-50 dark:hover:bg-gray-700 transition text-center group">
            <div class="w-10 h-10 bg-orange-100 dark:bg-orange-900/30 rounded-lg flex items-center justify-center group-hover:scale-110 transition">
                <i class="fas fa-shopping-cart text-orange-600 dark:text-orange-400"></i>
            </div>
            <span class="text-xs font-medium text-gray-600 dark:text-gray-400">New Purchase</span>
        </a>
        <a href="{{ route('journals.create') }}" class="flex flex-col items-center gap-2 p-3 rounded-xl hover:bg-gray-50 dark:hover:bg-gray-700 transition text-center group">
            <div class="w-10 h-10 bg-indigo-100 dark:bg-indigo-900/30 rounded-lg flex items-center justify-center group-hover:scale-110 transition">
                <i class="fas fa-book text-indigo-600 dark:text-indigo-400"></i>
            </div>
            <span class="text-xs font-medium text-gray-600 dark:text-gray-400">Journal Entry</span>
        </a>
    </div>
</div>
