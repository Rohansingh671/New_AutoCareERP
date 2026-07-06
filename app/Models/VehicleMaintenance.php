<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Traits\LogsActivity;

class VehicleMaintenance extends Model
{
    use HasFactory, LogsActivity;

    protected $table = 'vehicle_maintenance';

    protected $fillable = [
        'company_id',
        'vehicle_id',
        'maintenance_type',
        'title',
        'description',
        'maintenance_date',
        'completion_date',
        'next_maintenance_date',
        'next_maintenance_km',
        'odometer_at_maintenance',
        'labor_cost',
        'parts_cost',
        'total_cost',
        'vendor_name',
        'invoice_number',
        'status',
        'vehicle_expense_id',
        'notes',
    ];

    protected $casts = [
        'maintenance_date' => 'date',
        'completion_date' => 'date',
        'next_maintenance_date' => 'date',
        'next_maintenance_km' => 'decimal:2',
        'odometer_at_maintenance' => 'decimal:2',
        'labor_cost' => 'decimal:2',
        'parts_cost' => 'decimal:2',
        'total_cost' => 'decimal:2',
    ];

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function vehicle()
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function vehicleExpense()
    {
        return $this->belongsTo(VehicleExpense::class);
    }

    /**
     * Calculate total cost from parts and labor
     */
    public function calculateTotalCost(): float
    {
        return ($this->labor_cost ?? 0) + ($this->parts_cost ?? 0);
    }

    /**
     * Check if next maintenance is due
     */
    public function isMaintenanceDue(): bool
    {
        if ($this->next_maintenance_date && $this->next_maintenance_date <= today()) {
            return true;
        }
        
        if ($this->next_maintenance_km && $this->vehicle) {
            return $this->vehicle->current_odometer >= $this->next_maintenance_km;
        }
        
        return false;
    }

    /**
     * Get maintenance type label
     */
    public function getMaintenanceTypeLabelAttribute(): string
    {
        return match($this->maintenance_type) {
            'scheduled' => 'Scheduled Service',
            'breakdown' => 'Breakdown',
            'accident' => 'Accident Repair',
            'inspection' => 'Inspection',
            default => 'Other',
        };
    }

    /**
     * Scope for pending maintenance
     */
    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    /**
     * Scope for completed maintenance
     */
    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }
}
