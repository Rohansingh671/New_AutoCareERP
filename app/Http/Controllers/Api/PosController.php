<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Bill;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PosController extends Controller
{
    /**
     * Search products by name/sku/barcode, returns with stock info.
     */
    public function searchProducts(Request $request)
    {
        $companyId = auth()->user()->company_id;
        $search = $request->search;

        $products = Product::where('company_id', $companyId)
            ->where('is_active', true)
            ->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('sku', 'like', "%{$search}%")
                  ->orWhere('barcode', 'like', "%{$search}%");
            })
            ->with('category')
            ->limit(20)
            ->get();

        return $this->successResponse($products);
    }

    /**
     * Create a quick sale (bill) via POS.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'customer_name' => 'nullable|string|max:255',
            'customer_phone' => 'nullable|string|max:20',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.product_name' => 'required|string',
            'items.*.quantity' => 'required|numeric|min:1',
            'items.*.unit_price' => 'required|numeric|min:0',
            'items.*.tax_rate' => 'required|numeric|min:0',
            'items.*.total' => 'required|numeric|min:0',
            'subtotal' => 'required|numeric|min:0',
            'tax_amount' => 'required|numeric|min:0',
            'discount_amount' => 'nullable|numeric|min:0',
            'total_amount' => 'required|numeric|min:0',
            'paid_amount' => 'required|numeric|min:0',
            'payment_method' => 'required|in:cash,card,mobile',
        ]);

        $companyId = auth()->user()->company_id;

        $bill = DB::transaction(function () use ($validated, $companyId) {
            // Generate bill number
            $lastBill = Bill::where('company_id', $companyId)
                ->where('bill_number', 'like', 'POS-%')
                ->latest('id')
                ->first();
            $nextNum = $lastBill ? intval(substr($lastBill->bill_number, -5)) + 1 : 1;
            $billNumber = 'POS-' . str_pad($nextNum, 5, '0', STR_PAD_LEFT);

            $bill = Bill::create([
                'company_id' => $companyId,
                'bill_number' => $billNumber,
                'customer_name' => $validated['customer_name'] ?? 'Walk-in Customer',
                'customer_phone' => $validated['customer_phone'] ?? null,
                'bill_date' => now()->toDateString(),
                'due_date' => now()->toDateString(),
                'subtotal' => $validated['subtotal'],
                'tax_amount' => $validated['tax_amount'],
                'discount_amount' => $validated['discount_amount'] ?? 0,
                'total_amount' => $validated['total_amount'],
                'paid_amount' => $validated['paid_amount'],
                'payment_status' => $validated['paid_amount'] >= $validated['total_amount'] ? 'paid' : 'partial',
                'status' => 'active',
                'notes' => 'POS Sale - ' . ucfirst($validated['payment_method']),
            ]);

            foreach ($validated['items'] as $item) {
                $bill->items()->create([
                    'product_id' => $item['product_id'],
                    'product_name' => $item['product_name'],
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'tax_rate' => $item['tax_rate'],
                    'total' => $item['total'],
                ]);

                // Decrement stock
                Product::where('id', $item['product_id'])
                    ->decrement('stock_quantity', $item['quantity']);
            }

            return $bill;
        });

        // Auto-create journal entry
        try {
            \App\Services\AccountingService::createSalesJournal($bill);
        } catch (\Exception $e) {
            // Silently continue - accounting integration is optional
        }

        return $this->successResponse($bill->load('items'), 'Sale completed successfully', 201);
    }
}
