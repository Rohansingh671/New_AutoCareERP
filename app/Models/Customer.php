<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Customer extends Model
{
    use HasFactory;

    protected $fillable = [
        'company_id',
        'customer_id',
        'name',
        'type',
        'firm_name',
        'father_name',
        'grandfather_name',
        'spouse_name',
        'date_of_birth',
        'gender',
        'phone',
        'alternate_contact_number',
        'email',
        'address',
        'present_address',
        'permanent_address',
        'province',
        'district',
        'municipality',
        'ward',
        'occupation',
        'monthly_income',
        'business_details',
        'pan_number',
        'vat_number',
        'tax_number',
        'credit_limit',
        'payment_terms_days',
        'opening_balance',
        'notes',
        'citizenship_number',
        'citizenship_issued_date',
        'citizenship_issued_location',
        'passport_number',
        'guarantor_name',
        'guarantor_phone',
        'guarantor_address',
        'guarantor_citizenship',
        'guarantor_relation',
        'guarantor_occupation',
        'customer_photo',
        'citizenship_front',
        'citizenship_back',
        'license_copy',
        'pan_copy',
        'passport_photo',
        'agreement_papers',
        'finance_documents',
        'cheque_copy',
        'land_documents',
        'electricity_bill',
        'billbook_copy',
        'jachpass_copy',
        'insurance_copy',
        'other_documents',
        'guarantor_citizenship_front',
        'guarantor_citizenship_back',
        'guarantor_photo',
        'customer_status',
        'status_notes',
        'is_active',
        'account_id',
    ];

    protected $casts = [
        'credit_limit' => 'decimal:2',
        'opening_balance' => 'decimal:2',
        'monthly_income' => 'decimal:2',
        'is_active' => 'boolean',
        'payment_terms_days' => 'integer',
        'date_of_birth' => 'date',
        'citizenship_issued_date' => 'date',
        'other_documents' => 'array',
    ];

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function account()
    {
        return $this->belongsTo(Account::class);
    }

    public function bills()
    {
        return $this->hasMany(Bill::class);
    }

    /**
     * Get total purchases (sales to this customer).
     */
    public function getTotalPurchases(): float
    {
        return round($this->bills()->sum('total_amount'), 2);
    }

    /**
     * Get outstanding balance (unpaid amount).
     */
    public function getOutstandingBalance(): float
    {
        return round(
            $this->bills()
                ->whereIn('payment_status', ['unpaid', 'partial'])
                ->selectRaw('SUM(total_amount - paid_amount) as outstanding')
                ->value('outstanding') ?? 0,
            2
        );
    }

    /**
     * Get last purchase date.
     */
    public function getLastPurchaseDate(): ?string
    {
        $lastBill = $this->bills()->latest('bill_date')->first();
        return $lastBill ? $lastBill->bill_date->format('Y-m-d') : null;
    }

    /**
     * Scope active customers.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope by customer status.
     */
    public function scopeByStatus($query, $status)
    {
        return $query->where('customer_status', $status);
    }

    /**
     * Get status badge HTML.
     */
    public function getStatusBadgeAttribute()
    {
        $badges = [
            'active' => '<span class="px-2 py-1 text-xs rounded-full bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-400">Active</span>',
            'closed' => '<span class="px-2 py-1 text-xs rounded-full bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-400">Closed</span>',
            'blacklisted' => '<span class="px-2 py-1 text-xs rounded-full bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-400">Blacklisted</span>',
            'pending_verification' => '<span class="px-2 py-1 text-xs rounded-full bg-yellow-100 text-yellow-800 dark:bg-yellow-900/30 dark:text-yellow-400">Pending Verification</span>',
        ];
        
        return $badges[$this->customer_status] ?? $badges['active'];
    }
}