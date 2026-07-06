<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class JobItem extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'job_items';

    protected $fillable = [
        'company_id',
        'job_id',
        'product_id',
        'product_name',
        'category_id',
        'category_name',
        'hs_code',
        'description',
        'quantity',
        'unit_price',
        'tax_rate',
        'total',
        'serial_number',
    ];

    protected $casts = [
        'quantity' => 'decimal:2',
        'unit_price' => 'decimal:2',
        'tax_rate' => 'decimal:2',
        'total' => 'decimal:2',
    ];

    /**
     * Relationships
     */
    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function job()
    {
        return $this->belongsTo(Job::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Helper Methods
     */
    public function calculateTotal(): float
    {
        return $this->quantity * $this->unit_price;
    }

    public function getFormattedSubtotalAttribute(): string
    {
        return 'Rs. ' . number_format($this->calculateTotal(), 2);
    }
}