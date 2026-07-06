<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TdsEntry extends Model
{
    use HasFactory;

    protected $fillable = [
        'company_id',
        'tds_type',
        'section',
        'rate',
        'payee_name',
        'payee_pan',
        'payment_amount',
        'tds_amount',
        'payment_date',
        'deposit_date',
        'deposit_reference',
        'bank_voucher_number',
        'reference_type',
        'reference_id',
        'fiscal_year',
        'month',
        'status',
    ];

    protected $casts = [
        'rate' => 'decimal:2',
        'payment_amount' => 'decimal:2',
        'tds_amount' => 'decimal:2',
        'payment_date' => 'date',
        'deposit_date' => 'date',
        'month' => 'integer',
    ];

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function reference()
    {
        return $this->morphTo();
    }

    /**
     * Get human-readable TDS type.
     */
    public function getTypeLabel(): string
    {
        return match ($this->tds_type) {
            'salary' => 'Salary',
            'rent' => 'Rent',
            'professional_fee' => 'Professional Fee',
            'contract' => 'Contract',
            'interest' => 'Interest',
            'dividend' => 'Dividend',
            'other' => 'Other',
            default => $this->tds_type,
        };
    }

    /**
     * Get Nepal IT Act section reference.
     */
    public function getSectionReference(): string
    {
        return match ($this->tds_type) {
            'salary' => 'Section 87',
            'rent' => 'Section 88(1)',
            'professional_fee' => 'Section 88(1)',
            'contract' => 'Section 88(4)',
            'interest' => 'Section 88(2)',
            'dividend' => 'Section 88(3)',
            default => $this->section ?? 'N/A',
        };
    }
}
