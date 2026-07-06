<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Account extends Model
{
    use HasFactory;

    protected $fillable = [
        'company_id',
        'parent_id',
        'code',
        'name',
        'name_np',
        'type',
        'sub_type',
        'description',
        'is_system',
        'is_active',
        'opening_balance',
        'opening_balance_type',
        'level',
        'path',
    ];

    protected $casts = [
        'is_system' => 'boolean',
        'is_active' => 'boolean',
        'opening_balance' => 'decimal:2',
        'level' => 'integer',
    ];

    // ─── Relationships ───────────────────────────────────────

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function parent()
    {
        return $this->belongsTo(Account::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(Account::class, 'parent_id');
    }

    public function childrenRecursive()
    {
        return $this->children()->with('childrenRecursive');
    }

    public function journalLines()
    {
        return $this->hasMany(JournalEntryLine::class);
    }

    // ─── Scopes ──────────────────────────────────────────────

    public function scopeOfType($query, string $type)
    {
        return $query->where('type', $type);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeRoots($query)
    {
        return $query->whereNull('parent_id');
    }

    public function scopeBySubType($query, string $subType)
    {
        return $query->where('sub_type', $subType);
    }

    // ─── Methods ─────────────────────────────────────────────

    /**
     * Whether this account has debit-increase nature (Assets, Expenses).
     */
    public function isDebitNature(): bool
    {
        return in_array($this->type, ['asset', 'expense']);
    }

    /**
     * Whether this account has credit-increase nature (Liabilities, Equity, Revenue).
     */
    public function isCreditNature(): bool
    {
        return in_array($this->type, ['liability', 'equity', 'revenue']);
    }

    /**
     * Get the balance for this account for a given period.
     * For debit-nature accounts: sum(debits) - sum(credits)
     * For credit-nature accounts: sum(credits) - sum(debits)
     */
    public function getBalance(?string $fromDate = null, ?string $toDate = null): float
    {
        $query = $this->journalLines()
            ->whereHas('journalEntry', function ($q) use ($fromDate, $toDate) {
                $q->where('is_posted', true);
                if ($fromDate) {
                    $q->where('date', '>=', $fromDate);
                }
                if ($toDate) {
                    $q->where('date', '<=', $toDate);
                }
            });

        $totalDebit = (clone $query)->sum('debit');
        $totalCredit = (clone $query)->sum('credit');

        $balance = $this->isDebitNature()
            ? $totalDebit - $totalCredit
            : $totalCredit - $totalDebit;

        // Include opening balance if no fromDate filter
        if (!$fromDate) {
            if ($this->opening_balance_type === 'debit') {
                $balance += $this->isDebitNature()
                    ? $this->opening_balance
                    : -$this->opening_balance;
            } elseif ($this->opening_balance_type === 'credit') {
                $balance += $this->isCreditNature()
                    ? $this->opening_balance
                    : -$this->opening_balance;
            }
        }

        return round($balance, 2);
    }

    /**
     * Get total debit for this account in a period.
     */
    public function getTotalDebit(?string $fromDate = null, ?string $toDate = null): float
    {
        $query = $this->journalLines()
            ->whereHas('journalEntry', function ($q) use ($fromDate, $toDate) {
                $q->where('is_posted', true);
                if ($fromDate) $q->where('date', '>=', $fromDate);
                if ($toDate) $q->where('date', '<=', $toDate);
            });

        return round($query->sum('debit'), 2);
    }

    /**
     * Get total credit for this account in a period.
     */
    public function getTotalCredit(?string $fromDate = null, ?string $toDate = null): float
    {
        $query = $this->journalLines()
            ->whereHas('journalEntry', function ($q) use ($fromDate, $toDate) {
                $q->where('is_posted', true);
                if ($fromDate) $q->where('date', '>=', $fromDate);
                if ($toDate) $q->where('date', '<=', $toDate);
            });

        return round($query->sum('credit'), 2);
    }

    /**
     * Check if this account can be deleted.
     */
    public function isDeletable(): bool
    {
        if ($this->is_system) {
            return false;
        }

        if ($this->journalLines()->exists()) {
            return false;
        }

        if ($this->children()->exists()) {
            return false;
        }

        return true;
    }

    /**
     * Get the full path label (e.g. "Assets > Current Assets > Cash in Hand").
     */
    public function getFullPathAttribute(): string
    {
        if ($this->path) {
            return $this->path . ' > ' . $this->name;
        }
        return $this->name;
    }
}
