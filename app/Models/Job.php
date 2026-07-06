<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Job extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'jobs';

    protected $fillable = [
        'company_id',
        'user_id',
        'ticket_id',
        'bill_number',

        // Customer Information (from ticket)
        'customer_name',
        'contact_number',
        'customer_address',
        'customer_vat',

        // Vehicle Information (from ticket)
        'register_number',
        'vehicle_brand',
        'vehicle_model',
        'vehicle_colour',
        'engine_number',
        'vin_number',
        'fuel_battery_type',
        'year',
        'millage',
        'power_value',

        // Ticket Service Information (from ticket)
        'purpose',
        'reported_defects',
        'completed_actions',
        'pending_defects',
        'inspection_report',

        // Staff Information (from ticket)
        'technician_name',
        'supervisor',
        'contact_person',
        'person_contact_number',

        // Job/Bill Details
        'bill_date',
        'due_date',

        // Financial
        'subtotal',
        'discount_amount',
        'tax_amount',
        'vat_rate',
        'total_amount',

        // Payment
        'payment_status',
        'paid_amount',
        'payment_method_1',
        'payment_amount_1',
        'payment_method_2',
        'payment_amount_2',
        'payment_method_3',
        'payment_amount_3',

        // Status & Notes
        'status',
        'job_status',
        'cancellation_reason',
        'cancelled_at',
        'notes',

        // Print & Lock
        'print_count',
        'is_locked',
        'locked_at',

        'proforma_number',
        'invoice_number',

        'created_by',
    ];

    protected $casts = [
        'bill_date' => 'date',
        'due_date' => 'date',
        'subtotal' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'vat_rate' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'payment_amount_1' => 'decimal:2',
        'payment_amount_2' => 'decimal:2',
        'payment_amount_3' => 'decimal:2',
        'cancelled_at' => 'datetime',
        'print_count' => 'integer',
        'is_locked' => 'boolean',
        'locked_at' => 'datetime',
        'purpose' => 'array',
        'power_value' => 'integer',
        'year' => 'integer',
    ];

    protected $appends = ['due_amount'];

    /**
     * Relationships
     */
    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function ticket()
    {
        return $this->belongsTo(Ticket::class);
    }

    public function items()
    {
        return $this->hasMany(JobItem::class);
    }

    public function customItems()
    {
        return $this->hasMany(CustomJobItem::class);
    }

    /**
     * Get all items (both regular and custom) for display
     */
    public function getAllItemsAttribute()
    {
        $regularItems = $this->items->map(function ($item) {
            return (object) [
                'id' => $item->id,
                'product_id' => $item->product_id,
                'product_name' => $item->product_name,
                'category_id' => $item->category_id,
                'category_name' => $item->category_name,
                'hs_code' => $item->hs_code,
                'description' => $item->description,
                'quantity' => $item->quantity,
                'unit_price' => $item->unit_price,
                'tax_rate' => $item->tax_rate,
                'total' => $item->total,
                'is_custom' => false,
            ];
        });

        $customItems = $this->customItems->map(function ($item) {
            return (object) [
                'id' => $item->id,
                'product_id' => null,
                'product_name' => $item->product_name,
                'category_id' => $item->category_id,
                'category_name' => $item->category_name,
                'hs_code' => $item->hs_code,
                'description' => $item->description,
                'quantity' => $item->quantity,
                'unit_price' => $item->unit_price,
                'tax_rate' => $item->tax_rate,
                'total' => $item->total,
                'is_custom' => true,
            ];
        });

        return $regularItems->concat($customItems);
    }

    /**
     * Accessors
     */
    public function getDueAmountAttribute()
    {
        return $this->total_amount - $this->paid_amount;
    }

    public function getStatusBadgeAttribute()
    {
        $badges = [
            'active' => '<span class="px-2 py-1 text-xs rounded-full bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-400">Active</span>',
            'cancelled' => '<span class="px-2 py-1 text-xs rounded-full bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-400">Cancelled</span>',
        ];

        return $badges[$this->status] ?? $badges['active'];
    }

    public function getPaymentStatusBadgeAttribute()
    {
        $badges = [
            'paid' => '<span class="px-2 py-1 text-xs rounded-full bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-400">Paid</span>',
            'partial' => '<span class="px-2 py-1 text-xs rounded-full bg-yellow-100 text-yellow-800 dark:bg-yellow-900/30 dark:text-yellow-400">Partial</span>',
            'unpaid' => '<span class="px-2 py-1 text-xs rounded-full bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-400">Unpaid</span>',
        ];

        return $badges[$this->payment_status] ?? $badges['unpaid'];
    }

    public function getJobStatusBadgeAttribute()
    {
        $badges = [
            'pending' => '<span class="px-2 py-1 text-xs rounded-full bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-400">Pending</span>',
            'in_progress' => '<span class="px-2 py-1 text-xs rounded-full bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-400">In Progress</span>',
            'completed' => '<span class="px-2 py-1 text-xs rounded-full bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-400">Completed</span>',
        ];

        return $badges[$this->job_status] ?? $badges['pending'];
    }

    /**
     * Helper Methods
     */
    public function isEditable(): bool
    {
        return !$this->is_locked && $this->status !== 'cancelled';
    }

    public function isDeletable(): bool
    {
        return !$this->is_locked && $this->status !== 'cancelled';
    }

    public function lock(): void
    {
        if (!$this->is_locked) {
            $this->update([
                'is_locked' => true,
                'locked_at' => now(),
            ]);
        }
    }

    public function cancel(string $reason = null): void
    {
        $this->update([
            'status' => 'cancelled',
            'cancellation_reason' => $reason,
            'cancelled_at' => now(),
        ]);
    }

    /**
     * Scopes
     */
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function scopePaid($query)
    {
        return $query->where('payment_status', 'paid');
    }

    public function scopeUnpaid($query)
    {
        return $query->where('payment_status', 'unpaid');
    }

    public function scopePartial($query)
    {
        return $query->where('payment_status', 'partial');
    }

    public function scopeByDateRange($query, $from, $to)
    {
        return $query->whereBetween('bill_date', [$from, $to]);
    }
}
