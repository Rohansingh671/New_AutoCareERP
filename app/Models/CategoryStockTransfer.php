<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Traits\LogsActivity;

class CategoryStockTransfer extends Model
{
    use HasFactory, LogsActivity;

    protected $fillable = [
        'company_id',
        'transfer_number',
        'major_category_id',
        'from_category_id',
        'to_category_id',
        'from_location_id',
        'to_location_id',
        'transfer_date',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'transfer_date' => 'date',
    ];

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function majorCategory()
    {
        return $this->belongsTo(ProductCategory::class, 'major_category_id');
    }

    public function fromCategory()
    {
        return $this->belongsTo(ProductCategory::class, 'from_category_id');
    }

    public function toCategory()
    {
        return $this->belongsTo(ProductCategory::class, 'to_category_id');
    }

    public function fromLocation()
    {
        return $this->belongsTo(Location::class, 'from_location_id');
    }

    public function toLocation()
    {
        return $this->belongsTo(Location::class, 'to_location_id');
    }

    public function items()
    {
        return $this->hasMany(CategoryStockTransferItem::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public static function generateNumber($companyId)
    {
        $count = static::where('company_id', $companyId)->count();

        return 'CST-' . str_pad($count + 1, 5, '0', STR_PAD_LEFT);
    }
}
