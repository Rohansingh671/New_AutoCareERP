<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\BankAccount;
use App\Models\Account;
use App\Models\JournalEntryLine;
use Illuminate\Http\Request;

class BankAccountController extends Controller
{
    public function index()
    {
        $companyId = auth()->user()->company_id;

        $bankAccounts = BankAccount::where('company_id', $companyId)
            ->orderBy('bank_name')
            ->get();

        $totalBalance = $bankAccounts->sum('current_balance');

        return view('bank-accounts.index', compact('bankAccounts', 'totalBalance'));
    }

    public function create()
    {
        $companyId = auth()->user()->company_id;

        $chartAccounts = Account::where('company_id', $companyId)
            ->where('sub_type', 'bank')
            ->where('is_active', true)
            ->orderBy('code')
            ->get();

        return view('bank-accounts.form', compact('chartAccounts'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'bank_name' => 'required|string|max:255',
            'branch' => 'nullable|string|max:255',
            'account_number' => 'required|string|max:50',
            'account_type' => 'required|in:savings,current,fixed_deposit',
            'opening_balance' => 'nullable|numeric|min:0',
            'account_id' => 'nullable|exists:accounts,id',
        ]);

        $validated['company_id'] = auth()->user()->company_id;
        $validated['opening_balance'] = $validated['opening_balance'] ?? 0;
        $validated['current_balance'] = $validated['opening_balance'];

        BankAccount::create($validated);

        return redirect()->route('bank-accounts.index')->with('success', 'Bank account added successfully.');
    }

    public function show(BankAccount $bankAccount)
    {
        $this->authorizeAccess($bankAccount);

        // Get transactions from linked CoA account
        $transactions = [];
        if ($bankAccount->account_id) {
            $transactions = JournalEntryLine::where('account_id', $bankAccount->account_id)
                ->with('journalEntry')
                ->whereHas('journalEntry', fn($q) => $q->where('is_posted', true))
                ->get()
                ->sortByDesc(fn($l) => $l->journalEntry->date)
                ->take(50);
        }

        return view('bank-accounts.show', compact('bankAccount', 'transactions'));
    }

    public function edit(BankAccount $bankAccount)
    {
        $this->authorizeAccess($bankAccount);

        $companyId = auth()->user()->company_id;
        $chartAccounts = Account::where('company_id', $companyId)
            ->where('sub_type', 'bank')
            ->where('is_active', true)
            ->orderBy('code')
            ->get();

        return view('bank-accounts.form', compact('bankAccount', 'chartAccounts'));
    }

    public function update(Request $request, BankAccount $bankAccount)
    {
        $this->authorizeAccess($bankAccount);

        $validated = $request->validate([
            'bank_name' => 'required|string|max:255',
            'branch' => 'nullable|string|max:255',
            'account_number' => 'required|string|max:50',
            'account_type' => 'required|in:savings,current,fixed_deposit',
            'account_id' => 'nullable|exists:accounts,id',
            'is_active' => 'boolean',
        ]);

        $bankAccount->update($validated);

        return redirect()->route('bank-accounts.index')->with('success', 'Bank account updated successfully.');
    }

    public function destroy(BankAccount $bankAccount)
    {
        $this->authorizeAccess($bankAccount);
        $bankAccount->delete();

        return redirect()->route('bank-accounts.index')->with('success', 'Bank account deleted successfully.');
    }

    private function authorizeAccess(BankAccount $bankAccount): void
    {
        if ($bankAccount->company_id !== auth()->user()->company_id) {
            abort(403);
        }
    }
}
