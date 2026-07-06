<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Quotation;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;

class QuotationController extends Controller
{
    public function index(Request $request)
    {
        $query = $request->user()->quotations()->with('items');

        // Search
        if ($request->has('search') && $request->search) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('quotation_number', 'like', '%' . $search . '%')
                    ->orWhere('customer_name', 'like', '%' . $search . '%');
            });
        }

        // Filter by date range
        if ($request->has('from_date') && $request->from_date) {
            $query->whereDate('quotation_date', '>=', $request->from_date);
        }
        if ($request->has('to_date') && $request->to_date) {
            $query->whereDate('quotation_date', '<=', $request->to_date);
        }

        $quotations = $query->orderBy('created_at', 'desc')
            ->paginate($request->per_page ?? 15);

        return $this->successResponse($quotations);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'customer_name' => 'required|string|max:255',
            'customer_address' => 'nullable|string|max:500',
            'customer_phone' => 'nullable|string|max:20',
            'customer_pan' => 'nullable|string|max:50',
            'quotation_date' => 'required|date',
            'notes' => 'nullable|string|max:1000',
            'items' => 'required|array|min:1',
            'items.*.product_name' => 'required|string|max:255',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.unit_price' => 'required|numeric|min:0',
        ]);

        // Generate quotation number
        $lastQuotation = $request->user()->quotations()->orderBy('id', 'desc')->first();
        $nextNumber = $lastQuotation ? (intval(preg_replace('/[^0-9]/', '', $lastQuotation->quotation_number)) + 1) : 1;
        $quotationNumber = 'QN-' . str_pad($nextNumber, 4, '0', STR_PAD_LEFT);

        $quotation = $request->user()->quotations()->create([
            'quotation_number' => $quotationNumber,
            'customer_name' => $validated['customer_name'],
            'customer_address' => $validated['customer_address'] ?? null,
            'customer_phone' => $validated['customer_phone'] ?? null,
            'customer_pan' => $validated['customer_pan'] ?? null,
            'quotation_date' => $validated['quotation_date'],
            'notes' => $validated['notes'] ?? null,
        ]);

        // Create quotation items
        foreach ($validated['items'] as $item) {
            $quotation->items()->create([
                'product_name' => $item['product_name'],
                'quantity' => $item['quantity'],
                'unit_price' => $item['unit_price'],
            ]);
        }

        $quotation->load('items');

        return $this->successResponse($quotation, 'Quotation created successfully', 201);
    }

    public function show(Request $request, Quotation $quotation)
    {
        if ($quotation->company_id !== $request->user()->company_id) {
            return $this->errorResponse('Unauthorized', 403);
        }

        $quotation->load('items');

        return $this->successResponse($quotation);
    }

    public function update(Request $request, Quotation $quotation)
    {
        if ($quotation->company_id !== $request->user()->company_id) {
            return $this->errorResponse('Unauthorized', 403);
        }

        $validated = $request->validate([
            'customer_name' => 'required|string|max:255',
            'customer_address' => 'nullable|string|max:500',
            'customer_phone' => 'nullable|string|max:20',
            'customer_pan' => 'nullable|string|max:50',
            'quotation_date' => 'required|date',
            'notes' => 'nullable|string|max:1000',
            'items' => 'required|array|min:1',
            'items.*.product_name' => 'required|string|max:255',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.unit_price' => 'required|numeric|min:0',
        ]);

        $quotation->update([
            'customer_name' => $validated['customer_name'],
            'customer_address' => $validated['customer_address'] ?? null,
            'customer_phone' => $validated['customer_phone'] ?? null,
            'customer_pan' => $validated['customer_pan'] ?? null,
            'quotation_date' => $validated['quotation_date'],
            'notes' => $validated['notes'] ?? null,
        ]);

        // Update quotation items
        $quotation->items()->delete();
        foreach ($validated['items'] as $item) {
            $quotation->items()->create([
                'product_name' => $item['product_name'],
                'quantity' => $item['quantity'],
                'unit_price' => $item['unit_price'],
            ]);
        }

        $quotation->load('items');

        return $this->successResponse($quotation, 'Quotation updated successfully');
    }

    public function destroy(Request $request, Quotation $quotation)
    {
        if ($quotation->company_id !== $request->user()->company_id) {
            return $this->errorResponse('Unauthorized', 403);
        }

        $quotation->delete();

        return $this->successResponse(null, 'Quotation deleted successfully');
    }

    public function generatePdf(Request $request, Quotation $quotation)
    {
        if ($quotation->company_id !== $request->user()->company_id) {
            return $this->errorResponse('Unauthorized', 403);
        }

        $quotation->load('items');
        $company = $request->user()->company;

        $pdf = PDF::loadView('pdf.quotation', [
            'quotation' => $quotation,
            'company' => $company,
        ]);

        return $pdf->download('Quotation-' . $quotation->quotation_number . '.pdf');
    }

    public function getNextQuotationNumber(Request $request)
    {
        $lastQuotation = $request->user()->quotations()->orderBy('id', 'desc')->first();
        $nextNumber = $lastQuotation ? (intval(preg_replace('/[^0-9]/', '', $lastQuotation->quotation_number)) + 1) : 1;
        $quotationNumber = 'QN-' . str_pad($nextNumber, 4, '0', STR_PAD_LEFT);

        return $this->successResponse(['quotationNumber' => $quotationNumber]);
    }

    public function convertToBill(Request $request, Quotation $quotation)
    {
        if ($quotation->company_id !== $request->user()->company_id) {
            return $this->errorResponse('Unauthorized', 403);
        }

        $quotation->load('items');

        // Generate bill number
        $lastBill = $request->user()->bills()->orderBy('id', 'desc')->first();
        $nextNumber = $lastBill ? (intval(preg_replace('/[^0-9]/', '', $lastBill->bill_number)) + 1) : 1;
        $billNumber = 'HG' . str_pad($nextNumber, 4, '0', STR_PAD_LEFT);

        $bill = $request->user()->bills()->create([
            'bill_number' => $billNumber,
            'customer_name' => $quotation->customer_name,
            'customer_address' => $quotation->customer_address,
            'customer_phone' => $quotation->customer_phone,
            'customer_pan' => $quotation->customer_pan,
            'bill_date' => now(),
            'due_date' => now()->addDays(30),
            'discount_amount' => 0,
            'status' => 'Pending',
            'notes' => $quotation->notes,
        ]);

        // Copy quotation items to bill
        foreach ($quotation->items as $item) {
            $bill->items()->create([
                'product_name' => $item->product_name,
                'quantity' => $item->quantity,
                'unit_price' => $item->unit_price,
            ]);
        }

        $bill->load('items');

        return $this->successResponse($bill, 'Quotation converted to bill successfully');
    }
}
