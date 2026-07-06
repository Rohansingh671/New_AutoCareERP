<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\LedgerVoucher;
use App\Models\Account;
use App\Models\JournalEntryLine;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;

class LedgerVoucherController extends Controller
{
    public function index(Request $request)
    {
        $companyId = auth()->user()->company_id;
        $fromDate = $request->from_date ? Carbon::parse($request->from_date) : now()->startOfMonth();
        $toDate = $request->to_date ? Carbon::parse($request->to_date) : now();
        $accountId = $request->account_id;

        $query = LedgerVoucher::with(['account', 'createdBy'])
            ->where('company_id', $companyId)
            ->whereBetween('date', [$fromDate, $toDate])
            ->orderBy('date', 'desc')
            ->orderBy('id', 'desc');

        if ($accountId) {
            $query->where('account_id', $accountId);
        }

        $vouchers = $query->paginate(25);

        // Get accounts for filter
        $accounts = Account::where('company_id', $companyId)
            ->where('is_active', true)
            ->whereDoesntHave('children')
            ->orderBy('code')
            ->get();

        // Summary
        $totalDebit = LedgerVoucher::where('company_id', $companyId)
            ->whereBetween('date', [$fromDate, $toDate])
            ->when($accountId, fn($q) => $q->where('account_id', $accountId))
            ->sum('debit');

        $totalCredit = LedgerVoucher::where('company_id', $companyId)
            ->whereBetween('date', [$fromDate, $toDate])
            ->when($accountId, fn($q) => $q->where('account_id', $accountId))
            ->sum('credit');

        return view('ledger-vouchers.index', compact(
            'vouchers',
            'accounts',
            'accountId',
            'fromDate',
            'toDate',
            'totalDebit',
            'totalCredit'
        ));
    }

    public function create()
    {
        $companyId = auth()->user()->company_id;

        $accounts = Account::where('company_id', $companyId)
            ->where('is_active', true)
            ->whereDoesntHave('children')
            ->orderBy('code')
            ->get();

        $voucherNumber = LedgerVoucher::generateVoucherNumber($companyId);

        return view('ledger-vouchers.create', compact('accounts', 'voucherNumber'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'date' => 'required|date',
            'account_id' => 'required|exists:accounts,id',
            'debit' => 'required|numeric|min:0',
            'credit' => 'required|numeric|min:0',
            'description' => 'nullable|string|max:500',
        ]);

        // Ensure at least one of debit or credit is greater than 0
        if ($request->debit <= 0 && $request->credit <= 0) {
            return back()->withErrors(['debit' => 'Either debit or credit must be greater than 0'])->withInput();
        }

        $companyId = auth()->user()->company_id;

        // Verify account belongs to company
        $account = Account::where('company_id', $companyId)
            ->where('id', $request->account_id)
            ->firstOrFail();

        LedgerVoucher::create([
            'company_id' => $companyId,
            'voucher_number' => LedgerVoucher::generateVoucherNumber($companyId),
            'date' => $request->date,
            'account_id' => $request->account_id,
            'debit' => $request->debit ?? 0,
            'credit' => $request->credit ?? 0,
            'description' => $request->description,
            'created_by' => auth()->id(),
        ]);

        return redirect()->route('ledger-vouchers.index')
            ->with('success', 'Ledger voucher created successfully.');
    }

    public function show(LedgerVoucher $ledgerVoucher)
    {
        $this->authorizeAccess($ledgerVoucher);

        $ledgerVoucher->load(['account', 'createdBy']);

        return view('ledger-vouchers.show', compact('ledgerVoucher'));
    }

    public function edit(LedgerVoucher $ledgerVoucher)
    {
        $this->authorizeAccess($ledgerVoucher);

        $companyId = auth()->user()->company_id;

        $accounts = Account::where('company_id', $companyId)
            ->where('is_active', true)
            ->whereDoesntHave('children')
            ->orderBy('code')
            ->get();

        return view('ledger-vouchers.edit', compact('ledgerVoucher', 'accounts'));
    }

    public function update(Request $request, LedgerVoucher $ledgerVoucher)
    {
        $this->authorizeAccess($ledgerVoucher);

        $request->validate([
            'date' => 'required|date',
            'account_id' => 'required|exists:accounts,id',
            'debit' => 'required|numeric|min:0',
            'credit' => 'required|numeric|min:0',
            'description' => 'nullable|string|max:500',
        ]);

        if ($request->debit <= 0 && $request->credit <= 0) {
            return back()->withErrors(['debit' => 'Either debit or credit must be greater than 0'])->withInput();
        }

        $companyId = auth()->user()->company_id;

        // Verify account belongs to company
        Account::where('company_id', $companyId)
            ->where('id', $request->account_id)
            ->firstOrFail();

        $ledgerVoucher->update([
            'date' => $request->date,
            'account_id' => $request->account_id,
            'debit' => $request->debit ?? 0,
            'credit' => $request->credit ?? 0,
            'description' => $request->description,
        ]);

        return redirect()->route('ledger-vouchers.show', $ledgerVoucher)
            ->with('success', 'Ledger voucher updated successfully.');
    }

