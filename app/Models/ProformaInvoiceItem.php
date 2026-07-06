<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class ProformaInvoiceItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'proforma_invoice_id', 'product_id', 'description', 'quantity', 'rate', 'amount', 'tax_percent',
    ];

    public function proformaInvoice() { return $this->belongsTo(ProformaInvoice::class); }
    public function product() { return $this->belongsTo(Product::class); }
}
