<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Emi;
use App\Models\EmiPayment;
use Illuminate\Http\Request;

class EmiController extends Controller
{
    /**
     * List all EMIs with filtering, search, and pagination.
     */
    public function index(Request $request)
    {
        $query = Emi::where('user_id', $request->user()->id);

        // Search by party name, emi number, loan purpose
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('party_name', 'like', "%{$search}%")
                    ->orWhere('emi_number', 'like', "%{$search}%")
                    ->orWhere('loan_purpose', 'like', "%{$search}%");
            });
        }

        // Filter by type (given / taken)
        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        // Filter by status
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // Filter by date range
        if ($request->filled('from_date')) {
            $query->whereDate('start_date', '>=', $request->from_date);
        }
        if ($request->filled('to_date')) {
            $query->whereDate('start_date', '<=', $request->to_date);
        }

        $emis = $query->withCount(['payments as paid_count' => function ($q) {
                $q->where('status', 'paid');
            }])
            ->orderBy('created_at', 'desc')
            ->paginate($request->per_page ?? 15);

        return $this->successResponse($emis);
    }

    /**
     * Create a new EMI record with auto-generated payment schedule.
     */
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

        $user = $request->user();

        // Calculate EMI
        $calculation = Emi::calculateEmi(
            $validated['principal_amount'],
            $validated['interest_rate'],
            $validated['tenure_months'],
            $validated['interest_type']
        );

        // Build the EMI record
        $validated['user_id'] = $user->id;
        $validated['company_id'] = $user->company?->id;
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

        // Generate payment schedule
        $emi->createPaymentSchedule();

        $emi->load('payments');

        return $this->successResponse($emi, 'EMI created successfully', 201);
    }

    /**
     * Show a single EMI with its payment schedule.
     */
    public function show(Request $request, Emi $emi)
    {
        if ($emi->user_id !== $request->user()->id) {
            return $this->errorResponse('Unauthorized', 403);
        }

        $emi->load('payments');

        return $this->successResponse($emi);
    }

    /**
     * Update EMI details (only non-financial fields if payments exist).
     */
    public function update(Request $request, Emi $emi)
    {
        if ($emi->user_id !== $request->user()->id) {
            return $this->errorResponse('Unauthorized', 403);
        }

        $hasPayments = $emi->payments()->where('status', 'paid')->exists();

        if ($hasPayments) {
            // Only allow updating non-financial fields once payments have started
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
            // Can update financial fields if no payments made yet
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

            // If financial fields changed, recalculate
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
                $dateSystem = $request->user()->company?->settings['date_system'] ?? 'ad';
                $validated['end_date'] = Emi::calculateEndDate($startDate, $tenure, $dateSystem);

                // Delete old schedule and recreate
                $emi->update($validated);
                $emi->payments()->delete();
                $emi->createPaymentSchedule();
                $emi->load('payments');

                return $this->successResponse($emi, 'EMI updated and schedule regenerated successfully');
            }
        }

        $emi->update($validated);
        $emi->load('payments');

        return $this->successResponse($emi, 'EMI updated successfully');
    }

    /**
     * Delete an EMI and its payment schedule.
     */
    public function destroy(Request $request, Emi $emi)
    {
        if ($emi->user_id !== $request->user()->id) {
            return $this->errorResponse('Unauthorized', 403);
        }

        $emi->delete();

        return $this->successResponse(null, 'EMI deleted successfully');
    }

    /**
     * Record a payment for an EMI installment.
     */
    public function recordPayment(Request $request, Emi $emi, EmiPayment $payment)
    {
        if ($emi->user_id !== $request->user()->id) {
            return $this->errorResponse('Unauthorized', 403);
        }

        if ($payment->emi_id !== $emi->id) {
            return $this->errorResponse('Payment does not belong to this EMI', 400);
        }

        if ($payment->status === 'paid') {
            return $this->errorResponse('This installment is already paid', 400);
        }

        $validated = $request->validate([
            'paid_amount' => 'required|numeric|min:0.01',
            'paid_date' => 'required|date',
            'payment_method' => 'nullable|string|max:50',
            'transaction_reference' => 'nullable|string|max:255',
            'penalty_amount' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string|max:500',
        ]);

        $paidAmount = $validated['paid_amount'];
        $penaltyAmount = $validated['penalty_amount'] ?? 0;

        $status = $paidAmount >= $payment->emi_amount ? 'paid' : 'partially_paid';

        $payment->update([
            'paid_amount' => $paidAmount,
            'paid_date' => $validated['paid_date'],
            'payment_method' => $validated['payment_method'] ?? null,
            'transaction_reference' => $validated['transaction_reference'] ?? null,
            'penalty_amount' => $penaltyAmount,
            'status' => $status,
            'notes' => $validated['notes'] ?? null,
        ]);

        // Refresh EMI totals
        $emi->refreshTotals();
        $emi->load('payments');

        return $this->successResponse($emi, 'Payment recorded successfully');
    }

    /**
     * Get the payment schedule for an EMI.
     */
    public function schedule(Request $request, Emi $emi)
    {
        if ($emi->user_id !== $request->user()->id) {
            return $this->errorResponse('Unauthorized', 403);
        }

        $payments = $emi->payments()->orderBy('installment_number')->get();

        return $this->successResponse($payments);
    }

    /**
     * EMI calculator — preview without creating.
     */
    public function calculate(Request $request)
    {
        $validated = $request->validate([
            'principal_amount' => 'required|numeric|min:1',
            'interest_rate' => 'required|numeric|min:0|max:100',
            'interest_type' => 'required|in:flat,reducing',
            'tenure_months' => 'required|integer|min:1|max:360',
        ]);

        $calculation = Emi::calculateEmi(
            $validated['principal_amount'],
            $validated['interest_rate'],
            $validated['tenure_months'],
            $validated['interest_type']
        );

        // Generate preview schedule
        $tempEmi = new Emi([
            'principal_amount' => $validated['principal_amount'],
            'interest_rate' => $validated['interest_rate'],
            'interest_type' => $validated['interest_type'],
            'tenure_months' => $validated['tenure_months'],
            'emi_amount' => $calculation['emi_amount'],
            'total_interest' => $calculation['total_interest'],
            'total_amount' => $calculation['total_amount'],
            'start_date' => now()->toDateString(),
        ]);

        $schedule = $tempEmi->generateSchedule();

        return $this->successResponse([
            'emi_amount' => $calculation['emi_amount'],
            'total_interest' => $calculation['total_interest'],
            'total_amount' => $calculation['total_amount'],
            'principal_amount' => round($validated['principal_amount'], 2),
            'schedule' => $schedule,
        ], 'EMI calculated successfully');
    }

    /**
     * Get EMI summary/dashboard stats.
     */
    public function summary(Request $request)
    {
        $userId = $request->user()->id;

        $totalGiven = Emi::where('user_id', $userId)->where('type', 'given');
        $totalTaken = Emi::where('user_id', $userId)->where('type', 'taken');

        // Total amounts
        $givenPrincipal = (clone $totalGiven)->sum('principal_amount');
        $takenPrincipal = (clone $totalTaken)->sum('principal_amount');

        // Active counts
        $activeGiven = (clone $totalGiven)->where('status', 'active')->count();
        $activeTaken = (clone $totalTaken)->where('status', 'active')->count();

        // Total remaining
        $givenRemaining = (clone $totalGiven)->where('status', 'active')->sum('total_remaining');
        $takenRemaining = (clone $totalTaken)->where('status', 'active')->sum('total_remaining');

        // Upcoming payments (next 30 days)
        $upcomingPayments = EmiPayment::where('user_id', $userId)
            ->where('status', 'pending')
            ->whereBetween('due_date', [now(), now()->addDays(30)])
            ->with('emi:id,emi_number,party_name,type')
            ->orderBy('due_date')
            ->get();

        // Overdue payments
        $overduePayments = EmiPayment::where('user_id', $userId)
            ->where('status', 'pending')
            ->where('due_date', '<', now())
            ->with('emi:id,emi_number,party_name,type')
            ->orderBy('due_date')
            ->get();

        // Mark overdue payments
        if ($overduePayments->count() > 0) {
            EmiPayment::where('user_id', $userId)
                ->where('status', 'pending')
                ->where('due_date', '<', now())
                ->update(['status' => 'overdue']);

            // Refresh after update
            $overduePayments = EmiPayment::where('user_id', $userId)
                ->where('status', 'overdue')
                ->with('emi:id,emi_number,party_name,type')
                ->orderBy('due_date')
                ->get();
        }

        // Monthly collection/payment this month
        $thisMonthCollected = EmiPayment::where('user_id', $userId)
            ->where('status', 'paid')
            ->whereMonth('paid_date', now()->month)
            ->whereYear('paid_date', now()->year)
            ->whereHas('emi', fn($q) => $q->where('type', 'given'))
            ->sum('paid_amount');

        $thisMonthPaid = EmiPayment::where('user_id', $userId)
            ->where('status', 'paid')
            ->whereMonth('paid_date', now()->month)
            ->whereYear('paid_date', now()->year)
            ->whereHas('emi', fn($q) => $q->where('type', 'taken'))
            ->sum('paid_amount');

        return $this->successResponse([
            'loans_given' => [
                'total_principal' => round($givenPrincipal, 2),
                'active_count' => $activeGiven,
                'total_remaining' => round($givenRemaining, 2),
                'this_month_collected' => round($thisMonthCollected, 2),
            ],
            'loans_taken' => [
                'total_principal' => round($takenPrincipal, 2),
                'active_count' => $activeTaken,
                'total_remaining' => round($takenRemaining, 2),
                'this_month_paid' => round($thisMonthPaid, 2),
            ],
            'upcoming_payments' => $upcomingPayments,
            'overdue_payments' => $overduePayments,
        ]);
    }

    /**
     * Get the next EMI reference number.
     */
    public function getNextEmiNumber(Request $request)
    {
        $nextNumber = Emi::generateEmiNumber($request->user()->id);
        return $this->successResponse(['emi_number' => $nextNumber]);
    }

    /**
     * Update EMI status (e.g., cancel, mark as defaulted).
     */
    public function updateStatus(Request $request, Emi $emi)
    {
        if ($emi->user_id !== $request->user()->id) {
            return $this->errorResponse('Unauthorized', 403);
        }

        $validated = $request->validate([
            'status' => 'required|in:active,completed,overdue,defaulted,cancelled',
        ]);

        $emi->update(['status' => $validated['status']]);

        return $this->successResponse($emi, 'EMI status updated successfully');
    }
}