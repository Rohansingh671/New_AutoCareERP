<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Bill;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;

class BillController extends Controller
{
    public function index(Request $request)
    {
        $query = $request->user()->bills()->with('items');

        // Search
        if ($request->has('search') && $request->search) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('bill_number', 'like', '%' . $search . '%')
                    ->orWhere('customer_name', 'like', '%' . $search . '%');
            });
        }

        // Filter by status
        if ($request->has('status') && $request->status) {
            $query->where('status', $request->status);
        }

        // Filter by date range
        if ($request->has('from_date') && $request->from_date) {
            $query->whereDate('bill_date', '>=', $request->from_date);
        }
        if ($request->has('to_date') && $request->to_date) {
            $query->whereDate('bill_date', '<=', $request->to_date);
        }

        $bills = $query->orderBy('created_at', 'desc')
            ->paginate($request->per_page ?? 15);

        return $this->successResponse($bills);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'customer_name' => 'required|string|max:255',
            'customer_address' => 'nullable|string|max:500',
            'customer_phone' => 'nullable|string|max:20',
            'customer_pan' => 'nullable|string|max:50',
            'customer_tax_number' => 'nullable|string|max:100',
            'billing_name' => 'nullable|string|max:255',
            'is_personal_billing' => 'nullable|boolean',
            'bill_date' => 'required|date',
            'due_date' => 'nullable|date',
            'discount_amount' => 'nullable|numeric|min:0',
            'status' => 'nullable|in:Pending,Paid,Overdue',
            'notes' => 'nullable|string|max:1000',
            'items' => 'required|array|min:1',
            'items.*.product_name' => 'required|string|max:255',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.unit_price' => 'required|numeric|min:0',
        ]);

        // Generate bill number
        $lastBill = $request->user()->bills()->orderBy('id', 'desc')->first();
        $nextNumber = $lastBill ? (intval(preg_replace('/[^0-9]/', '', $lastBill->bill_number)) + 1) : 1;
        $billNumber = 'HG' . str_pad($nextNumber, 4, '0', STR_PAD_LEFT);

        $bill = $request->user()->bills()->create([
            'bill_number' => $billNumber,
            'customer_name' => $validated['customer_name'],
            'billing_name' => $validated['billing_name'] ?? null,
            'customer_address' => $validated['customer_address'] ?? null,
            'customer_phone' => $validated['customer_phone'] ?? null,
            'customer_pan' => $validated['customer_pan'] ?? null,
            'customer_tax_number' => $validated['customer_tax_number'] ?? null,
            'is_personal_billing' => $request->boolean('is_personal_billing'),
            'bill_date' => $validated['bill_date'],
            'due_date' => $validated['due_date'] ?? null,
            'discount_amount' => $validated['discount_amount'] ?? 0,
            'status' => $validated['status'] ?? 'Pending',
            'notes' => $validated['notes'] ?? null,
        ]);

        // Create bill items
        foreach ($validated['items'] as $item) {
            $bill->items()->create([
                'product_name' => $item['product_name'],
                'quantity' => $item['quantity'],
                'unit_price' => $item['unit_price'],
            ]);
        }

        $bill->load(['items.product.category']);

        return $this->successResponse($bill, 'Bill created successfully', 201);
    }

    public function show(Request $request, Bill $bill)
    {
        if ($bill->company_id !== $request->user()->company_id) {
            return $this->errorResponse('Unauthorized', 403);
        }

        $bill->load('items');

        return $this->successResponse($bill);
    }

    public function update(Request $request, Bill $bill)
    {
        if ($bill->company_id !== $request->user()->company_id) {
            return $this->errorResponse('Unauthorized', 403);
        }

        // IRD: Locked bills cannot be edited
        if ($bill->is_locked) {
            return $this->errorResponse('This bill is locked and cannot be edited. Create a Credit Note instead.', 403);
        }

        $validated = $request->validate([
            'customer_name' => 'required|string|max:255',
            'customer_address' => 'nullable|string|max:500',
            'customer_phone' => 'nullable|string|max:20',
            'customer_pan' => 'nullable|string|max:50',
            'customer_tax_number' => 'nullable|string|max:100',
            'billing_name' => 'nullable|string|max:255',
            'is_personal_billing' => 'nullable|boolean',
            'bill_date' => 'required|date',
            'due_date' => 'nullable|date',
            'discount_amount' => 'nullable|numeric|min:0',
            'status' => 'nullable|in:Pending,Paid,Overdue',
            'notes' => 'nullable|string|max:1000',
            'items' => 'required|array|min:1',
            'items.*.product_name' => 'required|string|max:255',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.unit_price' => 'required|numeric|min:0',
        ]);

        $bill->update([
            'customer_name' => $validated['customer_name'],
            'billing_name' => $validated['billing_name'] ?? null,
            'customer_address' => $validated['customer_address'] ?? null,
            'customer_phone' => $validated['customer_phone'] ?? null,
            'customer_pan' => $validated['customer_pan'] ?? null,
            'customer_tax_number' => $validated['customer_tax_number'] ?? null,
            'is_personal_billing' => $request->boolean('is_personal_billing'),
            'bill_date' => $validated['bill_date'],
            'due_date' => $validated['due_date'] ?? null,
            'discount_amount' => $validated['discount_amount'] ?? 0,
            'status' => $validated['status'] ?? 'Pending',
            'notes' => $validated['notes'] ?? null,
        ]);

        // Update bill items
        $bill->items()->delete();
        foreach ($validated['items'] as $item) {
            $bill->items()->create([
                'product_name' => $item['product_name'],
                'quantity' => $item['quantity'],
                'unit_price' => $item['unit_price'],
            ]);
        }

        $bill->load('items');

        return $this->successResponse($bill, 'Bill updated successfully');
    }

    public function destroy(Request $request, Bill $bill)
    {
        if ($bill->company_id !== $request->user()->company_id) {
            return $this->errorResponse('Unauthorized', 403);
        }

        // IRD: Locked/printed bills cannot be deleted
        if ($bill->is_locked) {
            return $this->errorResponse('This bill is locked and cannot be deleted. Create a Credit Note instead.', 403);
        }

        $bill->delete();

        return $this->successResponse(null, 'Bill deleted successfully');
    }

    public function updateStatus(Request $request, Bill $bill)
    {
        if ($bill->company_id !== $request->user()->company_id) {
            return $this->errorResponse('Unauthorized', 403);
        }

        $validated = $request->validate([
            'status' => 'required|in:Pending,Paid,Overdue',
        ]);

        $bill->update(['status' => $validated['status']]);

        return $this->successResponse($bill, 'Bill status updated successfully');
    }

    public function generatePdf(Request $request, Bill $bill)
    {
        if ($bill->company_id !== $request->user()->company_id) {
            return $this->errorResponse('Unauthorized', 403);
        }

        $bill->load('items');
        $company = $request->user()->company;

        // IRD: Increment print count and lock on first print
        $bill->increment('print_count');
        if (!$bill->is_locked) {
            $bill->update(['is_locked' => true, 'locked_at' => now()]);
        }

        $pdf = PDF::loadView('pdf.bill', [
            'bill' => $bill,
            'company' => $company,
        ]);

        $safeNumber = str_replace(['/', '\\'], '-', $bill->bill_number);
        return $pdf->download('Invoice-' . $safeNumber . '.pdf');
    }

    public function getNextInvoiceNumber(Request $request)
    {
        $lastBill = $request->user()->bills()->orderBy('id', 'desc')->first();
        $nextNumber = $lastBill ? (intval(preg_replace('/[^0-9]/', '', $lastBill->bill_number)) + 1) : 1;
        $invoiceNumber = 'HG' . str_pad($nextNumber, 4, '0', STR_PAD_LEFT);

        return $this->successResponse(['invoiceNumber' => $invoiceNumber]);
    }
}
