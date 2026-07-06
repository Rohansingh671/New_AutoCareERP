<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Traits\LogsActivity;
use Carbon\Carbon;

class BillItem extends Model
{
    use HasFactory, LogsActivity;

    protected $fillable = [
        'bill_id',
        'product_id',
        'product_name',
        'description',
        'quantity',
        'unit_price',
        'tax_rate',
        'total',
        
        // Warranty fields
        'has_warranty',
        'warranty_duration',  // Keep for backward compatibility
        'warranty_type',
        'warranty_start_date',
        'warranty_end_date',
        'warranty_terms',
        'serial_number',
        
        'has_battery_warranty',
        'has_motor_warranty',
        'has_controller_warranty',
        'has_converter_warranty',
        
        // Component warranty durations
        'battery_warranty_duration',
        'motor_warranty_duration',
        'controller_warranty_duration',
        'converter_warranty_duration',
        
        // Component warranty end dates
        'battery_warranty_end_date',
        'motor_warranty_end_date',
        'controller_warranty_end_date',
        'converter_warranty_end_date',
        
        // Component serial numbers
        'battery_serial_numbers',
        'motor_number',
        'controller_number',
        'converter_number',
        
        // Insurance fields
        'has_insurance',
        'insurance_company_name',
        'policy_number',
        'insurance_type',
        'insurance_amount',
        'premium_amount',
        'insurance_start_date',
        'insurance_expiry_date',
        'insurance_renewal_status',
        'insurance_terms',
    ];

    protected $casts = [
        'quantity' => 'decimal:2',
        'unit_price' => 'decimal:2',
        'tax_rate' => 'decimal:2',
        'total' => 'decimal:2',
        
        'has_warranty' => 'boolean',
        'has_battery_warranty' => 'boolean',
        'has_motor_warranty' => 'boolean',
        'has_controller_warranty' => 'boolean',
        'has_converter_warranty' => 'boolean',
        'has_insurance' => 'boolean',
        
        'warranty_duration' => 'integer',
        'battery_warranty_duration' => 'integer',
        'motor_warranty_duration' => 'integer',
        'controller_warranty_duration' => 'integer',
        'converter_warranty_duration' => 'integer',
        
        'warranty_start_date' => 'date',
        'warranty_end_date' => 'date',
        'battery_warranty_end_date' => 'date',
        'motor_warranty_end_date' => 'date',
        'controller_warranty_end_date' => 'date',
        'converter_warranty_end_date' => 'date',
        
        'insurance_start_date' => 'date',
        'insurance_expiry_date' => 'date',
        'insurance_amount' => 'decimal:2',
        'premium_amount' => 'decimal:2',
    ];

    protected $appends = [
        'insurance_status',
        'insurance_status_color',
        'insurance_days_remaining',
        'insurance_is_expiring_soon',
    ];

