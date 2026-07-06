<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class VehicleLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'company_id',
        'vehicle_id',
        'driver_id',
        'log_date',
        'start_odometer',
        'end_odometer',
        'total_km',
        'fuel_added_liters',
        'fuel_cost',
        'trips_count',
        'notes',
    ];

    protected $casts = [
        'log_date' => 'date',
        'start_odometer' => 'decimal:2',
        'end_odometer' => 'decimal:2',
        'total_km' => 'decimal:2',
        'fuel_added_liters' => 'decimal:2',
        'fuel_cost' => 'decimal:2',
    ];

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function vehicle()
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function driver()
    {
        return $this->belongsTo(Driver::class);
    }

    /**
     * Calculate distance from odometer if not set
     */
    public function calculateTotalKm(): ?float
    {
        if ($this->start_odometer && $this->end_odometer) {
            return $this->end_odometer - $this->start_odometer;
        }
        return $this->total_km;
    }

    /**
     * Get fuel efficiency (km per liter)
     */
    public function getFuelEfficiencyAttribute(): ?float
    {
        $km = $this->calculateTotalKm();
        if ($km && $this->fuel_added_liters && $this->fuel_added_liters > 0) {
            return round($km / $this->fuel_added_liters, 2);
        }
        return null;
    }

    /**
     * Get cost per km
     */
    public function getCostPerKmAttribute(): ?float
    {
        $km = $this->calculateTotalKm();
        if ($km && $this->fuel_cost && $km > 0) {
            return round($this->fuel_cost / $km, 2);
        }
        return null;
    }

    /**
     * Scope for date range
     */
    public function scopeDateRange($query, $from, $to)
    {
        return $query->whereBetween('log_date', [$from, $to]);
    }
}
