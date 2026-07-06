<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class DeliveryChallan extends Model
{
    use HasFactory;

    protected $fillable = [
        'company_id', 'challan_number', 'bill_id', 'customer_name', 'customer_address',
        'customer_phone', 'delivery_date', 'vehicle_number', 'driver_name', 'status', 'notes',
    ];

    protected $casts = ['delivery_date' => 'date'];

    public function company() { return $this->belongsTo(Company::class); }
    public function bill() { return $this->belongsTo(Bill::class); }
    public function items() { return $this->hasMany(DeliveryChallanItem::class); }
    public function creator() { return $this->belongsTo(User::class, 'created_by'); }
}
