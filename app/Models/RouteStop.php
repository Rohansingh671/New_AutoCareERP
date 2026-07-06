<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RouteStop extends Model
{
    use HasFactory;

    protected $fillable = [
        'route_id',
        'stop_name',
        'stop_order',
        'pickup_time',
        'drop_time',
        'address',
        'landmark',
        'latitude',
        'longitude',
        'is_active',
    ];

    protected $casts = [
        'pickup_time' => 'datetime:H:i',
        'drop_time' => 'datetime:H:i',
        'latitude' => 'decimal:8',
        'longitude' => 'decimal:8',
        'is_active' => 'boolean',
    ];

    public function route()
    {
        return $this->belongsTo(TransportRoute::class, 'route_id');
    }

    public function employeeAllocations()
    {
        return $this->hasMany(EmployeeRouteAllocation::class, 'stop_id');
    }

    /**
     * Get employees boarding/alighting at this stop
     */
    public function employees()
    {
        return $this->belongsToMany(Employee::class, 'employee_route_allocations', 'stop_id', 'employee_id')
            ->withPivot(['route_id', 'allocation_type', 'is_active'])
            ->wherePivot('is_active', true);
    }

    /**
     * Get count of employees at this stop
     */
    public function getEmployeeCountAttribute(): int
    {
        return $this->employeeAllocations()->where('is_active', true)->count();
    }

    /**
     * Scope for active stops
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
