<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class RecurringInvoice extends Model
{
    use HasFactory;

    protected $fillable = [
        'company_id', 'customer_name', 'customer_pan', 'customer_address', 'customer_phone',
        'frequency', 'next_invoice_date', 'last_generated_date', 'subtotal', 'discount_amount',
        'tax_amount', 'total_amount', 'notes', 'is_active', 'created_by',
    ];

    protected $casts = [
        'next_invoice_date' => 'date',
        'last_generated_date' => 'date',
        'is_active' => 'boolean',
    ];

    public function company() { return $this->belongsTo(Company::class); }
    public function items() { return $this->hasMany(RecurringInvoiceItem::class); }
    public function creator() { return $this->belongsTo(User::class, 'created_by'); }
}
