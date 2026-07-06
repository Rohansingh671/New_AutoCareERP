<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Traits\LogsActivity;

class Bill extends Model
{
    use HasFactory, LogsActivity;

    protected $fillable = [
        'company_id',
        'customer_id',
        'bill_number',
        'customer_name',
        'billing_name',
        'customer_phone',
        'customer_alternate_contact_number',
        'customer_email',
        'customer_address',
        'customer_permanent_address',
        'customer_present_address',
        'customer_pan',
        'customer_vat',
        'customer_tax_number',
        'customer_citizenship_number',
        'customer_citizenship_issued_date',
        'customer_citizenship_issued_location',
        'customer_father_name',
        'customer_grandfather_name',
        'customer_spouse_name',
        'customer_firm_name',
        'is_personal_billing',
        'bill_date',
        'due_date',
        'subtotal',
        'tax_amount',
        'vat_rate',
        'discount_amount',
        'total_amount',
        'paid_amount',
        'payment_status',
        'payment_facility',
        'down_payment_amount',
        'finance_amount',
        'financed_by',
        'finance_interest_rate',
        'finance_period_months',
        'monthly_installment',
        'remaining_due_amount',
        'payment_method_1',
        'payment_amount_1',
        'payment_method_2',
        'payment_amount_2',
        'payment_method_3',
        'payment_amount_3',
        'status',
        'cancellation_reason',
        'cancelled_at',
        'notes',
        'has_emi',
        'emi_id',
        'emi_template_id',
        'emi_down_payment',
        'emi_financed_amount',
        'print_count',
        'is_locked',
        'locked_at',
    ];

    protected $casts = [
        'bill_date' => 'date',
        'due_date' => 'date',
        'customer_citizenship_issued_date' => 'date',
        'subtotal' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'vat_rate' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'down_payment_amount' => 'decimal:2',
        'finance_amount' => 'decimal:2',
        'finance_interest_rate' => 'decimal:2',
        'finance_period_months' => 'integer',
        'monthly_installment' => 'decimal:2',
        'remaining_due_amount' => 'decimal:2',
        'payment_amount_1' => 'decimal:2',
        'payment_amount_2' => 'decimal:2',
        'payment_amount_3' => 'decimal:2',
        'cancelled_at' => 'datetime',
        'has_emi' => 'boolean',
        'emi_down_payment' => 'decimal:2',
        'emi_financed_amount' => 'decimal:2',
        'print_count' => 'integer',
        'is_locked' => 'boolean',
        'locked_at' => 'datetime',
        'is_personal_billing' => 'boolean',
    ];

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function items()
    {
        return $this->hasMany(BillItem::class);
    }

    public function emi()
    {
        return $this->belongsTo(Emi::class);
    }

    public function emiTemplate()
    {
        return $this->belongsTo(EmiTemplate::class);
    }

    public function warrantyClaims()
    {
        return $this->hasMany(WarrantyClaim::class);
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function getDueAmountAttribute()
    {
        return $this->total_amount - $this->paid_amount;
    }

    public function getTotalAttribute()
    {
        return $this->total_amount;
    }

    public function creditNotes()
    {
        return $this->hasMany(CreditNote::class);
    }

    /**
     * Lock the bill (after first print).
     */
    public function lock(): void
    {
        if (!$this->is_locked) {
            $this->update([
                'is_locked' => true,
                'locked_at' => now(),
            ]);
        }
    }

    /**
     * Check if bill can be edited.
     */
    public function isEditable(): bool
    {
        return !$this->is_locked && $this->status !== 'cancelled';
    }
}
