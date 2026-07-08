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
        'warranty_duration',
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
        'insurance_status_label', // Add this for better display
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

    public function insuranceClaims()
    {
        return $this->hasMany(InsuranceClaim::class, 'bill_item_id');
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
        return Carbon::now()->lte($this->insurance_expiry_date);
    }

    /**
     * Get days remaining for insurance.
     */
    public function getInsuranceDaysRemainingAttribute(): ?int
    {
        if (!$this->has_insurance || !$this->insurance_expiry_date) {
            return null;
        }
        $days = Carbon::now()->diffInDays($this->insurance_expiry_date, false);
        return $days > 0 ? (int) $days : 0;
    }

    /**
     * Alias for getInsuranceDaysRemainingAttribute (for consistency)
     */
    public function getInsuranceDaysRemaining(): ?int
    {
        return $this->insurance_days_remaining;
    }

    /**
     * Check if insurance is expiring soon (within threshold days).
     */
    public function getInsuranceIsExpiringSoonAttribute(): bool
    {
        $days = $this->insurance_days_remaining;
        // Get threshold from company settings or use default 30
        $threshold = 30;
        if ($this->bill && $this->bill->company) {
            $threshold = $this->bill->company->settings['insurance_expiry_threshold_days'] ?? 30;
        }
        return $days !== null && $days <= $threshold && $days > 0;
    }

    /**
     * Check if insurance is expiring soon (static method for controller use)
     */
    public function isInsuranceExpiringSoon($threshold = 30): bool
    {
        if (!$this->isInsuranceActive()) {
            return false;
        }
        return $this->getInsuranceDaysRemaining() <= $threshold;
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
     * Get insurance status label (alias for status)
     */
    public function getInsuranceStatusLabelAttribute(): string
    {
        return $this->insurance_status;
    }

    /**
     * Get insurance status color.
     */
    public function getInsuranceStatusColorAttribute(): string
    {
        if (!$this->has_insurance) {
            return 'gray';
        }

        if (!$this->isInsuranceActive()) {
            return 'red';
        }

        if ($this->insurance_is_expiring_soon) {
            return 'orange';
        }

        return 'green';
    }

    /**
     * Get insurance status with badge HTML
     */
    public function getInsuranceStatusBadgeAttribute(): string
    {
        $status = $this->insurance_status;
        $color = $this->insurance_status_color;
        
        $colorMap = [
            'gray' => 'bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300',
            'green' => 'bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400',
            'orange' => 'bg-orange-100 dark:bg-orange-900/30 text-orange-700 dark:text-orange-400',
            'red' => 'bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-400',
        ];

        $class = $colorMap[$color] ?? $colorMap['gray'];
        
        return sprintf(
            '<span class="px-2 py-1 rounded-full text-xs font-medium %s">%s</span>',
            $class,
            $status
        );
    }

    /**
     * Get insurance details array (useful for API responses)
     */
    public function getInsuranceDetailsAttribute(): array
    {
        return [
            'has_insurance' => (bool) $this->has_insurance,
            'company_name' => $this->insurance_company_name,
            'policy_number' => $this->policy_number,
            'type' => $this->insurance_type,
            'amount' => $this->insurance_amount,
            'premium' => $this->premium_amount,
            'start_date' => $this->insurance_start_date?->toDateString(),
            'expiry_date' => $this->insurance_expiry_date?->toDateString(),
            'renewal_status' => $this->insurance_renewal_status,
            'terms' => $this->insurance_terms,
            'status' => $this->insurance_status,
            'status_color' => $this->insurance_status_color,
            'days_remaining' => $this->insurance_days_remaining,
            'is_expiring_soon' => $this->insurance_is_expiring_soon,
            'is_active' => $this->isInsuranceActive(),
        ];
    }

    /**
     * Get the insurance type label
     */
    public function getInsuranceTypeLabelAttribute(): string
    {
        $types = [
            'comprehensive' => 'Comprehensive',
            'third_party' => 'Third Party',
            'collision' => 'Collision',
            'liability' => 'Liability',
        ];
        return $types[$this->insurance_type] ?? ucfirst($this->insurance_type ?? 'N/A');
    }

    /**
     * Get the insurance renewal status label
     */
    public function getInsuranceRenewalStatusLabelAttribute(): string
    {
        $statuses = [
            'not_due' => 'Not Due',
            'due' => 'Due for Renewal',
            'renewed' => 'Renewed',
        ];
        return $statuses[$this->insurance_renewal_status] ?? ucfirst($this->insurance_renewal_status ?? 'N/A');
    }
    /**
     * Check if warranty is still active (legacy - for backward compatibility)
     */
    public function isWarrantyActive(): bool
    {
        return $this->has_warranty && $this->warranty_end_date && Carbon::now()->lte($this->warranty_end_date);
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
     * Get all warranty info (combined)
     */
    public function getWarrantyInfoAttribute(): array
    {
        return [
            'has_warranty' => (bool) $this->has_warranty,
            'is_active' => $this->isWarrantyActive(),
            'duration' => $this->warranty_duration,
            'type' => $this->warranty_type,
            'start_date' => $this->warranty_start_date?->toDateString(),
            'end_date' => $this->warranty_end_date?->toDateString(),
            'terms' => $this->warranty_terms,
            'serial_number' => $this->serial_number,
            'components' => $this->component_warranties,
        ];
    }

    /**
     * Check if item has any warranty (component or legacy)
     */
    public function hasAnyWarranty(): bool
    {
        return $this->has_warranty || 
               $this->has_battery_warranty || 
               $this->has_motor_warranty || 
               $this->has_controller_warranty || 
               $this->has_converter_warranty;
    }

    /**
     * Get active warranty components
     */
    public function getActiveWarrantyComponentsAttribute(): array
    {
        $active = [];
        $components = ['battery', 'motor', 'controller', 'converter'];
        
        foreach ($components as $component) {
            $status = $this->getComponentWarrantyStatus($component);
            if ($status && $status['status'] !== 'expired') {
                $active[] = $component;
            }
        }
        
        return $active;
    }
}