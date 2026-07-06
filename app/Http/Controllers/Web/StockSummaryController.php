<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\BillItem;
use App\Models\PurchaseItem;
use App\Models\StockAdjustment;
use App\Models\StockAdjustmentItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;

class StockSummaryController extends Controller
{
    public function index(Request $request)
    {
        $companyId = auth()->user()->company_id;
        $fromDate = $request->from_date ? Carbon::parse($request->from_date) : now()->startOfMonth();
        $toDate = $request->to_date ? Carbon::parse($request->to_date) : now();
        $categoryId = $request->category_id;

        // Get categories for filter
        $categories = ProductCategory::where('company_id', $companyId)
            ->orderBy('name')
            ->get();

        // Build product query
        $productQuery = Product::where('company_id', $companyId)
            ->where('is_active', true)
            ->with('category');

        if ($categoryId) {
            $productQuery->where('category_id', $categoryId);
        }

        $products = $productQuery->orderBy('name')->get();

        // Calculate movements for each product
        $stockData = $products->map(function ($product) use ($companyId, $fromDate, $toDate) {
            return $this->calculateProductMovement($product, $companyId, $fromDate, $toDate);
        });

        // Summary statistics
        $totalItems = $stockData->count();
        $totalStockValue = $stockData->sum('closing_value');
        $lowStockCount = $stockData->filter(fn($p) => $p['closing'] <= $p['min_stock'] && $p['min_stock'] > 0)->count();
        $outOfStockCount = $stockData->filter(fn($p) => $p['closing'] <= 0)->count();

        return view('reports.stock-summary', compact(
            'stockData',
            'categories',
            'categoryId',
            'fromDate',
            'toDate',
            'totalItems',
            'totalStockValue',
            'lowStockCount',
            'outOfStockCount'
        ));
    }

    public function productDetail(Request $request, Product $product)
    {
        $companyId = auth()->user()->company_id;

        // Authorize access
        if ($product->company_id !== $companyId) {
            abort(403);
        }

        $fromDate = $request->from_date ? Carbon::parse($request->from_date) : now()->startOfMonth();
        $toDate = $request->to_date ? Carbon::parse($request->to_date) : now();

        // Get detailed movements
        $movements = $this->getProductMovementDetails($product, $fromDate, $toDate);
        $summary = $this->calculateProductMovement($product, $companyId, $fromDate, $toDate);

        return view('reports.stock-detail', compact(
            'product',
            'movements',
            'summary',
            'fromDate',
            'toDate'
        ));
    }

    public function pdf(Request $request)
    {
        $companyId = auth()->user()->company_id;
        $company = auth()->user()->getCompany();
        $fromDate = $request->from_date ? Carbon::parse($request->from_date) : now()->startOfMonth();
        $toDate = $request->to_date ? Carbon::parse($request->to_date) : now();
        $categoryId = $request->category_id;

        $productQuery = Product::where('company_id', $companyId)
            ->where('is_active', true)
            ->with('category');

        if ($categoryId) {
            $productQuery->where('category_id', $categoryId);
        }

        $products = $productQuery->orderBy('name')->get();

        $stockData = $products->map(function ($product) use ($companyId, $fromDate, $toDate) {
            return $this->calculateProductMovement($product, $companyId, $fromDate, $toDate);
        });

        $totalItems = $stockData->count();
        $totalStockValue = $stockData->sum('closing_value');
        $lowStockCount = $stockData->filter(fn($p) => $p['closing'] <= $p['min_stock'] && $p['min_stock'] > 0)->count();
        $outOfStockCount = $stockData->filter(fn($p) => $p['closing'] <= 0)->count();

        $pdf = Pdf::loadView('pdf.stock-summary', compact(
            'company',
            'stockData',
            'fromDate',
            'toDate',
            'totalItems',
            'totalStockValue',
            'lowStockCount',
            'outOfStockCount'
        ));

        $filename = "Stock-Summary-{$fromDate->toDateString()}-to-{$toDate->toDateString()}.pdf";
        return $pdf->download($filename);
    }

