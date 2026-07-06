<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\InsuranceClaim;
use App\Models\Bill;
use App\Models\BillItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class InsuranceController extends Controller
{
    public function index(Request $request)
    {
        $companyId = auth()->user()->company_id;
        $expiryThreshold = auth()->user()->company->settings['insurance_expiry_threshold_days'] ?? 30;

        $query = InsuranceClaim::where('company_id', $companyId)
            ->with(['bill', 'billItem', 'product']);

        if ($request->search) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('claim_number', 'like', "%{$search}%")
                    ->orWhere('customer_name', 'like', "%{$search}%")
                    ->orWhere('workshop_name', 'like', "%{$search}%")
                    ->orWhere('product_name', 'like', "%{$search}%");
            });
        }

        if ($request->status) {
            $query->where('status', $request->status);
        }

        $claims = $query->latest('claim_date')->paginate(15)->withQueryString();

        // Stats
        $totalClaims = InsuranceClaim::where('company_id', $companyId)->count();
        $pendingClaims = InsuranceClaim::where('company_id', $companyId)->where('status', 'pending')->count();
        $approvedClaims = InsuranceClaim::where('company_id', $companyId)->where('status', 'approved')->count();
        $rejectedClaims = InsuranceClaim::where('company_id', $companyId)->where('status', 'rejected')->count();

        // Active insurance policies (from bill_items)
        $activePolicies = BillItem::whereHas('bill', fn($q) => $q->where('company_id', $companyId))
            ->where('has_insurance', true)
            ->where(function ($q) {
                $q->whereNull('insurance_expiry_date')
                    ->orWhere('insurance_expiry_date', '>=', now());
            })
            ->count();

        $expiringPolicies = BillItem::whereHas('bill', fn($q) => $q->where('company_id', $companyId))
            ->where('has_insurance', true)
            ->where('insurance_expiry_date', '>=', now())
            ->where('insurance_expiry_date', '<=', now()->addDays($expiryThreshold))
            ->count();

        return view('insurance.index', compact(
            'claims',
            'totalClaims',
            'pendingClaims',
            'approvedClaims',
            'rejectedClaims',
            'activePolicies',
            'expiringPolicies',
            'expiryThreshold'
        ));
    }

    /**
     * Show active insurance policies (from bill_items)
     */
    public function activePolicies(Request $request)
    {
        $companyId = auth()->user()->company_id;
        $expiryThreshold = auth()->user()->company->settings['insurance_expiry_threshold_days'] ?? 30;

        $query = BillItem::whereHas('bill', fn($q) => $q->where('company_id', $companyId))
            ->where('has_insurance', true)
            ->with(['bill', 'product']);

        // Search filter
        if ($request->search) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('policy_number', 'like', "%{$search}%")
                    ->orWhere('insurance_company_name', 'like', "%{$search}%")
                    ->orWhere('product_name', 'like', "%{$search}%")
                    ->orWhereHas('bill', fn($bq) => $bq->where('customer_name', 'like', "%{$search}%"));
            });
        }

        // Status filter
        switch ($request->insurance_status) {
            case 'claimed':
                $query->whereHas('insuranceClaims', function ($q) use ($companyId) {
                    $q->where('company_id', $companyId)
                        ->whereIn('status', ['pending', 'in_progress', 'approved']);
                });
                break;

            case 'active':
                $query->where(function ($q) use ($expiryThreshold) {
                    $q->where('insurance_expiry_date', '>', now())
                        ->whereRaw('DATEDIFF(insurance_expiry_date, NOW()) > ?', [$expiryThreshold]);
                });
                break;

            case 'expiring_soon':
                $query->where('insurance_expiry_date', '>', now())
                    ->whereRaw('DATEDIFF(insurance_expiry_date, NOW()) <= ?', [$expiryThreshold]);
                break;

            case 'expired':
                $query->where('insurance_expiry_date', '<', now());
                break;

            default:
                // Show all policies except expired ones (active, expiring, claimed)
                $query->where(function ($q) {
                    $q->where(function ($subq) {
                        $subq->where('insurance_expiry_date', '>=', now());
                    })->orWhereHas('insuranceClaims', function ($cq) {
                        $cq->whereIn('status', ['pending', 'in_progress', 'approved']);
                    });
                });
                break;
        }

        $policies = $query->latest('insurance_start_date')->paginate(15)->withQueryString();

        return view('insurance.active', compact('policies', 'expiryThreshold'));
    }

    public function create(Request $request)
    {
        $companyId = auth()->user()->company_id;

        // Must have bill_item_id parameter
        if (!$request->has('bill_item_id')) {
            return redirect()->route('insurance.active')
                ->with('error', 'Please select a product with active insurance first.');
        }

        $billItem = BillItem::with(['bill', 'product'])->findOrFail($request->bill_item_id);

        // Check if the product has active insurance
        if (!$billItem->has_insurance || !$billItem->isInsuranceActive()) {
            return redirect()->route('insurance.active')
                ->with('error', 'This product does not have active insurance coverage.');
        }

        $bill = $billItem->bill;

        return view('insurance.form', compact('billItem', 'bill'));
    }

    public function store(Request $request)
    {
        $companyId = auth()->user()->company_id;

        $validated = $request->validate([
            'bill_id' => 'required|exists:bills,id',
            'bill_item_id' => 'required|exists:bill_items,id',
            'accident_date' => 'required|date',
            'workshop_name' => 'required|string|max:255',
            'estimated_amount' => 'required|numeric|min:0',
            'approved_amount' => 'nullable|numeric|min:0',
            'status' => 'required|in:pending,approved,rejected',
            'description' => 'nullable|string|max:2000',
            'notes' => 'nullable|string|max:1000',

            // Documents
            'insurance_policy' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'claim_form' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'fir_copy' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'accident_photos.*' => 'nullable|file|image|mimes:jpeg,jpg,png,webp|max:5120',
            'survey_report' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'repair_bill' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
        ]);

        $billItem = BillItem::with('bill', 'product')->findOrFail($validated['bill_item_id']);
        $bill = Bill::findOrFail($validated['bill_id']);

        // Verify belongs to company
        if ($bill->company_id !== $companyId) {
            abort(403);
        }

        // Handle document uploads
        $documentPaths = [];
        $documentFields = ['insurance_policy', 'claim_form', 'fir_copy', 'survey_report', 'repair_bill'];
        foreach ($documentFields as $field) {
            if ($request->hasFile($field)) {
                $documentPaths[$field] = $request->file($field)->store('insurance-documents/' . $companyId, 'public');
            }
        }

        // Handle accident photos
        $accidentPhotoPaths = [];
        if ($request->hasFile('accident_photos')) {
            foreach ($request->file('accident_photos') as $photo) {
                $accidentPhotoPaths[] = $photo->store('insurance-documents/accident-photos/' . $companyId, 'public');
            }
        }

        $claim = InsuranceClaim::create([
            'company_id' => $companyId,
            'bill_id' => $validated['bill_id'],
            'bill_item_id' => $validated['bill_item_id'],
            'product_id' => $billItem->product_id,
            'claim_number' => InsuranceClaim::generateClaimNumber($companyId),
            'claim_date' => now(),
            'accident_date' => $validated['accident_date'],
            'customer_name' => $bill->customer_name,
            'customer_phone' => $bill->customer_phone,
            'customer_email' => $bill->customer_email,
            'customer_address' => $bill->customer_address,
            'product_name' => $billItem->product_name,
            'workshop_name' => $validated['workshop_name'],
            'estimated_amount' => $validated['estimated_amount'],
            'approved_amount' => $validated['approved_amount'] ?? null,
            'status' => $validated['status'],
            'description' => $validated['description'] ?? null,
            'notes' => $validated['notes'] ?? null,
            'insurance_policy' => $documentPaths['insurance_policy'] ?? null,
            'claim_form' => $documentPaths['claim_form'] ?? null,
            'fir_copy' => $documentPaths['fir_copy'] ?? null,
            'accident_photos' => !empty($accidentPhotoPaths) ? $accidentPhotoPaths : null,
            'survey_report' => $documentPaths['survey_report'] ?? null,
            'repair_bill' => $documentPaths['repair_bill'] ?? null,
        ]);

        return redirect()->route('insurance.show', $claim)
            ->with('success', 'Insurance claim #' . $claim->claim_number . ' created successfully.');
    }

    public function show(InsuranceClaim $insuranceClaim)
    {
        $this->authorizeAccess($insuranceClaim);
        $insuranceClaim->load(['bill', 'billItem', 'product']);

        return view('insurance.show', ['claim' => $insuranceClaim]);
    }

    public function edit(InsuranceClaim $insuranceClaim)
    {
        $this->authorizeAccess($insuranceClaim);

        // Load the bill and bill item for pre-filling
        $bill = $insuranceClaim->bill;
        $billItem = $insuranceClaim->billItem;

        return view('insurance.form', compact('insuranceClaim', 'bill', 'billItem'));
    }

    public function update(Request $request, InsuranceClaim $insuranceClaim)
    {
        $this->authorizeAccess($insuranceClaim);

        $validated = $request->validate([
            'accident_date' => 'required|date',
            'workshop_name' => 'required|string|max:255',
            'estimated_amount' => 'required|numeric|min:0',
            'approved_amount' => 'nullable|numeric|min:0',
            'status' => 'required|in:pending,approved,rejected',
            'description' => 'nullable|string|max:2000',
            'notes' => 'nullable|string|max:1000',

            'insurance_policy' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'claim_form' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'fir_copy' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'accident_photos.*' => 'nullable|file|image|mimes:jpeg,jpg,png,webp|max:5120',
            'survey_report' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'repair_bill' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
        ]);

        $data = [
            'accident_date' => $validated['accident_date'],
            'workshop_name' => $validated['workshop_name'],
            'estimated_amount' => $validated['estimated_amount'],
            'approved_amount' => $validated['approved_amount'] ?? null,
            'status' => $validated['status'],
            'description' => $validated['description'] ?? null,
            'notes' => $validated['notes'] ?? null,
        ];

        // Handle document updates
        $documentFields = ['insurance_policy', 'claim_form', 'fir_copy', 'survey_report', 'repair_bill'];
        foreach ($documentFields as $field) {
            if ($request->hasFile($field)) {
                if ($insuranceClaim->$field) {
                    Storage::disk('public')->delete($insuranceClaim->$field);
                }
                $data[$field] = $request->file($field)->store('insurance-documents/' . $insuranceClaim->company_id, 'public');
            }
        }

        // Handle accident photos - append new ones
        if ($request->hasFile('accident_photos')) {
            $existingPhotos = $insuranceClaim->accident_photos ?? [];
            foreach ($request->file('accident_photos') as $photo) {
                $existingPhotos[] = $photo->store('insurance-documents/accident-photos/' . $insuranceClaim->company_id, 'public');
            }
            $data['accident_photos'] = $existingPhotos;
        }

        $insuranceClaim->update($data);

        return redirect()->route('insurance.show', $insuranceClaim)
            ->with('success', 'Insurance claim updated successfully.');
    }

    public function destroy(InsuranceClaim $insuranceClaim)
    {
        $this->authorizeAccess($insuranceClaim);

        // Delete all documents
        $documentFields = ['insurance_policy', 'claim_form', 'fir_copy', 'survey_report', 'repair_bill'];
        foreach ($documentFields as $field) {
            if ($insuranceClaim->$field) {
                Storage::disk('public')->delete($insuranceClaim->$field);
            }
        }

        if (!empty($insuranceClaim->accident_photos)) {
            foreach ($insuranceClaim->accident_photos as $photo) {
                Storage::disk('public')->delete($photo);
            }
        }

        $insuranceClaim->delete();

        return redirect()->route('insurance.index')
            ->with('success', 'Insurance claim deleted successfully.');
    }

    public function deletePhoto(Request $request, InsuranceClaim $insuranceClaim)
    {
        $this->authorizeAccess($insuranceClaim);

        $photoIndex = $request->input('photo_index');
        $photos = $insuranceClaim->accident_photos ?? [];

        if (isset($photos[$photoIndex])) {
            Storage::disk('public')->delete($photos[$photoIndex]);
            array_splice($photos, $photoIndex, 1);
            $insuranceClaim->update(['accident_photos' => !empty($photos) ? $photos : null]);
        }

        return back()->with('success', 'Photo removed successfully.');
    }

    public function deleteDocument(Request $request, InsuranceClaim $insuranceClaim)
    {
        $this->authorizeAccess($insuranceClaim);

        $documentField = $request->input('document_field');
        $allowedFields = ['insurance_policy', 'claim_form', 'fir_copy', 'survey_report', 'repair_bill'];

        if (in_array($documentField, $allowedFields) && $insuranceClaim->$documentField) {
            Storage::disk('public')->delete($insuranceClaim->$documentField);
            $insuranceClaim->update([$documentField => null]);
        }

        return back()->with('success', 'Document removed successfully.');
    }

    protected function authorizeAccess(InsuranceClaim $insuranceClaim)
    {
        if ($insuranceClaim->company_id !== auth()->user()->company_id) {
            abort(403);
        }
    }
}
