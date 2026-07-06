<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DebitNote;
use App\Models\DebitNoteItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DebitNoteController extends Controller
{
    public function index(Request $request)
    {
        $companyId = auth()->user()->company_id;
        $query = DebitNote::where('company_id', $companyId)->with('items');

        if ($request->search) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('debit_note_number', 'like', "%{$search}%")
                  ->orWhere('supplier_name', 'like', "%{$search}%")
                  ->orWhere('supplier_pan', 'like', "%{$search}%");
            });
        }

        if ($request->status) {
            $query->where('status', $request->status);
        }

        if ($request->from_date) {
            $query->whereDate('debit_note_date', '>=', $request->from_date);
        }
        if ($request->to_date) {
            $query->whereDate('debit_note_date', '<=', $request->to_date);
        }

        $debitNotes = $query->latest('debit_note_date')
            ->paginate($request->per_page ?? 15);

        return $this->successResponse($debitNotes);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'purchase_id' => 'nullable|exists:purchases,id',
            'supplier_name' => 'required|string|max:255',
            'supplier_phone' => 'nullable|string|max:20',
            'supplier_email' => 'nullable|email|max:255',
            'supplier_address' => 'nullable|string|max:500',
            'supplier_pan' => 'nullable|string|max:50',
            'debit_note_date' => 'required|date',
            'reason' => 'nullable|string|max:1000',
            'status' => 'nullable|in:draft,issued,cancelled',
            'notes' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.product_name' => 'required|string|max:255',
            'items.*.product_id' => 'nullable|integer',
            'items.*.purchase_item_id' => 'nullable|integer',
            'items.*.quantity' => 'required|numeric|min:0.01',
            'items.*.unit_price' => 'required|numeric|min:0',
            'items.*.tax_rate' => 'nullable|numeric|min:0',
        ]);

        $companyId = auth()->user()->company_id;

        $debitNote = DB::transaction(function () use ($validated, $companyId) {
            $subtotal = 0;
            $taxAmount = 0;

            foreach ($validated['items'] as $item) {
                $itemTotal = $item['quantity'] * $item['unit_price'];
                $subtotal += $itemTotal;
                $taxAmount += $itemTotal * (($item['tax_rate'] ?? 0) / 100);
            }

            $debitNote = DebitNote::create([
                'company_id' => $companyId,
                'debit_note_number' => DebitNote::generateNumber($companyId),
                'purchase_id' => $validated['purchase_id'] ?? null,
                'supplier_name' => $validated['supplier_name'],
                'supplier_phone' => $validated['supplier_phone'] ?? null,
                'supplier_email' => $validated['supplier_email'] ?? null,
                'supplier_address' => $validated['supplier_address'] ?? null,
                'supplier_pan' => $validated['supplier_pan'] ?? null,
                'debit_note_date' => $validated['debit_note_date'],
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
                $debitNote->items()->create([
                    'product_name' => $item['product_name'],
                    'product_id' => $item['product_id'] ?? null,
                    'purchase_item_id' => $item['purchase_item_id'] ?? null,
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'tax_rate' => $item['tax_rate'] ?? 0,
                    'total' => round($itemTotal + $itemTax, 2),
                ]);
            }

            return $debitNote;
        });

        return $this->successResponse(
            $debitNote->load('items'),
            'Debit note created successfully',
            201
        );
    }

    public function show($id)
    {
        $debitNote = DebitNote::where('company_id', auth()->user()->company_id)
            ->with(['items', 'purchase'])
            ->findOrFail($id);

        return $this->successResponse($debitNote);
    }

    public function update(Request $request, $id)
    {
        $debitNote = DebitNote::where('company_id', auth()->user()->company_id)->findOrFail($id);

        $validated = $request->validate([
            'supplier_name' => 'required|string|max:255',
            'supplier_phone' => 'nullable|string|max:20',
            'supplier_email' => 'nullable|email|max:255',
            'supplier_address' => 'nullable|string|max:500',
            'supplier_pan' => 'nullable|string|max:50',
            'debit_note_date' => 'required|date',
            'reason' => 'nullable|string|max:1000',
            'status' => 'nullable|in:draft,issued,cancelled',
            'notes' => 'nullable|string',
            'items' => 'sometimes|array|min:1',
            'items.*.product_name' => 'required|string|max:255',
            'items.*.product_id' => 'nullable|integer',
            'items.*.purchase_item_id' => 'nullable|integer',
            'items.*.quantity' => 'required|numeric|min:0.01',
            'items.*.unit_price' => 'required|numeric|min:0',
            'items.*.tax_rate' => 'nullable|numeric|min:0',
        ]);

        DB::transaction(function () use ($debitNote, $validated) {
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

                $debitNote->items()->delete();
                foreach ($validated['items'] as $item) {
                    $itemTotal = $item['quantity'] * $item['unit_price'];
                    $itemTax = $itemTotal * (($item['tax_rate'] ?? 0) / 100);
                    $debitNote->items()->create([
                        'product_name' => $item['product_name'],
                        'product_id' => $item['product_id'] ?? null,
                        'purchase_item_id' => $item['purchase_item_id'] ?? null,
                        'quantity' => $item['quantity'],
                        'unit_price' => $item['unit_price'],
                        'tax_rate' => $item['tax_rate'] ?? 0,
                        'total' => round($itemTotal + $itemTax, 2),
                    ]);
                }
                unset($validated['items']);
            }

            $debitNote->update($validated);
        });

        return $this->successResponse(
            $debitNote->fresh()->load('items'),
            'Debit note updated successfully'
        );
    }

    public function destroy($id)
    {
        $debitNote = DebitNote::where('company_id', auth()->user()->company_id)->findOrFail($id);

        DB::transaction(function () use ($debitNote) {
            $debitNote->items()->delete();
            $debitNote->delete();
        });

        return $this->successResponse(null, 'Debit note deleted successfully');
    }
}
