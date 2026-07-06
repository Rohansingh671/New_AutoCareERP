<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\CategoryStockTransfer;
use App\Models\CategoryStockTransferItem;
use App\Models\Location;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\ProductCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CategoryStockTransferController extends Controller
{
    public function index(Request $request)
    {
        $companyId = auth()->user()->company_id;

        $query = CategoryStockTransfer::where('company_id', $companyId)
            ->with([
                'majorCategory',
                'fromCategory',
                'toCategory',
                'fromLocation',
                'toLocation',
                'items',
                'creator',
            ]);

        if ($request->filled('major_category_id')) {
            $query->where('major_category_id', $request->major_category_id);
        }
        if ($request->filled('from_category_id')) {
            $query->where('from_category_id', $request->from_category_id);
        }
        if ($request->filled('to_category_id')) {
            $query->where('to_category_id', $request->to_category_id);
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

        $transfers = $query->latest()->paginate(15)->withQueryString();

        $majorCategories = ProductCategory::where('company_id', $companyId)
            ->whereHas('children')
            ->orderBy('name')
            ->get();
        $subCategories = ProductCategory::where('company_id', $companyId)
            ->whereNotNull('parent_id')
            ->orderBy('name')
            ->get();
        $locations = Location::where('company_id', $companyId)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('category-stock-transfers.index', compact(
            'transfers',
            'majorCategories',
            'subCategories',
            'locations'
        ));
    }

    public function create()
    {
        $companyId = auth()->user()->company_id;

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

        return view('category-stock-transfers.form', compact('categories', 'products', 'locations'));
    }

    public function store(Request $request)
    {
        $companyId = auth()->user()->company_id;

        $validated = $request->validate([
            'major_category_id' => 'required|exists:product_categories,id',
            'from_category_id' => 'required|exists:product_categories,id|different:to_category_id',
            'to_category_id' => 'required|exists:product_categories,id',
            'from_location_id' => 'required|exists:locations,id',
            'to_location_id' => 'required|exists:locations,id',
            'transfer_date' => 'required|date',
            'notes' => 'nullable|string|max:1000',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.batch_id' => 'nullable|exists:product_batches,id',
            'items.*.quantity' => 'required|integer|min:1',
        ]);

        $majorCategory = ProductCategory::where('company_id', $companyId)
            ->find($validated['major_category_id']);
        $fromCategory = ProductCategory::where('company_id', $companyId)
            ->find($validated['from_category_id']);
        $toCategory = ProductCategory::where('company_id', $companyId)
            ->find($validated['to_category_id']);

        if (!$majorCategory || !$fromCategory || !$toCategory) {
            return back()->withInput()->withErrors([
                'major_category_id' => 'Invalid category selection.'
            ]);
        }

        if ($fromCategory->parent_id !== $majorCategory->id || $toCategory->parent_id !== $majorCategory->id) {
            return back()->withInput()->withErrors([
                'from_category_id' => 'Both subcategories must belong to the selected major category.'
            ]);
        }

        foreach ($validated['items'] as $index => $item) {
            $product = Product::where('company_id', $companyId)->find($item['product_id']);

            if (!$product || (int) $product->category_id !== (int) $fromCategory->id) {
                return back()->withInput()->withErrors([
                    "items.{$index}.product_id" => 'Product must belong to the source subgroup.'
                ]);
            }

            if (!empty($item['batch_id'])) {
                $batch = ProductBatch::where('id', $item['batch_id'])
                    ->where('company_id', $companyId)
                    ->where('product_id', $product->id)
                    ->where('location_id', $validated['from_location_id'])
                    ->first();

                if (!$batch) {
                    return back()->withInput()->withErrors([
                        "items.{$index}.batch_id" => 'Selected batch does not match the source location.'
                    ]);
                }
            }
        }

        DB::transaction(function () use ($validated, $companyId) {
            $transfer = CategoryStockTransfer::create([
                'company_id' => $companyId,
                'transfer_number' => CategoryStockTransfer::generateNumber($companyId),
                'major_category_id' => $validated['major_category_id'],
                'from_category_id' => $validated['from_category_id'],
                'to_category_id' => $validated['to_category_id'],
                'from_location_id' => $validated['from_location_id'],
                'to_location_id' => $validated['to_location_id'],
                'transfer_date' => $validated['transfer_date'],
                'notes' => $validated['notes'] ?? null,
                'created_by' => auth()->id(),
            ]);

            foreach ($validated['items'] as $item) {
                CategoryStockTransferItem::create([
                    'category_stock_transfer_id' => $transfer->id,
                    'product_id' => $item['product_id'],
                    'batch_id' => $item['batch_id'] ?? null,
                    'quantity' => $item['quantity'],
                ]);
            }
        });

        return redirect()->route('category-stock-transfers.index')
            ->with('success', 'Category stock transfer recorded successfully.');
    }

    public function show(CategoryStockTransfer $categoryStockTransfer)
    {
        $this->authorizeAccess($categoryStockTransfer);

        $categoryStockTransfer->load([
            'majorCategory',
            'fromCategory',
            'toCategory',
            'fromLocation',
            'toLocation',
            'items.product',
            'items.batch',
            'creator',
        ]);

        return view('category-stock-transfers.show', compact('categoryStockTransfer'));
    }

    protected function authorizeAccess(CategoryStockTransfer $categoryStockTransfer)
    {
        if ($categoryStockTransfer->company_id !== auth()->user()->company_id) {
            abort(403);
        }
    }
}