    public function bill()
    {
        return $this->belongsTo(Bill::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function warrantyClaims()
    {
        return $this->hasMany(WarrantyClaim::class);
    }

    /**
     * Get battery serial numbers as array
     */
    public function getBatterySerialNumbersArrayAttribute(): array
    {
        if (!$this->battery_serial_numbers) {
            return [];
        }

        // Split by new line and filter out empty lines
        $numbers = explode("\n", $this->battery_serial_numbers);
        return array_filter(array_map('trim', $numbers));
    }

    /**
     * Check if warranty is still active (legacy - for backward compatibility)
     */
    public function isWarrantyActive(): bool
    {
        return $this->has_warranty && $this->warranty_end_date && now()->lte($this->warranty_end_date);
    }

    /**
     * Get component warranty status
     */
    public function getComponentWarrantyStatus(string $component): ?array
    {
        $durationField = $component . '_warranty_duration';
        $endDateField = $component . '_warranty_end_date';

        if (!$this->$durationField || !$this->$endDateField) {
            return null;
        }

        $now = Carbon::now();
        $endDate = Carbon::parse($this->$endDateField);

        // Get serial number based on component
        $serialNumber = null;
        switch ($component) {
            case 'battery':
                $serialNumber = $this->battery_serial_numbers;
                break;
            case 'motor':
                $serialNumber = $this->motor_number;
                break;
            case 'controller':
                $serialNumber = $this->controller_number;
                break;
            case 'converter':
                $serialNumber = $this->converter_number;
                break;
        }

        if ($endDate->isPast()) {
            return [
                'status' => 'expired',
                'label' => 'Expired',
                'color' => 'red',
                'days_remaining' => 0,
                'end_date' => $endDate,
                'duration' => $this->$durationField,
                'serial_number' => $serialNumber,
            ];
        }

        $daysRemaining = (int) round($now->diffInDays($endDate, false));

        if ($daysRemaining <= 30) {
            return [
                'status' => 'expiring_soon',
                'label' => 'Expiring Soon',
                'color' => 'orange',
                'days_remaining' => $daysRemaining,
                'end_date' => $endDate,
                'duration' => $this->$durationField,
                'serial_number' => $serialNumber,
            ];
        }

        return [
            'status' => 'active',
            'label' => 'Active',
            'color' => 'green',
            'days_remaining' => $daysRemaining,
            'end_date' => $endDate,
            'duration' => $this->$durationField,
            'serial_number' => $serialNumber,
        ];
    }

    /**
     * Get all component warranties
     */
    public function getComponentWarrantiesAttribute(): array
    {
        $components = ['battery', 'motor', 'controller', 'converter'];
        $warranties = [];

        foreach ($components as $component) {
            $status = $this->getComponentWarrantyStatus($component);
            if ($status) {
                $warranties[$component] = $status;
            }
        }

        return $warranties;
    }

    /**
     * Check if any component warranty is active
     */
    public function hasActiveComponentWarranty(): bool
    {
        foreach (['battery', 'motor', 'controller', 'converter'] as $component) {
            $status = $this->getComponentWarrantyStatus($component);
            if ($status && $status['status'] !== 'expired') {
                return true;
            }
        }
        return false;
    }

    /**
     * Get summary of component warranties
     */
    public function getWarrantySummaryAttribute(): string
    {
        $components = [];

        if ($this->battery_warranty_duration) {
            $batteryCount = count($this->battery_serial_numbers_array);
            $components[] = "Battery: {$this->battery_warranty_duration}m" . ($batteryCount > 0 ? " ({$batteryCount} batteries)" : "");
        }
        if ($this->motor_warranty_duration) {
            $components[] = "Motor: {$this->motor_warranty_duration}m";
        }
        if ($this->controller_warranty_duration) {
            $components[] = "Controller: {$this->controller_warranty_duration}m";
        }
        if ($this->converter_warranty_duration) {
            $components[] = "Converter: {$this->converter_warranty_duration}m";
        }

        return implode(' | ', $components);
    }

    /**
     * Check if insurance is still active.
     */
    public function isInsuranceActive(): bool
    {
        if (!$this->has_insurance) {
            return false;
        }
        if (!$this->insurance_expiry_date) {
            return true;
        }
        return now()->lte($this->insurance_expiry_date);
    }

    /**
     * Get days remaining for insurance.
     */
    public function getInsuranceDaysRemainingAttribute(): ?int
    {
        if (!$this->has_insurance || !$this->insurance_expiry_date) {
            return null;
        }
        $days = now()->diffInDays($this->insurance_expiry_date, false);
        return $days > 0 ? $days : 0;
    }

    /**
     * Check if insurance is expiring soon (within 30 days).
     */
    public function getInsuranceIsExpiringSoonAttribute(): bool
    {
        $days = $this->insurance_days_remaining;
        $threshold = $this->bill?->company?->settings['insurance_expiry_threshold_days'] ?? 30;
        return $days !== null && $days <= $threshold && $days > 0;
    }

    /**
     * Get insurance status text.
     */
    public function getInsuranceStatusAttribute(): string
    {
        if (!$this->has_insurance) {
            return 'No Insurance';
        }

        if (!$this->isInsuranceActive()) {
            return 'Expired';
        }

        if ($this->insurance_is_expiring_soon) {
            return 'Expiring Soon';
        }

        return 'Active';
    }

    /**
     * Get insurance status color.
     */
    public function getInsuranceStatusColorAttribute(): string
    {
        if (!$this->has_insurance) {
            return 'secondary';
        }

        if (!$this->isInsuranceActive()) {
            return 'danger';
        }

        if ($this->insurance_is_expiring_soon) {
            return 'warning';
        }

        return 'success';
    }

    public function insuranceClaims()
    {
        return $this->hasMany(InsuranceClaim::class, 'bill_item_id');
    }
}
