<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Traits\LogsActivity;

class Vehicle extends Model
{
    use HasFactory, LogsActivity;

    protected $fillable = [
        'company_id',
        'branch_id',
        'vehicle_number',
        'vehicle_name',
        'vehicle_type',
        'vehicle_category',
        'make',
        'model',
        'year',
        'seating_capacity',
        'load_capacity_kg',
        'fuel_type',
        'purchase_date',
        'purchase_price',
        'insurance_number',
        'insurance_expiry',
        'fitness_expiry',
        'permit_expiry',
        'chassis_number',
        'engine_number',
        'current_odometer',
        'status',
        'assigned_driver_id',
        'notes',
    ];

    protected $casts = [
        'purchase_date' => 'date',
        'insurance_expiry' => 'date',
        'fitness_expiry' => 'date',
        'permit_expiry' => 'date',
        'purchase_price' => 'decimal:2',
        'load_capacity_kg' => 'decimal:2',
        'current_odometer' => 'decimal:2',
    ];

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function assignedDriver()
    {
        return $this->belongsTo(Driver::class, 'assigned_driver_id');
    }

    public function drivers()
    {
        return $this->hasMany(Driver::class);
    }

    public function assignments()
    {
        return $this->hasMany(VehicleAssignment::class);
    }

    public function deliveryTrips()
    {
        return $this->hasMany(DeliveryTrip::class);
    }

    public function logs()
    {
        return $this->hasMany(VehicleLog::class);
    }

    public function expenses()
    {
        return $this->hasMany(VehicleExpense::class);
    }

    public function maintenance()
    {
        return $this->hasMany(VehicleMaintenance::class);
    }

    /**
     * Check if insurance is expiring within given days
     */
    public function isInsuranceExpiringSoon(int $days = 30): bool
    {
        if (!$this->insurance_expiry) return false;
        return $this->insurance_expiry->diffInDays(now()) <= $days && $this->insurance_expiry->isFuture();
    }

    /**
     * Check if fitness is expiring within given days
     */
    public function isFitnessExpiringSoon(int $days = 30): bool
    {
        if (!$this->fitness_expiry) return false;
        return $this->fitness_expiry->diffInDays(now()) <= $days && $this->fitness_expiry->isFuture();
    }

    /**
     * Get the display name for the vehicle
     */
    public function getDisplayNameAttribute(): string
    {
        return $this->vehicle_name ?: $this->vehicle_number;
    }

    /**
     * Scope for active vehicles
     */
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    /**
     * Scope for employee transport vehicles
     */
    public function scopeForEmployeeTransport($query)
    {
        return $query->whereIn('vehicle_category', ['employee_transport', 'both']);
    }

    /**
     * Scope for goods delivery vehicles
     */
    public function scopeForGoodsDelivery($query)
    {
        return $query->whereIn('vehicle_category', ['goods_delivery', 'both']);
    }
}
