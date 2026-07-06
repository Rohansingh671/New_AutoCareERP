<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Traits\LogsActivity;

class VehicleAssignment extends Model
{
    use HasFactory, LogsActivity;

    protected $fillable = [
        'company_id',
        'branch_id',
        'vehicle_id',
        'driver_id',
        'route_id',
        'assignment_date',
        'shift_type',
        'start_time',
        'end_time',
        'status',
        'start_odometer',
        'end_odometer',
        'notes',
    ];

    protected $casts = [
        'assignment_date' => 'date',
        'start_time' => 'datetime:H:i',
        'end_time' => 'datetime:H:i',
        'start_odometer' => 'decimal:2',
        'end_odometer' => 'decimal:2',
    ];

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function vehicle()
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function driver()
    {
        return $this->belongsTo(Driver::class);
    }

    public function route()
    {
        return $this->belongsTo(TransportRoute::class, 'route_id');
    }

    /**
     * Calculate distance covered
     */
    public function getDistanceKmAttribute(): ?float
    {
        if ($this->start_odometer && $this->end_odometer) {
            return $this->end_odometer - $this->start_odometer;
        }
        return null;
    }

    /**
     * Scope for today's assignments
     */
    public function scopeToday($query)
    {
        return $query->whereDate('assignment_date', today());
    }

    /**
     * Scope for scheduled assignments
     */
    public function scopeScheduled($query)
    {
        return $query->where('status', 'scheduled');
    }

    /**
     * Scope for in progress assignments
     */
    public function scopeInProgress($query)
    {
        return $query->where('status', 'in_progress');
    }
}
