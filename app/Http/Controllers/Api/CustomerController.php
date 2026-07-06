<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CrmContact;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    public function index(Request $request)
    {
        $companyId = auth()->user()->company_id;
        $query = CrmContact::where('company_id', $companyId)->where('type', 'customer');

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

        $customers = $query->orderBy('name')
            ->paginate($request->per_page ?? 15);

        return $this->successResponse($customers);
    }

    public function all()
    {
        $customers = CrmContact::where('company_id', auth()->user()->company_id)
            ->where('type', 'customer')
            ->orderBy('name')
            ->get(['id', 'name', 'phone', 'email', 'company_name']);

        return $this->successResponse($customers);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:191',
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
        $validated['type'] = 'customer';

        $customer = CrmContact::create($validated);

        return $this->successResponse($customer, 'Customer created successfully', 201);
    }

    public function show($id)
    {
        $customer = CrmContact::where('company_id', auth()->user()->company_id)
            ->where('type', 'customer')
            ->with('deals')
            ->findOrFail($id);

        return $this->successResponse($customer);
    }

    public function update(Request $request, $id)
    {
        $customer = CrmContact::where('company_id', auth()->user()->company_id)
            ->where('type', 'customer')
            ->findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:191',
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:20',
            'company_name' => 'nullable|string|max:255',
            'designation' => 'nullable|string|max:255',
            'address' => 'nullable|string|max:500',
            'source' => 'nullable|string|max:100',
            'status' => 'nullable|string|max:50',
            'notes' => 'nullable|string',
        ]);

        $customer->update($validated);

        return $this->successResponse($customer, 'Customer updated successfully');
    }

    public function destroy($id)
    {
        $customer = CrmContact::where('company_id', auth()->user()->company_id)
            ->where('type', 'customer')
            ->findOrFail($id);

        $customer->delete();

        return $this->successResponse(null, 'Customer deleted successfully');
    }
}

