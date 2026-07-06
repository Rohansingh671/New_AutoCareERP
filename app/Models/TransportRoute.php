<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Traits\LogsActivity;

class TransportRoute extends Model
{
    use HasFactory, LogsActivity;

    protected $fillable = [
        'company_id',
        'branch_id',
        'shift_id',
        'route_name',
        'route_code',
        'route_type',
        'estimated_duration_minutes',
        'total_distance_km',
        'start_location',
        'end_location',
        'default_vehicle_id',
        'default_driver_id',
        'default_conductor_id',
        'description',
        'is_active',
    ];

    protected $casts = [
        'total_distance_km' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function shift()
    {
        return $this->belongsTo(Shift::class);
    }

    public function stops()
    {
        return $this->hasMany(RouteStop::class, 'route_id')->orderBy('stop_order');
    }

    public function employeeAllocations()
    {
        return $this->hasMany(EmployeeRouteAllocation::class, 'route_id');
    }

    public function vehicleAssignments()
    {
        return $this->hasMany(VehicleAssignment::class, 'route_id');
    }

    /**
     * Get active employees allocated to this route
     */
    public function allocatedEmployees()
    {
        return $this->belongsToMany(Employee::class, 'employee_route_allocations', 'route_id', 'employee_id')
            ->withPivot(['stop_id', 'allocation_type', 'effective_from', 'effective_to', 'is_active'])
            ->wherePivot('is_active', true);
    }

    /**
     * Get count of employees on this route
     */
    public function getEmployeeCountAttribute(): int
    {
        return $this->employeeAllocations()->where('is_active', true)->count();
    }

    /**
     * Scope for active routes
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function defaultVehicle()
    {
        return $this->belongsTo(Vehicle::class, 'default_vehicle_id');
    }

    public function defaultDriver()
    {
        return $this->belongsTo(Driver::class, 'default_driver_id');
    }

    public function defaultConductor()
    {
        return $this->belongsTo(Driver::class, 'default_conductor_id');
    }

    /**
     * Scope for morning routes
     */
    public function scopeMorning($query)
    {
        return $query->whereIn('route_type', ['morning_pickup', 'both']);
    }

    /**
     * Scope for evening routes
     */
    public function scopeEvening($query)
    {
        return $query->whereIn('route_type', ['evening_drop', 'both']);
    }
}