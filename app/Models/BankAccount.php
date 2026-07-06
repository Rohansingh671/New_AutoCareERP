<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BankAccount extends Model
{
    use HasFactory;

    protected $fillable = [
        'company_id',
        'account_id',
        'bank_name',
        'branch',
        'account_number',
        'account_type',
        'opening_balance',
        'current_balance',
        'is_active',
    ];

    protected $casts = [
        'opening_balance' => 'decimal:2',
        'current_balance' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function chartAccount()
    {
        return $this->belongsTo(Account::class, 'account_id');
    }

    public function paymentVouchers()
    {
        return $this->hasMany(PaymentVoucher::class);
    }

    public function receiptVouchers()
    {
        return $this->hasMany(ReceiptVoucher::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Get display name (e.g., "Nepal Bank - Savings - ****1234").
     */
    public function getDisplayNameAttribute(): string
    {
        $masked = '****' . substr($this->account_number, -4);
        return "{$this->bank_name} - {$this->account_type} - {$masked}";
    }
}
