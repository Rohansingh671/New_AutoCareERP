<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductItemsYatayatInsurance extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'product_items_yatayat_insurance';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'company_id',
        'product_id',
        'product_sku',
        
        // Yatayat Registration fields only
        'has_yatayat_registration',
        'temporary_number',
        'temporary_number_date',
        'temporary_expiry_date',
        'private_number',
        'public_number',
        'registration_date',
        'registration_office',
        'bluebook_number',
        'tax_payment_status',
        'renewal_date',
        'fitness_date',
        'route_permit_details',
        
        // Yatayat Documents
        'bluebook_copy',
        'tax_receipt',
        'registration_certificate',
        'route_permit_copy',
        'number_plate_photo',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'has_yatayat_registration' => 'boolean',
        'temporary_number_date' => 'date',
        'temporary_expiry_date' => 'date',
        'registration_date' => 'date',
        'renewal_date' => 'date',
        'fitness_date' => 'date',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * The attributes that should be appended to the model's array form.
     *
     * @var array<int, string>
     */
    protected $appends = [
        'tax_payment_status_label',
        'registration_number',
    ];

    /**
     * Get the company that owns the Yatayat Registration record.
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /**
     * Get the product that owns the Yatayat Registration record.
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    // ========== Accessors ==========

    /**
     * Get tax payment status label.
     */
    public function getTaxPaymentStatusLabelAttribute(): string
    {
        $labels = [
            'paid' => 'Paid',
            'unpaid' => 'Unpaid',
            'exempt' => 'Exempt',
        ];
        
        return $labels[$this->tax_payment_status] ?? 'Not Specified';
    }

    /**
     * Get tax payment status color class.
     */
    public function getTaxPaymentStatusColorAttribute(): string
    {
        $colors = [
            'paid' => 'success',
            'unpaid' => 'danger',
            'exempt' => 'info',
        ];
        
        return $colors[$this->tax_payment_status] ?? 'secondary';
    }

    /**
     * Get registration number (prefer private/public number over temporary).
     */
    public function getRegistrationNumberAttribute(): ?string
    {
        if ($this->private_number) {
            return $this->private_number;
        }
        
        if ($this->public_number) {
            return $this->public_number;
        }
        
        if ($this->temporary_number) {
            return 'Temp: ' . $this->temporary_number;
        }
        
        return null;
    }

    /**
     * Check if registration is active.
     */
    public function isRegistrationActive(): bool
    {
        if (!$this->has_yatayat_registration) {
            return false;
        }
        
        // Permanent registration (no expiry)
        if (!$this->temporary_expiry_date) {
            return true;
        }
        
        // Check if not expired
        return now()->lte($this->temporary_expiry_date);
    }

    /**
     * Get days until expiry.
     */
    public function getDaysUntilExpiryAttribute(): ?int
    {
        if (!$this->has_yatayat_registration || !$this->temporary_expiry_date) {
            return null;
        }
        
        $days = now()->diffInDays($this->temporary_expiry_date, false);
        return $days > 0 ? $days : 0;
    }

    /**
     * Check if expiring soon (within 30 days).
     */
    public function isExpiringSoon(): bool
    {
        $days = $this->getDaysUntilExpiryAttribute();
        return $days !== null && $days <= 30 && $days > 0;
    }

    /**
     * Get registration status.
     */
    public function getRegistrationStatusAttribute(): string
    {
        if (!$this->has_yatayat_registration) {
            return 'No Registration';
        }
        
        if ($this->isRegistrationActive()) {
            if ($this->isExpiringSoon()) {
                return 'Expiring Soon';
            }
            return 'Active';
        }
        
        return 'Expired';
    }

    /**
     * Get registration status color.
     */
    public function getRegistrationStatusColorAttribute(): string
    {
        if (!$this->has_yatayat_registration) {
            return 'secondary';
        }
        
        if (!$this->isRegistrationActive()) {
            return 'danger';
        }
        
        if ($this->isExpiringSoon()) {
            return 'warning';
        }
        
        return 'success';
    }

    // ========== Document URL Accessors ==========

    /**
     * Get bluebook copy URL.
     */
    public function getBluebookCopyUrlAttribute()
    {
        return $this->bluebook_copy ? asset('storage/' . $this->bluebook_copy) : null;
    }

    /**
     * Get tax receipt URL.
     */
    public function getTaxReceiptUrlAttribute()
    {
        return $this->tax_receipt ? asset('storage/' . $this->tax_receipt) : null;
    }

    /**
     * Get registration certificate URL.
     */
    public function getRegistrationCertificateUrlAttribute()
    {
        return $this->registration_certificate ? asset('storage/' . $this->registration_certificate) : null;
    }

    /**
     * Get route permit copy URL.
     */
    public function getRoutePermitCopyUrlAttribute()
    {
        return $this->route_permit_copy ? asset('storage/' . $this->route_permit_copy) : null;
    }

    /**
     * Get number plate photo URL.
     */
    public function getNumberPlatePhotoUrlAttribute()
    {
        return $this->number_plate_photo ? asset('storage/' . $this->number_plate_photo) : null;
    }

    // ========== Scopes ==========

    /**
     * Scope a query to only include records with Yatayat registration.
     */
    public function scopeHasYatayatRegistration($query)
    {
        return $query->where('has_yatayat_registration', true);
    }

    /**
     * Scope a query to only include active registrations.
     */
    public function scopeActiveRegistrations($query)
    {
        return $query->where('has_yatayat_registration', true)
            ->where(function ($q) {
                $q->whereNull('temporary_expiry_date')
                  ->orWhere('temporary_expiry_date', '>=', now());
            });
    }

    /**
     * Scope a query to only include expired registrations.
     */
    public function scopeExpiredRegistrations($query)
    {
        return $query->where('has_yatayat_registration', true)
            ->where('temporary_expiry_date', '<', now());
    }

    /**
     * Scope a query to only include registrations expiring soon (within 30 days).
     */
    public function scopeExpiringSoon($query)
    {
        return $query->where('has_yatayat_registration', true)
            ->where('temporary_expiry_date', '>=', now())
            ->where('temporary_expiry_date', '<=', now()->addDays(30));
    }

    /**
     * Scope a query to only include tax payment status.
     */
    public function scopeTaxPaymentStatus($query, $status)
    {
        return $query->where('tax_payment_status', $status);
    }

    // ========== Helper Methods ==========

    /**
     * Check if registration is complete (has required fields).
     */
    public function isRegistrationComplete(): bool
    {
        if (!$this->has_yatayat_registration) {
            return false;
        }
        
        return !empty($this->registration_date) && 
               !empty($this->registration_office) && 
               !empty($this->bluebook_number);
    }

    /**
     * Get the registration type.
     */
    public function getRegistrationTypeAttribute(): string
    {
        if ($this->private_number) {
            return 'Private';
        }
        
        if ($this->public_number) {
            return 'Public';
        }
        
        if ($this->temporary_number) {
            return 'Temporary';
        }
        
        return 'Not Specified';
    }
}