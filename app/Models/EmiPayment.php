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
        'paid_amount',
        'penalty_amount',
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
        'paid_amount' => 'decimal:2',
        'penalty_amount' => 'decimal:2',
        'outstanding_balance' => 'decimal:2',
    ];

    protected $appends = ['is_overdue'];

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
}
