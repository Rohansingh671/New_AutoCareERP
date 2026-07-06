<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ProductBatch;
use App\Models\StockTransfer;
use App\Models\StockTransferItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StockTransferController extends Controller
{
    /**
     * List stock transfers with filters.
     */
    public function index(Request $request)
    {
        $companyId = auth()->user()->company_id;

        $query = StockTransfer::where('company_id', $companyId)
            ->with(['fromLocation', 'toLocation', 'items.product', 'creator']);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('from_location_id')) {
            $query->where('from_location_id', $request->from_location_id);
        }
        if ($request->filled('to_location_id')) {
            $query->where('to_location_id', $request->to_location_id);
        }
        if ($request->filled('date_from')) {
            $query->whereDate('transfer_date', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('transfer_date', '<=', $request->date_to);
        }

        $transfers = $query->orderBy('created_at', 'desc')
            ->paginate($request->per_page ?? 15);

        return $this->successResponse($transfers);
    }

    /**
     * Create a stock transfer with items.
     */
    public function store(Request $request)
    {
        $companyId = auth()->user()->company_id;

        $validated = $request->validate([
            'from_location_id' => 'required|exists:locations,id',
            'to_location_id' => 'required|exists:locations,id|different:from_location_id',
            'transfer_date' => 'required|date',
            'notes' => 'nullable|string|max:1000',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.batch_id' => 'nullable|exists:product_batches,id',
            'items.*.quantity' => 'required|integer|min:1',
        ]);

        // Validate quantities don't exceed batch stock at from-location
        foreach ($validated['items'] as $index => $item) {
            if (!empty($item['batch_id'])) {
                $batch = ProductBatch::where('id', $item['batch_id'])
                    ->where('location_id', $validated['from_location_id'])
                    ->where('company_id', $companyId)
                    ->first();

                if (!$batch || $batch->quantity < $item['quantity']) {
                    return $this->errorResponse("Item #{$index}: quantity exceeds available batch stock.", 422);
                }
            }
        }

        $transfer = DB::transaction(function () use ($validated, $companyId) {
            $transfer = StockTransfer::create([
                'company_id' => $companyId,
                'transfer_number' => StockTransfer::generateNumber($companyId),
                'from_location_id' => $validated['from_location_id'],
                'to_location_id' => $validated['to_location_id'],
                'transfer_date' => $validated['transfer_date'],
                'status' => 'pending',
                'notes' => $validated['notes'] ?? null,
                'created_by' => auth()->id(),
            ]);

            foreach ($validated['items'] as $item) {
                StockTransferItem::create([
                    'stock_transfer_id' => $transfer->id,
                    'product_id' => $item['product_id'],
                    'batch_id' => $item['batch_id'] ?? null,
                    'quantity' => $item['quantity'],
                ]);
            }

            return $transfer;
        });

        return $this->successResponse(
            $transfer->load(['fromLocation', 'toLocation', 'items.product', 'creator']),
            'Stock transfer created successfully',
            201
        );
    }

    /**
     * Show a stock transfer.
     */
    public function show($id)
    {
        $companyId = auth()->user()->company_id;
        $transfer = StockTransfer::where('company_id', $companyId)
            ->with(['fromLocation', 'toLocation', 'items.product', 'items.batch', 'creator'])
            ->findOrFail($id);

        return $this->successResponse($transfer);
    }

    /**
     * Complete a pending stock transfer.
     */
    public function complete($id)
    {
        $companyId = auth()->user()->company_id;
        $stockTransfer = StockTransfer::where('company_id', $companyId)->findOrFail($id);

        if ($stockTransfer->status !== 'pending') {
            return $this->errorResponse('Only pending transfers can be completed.', 422);
        }

        DB::transaction(function () use ($stockTransfer, $companyId) {
            foreach ($stockTransfer->items as $item) {
                if ($item->batch_id) {
                    // Decrement from-location batch quantity
                    $fromBatch = ProductBatch::where('id', $item->batch_id)
                        ->where('location_id', $stockTransfer->from_location_id)
                        ->first();

                    if ($fromBatch) {
                        $fromBatch->decrement('quantity', $item->quantity);
                    }

                    // Increment/create to-location batch
                    $toBatch = ProductBatch::where('product_id', $item->product_id)
                        ->where('batch_number', $fromBatch->batch_number ?? null)
                        ->where('location_id', $stockTransfer->to_location_id)
                        ->where('company_id', $companyId)
                        ->first();

                    if ($toBatch) {
                        $toBatch->increment('quantity', $item->quantity);
                    } else {
                        ProductBatch::create([
                            'company_id' => $companyId,
                            'product_id' => $item->product_id,
                            'batch_number' => $fromBatch->batch_number ?? null,
                            'manufacturing_date' => $fromBatch->manufacturing_date ?? null,
                            'expiry_date' => $fromBatch->expiry_date ?? null,
                            'quantity' => $item->quantity,
                            'purchase_price' => $fromBatch->purchase_price ?? 0,
                            'location_id' => $stockTransfer->to_location_id,
                        ]);
                    }
                }
            }

            $stockTransfer->update(['status' => 'completed']);
        });

        return $this->successResponse(
            $stockTransfer->fresh()->load(['fromLocation', 'toLocation', 'items.product', 'creator']),
            'Stock transfer completed successfully'
        );
    }

    /**
     * Cancel a pending stock transfer.
     */
    public function cancel($id)
    {
        $companyId = auth()->user()->company_id;
        $stockTransfer = StockTransfer::where('company_id', $companyId)->findOrFail($id);

        if ($stockTransfer->status !== 'pending') {
            return $this->errorResponse('Only pending transfers can be cancelled.', 422);
        }

        $stockTransfer->update(['status' => 'cancelled']);

        return $this->successResponse($stockTransfer, 'Stock transfer cancelled');
    }

    /**
     * Get available batches at a specific location.
     * Used when creating stock transfers to see what batches can be transferred from a location.
     */
    public function getBatchesAtLocation(Request $request)
    {
        $companyId = auth()->user()->company_id;

        $validated = $request->validate([
            'location_id' => 'required|exists:locations,id',
            'product_id' => 'nullable|exists:products,id',
        ]);

        $query = ProductBatch::where('company_id', $companyId)
            ->where('location_id', $validated['location_id'])
            ->where('quantity', '>', 0)
            ->with(['product:id,name,sku', 'location:id,name']);

        if (!empty($validated['product_id'])) {
            $query->where('product_id', $validated['product_id']);
        }

        $batches = $query->orderBy('created_at', 'desc')
            ->paginate($request->per_page ?? 50);

        return $this->successResponse($batches);
    }
}