    public function destroy(LedgerVoucher $ledgerVoucher)
    {
        $this->authorizeAccess($ledgerVoucher);

        $ledgerVoucher->delete();

        return redirect()->route('ledger-vouchers.index')
            ->with('success', 'Ledger voucher deleted successfully.');
    }

    public function pdf(LedgerVoucher $ledgerVoucher)
    {
        $this->authorizeAccess($ledgerVoucher);

        $ledgerVoucher->load(['account', 'createdBy']);
        $company = auth()->user()->getCompany();

        $pdf = Pdf::loadView('pdf.ledger-voucher', compact('ledgerVoucher', 'company'));

        $safeNumber = str_replace(['/', '\\'], '-', $ledgerVoucher->voucher_number);
        return $pdf->download("Ledger-Voucher-{$safeNumber}.pdf");
    }

    public function accountLedger(Request $request, Account $account)
    {
        $companyId = auth()->user()->company_id;

        // Verify account belongs to company
        if ($account->company_id !== $companyId) {
            abort(403);
        }

        $fromDate = $request->from_date ? Carbon::parse($request->from_date) : now()->startOfMonth();
        $toDate = $request->to_date ? Carbon::parse($request->to_date) : now();

        // Get opening balance (transactions before from_date)
        $openingDebit = JournalEntryLine::where('account_id', $account->id)
            ->whereHas('journalEntry', fn($q) => $q
                ->where('company_id', $companyId)
                ->where('is_posted', true)
                ->where('date', '<', $fromDate))
            ->sum('debit');

        $openingCredit = JournalEntryLine::where('account_id', $account->id)
            ->whereHas('journalEntry', fn($q) => $q
                ->where('company_id', $companyId)
                ->where('is_posted', true)
                ->where('date', '<', $fromDate))
            ->sum('credit');

        // Add ledger voucher opening balances
        $openingDebit += LedgerVoucher::where('company_id', $companyId)
            ->where('account_id', $account->id)
            ->where('date', '<', $fromDate)
            ->sum('debit');

        $openingCredit += LedgerVoucher::where('company_id', $companyId)
            ->where('account_id', $account->id)
            ->where('date', '<', $fromDate)
            ->sum('credit');

        $openingBalance = $account->isDebitNature()
            ? $openingDebit - $openingCredit
            : $openingCredit - $openingDebit;

        // Get journal entry lines for the period
        $journalLines = JournalEntryLine::with(['journalEntry'])
            ->where('account_id', $account->id)
            ->whereHas('journalEntry', fn($q) => $q
                ->where('company_id', $companyId)
                ->where('is_posted', true)
                ->whereBetween('date', [$fromDate, $toDate]))
            ->get()
            ->map(function ($line) {
                return [
                    'date' => $line->journalEntry->date,
                    'voucher_number' => $line->journalEntry->voucher_number,
                    'type' => 'Journal',
                    'description' => $line->description ?? $line->journalEntry->description,
                    'debit' => $line->debit,
                    'credit' => $line->credit,
                ];
            });

        // Get ledger vouchers for the period
        $ledgerVoucherLines = LedgerVoucher::where('company_id', $companyId)
            ->where('account_id', $account->id)
            ->whereBetween('date', [$fromDate, $toDate])
            ->get()
            ->map(function ($voucher) {
                return [
                    'date' => $voucher->date,
                    'voucher_number' => $voucher->voucher_number,
                    'type' => 'Ledger',
                    'description' => $voucher->description,
                    'debit' => $voucher->debit,
                    'credit' => $voucher->credit,
                ];
            });

        // Merge and sort by date
        $transactions = $journalLines->merge($ledgerVoucherLines)
            ->sortBy('date')
            ->values();

        // Calculate running balance
        $runningBalance = $openingBalance;
        $transactions = $transactions->map(function ($txn) use (&$runningBalance, $account) {
            if ($account->isDebitNature()) {
                $runningBalance = $runningBalance + $txn['debit'] - $txn['credit'];
            } else {
                $runningBalance = $runningBalance + $txn['credit'] - $txn['debit'];
            }
            $txn['balance'] = $runningBalance;
            return $txn;
        });

        $totalDebit = $transactions->sum('debit');
        $totalCredit = $transactions->sum('credit');
        $closingBalance = $runningBalance;

        return view('ledger-vouchers.account-ledger', compact(
            'account',
            'transactions',
            'openingBalance',
            'totalDebit',
            'totalCredit',
            'closingBalance',
            'fromDate',
            'toDate'
        ));
    }

    private function authorizeAccess(LedgerVoucher $ledgerVoucher)
    {
        if ($ledgerVoucher->company_id !== auth()->user()->company_id) {
            abort(403);
        }
    }
}
