<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\CategoryStockAdjustment;
use App\Models\CategoryStockAdjustmentItem;
use App\Models\Location;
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
            ->with(['category', 'location', 'items', 'creator']);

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

        $adjustments = $query->latest()->paginate(15)->withQueryString();

        $categories = ProductCategory::where('company_id', $companyId)
            ->whereNotNull('parent_id')
            ->orderBy('name')
            ->get();

        return view('category-stock-adjustments.index', compact('adjustments', 'categories'));
    }

    public function create(Request $request)
    {
        $companyId = auth()->user()->company_id;

        $type = $request->query('type', 'increase');
        $categories = ProductCategory::where('company_id', $companyId)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();
        $products = Product::where('company_id', $companyId)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();
        $locations = Location::where('company_id', $companyId)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('category-stock-adjustments.form', compact('type', 'categories', 'products', 'locations'));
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
            return back()->withInput()->withErrors([
                'category_id' => 'Invalid category selection.'
            ]);
        }

        if ($category->parent_id !== $majorCategory->id) {
            return back()->withInput()->withErrors([
                'category_id' => 'Subgroup must belong to the selected major category.'
            ]);
        }

        foreach ($validated['items'] as $index => $item) {
            $product = Product::where('company_id', $companyId)->find($item['product_id']);

            if (!$product || (int) $product->category_id !== (int) $category->id) {
                return back()->withInput()->withErrors([
                    "items.{$index}.product_id" => 'Product must belong to the selected subgroup.'
                ]);
            }

            if (!empty($item['batch_id'])) {
                $batch = ProductBatch::where('id', $item['batch_id'])
                    ->where('company_id', $companyId)
                    ->where('product_id', $product->id)
                    ->where('location_id', $validated['location_id'])
                    ->first();

                if (!$batch) {
                    return back()->withInput()->withErrors([
                        "items.{$index}.batch_id" => 'Selected batch does not match the chosen location.'
                    ]);
                }
            }
        }

        DB::transaction(function () use ($validated, $companyId) {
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
        });

        return redirect()->route('category-stock-adjustments.index')
            ->with('success', 'Category stock adjustment recorded successfully.');
    }

    public function show(CategoryStockAdjustment $categoryStockAdjustment)
    {
        $this->authorizeAccess($categoryStockAdjustment);

        $categoryStockAdjustment->load(['category', 'location', 'items.product', 'items.batch', 'creator']);

        return view('category-stock-adjustments.show', compact('categoryStockAdjustment'));
    }

    protected function authorizeAccess(CategoryStockAdjustment $categoryStockAdjustment)
    {
        if ($categoryStockAdjustment->company_id !== auth()->user()->company_id) {
            abort(403);
        }
    }
}
