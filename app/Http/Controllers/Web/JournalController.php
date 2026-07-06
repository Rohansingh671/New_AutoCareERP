<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\JournalEntry;
use App\Services\AccountingService;
use App\Services\FiscalYearService;
use App\Services\BikramSambat;
use Illuminate\Http\Request;

class JournalController extends Controller
{
    public function index(Request $request)
    {
        $companyId = auth()->user()->company_id;

        $query = JournalEntry::where('company_id', $companyId)->with('lines.account', 'createdBy');

        if ($request->search) {
            $query->where(function ($q) use ($request) {
                $q->where('voucher_number', 'like', "%{$request->search}%")
                  ->orWhere('description', 'like', "%{$request->search}%");
            });
        }

        if ($request->voucher_type) {
            $query->where('voucher_type', $request->voucher_type);
        }

        if ($request->from_date) {
            $query->where('date', '>=', $request->from_date);
        }

        if ($request->to_date) {
            $query->where('date', '<=', $request->to_date);
        }

        $entries = $query->latest('date')->latest('id')->paginate(20)->withQueryString();

        $voucherTypes = [
            'sales' => 'Sales',
            'purchase' => 'Purchase',
            'payment' => 'Payment',
            'receipt' => 'Receipt',
            'journal' => 'Journal',
            'contra' => 'Contra',
            'credit_note' => 'Credit Note',
            'debit_note' => 'Debit Note',
            'salary' => 'Salary',
            'expense' => 'Expense',
            'income' => 'Income',
        ];

        return view('journals.index', compact('entries', 'voucherTypes'));
    }

    public function create()
    {
        $companyId = auth()->user()->company_id;

        $accounts = Account::where('company_id', $companyId)
            ->where('is_active', true)
            ->whereDoesntHave('children') // Only leaf accounts for journal entries
            ->orderBy('code')
            ->get();

        return view('journals.form', compact('accounts'));
    }

    public function store(Request $request)
    {
        $companyId = auth()->user()->company_id;

        $validated = $request->validate([
            'date' => 'required|date',
            'description' => 'required|string|max:500',
            'lines' => 'required|array|min:2',
            'lines.*.account_id' => 'required|exists:accounts,id',
            'lines.*.debit' => 'nullable|numeric|min:0',
            'lines.*.credit' => 'nullable|numeric|min:0',
            'lines.*.description' => 'nullable|string|max:255',
        ]);

        // Validate balance
        $totalDebit = 0;
        $totalCredit = 0;
        $journalLines = [];

        foreach ($validated['lines'] as $line) {
            $debit = $line['debit'] ?? 0;
            $credit = $line['credit'] ?? 0;

            if ($debit == 0 && $credit == 0) continue;

            $totalDebit += $debit;
            $totalCredit += $credit;

            $journalLines[] = [
                'account_id' => $line['account_id'],
                'debit' => $debit,
                'credit' => $credit,
                'description' => $line['description'] ?? null,
            ];
        }

        if (abs($totalDebit - $totalCredit) > 0.01) {
            return back()->withInput()->with('error', 'Total debits must equal total credits. Debit: Rs. ' . number_format($totalDebit, 2) . ', Credit: Rs. ' . number_format($totalCredit, 2));
        }

        // Check if the fiscal year is closed
        $entryDate = $validated['date'];
        $bsDate = BikramSambat::adToBs($entryDate);
        $fiscalYear = BikramSambat::getFiscalYearForBsDate($bsDate);
        if ($fiscalYear && FiscalYearService::isYearClosed($companyId, $fiscalYear)) {
            return back()->withInput()->with('error', "Fiscal year {$fiscalYear} is closed. No new entries can be posted to a closed fiscal year.");
        }

        if (empty($journalLines)) {
            return back()->withInput()->with('error', 'At least two journal lines with amounts are required.');
        }

        try {
            AccountingService::createManualJournal(
                $companyId,
                $journalLines,
                $validated['description'],
                $validated['date']
            );

            return redirect()->route('journals.index')->with('success', 'Journal entry created successfully.');
        } catch (\Exception $e) {
            return back()->withInput()->with('error', 'Failed to create journal entry: ' . $e->getMessage());
        }
    }

    public function show(JournalEntry $journalEntry)
    {
        $this->authorizeAccess($journalEntry);

        $journalEntry->load('lines.account', 'createdBy');
        $entry = $journalEntry;

        return view('journals.show', compact('entry'));
    }

    private function authorizeAccess(JournalEntry $journalEntry): void
    {
        if ($journalEntry->company_id !== auth()->user()->company_id) {
            abort(403);
        }
    }
}
