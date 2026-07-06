<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Traits\LogsActivity;

class Quotation extends Model
{
    use HasFactory, LogsActivity;

    protected $fillable = [
        'company_id',
        'quotation_number',
        'customer_name',
        'customer_phone',
        'customer_alternate_contact_number',
        'customer_email',
        'customer_address',
        'customer_permanent_address',
        'customer_present_address',
        'customer_pan',
        'customer_vat',
        'customer_citizenship_number',
        'customer_citizenship_issued_date',
        'customer_citizenship_issued_location',
        'customer_father_name',
        'customer_grandfather_name',
        'customer_spouse_name',
        'customer_firm_name',
        'quotation_date',
        'valid_until',
        'subtotal',
        'tax_amount',
        'vat_rate',
        'discount_amount',
        'total_amount',
        'status',
        'payment_facility',
        'down_payment_amount',
        'finance_amount',
        'financed_by',
        'finance_interest_rate',
        'finance_period_months',
        'monthly_installment',
        'remaining_due_amount',
        'payment_method_1',
        'payment_method_2',
        'payment_method_3',
        'notes',
    ];

    protected $casts = [
        'quotation_date' => 'date',
        'valid_until' => 'date',
        'customer_citizenship_issued_date' => 'date',
        'subtotal' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'vat_rate' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'down_payment_amount' => 'decimal:2',
        'finance_amount' => 'decimal:2',
        'finance_interest_rate' => 'decimal:2',
        'finance_period_months' => 'integer',
        'monthly_installment' => 'decimal:2',
        'remaining_due_amount' => 'decimal:2',
    ];

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function items()
    {
        return $this->hasMany(QuotationItem::class);
    }
}
