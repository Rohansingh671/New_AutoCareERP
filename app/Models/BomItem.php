<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class BomItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'bom_id', 'raw_material_id', 'quantity', 'unit', 'wastage_percent',
    ];

    public function billOfMaterial() { return $this->belongsTo(BillOfMaterial::class, 'bom_id'); }
    public function rawMaterial() { return $this->belongsTo(Product::class, 'raw_material_id'); }
}
