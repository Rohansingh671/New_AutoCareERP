<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Traits\LogsActivity;

class CategoryStockAdjustmentItem extends Model
{
    use HasFactory, LogsActivity;

    protected $fillable = [
        'category_stock_adjustment_id',
        'product_id',
        'batch_id',
        'current_quantity',
        'adjusted_quantity',
        'difference',
    ];

    protected $casts = [
        'current_quantity' => 'integer',
        'adjusted_quantity' => 'integer',
        'difference' => 'integer',
    ];

    public function adjustment()
    {
        return $this->belongsTo(CategoryStockAdjustment::class, 'category_stock_adjustment_id');
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function batch()
    {
        return $this->belongsTo(ProductBatch::class, 'batch_id');
    }
}
