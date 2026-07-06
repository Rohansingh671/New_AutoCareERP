<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\JournalEntryLine;
use Illuminate\Http\Request;

class AccountController extends Controller
{
    public function index(Request $request)
    {
        $companyId = auth()->user()->company_id;

        $query = Account::where('company_id', $companyId)
            ->withCount('children')
            ->orderBy('code');

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        $accounts = $query->get();

        // Calculate totals
        $typeTotals = [
            'asset' => Account::where('company_id', $companyId)->where('type', 'asset')->get()->sum(fn($a) => $a->getBalance()),
            'liability' => Account::where('company_id', $companyId)->where('type', 'liability')->get()->sum(fn($a) => $a->getBalance()),
            'equity' => Account::where('company_id', $companyId)->where('type', 'equity')->get()->sum(fn($a) => $a->getBalance()),
            'revenue' => Account::where('company_id', $companyId)->where('type', 'revenue')->get()->sum(fn($a) => $a->getBalance()),
            'expense' => Account::where('company_id', $companyId)->where('type', 'expense')->get()->sum(fn($a) => $a->getBalance()),
        ];

        return view('accounts.index', compact('accounts', 'typeTotals'));
    }

    public function create(Request $request)
    {
        $companyId = auth()->user()->company_id;
        $parentId = $request->query('parent_id');
        $parent = $parentId ? Account::where('company_id', $companyId)->findOrFail($parentId) : null;

        $parentAccounts = Account::where('company_id', $companyId)
            ->where('is_active', true)
            ->orderBy('code')
            ->get();

        return view('accounts.form', compact('parent', 'parentAccounts'));
    }

    public function store(Request $request)
    {
        $companyId = auth()->user()->company_id;

        $validated = $request->validate([
            'code' => 'required|string|max:20',
            'name' => 'required|string|max:255',
            'name_np' => 'nullable|string|max:255',
            'type' => 'required|in:asset,liability,equity,revenue,expense',
            'sub_type' => 'nullable|string|max:50',
            'description' => 'nullable|string',
            'parent_id' => 'nullable|exists:accounts,id',
            'opening_balance' => 'nullable|numeric|min:0',
            'opening_balance_type' => 'nullable|in:debit,credit',
        ]);

        // Check code uniqueness within company
        if (Account::where('company_id', $companyId)->where('code', $validated['code'])->exists()) {
            return back()->withInput()->with('error', 'Account code already exists.');
        }

        $validated['company_id'] = $companyId;
        $validated['opening_balance'] = $validated['opening_balance'] ?? 0;

        // Set level and path
        if ($validated['parent_id']) {
            $parent = Account::findOrFail($validated['parent_id']);
            $validated['level'] = $parent->level + 1;
            $validated['path'] = $parent->path ? ($parent->path . ' > ' . $parent->name) : $parent->name;
        } else {
            $validated['level'] = 0;
            $validated['path'] = '';
        }

        Account::create($validated);

        return redirect()->route('accounts.index')->with('success', 'Account created successfully.');
    }

    public function edit(Account $account)
    {
        $this->authorizeAccess($account);

        if ($account->is_system) {
            return back()->with('error', 'System accounts cannot be edited.');
        }

        $companyId = auth()->user()->company_id;
        $parentAccounts = Account::where('company_id', $companyId)
            ->where('id', '!=', $account->id)
            ->where('is_active', true)
            ->orderBy('code')
            ->get();

        return view('accounts.form', compact('account', 'parentAccounts'));
    }

    public function update(Request $request, Account $account)
    {
        $this->authorizeAccess($account);

        if ($account->is_system) {
            return back()->with('error', 'System accounts cannot be edited.');
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'name_np' => 'nullable|string|max:255',
            'sub_type' => 'nullable|string|max:50',
            'description' => 'nullable|string',
            'is_active' => 'boolean',
        ]);

        $account->update($validated);

