<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Location;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\StockTransfer;
use App\Models\StockTransferItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StockTransferController extends Controller
{
    public function index(Request $request)
    {
        $companyId = auth()->user()->company_id;

        $query = StockTransfer::where('company_id', $companyId)
            ->with(['fromLocation', 'toLocation', 'items', 'creator']);

        if ($request->status) {
            $query->where('status', $request->status);
        }
        if ($request->from_location_id) {
            $query->where('from_location_id', $request->from_location_id);
        }
        if ($request->to_location_id) {
            $query->where('to_location_id', $request->to_location_id);
        }
        if ($request->date_from) {
            $query->whereDate('transfer_date', '>=', $request->date_from);
        }
        if ($request->date_to) {
            $query->whereDate('transfer_date', '<=', $request->date_to);
        }

        $transfers = $query->latest()->paginate(15)->withQueryString();
        $locations = Location::where('company_id', $companyId)->where('is_active', true)->get();

        return view('stock-transfers.index', compact('transfers', 'locations'));
    }

    public function create()
    {
        $companyId = auth()->user()->company_id;

        $locations = Location::where('company_id', $companyId)->where('is_active', true)->get();
        $products = Product::where('company_id', $companyId)->where('is_active', true)->get();

        return view('stock-transfers.form', compact('locations', 'products'));
    }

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
            'items.*.quantity' => 'required|integer|min:1',
        ]);

        // Validate quantities don't exceed available stock at from-location
        foreach ($validated['items'] as $index => $item) {
            $availableQty = ProductBatch::where('product_id', $item['product_id'])
                ->where('location_id', $validated['from_location_id'])
                ->where('company_id', $companyId)
                ->where('quantity', '>', 0)
                ->sum('quantity');

            if ($availableQty < $item['quantity']) {
                $product = Product::find($item['product_id']);
                return back()->withInput()->withErrors([
                    "items.{$index}.quantity" => ($product->name ?? 'Product') . ': only ' . $availableQty . ' available at source location.'
                ]);
            }
        }

        DB::transaction(function () use ($validated, $companyId) {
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
                    'quantity' => $item['quantity'],
                ]);
            }
        });

        return redirect()->route('stock-transfers.index')
            ->with('success', 'Stock transfer created successfully.');
    }

    public function show(StockTransfer $stockTransfer)
    {
        $this->authorizeAccess($stockTransfer);

        $stockTransfer->load(['fromLocation', 'toLocation', 'items.product', 'creator']);

        return view('stock-transfers.show', compact('stockTransfer'));
    }

    public function complete(StockTransfer $stockTransfer)
    {
        $this->authorizeAccess($stockTransfer);

        if ($stockTransfer->status !== 'pending') {
            return back()->with('error', 'Only pending transfers can be completed.');
        }

        $companyId = auth()->user()->company_id;

        DB::transaction(function () use ($stockTransfer, $companyId) {
            foreach ($stockTransfer->items as $item) {
                $remainingQty = $item->quantity;

                // Deduct from source batches using FIFO (oldest first)
                $fromBatches = ProductBatch::where('product_id', $item->product_id)
                    ->where('location_id', $stockTransfer->from_location_id)
                    ->where('company_id', $companyId)
                    ->where('quantity', '>', 0)
                    ->orderBy('created_at', 'asc')
                    ->get();

                foreach ($fromBatches as $fromBatch) {
                    if ($remainingQty <= 0) break;

                    $deductQty = min($remainingQty, $fromBatch->quantity);
                    $fromBatch->decrement('quantity', $deductQty);

                    // Find or create matching batch at destination
                    $toBatch = ProductBatch::where('product_id', $item->product_id)
                        ->where('batch_number', $fromBatch->batch_number)
                        ->where('location_id', $stockTransfer->to_location_id)
                        ->where('company_id', $companyId)
                        ->first();

                    if ($toBatch) {
                        $toBatch->increment('quantity', $deductQty);
                    } else {
                        ProductBatch::create([
                            'company_id' => $companyId,
                            'product_id' => $item->product_id,
                            'batch_number' => $fromBatch->batch_number,
                            'manufacturing_date' => $fromBatch->manufacturing_date,
                            'expiry_date' => $fromBatch->expiry_date,
                            'quantity' => $deductQty,
                            'purchase_price' => $fromBatch->purchase_price,
                            'location_id' => $stockTransfer->to_location_id,
                        ]);
                    }

                    $remainingQty -= $deductQty;
                }
            }

            $stockTransfer->update(['status' => 'completed']);
        });

        return redirect()->route('stock-transfers.show', $stockTransfer)
            ->with('success', 'Stock transfer completed successfully.');
    }

    public function cancel(StockTransfer $stockTransfer)
    {
        $this->authorizeAccess($stockTransfer);

        if ($stockTransfer->status !== 'pending') {
            return back()->with('error', 'Only pending transfers can be cancelled.');
        }

        $stockTransfer->update(['status' => 'cancelled']);

        return redirect()->route('stock-transfers.show', $stockTransfer)
            ->with('success', 'Stock transfer cancelled.');
    }

    protected function authorizeAccess(StockTransfer $stockTransfer)
    {
        if ($stockTransfer->company_id !== auth()->user()->company_id) {
            abort(403);
        }
    }
}
