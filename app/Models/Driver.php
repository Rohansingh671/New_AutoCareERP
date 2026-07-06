<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Traits\LogsActivity;

class Driver extends Model
{
    use HasFactory, LogsActivity;

    protected $fillable = [
        'company_id',
        'branch_id',
        'employee_id',
        'license_number',
        'license_expiry',
        'license_type',
        'license_categories',
        'name',
        'phone',
        'address',
        'emergency_contact_name',
        'emergency_contact_phone',
        'status',
        'notes',
    ];

    protected $casts = [
        'license_expiry' => 'date',
        'license_categories' => 'array',
    ];

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function assignedVehicles()
    {
        return $this->hasMany(Vehicle::class, 'assigned_driver_id');
    }

    public function assignments()
    {
        return $this->hasMany(VehicleAssignment::class);
    }

    public function deliveryTrips()
    {
        return $this->hasMany(DeliveryTrip::class);
    }

    public function vehicleLogs()
    {
        return $this->hasMany(VehicleLog::class);
    }

    public function vehicleExpenses()
    {
        return $this->hasMany(VehicleExpense::class);
    }

    /**
     * Get driver's display name
     */
    public function getDisplayNameAttribute(): string
    {
        // Use employee name if linked, otherwise use driver's own name
        return $this->employee?->name ?? $this->name ?? 'Unknown Driver';
    }

    /**
     * Get driver's phone (from employee if linked)
     */
    public function getContactPhoneAttribute(): ?string
    {
        return $this->employee?->phone ?? $this->phone;
    }

    /**
     * Check if license is expiring within given days
     */
    public function isLicenseExpiringSoon(int $days = 30): bool
    {
        if (!$this->license_expiry) return false;
        return $this->license_expiry->diffInDays(now()) <= $days && $this->license_expiry->isFuture();
    }

    /**
     * Scope for available drivers
     */
    public function scopeAvailable($query)
    {
        return $query->where('status', 'available');
    }

    /**
     * Scope for drivers who can drive heavy vehicles
     */
    public function scopeCanDriveHeavy($query)
    {
        return $query->whereIn('license_type', ['heavy', 'both']);
    }
}
