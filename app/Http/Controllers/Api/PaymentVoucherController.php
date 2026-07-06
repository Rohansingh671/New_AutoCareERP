<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PaymentVoucher;
use Illuminate\Http\Request;

class PaymentVoucherController extends Controller
{
    public function index(Request $request)
    {
        $companyId = auth()->user()->company_id;
        $query = PaymentVoucher::where('company_id', $companyId)->with('bankAccount');

        if ($request->search) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('payee_name', 'like', "%{$search}%")
                  ->orWhere('voucher_number', 'like', "%{$search}%");
            });
        }

        if ($request->status) {
            $query->where('status', $request->status);
        }

        if ($request->payment_method) {
            $query->where('payment_method', $request->payment_method);
        }

        if ($request->from_date) {
            $query->whereDate('date', '>=', $request->from_date);
        }
        if ($request->to_date) {
            $query->whereDate('date', '<=', $request->to_date);
        }

        $vouchers = $query->latest('date')
            ->paginate($request->per_page ?? 15);

        return $this->successResponse($vouchers);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'date' => 'required|date',
            'payee_name' => 'required|string|max:255',
            'payee_type' => 'nullable|string|max:50',
            'payee_id' => 'nullable|integer',
            'payment_method' => 'required|string|max:50',
            'bank_account_id' => 'nullable|integer|exists:bank_accounts,id',
            'cheque_number' => 'nullable|string|max:50',
            'cheque_date' => 'nullable|date',
            'amount' => 'required|numeric|min:0.01',
            'description' => 'nullable|string|max:1000',
            'reference' => 'nullable|string|max:255',
            'status' => 'nullable|in:draft,approved,cancelled',
        ]);

        $companyId = auth()->user()->company_id;
        $validated['company_id'] = $companyId;
        $validated['voucher_number'] = PaymentVoucher::generateNumber($companyId);
        $validated['status'] = $validated['status'] ?? 'draft';

        $voucher = PaymentVoucher::create($validated);

        return $this->successResponse($voucher->load('bankAccount'), 'Payment voucher created successfully', 201);
    }

    public function show($id)
    {
        $voucher = PaymentVoucher::where('company_id', auth()->user()->company_id)
            ->with(['bankAccount', 'journalEntry.lines.account'])
            ->findOrFail($id);

        return $this->successResponse($voucher);
    }

    public function update(Request $request, $id)
    {
        $voucher = PaymentVoucher::where('company_id', auth()->user()->company_id)->findOrFail($id);

        if ($voucher->status === 'approved') {
            return $this->errorResponse('Cannot edit an approved voucher', 422);
        }

        $validated = $request->validate([
            'date' => 'required|date',
            'payee_name' => 'required|string|max:255',
            'payee_type' => 'nullable|string|max:50',
            'payee_id' => 'nullable|integer',
            'payment_method' => 'required|string|max:50',
            'bank_account_id' => 'nullable|integer|exists:bank_accounts,id',
            'cheque_number' => 'nullable|string|max:50',
            'cheque_date' => 'nullable|date',
            'amount' => 'required|numeric|min:0.01',
            'description' => 'nullable|string|max:1000',
            'reference' => 'nullable|string|max:255',
            'status' => 'nullable|in:draft,approved,cancelled',
        ]);

        $voucher->update($validated);

        return $this->successResponse($voucher->load('bankAccount'), 'Payment voucher updated successfully');
    }

    public function destroy($id)
    {
        $voucher = PaymentVoucher::where('company_id', auth()->user()->company_id)->findOrFail($id);

        if ($voucher->status === 'approved') {
            return $this->errorResponse('Cannot delete an approved voucher', 422);
        }

        $voucher->delete();

        return $this->successResponse(null, 'Payment voucher deleted successfully');
    }
}
