<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class JournalEntry extends Model
{
    use HasFactory;

    protected $fillable = [
        'company_id',
        'voucher_number',
        'voucher_type',
        'date',
        'description',
        'reference_type',
        'reference_id',
        'total_amount',
        'is_posted',
        'created_by',
    ];

    protected $casts = [
        'date' => 'date',
        'total_amount' => 'decimal:2',
        'is_posted' => 'boolean',
    ];

    // ─── Relationships ───────────────────────────────────────

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function lines()
    {
        return $this->hasMany(JournalEntryLine::class);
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

    public function scopeForPeriod($query, string $start, string $end)
    {
        return $query->whereBetween('date', [$start, $end]);
    }

    public function scopeOfType($query, string $voucherType)
    {
        return $query->where('voucher_type', $voucherType);
    }

    public function scopePosted($query)
    {
        return $query->where('is_posted', true);
    }

    // ─── Methods ─────────────────────────────────────────────

    /**
     * Check if the journal entry is balanced (debits = credits).
     */
    public function isBalanced(): bool
    {
        return abs($this->getTotalDebit() - $this->getTotalCredit()) < 0.01;
    }

    /**
     * Get total debit of all lines.
     */
    public function getTotalDebit(): float
    {
        return round($this->lines()->sum('debit'), 2);
    }

    /**
     * Get total credit of all lines.
     */
    public function getTotalCredit(): float
    {
        return round($this->lines()->sum('credit'), 2);
    }

    /**
     * Generate next voucher number for a given company and type.
     */
    public static function generateNumber(int $companyId, string $voucherType = 'JV'): string
    {
        return static::generateVoucherNumber($companyId, $voucherType);
    }

    /**
     * Generate next voucher number for a given company and type.
     */
    public static function generateVoucherNumber(int $companyId, string $voucherType): string
    {
        $prefixes = [
            'sales' => 'SV',
            'purchase' => 'PV',
            'payment' => 'PAY',
            'receipt' => 'RCV',
            'journal' => 'JV',
            'contra' => 'CV',
            'credit_note' => 'CNV',
            'debit_note' => 'DNV',
            'salary' => 'SAL',
            'expense' => 'EXP',
            'income' => 'INC',
            'opening_balance' => 'OB',
            'closing' => 'CLS',
        ];

        $prefix = $prefixes[$voucherType] ?? 'JV';
        $fiscalYear = \App\Services\BikramSambat::getCurrentFiscalYear();

        $lastEntry = self::where('company_id', $companyId)
            ->where('voucher_type', $voucherType)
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
}
