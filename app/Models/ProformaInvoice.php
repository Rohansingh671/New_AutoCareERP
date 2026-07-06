<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class ProformaInvoice extends Model
{
    use HasFactory;

    protected $fillable = [
        'company_id', 'proforma_number', 'customer_name', 'customer_pan',
        'customer_address', 'customer_phone', 'issue_date', 'valid_until',
        'subtotal', 'discount_amount', 'tax_amount', 'total_amount',
        'notes', 'terms', 'status', 'converted_bill_id', 'created_by',
    ];

    protected $casts = [
        'issue_date' => 'date',
        'valid_until' => 'date',
    ];

    public function company() { return $this->belongsTo(Company::class); }
    public function items() { return $this->hasMany(ProformaInvoiceItem::class); }
    public function convertedBill() { return $this->belongsTo(Bill::class, 'converted_bill_id'); }
    public function creator() { return $this->belongsTo(User::class, 'created_by'); }
}
