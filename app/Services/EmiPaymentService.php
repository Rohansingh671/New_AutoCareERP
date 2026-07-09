<?php

namespace App\Services;

use App\Models\Emi;
use App\Models\EmiPayment;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EmiPaymentService
{
    /**
     * Record an installment payment and carry any unpaid dues to the next EMI.
     *
     * Overdue interest is simple daily interest at the loan's annual rate,
     * calculated from this installment's due date to the next due date.
     */
    public function record(Emi $emi, EmiPayment $payment, array $data): EmiPayment
    {
        return DB::transaction(function () use ($emi, $payment, $data) {
            $payment = EmiPayment::query()->lockForUpdate()->findOrFail($payment->id);

            if ($payment->status === 'paid') {
                throw ValidationException::withMessages([
                    'paid_amount' => 'This installment is already paid.',
                ]);
            }

            $nextPayment = $emi->payments()
                ->where('installment_number', '>', $payment->installment_number)
                ->orderBy('installment_number')
                ->lockForUpdate()
                ->first();

            $this->removePreviousCarryForward($payment, $nextPayment);

            $penaltyAmount = round(
                (float) ($data['penalty_amount'] ?? $payment->penalty_amount),
                2
            );
            $paymentAmount = round((float) $data['paid_amount'], 2);
            $nonPenaltyDue = round(
                (float) $payment->emi_amount
                + (float) $payment->arrears_amount
                + (float) $payment->overdue_interest_amount,
                2
            );
            $totalPenaltyDue = round(
                (float) $payment->arrears_penalty_amount + $penaltyAmount,
                2
            );
            $amountDue = round($nonPenaltyDue + $totalPenaltyDue, 2);
            $balanceBeforePayment = round(max(0, $amountDue - (float) $payment->paid_amount), 2);

            if ($paymentAmount > $balanceBeforePayment) {
                throw ValidationException::withMessages([
                    'paid_amount' => 'Payment cannot exceed the remaining amount due of Rs. '
                        .number_format($balanceBeforePayment, 2).'.',
                ]);
            }

            $totalPaid = round((float) $payment->paid_amount + $paymentAmount, 2);
            $shortfall = round(max(0, $amountDue - $totalPaid), 2);
            $unpaidPenalty = round(min($totalPenaltyDue, $shortfall), 2);
            $arrearsShortfall = round(max(0, $shortfall - $unpaidPenalty), 2);
            $overdueInterest = $nextPayment
                ? $this->calculateOverdueInterest($emi, $payment, $nextPayment, $arrearsShortfall)
                : 0;

            $payment->update([
                'paid_amount' => $totalPaid,
                'paid_date' => $data['paid_date'],
                'payment_method' => $data['payment_method'] ?? null,
                'transaction_reference' => $data['transaction_reference'] ?? null,
                'penalty_amount' => $penaltyAmount,
                'carried_forward_amount' => $nextPayment ? $arrearsShortfall : 0,
                'carried_forward_penalty' => $nextPayment ? $unpaidPenalty : 0,
                'carried_forward_interest' => $overdueInterest,
                'status' => $shortfall > 0 ? 'partially_paid' : 'paid',
                'notes' => $data['notes'] ?? null,
            ]);

            if ($nextPayment && $shortfall > 0) {
                $nextPayment->update([
                    'arrears_amount' => round(
                        (float) $nextPayment->arrears_amount + $arrearsShortfall,
                        2
                    ),
                    'arrears_penalty_amount' => round(
                        (float) $nextPayment->arrears_penalty_amount + $unpaidPenalty,
                        2
                    ),
                    'overdue_interest_amount' => round(
                        (float) $nextPayment->overdue_interest_amount + $overdueInterest,
                        2
                    ),
                ]);
            }

            if ($shortfall === 0 && (float) $payment->arrears_amount > 0) {
                $emi->payments()
                    ->where('installment_number', '<', $payment->installment_number)
                    ->where('status', 'partially_paid')
                    ->update(['status' => 'paid']);
            }

            $emi->refreshTotals();

            return $payment->refresh();
        });
    }

    private function removePreviousCarryForward(EmiPayment $payment, ?EmiPayment $nextPayment): void
    {
        if (! $nextPayment) {
            return;
        }

        $nextPayment->update([
            'arrears_amount' => round(max(
                0,
                (float) $nextPayment->arrears_amount - (float) $payment->carried_forward_amount
            ), 2),
            'arrears_penalty_amount' => round(max(
                0,
                (float) $nextPayment->arrears_penalty_amount - (float) $payment->carried_forward_penalty
            ), 2),
            'overdue_interest_amount' => round(max(
                0,
                (float) $nextPayment->overdue_interest_amount - (float) $payment->carried_forward_interest
            ), 2),
        ]);
    }

    private function calculateOverdueInterest(
        Emi $emi,
        EmiPayment $payment,
        EmiPayment $nextPayment,
        float $shortfall
    ): float {
        if ($shortfall <= 0 || (float) $emi->interest_rate <= 0) {
            return 0;
        }

        $days = Carbon::parse($payment->due_date)
            ->startOfDay()
            ->diffInDays(Carbon::parse($nextPayment->due_date)->startOfDay());

        return round($shortfall * ((float) $emi->interest_rate / 100) * ($days / 365), 2);
    }
}