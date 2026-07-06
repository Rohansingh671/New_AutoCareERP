<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Emi;
use App\Models\EmiPayment;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;

class EmiController extends Controller
{
    public function index(Request $request)
    {
        $companyId = auth()->user()->company_id;
        $query = Emi::where('company_id', $companyId);

        if ($request->search) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('party_name', 'like', "%{$search}%")
                  ->orWhere('emi_number', 'like', "%{$search}%")
                  ->orWhere('loan_purpose', 'like', "%{$search}%");
            });
        }

        if ($request->type) {
            $query->where('type', $request->type);
        }

        if ($request->status) {
            $query->where('status', $request->status);
        }

        $emis = $query->withCount(['payments as paid_count' => function ($q) {
            $q->where('status', 'paid');
        }])->latest()->paginate(15)->withQueryString();

        // Mark overdue payments
        EmiPayment::whereHas('emi', fn($q) => $q->where('company_id', $companyId))
            ->where('status', 'pending')
            ->where('due_date', '<', now())
            ->update(['status' => 'overdue']);

        // Stats
        $totalGivenActive = Emi::where('company_id', $companyId)->where('type', 'given')->where('status', 'active')->sum('total_remaining');
        $totalTakenActive = Emi::where('company_id', $companyId)->where('type', 'taken')->where('status', 'active')->sum('total_remaining');
        $activeCount = Emi::where('company_id', $companyId)->where('status', 'active')->count();
        $overduePayments = EmiPayment::whereHas('emi', fn($q) => $q->where('company_id', $companyId))
            ->where('status', 'overdue')->count();

        return view('emis.index', compact('emis', 'totalGivenActive', 'totalTakenActive', 'activeCount', 'overduePayments'));
    }

    public function create()
    {
        $emiNumber = Emi::generateEmiNumber(auth()->id());
        return view('emis.form', compact('emiNumber'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'type' => 'required|in:given,taken',
            'party_name' => 'required|string|max:255',
            'party_phone' => 'nullable|string|max:20',
            'party_email' => 'nullable|email|max:255',
            'party_address' => 'nullable|string|max:500',
            'loan_purpose' => 'nullable|string|max:255',
            'principal_amount' => 'required|numeric|min:1',
            'interest_rate' => 'required|numeric|min:0|max:100',
            'interest_type' => 'required|in:flat,reducing',
            'tenure_months' => 'required|integer|min:1|max:360',
            'start_date' => 'required|date',
            'collateral' => 'nullable|string|max:500',
            'notes' => 'nullable|string|max:1000',
        ]);

        $user = auth()->user();
        $calculation = Emi::calculateEmi(
            $validated['principal_amount'],
            $validated['interest_rate'],
            $validated['tenure_months'],
            $validated['interest_type']
        );

        $validated['user_id'] = $user->id;
        $validated['company_id'] = $user->company_id;
        $validated['emi_number'] = Emi::generateEmiNumber($user->id);
        $validated['emi_amount'] = $calculation['emi_amount'];
        $validated['total_interest'] = $calculation['total_interest'];
        $validated['total_amount'] = $calculation['total_amount'];
        $validated['total_paid'] = 0;
        $validated['total_remaining'] = $calculation['total_amount'];
        $validated['paid_installments'] = 0;
        $validated['remaining_installments'] = $validated['tenure_months'];
        $dateSystem = $user->company?->settings['date_system'] ?? 'ad';
        $validated['end_date'] = Emi::calculateEndDate(
            $validated['start_date'],
            $validated['tenure_months'],
            $dateSystem
        );

        $emi = Emi::create($validated);
        $emi->createPaymentSchedule();

        return redirect()->route('emis.show', $emi)
            ->with('success', 'EMI created successfully.');
    }

    public function show(Emi $emi)
    {
        $this->authorizeAccess($emi);
        $emi->load(['payments' => fn($q) => $q->orderBy('installment_number')]);
        return view('emis.show', compact('emi'));
    }

    public function edit(Emi $emi)
    {
        $this->authorizeAccess($emi);
        $hasPayments = $emi->payments()->where('status', 'paid')->exists();
        return view('emis.form', compact('emi', 'hasPayments'));
    }

    public function update(Request $request, Emi $emi)
    {
        $this->authorizeAccess($emi);
        $hasPayments = $emi->payments()->where('status', 'paid')->exists();

        if ($hasPayments) {
            $validated = $request->validate([
                'party_name' => 'sometimes|string|max:255',
                'party_phone' => 'nullable|string|max:20',
                'party_email' => 'nullable|email|max:255',
                'party_address' => 'nullable|string|max:500',
                'loan_purpose' => 'nullable|string|max:255',
                'collateral' => 'nullable|string|max:500',
                'notes' => 'nullable|string|max:1000',
            ]);
        } else {
            $validated = $request->validate([
                'type' => 'sometimes|in:given,taken',
                'party_name' => 'sometimes|string|max:255',
                'party_phone' => 'nullable|string|max:20',
                'party_email' => 'nullable|email|max:255',
                'party_address' => 'nullable|string|max:500',
                'loan_purpose' => 'nullable|string|max:255',
                'principal_amount' => 'sometimes|numeric|min:1',
                'interest_rate' => 'sometimes|numeric|min:0|max:100',
                'interest_type' => 'sometimes|in:flat,reducing',
                'tenure_months' => 'sometimes|integer|min:1|max:360',
                'start_date' => 'sometimes|date',
                'collateral' => 'nullable|string|max:500',
                'notes' => 'nullable|string|max:1000',
            ]);

            $financialFields = ['principal_amount', 'interest_rate', 'interest_type', 'tenure_months', 'start_date'];
            $needsRecalculation = false;
            foreach ($financialFields as $field) {
                if (isset($validated[$field]) && $validated[$field] != $emi->$field) {
                    $needsRecalculation = true;
                    break;
                }
            }

            if ($needsRecalculation) {
                $principal = $validated['principal_amount'] ?? $emi->principal_amount;
                $rate = $validated['interest_rate'] ?? $emi->interest_rate;
                $tenure = $validated['tenure_months'] ?? $emi->tenure_months;
                $interestType = $validated['interest_type'] ?? $emi->interest_type;
                $startDate = $validated['start_date'] ?? $emi->start_date;

                $calculation = Emi::calculateEmi($principal, $rate, $tenure, $interestType);
                $validated['emi_amount'] = $calculation['emi_amount'];
                $validated['total_interest'] = $calculation['total_interest'];
                $validated['total_amount'] = $calculation['total_amount'];
                $validated['total_paid'] = 0;
                $validated['total_remaining'] = $calculation['total_amount'];
                $validated['paid_installments'] = 0;
                $validated['remaining_installments'] = $tenure;
                $dateSystem = auth()->user()->company?->settings['date_system'] ?? 'ad';
                $validated['end_date'] = Emi::calculateEndDate($startDate, $tenure, $dateSystem);

                $emi->update($validated);
                $emi->payments()->delete();
                $emi->createPaymentSchedule();

                return redirect()->route('emis.show', $emi)
                    ->with('success', 'EMI updated and schedule regenerated.');
            }
        }

        $emi->update($validated);
        return redirect()->route('emis.show', $emi)
            ->with('success', 'EMI updated successfully.');
    }

    public function destroy(Emi $emi)
    {
        $this->authorizeAccess($emi);
        $emi->delete();
        return redirect()->route('emis.index')
            ->with('success', 'EMI deleted successfully.');
    }

    public function recordPayment(Request $request, Emi $emi, EmiPayment $payment)
    {
        $this->authorizeAccess($emi);

        if ($payment->emi_id !== $emi->id) {
            abort(404);
        }

        $validated = $request->validate([
            'paid_amount' => 'required|numeric|min:0.01',
            'paid_date' => 'required|date',
            'payment_method' => 'nullable|string|max:50',
            'transaction_reference' => 'nullable|string|max:255',
            'penalty_amount' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string|max:500',
        ]);

        $status = $validated['paid_amount'] >= $payment->emi_amount ? 'paid' : 'partially_paid';

        $payment->update([
            'paid_amount' => $validated['paid_amount'],
            'paid_date' => $validated['paid_date'],
            'payment_method' => $validated['payment_method'] ?? null,
            'transaction_reference' => $validated['transaction_reference'] ?? null,
            'penalty_amount' => $validated['penalty_amount'] ?? 0,
            'status' => $status,
            'notes' => $validated['notes'] ?? null,
        ]);

        $emi->refreshTotals();

        // Sync EMI payments to linked bill
        $this->syncEmiBillPayment($emi);

        return redirect()->route('emis.show', $emi)
            ->with('success', 'Payment recorded successfully.');
    }

    /**
     * Settle all remaining EMI installments at once.
     */
    public function settle(Request $request, Emi $emi)
    {
        $this->authorizeAccess($emi);

        if ($emi->status === 'completed') {
            return back()->with('error', 'This EMI is already completed.');
        }

        $validated = $request->validate([
            'paid_date' => 'required|date',
            'payment_method' => 'nullable|string|max:50',
            'notes' => 'nullable|string|max:500',
        ]);

        // Mark all pending/overdue installments as paid
        $pendingPayments = $emi->payments()->whereIn('status', ['pending', 'overdue', 'partially_paid'])->get();
        
        foreach ($pendingPayments as $payment) {
            $payment->update([
                'paid_amount' => $payment->emi_amount,
                'paid_date' => $validated['paid_date'],
                'payment_method' => $validated['payment_method'] ?? 'cash',
                'status' => 'paid',
                'notes' => $validated['notes'] ?? 'Settled - full EMI payoff',
            ]);
        }

        $emi->refreshTotals();
        $emi->update(['status' => 'completed']);

        // Sync to linked bill
        $this->syncEmiBillPayment($emi);

        return redirect()->route('emis.show', $emi)
            ->with('success', 'EMI settled successfully. All remaining installments have been paid off.');
    }

    /**
     * Generate EMI payment receipt PDF.
     */
    public function paymentReceipt(Emi $emi, EmiPayment $payment)
    {
        $this->authorizeAccess($emi);

        if ($payment->emi_id !== $emi->id) {
            abort(404);
        }

        if ($payment->status !== 'paid') {
            return back()->with('error', 'Receipt can only be generated for paid installments.');
        }

        $company = auth()->user()->company;
        $pdf = Pdf::loadView('pdf.emi-receipt', compact('emi', 'payment', 'company'));
        $safeNumber = str_replace(['/', '\\'], '-', $emi->emi_number);
        return $pdf->download("emi-receipt-{$safeNumber}-{$payment->installment_number}.pdf");
    }

    /**
     * Sync EMI total paid to the linked bill's paid_amount.
     */
    protected function syncEmiBillPayment(Emi $emi): void
    {
        if (!$emi->bill_id) {
            return;
        }

        $bill = $emi->bill;
        if (!$bill) {
            return;
        }

        // Total paid on EMI = down payment + EMI installments paid
        $downPayment = (float) ($bill->emi_down_payment ?? 0);
        $emiPaid = (float) $emi->total_paid;

        // Map EMI principal payments back to bill amount (exclude interest from bill paid_amount)
        $principalPaid = $emi->payments()->where('status', 'paid')->sum('principal_component');
        $newPaidAmount = $downPayment + (float) $principalPaid;
        
        // Cap at total bill amount
        $newPaidAmount = min($newPaidAmount, (float) $bill->total_amount);

        $paymentStatus = 'unpaid';
        if ($newPaidAmount >= $bill->total_amount) {
            $paymentStatus = 'paid';
        } elseif ($newPaidAmount > 0) {
            $paymentStatus = 'partial';
        }

        $bill->update([
            'paid_amount' => round($newPaidAmount, 2),
            'payment_status' => $paymentStatus,
        ]);
    }

    protected function authorizeAccess(Emi $emi)
    {
        if ($emi->company_id !== auth()->user()->company_id) {
            abort(403);
        }
    }
}