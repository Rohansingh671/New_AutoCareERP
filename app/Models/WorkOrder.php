<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class WorkOrder extends Model
{
    use HasFactory;

    protected $fillable = [
        'company_id', 'bom_id', 'work_order_number', 'quantity', 'start_date',
        'expected_completion_date', 'actual_completion_date', 'status', 'notes', 'created_by',
    ];

    protected $casts = [
        'start_date' => 'date',
        'expected_completion_date' => 'date',
        'actual_completion_date' => 'date',
    ];

    public function company() { return $this->belongsTo(Company::class); }
    public function billOfMaterial() { return $this->belongsTo(BillOfMaterial::class, 'bom_id'); }
    public function creator() { return $this->belongsTo(User::class, 'created_by'); }
}
