<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Traits\LogsActivity;

class StockAdjustment extends Model
{
    use HasFactory, LogsActivity;

    protected $fillable = [
        'company_id',
        'adjustment_number',
        'adjustment_date',
        'type',
        'reason',
        'reference',
        'created_by',
    ];

    protected $casts = [
        'adjustment_date' => 'date',
    ];

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function items()
    {
        return $this->hasMany(StockAdjustmentItem::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public static function generateNumber($companyId)
    {
        $count = static::where('company_id', $companyId)->count();

        return 'ADJ-' . str_pad($count + 1, 5, '0', STR_PAD_LEFT);
    }
}
