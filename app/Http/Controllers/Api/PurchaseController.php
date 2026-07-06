<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Purchase;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\Location;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PurchaseController extends Controller
{
    public function index(Request $request)
    {
        $query = $request->user()->purchases()->with(['items.product', 'items.batch', 'location']);

        // Search
        if ($request->has('search') && $request->search) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('supplier_name', 'like', '%' . $search . '%')
                    ->orWhere('purchase_number', 'like', '%' . $search . '%');
            });
        }

        // Filter by date range
        if ($request->has('from_date') && $request->from_date) {
            $query->whereDate('purchase_date', '>=', $request->from_date);
        }
        if ($request->has('to_date') && $request->to_date) {
            $query->whereDate('purchase_date', '<=', $request->to_date);
        }

        $purchases = $query->orderBy('created_at', 'desc')
            ->paginate($request->per_page ?? 15);

        return $this->successResponse($purchases);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'supplier_id' => [
                'nullable',
                \Illuminate\Validation\Rule::exists('suppliers', 'id')->where(fn ($q) => $q->where('company_id', $request->user()->company_id)),
            ],
            'supplier_name' => 'required|string|max:255',
            'supplier_phone' => 'nullable|string|max:20',
            'supplier_email' => 'nullable|email|max:255',
            'supplier_address' => 'nullable|string|max:500',
            'supplier_pan' => 'nullable|string|digits:9',
            'purchase_date' => 'required|date',
            'location_id' => 'required|exists:locations,id',
            'notes' => 'nullable|string|max:1000',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.unit_price' => 'required|numeric|min:0',
            'items.*.batch_number' => 'nullable|string|max:100',
            'items.*.manufacturing_date' => 'nullable|date',
            'items.*.expiry_date' => 'nullable|date|after_or_equal:items.*.manufacturing_date',
        ]);

        // Verify location belongs to company
        $location = Location::where('id', $validated['location_id'])
            ->where('company_id', $request->user()->company_id)
            ->first();
        
        if (!$location) {
            return $this->errorResponse('Invalid location selected', 422);
        }

        $this->resolveSupplierForPurchase($request, $validated);
        $this->hydratePurchaseSupplierDetailsFromMaster($request, $validated);

        DB::beginTransaction();
        try {
            // Generate purchase number
            $lastPurchase = $request->user()->purchases()->orderBy('id', 'desc')->first();
            $nextNumber = $lastPurchase ? (intval(preg_replace('/[^0-9]/', '', $lastPurchase->purchase_number ?? '0')) + 1) : 1;
            $purchaseNumber = 'PUR-' . str_pad($nextNumber, 4, '0', STR_PAD_LEFT);

            $purchase = $request->user()->purchases()->create([
                'purchase_number' => $purchaseNumber,
                'location_id' => $validated['location_id'],
                'supplier_id' => $validated['supplier_id'] ?? null,
                'supplier_name' => $validated['supplier_name'],
                'supplier_phone' => $validated['supplier_phone'] ?? null,
                'supplier_email' => $validated['supplier_email'] ?? null,
                'supplier_address' => $validated['supplier_address'] ?? null,
                'supplier_pan' => $validated['supplier_pan'] ?? null,
                'purchase_date' => $validated['purchase_date'],
                'notes' => $validated['notes'] ?? null,
            ]);

            // Create purchase items and product batches at the specified location
            foreach ($validated['items'] as $item) {
                $product = Product::find($item['product_id']);
                
                // Generate batch number if not provided
                $batchNumber = $item['batch_number'] ?? 'BATCH-' . $purchaseNumber . '-' . $product->id;
                
                // Create product batch at the specified location
                $batch = ProductBatch::create([
                    'company_id' => $request->user()->company_id,
                    'product_id' => $item['product_id'],
                    'location_id' => $validated['location_id'],
                    'batch_number' => $batchNumber,
                    'manufacturing_date' => $item['manufacturing_date'] ?? null,
                    'expiry_date' => $item['expiry_date'] ?? null,
                    'quantity' => $item['quantity'],
                    'purchase_price' => $item['unit_price'],
                ]);
                
                // Create purchase item linked to batch
                $purchase->items()->create([
                    'product_id' => $item['product_id'],
                    'batch_id' => $batch->id,
                    'product_name' => $product->name,
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                ]);

                // Update product total stock
                $product->increment('stock_quantity', $item['quantity']);
            }

            DB::commit();

            $purchase->load(['items.product', 'items.batch', 'location']);

            return $this->successResponse($purchase, 'Purchase recorded successfully', 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->errorResponse('Failed to record purchase: ' . $e->getMessage(), 500);
        }
    }

    public function show(Request $request, Purchase $purchase)
    {
        if ($purchase->company_id !== $request->user()->company_id) {
            return $this->errorResponse('Unauthorized', 403);
        }

        $purchase->load(['items.product', 'items.batch', 'location']);

        return $this->successResponse($purchase);
    }

    public function update(Request $request, Purchase $purchase)
    {
        if ($purchase->company_id !== $request->user()->company_id) {
            return $this->errorResponse('Unauthorized', 403);
        }

        $validated = $request->validate([
            'supplier_id' => [
                'nullable',
                \Illuminate\Validation\Rule::exists('suppliers', 'id')->where(fn ($q) => $q->where('company_id', $request->user()->company_id)),
            ],
            'supplier_name' => 'required|string|max:255',
            'supplier_phone' => 'nullable|string|max:20',
            'supplier_email' => 'nullable|email|max:255',
            'supplier_address' => 'nullable|string|max:500',
            'supplier_pan' => 'nullable|string|digits:9',
            'purchase_date' => 'required|date',
            'location_id' => 'required|exists:locations,id',
            'notes' => 'nullable|string|max:1000',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.unit_price' => 'required|numeric|min:0',
            'items.*.batch_number' => 'nullable|string|max:100',
            'items.*.manufacturing_date' => 'nullable|date',
            'items.*.expiry_date' => 'nullable|date|after_or_equal:items.*.manufacturing_date',
        ]);

        // Verify location belongs to company
        $location = Location::where('id', $validated['location_id'])
            ->where('company_id', $request->user()->company_id)
            ->first();
        
        if (!$location) {
            return $this->errorResponse('Invalid location selected', 422);
        }

        $this->resolveSupplierForPurchase($request, $validated);
        $this->hydratePurchaseSupplierDetailsFromMaster($request, $validated);

        DB::beginTransaction();
        try {
            // Revert old stock changes and delete old batches created by this purchase
            foreach ($purchase->items as $oldItem) {
                if ($oldItem->product) {
                    $oldItem->product->decrement('stock_quantity', $oldItem->quantity);
                }
                // Delete the batch if it was created for this purchase
                if ($oldItem->batch_id) {
                    ProductBatch::where('id', $oldItem->batch_id)->delete();
                }
            }

            $purchase->update([
                'location_id' => $validated['location_id'],
                'supplier_id' => $validated['supplier_id'] ?? null,
                'supplier_name' => $validated['supplier_name'],
                'supplier_phone' => $validated['supplier_phone'] ?? null,
                'supplier_email' => $validated['supplier_email'] ?? null,
                'supplier_address' => $validated['supplier_address'] ?? null,
                'supplier_pan' => $validated['supplier_pan'] ?? null,
                'purchase_date' => $validated['purchase_date'],
                'notes' => $validated['notes'] ?? null,
            ]);

            // Delete old items
            $purchase->items()->delete();

            // Create new purchase items and product batches
            foreach ($validated['items'] as $item) {
                $product = Product::find($item['product_id']);
                
                // Generate batch number if not provided
                $batchNumber = $item['batch_number'] ?? 'BATCH-' . $purchase->purchase_number . '-' . $product->id;
                
                // Create product batch at the specified location
                $batch = ProductBatch::create([
                    'company_id' => $request->user()->company_id,
                    'product_id' => $item['product_id'],
                    'location_id' => $validated['location_id'],
                    'batch_number' => $batchNumber,
                    'manufacturing_date' => $item['manufacturing_date'] ?? null,
                    'expiry_date' => $item['expiry_date'] ?? null,
                    'quantity' => $item['quantity'],
                    'purchase_price' => $item['unit_price'],
                ]);
                
                // Create purchase item linked to batch
                $purchase->items()->create([
                    'product_id' => $item['product_id'],
                    'batch_id' => $batch->id,
                    'product_name' => $product->name,
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                ]);

                // Update product stock
                $product->increment('stock_quantity', $item['quantity']);
            }

            DB::commit();

            $purchase->load(['items.product', 'items.batch', 'location']);

            return $this->successResponse($purchase, 'Purchase updated successfully');
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->errorResponse('Failed to update purchase: ' . $e->getMessage(), 500);
        }
    }

    public function destroy(Request $request, Purchase $purchase)
    {
        if ($purchase->company_id !== $request->user()->company_id) {
            return $this->errorResponse('Unauthorized', 403);
        }

        DB::beginTransaction();
        try {
            // Revert stock changes and delete batches
            foreach ($purchase->items as $item) {
                if ($item->product) {
                    $item->product->decrement('stock_quantity', $item->quantity);
                }
                // Delete the batch if it was created for this purchase
                if ($item->batch_id) {
                    ProductBatch::where('id', $item->batch_id)->delete();
                }
            }

            $purchase->delete();

            DB::commit();

            return $this->successResponse(null, 'Purchase deleted successfully');
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->errorResponse('Failed to delete purchase: ' . $e->getMessage(), 500);
        }
    }

    private function resolveSupplierForPurchase(Request $request, array &$validated): void
    {
        if (! empty($validated['supplier_id'])) {
            return;
        }

        $companyId = $request->user()->company_id;
        $name = trim($validated['supplier_name'] ?? '');

        if ($name === '') {
            return;
        }

        $phone = $validated['supplier_phone'] ?? null;

        $query = \App\Models\Supplier::where('company_id', $companyId)
            ->whereRaw('LOWER(name) = ?', [mb_strtolower($name)]);

        if (! empty($phone)) {
            $query->where('phone', $phone);
        }

        $supplier = $query->first();

        if (! $supplier) {
            $supplier = \App\Models\Supplier::create([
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

    private function hydratePurchaseSupplierDetailsFromMaster(Request $request, array &$validated): void
    {
        if (empty($validated['supplier_id'])) {
            return;
        }

        $supplier = \App\Models\Supplier::where('company_id', $request->user()->company_id)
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
}