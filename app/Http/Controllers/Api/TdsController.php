<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\TdsEntry;
use Illuminate\Http\Request;

class TdsController extends Controller
{
    public function index(Request $request)
    {
        $companyId = auth()->user()->company_id;
        $query = TdsEntry::where('company_id', $companyId);

        if ($request->search) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('payee_name', 'like', "%{$search}%")
                  ->orWhere('payee_pan', 'like', "%{$search}%");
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

        if ($request->from_date) {
            $query->whereDate('payment_date', '>=', $request->from_date);
        }
        if ($request->to_date) {
            $query->whereDate('payment_date', '<=', $request->to_date);
        }

        $entries = $query->latest('payment_date')
            ->paginate($request->per_page ?? 15);

        return $this->successResponse($entries);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'tds_type' => 'required|string|max:50',
            'section' => 'nullable|string|max:50',
            'rate' => 'required|numeric|min:0|max:100',
            'payee_name' => 'required|string|max:255',
            'payee_pan' => 'required|string|max:50',
            'payment_amount' => 'required|numeric|min:0',
            'tds_amount' => 'required|numeric|min:0',
            'payment_date' => 'required|date',
            'deposit_date' => 'nullable|date',
            'deposit_reference' => 'nullable|string|max:255',
            'bank_voucher_number' => 'nullable|string|max:255',
            'fiscal_year' => 'nullable|string|max:20',
            'month' => 'nullable|integer|min:1|max:12',
            'status' => 'nullable|in:deducted,deposited',
        ]);

        $validated['company_id'] = auth()->user()->company_id;
        $validated['status'] = $validated['status'] ?? 'deducted';

        $entry = TdsEntry::create($validated);

        return $this->successResponse($entry, 'TDS entry created successfully', 201);
    }

    public function show($id)
    {
        $entry = TdsEntry::where('company_id', auth()->user()->company_id)->findOrFail($id);

        return $this->successResponse($entry);
    }

    public function update(Request $request, $id)
    {
        $entry = TdsEntry::where('company_id', auth()->user()->company_id)->findOrFail($id);

        $validated = $request->validate([
            'tds_type' => 'required|string|max:50',
            'section' => 'nullable|string|max:50',
            'rate' => 'required|numeric|min:0|max:100',
            'payee_name' => 'required|string|max:255',
            'payee_pan' => 'required|string|max:50',
            'payment_amount' => 'required|numeric|min:0',
            'tds_amount' => 'required|numeric|min:0',
            'payment_date' => 'required|date',
            'deposit_date' => 'nullable|date',
            'deposit_reference' => 'nullable|string|max:255',
            'bank_voucher_number' => 'nullable|string|max:255',
            'fiscal_year' => 'nullable|string|max:20',
            'month' => 'nullable|integer|min:1|max:12',
            'status' => 'nullable|in:deducted,deposited',
        ]);

        $entry->update($validated);

        return $this->successResponse($entry, 'TDS entry updated successfully');
    }

    public function destroy($id)
    {
        $entry = TdsEntry::where('company_id', auth()->user()->company_id)->findOrFail($id);

        if ($entry->status === 'deposited') {
            return $this->errorResponse('Cannot delete a deposited TDS entry', 422);
        }

        $entry->delete();

        return $this->successResponse(null, 'TDS entry deleted successfully');
    }

    public function summary(Request $request)
    {
        $companyId = auth()->user()->company_id;
        $fiscalYear = $request->fiscal_year ?? \App\Services\BikramSambat::getCurrentFiscalYear();

        $summary = TdsEntry::where('company_id', $companyId)
            ->where('fiscal_year', $fiscalYear)
            ->selectRaw('tds_type, COUNT(*) as count, SUM(payment_amount) as total_payment, SUM(tds_amount) as total_tds')
            ->groupBy('tds_type')
            ->get();

        $totals = [
            'total_payment' => $summary->sum('total_payment'),
            'total_tds' => $summary->sum('total_tds'),
            'pending' => TdsEntry::where('company_id', $companyId)->where('fiscal_year', $fiscalYear)->where('status', 'pending')->sum('tds_amount'),
            'deposited' => TdsEntry::where('company_id', $companyId)->where('fiscal_year', $fiscalYear)->where('status', 'deposited')->sum('tds_amount'),
        ];

        return $this->successResponse([
            'fiscal_year' => $fiscalYear,
            'by_type' => $summary,
            'totals' => $totals,
        ]);
    }
}
