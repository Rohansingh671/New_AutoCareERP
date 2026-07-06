<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class DeliveryChallanItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'delivery_challan_id', 'product_id', 'product_name', 'quantity', 'unit',
    ];

    public function deliveryChallan() { return $this->belongsTo(DeliveryChallan::class); }
    public function product() { return $this->belongsTo(Product::class); }
}
