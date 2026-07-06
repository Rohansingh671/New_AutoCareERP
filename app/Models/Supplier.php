<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Supplier extends Model
{
    use HasFactory;

    protected $fillable = [
        'company_id',
        'name',
        'phone',
        'email',
        'address',
        'pan_number',
        'vat_number',
        'contact_person',
        'payment_terms_days',
        'opening_balance',
        'notes',
        'is_active',
        'account_id',
    ];

    protected $casts = [
        'opening_balance' => 'decimal:2',
        'is_active' => 'boolean',
        'payment_terms_days' => 'integer',
    ];

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function account()
    {
        return $this->belongsTo(Account::class);
    }

    public function purchases()
    {
        return $this->hasMany(Purchase::class);
    }

    /**
     * Get total purchases from this supplier.
     */
    public function getTotalPurchases(): float
    {
        return round($this->purchases()->sum('total_amount'), 2);
    }

    /**
     * Get outstanding balance (unpaid amount).
     */
    public function getOutstandingBalance(): float
    {
        return round(
            $this->purchases()
                ->whereIn('payment_status', ['unpaid', 'partial'])
                ->selectRaw('SUM(total_amount - paid_amount) as outstanding')
                ->value('outstanding') ?? 0,
            2
        );
    }

    /**
     * Scope active suppliers.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
