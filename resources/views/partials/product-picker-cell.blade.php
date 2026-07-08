{{--
    Root category -> product picker cell.

    Render INSIDE a <template x-for="(item, index) in items"> row (relies on `item` and `index`).
    Requires the form's x-data to spread window.productPicker(...). See product-picker-scripts.blade.php.

    Optional: pass $pickerProductRequired = true to make the product select required.
    Optional: pass $pickerEmitProductName = false if the form already renders its own
              items[i][product_name] field (avoids a duplicate hidden input).
--}}
@php($pickerProductRequired = $pickerProductRequired ?? false)
@php($pickerEmitProductName = $pickerEmitProductName ?? true)
<div class="min-w-0 space-y-1.5">
    <div class="flex min-w-0 flex-wrap items-start gap-2">
        <div class="min-w-[12rem] max-w-full flex-1 basis-[12rem] relative"
            x-data="{ 
                 isOpen: false,
                 dropdownStyle: {},
                 updatePosition() {
                     const rect = this.$refs.categoryInput.getBoundingClientRect();
                     this.dropdownStyle = {
                         position: 'fixed',
                         top: rect.bottom + 'px',
                         left: rect.left + 'px',
                         width: rect.width + 'px',
                         zIndex: 9999
                     };
                 }
             }"
            @click.outside="if (!event.target.closest('.picker-dropdown')) isOpen = false"
            @scroll.window.capture.passive="if (isOpen) updatePosition()"
            @resize.window="if (isOpen) updatePosition()">
            <div class="relative">
                <input type="text"
                    x-ref="categoryInput"
                    x-model="item.category_query"
                    @focus="isOpen = true; updatePosition();"
                    @input="isOpen = true; updatePosition(); if (!item.category_query) { onRootCategoryPick(item, ''); }"
                    placeholder="Search/Select Category"
                    class="w-full px-3 py-2 pr-8 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white text-sm focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                <div class="absolute inset-y-0 right-0 flex items-center pr-2.5 pointer-events-none text-gray-400">
                    <i class="fas fa-chevron-down text-xs"></i>
                </div>
            </div>

            <!-- Dropdown list -->
            <template x-teleport="body">
                <div x-show="isOpen"
                    :style="dropdownStyle"
                    x-transition:enter="transition ease-out duration-100"
                    x-transition:enter-start="opacity-0 transform scale-95"
                    x-transition:enter-end="opacity-100 transform scale-100"
                    x-transition:leave="transition ease-in duration-75"
                    x-transition:leave-start="opacity-100 transform scale-100"
                    x-transition:leave-end="opacity-0 transform scale-95"
                    class="picker-dropdown bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-lg shadow-lg max-h-60 overflow-y-auto"
                    style="display: none;">
                    <button type="button"
                        @click="onRootCategoryPick(item, ''); isOpen = false"
                        class="w-full text-left px-3 py-2 text-sm text-gray-500 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-gray-700 border-b border-gray-100 dark:border-gray-700">
                        All Categories (Clear filter)
                    </button>
                    <template x-for="c in pickerRootCategories(item)" :key="c.id">
                        <button type="button"
                            @click="onRootCategoryPick(item, c.id); isOpen = false"
                            class="w-full text-left px-3 py-2 text-sm hover:bg-primary-50 dark:hover:bg-gray-700 border-b border-gray-100 dark:border-gray-700 last:border-0 text-gray-800 dark:text-white"
                            x-text="c.name">
                        </button>
                    </template>
                    <div x-show="pickerRootCategories(item).length === 0" class="px-3 py-2 text-sm text-gray-500 dark:text-gray-400 italic">
                        No matching categories found
                    </div>
                </div>
            </template>
        </div>

        <div class="min-w-[14rem] max-w-full flex-[2_1_14rem] relative"
            x-data="{ 
                 isOpen: false,
                 dropdownStyle: {},
                 updatePosition() {
                     const rect = this.$refs.productInput.getBoundingClientRect();
                     this.dropdownStyle = {
                         position: 'fixed',
                         top: rect.bottom + 'px',
                         left: rect.left + 'px',
                         width: rect.width + 'px',
                         zIndex: 9999
                     };
                 }
             }"
            @click.outside="if (!event.target.closest('.picker-dropdown')) isOpen = false"
            @scroll.window.capture.passive="if (isOpen) updatePosition()"
            @resize.window="if (isOpen) updatePosition()">
            <div class="relative">
                <input type="text"
                    x-ref="productInput"
                    x-model="item.product_query"
                    @focus="isOpen = true; updatePosition();"
                    @input="isOpen = true; updatePosition(); if (!item.product_query) { pkClearProduct(item); }"
                    placeholder="Search/Select Product"
                    class="w-full px-3 py-2 pr-8 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white text-sm focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                <div class="absolute inset-y-0 right-0 flex items-center pr-2.5 pointer-events-none text-gray-400">
                    <i class="fas fa-chevron-down text-xs"></i>
                </div>
            </div>

            <!-- Dropdown list -->
            <template x-teleport="body">
                <div x-show="isOpen"
                    :style="dropdownStyle"
                    x-transition:enter="transition ease-out duration-100"
                    x-transition:enter-start="opacity-0 transform scale-95"
                    x-transition:enter-end="opacity-100 transform scale-100"
                    x-transition:leave="transition ease-in duration-75"
                    x-transition:leave-start="opacity-100 transform scale-100"
                    x-transition:leave-end="opacity-0 transform scale-95"
                    class="picker-dropdown bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-lg shadow-lg max-h-60 overflow-y-auto"
                    style="display: none;">
                    <button type="button"
                        @click="pkClearProduct(item); isOpen = false"
                        class="w-full text-left px-3 py-2 text-sm text-gray-500 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-gray-700 border-b border-gray-100 dark:border-gray-700">
                        Select Product (Clear)
                    </button>
                    <template x-for="p in pickerProducts(item)" :key="p.id"> 
                        <button type="button"
                            @click="if(pkCanSelectProduct(p)) { item.product_id = p.id; onProductPick(item, index, p); isOpen = false }"
                            :class="!pkCanSelectProduct(p) ? 'opacity-50 cursor-not-allowed bg-gray-100 dark:bg-gray-700/40' : 'hover:bg-primary-50 dark:hover:bg-gray-700'"
                            :disabled="!pkCanSelectProduct(p)"
                            class="w-full text-left px-3 py-2 text-sm border-b border-gray-100 dark:border-gray-700 last:border-0 text-gray-800 dark:text-white"
                            x-text="pkProductOptionLabel(p) + (!pkCanSelectProduct(p) ? ' (Out of Stock)' : '')">
                        </button>
                    </template>
                    <div x-show="pickerProducts(item).length === 0" class="px-3 py-2 text-sm text-gray-500 dark:text-gray-400 italic">
                        No matching products found
                    </div>
                </div>
            </template>
            <input type="hidden" :name="'items['+index+'][product_id]'" x-model="item.product_id" @if($pickerProductRequired) required @endif>
        </div>
    </div>

    <div class="text-[11px] text-gray-500 dark:text-gray-400" x-show="item.product_id">
        Lowest category: <span class="font-medium" x-text="pickerProductCategoryLabel(item)"></span>
    </div>

    <input type="hidden" :name="'items['+index+'][category_id]'" x-model="item.category_id">
    <input type="hidden" :name="'items['+index+'][category_name]'" x-model="item.category_name">
    <input type="hidden" :name="'items['+index+'][description]'" x-model="item.description">
    <input type="hidden" :name="'items['+index+'][hs_code]'" x-model="item.hs_code">
    @if($pickerEmitProductName)
    <input type="hidden" :name="'items['+index+'][product_name]'" x-model="item.product_name">
    @endif
</div>