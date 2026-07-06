<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CustomJobItem extends Model
{
    use HasFactory;

    protected $table = 'custom_job_items';

    protected $fillable = [
        'company_id',
        'job_id',
        'product_name',
        'category_id',
        'category_name',
        'hs_code',
        'description',
        'quantity',
        'unit_price',
        'tax_rate',
        'total',
    ];

    protected $casts = [
        'quantity' => 'decimal:2',
        'unit_price' => 'decimal:2',
        'tax_rate' => 'decimal:2',
        'total' => 'decimal:2',
    ];

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function job()
    {
        return $this->belongsTo(Job::class);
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