    private function calculateProductMovement(Product $product, $companyId, $fromDate, $toDate)
    {
        // Calculate purchases in period
        $purchasesIn = DB::table('purchase_items')
            ->join('purchases', 'purchase_items.purchase_id', '=', 'purchases.id')
            ->where('purchases.company_id', $companyId)
            ->where('purchase_items.product_id', $product->id)
            ->whereBetween('purchases.purchase_date', [$fromDate, $toDate])
            ->sum('purchase_items.quantity') ?? 0;

        // Calculate sales in period
        $salesOut = DB::table('bill_items')
            ->join('bills', 'bill_items.bill_id', '=', 'bills.id')
            ->where('bills.company_id', $companyId)
            ->where('bill_items.product_id', $product->id)
            ->whereBetween('bills.bill_date', [$fromDate, $toDate])
            ->sum('bill_items.quantity') ?? 0;

        // Calculate adjustments in period (positive = increase, negative = decrease)
        $adjustments = DB::table('stock_adjustment_items')
            ->join('stock_adjustments', 'stock_adjustment_items.stock_adjustment_id', '=', 'stock_adjustments.id')
            ->where('stock_adjustments.company_id', $companyId)
            ->where('stock_adjustment_items.product_id', $product->id)
            ->whereBetween('stock_adjustments.adjustment_date', [$fromDate, $toDate])
            ->sum('stock_adjustment_items.difference') ?? 0;

        // Calculate purchases before period (for opening stock calculation)
        $purchasesBeforePeriod = DB::table('purchase_items')
            ->join('purchases', 'purchase_items.purchase_id', '=', 'purchases.id')
            ->where('purchases.company_id', $companyId)
            ->where('purchase_items.product_id', $product->id)
            ->where('purchases.purchase_date', '<', $fromDate)
            ->sum('purchase_items.quantity') ?? 0;

        // Calculate sales before period
        $salesBeforePeriod = DB::table('bill_items')
            ->join('bills', 'bill_items.bill_id', '=', 'bills.id')
            ->where('bills.company_id', $companyId)
            ->where('bill_items.product_id', $product->id)
            ->where('bills.bill_date', '<', $fromDate)
            ->sum('bill_items.quantity') ?? 0;

        // Calculate adjustments before period
        $adjustmentsBeforePeriod = DB::table('stock_adjustment_items')
            ->join('stock_adjustments', 'stock_adjustment_items.stock_adjustment_id', '=', 'stock_adjustments.id')
            ->where('stock_adjustments.company_id', $companyId)
            ->where('stock_adjustment_items.product_id', $product->id)
            ->where('stock_adjustments.adjustment_date', '<', $fromDate)
            ->sum('stock_adjustment_items.difference') ?? 0;

        // Opening stock = Current stock - all movements since from_date + all movements before from_date
        // Actually, let's simplify: Opening = Closing - (Purchases - Sales + Adjustments in period)
        $currentStock = $product->stock_quantity;

        // Closing stock is calculated as: Opening + Purchases - Sales + Adjustments
        // So: Opening = Current - (purchases_after_period - sales_after_period + adjustments_after_period)
        // Where after_period means from toDate to now

        $purchasesAfterPeriod = DB::table('purchase_items')
            ->join('purchases', 'purchase_items.purchase_id', '=', 'purchases.id')
            ->where('purchases.company_id', $companyId)
            ->where('purchase_items.product_id', $product->id)
            ->where('purchases.purchase_date', '>', $toDate)
            ->sum('purchase_items.quantity') ?? 0;

        $salesAfterPeriod = DB::table('bill_items')
            ->join('bills', 'bill_items.bill_id', '=', 'bills.id')
            ->where('bills.company_id', $companyId)
            ->where('bill_items.product_id', $product->id)
            ->where('bills.bill_date', '>', $toDate)
            ->sum('bill_items.quantity') ?? 0;

        $adjustmentsAfterPeriod = DB::table('stock_adjustment_items')
            ->join('stock_adjustments', 'stock_adjustment_items.stock_adjustment_id', '=', 'stock_adjustments.id')
            ->where('stock_adjustments.company_id', $companyId)
            ->where('stock_adjustment_items.product_id', $product->id)
            ->where('stock_adjustments.adjustment_date', '>', $toDate)
            ->sum('stock_adjustment_items.difference') ?? 0;

        // Closing stock at end of period
        $closingStock = $currentStock - $purchasesAfterPeriod + $salesAfterPeriod - $adjustmentsAfterPeriod;

        // Opening stock at start of period
        $openingStock = $closingStock - $purchasesIn + $salesOut - $adjustments;

        return [
            'id' => $product->id,
            'name' => $product->name,
            'sku' => $product->sku,
            'category' => $product->category->name ?? 'Uncategorized',
            'unit' => $product->unit ?? 'pcs',
            'purchase_price' => $product->purchase_price,
            'opening' => max(0, $openingStock),
            'purchases' => $purchasesIn,
            'sales' => $salesOut,
            'adjustments' => $adjustments,
            'closing' => max(0, $closingStock),
            'closing_value' => max(0, $closingStock) * $product->purchase_price,
            'min_stock' => $product->min_stock_level ?? 0,
        ];
    }

