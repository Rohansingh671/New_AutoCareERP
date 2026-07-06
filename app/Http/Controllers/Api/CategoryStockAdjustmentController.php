<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CategoryStockAdjustment;
use App\Models\CategoryStockAdjustmentItem;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\ProductCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CategoryStockAdjustmentController extends Controller
{
    public function index(Request $request)
    {
        $companyId = auth()->user()->company_id;

        $query = CategoryStockAdjustment::where('company_id', $companyId)
            ->with(['category', 'location', 'items.product', 'creator']);

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }
        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }
        if ($request->filled('date_from')) {
            $query->whereDate('adjustment_date', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('adjustment_date', '<=', $request->date_to);
        }

        $adjustments = $query->orderBy('created_at', 'desc')
            ->paginate($request->per_page ?? 15);

        return $this->successResponse($adjustments);
    }

    public function store(Request $request)
    {
        $companyId = auth()->user()->company_id;

        $validated = $request->validate([
            'major_category_id' => 'required|exists:product_categories,id',
            'category_id' => 'required|exists:product_categories,id',
            'location_id' => 'required|exists:locations,id',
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

        $majorCategory = ProductCategory::where('company_id', $companyId)
            ->find($validated['major_category_id']);
        $category = ProductCategory::where('company_id', $companyId)
            ->find($validated['category_id']);

        if (!$majorCategory || !$category) {
            return $this->errorResponse('Invalid category selection.', 422);
        }

        if ($category->parent_id !== $majorCategory->id) {
            return $this->errorResponse('Subgroup must belong to the selected major category.', 422);
        }

        foreach ($validated['items'] as $index => $item) {
            $product = Product::where('company_id', $companyId)->find($item['product_id']);

            if (!$product || (int) $product->category_id !== (int) $category->id) {
                return $this->errorResponse("Item #{$index}: product must belong to the subgroup.", 422);
            }

            if (!empty($item['batch_id'])) {
                $batch = ProductBatch::where('id', $item['batch_id'])
                    ->where('company_id', $companyId)
                    ->where('product_id', $product->id)
                    ->where('location_id', $validated['location_id'])
                    ->first();

                if (!$batch) {
                    return $this->errorResponse("Item #{$index}: batch does not match location.", 422);
                }
            }
        }

        $adjustment = DB::transaction(function () use ($validated, $companyId) {
            $adjustment = CategoryStockAdjustment::create([
                'company_id' => $companyId,
                'adjustment_number' => CategoryStockAdjustment::generateNumber($companyId),
                'category_id' => $validated['category_id'],
                'location_id' => $validated['location_id'],
                'adjustment_date' => $validated['adjustment_date'],
                'type' => $validated['type'],
                'reason' => $validated['reason'],
                'reference' => $validated['reference'] ?? null,
                'created_by' => auth()->id(),
            ]);

            foreach ($validated['items'] as $item) {
                $difference = $item['adjusted_quantity'] - $item['current_quantity'];

                CategoryStockAdjustmentItem::create([
                    'category_stock_adjustment_id' => $adjustment->id,
                    'product_id' => $item['product_id'],
                    'batch_id' => $item['batch_id'] ?? null,
                    'current_quantity' => $item['current_quantity'],
                    'adjusted_quantity' => $item['adjusted_quantity'],
                    'difference' => $difference,
                ]);
            }

            return $adjustment;
        });

        return $this->successResponse(
            $adjustment->load(['category', 'location', 'items.product', 'creator']),
            'Category stock adjustment recorded successfully',
            201
        );
    }

    public function show($id)
    {
        $companyId = auth()->user()->company_id;

        $adjustment = CategoryStockAdjustment::where('company_id', $companyId)
            ->with(['category', 'location', 'items.product', 'items.batch', 'creator'])
            ->findOrFail($id);

        return $this->successResponse($adjustment);
    }
}
