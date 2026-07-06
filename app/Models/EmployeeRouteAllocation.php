<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EmployeeRouteAllocation extends Model
{
    use HasFactory;

    protected $fillable = [
        'company_id',
        'employee_id',
        'route_id',
        'stop_id',
        'allocation_type',
        'effective_from',
        'effective_to',
        'is_active',
    ];

    protected $casts = [
        'effective_from' => 'date',
        'effective_to' => 'date',
        'is_active' => 'boolean',
    ];

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function route()
    {
        return $this->belongsTo(TransportRoute::class, 'route_id');
    }

    public function stop()
    {
        return $this->belongsTo(RouteStop::class, 'stop_id');
    }

    /**
     * Check if allocation is currently effective
     */
    public function isCurrentlyEffective(): bool
    {
        if (!$this->is_active) return false;
        
        $now = now()->toDateString();
        
        if ($this->effective_from && $this->effective_from > $now) return false;
        if ($this->effective_to && $this->effective_to < $now) return false;
        
        return true;
    }

    /**
     * Scope for active allocations
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope for currently effective allocations
     */
    public function scopeEffective($query)
    {
        return $query->where('is_active', true)
            ->where(function ($q) {
                $q->whereNull('effective_from')
                  ->orWhere('effective_from', '<=', now());
            })
            ->where(function ($q) {
                $q->whereNull('effective_to')
                  ->orWhere('effective_to', '>=', now());
            });
    }
}
