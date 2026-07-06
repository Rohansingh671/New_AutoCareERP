<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\ReceiptVoucher;
use App\Models\BankAccount;
use App\Models\Account;
use App\Services\AccountingService;
use App\Services\NepaliNumberWords;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;

class ReceiptVoucherController extends Controller
{
    public function index(Request $request)
    {
        $companyId = auth()->user()->company_id;

        $query = ReceiptVoucher::where('company_id', $companyId)
            ->with('bankAccount');

        if ($request->search) {
            $query->where(function ($q) use ($request) {
                $q->where('received_from', 'like', "%{$request->search}%")
                  ->orWhere('voucher_number', 'like', "%{$request->search}%");
            });
        }

        if ($request->status) {
            $query->where('status', $request->status);
        }

        $vouchers = $query->latest('date')->paginate(20)->withQueryString();

        $totalApproved = ReceiptVoucher::where('company_id', $companyId)->where('status', 'approved')->sum('amount');
        $totalDraft = ReceiptVoucher::where('company_id', $companyId)->where('status', 'draft')->sum('amount');

        return view('receipt-vouchers.index', compact('vouchers', 'totalApproved', 'totalDraft'));
    }

    public function create()
    {
        $companyId = auth()->user()->company_id;

        $bankAccounts = BankAccount::where('company_id', $companyId)
            ->where('is_active', true)
            ->get();

        $accounts = Account::where('company_id', $companyId)
            ->where('is_active', true)
            ->whereDoesntHave('children')
            ->orderBy('code')
            ->get();

        $voucherNumber = ReceiptVoucher::generateNumber($companyId);

        return view('receipt-vouchers.form', compact('bankAccounts', 'accounts', 'voucherNumber'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'date' => 'required|date',
            'received_from' => 'required|string|max:255',
            'payment_method' => 'required|in:cash,cheque,bank_transfer,esewa,khalti,other',
            'bank_account_id' => 'nullable|exists:bank_accounts,id',
            'cheque_number' => 'nullable|string|max:50',
            'cheque_date' => 'nullable|date',
            'amount' => 'required|numeric|min:0.01',
            'description' => 'required|string',
            'credit_account_id' => 'required|exists:accounts,id',
        ]);

        $companyId = auth()->user()->company_id;

        $validated['company_id'] = $companyId;
        $validated['voucher_number'] = ReceiptVoucher::generateNumber($companyId);
        $validated['status'] = 'draft';

        $voucher = ReceiptVoucher::create($validated);

        // Create journal entry
        $creditAccount = Account::find($validated['credit_account_id']);
        $debitAccount = null;

        if ($validated['payment_method'] === 'cash') {
            $debitAccount = Account::where('company_id', $companyId)->where('sub_type', 'cash')->first();
        } else {
            $bankAccount = BankAccount::find($validated['bank_account_id']);
            $debitAccount = $bankAccount?->chartAccount;
        }

        if ($debitAccount && $creditAccount) {
            $journal = AccountingService::createManualJournal(
                $companyId,
                [
                    ['account_id' => $debitAccount->id, 'debit' => $validated['amount'], 'credit' => 0],
                    ['account_id' => $creditAccount->id, 'debit' => 0, 'credit' => $validated['amount']],
                ],
                "Receipt Voucher: {$voucher->voucher_number} - {$validated['received_from']}",
                $validated['date']
            );

            if ($journal) {
                $voucher->update(['journal_entry_id' => $journal->id]);
            }
        }

        return redirect()->route('receipt-vouchers.index')->with('success', 'Receipt voucher created.');
    }

    public function show(ReceiptVoucher $receiptVoucher)
    {
        $this->authorizeAccess($receiptVoucher);
        $receiptVoucher->load('bankAccount', 'journalEntry.lines.account');
        return view('receipt-vouchers.show', compact('receiptVoucher'));
    }

    public function approve(ReceiptVoucher $receiptVoucher)
    {
        $this->authorizeAccess($receiptVoucher);

        if ($receiptVoucher->status !== 'draft') {
            return back()->with('error', 'Only draft vouchers can be approved.');
        }

        $receiptVoucher->update(['status' => 'approved']);

        if ($receiptVoucher->bank_account_id) {
            $bank = $receiptVoucher->bankAccount;
            $bank->increment('current_balance', $receiptVoucher->amount);
        }

        if ($receiptVoucher->journalEntry) {
            $receiptVoucher->journalEntry->update(['is_posted' => true]);
        }

        return back()->with('success', 'Receipt voucher approved.');
    }

    public function void(ReceiptVoucher $receiptVoucher)
    {
        $this->authorizeAccess($receiptVoucher);

        if ($receiptVoucher->status === 'void') {
            return back()->with('error', 'Voucher already voided.');
        }

        if ($receiptVoucher->status === 'approved' && $receiptVoucher->bank_account_id) {
            $bank = $receiptVoucher->bankAccount;
            $bank->decrement('current_balance', $receiptVoucher->amount);
        }

        $receiptVoucher->update(['status' => 'void']);

        if ($receiptVoucher->journalEntry) {
            $receiptVoucher->journalEntry->update(['is_posted' => false]);
        }

        return back()->with('success', 'Receipt voucher voided.');
    }

    public function pdf(ReceiptVoucher $receiptVoucher)
    {
        $this->authorizeAccess($receiptVoucher);
        $receiptVoucher->load('bankAccount', 'journalEntry.lines.account');
        $company = auth()->user()->getCompany();
        $amountInWords = NepaliNumberWords::toWordsEnglish((float) $receiptVoucher->amount);

        $pdf = Pdf::loadView('pdf.receipt-voucher', compact('receiptVoucher', 'company', 'amountInWords'));
        $safeNumber = str_replace(['/', '\\'], '-', $receiptVoucher->voucher_number);
        return $pdf->download("RV-{$safeNumber}.pdf");
    }

    private function authorizeAccess(ReceiptVoucher $receiptVoucher): void
    {
        if ($receiptVoucher->company_id !== auth()->user()->company_id) {
            abort(403);
        }
    }
}
