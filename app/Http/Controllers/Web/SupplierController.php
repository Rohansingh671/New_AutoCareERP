<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Supplier;
use App\Models\Purchase;
use Illuminate\Http\Request;

class SupplierController extends Controller
{
    public function index(Request $request)
    {
        $companyId = auth()->user()->company_id;

        $query = Supplier::where('company_id', $companyId);

        if ($request->search) {
            $query->where(function ($q) use ($request) {
                $q->where('name', 'like', "%{$request->search}%")
                  ->orWhere('phone', 'like', "%{$request->search}%")
                  ->orWhere('pan_number', 'like', "%{$request->search}%")
                  ->orWhere('email', 'like', "%{$request->search}%");
            });
        }

        if ($request->has('active')) {
            $query->where('is_active', $request->active);
        }

        $suppliers = $query->withCount('purchases')
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $totalSuppliers = Supplier::where('company_id', $companyId)->count();
        $activeSuppliers = Supplier::where('company_id', $companyId)->where('is_active', true)->count();
        $totalOutstanding = Purchase::where('company_id', $companyId)
            ->whereIn('payment_status', ['unpaid', 'partial'])
            ->selectRaw('SUM(total_amount - paid_amount) as total')
            ->value('total') ?? 0;

        return view('suppliers.index', compact('suppliers', 'totalSuppliers', 'activeSuppliers', 'totalOutstanding'));
    }

    public function create()
    {
        return view('suppliers.form');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255',
            'address' => 'nullable|string',
            'pan_number' => 'nullable|string|max:20',
            'vat_number' => 'nullable|string|max:20',
            'contact_person' => 'nullable|string|max:255',
            'payment_terms_days' => 'nullable|integer|min:0',
            'opening_balance' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string',
        ]);

        $validated['company_id'] = auth()->user()->company_id;
        $validated['opening_balance'] = $validated['opening_balance'] ?? 0;

        Supplier::create($validated);

        return redirect()->route('suppliers.index')->with('success', 'Supplier created successfully.');
    }

    public function show(Supplier $supplier)
    {
        $this->authorizeAccess($supplier);

        $totalPurchases = $supplier->getTotalPurchases();
        $outstandingBalance = $supplier->getOutstandingBalance();

        $recentPurchases = Purchase::where('supplier_id', $supplier->id)
            ->latest('purchase_date')
            ->take(10)
            ->get();

        $lastPurchase = $recentPurchases->first() ? \Carbon\Carbon::parse($recentPurchases->first()->purchase_date) : null;

        return view('suppliers.show', compact('supplier', 'totalPurchases', 'outstandingBalance', 'recentPurchases', 'lastPurchase'));
    }

    public function edit(Supplier $supplier)
    {
        $this->authorizeAccess($supplier);
        return view('suppliers.form', compact('supplier'));
    }

    public function update(Request $request, Supplier $supplier)
    {
        $this->authorizeAccess($supplier);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255',
            'address' => 'nullable|string',
            'pan_number' => 'nullable|string|max:20',
            'vat_number' => 'nullable|string|max:20',
            'contact_person' => 'nullable|string|max:255',
            'payment_terms_days' => 'nullable|integer|min:0',
            'notes' => 'nullable|string',
            'is_active' => 'boolean',
        ]);

        $supplier->update($validated);

        return redirect()->route('suppliers.index')->with('success', 'Supplier updated successfully.');
    }

    public function destroy(Supplier $supplier)
    {
        $this->authorizeAccess($supplier);

        if ($supplier->purchases()->exists()) {
            return back()->with('error', 'Cannot delete supplier with existing purchases. Deactivate instead.');
        }

        $supplier->delete();

        return redirect()->route('suppliers.index')->with('success', 'Supplier deleted successfully.');
    }

    public function ledger(Request $request, Supplier $supplier)
    {
        $this->authorizeAccess($supplier);

        // Set default date range (last 3 months to today)
        $fromDate = $request->from_date ?? now()->subMonths(3)->toDateString();
        $toDate = $request->to_date ?? now()->toDateString();

        $query = Purchase::where('supplier_id', $supplier->id);

        if ($request->from_date) {
            $query->where('purchase_date', '>=', $request->from_date);
        }

        if ($request->to_date) {
            $query->where('purchase_date', '<=', $request->to_date);
        }

        $purchases = $query->orderBy('purchase_date')->get();

        $entries = collect();
        $runningBalance = $supplier->opening_balance;

        // Add opening balance as first entry if exists
        if ($supplier->opening_balance != 0) {
            $entries->push((object)[
                'date' => null,
                'voucher_number' => 'Opening Balance',
                'description' => 'Opening Balance',
                'debit' => $supplier->opening_balance > 0 ? $supplier->opening_balance : 0,
                'credit' => $supplier->opening_balance < 0 ? abs($supplier->opening_balance) : 0,
                'running_balance' => $supplier->opening_balance,
            ]);
        }

        foreach ($purchases as $purchase) {
            $runningBalance += $purchase->total_amount;
            $entries->push((object)[
                'date' => $purchase->purchase_date,
                'voucher_number' => "Purchase #{$purchase->purchase_number}",
                'description' => 'Purchase',
                'debit' => 0,
                'credit' => $purchase->total_amount,
                'running_balance' => round($runningBalance, 2),
            ]);

            if ($purchase->paid_amount > 0) {
                $runningBalance -= $purchase->paid_amount;
                $entries->push((object)[
                    'date' => $purchase->purchase_date,
                    'voucher_number' => "Payment - Purchase #{$purchase->purchase_number}",
                    'description' => 'Payment',
                    'debit' => $purchase->paid_amount,
                    'credit' => 0,
                    'running_balance' => round($runningBalance, 2),
                ]);
            }
        }

        return view('suppliers.ledger', compact('supplier', 'entries', 'fromDate', 'toDate'));
    }

    /**
     * AJAX search for supplier autocomplete.
     */
    public function search(Request $request)
    {
        $companyId = auth()->user()->company_id;
        $term = $request->query('q', '');

        $suppliers = Supplier::where('company_id', $companyId)
            ->where('is_active', true)
            ->where(function ($q) use ($term) {
                $q->where('name', 'like', "%{$term}%")
                  ->orWhere('phone', 'like', "%{$term}%")
                  ->orWhere('pan_number', 'like', "%{$term}%");
            })
            ->limit(10)
            ->get(['id', 'name', 'phone', 'email', 'address', 'pan_number']);

        return response()->json($suppliers);
    }

    private function authorizeAccess(Supplier $supplier): void
    {
        if ($supplier->company_id !== auth()->user()->company_id) {
            abort(403);
        }
    }
}
