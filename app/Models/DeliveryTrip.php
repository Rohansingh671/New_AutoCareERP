<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Traits\LogsActivity;

class DeliveryTrip extends Model
{
    use HasFactory, LogsActivity;

    protected $fillable = [
        'company_id',
        'branch_id',
        'vehicle_id',
        'driver_id',
        'trip_number',
        'trip_date',
        'trip_type',
        'origin_address',
        'destination_address',
        'scheduled_start',
        'scheduled_end',
        'actual_start',
        'actual_end',
        'start_odometer',
        'end_odometer',
        'distance_km',
        'status',
        'notes',
    ];

    protected $casts = [
        'trip_date' => 'date',
        'scheduled_start' => 'datetime',
        'scheduled_end' => 'datetime',
        'actual_start' => 'datetime',
        'actual_end' => 'datetime',
        'start_odometer' => 'decimal:2',
        'end_odometer' => 'decimal:2',
        'distance_km' => 'decimal:2',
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

    public function items()
    {
        return $this->hasMany(DeliveryTripItem::class, 'trip_id')->orderBy('delivery_order');
    }

    /**
     * Generate next trip number for company
     */
    public static function generateTripNumber(int $companyId): string
    {
        $prefix = 'TRP';
        $year = date('Y');
        $lastTrip = static::where('company_id', $companyId)
            ->whereYear('created_at', $year)
            ->orderBy('id', 'desc')
            ->first();

        if ($lastTrip && preg_match('/TRP-\d{4}-(\d+)/', $lastTrip->trip_number, $matches)) {
            $nextNumber = (int)$matches[1] + 1;
        } else {
            $nextNumber = 1;
        }

        return sprintf('%s-%s-%04d', $prefix, $year, $nextNumber);
    }

    /**
     * Calculate distance from odometer readings
     */
    public function calculateDistance(): ?float
    {
        if ($this->start_odometer && $this->end_odometer) {
            return $this->end_odometer - $this->start_odometer;
        }
        return null;
    }

    /**
     * Get delivery items count summary
     */
    public function getDeliverySummaryAttribute(): array
    {
        return [
            'total' => $this->items->count(),
            'pending' => $this->items->where('status', 'pending')->count(),
            'delivered' => $this->items->where('status', 'delivered')->count(),
            'failed' => $this->items->where('status', 'failed')->count(),
        ];
    }

    /**
     * Scope for today's trips
     */
    public function scopeToday($query)
    {
        return $query->whereDate('trip_date', today());
    }

    /**
     * Scope for active trips (not completed/cancelled)
     */
    public function scopeActive($query)
    {
        return $query->whereIn('status', ['scheduled', 'in_transit']);
    }
}
