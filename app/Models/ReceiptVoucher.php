<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ReceiptVoucher extends Model
{
    use HasFactory;

    protected $fillable = [
        'company_id',
        'voucher_number',
        'date',
        'received_from',
        'payer_type',
        'payer_id',
        'payment_method',
        'bank_account_id',
        'cheque_number',
        'cheque_date',
        'amount',
        'description',
        'reference',
        'journal_entry_id',
        'status',
    ];

    protected $casts = [
        'date' => 'date',
        'cheque_date' => 'date',
        'amount' => 'decimal:2',
    ];

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function bankAccount()
    {
        return $this->belongsTo(BankAccount::class);
    }

    public function journalEntry()
    {
        return $this->belongsTo(JournalEntry::class);
    }

    public static function generateNumber(int $companyId): string
    {
        $fiscalYear = \App\Services\BikramSambat::getCurrentFiscalYear();
        $last = self::where('company_id', $companyId)
            ->where('voucher_number', 'like', "RV-{$fiscalYear}/%")
            ->orderByRaw('CAST(SUBSTRING_INDEX(voucher_number, "/", -1) AS UNSIGNED) DESC')
            ->first();

        $next = $last ? ((int) last(explode('/', $last->voucher_number)) + 1) : 1;
        return "RV-{$fiscalYear}/" . str_pad($next, 4, '0', STR_PAD_LEFT);
    }
}
