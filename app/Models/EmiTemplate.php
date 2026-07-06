<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EmiTemplate extends Model
{
    use HasFactory;

    protected $fillable = [
        'company_id',
        'name',
        'description',
        'interest_rate',
        'interest_type',
        'tenure_months',
        'down_payment_percentage',
        'processing_fee',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'interest_rate' => 'decimal:2',
        'down_payment_percentage' => 'decimal:2',
        'processing_fee' => 'decimal:2',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function bills()
    {
        return $this->hasMany(Bill::class, 'emi_template_id');
    }

    /**
     * Calculate EMI for a given principal using this template's settings.
     */
    public function calculateForAmount(float $totalAmount): array
    {
        $downPayment = round($totalAmount * ($this->down_payment_percentage / 100), 2);
        $financedAmount = $totalAmount - $downPayment + $this->processing_fee;

        $calculation = Emi::calculateEmi(
            $financedAmount,
            (float) $this->interest_rate,
            $this->tenure_months,
            $this->interest_type
        );

        return [
            'total_amount' => round($totalAmount, 2),
            'down_payment' => $downPayment,
            'processing_fee' => round($this->processing_fee, 2),
            'financed_amount' => round($financedAmount, 2),
            'emi_amount' => $calculation['emi_amount'],
            'total_interest' => $calculation['total_interest'],
            'total_payable' => round($downPayment + $calculation['total_amount'], 2),
            'tenure_months' => $this->tenure_months,
            'interest_rate' => (float) $this->interest_rate,
            'interest_type' => $this->interest_type,
        ];
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order')->orderBy('name');
    }
}
