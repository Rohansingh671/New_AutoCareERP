<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BankAccount;
use App\Models\JournalEntryLine;
use Illuminate\Http\Request;

class BankAccountController extends Controller
{
    public function index(Request $request)
    {
        $companyId = auth()->user()->company_id;

        $query = BankAccount::where('company_id', $companyId)->with('chartAccount');

        if ($request->search) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('bank_name', 'like', "%{$search}%")
                  ->orWhere('account_number', 'like', "%{$search}%")
                  ->orWhere('branch', 'like', "%{$search}%");
            });
        }

        if ($request->is_active !== null) {
            $query->where('is_active', $request->boolean('is_active'));
        }

        $bankAccounts = $query->orderBy('bank_name')->get();

        return $this->successResponse($bankAccounts);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'account_id' => 'nullable|integer|exists:accounts,id',
            'bank_name' => 'required|string|max:255',
            'branch' => 'nullable|string|max:255',
            'account_number' => 'required|string|max:50',
            'account_type' => 'nullable|string|max:50',
            'opening_balance' => 'nullable|numeric',
            'current_balance' => 'nullable|numeric',
            'is_active' => 'boolean',
        ]);

        $validated['company_id'] = auth()->user()->company_id;

        if (!isset($validated['current_balance']) && isset($validated['opening_balance'])) {
            $validated['current_balance'] = $validated['opening_balance'];
        }

        $bankAccount = BankAccount::create($validated);

        return $this->successResponse($bankAccount, 'Bank account created successfully', 201);
    }

    public function show($id)
    {
        $companyId = auth()->user()->company_id;
        $bankAccount = BankAccount::where('company_id', $companyId)
            ->with('chartAccount')
            ->findOrFail($id);

        // Get recent transactions via linked chart account
        $recentTransactions = [];
        if ($bankAccount->account_id) {
            $recentTransactions = JournalEntryLine::where('account_id', $bankAccount->account_id)
                ->with('journalEntry')
                ->orderBy('id', 'desc')
                ->limit(20)
                ->get();
        }

        return $this->successResponse([
            'bank_account' => $bankAccount,
            'recent_transactions' => $recentTransactions,
        ]);
    }

    public function update(Request $request, $id)
    {
        $bankAccount = BankAccount::where('company_id', auth()->user()->company_id)->findOrFail($id);

        $validated = $request->validate([
            'account_id' => 'nullable|integer|exists:accounts,id',
            'bank_name' => 'required|string|max:255',
            'branch' => 'nullable|string|max:255',
            'account_number' => 'required|string|max:50',
            'account_type' => 'nullable|string|max:50',
            'opening_balance' => 'nullable|numeric',
            'current_balance' => 'nullable|numeric',
            'is_active' => 'boolean',
        ]);

        $bankAccount->update($validated);

        return $this->successResponse($bankAccount, 'Bank account updated successfully');
    }

    public function destroy($id)
    {
        $bankAccount = BankAccount::where('company_id', auth()->user()->company_id)->findOrFail($id);

        if ($bankAccount->paymentVouchers()->exists() || $bankAccount->receiptVouchers()->exists()) {
            return $this->errorResponse('Cannot delete bank account with linked vouchers', 422);
        }

        $bankAccount->delete();

        return $this->successResponse(null, 'Bank account deleted successfully');
    }
}
