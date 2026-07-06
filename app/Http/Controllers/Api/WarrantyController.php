<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\WarrantyClaim;
use Illuminate\Http\Request;

class WarrantyController extends Controller
{
    public function index(Request $request)
    {
        $companyId = auth()->user()->company_id;
        $query = WarrantyClaim::where('company_id', $companyId)
            ->with(['bill', 'billItem', 'product']);

        if ($request->search) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('claim_number', 'like', "%{$search}%")
                  ->orWhere('customer_name', 'like', "%{$search}%")
                  ->orWhere('serial_number', 'like', "%{$search}%");
            });
        }

        if ($request->status) {
            $query->where('status', $request->status);
        }

        $claims = $query->latest('claim_date')
            ->paginate($request->per_page ?? 15);

        return $this->successResponse($claims);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'bill_id' => 'nullable|integer|exists:bills,id',
            'bill_item_id' => 'nullable|integer|exists:bill_items,id',
            'product_id' => 'nullable|integer|exists:products,id',
            'customer_name' => 'required|string|max:255',
            'customer_phone' => 'nullable|string|max:20',
            'serial_number' => 'nullable|string|max:100',
            'claim_date' => 'required|date',
            'issue_description' => 'required|string|max:2000',
            'status' => 'nullable|in:pending,in_progress,approved,rejected,completed',
            'notes' => 'nullable|string',
        ]);

        $companyId = auth()->user()->company_id;
        $validated['company_id'] = $companyId;

        // Generate claim number
        $lastClaim = WarrantyClaim::where('company_id', $companyId)->orderBy('id', 'desc')->first();
        $nextNumber = $lastClaim ? ((int) preg_replace('/[^0-9]/', '', $lastClaim->claim_number) + 1) : 1;
        $validated['claim_number'] = 'WC-' . str_pad($nextNumber, 5, '0', STR_PAD_LEFT);
        $validated['status'] = $validated['status'] ?? 'pending';

        $claim = WarrantyClaim::create($validated);

        return $this->successResponse($claim, 'Warranty claim created successfully', 201);
    }

    public function show($id)
    {
        $claim = WarrantyClaim::where('company_id', auth()->user()->company_id)
            ->with(['bill', 'billItem', 'product'])
            ->findOrFail($id);

        return $this->successResponse($claim);
    }

    public function update(Request $request, $id)
    {
        $claim = WarrantyClaim::where('company_id', auth()->user()->company_id)->findOrFail($id);

        $validated = $request->validate([
            'customer_name' => 'sometimes|string|max:255',
            'customer_phone' => 'nullable|string|max:20',
            'serial_number' => 'nullable|string|max:100',
            'issue_description' => 'sometimes|string|max:2000',
            'status' => 'nullable|in:pending,in_progress,approved,rejected,completed',
            'resolution' => 'nullable|string|max:2000',
            'resolved_date' => 'nullable|date',
            'notes' => 'nullable|string',
        ]);

        $claim->update($validated);

        return $this->successResponse($claim, 'Warranty claim updated successfully');
    }
}