    private function getProductMovementDetails(Product $product, $fromDate, $toDate)
    {
        $companyId = auth()->user()->company_id;
        $movements = collect();

        // Get purchases
        $purchases = DB::table('purchase_items')
            ->join('purchases', 'purchase_items.purchase_id', '=', 'purchases.id')
            ->where('purchases.company_id', $companyId)
            ->where('purchase_items.product_id', $product->id)
            ->whereBetween('purchases.purchase_date', [$fromDate, $toDate])
            ->select(
                'purchases.purchase_date as date',
                'purchases.purchase_number as reference',
                DB::raw("'Purchase' as type"),
                'purchase_items.quantity as qty_in',
                DB::raw('0 as qty_out'),
                'purchase_items.unit_price as rate'
            )
            ->get();

        $movements = $movements->merge($purchases);

        // Get sales
        $sales = DB::table('bill_items')
            ->join('bills', 'bill_items.bill_id', '=', 'bills.id')
            ->where('bills.company_id', $companyId)
            ->where('bill_items.product_id', $product->id)
            ->whereBetween('bills.bill_date', [$fromDate, $toDate])
            ->select(
                'bills.bill_date as date',
                'bills.bill_number as reference',
                DB::raw("'Sale' as type"),
                DB::raw('0 as qty_in'),
                'bill_items.quantity as qty_out',
                'bill_items.unit_price as rate'
            )
            ->get();

        $movements = $movements->merge($sales);

        // Get adjustments
        $adjustments = DB::table('stock_adjustment_items')
            ->join('stock_adjustments', 'stock_adjustment_items.stock_adjustment_id', '=', 'stock_adjustments.id')
            ->where('stock_adjustments.company_id', $companyId)
            ->where('stock_adjustment_items.product_id', $product->id)
            ->whereBetween('stock_adjustments.adjustment_date', [$fromDate, $toDate])
            ->select(
                'stock_adjustments.adjustment_date as date',
                'stock_adjustments.adjustment_number as reference',
                'stock_adjustments.type as type',
                DB::raw('CASE WHEN stock_adjustment_items.difference > 0 THEN stock_adjustment_items.difference ELSE 0 END as qty_in'),
                DB::raw('CASE WHEN stock_adjustment_items.difference < 0 THEN ABS(stock_adjustment_items.difference) ELSE 0 END as qty_out'),
                DB::raw('0 as rate')
            )
            ->get();

        $movements = $movements->merge($adjustments);

        // Sort by date
        return $movements->sortBy('date')->values();
    }
}
