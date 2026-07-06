<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Traits\LogsActivity;

class LedgerVoucher extends Model
{
    use HasFactory, LogsActivity;

    protected $fillable = [
        'company_id',
        'voucher_number',
        'date',
        'account_id',
        'reference_type',
        'reference_id',
        'debit',
        'credit',
        'description',
        'created_by',
    ];

    protected $casts = [
        'date' => 'date',
        'debit' => 'decimal:2',
        'credit' => 'decimal:2',
    ];

    // ─── Relationships ───────────────────────────────────────

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function account()
    {
        return $this->belongsTo(Account::class);
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function reference()
    {
        return $this->morphTo();
    }

    // ─── Scopes ──────────────────────────────────────────────

    public function scopeForCompany($query, $companyId)
    {
        return $query->where('company_id', $companyId);
    }

    public function scopeForAccount($query, $accountId)
    {
        return $query->where('account_id', $accountId);
    }

    public function scopeForPeriod($query, $startDate, $endDate)
    {
        return $query->whereBetween('date', [$startDate, $endDate]);
    }

    // ─── Methods ─────────────────────────────────────────────

    /**
     * Generate next voucher number for a given company.
     */
    public static function generateVoucherNumber(int $companyId): string
    {
        $prefix = 'LV';
        $fiscalYear = \App\Services\BikramSambat::getCurrentFiscalYear();

        $lastEntry = self::where('company_id', $companyId)
            ->where('voucher_number', 'like', "{$prefix}-{$fiscalYear}/%")
            ->orderByRaw('CAST(SUBSTRING_INDEX(voucher_number, "/", -1) AS UNSIGNED) DESC')
            ->first();

        if ($lastEntry) {
            $lastNumber = (int) last(explode('/', $lastEntry->voucher_number));
            $nextNumber = $lastNumber + 1;
        } else {
            $nextNumber = 1;
        }

        return "{$prefix}-{$fiscalYear}/" . str_pad($nextNumber, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Get the balance (debit - credit).
     */
    public function getBalanceAttribute(): float
    {
        return $this->debit - $this->credit;
    }
}
