<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Traits\LogsActivity;

class LeaveBalance extends Model
{
    use HasFactory, LogsActivity;

    protected $fillable = [
        'company_id',
        'employee_id',
        'leave_type_id',
        'fiscal_year',
        'total_days',
        'used_days',
        'carried_forward_days',
    ];

    protected $casts = [
        'total_days' => 'decimal:1',
        'used_days' => 'decimal:1',
        'carried_forward_days' => 'decimal:1',
    ];

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function leaveType()
    {
        return $this->belongsTo(LeaveType::class);
    }

    public function getRemainingDaysAttribute()
    {
        return $this->total_days + $this->carried_forward_days - $this->used_days;
    }
}
