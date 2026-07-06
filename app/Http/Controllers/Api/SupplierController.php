<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CrmContact;
use Illuminate\Http\Request;

class SupplierController extends Controller
{
    public function index(Request $request)
    {
        $companyId = auth()->user()->company_id;
        $query = CrmContact::where('company_id', $companyId)->where('type', 'supplier');

        if ($request->search) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('company_name', 'like', "%{$search}%");
            });
        }

        if ($request->status) {
            $query->where('status', $request->status);
        }

        $suppliers = $query->orderBy('name')
            ->paginate($request->per_page ?? 15);

        return $this->successResponse($suppliers);
    }

    public function all()
    {
        $suppliers = CrmContact::where('company_id', auth()->user()->company_id)
            ->where('type', 'supplier')
            ->orderBy('name')
            ->get(['id', 'name', 'phone', 'email', 'company_name']);

        return $this->successResponse($suppliers);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:20',
            'company_name' => 'nullable|string|max:255',
            'designation' => 'nullable|string|max:255',
            'address' => 'nullable|string|max:500',
            'source' => 'nullable|string|max:100',
            'status' => 'nullable|string|max:50',
            'notes' => 'nullable|string',
        ]);

        $validated['company_id'] = auth()->user()->company_id;
        $validated['type'] = 'supplier';

        $supplier = CrmContact::create($validated);

        return $this->successResponse($supplier, 'Supplier created successfully', 201);
    }

    public function show($id)
    {
        $supplier = CrmContact::where('company_id', auth()->user()->company_id)
            ->where('type', 'supplier')
            ->with('deals')
            ->findOrFail($id);

        return $this->successResponse($supplier);
    }

    public function update(Request $request, $id)
    {
        $supplier = CrmContact::where('company_id', auth()->user()->company_id)
            ->where('type', 'supplier')
            ->findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:20',
            'company_name' => 'nullable|string|max:255',
            'designation' => 'nullable|string|max:255',
            'address' => 'nullable|string|max:500',
            'source' => 'nullable|string|max:100',
            'status' => 'nullable|string|max:50',
            'notes' => 'nullable|string',
        ]);

        $supplier->update($validated);

        return $this->successResponse($supplier, 'Supplier updated successfully');
    }

    public function destroy($id)
    {
        $supplier = CrmContact::where('company_id', auth()->user()->company_id)
            ->where('type', 'supplier')
            ->findOrFail($id);

        $supplier->delete();

        return $this->successResponse(null, 'Supplier deleted successfully');
    }
}
