<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Concerns\BuildsProductPicker;
use App\Http\Controllers\Controller;
use App\Models\Location;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Services\AccountingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PurchaseController extends Controller
{
    use BuildsProductPicker;

    public function index(Request $request)
    {
        $companyId = auth()->user()->company_id;

        $query = Purchase::where('company_id', $companyId)->with(['items', 'location']);

        if ($request->search) {
            $query->where(function ($q) use ($request) {
                $q->where('reference_number', 'like', "%{$request->search}%")
                    ->orWhere('supplier_name', 'like', "%{$request->search}%");
            });
        }

        if ($request->status) {
            $query->where('payment_status', $request->status);
        }

        if ($request->date) {
            $query->whereDate('purchase_date', $request->date);
        }

        $purchases = $query->latest('purchase_date')->paginate(15)->withQueryString();

        // Stats
        $totalPurchases = Purchase::where('company_id', $companyId)->count();
        $monthTotal = Purchase::where('company_id', $companyId)
            ->whereMonth('purchase_date', now()->month)
            ->whereYear('purchase_date', now()->year)
            ->sum('total_amount');
        $pendingPayment = Purchase::where('company_id', $companyId)
            ->whereIn('payment_status', ['unpaid', 'partial'])
            ->selectRaw('SUM(total_amount - paid_amount) as pending')
            ->value('pending') ?? 0;

        return view('purchases.index', compact('purchases', 'totalPurchases', 'monthTotal', 'pendingPayment'));
    }

    public function create()
    {
        $companyId = auth()->user()->company_id;
        $picker = $this->productPickerData($companyId);
        $locations = Location::where('company_id', $companyId)->where('is_active', true)->get();
        $nextPurchaseNumber = $this->generatePurchaseNumber();
        $purchaseItems = [];

        return view('purchases.form', array_merge($picker, compact('locations', 'nextPurchaseNumber', 'purchaseItems')));
    }

    public function store(Request $request)
    {
        $companyId = auth()->user()->company_id;

        $validated = $request->validate([
            'supplier_id' => [
                'nullable',
                Rule::exists('suppliers', 'id')->where(fn($query) => $query->where('company_id', auth()->user()->company_id)),
            ],
            'supplier_name' => 'required|string|max:255',
            'supplier_phone' => 'nullable|string|max:20',
            'supplier_email' => 'nullable|email|max:255',
            'supplier_pan' => 'nullable|string|digits:9',
            'purchase_date' => 'required|date',
            'location_id' => 'required|exists:locations,id',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'nullable|exists:products,id',
            'items.*.product_name' => 'nullable|string',
            'items.*.description' => 'nullable|string|max:1000',
            'items.*.quantity' => 'required|numeric|min:0.01',
            'items.*.unit_price' => 'nullable|numeric|min:0',
            'items.*.total' => 'nullable|numeric|min:0',
            'items.*.batch_number' => 'nullable|string|max:100',
            'items.*.manufacturing_date' => 'nullable|date',
            'items.*.expiry_date' => 'nullable|date',
            'subtotal' => 'nullable|numeric|min:0',
            'tax_amount' => 'nullable|numeric|min:0',
            'total_amount' => 'nullable|numeric|min:0',
            'payment_status' => 'required|in:paid,partial,unpaid',
            'paid_amount' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string',
        ]);

        // Verify location belongs to company
        $location = Location::where('id', $validated['location_id'])
            ->where('company_id', $companyId)
            ->first();

        if (! $location) {
            return back()->withErrors(['location_id' => 'Invalid location selected'])->withInput();
        }

        $validated['company_id'] = $companyId;
        $purchaseNumber = $this->generatePurchaseNumber();
        $validated['purchase_number'] = $purchaseNumber;
        $validated['tax_amount'] = $validated['tax_amount'] ?? 0;
        $validated['paid_amount'] = $validated['paid_amount'] ?? 0;
        $validated['subtotal'] = $validated['subtotal'] ?? 0;
        $validated['total_amount'] = $validated['total_amount'] ?? 0;
        $this->resolveSupplierForPurchase($validated);
        $this->hydratePurchaseSupplierDetailsFromMaster($validated);

        $items = $validated['items'];
        unset($validated['items']);

        // Calculate totals from items if not provided
        $calculatedSubtotal = 0;
        $processedItems = [];
        foreach ($items as $item) {
            $unitPrice = $item['unit_price'] ?? 0;
            $quantity = $item['quantity'] ?? 1;
            $total = $item['total'] ?? ($unitPrice * $quantity);
            $calculatedSubtotal += $total;

            // Get product name if not provided but product is selected
            $productName = $item['product_name'] ?? null;
            if (empty($productName) && ! empty($item['product_id'])) {
                $product = Product::find($item['product_id']);
                $productName = $product ? $product->name : 'Unknown Product';
            }
            $productName = $productName ?: 'Manual Item';

            $processedItems[] = [
                'product_id' => $item['product_id'] ?? null,
                'product_name' => $productName,
                'description' => $item['description'] ?? null,
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'total' => $total,
                'batch_number' => $item['batch_number'] ?? null,
                'manufacturing_date' => $item['manufacturing_date'] ?? null,
                'expiry_date' => $item['expiry_date'] ?? null,
            ];
        }

        if ($validated['subtotal'] == 0) {
            $validated['subtotal'] = $calculatedSubtotal;
        }
        if ($validated['total_amount'] == 0) {
            $validated['total_amount'] = $validated['subtotal'] + $validated['tax_amount'];
        }

        DB::beginTransaction();
        try {
            $purchase = Purchase::create($validated);

            foreach ($processedItems as $item) {
                $batchId = null;

                // Create batch for items with product_id
                if (! empty($item['product_id'])) {
                    $batchNumber = $item['batch_number'] ?? 'BATCH-' . $purchaseNumber . '-' . $item['product_id'];

                    $batch = ProductBatch::create([
                        'company_id' => $companyId,
                        'product_id' => $item['product_id'],
                        'location_id' => $validated['location_id'],
                        'batch_number' => $batchNumber,
                        'manufacturing_date' => $item['manufacturing_date'],
                        'expiry_date' => $item['expiry_date'],
                        'quantity' => $item['quantity'],
                        'purchase_price' => $item['unit_price'],
                    ]);
                    $batchId = $batch->id;

                    // Update product total stock
                    Product::where('id', $item['product_id'])
                        ->increment('stock_quantity', $item['quantity']);
                }

                $purchase->items()->create([
                    'product_id' => $item['product_id'],
                    'batch_id' => $batchId,
                    'product_name' => $item['product_name'],
                    'description' => $item['description'] ?? null,
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'total' => $item['total'],
                ]);
            }

            // Auto-create journal entry
            (new AccountingService)->createPurchaseJournal($purchase);

            DB::commit();

            return redirect()->route('purchases.show', $purchase)
                ->with('success', 'Purchase recorded successfully.');
        } catch (\Exception $e) {
            DB::rollBack();

            return back()->withErrors(['error' => 'Failed to record purchase: ' . $e->getMessage()])->withInput();
        }
    }

    public function show(Purchase $purchase)
    {
        $this->authorizeAccess($purchase);
        $purchase->load(['items.product', 'items.batch', 'location']);

        return view('purchases.show', compact('purchase'));
    }

    public function edit(Purchase $purchase)
    {
        $this->authorizeAccess($purchase);
        $companyId = auth()->user()->company_id;
        $locations = Location::where('company_id', $companyId)->where('is_active', true)->get();
        $purchase->load(['items', 'location']);
        $productIds = $purchase->items->pluck('product_id')->filter()->unique()->values()->all();
        $picker = $this->productPickerData($companyId, $productIds);

        $purchaseItems = $purchase->items->map(function ($item) {
            return [
                'product_id' => $item->product_id,
                'product_name' => $item->product_name,
                'description' => $item->description,
                'quantity' => $item->quantity,
                'unit_price' => $item->unit_price,
                'tax_rate' => $item->tax_rate,
                'total' => $item->total,
                'batch_number' => $item->batch?->batch_number,
                'manufacturing_date' => $item->batch?->manufacturing_date?->toDateString(),
                'expiry_date' => $item->batch?->expiry_date?->toDateString(),
            ];
        })->toArray();

        return view('purchases.form', array_merge($picker, compact('purchase', 'locations', 'purchaseItems')));
    }

    public function update(Request $request, Purchase $purchase)
    {
        $this->authorizeAccess($purchase);
        $companyId = auth()->user()->company_id;

        $validated = $request->validate([
            'supplier_id' => [
                'nullable',
                Rule::exists('suppliers', 'id')->where(fn($query) => $query->where('company_id', auth()->user()->company_id)),
            ],
            'supplier_name' => 'required|string|max:255',
            'supplier_phone' => 'nullable|string|max:20',
            'supplier_email' => 'nullable|email|max:255',
            'supplier_pan' => 'nullable|string|digits:9',
            'purchase_date' => 'required|date',
            'location_id' => 'required|exists:locations,id',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'nullable|exists:products,id',
            'items.*.product_name' => 'required|string',
            'items.*.description' => 'nullable|string|max:1000',
            'items.*.quantity' => 'required|numeric|min:1',
            'items.*.unit_price' => 'required|numeric|min:0',
            'items.*.total' => 'required|numeric|min:0',
            'items.*.batch_number' => 'nullable|string|max:100',
            'items.*.manufacturing_date' => 'nullable|date',
            'items.*.expiry_date' => 'nullable|date',
            'subtotal' => 'required|numeric|min:0',
            'tax_amount' => 'nullable|numeric|min:0',
            'total_amount' => 'required|numeric|min:0',
            'payment_status' => 'required|in:paid,partial,unpaid',
            'paid_amount' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string',
        ]);

        // Verify location belongs to company
        $location = Location::where('id', $validated['location_id'])
            ->where('company_id', $companyId)
            ->first();

        if (! $location) {
            return back()->withErrors(['location_id' => 'Invalid location selected'])->withInput();
        }

        DB::beginTransaction();
        try {
            // Restore stock from old items and delete old batches
            foreach ($purchase->items as $oldItem) {
                if ($oldItem->product_id) {
                    Product::where('id', $oldItem->product_id)
                        ->decrement('stock_quantity', $oldItem->quantity);
                }
                // Delete the batch if it was created for this purchase
                if ($oldItem->batch_id) {
                    ProductBatch::where('id', $oldItem->batch_id)->delete();
                }
            }

            $items = $validated['items'];
            unset($validated['items']);

            $validated['tax_amount'] = $validated['tax_amount'] ?? 0;
            $validated['paid_amount'] = $validated['paid_amount'] ?? 0;
            $this->resolveSupplierForPurchase($validated);
            $this->hydratePurchaseSupplierDetailsFromMaster($validated);

            $purchase->update($validated);
            $purchase->items()->delete();

            foreach ($items as $item) {
                $batchId = null;

                // Create batch for items with product_id
                if (! empty($item['product_id'])) {
                    $batchNumber = $item['batch_number'] ?? 'BATCH-' . $purchase->purchase_number . '-' . $item['product_id'];

                    $batch = ProductBatch::create([
                        'company_id' => $companyId,
                        'product_id' => $item['product_id'],
                        'location_id' => $validated['location_id'],
                        'batch_number' => $batchNumber,
                        'manufacturing_date' => $item['manufacturing_date'] ?? null,
                        'expiry_date' => $item['expiry_date'] ?? null,
                        'quantity' => $item['quantity'],
                        'purchase_price' => $item['unit_price'],
                    ]);
                    $batchId = $batch->id;

                    // Update stock
                    Product::where('id', $item['product_id'])
                        ->increment('stock_quantity', $item['quantity']);
                }

                $purchase->items()->create([
                    'product_id' => $item['product_id'] ?? null,
                    'batch_id' => $batchId,
                    'product_name' => $item['product_name'],
                    'description' => $item['description'] ?? null,
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'total' => $item['total'],
                ]);
            }

            DB::commit();

            return redirect()->route('purchases.show', $purchase)
                ->with('success', 'Purchase updated successfully.');
        } catch (\Exception $e) {
            DB::rollBack();

            return back()->withErrors(['error' => 'Failed to update purchase: ' . $e->getMessage()])->withInput();
        }
    }

    public function destroy(Purchase $purchase)
    {
        $this->authorizeAccess($purchase);

        DB::beginTransaction();
        try {
            // Restore stock and delete batches
            foreach ($purchase->items as $item) {
                if ($item->product_id) {
                    Product::where('id', $item->product_id)
                        ->decrement('stock_quantity', $item->quantity);
                }
                // Delete the batch if it was created for this purchase
                if ($item->batch_id) {
                    ProductBatch::where('id', $item->batch_id)->delete();
                }
            }

            $purchase->items()->delete();
            $purchase->delete();

            DB::commit();

            return redirect()->route('purchases.index')
                ->with('success', 'Purchase deleted successfully.');
        } catch (\Exception $e) {
            DB::rollBack();

            return back()->withErrors(['error' => 'Failed to delete purchase: ' . $e->getMessage()]);
        }
    }

    protected function authorizeAccess(Purchase $purchase)
    {
        if ($purchase->company_id !== auth()->user()->company_id) {
            abort(403);
        }
    }

    public function bulkAction(Request $request)
    {
        $validated = $request->validate([
            'action' => 'required|in:delete,mark_paid,mark_partial,mark_unpaid',
            'ids' => 'required|array|min:1',
            'ids.*' => 'integer|exists:purchases,id',
        ]);

        $companyId = auth()->user()->company_id;
        $purchases = Purchase::where('company_id', $companyId)->whereIn('id', $validated['ids'])->get();

        if ($purchases->isEmpty()) {
            return response()->json(['success' => false, 'message' => 'No purchases found'], 404);
        }

        $count = 0;

        if ($validated['action'] === 'delete') {
            DB::beginTransaction();
            try {
                foreach ($purchases as $purchase) {
                    foreach ($purchase->items as $item) {
                        if ($item->product_id) {
                            Product::where('id', $item->product_id)
                                ->decrement('stock_quantity', $item->quantity);
                        }
                        if ($item->batch_id) {
                            ProductBatch::where('id', $item->batch_id)->delete();
                        }
                    }
                    $purchase->items()->delete();
                    $purchase->delete();
                    $count++;
                }
                DB::commit();
                return response()->json(['success' => true, 'message' => "{$count} purchase(s) deleted successfully."]);
            } catch (\Exception $e) {
                DB::rollBack();
                return response()->json(['success' => false, 'message' => 'Failed to delete purchases: ' . $e->getMessage()], 500);
            }
        }

        $statusMap = [
            'mark_paid' => 'paid',
            'mark_partial' => 'partial',
            'mark_unpaid' => 'unpaid',
        ];

        if (array_key_exists($validated['action'], $statusMap)) {
            $status = $statusMap[$validated['action']];
            foreach ($purchases as $purchase) {
                $purchase->update(['payment_status' => $status]);
                $count++;
            }
            return response()->json(['success' => true, 'message' => "{$count} purchase(s) marked as {$status}."]);
        }

        return response()->json(['success' => false, 'message' => 'Invalid action'], 400);
    }

    public function recordPayment(Request $request, Purchase $purchase)
    {
        $this->authorizeAccess($purchase);

        $request->validate([
            'payment_amount' => 'required|numeric|min:0.01'
        ]);

        $paymentAmount = $request->payment_amount;
        $newPaidAmount = $purchase->paid_amount + $paymentAmount;

        // Determine new payment status
        if ($newPaidAmount >= $purchase->total_amount) {
            $paymentStatus = 'paid';
            $newPaidAmount = $purchase->total_amount; // Cap at total amount
        } elseif ($newPaidAmount > 0) {
            $paymentStatus = 'partial';
        } else {
            $paymentStatus = 'unpaid';
        }

        $purchase->update([
            'paid_amount' => $newPaidAmount,
            'payment_status' => $paymentStatus
        ]);

        return redirect()->route('purchases.show', $purchase)
            ->with('success', 'Payment of Rs. ' . number_format($paymentAmount, 2) . ' recorded successfully!');
    }

    public function searchSuppliers(Request $request)
    {
        $companyId = auth()->user()->company_id;
        $term = $request->query('q', '');

        $suppliers = Supplier::where('company_id', $companyId)
            ->where('is_active', true)
            ->where(function ($q) use ($term) {
                $q->where('name', 'like', "%{$term}%")
                    ->orWhere('phone', 'like', "%{$term}%")
                    ->orWhere('pan_number', 'like', "%{$term}%")
                    ->orWhere('email', 'like', "%{$term}%");
            })
            ->limit(10)
            ->get(['id', 'name', 'phone', 'email', 'address', 'pan_number']);

        return response()->json($suppliers);
    }

    protected function resolveSupplierForPurchase(array &$validated): void
    {
        if (! empty($validated['supplier_id'])) {
            return;
        }

        $companyId = auth()->user()->company_id;
        $name = trim($validated['supplier_name'] ?? '');

        if ($name === '') {
            return;
        }

        $phone = $validated['supplier_phone'] ?? null;

        $query = Supplier::where('company_id', $companyId)
            ->whereRaw('LOWER(name) = ?', [mb_strtolower($name)]);

        if (! empty($phone)) {
            $query->where('phone', $phone);
        }

        $supplier = $query->first();

        if (! $supplier) {
            $supplier = Supplier::create([
                'company_id' => $companyId,
                'name' => $name,
                'phone' => $phone,
                'email' => $validated['supplier_email'] ?? null,
                'address' => $validated['supplier_address'] ?? null,
                'pan_number' => $validated['supplier_pan'] ?? null,
                'is_active' => true,
            ]);
        }

        $validated['supplier_id'] = $supplier->id;
    }

    protected function hydratePurchaseSupplierDetailsFromMaster(array &$validated): void
    {
        if (empty($validated['supplier_id'])) {
            return;
        }

        $supplier = Supplier::where('company_id', auth()->user()->company_id)
            ->find($validated['supplier_id']);

        if (! $supplier) {
            $validated['supplier_id'] = null;

            return;
        }

        if (empty($validated['supplier_phone']) && ! empty($supplier->phone)) {
            $validated['supplier_phone'] = $supplier->phone;
        }

        if (empty($validated['supplier_email']) && ! empty($supplier->email)) {
            $validated['supplier_email'] = $supplier->email;
        }

        if (empty($validated['supplier_address']) && ! empty($supplier->address)) {
            $validated['supplier_address'] = $supplier->address;
        }

        if (empty($validated['supplier_pan']) && ! empty($supplier->pan_number)) {
            $validated['supplier_pan'] = $supplier->pan_number;
        }
    }

    protected function generatePurchaseNumber(): string
    {
        $companyId = auth()->user()->company_id;
        $fy = fiscal_year_prefix();
        $prefix = "PUR-{$fy}/";

        return DB::transaction(function () use ($companyId, $prefix) {
            $lastPurchase = Purchase::where('company_id', $companyId)
                ->where('purchase_number', 'LIKE', $prefix . '%')
                ->lockForUpdate()
                ->orderByDesc('id')
                ->first();

            $number = 1;
            if ($lastPurchase) {
                $number = intval(substr($lastPurchase->purchase_number, strlen($prefix))) + 1;
            }

            return $prefix . str_pad($number, 4, '0', STR_PAD_LEFT);
        });
    }
}
