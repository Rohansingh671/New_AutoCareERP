<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Location;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\StockAdjustment;
use App\Models\StockAdjustmentItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StockAdjustmentController extends Controller
{
    public function index(Request $request)
    {
        $companyId = auth()->user()->company_id;

        $query = StockAdjustment::where('company_id', $companyId)
            ->with(['items', 'creator']);

        if ($request->type) {
            $query->where('type', $request->type);
        }
        if ($request->date_from) {
            $query->whereDate('adjustment_date', '>=', $request->date_from);
        }
        if ($request->date_to) {
            $query->whereDate('adjustment_date', '<=', $request->date_to);
        }

        $adjustments = $query->latest()->paginate(15)->withQueryString();

        return view('stock-adjustments.index', compact('adjustments'));
    }

    public function create(Request $request)
    {
        $companyId = auth()->user()->company_id;

        $type = $request->query('type', 'increase');
        $products = Product::where('company_id', $companyId)->where('is_active', true)->get();
        $locations = Location::where('company_id', $companyId)->where('is_active', true)->get();

        return view('stock-adjustments.form', compact('type', 'products', 'locations'));
    }

    public function store(Request $request)
    {
        $companyId = auth()->user()->company_id;

        $validated = $request->validate([
            'type' => 'required|in:increase,decrease,write_off,stock_take',
            'adjustment_date' => 'required|date',
            'reason' => 'required|string|max:1000',
            'reference' => 'nullable|string|max:255',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.batch_id' => 'nullable|exists:product_batches,id',
            'items.*.current_quantity' => 'required|integer|min:0',
            'items.*.adjusted_quantity' => 'required|integer|min:0',
        ]);

        DB::transaction(function () use ($validated, $companyId) {
            $adjustment = StockAdjustment::create([
                'company_id' => $companyId,
                'adjustment_number' => StockAdjustment::generateNumber($companyId),
                'adjustment_date' => $validated['adjustment_date'],
                'type' => $validated['type'],
                'reason' => $validated['reason'],
                'reference' => $validated['reference'] ?? null,
                'created_by' => auth()->id(),
            ]);

            foreach ($validated['items'] as $item) {
                $difference = $item['adjusted_quantity'] - $item['current_quantity'];

                StockAdjustmentItem::create([
                    'stock_adjustment_id' => $adjustment->id,
                    'product_id' => $item['product_id'],
                    'batch_id' => $item['batch_id'] ?? null,
                    'current_quantity' => $item['current_quantity'],
                    'adjusted_quantity' => $item['adjusted_quantity'],
                    'difference' => $difference,
                ]);

                // Update product stock_quantity
                $product = Product::find($item['product_id']);
                if ($product) {
                    $product->increment('stock_quantity', $difference);
                }

                // Update batch quantity if applicable
                if (!empty($item['batch_id'])) {
                    $batch = ProductBatch::find($item['batch_id']);
                    if ($batch) {
                        $batch->increment('quantity', $difference);
                    }
                }
            }
        });

        return redirect()->route('stock-adjustments.index')
            ->with('success', 'Stock adjustment created successfully.');
    }

    public function show(StockAdjustment $stockAdjustment)
    {
        $this->authorizeAccess($stockAdjustment);

        $stockAdjustment->load(['items.product', 'items.batch', 'creator']);

        return view('stock-adjustments.show', compact('stockAdjustment'));
    }

    protected function authorizeAccess(StockAdjustment $stockAdjustment)
    {
        if ($stockAdjustment->company_id !== auth()->user()->company_id) {
            abort(403);
        }
    }
}