        return redirect()->route('accounts.index')->with('success', 'Account updated successfully.');
    }

    public function destroy(Account $account)
    {
        $this->authorizeAccess($account);

        if (!$account->isDeletable()) {
            return back()->with('error', 'This account cannot be deleted. It may be a system account, have journal entries, or have sub-accounts.');
        }

        $account->delete();

        return redirect()->route('accounts.index')->with('success', 'Account deleted successfully.');
    }

    public function ledger(Request $request, Account $account)
    {
        $this->authorizeAccess($account);

        $fromDate = $request->query('from_date');
        $toDate = $request->query('to_date');

        $query = JournalEntryLine::where('account_id', $account->id)
            ->with(['journalEntry' => function ($q) {
                $q->orderBy('date');
            }])
            ->whereHas('journalEntry', function ($q) use ($fromDate, $toDate) {
                $q->where('is_posted', true);
                if ($fromDate) $q->where('date', '>=', $fromDate);
                if ($toDate) $q->where('date', '<=', $toDate);
            });

        $entries = $query->get()->sortBy(fn($line) => $line->journalEntry->date);

        // Calculate running balance
        $runningBalance = 0;
        if ($account->opening_balance > 0 && !$fromDate) {
            $runningBalance = $account->opening_balance_type === 'debit'
                ? ($account->isDebitNature() ? $account->opening_balance : -$account->opening_balance)
                : ($account->isCreditNature() ? $account->opening_balance : -$account->opening_balance);
        }

        $ledgerData = [];
        foreach ($entries as $line) {
            if ($account->isDebitNature()) {
                $runningBalance += $line->debit - $line->credit;
            } else {
                $runningBalance += $line->credit - $line->debit;
            }

            $ledgerData[] = [
                'date' => $line->journalEntry->date,
                'journal_entry_id' => $line->journal_entry_id,
                'voucher_number' => $line->journalEntry->voucher_number,
                'voucher_type' => $line->journalEntry->voucher_type,
                'description' => $line->description ?? $line->journalEntry->description,
                'debit' => $line->debit,
                'credit' => $line->credit,
                'balance' => round($runningBalance, 2),
            ];
        }

        $totalDebit = $account->getTotalDebit($fromDate, $toDate);
        $totalCredit = $account->getTotalCredit($fromDate, $toDate);
        $closingBalance = $account->getBalance($fromDate, $toDate);

        return view('accounts.ledger', compact('account', 'ledgerData', 'totalDebit', 'totalCredit', 'closingBalance', 'fromDate', 'toDate'));
    }

    public function openingBalance()
    {
        $companyId = auth()->user()->company_id;

        $accounts = Account::where('company_id', $companyId)
            ->where('is_active', true)
            ->whereDoesntHave('children')
            ->orderBy('code')
            ->get();

        return view('accounts.opening-balance', compact('accounts'));
    }

    public function saveOpeningBalance(Request $request)
    {
        $companyId = auth()->user()->company_id;

        $validated = $request->validate([
            'balances' => 'required|array',
            'balances.*.account_id' => 'required|exists:accounts,id',
            'balances.*.debit' => 'nullable|numeric|min:0',
            'balances.*.credit' => 'nullable|numeric|min:0',
        ]);

        $totalDebit = 0;
        $totalCredit = 0;

        foreach ($validated['balances'] as $balance) {
            $totalDebit += $balance['debit'] ?? 0;
            $totalCredit += $balance['credit'] ?? 0;
        }

        if (abs($totalDebit - $totalCredit) > 0.01) {
            return back()->withInput()->with('error', 'Total debits must equal total credits. Debit: ' . number_format($totalDebit, 2) . ', Credit: ' . number_format($totalCredit, 2));
        }

        // Create opening balance journal entry
        $lines = [];
        foreach ($validated['balances'] as $balance) {
            $debit = $balance['debit'] ?? 0;
            $credit = $balance['credit'] ?? 0;

            if ($debit > 0 || $credit > 0) {
                $account = Account::where('company_id', $companyId)->findOrFail($balance['account_id']);
                $lines[] = [
                    'account_id' => $account->id,
                    'debit' => $debit,
                    'credit' => $credit,
                    'description' => "Opening balance - {$account->name}",
                ];

                // Also update the account opening balance
                $account->update([
                    'opening_balance' => $debit > 0 ? $debit : $credit,
                    'opening_balance_type' => $debit > 0 ? 'debit' : 'credit',
                ]);
            }
        }

        if (!empty($lines)) {
            \App\Services\AccountingService::createManualJournal(
                $companyId,
                $lines,
                'Opening Balance Entry',
                now()->toDateString()
            );
        }

        return redirect()->route('accounts.index')->with('success', 'Opening balances saved successfully.');
    }

    private function authorizeAccess(Account $account): void
    {
        if ($account->company_id !== auth()->user()->company_id) {
            abort(403);
        }
    }
}