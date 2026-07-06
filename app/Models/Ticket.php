<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Ticket extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'company_id',
        'user_id',
        'ticket_number',
        'ticket_date',
        'register_number',
        'year',
        'datetime_in',
        'datetime_out',
        'millage',
        'vehicle_brand',
        'vehicle_model',
        'vehicle_colour',
        'engine_number',
        'vin_number',
        'customer_name',
        'contact_number',
        'customer_address',
        'customer_vat',
        'fuel_battery_type',
        'power_value',
        'purpose',
        'reported_defects',
        'completed_actions',
        'pending_defects',
        'inspection_report',
        'technician_name',
        'supervisor',
        'contact_person',
        'person_contact_number',
        'ticket_status',
        'is_active',
        'notes',
    ];

    protected $casts = [
        'ticket_date' => 'date',
        'datetime_in' => 'datetime',
        'datetime_out' => 'datetime',
        'power_value' => 'integer',
        'purpose' => 'array',
        'is_active' => 'boolean',
    ];

    /**
     * Relationships
     */
    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function invoices()
    {
        return $this->hasMany(Invoice::class);
    }

    /**
     * Scopes
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeOpened($query)
    {
        return $query->where('ticket_status', 'Opened');
    }

    public function scopeClosed($query)
    {
        return $query->where('ticket_status', 'Closed');
    }

    public function scopeNotOpened($query)
    {
        return $query->where('ticket_status', 'Not Opened');
    }

    public function scopeByDateRange($query, $from, $to)
    {
        return $query->whereBetween('ticket_date', [$from, $to]);
    }

    /**
     * Accessors & Mutators
     */
    public function getStatusBadgeAttribute()
    {
        $badges = [
            'Opened' => '<span class="px-2 py-1 text-xs rounded-full bg-yellow-100 text-yellow-800 dark:bg-yellow-900/30 dark:text-yellow-400">Opened</span>',
            'Closed' => '<span class="px-2 py-1 text-xs rounded-full bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-400">Closed</span>',
            'Not Opened' => '<span class="px-2 py-1 text-xs rounded-full bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-400">Not Opened</span>',
        ];
        
        return $badges[$this->ticket_status] ?? $badges['Not Opened'];
    }

    public function getPurposeListAttribute()
    {
        if (is_array($this->purpose)) {
            return implode(', ', $this->purpose);
        }
        return $this->purpose ?? '-';
    }

    /**
     * Helper Methods
     */
    public function getFuelLevelPercentage(): int
    {
        return $this->power_value ?? 0;
    }

    public function getFormattedDateTimeIn(): string
    {
        return $this->datetime_in ? $this->datetime_in->format('Y-m-d h:i A') : '-';
    }

    public function getFormattedDateTimeOut(): string
    {
        return $this->datetime_out ? $this->datetime_out->format('Y-m-d h:i A') : '-';
    }

    public function canBeEdited(): bool
    {
        return $this->ticket_status !== 'Closed';
    }

    public function canBeDeleted(): bool
    {
        return !$this->invoices()->exists();
    }

    /**
     * Update ticket status based on work completion
     */
    public function updateStatus(string $status): void
    {
        if (in_array($status, ['Not Opened', 'Opened', 'Closed'])) {
            $this->update(['ticket_status' => $status]);
        }
    }

    /**
     * Close ticket with datetime_out
     */
    public function close(): void
    {
        $this->update([
            'ticket_status' => 'Closed',
            'datetime_out' => now(),
        ]);
    }
}