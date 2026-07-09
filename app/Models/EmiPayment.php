<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Traits\LogsActivity;

class EmiPayment extends Model
{
    use HasFactory, LogsActivity;

    protected $fillable = [
        'emi_id',
        'user_id',
        'installment_number',
        'due_date',
        'paid_date',
        'principal_component',
        'interest_component',
        'emi_amount',
        'arrears_amount',
        'arrears_penalty_amount',
        'overdue_interest_amount',
        'paid_amount',
        'penalty_amount',
        'carried_forward_amount',
        'carried_forward_penalty',
        'carried_forward_interest',
        'outstanding_balance',
        'payment_method',
        'transaction_reference',
        'status',
        'notes',
    ];

    protected $casts = [
        'due_date' => 'date',
        'paid_date' => 'date',
        'principal_component' => 'decimal:2',
        'interest_component' => 'decimal:2',
        'emi_amount' => 'decimal:2',
        'arrears_amount' => 'decimal:2',
        'arrears_penalty_amount' => 'decimal:2',
        'overdue_interest_amount' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'penalty_amount' => 'decimal:2',
        'carried_forward_amount' => 'decimal:2',
        'carried_forward_penalty' => 'decimal:2',
        'carried_forward_interest' => 'decimal:2',
        'outstanding_balance' => 'decimal:2',
    ];

    protected $appends = ['is_overdue', 'amount_due', 'balance_due'];

    // ── Relationships ──────────────────────────────────────

    public function emi()
    {
        return $this->belongsTo(Emi::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // ── Accessors ──────────────────────────────────────────

    public function getIsOverdueAttribute()
    {
        return $this->status === 'pending' && $this->due_date->isPast();
    }

    public function getAmountDueAttribute(): float
    {
        return round(
            (float) $this->emi_amount
            + (float) $this->arrears_amount
            + (float) $this->arrears_penalty_amount
            + (float) $this->overdue_interest_amount
            + (float) $this->penalty_amount,
            2
        );
    }

    public function getBalanceDueAttribute(): float
    {
        return round(max(0, $this->amount_due - (float) $this->paid_amount), 2);
    }
}