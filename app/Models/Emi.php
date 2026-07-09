<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Services\BikramSambat;
use App\Traits\LogsActivity;
use Carbon\Carbon;

class Emi extends Model
{
    use HasFactory, LogsActivity;

    protected $fillable = [
        'user_id',
        'company_id',
        'bill_id',
        'emi_number',
        'type',
        'party_name',
        'party_phone',
        'party_email',
        'party_address',
        'loan_purpose',
        'principal_amount',
        'interest_rate',
        'interest_type',
        'tenure_months',
        'emi_amount',
        'total_interest',
        'total_amount',
        'total_paid',
        'total_remaining',
        'paid_installments',
        'remaining_installments',
        'start_date',
        'end_date',
        'payment_day',
        'status',
        'collateral',
        'notes',
    ];

    protected $casts = [
        'principal_amount' => 'decimal:2',
        'interest_rate' => 'decimal:2',
        'emi_amount' => 'decimal:2',
        'total_interest' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'total_paid' => 'decimal:2',
        'total_remaining' => 'decimal:2',
        'start_date' => 'date',
        'end_date' => 'date',
    ];

    protected $appends = ['progress_percentage', 'next_due_date', 'is_overdue'];

    // ── Relationships ──────────────────────────────────────

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function bill()
    {
        return $this->belongsTo(Bill::class);
    }

    public function payments()
    {
        return $this->hasMany(EmiPayment::class);
    }

    // ── Accessors ──────────────────────────────────────────

    public function getProgressPercentageAttribute()
    {
        if ($this->total_amount <= 0) return 0;
        return round(($this->total_paid / $this->total_amount) * 100, 2);
    }

    public function getNextDueDateAttribute()
    {
        $nextPayment = $this->payments()
            ->whereIn('status', ['pending', 'overdue'])
            ->orderBy('due_date')
            ->first();

        return $nextPayment ? $nextPayment->due_date->toDateString() : null;
    }

    public function getIsOverdueAttribute()
    {
        return $this->payments()
            ->where('status', 'overdue')
            ->exists();
    }

    // ── EMI Calculation Methods ────────────────────────────

    /**
     * Calculate flat-rate EMI.
     */
    public static function calculateFlatEmi(float $principal, float $annualRate, int $tenureMonths): array
    {
        $totalInterest = ($principal * $annualRate * $tenureMonths) / (12 * 100);
        $totalAmount = $principal + $totalInterest;
        $emiAmount = $totalAmount / $tenureMonths;

        return [
            'emi_amount' => round($emiAmount, 2),
            'total_interest' => round($totalInterest, 2),
            'total_amount' => round($totalAmount, 2),
        ];
    }

    /**
     * Calculate reducing-balance EMI using standard formula:
     * EMI = P × r × (1+r)^n / ((1+r)^n - 1)
     */
    public static function calculateReducingEmi(float $principal, float $annualRate, int $tenureMonths): array
    {
        if ($annualRate == 0) {
            $emiAmount = $principal / $tenureMonths;
            return [
                'emi_amount' => round($emiAmount, 2),
                'total_interest' => 0,
                'total_amount' => round($principal, 2),
            ];
        }

        $monthlyRate = $annualRate / (12 * 100);
        $power = pow(1 + $monthlyRate, $tenureMonths);
        $emiAmount = $principal * $monthlyRate * $power / ($power - 1);
        $totalAmount = $emiAmount * $tenureMonths;
        $totalInterest = $totalAmount - $principal;

        return [
            'emi_amount' => round($emiAmount, 2),
            'total_interest' => round($totalInterest, 2),
            'total_amount' => round($totalAmount, 2),
        ];
    }

    /**
     * Calculate EMI based on interest type.
     */
    public static function calculateEmi(float $principal, float $annualRate, int $tenureMonths, string $interestType = 'flat'): array
    {
        if ($interestType === 'reducing') {
            return self::calculateReducingEmi($principal, $annualRate, $tenureMonths);
        }
        return self::calculateFlatEmi($principal, $annualRate, $tenureMonths);
    }

    /**
     * Calculate an EMI due date according to the configured date system.
     */
    public static function calculateDueDate($startDate, int $monthsToAdd, ?string $dateSystem = 'ad', ?int $paymentDay = null): string
    {
        $startDate = Carbon::parse($startDate)->toDateString();

        if ($dateSystem === 'bs') {
            $bs = BikramSambat::adToBs($startDate);
            $monthIndex = (($bs['year'] * 12) + ($bs['month'] - 1)) + $monthsToAdd;
            $targetYear = intdiv($monthIndex, 12);
            $targetMonth = ($monthIndex % 12) + 1;
            $targetDay = $paymentDay ?: $bs['day'];
            $targetDay = min($targetDay, BikramSambat::getBsMonthDays($targetYear, $targetMonth));

            return BikramSambat::bsToAd($targetYear, $targetMonth, $targetDay);
        }

        $dueDate = Carbon::parse($startDate)->addMonths($monthsToAdd);

        if ($paymentDay) {
            $dueDate->day(min($paymentDay, $dueDate->daysInMonth));
        }

        return $dueDate->toDateString();
    }

