<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CrmContact;
use App\Models\CrmDeal;
use App\Models\CrmNote;
use App\Models\CrmTask;
use Illuminate\Http\Request;

class CrmController extends Controller
{
    public function contacts(Request $request)
    {
        $companyId = auth()->user()->company_id;
        $query = CrmContact::where('company_id', $companyId);

        if ($request->search) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhere('company_name', 'like', "%{$search}%");
            });
        }

        if ($request->type) {
            $query->where('type', $request->type);
        }

        if ($request->status) {
            $query->where('status', $request->status);
        }

        $contacts = $query->orderBy('name')
            ->paginate($request->per_page ?? 15);

        return $this->successResponse($contacts);
    }

    public function deals(Request $request)
    {
        $companyId = auth()->user()->company_id;
        $query = CrmDeal::where('company_id', $companyId)->with('contact');

        if ($request->search) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%");
            });
        }

        if ($request->stage) {
            $query->where('stage', $request->stage);
        }

        if ($request->priority) {
            $query->where('priority', $request->priority);
        }

        $deals = $query->latest('created_at')
            ->paginate($request->per_page ?? 15);

        return $this->successResponse($deals);
    }

    public function storeContact(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:20',
            'company_name' => 'nullable|string|max:255',
            'designation' => 'nullable|string|max:255',
            'address' => 'nullable|string|max:500',
            'type' => 'nullable|in:customer,supplier,lead,other',
            'source' => 'nullable|string|max:100',
            'status' => 'nullable|string|max:50',
            'notes' => 'nullable|string',
        ]);

        $validated['company_id'] = auth()->user()->company_id;

        $contact = CrmContact::create($validated);

        return $this->successResponse($contact, 'Contact created successfully', 201);
    }

    public function storeDeal(Request $request)
    {
        $validated = $request->validate([
            'crm_contact_id' => 'required|integer|exists:crm_contacts,id',
            'title' => 'required|string|max:255',
            'value' => 'nullable|numeric|min:0',
            'stage' => 'required|in:lead,qualified,proposal,negotiation,won,lost',
            'priority' => 'nullable|in:low,medium,high',
            'expected_close_date' => 'nullable|date',
            'description' => 'nullable|string',
        ]);

        $companyId = auth()->user()->company_id;

        // Verify contact belongs to company
        $contact = CrmContact::where('company_id', $companyId)->find($validated['crm_contact_id']);
        if (!$contact) {
            return $this->errorResponse('Contact not found', 422);
        }

        $validated['company_id'] = $companyId;

        $deal = CrmDeal::create($validated);

        return $this->successResponse($deal->load('contact'), 'Deal created successfully', 201);
    }

    public function showContact($id)
    {
        $contact = CrmContact::where('company_id', auth()->user()->company_id)
            ->with(['deals', 'crmNotes', 'tasks'])
            ->findOrFail($id);

        return $this->successResponse($contact);
    }

    public function showDeal($id)
    {
        $deal = CrmDeal::where('company_id', auth()->user()->company_id)
            ->with('contact')
            ->findOrFail($id);

        return $this->successResponse($deal);
    }

    public function updateDeal(Request $request, $id)
    {
        $deal = CrmDeal::where('company_id', auth()->user()->company_id)->findOrFail($id);

        $validated = $request->validate([
            'title' => 'sometimes|string|max:255',
            'value' => 'nullable|numeric|min:0',
            'stage' => 'sometimes|in:lead,qualified,proposal,negotiation,won,lost',
            'priority' => 'nullable|in:low,medium,high',
            'expected_close_date' => 'nullable|date',
            'closed_date' => 'nullable|date',
            'description' => 'nullable|string',
        ]);

        $deal->update($validated);

        return $this->successResponse($deal->load('contact'), 'Deal updated successfully');
    }
}
