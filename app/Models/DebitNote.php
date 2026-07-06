<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DebitNote extends Model
{
    use HasFactory;

    protected $fillable = [
        'company_id',
        'debit_note_number',
        'purchase_id',
        'supplier_name',
        'supplier_phone',
        'supplier_email',
        'supplier_address',
        'supplier_pan',
        'debit_note_date',
        'reason',
        'subtotal',
        'tax_amount',
        'total_amount',
        'status',
        'notes',
    ];

    protected $casts = [
        'debit_note_date' => 'date',
        'subtotal' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'total_amount' => 'decimal:2',
    ];

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function purchase()
    {
        return $this->belongsTo(Purchase::class);
    }

    public function items()
    {
        return $this->hasMany(DebitNoteItem::class);
    }

    /**
     * Generate next debit note number for a company.
     */
    public static function generateNumber(int $companyId): string
    {
        $fy = fiscal_year_prefix();
        $prefix = "DN-{$fy}/";

        $last = static::where('company_id', $companyId)
            ->where('debit_note_number', 'LIKE', $prefix . '%')
            ->orderByDesc('id')
            ->first();

        $seq = 1;
        if ($last) {
            $seq = intval(substr($last->debit_note_number, strlen($prefix))) + 1;
        }

        return $prefix . str_pad($seq, 4, '0', STR_PAD_LEFT);
    }
}
