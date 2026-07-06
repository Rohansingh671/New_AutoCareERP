<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DepreciationEntry extends Model
{
    use HasFactory;

    protected $fillable = [
        'fixed_asset_id',
        'fiscal_year',
        'opening_value',
        'depreciation_amount',
        'closing_value',
        'journal_entry_id',
    ];

    protected $casts = [
        'opening_value' => 'decimal:2',
        'depreciation_amount' => 'decimal:2',
        'closing_value' => 'decimal:2',
    ];

    public function fixedAsset()
    {
        return $this->belongsTo(FixedAsset::class);
    }

    public function journalEntry()
    {
        return $this->belongsTo(JournalEntry::class);
    }
}
