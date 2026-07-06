<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\ProductItemsYatayatInsurance;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class YatayatController extends Controller
{
    public function index(Request $request)
    {
        $companyId = auth()->user()->company_id;

        $query = ProductItemsYatayatInsurance::where('company_id', $companyId)
            ->where('has_yatayat_registration', true)
            ->with(['product', 'product.category']);

        if ($request->search) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('private_number', 'like', "%{$search}%")
                    ->orWhere('public_number', 'like', "%{$search}%")
                    ->orWhere('temporary_number', 'like', "%{$search}%")
                    ->orWhere('bluebook_number', 'like', "%{$search}%")
                    ->orWhere('registration_office', 'like', "%{$search}%")
                    ->orWhereHas('product', function ($pq) use ($search) {
                        $pq->where('name', 'like', "%{$search}%")
                            ->orWhere('sku', 'like', "%{$search}%");
                    });
            });
        }

        if ($request->registration_status === 'active') {
            $query->where(function ($q) {
                $q->whereNull('temporary_expiry_date')
                    ->orWhere('temporary_expiry_date', '>=', now());
            });
        } elseif ($request->registration_status === 'expired') {
            $query->where('temporary_expiry_date', '<', now());
        } elseif ($request->registration_status === 'expiring_soon') {
            $query->where('temporary_expiry_date', '>=', now())
                ->where('temporary_expiry_date', '<=', now()->addDays(30));
        }

        if ($request->tax_status) {
            $query->where('tax_payment_status', $request->tax_status);
        }

        $registrations = $query->latest('registration_date')->paginate(15)->withQueryString();

        // Stats
        $totalRegistrations = ProductItemsYatayatInsurance::where('company_id', $companyId)
            ->where('has_yatayat_registration', true)
            ->count();

        $activeRegistrations = ProductItemsYatayatInsurance::where('company_id', $companyId)
            ->where('has_yatayat_registration', true)
            ->where(function ($q) {
                $q->whereNull('temporary_expiry_date')
                    ->orWhere('temporary_expiry_date', '>=', now());
            })
            ->count();

        $expiringRegistrations = ProductItemsYatayatInsurance::where('company_id', $companyId)
            ->where('has_yatayat_registration', true)
            ->where('temporary_expiry_date', '>=', now())
            ->where('temporary_expiry_date', '<=', now()->addDays(30))
            ->count();

        $expiredRegistrations = ProductItemsYatayatInsurance::where('company_id', $companyId)
            ->where('has_yatayat_registration', true)
            ->where('temporary_expiry_date', '<', now())
            ->count();

        $taxPaid = ProductItemsYatayatInsurance::where('company_id', $companyId)
            ->where('has_yatayat_registration', true)
            ->where('tax_payment_status', 'paid')
            ->count();

        return view('yatayat.index', compact(
            'registrations',
            'totalRegistrations',
            'activeRegistrations',
            'expiringRegistrations',
            'expiredRegistrations',
            'taxPaid'
        ));
    }

    public function activeRegistrations(Request $request)
    {
        $companyId = auth()->user()->company_id;

        $query = ProductItemsYatayatInsurance::where('company_id', $companyId)
            ->where('has_yatayat_registration', true)
            ->where(function ($q) {
                $q->whereNull('temporary_expiry_date')
                    ->orWhere('temporary_expiry_date', '>=', now());
            })
            ->with(['product', 'product.category']);

        if ($request->search) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('private_number', 'like', "%{$search}%")
                    ->orWhere('public_number', 'like', "%{$search}%")
                    ->orWhere('temporary_number', 'like', "%{$search}%")
                    ->orWhere('bluebook_number', 'like', "%{$search}%")
                    ->orWhereHas('product', function ($pq) use ($search) {
                        $pq->where('name', 'like', "%{$search}%");
                    });
            });
        }

        $registrations = $query->latest('registration_date')->paginate(15)->withQueryString();

        return view('yatayat.active', compact('registrations'));
    }

    public function expiringRegistrations(Request $request)
    {
        $companyId = auth()->user()->company_id;

        $query = ProductItemsYatayatInsurance::where('company_id', $companyId)
            ->where('has_yatayat_registration', true)
            ->where('temporary_expiry_date', '>=', now())
            ->where('temporary_expiry_date', '<=', now()->addDays(30))
            ->with(['product', 'product.category']);

        if ($request->search) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('private_number', 'like', "%{$search}%")
                    ->orWhere('public_number', 'like', "%{$search}%")
                    ->orWhere('temporary_number', 'like', "%{$search}%")
                    ->orWhereHas('product', function ($pq) use ($search) {
                        $pq->where('name', 'like', "%{$search}%");
                    });
            });
        }

        $registrations = $query->latest('temporary_expiry_date')->paginate(15)->withQueryString();

        return view('yatayat.expiring', compact('registrations'));
    }

    public function show(ProductItemsYatayatInsurance $productItemsYatayatInsurance)
    {
        $this->authorizeAccess($productItemsYatayatInsurance);
        $productItemsYatayatInsurance->load(['product', 'product.category']);

        return view('yatayat.show', compact('productItemsYatayatInsurance'));
    }

    public function edit(ProductItemsYatayatInsurance $productItemsYatayatInsurance)
    {
        $this->authorizeAccess($productItemsYatayatInsurance);
        // Get the associated product
        $product = $productItemsYatayatInsurance->product;

        return view('yatayat.form', compact('productItemsYatayatInsurance'));
    }

    public function update(Request $request, ProductItemsYatayatInsurance $productItemsYatayatInsurance)
    {
        $this->authorizeAccess($productItemsYatayatInsurance);

        $validated = $request->validate([
            'temporary_number' => 'nullable|string|max:100',
            'temporary_number_date' => 'nullable|date',
            'temporary_expiry_date' => 'nullable|date',
            'private_number' => 'nullable|string|max:100',
            'public_number' => 'nullable|string|max:100',
            'registration_date' => 'nullable|date',
            'registration_office' => 'nullable|string|max:255',
            'bluebook_number' => 'nullable|string|max:100',
            'tax_payment_status' => 'nullable|in:paid,unpaid,exempt',
            'renewal_date' => 'nullable|date',
            'fitness_date' => 'nullable|date',
            'route_permit_details' => 'nullable|string|max:2000',

            // Documents
            'bluebook_copy' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'tax_receipt' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'registration_certificate' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'route_permit_copy' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'number_plate_photo' => 'nullable|file|mimes:jpg,jpeg,png|max:5120',
        ]);

        // Handle document uploads
        $documentFields = ['bluebook_copy', 'tax_receipt', 'registration_certificate', 'route_permit_copy', 'number_plate_photo'];
        foreach ($documentFields as $field) {
            if ($request->hasFile($field)) {
                if ($productItemsYatayatInsurance->$field) {
                    Storage::disk('public')->delete($productItemsYatayatInsurance->$field);
                }
                $validated[$field] = $request->file($field)->store('yatayat-documents', 'public');
            }
        }

        $productItemsYatayatInsurance->update($validated);

        return redirect()->route('yatayat.show', $productItemsYatayatInsurance)
            ->with('success', 'Yatayat registration updated successfully.');
    }

    public function destroy(ProductItemsYatayatInsurance $productItemsYatayatInsurance)
    {
        $this->authorizeAccess($productItemsYatayatInsurance);

        // Delete all documents
        $documentFields = ['bluebook_copy', 'tax_receipt', 'registration_certificate', 'route_permit_copy', 'number_plate_photo'];
        foreach ($documentFields as $field) {
            if ($productItemsYatayatInsurance->$field) {
                Storage::disk('public')->delete($productItemsYatayatInsurance->$field);
            }
        }

        $productItemsYatayatInsurance->delete();

        return redirect()->route('yatayat.index')
            ->with('success', 'Yatayat registration deleted successfully.');
    }

    public function deleteDocument(Request $request, ProductItemsYatayatInsurance $productItemsYatayatInsurance)
    {
        $this->authorizeAccess($productItemsYatayatInsurance);

        $documentField = $request->input('document_field');
        $allowedFields = ['bluebook_copy', 'tax_receipt', 'registration_certificate', 'route_permit_copy', 'number_plate_photo'];

        if (in_array($documentField, $allowedFields) && $productItemsYatayatInsurance->$documentField) {
            Storage::disk('public')->delete($productItemsYatayatInsurance->$documentField);
            $productItemsYatayatInsurance->update([$documentField => null]);
        }

        return back()->with('success', 'Document removed successfully.');
    }

    protected function authorizeAccess(ProductItemsYatayatInsurance $productItemsYatayatInsurance)
    {
        if ($productItemsYatayatInsurance->company_id !== auth()->user()->company_id) {
            abort(403);
        }
    }
}