    public static function calculateEndDate($startDate, int $tenureMonths, ?string $dateSystem = 'ad', ?int $paymentDay = null): string
    {
        return self::calculateDueDate($startDate, max(0, $tenureMonths - 1), $dateSystem, $paymentDay);
    }

    protected function scheduleDateSystem(): string
    {
        return ($this->company?->settings['date_system'] ?? 'ad') === 'bs' ? 'bs' : 'ad';
    }

    /**
     * Generate amortization schedule for this EMI.
     */
    public function generateSchedule(): array
    {
        $schedule = [];
        $balance = (float) $this->principal_amount;
        $monthlyRate = $this->interest_rate / (12 * 100);
        $startDate = Carbon::parse($this->start_date);
        $paymentDay = $this->payment_day;
        $dateSystem = $this->scheduleDateSystem();

        for ($i = 1; $i <= $this->tenure_months; $i++) {
            $dueDate = self::calculateDueDate($startDate, $i - 1, $dateSystem, $paymentDay);

            if ($this->interest_type === 'reducing') {
                $interestComponent = round($balance * $monthlyRate, 2);
                $principalComponent = round($this->emi_amount - $interestComponent, 2);

                // Adjust the last installment
                if ($i == $this->tenure_months) {
                    $principalComponent = round($balance, 2);
                    $interestComponent = round($this->emi_amount * $this->tenure_months - $this->principal_amount - array_sum(array_column($schedule, 'interest_component')), 2);
                }

                $balance = max(0, round($balance - $principalComponent, 2));
            } else {
                // Flat rate
                $interestComponent = round($this->total_interest / $this->tenure_months, 2);
                $principalComponent = round($this->principal_amount / $this->tenure_months, 2);

                // Adjust the last installment
                if ($i == $this->tenure_months) {
                    $principalComponent = round($balance, 2);
                }

                $balance = max(0, round($balance - $principalComponent, 2));
            }

            $schedule[] = [
                'installment_number' => $i,
                'due_date' => $dueDate,
                'principal_component' => $principalComponent,
                'interest_component' => $interestComponent,
                'emi_amount' => round($principalComponent + $interestComponent, 2),
                'outstanding_balance' => $balance,
            ];
        }

        return $schedule;
    }

    /**
     * Create payment records for all installments.
     */
    public function createPaymentSchedule(): void
    {
        $schedule = $this->generateSchedule();

        foreach ($schedule as $installment) {
            $this->payments()->create([
                'user_id' => $this->user_id,
                'installment_number' => $installment['installment_number'],
                'due_date' => $installment['due_date'],
                'principal_component' => $installment['principal_component'],
                'interest_component' => $installment['interest_component'],
                'emi_amount' => $installment['emi_amount'],
                'outstanding_balance' => $installment['outstanding_balance'],
                'status' => 'pending',
            ]);
        }
    }

    /**
     * Refresh the summary totals from payments.
     */
    public function refreshTotals(): void
    {
        $payments = $this->payments()->get();
        $totalPaid = round((float) $payments->sum('paid_amount'), 2);
        $totalCharges = round(
            (float) $payments->sum('penalty_amount')
            + (float) $payments->sum('overdue_interest_amount'),
            2
        );
        $totalRemaining = round(max(0, (float) $this->total_amount + $totalCharges - $totalPaid), 2);
        $paidCount = $payments->where('status', 'paid')->count();
        $isCompleted = $totalRemaining <= 0;

        $this->update([
            'total_paid' => $totalPaid,
            'total_remaining' => $totalRemaining,
            'paid_installments' => $isCompleted ? $this->tenure_months : $paidCount,
            'remaining_installments' => $isCompleted ? 0 : max(0, $this->tenure_months - $paidCount),
            'status' => $isCompleted ? 'completed' : $this->status,
        ]);
    }

    /**
     * Auto-generate the next EMI reference number.
     */
    public static function generateEmiNumber(int $userId): string
    {
        $lastEmi = self::where('user_id', $userId)->orderBy('id', 'desc')->first();
        $nextNum = $lastEmi ? intval(substr($lastEmi->emi_number ?? 'EMI-0000', 4)) + 1 : 1;
        return 'EMI-' . str_pad($nextNum, 4, '0', STR_PAD_LEFT);
    }
}