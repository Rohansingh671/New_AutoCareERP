<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Traits\LogsActivity;

class VehicleExpense extends Model
{
    use HasFactory, LogsActivity;

    protected $fillable = [
        'company_id',
        'branch_id',
        'vehicle_id',
        'driver_id',
        'expense_type',
        'expense_date',
        'amount',
        'odometer_at_expense',
        'fuel_liters',
        'fuel_rate_per_liter',
        'vendor_name',
        'receipt_number',
        'description',
        'expense_id',
    ];

    protected $casts = [
        'expense_date' => 'date',
        'amount' => 'decimal:2',
        'odometer_at_expense' => 'decimal:2',
        'fuel_liters' => 'decimal:2',
        'fuel_rate_per_liter' => 'decimal:2',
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

    public function expense()
    {
        return $this->belongsTo(Expense::class);
    }

    public function maintenance()
    {
        return $this->hasOne(VehicleMaintenance::class);
    }

    /**
     * Get expense type label
     */
    public function getExpenseTypeLabelAttribute(): string
    {
        return match($this->expense_type) {
            'fuel' => 'Fuel',
            'maintenance' => 'Maintenance',
            'repair' => 'Repair',
            'insurance' => 'Insurance',
            'permit' => 'Permit',
            'toll' => 'Toll',
            'parking' => 'Parking',
            'fine' => 'Fine',
            default => 'Other',
        };
    }

    /**
     * Scope for fuel expenses
     */
    public function scopeFuel($query)
    {
        return $query->where('expense_type', 'fuel');
    }

    /**
     * Scope for maintenance expenses
     */
    public function scopeMaintenance($query)
    {
        return $query->whereIn('expense_type', ['maintenance', 'repair']);
    }

    /**
     * Scope for date range
     */
    public function scopeDateRange($query, $from, $to)
    {
        return $query->whereBetween('expense_date', [$from, $to]);
    }
}
