<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Traits\LogsActivity;

class CategoryStockAdjustment extends Model
{
    use HasFactory, LogsActivity;

    protected $fillable = [
        'company_id',
        'adjustment_number',
        'category_id',
        'location_id',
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

    public function category()
    {
        return $this->belongsTo(ProductCategory::class, 'category_id');
    }

    public function location()
    {
        return $this->belongsTo(Location::class, 'location_id');
    }

    public function items()
    {
        return $this->hasMany(CategoryStockAdjustmentItem::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public static function generateNumber($companyId)
    {
        $count = static::where('company_id', $companyId)->count();

        return 'CSA-' . str_pad($count + 1, 5, '0', STR_PAD_LEFT);
    }
}
