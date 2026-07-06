<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CreditNote extends Model
{
    use HasFactory;

    protected $fillable = [
        'company_id',
        'credit_note_number',
        'bill_id',
        'customer_name',
        'customer_phone',
        'customer_email',
        'customer_address',
        'customer_pan',
        'credit_note_date',
        'reason',
        'subtotal',
        'tax_amount',
        'total_amount',
        'status',
        'notes',
    ];

    protected $casts = [
        'credit_note_date' => 'date',
        'subtotal' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'total_amount' => 'decimal:2',
    ];

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function bill()
    {
        return $this->belongsTo(Bill::class);
    }

    public function items()
    {
        return $this->hasMany(CreditNoteItem::class);
    }

    /**
     * Generate next credit note number for a company.
     */
    public static function generateNumber(int $companyId): string
    {
        $fy = fiscal_year_prefix();
        $prefix = "CN-{$fy}/";

        $last = static::where('company_id', $companyId)
            ->where('credit_note_number', 'LIKE', $prefix . '%')
            ->orderByDesc('id')
            ->first();

        $seq = 1;
        if ($last) {
            $seq = intval(substr($last->credit_note_number, strlen($prefix))) + 1;
        }

        return $prefix . str_pad($seq, 4, '0', STR_PAD_LEFT);
    }
}
