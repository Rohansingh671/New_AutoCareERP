<?php

namespace App\Http\Controllers\Web;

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

        $templates = $query->ordered()->paginate(15)->withQueryString();

        return view('emi-templates.index', compact('templates'));
    }

    public function create()
    {
        return view('emi-templates.form');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string|max:500',
            'interest_rate' => 'required|numeric|min:0|max:100',
            'interest_type' => 'required|in:flat,reducing',
            'tenure_months' => 'required|integer|min:1|max:360',
            'down_payment_percentage' => 'nullable|numeric|min:0|max:100',
            'processing_fee' => 'nullable|numeric|min:0',
            'is_active' => 'nullable|boolean',
            'sort_order' => 'nullable|integer|min:0',
        ]);

        $validated['company_id'] = auth()->user()->company_id;
        $validated['is_active'] = $request->has('is_active');
        $validated['down_payment_percentage'] = $validated['down_payment_percentage'] ?? 0;
        $validated['processing_fee'] = $validated['processing_fee'] ?? 0;
        $validated['sort_order'] = $validated['sort_order'] ?? 0;

        EmiTemplate::create($validated);

        return redirect()->route('emi-templates.index')
            ->with('success', 'EMI template created successfully.');
    }

    public function edit(EmiTemplate $emiTemplate)
    {
        $this->authorizeAccess($emiTemplate);
        return view('emi-templates.form', ['template' => $emiTemplate]);
    }

    public function update(Request $request, EmiTemplate $emiTemplate)
    {
        $this->authorizeAccess($emiTemplate);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string|max:500',
            'interest_rate' => 'required|numeric|min:0|max:100',
            'interest_type' => 'required|in:flat,reducing',
            'tenure_months' => 'required|integer|min:1|max:360',
            'down_payment_percentage' => 'nullable|numeric|min:0|max:100',
            'processing_fee' => 'nullable|numeric|min:0',
            'is_active' => 'nullable|boolean',
            'sort_order' => 'nullable|integer|min:0',
        ]);

        $validated['is_active'] = $request->has('is_active');
        $validated['down_payment_percentage'] = $validated['down_payment_percentage'] ?? 0;
        $validated['processing_fee'] = $validated['processing_fee'] ?? 0;

        $emiTemplate->update($validated);

        return redirect()->route('emi-templates.index')
            ->with('success', 'EMI template updated successfully.');
    }

    public function destroy(EmiTemplate $emiTemplate)
    {
        $this->authorizeAccess($emiTemplate);
        $emiTemplate->delete();

        return redirect()->route('emi-templates.index')
            ->with('success', 'EMI template deleted successfully.');
    }

    /**
     * AJAX: Calculate EMI preview for a given amount using a template.
     */
    public function calculate(Request $request, EmiTemplate $emiTemplate)
    {
        $this->authorizeAccess($emiTemplate);

        $validated = $request->validate([
            'total_amount' => 'required|numeric|min:1',
        ]);

        $result = $emiTemplate->calculateForAmount($validated['total_amount']);

        return response()->json(['success' => true, 'data' => $result]);
    }

    protected function authorizeAccess(EmiTemplate $emiTemplate)
    {
        if ($emiTemplate->company_id !== auth()->user()->company_id) {
            abort(403);
        }
    }
}
