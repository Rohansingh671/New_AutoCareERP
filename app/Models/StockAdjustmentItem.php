<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Traits\LogsActivity;

class StockAdjustmentItem extends Model
{
    use HasFactory, LogsActivity;

    protected $fillable = [
        'stock_adjustment_id',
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

    public function stockAdjustment()
    {
        return $this->belongsTo(StockAdjustment::class);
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
