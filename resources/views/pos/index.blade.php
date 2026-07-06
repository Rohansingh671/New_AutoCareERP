<!DOCTYPE html>
<html lang="en" x-data="posApp()" x-bind:class="{ 'dark': darkMode }">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>POS - {{ $company->name ?? app_brand_name($company ?? null) }}</title>
    @php $brandPrimaryPalette = app_brand_primary_palette($company ?? null); @endphp
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    colors: {
                        primary: @json($brandPrimaryPalette)
                    }
                }
            }
        }
    </script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        [x-cloak] { display: none !important; }
        .cart-scroll::-webkit-scrollbar { width: 4px; }
        .cart-scroll::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 4px; }
        .dark .cart-scroll::-webkit-scrollbar-thumb { background: #475569; }
        .product-grid::-webkit-scrollbar { width: 6px; }
        .product-grid::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 6px; }
        .dark .product-grid::-webkit-scrollbar-thumb { background: #475569; }
        @keyframes slideIn { from { transform: translateX(20px); opacity: 0; } to { transform: translateX(0); opacity: 1; } }
        .cart-item-enter { animation: slideIn 0.2s ease-out; }
    </style>
</head>
<body class="bg-gray-100 dark:bg-gray-900 h-screen overflow-hidden select-none" @keydown.window="handleKeyboard($event)">
    {{-- ═══════════════════ TOP BAR ═══════════════════ --}}
    <header class="h-14 bg-white dark:bg-gray-800 border-b border-gray-200 dark:border-gray-700 flex items-center justify-between px-4 shadow-sm">
        <div class="flex items-center gap-3">
            <div class="w-8 h-8 bg-primary-500 rounded-lg flex items-center justify-center">
                <i class="fas fa-cash-register text-white text-sm"></i>
            </div>
            <h1 class="text-lg font-bold text-gray-800 dark:text-white">{{ $company->name ?? 'POS' }}</h1>
            <span class="text-xs bg-primary-100 dark:bg-primary-900 text-primary-700 dark:text-primary-300 px-2 py-0.5 rounded-full font-medium">POS</span>
        </div>
        <div class="flex items-center gap-4">
            <span class="text-sm text-gray-500 dark:text-gray-400 font-mono" x-text="currentTime"></span>
            <button @click="darkMode = !darkMode" class="p-2 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700 text-gray-500 dark:text-gray-400 transition">
                <i class="fas" :class="darkMode ? 'fa-sun' : 'fa-moon'"></i>
            </button>
            <a href="{{ route('dashboard') }}" class="text-sm text-gray-500 dark:text-gray-400 hover:text-primary-600 dark:hover:text-primary-400 transition flex items-center gap-1">
                <i class="fas fa-arrow-left"></i> Dashboard
            </a>
        </div>
    </header>

    <div class="flex h-[calc(100vh-3.5rem)]">
        {{-- ═══════════════════ LEFT: PRODUCTS (65%) ═══════════════════ --}}
        <div class="w-[65%] flex flex-col border-r border-gray-200 dark:border-gray-700">
            {{-- Search --}}
            <div class="p-3 bg-white dark:bg-gray-800 border-b border-gray-200 dark:border-gray-700">
                <div class="relative">
                    <i class="fas fa-search absolute left-3 top-1/2 -translate-y-1/2 text-gray-400"></i>
                    <input type="text"
                           x-ref="searchInput"
                           x-model="searchQuery"
                           @input.debounce.300ms="searchProducts()"
                           placeholder="Search products by name, SKU, or barcode..."
                           class="w-full pl-10 pr-10 py-2.5 rounded-xl border border-gray-300 dark:border-gray-600 bg-gray-50 dark:bg-gray-700 text-gray-800 dark:text-gray-200 focus:ring-2 focus:ring-primary-500 focus:border-transparent outline-none transition text-sm"
                           autofocus>
                    <button x-show="searchQuery" @click="searchQuery = ''; resetProducts()" class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            </div>

            {{-- Category Tabs --}}
            <div class="px-3 py-2 bg-white dark:bg-gray-800 border-b border-gray-200 dark:border-gray-700">
                <div class="relative mb-2">
                    <i class="fas fa-search absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-xs"></i>
                    <input type="text"
                           x-model.debounce.150ms="categorySearch"
                           placeholder="Search categories..."
                           class="w-full pl-8 pr-3 py-2 rounded-lg border border-gray-200 dark:border-gray-600 bg-gray-50 dark:bg-gray-700 text-gray-800 dark:text-gray-200 focus:ring-2 focus:ring-primary-500 focus:border-transparent outline-none transition text-xs">
                </div>
                <div class="flex gap-2 overflow-x-auto">
                    <button @click="selectCategory(null)"
                            :class="selectedCategory === null ? 'bg-primary-500 text-white' : 'bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-gray-600'"
                            class="px-3 py-1.5 rounded-lg text-xs font-medium whitespace-nowrap transition">
                        All Items
                    </button>
                    <template x-for="cat in filteredRootCategories" :key="cat.id">
                        <button @click="selectRootCategory(cat)"
                                :class="selectedCategory === cat.id ? 'bg-primary-500 text-white' : 'bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-gray-600'"
                                class="px-3 py-1.5 rounded-lg text-xs font-medium whitespace-nowrap transition flex items-center gap-1">
                            <span x-text="cat.name"></span>
                        </button>
                    </template>
                </div>
            </div>

            {{-- Product Grid --}}
            <div class="flex-1 overflow-y-auto p-3 product-grid">
                <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-2.5">
                    <template x-for="product in filteredProducts" :key="product.id">
                        <button @click="addToCart(product)"
                                class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-3 text-left hover:border-primary-400 hover:shadow-md transition-all duration-150 group relative overflow-hidden"
                                :class="product.stock_quantity <= 0 ? 'opacity-50 cursor-not-allowed' : 'cursor-pointer'"
                                :disabled="product.stock_quantity <= 0">
                            {{-- Color accent bar --}}
                            <div class="absolute top-0 left-0 right-0 h-1 bg-primary-500 transform scale-x-0 group-hover:scale-x-100 transition-transform duration-200"></div>
                            {{-- Product Image or Icon --}}
                            <div class="w-full h-16 bg-gray-50 dark:bg-gray-700 rounded-lg flex items-center justify-center mb-2">
                                <template x-if="product.image">
                                    <img :src="'/storage/' + product.image" class="h-full w-full object-cover rounded-lg" :alt="product.name">
                                </template>
                                <template x-if="!product.image">
                                    <i class="fas fa-box text-2xl text-gray-300 dark:text-gray-500"></i>
                                </template>
                            </div>
                            <p class="text-xs font-semibold text-gray-800 dark:text-gray-200 truncate" x-text="product.name"></p>
                            <p class="text-[10px] text-gray-400 dark:text-gray-500 truncate" x-text="product.sku || ''"></p>
                            <p class="text-[10px] text-gray-400 dark:text-gray-500 truncate" x-text="product.category?.name ? 'Lowest: ' + product.category.name : 'Uncategorized'"></p>
                            <div class="flex items-center justify-between mt-1.5">
                                <span class="text-sm font-bold text-primary-600 dark:text-primary-400" x-text="'Rs. ' + parseFloat(product.selling_price).toLocaleString('en-NP', {minimumFractionDigits: 2})"></span>
                                <span class="text-[10px] px-1.5 py-0.5 rounded-full"
                                      :class="product.stock_quantity > 10 ? 'bg-green-100 dark:bg-green-900 text-green-700 dark:text-green-300' : product.stock_quantity > 0 ? 'bg-yellow-100 dark:bg-yellow-900 text-yellow-700 dark:text-yellow-300' : 'bg-red-100 dark:bg-red-900 text-red-700 dark:text-red-300'"
                                      x-text="product.stock_quantity + ' ' + (product.unit || 'pcs')"></span>
                            </div>
                        </button>
                    </template>
                </div>
                {{-- Empty state --}}
                <div x-show="filteredProducts.length === 0" class="flex flex-col items-center justify-center h-64 text-gray-400">
                    <i class="fas fa-search text-4xl mb-3"></i>
                    <p class="text-sm">No products found</p>
                </div>
            </div>
        </div>

        {{-- ═══════════════════ RIGHT: CART (35%) ═══════════════════ --}}
        <div class="w-[35%] flex flex-col bg-white dark:bg-gray-800">
            {{-- Cart Header --}}
            <div class="p-3 border-b border-gray-200 dark:border-gray-700 flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <i class="fas fa-shopping-cart text-primary-500"></i>
                    <h2 class="font-bold text-gray-800 dark:text-white text-sm">Current Sale</h2>
                    <span x-show="cart.length > 0" class="bg-primary-500 text-white text-xs w-5 h-5 rounded-full flex items-center justify-center" x-text="cart.length"></span>
                </div>
                <button @click="clearCart()" x-show="cart.length > 0" class="text-xs text-red-500 hover:text-red-700 transition">
                    <i class="fas fa-trash-alt mr-1"></i> Clear
                </button>
            </div>

            {{-- Cart Items --}}
            <div class="flex-1 overflow-y-auto cart-scroll p-2 space-y-1.5" style="max-height: calc(100vh - 26rem);">
                <template x-if="cart.length === 0">
                    <div class="flex flex-col items-center justify-center h-full text-gray-300 dark:text-gray-600 py-12">
                        <i class="fas fa-shopping-basket text-4xl mb-3"></i>
                        <p class="text-sm">No items in cart</p>
                        <p class="text-xs mt-1">Search or click a product to add</p>
                    </div>
                </template>
                <template x-for="(item, index) in cart" :key="item.product_id">
                    <div class="cart-item-enter bg-gray-50 dark:bg-gray-700 rounded-lg p-2.5 border border-gray-100 dark:border-gray-600">
                        <div class="flex items-start justify-between gap-2">
                            <div class="flex-1 min-w-0">
                                <p class="text-xs font-semibold text-gray-800 dark:text-gray-200 truncate" x-text="item.product_name"></p>
                                <p class="text-[10px] text-gray-400 mt-0.5">Rs. <span x-text="parseFloat(item.unit_price).toFixed(2)"></span> each</p>
                                <p class="text-[10px] text-gray-400 mt-0.5 truncate" x-show="item.category_name">Lowest category: <span x-text="item.category_name"></span></p>
                            </div>
                            <button @click="removeFromCart(index)" class="text-gray-400 hover:text-red-500 transition p-0.5">
                                <i class="fas fa-times text-xs"></i>
                            </button>
                        </div>
                        <div class="flex items-center justify-between mt-2">
                            <div class="flex items-center bg-white dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-600">
                                <button @click="decrementQty(index)" class="px-2 py-1 text-gray-500 hover:text-primary-600 transition text-xs">
                                    <i class="fas fa-minus"></i>
                                </button>
                                <input type="number" x-model.number="item.quantity" @change="updateItemTotal(index)" min="1" :max="item.max_stock"
                                       class="w-10 text-center text-xs font-semibold border-x border-gray-200 dark:border-gray-600 bg-transparent text-gray-800 dark:text-gray-200 py-1 outline-none [appearance:textfield] [&::-webkit-outer-spin-button]:appearance-none [&::-webkit-inner-spin-button]:appearance-none">
                                <button @click="incrementQty(index)" class="px-2 py-1 text-gray-500 hover:text-primary-600 transition text-xs">
                                    <i class="fas fa-plus"></i>
                                </button>
                            </div>
                            <span class="font-bold text-sm text-gray-800 dark:text-gray-200" x-text="'Rs. ' + parseFloat(item.total).toFixed(2)"></span>
                        </div>
                    </div>
                </template>
            </div>

            {{-- Customer Info --}}
            <div class="border-t border-gray-200 dark:border-gray-700 p-2.5 space-y-1.5">
                <div class="grid grid-cols-2 gap-1.5">
                    <input type="text" x-model="customerName" placeholder="Customer Name"
                           class="text-xs px-2.5 py-1.5 rounded-lg border border-gray-300 dark:border-gray-600 bg-gray-50 dark:bg-gray-700 text-gray-800 dark:text-gray-200 outline-none focus:ring-1 focus:ring-primary-500">
                    <input type="text" x-model="customerPhone" placeholder="Phone"
                           class="text-xs px-2.5 py-1.5 rounded-lg border border-gray-300 dark:border-gray-600 bg-gray-50 dark:bg-gray-700 text-gray-800 dark:text-gray-200 outline-none focus:ring-1 focus:ring-primary-500">
                </div>
            </div>

            {{-- Totals --}}
            <div class="border-t border-gray-200 dark:border-gray-700 p-3 space-y-1.5 text-sm">
                <div class="flex justify-between text-gray-500 dark:text-gray-400 text-xs">
                    <span>Subtotal</span>
                    <span x-text="'Rs. ' + subtotal.toFixed(2)"></span>
                </div>
                <div class="flex justify-between text-gray-500 dark:text-gray-400 text-xs">
                    <span>Tax (VAT)</span>
                    <span x-text="'Rs. ' + taxAmount.toFixed(2)"></span>
                </div>
                <div class="flex justify-between items-center text-xs">
                    <span class="text-gray-500 dark:text-gray-400">Discount</span>
                    <div class="flex items-center gap-1">
                        <span class="text-gray-400">Rs.</span>
                        <input type="number" x-model.number="discountAmount" min="0" step="0.01"
                               class="w-20 text-right text-xs px-2 py-1 rounded border border-gray-300 dark:border-gray-600 bg-gray-50 dark:bg-gray-700 text-gray-800 dark:text-gray-200 outline-none focus:ring-1 focus:ring-primary-500 [appearance:textfield] [&::-webkit-outer-spin-button]:appearance-none [&::-webkit-inner-spin-button]:appearance-none">
                    </div>
                </div>
                <div class="border-t border-dashed border-gray-300 dark:border-gray-600 pt-2 flex justify-between text-base font-bold text-gray-800 dark:text-white">
                    <span>TOTAL</span>
                    <span class="text-primary-600 dark:text-primary-400" x-text="'Rs. ' + grandTotal.toFixed(2)"></span>
                </div>
            </div>

            {{-- Payment Method --}}
            <div class="border-t border-gray-200 dark:border-gray-700 p-2.5">
                <div class="flex gap-1.5">
                    <button @click="paymentMethod = 'cash'"
                            :class="paymentMethod === 'cash' ? 'bg-primary-500 text-white border-primary-500' : 'bg-gray-50 dark:bg-gray-700 text-gray-600 dark:text-gray-300 border-gray-200 dark:border-gray-600 hover:bg-gray-100 dark:hover:bg-gray-600'"
                            class="flex-1 py-2 rounded-lg text-xs font-medium border transition flex items-center justify-center gap-1.5">
                        <i class="fas fa-money-bill-wave"></i> Cash
                    </button>
                    <button @click="paymentMethod = 'card'"
                            :class="paymentMethod === 'card' ? 'bg-primary-500 text-white border-primary-500' : 'bg-gray-50 dark:bg-gray-700 text-gray-600 dark:text-gray-300 border-gray-200 dark:border-gray-600 hover:bg-gray-100 dark:hover:bg-gray-600'"
                            class="flex-1 py-2 rounded-lg text-xs font-medium border transition flex items-center justify-center gap-1.5">
                        <i class="fas fa-credit-card"></i> Card
                    </button>
                    <button @click="paymentMethod = 'mobile'"
                            :class="paymentMethod === 'mobile' ? 'bg-primary-500 text-white border-primary-500' : 'bg-gray-50 dark:bg-gray-700 text-gray-600 dark:text-gray-300 border-gray-200 dark:border-gray-600 hover:bg-gray-100 dark:hover:bg-gray-600'"
                            class="flex-1 py-2 rounded-lg text-xs font-medium border transition flex items-center justify-center gap-1.5">
                        <i class="fas fa-mobile-alt"></i> Mobile
                    </button>
                </div>
                {{-- Cash Tendered --}}
                <div x-show="paymentMethod === 'cash'" x-transition class="mt-2 space-y-1.5">
                    <div class="flex items-center gap-2">
                        <label class="text-xs text-gray-500 dark:text-gray-400 whitespace-nowrap">Tendered:</label>
                        <input type="number" x-model.number="cashTendered" min="0" step="0.01"
                               class="flex-1 text-sm px-2.5 py-1.5 rounded-lg border border-gray-300 dark:border-gray-600 bg-gray-50 dark:bg-gray-700 text-gray-800 dark:text-gray-200 outline-none focus:ring-1 focus:ring-primary-500 text-right font-semibold [appearance:textfield] [&::-webkit-outer-spin-button]:appearance-none [&::-webkit-inner-spin-button]:appearance-none">
                    </div>
                    <div x-show="cashTendered > 0 && cashTendered >= grandTotal" class="flex justify-between text-xs">
                        <span class="text-green-600 dark:text-green-400 font-medium">Change:</span>
                        <span class="text-green-600 dark:text-green-400 font-bold" x-text="'Rs. ' + changeAmount.toFixed(2)"></span>
                    </div>
                    <div x-show="cashTendered > 0 && cashTendered < grandTotal" class="text-xs text-red-500 font-medium">
                        <i class="fas fa-exclamation-triangle mr-1"></i> Insufficient amount
                    </div>
                </div>
            </div>

            {{-- Complete Sale Button --}}
            <div class="p-3 border-t border-gray-200 dark:border-gray-700">
                <button @click="completeSale()"
                        :disabled="cart.length === 0 || processing || (paymentMethod === 'cash' && cashTendered < grandTotal && cashTendered > 0)"
                        class="w-full py-3 rounded-xl font-bold text-sm transition-all duration-200 flex items-center justify-center gap-2"
                        :class="cart.length === 0 || processing ? 'bg-gray-300 dark:bg-gray-600 text-gray-500 dark:text-gray-400 cursor-not-allowed' : 'bg-primary-500 hover:bg-primary-600 text-white shadow-lg shadow-primary-500/30 hover:shadow-primary-500/50 active:scale-[0.98]'">
                    <template x-if="!processing">
                        <span><i class="fas fa-check-circle mr-1"></i> Complete Sale <kbd class="ml-2 px-1.5 py-0.5 bg-primary-600 rounded text-[10px]">F2</kbd></span>
                    </template>
                    <template x-if="processing">
                        <span><i class="fas fa-spinner fa-spin mr-1"></i> Processing...</span>
                    </template>
                </button>
            </div>
        </div>
    </div>

    {{-- ═══════════════════ SUCCESS MODAL ═══════════════════ --}}
    <div x-show="showSuccessModal" x-cloak x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
         class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-sm">
        <div x-transition:enter="transition ease-out duration-200" x-transition:enter-start="scale-90 opacity-0" x-transition:enter-end="scale-100 opacity-100"
             class="bg-white dark:bg-gray-800 rounded-2xl shadow-2xl max-w-sm w-full mx-4 overflow-hidden">
            <div class="bg-green-500 p-6 text-center">
                <div class="w-16 h-16 bg-white/20 rounded-full flex items-center justify-center mx-auto mb-3">
                    <i class="fas fa-check text-white text-3xl"></i>
                </div>
                <h3 class="text-xl font-bold text-white">Sale Complete!</h3>
                <p class="text-green-100 text-sm mt-1" x-text="'Bill: ' + (completedBill?.bill_number || '')"></p>
            </div>
            <div class="p-5 space-y-3 text-center">
                <div class="text-2xl font-bold text-gray-800 dark:text-white" x-text="'Rs. ' + (completedBill?.total_amount ? parseFloat(completedBill.total_amount).toFixed(2) : '0.00')"></div>
                <div x-show="paymentMethod === 'cash' && changeAmount > 0" class="text-sm text-green-600 dark:text-green-400 font-medium">
                    Change: Rs. <span x-text="changeAmount.toFixed(2)"></span>
                </div>
                <div class="flex gap-2 mt-4">
                    <button @click="printReceipt()" class="flex-1 py-2.5 rounded-lg bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-gray-600 text-sm font-medium transition flex items-center justify-center gap-1.5">
                        <i class="fas fa-print"></i> Print Receipt
                    </button>
                    <button @click="newSale()" class="flex-1 py-2.5 rounded-lg bg-primary-500 hover:bg-primary-600 text-white text-sm font-medium transition flex items-center justify-center gap-1.5">
                        <i class="fas fa-plus"></i> New Sale
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script>
        function posApp() {
            return {
                // State
                darkMode: localStorage.getItem('pos_dark_mode') === 'true',
                currentTime: '',
                searchQuery: '',
                categorySearch: '',
                selectedCategory: null,
                cart: [],
                customerName: '',
                customerPhone: '',
                discountAmount: 0,
                paymentMethod: 'cash',
                cashTendered: 0,
                processing: false,
                showSuccessModal: false,
                completedBill: null,

                // Category navigation
                allCategories: [],
                categoryBreadcrumb: [],
                visibleCategories: [],

                // Products data
                allProducts: @json($products),
                filteredProducts: @json($products),

                // Computed
                get subtotal() {
                    return this.cart.reduce((sum, item) => sum + (parseFloat(item.unit_price) * item.quantity), 0);
                },
                get taxAmount() {
                    return this.cart.reduce((sum, item) => {
                        const itemSubtotal = parseFloat(item.unit_price) * item.quantity;
                        return sum + (itemSubtotal * parseFloat(item.tax_rate) / 100);
                    }, 0);
                },
                get grandTotal() {
                    return Math.max(0, this.subtotal + this.taxAmount - (this.discountAmount || 0));
                },
                get changeAmount() {
                    return Math.max(0, (this.cashTendered || 0) - this.grandTotal);
                },
                get filteredRootCategories() {
                    const query = (this.categorySearch || '').trim().toLowerCase();
                    if (!query) return this.allCategories;

                    return this.allCategories.filter((category) => category.name.toLowerCase().includes(query));
                },

                // Normalize category tree: rename active_children_recursive → children
                normalizeCategories(cats) {
                    return (cats || []).map(cat => ({
                        ...cat,
                        children: this.normalizeCategories(cat.active_children_recursive || cat.children || [])
                    }));
                },

                // Init
                init() {
                    this.allCategories = this.normalizeCategories(@json($categories));
                    this.visibleCategories = this.allCategories;
                    this.updateClock();
                    setInterval(() => this.updateClock(), 1000);
                    this.$watch('darkMode', (val) => localStorage.setItem('pos_dark_mode', val));
                    this.$nextTick(() => { if (this.$refs.searchInput) this.$refs.searchInput.focus(); });
                },

                updateClock() {
                    const now = new Date();
                    this.currentTime = now.toLocaleDateString('en-US', { weekday: 'short', year: 'numeric', month: 'short', day: 'numeric' })
                                     + ' ' + now.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
                },

                // Product search
                async searchProducts() {
                    if (!this.searchQuery.trim()) {
                        this.resetProducts();
                        return;
                    }
                    try {
                        const params = new URLSearchParams({ search: this.searchQuery });
                        if (this.selectedCategory) {
                            params.set('category_id', this.selectedCategory);
                        }
                        const response = await fetch(`/pos/search?${params.toString()}`, {
                            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                        });
                        this.filteredProducts = await response.json();
                    } catch (e) {
                        console.error('Search failed:', e);
                    }
                },

                resetProducts() {
                    if (this.selectedCategory) {
                        const ids = this.getCategoryAndDescendantIds(this.selectedCategory);
                        this.filteredProducts = this.allProducts.filter(p => ids.includes(p.category_id));
                    } else {
                        this.filteredProducts = [...this.allProducts];
                    }
                },

                // Get all descendant category IDs (recursive)
                getCategoryAndDescendantIds(categoryId) {
                    let ids = [categoryId];
                    const findChildren = (cats) => {
                        for (const cat of cats) {
                            if (cat.id === categoryId) {
                                this.collectChildIds(cat, ids);
                                return true;
                            }
                            if (cat.children && findChildren(cat.children)) return true;
                        }
                        return false;
                    };
                    findChildren(this.allCategories);
                    return ids;
                },

                collectChildIds(cat, ids) {
                    if (cat.children) {
                        for (const child of cat.children) {
                            ids.push(child.id);
                            this.collectChildIds(child, ids);
                        }
                    }
                },

                selectRootCategory(cat) {
                    this.categoryBreadcrumb = [];
                    this.visibleCategories = this.allCategories;
                    this.selectedCategory = cat.id;
                    this.searchQuery = '';
                    this.resetProducts();
                },

                selectCategory(catId) {
                    this.selectedCategory = catId;
                    this.categoryBreadcrumb = [];
                    this.visibleCategories = this.allCategories;
                    this.searchQuery = '';
                    this.resetProducts();
                },

                filterByCategory() {
                    this.searchQuery = '';
                    this.resetProducts();
                },

                // Cart management
                addToCart(product) {
                    if (product.stock_quantity <= 0) return;

                    const existing = this.cart.find(item => item.product_id === product.id);
                    if (existing) {
                        if (existing.quantity < product.stock_quantity) {
                            existing.quantity++;
                            this.updateItemTotal(this.cart.indexOf(existing));
                        }
                        return;
                    }

                    this.cart.push({
                        product_id: product.id,
                        product_name: product.name,
                        quantity: 1,
                        unit_price: parseFloat(product.selling_price),
                        tax_rate: parseFloat(product.tax_rate || 0),
                        total: parseFloat(product.selling_price),
                        max_stock: product.stock_quantity,
                        category_name: product.category?.name || '',
                    });
                },

                removeFromCart(index) {
                    this.cart.splice(index, 1);
                },

                incrementQty(index) {
                    if (this.cart[index].quantity < this.cart[index].max_stock) {
                        this.cart[index].quantity++;
                        this.updateItemTotal(index);
                    }
                },

                decrementQty(index) {
                    if (this.cart[index].quantity > 1) {
                        this.cart[index].quantity--;
                        this.updateItemTotal(index);
                    }
                },

                updateItemTotal(index) {
                    const item = this.cart[index];
                    if (item.quantity < 1) item.quantity = 1;
                    if (item.quantity > item.max_stock) item.quantity = item.max_stock;
                    item.total = item.unit_price * item.quantity;
                },

                clearCart() {
                    if (confirm('Clear all items from cart?')) {
                        this.cart = [];
                        this.discountAmount = 0;
                        this.cashTendered = 0;
                        this.customerName = '';
                        this.customerPhone = '';
                    }
                },

                // Complete sale
                async completeSale() {
                    if (this.cart.length === 0 || this.processing) return;
                    if (this.paymentMethod === 'cash' && this.cashTendered > 0 && this.cashTendered < this.grandTotal) return;

                    this.processing = true;
                    const paidAmount = this.paymentMethod === 'cash'
                        ? (this.cashTendered > 0 ? Math.min(this.cashTendered, this.grandTotal) : this.grandTotal)
                        : this.grandTotal;

                    const payload = {
                        customer_name: this.customerName || null,
                        customer_phone: this.customerPhone || null,
                        items: this.cart.map(item => ({
                            product_id: item.product_id,
                            product_name: item.product_name,
                            quantity: item.quantity,
                            unit_price: item.unit_price,
                            tax_rate: item.tax_rate,
                            total: item.total,
                        })),
                        subtotal: this.subtotal,
                        tax_amount: this.taxAmount,
                        discount_amount: this.discountAmount || 0,
                        total_amount: this.grandTotal,
                        paid_amount: paidAmount,
                        payment_method: this.paymentMethod,
                    };

                    try {
                        const response = await fetch('/pos', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                                'X-Requested-With': 'XMLHttpRequest',
                            },
                            body: JSON.stringify(payload),
                        });

                        const data = await response.json();
                        if (data.success) {
                            this.completedBill = data.bill;
                            this.showSuccessModal = true;

                            // Update product stock locally
                            this.cart.forEach(cartItem => {
                                const product = this.allProducts.find(p => p.id === cartItem.product_id);
                                if (product) product.stock_quantity -= cartItem.quantity;
                            });
                        } else {
                            alert(data.message || 'Sale failed. Please try again.');
                        }
                    } catch (e) {
                        console.error('Sale failed:', e);
                        alert('Network error. Please check your connection and try again.');
                    } finally {
                        this.processing = false;
                    }
                },

                // Receipt
                printReceipt() {
                    if (this.completedBill) {
                        window.open('/pos/' + this.completedBill.id + '/receipt', '_blank', 'width=350,height=600');
                    }
                },

                // New Sale
                newSale() {
                    this.showSuccessModal = false;
                    this.completedBill = null;
                    this.cart = [];
                    this.customerName = '';
                    this.customerPhone = '';
                    this.discountAmount = 0;
                    this.cashTendered = 0;
                    this.paymentMethod = 'cash';
                    this.resetProducts();
                    this.$nextTick(() => { if (this.$refs.searchInput) this.$refs.searchInput.focus(); });
                },

                // Keyboard shortcuts
                handleKeyboard(e) {
                    if (e.key === 'F2') {
                        e.preventDefault();
                        this.completeSale();
                    }
                    if (e.key === 'Escape') {
                        if (this.showSuccessModal) {
                            this.newSale();
                        } else if (this.cart.length > 0) {
                            this.clearCart();
                        }
                    }
                    // Auto-focus search when typing a printable character and not already in input
                    if (e.key.length === 1 && !e.ctrlKey && !e.altKey && !e.metaKey) {
                        const tag = document.activeElement?.tagName?.toLowerCase();
                        if (tag !== 'input' && tag !== 'textarea') {
                            this.$refs.searchInput?.focus();
                        }
                    }
                },
            };
        }
    </script>
</body>
</html>