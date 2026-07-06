<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DeliveryTripItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'trip_id',
        'bill_id',
        'delivery_challan_id',
        'customer_name',
        'customer_phone',
        'delivery_address',
        'delivery_order',
        'status',
        'delivery_time',
        'recipient_name',
        'recipient_contact',
        'delivery_notes',
        'failure_reason',
    ];

    protected $casts = [
        'delivery_time' => 'datetime',
    ];

    public function trip()
    {
        return $this->belongsTo(DeliveryTrip::class, 'trip_id');
    }

    public function bill()
    {
        return $this->belongsTo(Bill::class);
    }

    public function deliveryChallan()
    {
        return $this->belongsTo(DeliveryChallan::class);
    }

    /**
     * Get reference document (bill or challan)
     */
    public function getReferenceAttribute(): ?string
    {
        if ($this->bill_id && $this->bill) {
            return 'Bill #' . $this->bill->bill_number;
        }
        if ($this->delivery_challan_id && $this->deliveryChallan) {
            return 'Challan #' . $this->deliveryChallan->challan_number;
        }
        return null;
    }

    /**
     * Mark as delivered
     */
    public function markDelivered(?string $recipientName = null, ?string $notes = null): void
    {
        $this->update([
            'status' => 'delivered',
            'delivery_time' => now(),
            'recipient_name' => $recipientName,
            'delivery_notes' => $notes,
        ]);
    }

    /**
     * Mark as failed
     */
    public function markFailed(string $reason): void
    {
        $this->update([
            'status' => 'failed',
            'failure_reason' => $reason,
        ]);
    }

    /**
     * Scope for pending items
     */
    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    /**
     * Scope for delivered items
     */
    public function scopeDelivered($query)
    {
        return $query->where('status', 'delivered');
    }
}
