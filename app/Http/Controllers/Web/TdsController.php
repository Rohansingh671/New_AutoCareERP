<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\TdsEntry;
use App\Services\TdsService;
use App\Services\BikramSambat;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;

class TdsController extends Controller
{
    public function index(Request $request)
    {
        $companyId = auth()->user()->company_id;

        $query = TdsEntry::where('company_id', $companyId);

        if ($request->search) {
            $query->where(function ($q) use ($request) {
                $q->where('payee_name', 'like', "%{$request->search}%")
                  ->orWhere('payee_pan', 'like', "%{$request->search}%");
            });
        }

        if ($request->tds_type) {
            $query->where('tds_type', $request->tds_type);
        }

        if ($request->status) {
            $query->where('status', $request->status);
        }

        if ($request->fiscal_year) {
            $query->where('fiscal_year', $request->fiscal_year);
        }

        $tdsEntries = $query->latest('payment_date')->paginate(20)->withQueryString();

        // Stats
        $totalDeducted = TdsEntry::where('company_id', $companyId)->where('status', 'deducted')->sum('tds_amount');
        $totalDeposited = TdsEntry::where('company_id', $companyId)->where('status', 'deposited')->sum('tds_amount');
        $pendingDeposit = $totalDeducted;

        $tdsTypes = TdsService::getTypes();

        return view('tds.index', compact('tdsEntries', 'totalDeducted', 'totalDeposited', 'pendingDeposit', 'tdsTypes'));
    }

    public function create()
    {
        $tdsTypes = TdsService::getTypes();
        return view('tds.form', compact('tdsTypes'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'tds_type' => 'required|in:salary,rent,professional_fee,contract,interest,dividend,other',
            'payee_name' => 'required|string|max:255',
            'payee_pan' => 'required|string|max:20',
            'payment_amount' => 'required|numeric|min:0',
            'payment_date' => 'required|date',
            'rate' => 'nullable|numeric|min:0|max:100',
        ]);

        $validated['company_id'] = auth()->user()->company_id;
        $validated['section'] = TdsService::getSection($validated['tds_type']);
        $validated['rate'] = $validated['rate'] ?? TdsService::getTdsRate($validated['tds_type']);
        $validated['tds_amount'] = round($validated['payment_amount'] * ($validated['rate'] / 100), 2);
        $validated['fiscal_year'] = BikramSambat::getCurrentFiscalYear();

        $bsDate = BikramSambat::adToBs($validated['payment_date']);
        $validated['month'] = $bsDate['month'];

        TdsEntry::create($validated);

        return redirect()->route('tds.index')->with('success', 'TDS entry recorded successfully.');
    }

    public function show(TdsEntry $td)
    {
        $this->authorizeAccess($td);
        return view('tds.show', ['tdsEntry' => $td]);
    }

    public function markDeposited(Request $request, TdsEntry $td)
    {
        $this->authorizeAccess($td);

        $validated = $request->validate([
            'deposit_date' => 'required|date',
            'deposit_reference' => 'nullable|string|max:255',
            'bank_voucher_number' => 'nullable|string|max:100',
        ]);

        $td->update(array_merge($validated, ['status' => 'deposited']));

        return back()->with('success', 'TDS marked as deposited.');
    }

    public function certificate(TdsEntry $td)
    {
        $this->authorizeAccess($td);

        $company = auth()->user()->getCompany();
        $tds = $td;
        $pdf = Pdf::loadView('pdf.tds-certificate', compact('tds', 'company'));

        return $pdf->download("TDS-Certificate-{$td->payee_pan}-{$td->id}.pdf");
    }

    private function authorizeAccess(TdsEntry $td): void
    {
        if ($td->company_id !== auth()->user()->company_id) {
            abort(403);
        }
    }
}
