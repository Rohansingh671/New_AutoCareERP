<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CreditNote;
use App\Models\CreditNoteItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CreditNoteController extends Controller
{
    public function index(Request $request)
    {
        $companyId = auth()->user()->company_id;
        $query = CreditNote::where('company_id', $companyId)->with('items');

        if ($request->search) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('credit_note_number', 'like', "%{$search}%")
                  ->orWhere('customer_name', 'like', "%{$search}%")
                  ->orWhere('customer_pan', 'like', "%{$search}%");
            });
        }

        if ($request->status) {
            $query->where('status', $request->status);
        }

        if ($request->from_date) {
            $query->whereDate('credit_note_date', '>=', $request->from_date);
        }
        if ($request->to_date) {
            $query->whereDate('credit_note_date', '<=', $request->to_date);
        }

        $creditNotes = $query->latest('credit_note_date')
            ->paginate($request->per_page ?? 15);

        return $this->successResponse($creditNotes);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'bill_id' => 'nullable|exists:bills,id',
            'customer_name' => 'required|string|max:255',
            'customer_phone' => 'nullable|string|max:20',
            'customer_email' => 'nullable|email|max:255',
            'customer_address' => 'nullable|string|max:500',
            'customer_pan' => 'nullable|string|max:50',
            'credit_note_date' => 'required|date',
            'reason' => 'nullable|string|max:1000',
            'status' => 'nullable|in:draft,issued,cancelled',
            'notes' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.product_name' => 'required|string|max:255',
            'items.*.product_id' => 'nullable|integer',
            'items.*.bill_item_id' => 'nullable|integer',
            'items.*.quantity' => 'required|numeric|min:0.01',
            'items.*.unit_price' => 'required|numeric|min:0',
            'items.*.tax_rate' => 'nullable|numeric|min:0',
        ]);

        $companyId = auth()->user()->company_id;

        $creditNote = DB::transaction(function () use ($validated, $companyId) {
            $subtotal = 0;
            $taxAmount = 0;

            foreach ($validated['items'] as $item) {
                $itemTotal = $item['quantity'] * $item['unit_price'];
                $subtotal += $itemTotal;
                $taxAmount += $itemTotal * (($item['tax_rate'] ?? 0) / 100);
            }

            $creditNote = CreditNote::create([
                'company_id' => $companyId,
                'credit_note_number' => CreditNote::generateNumber($companyId),
                'bill_id' => $validated['bill_id'] ?? null,
                'customer_name' => $validated['customer_name'],
                'customer_phone' => $validated['customer_phone'] ?? null,
                'customer_email' => $validated['customer_email'] ?? null,
                'customer_address' => $validated['customer_address'] ?? null,
                'customer_pan' => $validated['customer_pan'] ?? null,
                'credit_note_date' => $validated['credit_note_date'],
                'reason' => $validated['reason'] ?? null,
                'subtotal' => round($subtotal, 2),
                'tax_amount' => round($taxAmount, 2),
                'total_amount' => round($subtotal + $taxAmount, 2),
                'status' => $validated['status'] ?? 'draft',
                'notes' => $validated['notes'] ?? null,
            ]);

            foreach ($validated['items'] as $item) {
                $itemTotal = $item['quantity'] * $item['unit_price'];
                $itemTax = $itemTotal * (($item['tax_rate'] ?? 0) / 100);
                $creditNote->items()->create([
                    'product_name' => $item['product_name'],
                    'product_id' => $item['product_id'] ?? null,
                    'bill_item_id' => $item['bill_item_id'] ?? null,
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'tax_rate' => $item['tax_rate'] ?? 0,
                    'total' => round($itemTotal + $itemTax, 2),
                ]);
            }

            return $creditNote;
        });

        return $this->successResponse(
            $creditNote->load('items'),
            'Credit note created successfully',
            201
        );
    }

    public function show($id)
    {
        $creditNote = CreditNote::where('company_id', auth()->user()->company_id)
            ->with(['items', 'bill'])
            ->findOrFail($id);

        return $this->successResponse($creditNote);
    }

    public function update(Request $request, $id)
    {
        $creditNote = CreditNote::where('company_id', auth()->user()->company_id)->findOrFail($id);

        $validated = $request->validate([
            'customer_name' => 'required|string|max:255',
            'customer_phone' => 'nullable|string|max:20',
            'customer_email' => 'nullable|email|max:255',
            'customer_address' => 'nullable|string|max:500',
            'customer_pan' => 'nullable|string|max:50',
            'credit_note_date' => 'required|date',
            'reason' => 'nullable|string|max:1000',
            'status' => 'nullable|in:draft,issued,cancelled',
            'notes' => 'nullable|string',
            'items' => 'sometimes|array|min:1',
            'items.*.product_name' => 'required|string|max:255',
            'items.*.product_id' => 'nullable|integer',
            'items.*.bill_item_id' => 'nullable|integer',
            'items.*.quantity' => 'required|numeric|min:0.01',
            'items.*.unit_price' => 'required|numeric|min:0',
            'items.*.tax_rate' => 'nullable|numeric|min:0',
        ]);

        DB::transaction(function () use ($creditNote, $validated) {
            if (isset($validated['items'])) {
                $subtotal = 0;
                $taxAmount = 0;

                foreach ($validated['items'] as $item) {
                    $itemTotal = $item['quantity'] * $item['unit_price'];
                    $subtotal += $itemTotal;
                    $taxAmount += $itemTotal * (($item['tax_rate'] ?? 0) / 100);
                }

                $validated['subtotal'] = round($subtotal, 2);
                $validated['tax_amount'] = round($taxAmount, 2);
                $validated['total_amount'] = round($subtotal + $taxAmount, 2);

                $creditNote->items()->delete();
                foreach ($validated['items'] as $item) {
                    $itemTotal = $item['quantity'] * $item['unit_price'];
                    $itemTax = $itemTotal * (($item['tax_rate'] ?? 0) / 100);
                    $creditNote->items()->create([
                        'product_name' => $item['product_name'],
                        'product_id' => $item['product_id'] ?? null,
                        'bill_item_id' => $item['bill_item_id'] ?? null,
                        'quantity' => $item['quantity'],
                        'unit_price' => $item['unit_price'],
                        'tax_rate' => $item['tax_rate'] ?? 0,
                        'total' => round($itemTotal + $itemTax, 2),
                    ]);
                }
                unset($validated['items']);
            }

            $creditNote->update($validated);
        });

        return $this->successResponse(
            $creditNote->fresh()->load('items'),
            'Credit note updated successfully'
        );
    }

    public function destroy($id)
    {
        $creditNote = CreditNote::where('company_id', auth()->user()->company_id)->findOrFail($id);

        DB::transaction(function () use ($creditNote) {
            $creditNote->items()->delete();
            $creditNote->delete();
        });

        return $this->successResponse(null, 'Credit note deleted successfully');
    }
}
