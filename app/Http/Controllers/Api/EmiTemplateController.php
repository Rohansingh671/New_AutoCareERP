<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\EmiTemplate;
use Illuminate\Http\Request;

class EmiTemplateController extends Controller
{
    public function index(Request $request)
    {
        $companyId = auth()->user()->company_id;
        $query = EmiTemplate::where('company_id', $companyId);

        if ($request->search) {
            $query->where('name', 'like', "%{$request->search}%");
        }

        if ($request->is_active !== null) {
            $query->where('is_active', $request->boolean('is_active'));
        }

        $templates = $query->orderBy('sort_order')->orderBy('name')->get();

        return $this->successResponse($templates);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string|max:500',
            'interest_rate' => 'required|numeric|min:0|max:100',
            'interest_type' => 'required|in:flat,reducing',
            'tenure_months' => 'required|integer|min:1',
            'down_payment_percentage' => 'nullable|numeric|min:0|max:100',
            'processing_fee' => 'nullable|numeric|min:0',
            'is_active' => 'boolean',
            'sort_order' => 'nullable|integer',
        ]);

        $validated['company_id'] = auth()->user()->company_id;

        $template = EmiTemplate::create($validated);

        return $this->successResponse($template, 'EMI template created successfully', 201);
    }

    public function show($id)
    {
        $template = EmiTemplate::where('company_id', auth()->user()->company_id)->findOrFail($id);

        return $this->successResponse($template);
    }

    public function update(Request $request, $id)
    {
        $template = EmiTemplate::where('company_id', auth()->user()->company_id)->findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string|max:500',
            'interest_rate' => 'required|numeric|min:0|max:100',
            'interest_type' => 'required|in:flat,reducing',
            'tenure_months' => 'required|integer|min:1',
            'down_payment_percentage' => 'nullable|numeric|min:0|max:100',
            'processing_fee' => 'nullable|numeric|min:0',
            'is_active' => 'boolean',
            'sort_order' => 'nullable|integer',
        ]);

        $template->update($validated);

        return $this->successResponse($template, 'EMI template updated successfully');
    }

    public function destroy($id)
    {
        $template = EmiTemplate::where('company_id', auth()->user()->company_id)->findOrFail($id);

        if ($template->bills()->exists()) {
            return $this->errorResponse('Cannot delete template linked to bills', 422);
        }

        $template->delete();

        return $this->successResponse(null, 'EMI template deleted successfully');
    }

    public function calculate(Request $request)
    {
        $validated = $request->validate([
            'template_id' => 'required|integer|exists:emi_templates,id',
            'total_amount' => 'required|numeric|min:1',
        ]);

        $template = EmiTemplate::where('company_id', auth()->user()->company_id)
            ->findOrFail($validated['template_id']);

        $calculation = $template->calculateForAmount($validated['total_amount']);

        return $this->successResponse($calculation);
    }
}
