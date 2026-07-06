<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductCategory;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $companyId = auth()->user()->company_id;

        $query = Product::where('company_id', $companyId)->with('category');

        if ($request->search) {
            $query->where(function ($q) use ($request) {
                $q->where('name', 'like', "%{$request->search}%")
                    ->orWhere('sku', 'like', "%{$request->search}%")
                    ->orWhere('barcode', 'like', "%{$request->search}%");
            });
        }

        if ($request->category) {
            $query->where('category_id', $request->category);
        }

        if ($request->stock) {
            switch ($request->stock) {
                case 'in_stock':
                    $query->whereRaw('stock_quantity > min_stock_level');
                    break;
                case 'low_stock':
                    $query->whereRaw('stock_quantity > 0 AND stock_quantity <= min_stock_level');
                    break;
                case 'out_of_stock':
                    $query->where('stock_quantity', '<=', 0);
                    break;
            }
        }

        $products = $query->latest()->paginate(15)->withQueryString();
        $categories = ProductCategory::where('company_id', $companyId)
            ->orderBy('level')->orderBy('sort_order')->orderBy('name')->get();

        // Stats
        $totalProducts = Product::where('company_id', $companyId)->count();
        $inStock = Product::where('company_id', $companyId)->whereRaw('stock_quantity > min_stock_level')->count();
        $lowStock = Product::where('company_id', $companyId)->whereRaw('stock_quantity > 0 AND stock_quantity <= min_stock_level')->count();
        $outOfStock = Product::where('company_id', $companyId)->where('stock_quantity', '<=', 0)->count();

        return view('products.index', compact('products', 'categories', 'totalProducts', 'inStock', 'lowStock', 'outOfStock'));
    }

    public function exportPdf(Request $request)
    {
        $companyId = auth()->user()->company_id;
        $company = auth()->user()->getCompany();

        $query = Product::where('company_id', $companyId)->with('category');

        if ($request->search) {
            $query->where(function ($q) use ($request) {
                $q->where('name', 'like', "%{$request->search}%")
                    ->orWhere('sku', 'like', "%{$request->search}%")
                    ->orWhere('barcode', 'like', "%{$request->search}%");
            });
        }

        if ($request->category) {
            $query->where('category_id', $request->category);
        }

        if ($request->stock) {
            switch ($request->stock) {
                case 'in_stock':
                    $query->whereRaw('stock_quantity > min_stock_level');
                    break;
                case 'low_stock':
                    $query->whereRaw('stock_quantity > 0 AND stock_quantity <= min_stock_level');
                    break;
                case 'out_of_stock':
                    $query->where('stock_quantity', '<=', 0);
                    break;
            }
        }

        $products = $query->orderBy('name')->get();

        $summary = [
            'total' => $products->count(),
            'active' => $products->where('is_active', true)->count(),
            'inactive' => $products->where('is_active', false)->count(),
            'low_stock' => $products->filter(fn ($p) => $p->stock_quantity > 0 && $p->stock_quantity <= $p->min_stock_level)->count(),
            'out_of_stock' => $products->filter(fn ($p) => $p->stock_quantity <= 0)->count(),
            'total_value' => $products->sum(fn ($p) => $p->stock_quantity * $p->purchase_price),
        ];

        $categoryName = null;
        if ($request->category) {
            $categoryName = ProductCategory::where('company_id', $companyId)
                ->where('id', $request->category)
                ->value('name');
        }

        $stockLabel = match ($request->stock) {
            'in_stock' => 'In Stock',
            'low_stock' => 'Low Stock',
            'out_of_stock' => 'Out of Stock',
            default => null,
        };

        $filters = [
            'search' => $request->search,
            'category' => $categoryName,
            'stock' => $stockLabel,
        ];

        $pdf = Pdf::loadView('pdf.products-report', compact('company', 'products', 'summary', 'filters'))
            ->setPaper('A4', 'landscape');

        return $pdf->download('products-report-' . now()->toDateString() . '.pdf');
    }

    public function bulkExportPdf(Request $request)
    {
        $companyId = auth()->user()->company_id;
        $company = auth()->user()->getCompany();

        $validated = $request->validate([
            'ids' => 'required|array|min:1',
            'ids.*' => 'integer|exists:products,id',
        ]);

        $products = Product::where('company_id', $companyId)
            ->whereIn('id', $validated['ids'])
            ->with('category')
            ->orderBy('name')
            ->get();

        $summary = [
            'total' => $products->count(),
            'active' => $products->where('is_active', true)->count(),
            'inactive' => $products->where('is_active', false)->count(),
            'low_stock' => $products->filter(fn ($p) => $p->stock_quantity > 0 && $p->stock_quantity <= $p->min_stock_level)->count(),
            'out_of_stock' => $products->filter(fn ($p) => $p->stock_quantity <= 0)->count(),
            'total_value' => $products->sum(fn ($p) => $p->stock_quantity * $p->purchase_price),
        ];

        $filters = [
            'search' => null,
            'category' => null,
            'stock' => 'Selected Products (' . $products->count() . ')',
        ];

        $pdf = Pdf::loadView('pdf.products-report', compact('company', 'products', 'summary', 'filters'))
            ->setPaper('A4', 'landscape');

        return $pdf->download('products-selected-' . now()->toDateString() . '.pdf');
    }

    public function create()
    {
        $companyId = auth()->user()->company_id;
        $categories = ProductCategory::where('company_id', $companyId)
            ->where('is_active', true)
            ->orderBy('level')->orderBy('sort_order')->orderBy('name')->get();
        $company = auth()->user()->company;
        $levelLabels = $company->category_level_labels ?? [];
        $defaultWarrantyTerms = $company->settings['default_warranty_terms'] ?? '';
        return view('products.form', compact('categories', 'levelLabels', 'defaultWarrantyTerms'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'sku' => 'nullable|string|max:100',
            'barcode' => 'nullable|string|max:100',
            'hs_code' => 'nullable|string|max:50',
            'description' => 'nullable|string',
            'category_id' => 'nullable|exists:product_categories,id',
            'unit' => 'nullable|string|max:50',
            'purchase_price' => 'required|numeric|min:0',
            'selling_price' => 'required|numeric|min:0',
            'tax_rate' => 'nullable|numeric|min:0|max:100',
            'stock_quantity' => 'nullable|integer|min:0',
            'min_stock_level' => 'nullable|integer|min:0',
            'image' => 'nullable|image|max:2048',
            'is_active' => 'nullable|boolean',
            'has_warranty' => 'nullable|boolean',
            // 'warranty_duration' => 'nullable|integer|min:1|max:120',
            'battery_warranty_duration' => 'nullable|integer|min:1|max:120',
            'motor_warranty_duration' => 'nullable|integer|min:1|max:120',
            'controller_warranty_duration' => 'nullable|integer|min:1|max:120',
            'converter_warranty_duration' => 'nullable|integer|min:1|max:120',
            'warranty_type' => 'nullable|in:manufacturer,seller,extended',
            'warranty_terms' => 'nullable|string|max:2000',

            // Vehicle specific fields
            'vehicle_id' => 'nullable|string|max:100',
            'brand_name' => 'nullable|string|max:100',
            'color' => 'nullable|string|max:50',
            'chassis_number' => 'nullable|string|max:100',
            'key_number' => 'nullable|string|max:100',
            'manufacturing_year' => 'nullable|integer|min:1900|max:' . date('Y'),
            'vehicle_capacity' => 'nullable|string|max:100',
            'battery_capacity' => 'nullable|string|max:100',
            'vehicle_status' => 'nullable|string|in:in_stock,sold,reserved,service_center,claim_pending',
            'vat_type' => 'nullable|string|in:taxable,non_taxable,exempt,zero_rated',

            // Vehicle documents
            'bill_book' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'customs_paper' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'tax_invoice' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'warranty_card' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'insurance_copy' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'yatayat_documents' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'service_history.*' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',

            // Yatayat Registration fields
            'has_yatayat_registration' => 'nullable|boolean',
            'temporary_number' => 'nullable|string|max:100',
            'temporary_number_date' => 'nullable|date',
            'temporary_expiry_date' => 'nullable|date',
            'private_number' => 'nullable|string|max:100',
            'public_number' => 'nullable|string|max:100',
            'registration_date' => 'nullable|date',
            'registration_office' => 'nullable|string|max:255',
            'bluebook_number' => 'nullable|string|max:100',
            'tax_payment_status' => 'nullable|in:paid,unpaid,exempt',
            'renewal_date' => 'nullable|date',
            'fitness_date' => 'nullable|date',
            'route_permit_details' => 'nullable|string|max:2000',

            // Yatayat Documents
            'bluebook_copy' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'tax_receipt' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'registration_certificate' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'route_permit_copy' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'number_plate_photo' => 'nullable|file|mimes:jpg,jpeg,png|max:5120',
        ]);

        $validated['company_id'] = auth()->user()->company_id;
        $validated['stock_quantity'] = $validated['stock_quantity'] ?? 0;
        $validated['min_stock_level'] = $validated['min_stock_level'] ?? 10;
        $validated['tax_rate'] = $validated['tax_rate'] ?? 0;
        $validated['is_active'] = $request->has('is_active');
        $validated['has_warranty'] = $request->has('has_warranty');

        // Set default vehicle status if not provided
        if (empty($validated['vehicle_status'])) {
            $validated['vehicle_status'] = 'in_stock';
        }

        // Set default VAT type if not provided
        if (empty($validated['vat_type'])) {
            $validated['vat_type'] = 'taxable';
        }

        // Clear warranty fields if warranty is disabled
        if (!$validated['has_warranty']) {
            // $validated['warranty_duration'] = null;
            $validated['battery_warranty_duration'] = null;
            $validated['motor_warranty_duration'] = null;
            $validated['controller_warranty_duration'] = null;
            $validated['converter_warranty_duration'] = null;
            $validated['warranty_type'] = null;
            $validated['warranty_terms'] = null;
        }

        // Auto-generate SKU if empty
        if (empty($validated['sku'])) {
            $validated['sku'] = $this->generateSku($validated['name'], $validated['company_id']);
        }

        // Handle main image
        if ($request->hasFile('image')) {
            $validated['image'] = $request->file('image')->store('products', 'public');
        }

        // Handle vehicle documents
        $documentFields = ['bill_book', 'customs_paper', 'tax_invoice', 'warranty_card', 'insurance_copy', 'yatayat_documents'];
        foreach ($documentFields as $field) {
            if ($request->hasFile($field)) {
                $validated[$field] = $request->file($field)->store('vehicle-documents', 'public');
            }
        }

        // Handle multiple service history documents
        if ($request->hasFile('service_history')) {
            $serviceHistoryPaths = [];
            foreach ($request->file('service_history') as $file) {
                $serviceHistoryPaths[] = $file->store('vehicle-documents/service-history', 'public');
            }
            $validated['service_history'] = json_encode($serviceHistoryPaths);
        }

        $product = Product::create($validated);

        // Store Yatayat Registration and Insurance data
        $this->storeYatayatInsuranceData($product, $request, $validated);

        return redirect()->route('products.show', $product)
            ->with('success', 'Product created successfully.');
    }

    public function show(Product $product)
    {
        $this->authorizeAccess($product);
        $product->load('category');

        // Decode service_history if it's JSON
        if ($product->service_history && is_string($product->service_history)) {
            $product->service_history = json_decode($product->service_history, true);
        }

        // Load Yatayat Insurance data
        $product_items_yatayat_insurance = \App\Models\ProductItemsYatayatInsurance::where('product_id', $product->id)
            ->where('company_id', $product->company_id)
            ->first();

        // Get recent sales for this product
        $recentSales = \App\Models\BillItem::where('product_id', $product->id)
            ->with(['bill' => function ($query) {
                $query->select('id', 'bill_number', 'customer_name', 'bill_date');
            }])
            ->latest()
            ->take(10)
            ->get();

        // Calculate sales summary
        $totalQuantity = \App\Models\BillItem::where('product_id', $product->id)->sum('quantity');
        $ordersCount = \App\Models\BillItem::where('product_id', $product->id)
            ->distinct('bill_id')
            ->count('bill_id');

        $salesSummary = [
            'total_quantity' => $totalQuantity,
            'total_revenue' => \App\Models\BillItem::where('product_id', $product->id)->sum('total'),
            'orders_count' => $ordersCount,
            'avg_quantity' => $ordersCount > 0 ? $totalQuantity / $ordersCount : 0,
        ];

        return view('products.show', compact('product', 'recentSales', 'salesSummary', 'product_items_yatayat_insurance'));
    }

    public function edit(Product $product)
    {
        $this->authorizeAccess($product);
        $companyId = auth()->user()->company_id;
        $categories = ProductCategory::where('company_id', $companyId)
            ->where('is_active', true)
            ->orderBy('level')->orderBy('sort_order')->orderBy('name')->get();
        $company = auth()->user()->company;
        $levelLabels = $company->category_level_labels ?? [];
        $defaultWarrantyTerms = $company->settings['default_warranty_terms'] ?? '';

        // Decode service_history for edit form
        if ($product->service_history && is_string($product->service_history)) {
            $product->service_history = json_decode($product->service_history, true);
        }

        // Load Yatayat Insurance data
        $product_items_yatayat_insurance = $this->loadYatayatInsuranceData($product);

        return view('products.form', compact('product', 'categories', 'levelLabels', 'defaultWarrantyTerms', 'product_items_yatayat_insurance'));
    }

    public function update(Request $request, Product $product)
    {
        $this->authorizeAccess($product);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'sku' => 'nullable|string|max:100',
            'barcode' => 'nullable|string|max:100',
            'hs_code' => 'nullable|string|max:50',
            'description' => 'nullable|string',
            'category_id' => 'nullable|exists:product_categories,id',
            'unit' => 'nullable|string|max:50',
            'purchase_price' => 'required|numeric|min:0',
            'selling_price' => 'required|numeric|min:0',
            'tax_rate' => 'nullable|numeric|min:0|max:100',
            'stock_quantity' => 'nullable|integer|min:0',
            'min_stock_level' => 'nullable|integer|min:0',
            'image' => 'nullable|image|max:2048',
            'is_active' => 'nullable|boolean',
            'has_warranty' => 'nullable|boolean',
            'battery_warranty_duration' => 'nullable|integer|min:1|max:120',
            'motor_warranty_duration' => 'nullable|integer|min:1|max:120',
            'controller_warranty_duration' => 'nullable|integer|min:1|max:120',
            'converter_warranty_duration' => 'nullable|integer|min:1|max:120',
            'warranty_type' => 'nullable|in:manufacturer,seller,extended',
            'warranty_terms' => 'nullable|string|max:2000',

            // Vehicle specific fields
            'vehicle_id' => 'nullable|string|max:100',
            'brand_name' => 'nullable|string|max:100',
            'color' => 'nullable|string|max:50',
            'chassis_number' => 'nullable|string|max:100',
            'key_number' => 'nullable|string|max:100',
            'manufacturing_year' => 'nullable|integer|min:1900|max:' . date('Y'),
            'vehicle_capacity' => 'nullable|string|max:100',
            'battery_capacity' => 'nullable|string|max:100',
            'vehicle_status' => 'nullable|string|in:in_stock,sold,reserved,service_center,claim_pending',
            'vat_type' => 'nullable|string|in:taxable,non_taxable,exempt,zero_rated',

            // Vehicle documents
            'bill_book' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'customs_paper' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'tax_invoice' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'warranty_card' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'insurance_copy' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'yatayat_documents' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'service_history.*' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',

            // Yatayat Registration fields
            'has_yatayat_registration' => 'nullable|boolean',
            'temporary_number' => 'nullable|string|max:100',
            'temporary_number_date' => 'nullable|date',
            'temporary_expiry_date' => 'nullable|date',
            'private_number' => 'nullable|string|max:100',
            'public_number' => 'nullable|string|max:100',
            'registration_date' => 'nullable|date',
            'registration_office' => 'nullable|string|max:255',
            'bluebook_number' => 'nullable|string|max:100',
            'tax_payment_status' => 'nullable|in:paid,unpaid,exempt',
            'renewal_date' => 'nullable|date',
            'fitness_date' => 'nullable|date',
            'route_permit_details' => 'nullable|string|max:2000',

            // Yatayat Documents
            'bluebook_copy' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'tax_receipt' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'registration_certificate' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'route_permit_copy' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'number_plate_photo' => 'nullable|file|mimes:jpg,jpeg,png|max:5120',
        ]);

        $validated['is_active'] = $request->has('is_active');
        $validated['has_warranty'] = $request->has('has_warranty');

        // Clear warranty fields if warranty is disabled
        if (!$validated['has_warranty']) {
            // $validated['warranty_duration'] = null;
            $validated['battery_warranty_duration'] = null;
            $validated['motor_warranty_duration'] = null;
            $validated['controller_warranty_duration'] = null;
            $validated['converter_warranty_duration'] = null;
            $validated['warranty_type'] = null;
            $validated['warranty_terms'] = null;
        }

        // Auto-generate SKU if empty
        if (empty($validated['sku'])) {
            $validated['sku'] = $this->generateSku($validated['name'], $product->company_id);
        }

        // Handle main image
        if ($request->hasFile('image')) {
            if ($product->image) {
                Storage::disk('public')->delete($product->image);
            }
            $validated['image'] = $request->file('image')->store('products', 'public');
        }

        // Handle vehicle documents (delete old and store new)
        $documentFields = ['bill_book', 'customs_paper', 'tax_invoice', 'warranty_card', 'insurance_copy', 'yatayat_documents'];
        foreach ($documentFields as $field) {
            if ($request->hasFile($field)) {
                // Delete old file if exists
                if ($product->$field) {
                    Storage::disk('public')->delete($product->$field);
                }
                $validated[$field] = $request->file($field)->store('vehicle-documents', 'public');
            }
        }

        // Handle multiple service history documents
        if ($request->hasFile('service_history')) {
            // Delete old service history files
            if ($product->service_history) {
                $oldFiles = is_string($product->service_history) ? json_decode($product->service_history, true) : $product->service_history;
                if (is_array($oldFiles)) {
                    foreach ($oldFiles as $oldFile) {
                        Storage::disk('public')->delete($oldFile);
                    }
                }
            }

            $serviceHistoryPaths = [];
            foreach ($request->file('service_history') as $file) {
                $serviceHistoryPaths[] = $file->store('vehicle-documents/service-history', 'public');
            }
            $validated['service_history'] = json_encode($serviceHistoryPaths);
        }

        $product->update($validated);

        // Update Yatayat Registration and Insurance data
        $this->storeYatayatInsuranceData($product, $request, $validated);

        return redirect()->route('products.show', $product)
            ->with('success', 'Product updated successfully.');
    }

    public function destroy(Product $product)
    {
        $this->authorizeAccess($product);

        // Delete main image
        if ($product->image) {
            Storage::disk('public')->delete($product->image);
        }

        // Delete all vehicle documents
        $documentFields = ['bill_book', 'customs_paper', 'tax_invoice', 'warranty_card', 'insurance_copy', 'yatayat_documents'];
        foreach ($documentFields as $field) {
            if ($product->$field) {
                Storage::disk('public')->delete($product->$field);
            }
        }

        // Delete service history files
        if ($product->service_history) {
            $serviceFiles = is_string($product->service_history) ? json_decode($product->service_history, true) : $product->service_history;
            if (is_array($serviceFiles)) {
                foreach ($serviceFiles as $file) {
                    Storage::disk('public')->delete($file);
                }
            }
        }

        // Delete Yatayat Insurance data and documents
        $yatayatInsurance = \App\Models\ProductItemsYatayatInsurance::where('product_id', $product->id)
            ->where('company_id', $product->company_id)
            ->first();

        if ($yatayatInsurance) {
            // Delete Yatayat documents
            $yatayatDocumentFields = ['bluebook_copy', 'tax_receipt', 'registration_certificate', 'route_permit_copy', 'number_plate_photo'];
            foreach ($yatayatDocumentFields as $field) {
                if ($yatayatInsurance->$field) {
                    Storage::disk('public')->delete($yatayatInsurance->$field);
                }
            }
            $yatayatInsurance->delete();
        }

        $product->delete();

        return redirect()->route('products.index')
            ->with('success', 'Product deleted successfully.');
    }

    protected function authorizeAccess(Product $product)
    {
        if ($product->company_id !== auth()->user()->company_id) {
            abort(403);
        }
    }

    /**
     * Auto-generate a unique SKU from the product name.
     */
    protected function generateSku(string $name, int $companyId): string
    {
        // Take first 3 letters of each word (max 2 words), uppercase
        $words = array_filter(explode(' ', preg_replace('/[^a-zA-Z0-9\s]/', '', $name)));
        $prefix = '';
        foreach (array_slice($words, 0, 2) as $word) {
            $prefix .= strtoupper(substr($word, 0, 3));
        }
        if (empty($prefix)) {
            $prefix = 'PRD';
        }

        // Find the next sequence number for this prefix
        $lastProduct = Product::where('company_id', $companyId)
            ->where('sku', 'like', $prefix . '-%')
            ->orderByRaw('CAST(SUBSTRING(sku, ' . (strlen($prefix) + 2) . ') AS UNSIGNED) DESC')
            ->first();

        if ($lastProduct) {
            $lastNum = (int) substr($lastProduct->sku, strlen($prefix) + 1);
            $nextNum = $lastNum + 1;
        } else {
            $nextNum = 1;
        }

        return $prefix . '-' . str_pad($nextNum, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Barcode label printing view for a product.
     */
    public function barcodeLabels(Request $request, Product $product)
    {
        $this->authorizeAccess($product);
        $quantity = max(1, min(100, (int) ($request->quantity ?? 12)));
        $company = auth()->user()->company;

        return view('products.barcode-labels', compact('product', 'quantity', 'company'));
    }

    /**
     * Handle bulk actions on multiple products.
     */
    public function bulkAction(Request $request)
    {
        $validated = $request->validate([
            'action' => 'required|in:delete,update_category,adjust_stock,toggle_active',
            'ids' => 'required|array|min:1',
            'ids.*' => 'integer|exists:products,id',
            'category_id' => 'nullable|integer|exists:product_categories,id',
            'quantity' => 'nullable|integer|min:1',
            'is_active' => 'nullable|boolean',
        ]);

        $companyId = auth()->user()->company_id;
        $ids = $validated['ids'];

        // Ensure all products belong to the user's company
        $products = Product::where('company_id', $companyId)
            ->whereIn('id', $ids)
            ->get();

        if ($products->isEmpty()) {
            return response()->json(['success' => false, 'message' => 'No products found'], 404);
        }

        $count = $products->count();

        switch ($validated['action']) {
            case 'delete':
                foreach ($products as $product) {
                    // Delete main image
                    if ($product->image) {
                        Storage::disk('public')->delete($product->image);
                    }

                    // Delete all vehicle documents
                    $documentFields = ['bill_book', 'customs_paper', 'tax_invoice', 'warranty_card', 'insurance_copy', 'yatayat_documents'];
                    foreach ($documentFields as $field) {
                        if ($product->$field) {
                            Storage::disk('public')->delete($product->$field);
                        }
                    }

                    // Delete service history files
                    if ($product->service_history) {
                        $serviceFiles = is_string($product->service_history) ? json_decode($product->service_history, true) : $product->service_history;
                        if (is_array($serviceFiles)) {
                            foreach ($serviceFiles as $file) {
                                Storage::disk('public')->delete($file);
                            }
                        }
                    }

                    // Delete Yatayat Insurance data and documents
                    $yatayatInsurance = \App\Models\ProductItemsYatayatInsurance::where('product_id', $product->id)
                        ->where('company_id', $product->company_id)
                        ->first();

                    if ($yatayatInsurance) {
                        $yatayatDocumentFields = ['bluebook_copy', 'tax_receipt', 'registration_certificate', 'route_permit_copy', 'number_plate_photo'];
                        foreach ($yatayatDocumentFields as $field) {
                            if ($yatayatInsurance->$field) {
                                Storage::disk('public')->delete($yatayatInsurance->$field);
                            }
                        }
                        $yatayatInsurance->delete();
                    }

                    $product->delete();
                }
                return response()->json(['success' => true, 'message' => "{$count} product(s) deleted successfully"]);

            case 'update_category':
                $categoryId = $validated['category_id'] ?? null;
                // Verify category belongs to company if provided
                if ($categoryId) {
                    $category = ProductCategory::where('company_id', $companyId)->find($categoryId);
                    if (!$category) {
                        return response()->json(['success' => false, 'message' => 'Invalid category'], 400);
                    }
                }
                Product::whereIn('id', $products->pluck('id'))->update(['category_id' => $categoryId]);
                return response()->json(['success' => true, 'message' => "{$count} product(s) updated successfully"]);

            case 'adjust_stock':
                $quantity = $validated['quantity'] ?? 0;
                if ($quantity > 0) {
                    Product::whereIn('id', $products->pluck('id'))
                        ->increment('stock_quantity', $quantity);
                }
                return response()->json(['success' => true, 'message' => "Stock added to {$count} product(s)"]);

            case 'toggle_active':
                $isActive = $validated['is_active'] ?? true;
                Product::whereIn('id', $products->pluck('id'))->update(['is_active' => $isActive]);
                $status = $isActive ? 'activated' : 'deactivated';
                return response()->json(['success' => true, 'message' => "{$count} product(s) {$status}"]);

            default:
                return response()->json(['success' => false, 'message' => 'Invalid action'], 400);
        }
    }

    /**
     * Store or update Yatayat Registration and Insurance data
     */
    protected function storeYatayatInsuranceData(Product $product, Request $request, array $validated)
    {
        // Use the existing ProductItemsYatayatInsurance model (you mentioned you'll provide it)
        $yatayatInsurance = \App\Models\ProductItemsYatayatInsurance::updateOrCreate(
            [
                'company_id' => $product->company_id,
                'product_sku' => $product->sku,
                'product_id' => $product->id,
            ],
            [
                // Yatayat Registration fields
                'has_yatayat_registration' => $request->has('has_yatayat_registration'),
                'temporary_number' => $validated['temporary_number'] ?? null,
                'temporary_number_date' => !empty($validated['temporary_number_date']) ? $validated['temporary_number_date'] : null,
                'temporary_expiry_date' => !empty($validated['temporary_expiry_date']) ? $validated['temporary_expiry_date'] : null,
                'private_number' => $validated['private_number'] ?? null,
                'public_number' => $validated['public_number'] ?? null,
                'registration_date' => !empty($validated['registration_date']) ? $validated['registration_date'] : null,
                'registration_office' => $validated['registration_office'] ?? null,
                'bluebook_number' => $validated['bluebook_number'] ?? null,
                'tax_payment_status' => $validated['tax_payment_status'] ?? null,
                'renewal_date' => !empty($validated['renewal_date']) ? $validated['renewal_date'] : null,
                'fitness_date' => !empty($validated['fitness_date']) ? $validated['fitness_date'] : null,
                'route_permit_details' => $validated['route_permit_details'] ?? null,
            ]
        );

        // Handle Yatayat document uploads
        $yatayatDocuments = [
            'bluebook_copy' => 'bluebook_copy',
            'tax_receipt' => 'tax_receipt',
            'registration_certificate' => 'registration_certificate',
            'route_permit_copy' => 'route_permit_copy',
            'number_plate_photo' => 'number_plate_photo',
        ];

        foreach ($yatayatDocuments as $field => $documentField) {
            if ($request->hasFile($documentField)) {
                // Delete old file if exists
                if ($yatayatInsurance->$field) {
                    Storage::disk('public')->delete($yatayatInsurance->$field);
                }
                $path = $request->file($documentField)->store('yatayat-documents', 'public');
                $yatayatInsurance->$field = $path;
            }
        }

        $yatayatInsurance->save();
    }

    /**
     * Load Yatayat Insurance data for a product (useful for edit form)
     */
    protected function loadYatayatInsuranceData(Product $product)
    {
        return \App\Models\ProductItemsYatayatInsurance::where('product_id', $product->id)
            ->where('company_id', $product->company_id)
            ->first();
    }
}
