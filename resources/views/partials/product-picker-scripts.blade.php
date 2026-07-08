{{--
    Shared root category -> product picker logic.

    Spread into a form's Alpine x-data:
        x-data="myForm()" where myForm() returns
            { ...window.productPicker(@json($pickerCategories), @json($pickerProducts)), ...form state }

    Per item the picker manages:
        item.root_category_id (selected top-level category for filtering)
        item.category_id (selected product's lowest/leaf category, submitted for compatibility)
        item.category_name, item.product_id, item.product_name

    Forms may define hooks that the picker calls:
        onPickerProductSelected(item, index, product) - apply price / vat / warranty, recalc totals
        onPickerProductCleared(item) - reset those fields
    Call initPickerItem(item) for each prefilled row in the form's init().
--}}
@once
<script>
    window.productPicker = function(categories, products) {
        const normalize = (cats) => (cats || []).map((c) => ({
            id: String(c.id),
            name: c.name,
            children: normalize(c.active_children_recursive || c.children || []),
        }));
        const tree = normalize(categories);

        const byId = {};
        const parentOf = {};
        const rootOf = {};
        (function walk(nodes, parentId, rootId) {
            nodes.forEach((n) => {
                const currentRoot = rootId || n.id;
                byId[n.id] = n;
                parentOf[n.id] = parentId;
                rootOf[n.id] = currentRoot;
                walk(n.children, n.id, currentRoot);
            });
        })(tree, '', '');

        const productList = (products || []).map((p) => {
            const categoryId = p.category_id ? String(p.category_id) : '';
            const rootCategoryId = p.root_category_id ?
                String(p.root_category_id) :
                (categoryId && rootOf[categoryId] ? rootOf[categoryId] : categoryId);

            return {
                ...p,
                id: String(p.id),
                category_id: categoryId,
                root_category_id: rootCategoryId || '',
                category_name: p.category_name || '',
                root_category_name: p.root_category_name || (rootCategoryId && byId[rootCategoryId] ? byId[rootCategoryId].name : ''),
                category_path: Array.isArray(p.category_path) ? p.category_path.map(String) : [],
                category_path_label: p.category_path_label || p.category_name || '',
                description: p.description || '',
                selling_price: parseFloat(p.selling_price) || 0,
                stock_quantity: parseFloat(p.stock_quantity) || 0,
                vat_type: p.vat_type || '',
                hs_code: p.hs_code || '',
                chassis_number: p.chassis_number || '',
            };
        });

        const productLookup = {};
        productList.forEach((p) => {
            productLookup[p.id] = p;
        });

        const textIncludes = (value, needle) => {
            if (!value || !needle) return false;
            const valueStr = String(value).toLowerCase();
            const needleStr = String(needle).toLowerCase();
            return valueStr.includes(needleStr);
        };
        const itemQuery = (item, key) => String((item && item[key]) || '').trim().toLowerCase();

        return {
            pickerRootCategories(item) {
                const query = itemQuery(item, 'category_query');
                const rootName = item.root_category_id && byId[item.root_category_id] ?
                    byId[item.root_category_id].name.toLowerCase() :
                    '';

                if (!query || query === rootName) return tree;

                return tree.filter((category) => textIncludes(category.name, query));
            },

            pickerProducts(item) {
                const rootId = item && item.root_category_id ? String(item.root_category_id) : '';
                const query = itemQuery(item, 'product_query');

                return productList.filter((product) => {
                    if (rootId && product.root_category_id !== rootId) {
                        return false;
                    }

                    if (!query) {
                        return true;
                    }

                    return textIncludes(product.name, query) ||
                        textIncludes(product.sku, query) ||
                        textIncludes(product.category_name, query) ||
                        textIncludes(product.category_path_label, query) ||
                        textIncludes(product.chassis_number, query);
                });
            },

            pkProduct(id) {
                return id ? (productLookup[String(id)] || null) : null;
            },

            pkFmtStock(value) {
                const qty = parseFloat(value);
                if (!Number.isFinite(qty)) return '0';
                return qty % 1 === 0 ? String(qty) : qty.toFixed(2);
            },

            /**
             * Determine if a product can be selected
             * - If product has chassis number AND stock = 0 → NOT SELECTABLE
             * - If product does NOT have chassis number → SELECTABLE (even if stock = 0)
             * - If product has chassis number AND stock > 0 → SELECTABLE
             */
            pkCanSelectProduct(product) {
                if (!product) return false;
                
                // If product has a chassis number
                if (product.chassis_number) {
                    // Can select only if stock is greater than 0
                    return product.stock_quantity > 0;
                }
                
                // Product does NOT have a chassis number - always selectable
                return true;
            },

            pkProductOptionLabel(product) {
                // Build product name with chassis number if available
                let productDisplay = product.name;

                // Add chassis number if it exists
                if (product.chassis_number) {
                    productDisplay += ` - [Ch: ${product.chassis_number}]`;
                }

                // Add HS code
                const hs = product.hs_code ? ` [HS: ${product.hs_code}]` : '';

                const stockInfo = product.stock_quantity ? ` [Stock: ${this.pkFmtStock(product.stock_quantity)}]` : '';

                return `${productDisplay}${hs}${stockInfo}`;
            },

            pickerProductCategoryLabel(item) {
                const product = item && item.product_id ? productLookup[String(item.product_id)] : null;
                return product ? (product.category_name || product.category_path_label || 'Uncategorized') : '';
            },

            onRootCategoryPick(item, value) {
                const rootId = value ? String(value) : '';
                item.root_category_id = rootId;
                item.category_path = rootId ? [rootId] : [];
                item.category_query = (rootId && byId[rootId]) ? byId[rootId].name : '';

                if (item.product_id) {
                    const product = productLookup[String(item.product_id)];
                    if (rootId && product && product.root_category_id !== rootId) {
                        this.pkClearProduct(item);
                    }
                }

                if (!item.product_id) {
                    item.category_id = '';
                    item.category_name = '';
                    item.description = '';
                }
            },

            onProductPick(item, index, selectedProduct) {
                const product = selectedProduct || (item.product_id ? productLookup[String(item.product_id)] : null);

                if (!product) {
                    this.pkClearProduct(item);
                    return;
                }

                item.product_id = product.id;
                item.product_name = product.name;
                item.product_query = product.name;
                item.unit_price = product.selling_price || 0;
                item.hs_code = product.hs_code || '';
                item.description = product.description || '';
                item.vat_type = product.vat_type || '';
                item.stock_quantity = product.stock_quantity || 0;
                item.tax_rate = product.tax_rate || 13;

                // Set category info from product
                if (product.category_name) {
                    item.category_name = product.category_name;
                }

                if (product.category_id) {
                    item.category_id = product.category_id;
                }

                if (product.root_category_id) {
                    item.root_category_id = product.root_category_id;
                }

                // Build category path
                if (product.category_path && product.category_path.length) {
                    item.category_path = product.category_path.slice();
                } else if (product.root_category_id) {
                    item.category_path = [product.root_category_id];
                    if (product.category_id && product.category_id !== product.root_category_id) {
                        item.category_path.push(product.category_id);
                    }
                }

                // Set category query display
                item.category_query = (item.root_category_id && byId[item.root_category_id]) ?
                    byId[item.root_category_id].name :
                    '';

                // Calculate total if quantity exists
                if (item.quantity && item.unit_price) {
                    item.total = item.quantity * item.unit_price;
                }

                // Call the form's hook if it exists
                if (this.onPickerProductSelected) {
                    this.onPickerProductSelected(item, index, product);
                }
            },

            pkClearProduct(item) {
                item.product_id = '';
                item.product_name = '';
                item.product_query = '';
                item.category_id = '';
                item.category_name = '';
                item.hs_code = '';
                item.description = '';
                item.unit_price = 0;
                item.vat_type = '';
                item.stock_quantity = 0;
                item.total = (item.quantity || 0) * 0;

                if (this.onPickerProductCleared) {
                    this.onPickerProductCleared(item);
                }
            },

            pkSetPathToCategory(item, catId) {
                const product = productList.find((candidate) => candidate.category_id === String(catId));
                if (product) {
                    item.root_category_id = product.root_category_id || '';
                    item.category_path = product.category_path ? product.category_path.slice() : [];
                    item.category_id = product.category_id || '';
                    item.category_name = product.category_name || '';
                    item.hs_code = product.hs_code || '';
                    item.description = product.description || '';
                    item.category_query = (item.root_category_id && byId[item.root_category_id]) ? byId[item.root_category_id].name : '';
                    return;
                }

                const path = [];
                let current = catId ? String(catId) : '';
                while (current && byId[current]) {
                    path.unshift(current);
                    current = parentOf[current] || '';
                }
                item.category_path = path;
                item.root_category_id = path.length ? path[0] : '';
                item.category_id = catId ? String(catId) : '';
                item.category_name = byId[item.category_id] ? byId[item.category_id].name : (item.category_name || '');
                item.hs_code = (productLookup[String(item.product_id)] || {}).hs_code || '';
                item.description = (productLookup[String(item.product_id)] || {}).description || '';
                item.category_query = (item.root_category_id && byId[item.root_category_id]) ? byId[item.root_category_id].name : '';
            },

            initPickerItem(item) {
                if (!Array.isArray(item.category_path)) item.category_path = [];
                if (typeof item.category_query === 'undefined') item.category_query = '';
                if (typeof item.product_query === 'undefined') item.product_query = '';
                if (typeof item.root_category_id === 'undefined') item.root_category_id = '';
                if (typeof item.hs_code === 'undefined') item.hs_code = '';
                if (typeof item.description === 'undefined') item.description = '';

                // Ensure numeric fields are properly typed
                if (typeof item.quantity === 'undefined') item.quantity = 1;
                if (typeof item.unit_price === 'undefined') item.unit_price = 0;
                if (typeof item.total === 'undefined') item.total = 0;

                const product = item.product_id ? productLookup[String(item.product_id)] : null;
                const categoryId = item.category_id || (product ? product.category_id : '');

                if (product) {
                    item.product_name = item.product_name || product.name;
                    item.product_query = item.product_name;
                    item.root_category_id = product.root_category_id || '';
                    item.category_id = product.category_id || '';
                    item.category_name = product.category_name || '';
                    item.hs_code = product.hs_code || '';
                    item.description = product.description || '';
                    item.unit_price = item.unit_price || product.selling_price || 0;
                    item.stock_quantity = product.stock_quantity || 0;
                    item.vat_type = product.vat_type || '';
                    item.category_path = product.category_path && product.category_path.length ?
                        product.category_path.slice() :
                        (product.root_category_id ? [product.root_category_id] : []);
                } else if (categoryId) {
                    this.pkSetPathToCategory(item, categoryId);
                } else if (item.category_path.length) {
                    item.root_category_id = String(item.category_path[0]);
                }

                if (item.root_category_id && byId[item.root_category_id]) {
                    item.category_query = byId[item.root_category_id].name;
                } else {
                    item.category_query = '';
                }
            },
        };
    };
</script>
@endonce