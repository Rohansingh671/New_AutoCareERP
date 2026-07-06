<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\PaymentVoucher;
use App\Models\BankAccount;
use App\Models\Account;
use App\Services\AccountingService;
use App\Services\NepaliNumberWords;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;

class PaymentVoucherController extends Controller
{
    public function index(Request $request)
    {
        $companyId = auth()->user()->company_id;

        $query = PaymentVoucher::where('company_id', $companyId)
            ->with('bankAccount');

        if ($request->search) {
            $query->where(function ($q) use ($request) {
                $q->where('payee_name', 'like', "%{$request->search}%")
                  ->orWhere('voucher_number', 'like', "%{$request->search}%");
            });
        }

        if ($request->status) {
            $query->where('status', $request->status);
        }

        if ($request->payment_method) {
            $query->where('payment_method', $request->payment_method);
        }

        $vouchers = $query->latest('date')->paginate(20)->withQueryString();

        // Stats
        $totalApproved = PaymentVoucher::where('company_id', $companyId)->where('status', 'approved')->sum('amount');
        $totalDraft = PaymentVoucher::where('company_id', $companyId)->where('status', 'draft')->sum('amount');

        return view('payment-vouchers.index', compact('vouchers', 'totalApproved', 'totalDraft'));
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

        $voucherNumber = PaymentVoucher::generateNumber($companyId);

        return view('payment-vouchers.form', compact('bankAccounts', 'accounts', 'voucherNumber'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'date' => 'required|date',
            'payee_name' => 'required|string|max:255',
            'payment_method' => 'required|in:cash,cheque,bank_transfer,esewa,khalti,other',
            'bank_account_id' => 'nullable|exists:bank_accounts,id',
            'cheque_number' => 'nullable|string|max:50',
            'cheque_date' => 'nullable|date',
            'amount' => 'required|numeric|min:0.01',
            'description' => 'required|string',
            'debit_account_id' => 'required|exists:accounts,id',
        ]);

        $companyId = auth()->user()->company_id;

        $validated['company_id'] = $companyId;
        $validated['voucher_number'] = PaymentVoucher::generateNumber($companyId);
        $validated['status'] = 'draft';

        $voucher = PaymentVoucher::create($validated);

        // Create journal entry
        $debitAccount = Account::find($validated['debit_account_id']);
        $creditAccount = null;

        if ($validated['payment_method'] === 'cash') {
            $creditAccount = Account::where('company_id', $companyId)->where('sub_type', 'cash')->first();
        } else {
            $bankAccount = BankAccount::find($validated['bank_account_id']);
            $creditAccount = $bankAccount?->chartAccount;
        }

        if ($debitAccount && $creditAccount) {
            $journal = AccountingService::createManualJournal(
                $companyId,
                [
                    ['account_id' => $debitAccount->id, 'debit' => $validated['amount'], 'credit' => 0],
                    ['account_id' => $creditAccount->id, 'debit' => 0, 'credit' => $validated['amount']],
                ],
                "Payment Voucher: {$voucher->voucher_number} - {$validated['payee_name']}",
                $validated['date']
            );

            if ($journal) {
                $voucher->update(['journal_entry_id' => $journal->id]);
            }
        }

        return redirect()->route('payment-vouchers.index')->with('success', 'Payment voucher created.');
    }

    public function show(PaymentVoucher $paymentVoucher)
    {
        $this->authorizeAccess($paymentVoucher);
        $paymentVoucher->load('bankAccount', 'journalEntry.lines.account');
        return view('payment-vouchers.show', compact('paymentVoucher'));
    }

    public function approve(PaymentVoucher $paymentVoucher)
    {
        $this->authorizeAccess($paymentVoucher);

        if ($paymentVoucher->status !== 'draft') {
            return back()->with('error', 'Only draft vouchers can be approved.');
        }

        $paymentVoucher->update(['status' => 'approved']);

        // Update bank balance
        if ($paymentVoucher->bank_account_id) {
            $bank = $paymentVoucher->bankAccount;
            $bank->decrement('current_balance', $paymentVoucher->amount);
        }

        // Post journal entry
        if ($paymentVoucher->journalEntry) {
            $paymentVoucher->journalEntry->update(['is_posted' => true]);
        }

        return back()->with('success', 'Payment voucher approved.');
    }

    public function void(PaymentVoucher $paymentVoucher)
    {
        $this->authorizeAccess($paymentVoucher);

        if ($paymentVoucher->status === 'void') {
            return back()->with('error', 'Voucher already voided.');
        }

        // Reverse bank balance if approved
        if ($paymentVoucher->status === 'approved' && $paymentVoucher->bank_account_id) {
            $bank = $paymentVoucher->bankAccount;
            $bank->increment('current_balance', $paymentVoucher->amount);
        }

        $paymentVoucher->update(['status' => 'void']);

        if ($paymentVoucher->journalEntry) {
            $paymentVoucher->journalEntry->update(['is_posted' => false]);
        }

        return back()->with('success', 'Payment voucher voided.');
    }

    public function pdf(PaymentVoucher $paymentVoucher)
    {
        $this->authorizeAccess($paymentVoucher);
        $paymentVoucher->load('bankAccount', 'journalEntry.lines.account');
        $company = auth()->user()->getCompany();
        $amountInWords = NepaliNumberWords::toWordsEnglish((float) $paymentVoucher->amount);

        $pdf = Pdf::loadView('pdf.payment-voucher', compact('paymentVoucher', 'company', 'amountInWords'));
        $safeNumber = str_replace(['/', '\\'], '-', $paymentVoucher->voucher_number);
        return $pdf->download("PV-{$safeNumber}.pdf");
    }

    private function authorizeAccess(PaymentVoucher $paymentVoucher): void
    {
        if ($paymentVoucher->company_id !== auth()->user()->company_id) {
            abort(403);
        }
    }
}
