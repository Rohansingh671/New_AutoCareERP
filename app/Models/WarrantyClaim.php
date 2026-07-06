<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Traits\LogsActivity;
use Carbon\Carbon;

class WarrantyClaim extends Model
{
    use HasFactory, LogsActivity;

    protected $fillable = [
        'company_id',
        'bill_id',
        'bill_item_id',
        'product_id',
        'claim_number',
        'customer_name',
        'customer_phone',
        'serial_number',        // Overall product serial number
        'component_number',     // Specific component number (battery serial, motor number, etc.)
        'claimed_components',   // JSON array for single or multiple components
        'claim_date',
        'issue_description',
        'status',
        'resolution',
        'resolved_date',
        'notes',
        'images',
    ];

    protected $casts = [
        'claim_date' => 'date',
        'resolved_date' => 'date',
        'claimed_components' => 'array',  // Automatically cast JSON to array
        'images' => 'array',
    ];

    protected $appends = [
        'claimed_components_formatted',
        'warranty_status_badge',
    ];

    // Component labels and icons mapping
    protected const COMPONENTS_MAP = [
        'battery' => ['label' => 'Battery', 'icon' => 'fa-car-battery', 'color' => 'blue'],
        'motor' => ['label' => 'Motor', 'icon' => 'fa-microchip', 'color' => 'purple'],
        'controller' => ['label' => 'Controller', 'icon' => 'fa-gamepad', 'color' => 'indigo'],
        'converter' => ['label' => 'Converter', 'icon' => 'fa-exchange-alt', 'color' => 'cyan'],
    ];

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function bill()
    {
        return $this->belongsTo(Bill::class);
    }

    public function billItem()
    {
        return $this->belongsTo(BillItem::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Check if the warranty is still valid for the claimed components
     */
    public function isWarrantyValid(): bool
    {
        $billItem = $this->billItem;
        if (!$billItem || empty($this->claimed_components)) {
            return false;
        }

        // Check if any claimed component is still under warranty
        foreach ($this->claimed_components as $component) {
            $endDateField = $component . '_warranty_end_date';
            if ($billItem->$endDateField && Carbon::now()->lte(Carbon::parse($billItem->$endDateField))) {
                return true;
            }
        }

        return false;
    }

    /**
     * Get the warranty status for each claimed component
     */
    public function getClaimedComponentsStatusAttribute(): array
    {
        $billItem = $this->billItem;
        if (!$billItem || empty($this->claimed_components)) {
            return [];
        }

        $status = [];
        $now = Carbon::now();

        foreach ($this->claimed_components as $component) {
            $endDateField = $component . '_warranty_end_date';
            $durationField = $component . '_warranty_duration';

            $componentInfo = self::COMPONENTS_MAP[$component] ?? [
                'label' => ucfirst($component),
                'icon' => 'fa-microchip',
                'color' => 'gray'
            ];

            if ($billItem->$endDateField && $billItem->$durationField) {
                $endDate = Carbon::parse($billItem->$endDateField);

                if ($endDate->isPast()) {
                    $status[$component] = [
                        'status' => 'expired',
                        'label' => 'Expired',
                        'color' => 'red',
                        'days_remaining' => 0,
                        'end_date' => $endDate->format('Y-m-d'),
                        'duration' => $billItem->$durationField,
                        'component_number' => $this->getComponentNumberForComponent($component),
                        ...$componentInfo
                    ];
                } elseif ($endDate->diffInDays($now) <= 30) {
                    $status[$component] = [
                        'status' => 'expiring_soon',
                        'label' => 'Expiring Soon',
                        'color' => 'orange',
                        'days_remaining' => $now->diffInDays($endDate),
                        'end_date' => $endDate->format('Y-m-d'),
                        'duration' => $billItem->$durationField,
                        'component_number' => $this->getComponentNumberForComponent($component),
                        ...$componentInfo
                    ];
                } else {
                    $status[$component] = [
                        'status' => 'active',
                        'label' => 'Active',
                        'color' => 'green',
                        'days_remaining' => $now->diffInDays($endDate),
                        'end_date' => $endDate->format('Y-m-d'),
                        'duration' => $billItem->$durationField,
                        'component_number' => $this->getComponentNumberForComponent($component),
                        ...$componentInfo
                    ];
                }
            } else {
                $status[$component] = [
                    'status' => 'no_warranty',
                    'label' => 'No Warranty',
                    'color' => 'gray',
                    'days_remaining' => 0,
                    'end_date' => null,
                    'duration' => null,
                    'component_number' => $this->getComponentNumberForComponent($component),
                    ...$componentInfo
                ];
            }
        }

        return $status;
    }

    /**
     * Get the component number for a specific component
     */
    protected function getComponentNumberForComponent(string $component): ?string
    {
        // If this is a single component claim with a stored component_number
        if (count($this->claimed_components ?? []) === 1 && $this->component_number) {
            return $this->component_number;
        }

        // Otherwise, fetch from bill_item
        $billItem = $this->billItem;
        if (!$billItem) {
            return null;
        }

        switch ($component) {
            case 'battery':
                return $billItem->battery_serial_numbers;
            case 'motor':
                return $billItem->motor_number;
            case 'controller':
                return $billItem->controller_number;
            case 'converter':
                return $billItem->converter_number;
            default:
                return null;
        }
    }

    /**
     * Get formatted claimed components as string
     */
    public function getClaimedComponentsFormattedAttribute(): string
    {
        if (empty($this->claimed_components)) {
            return 'Full Product';
        }

        $labels = array_map(function ($comp) {
            $label = self::COMPONENTS_MAP[$comp]['label'] ?? ucfirst($comp);
            // Append component number if available
            if ($this->component_number && count($this->claimed_components) === 1) {
                $label .= " ({$this->component_number})";
            }
            return $label;
        }, $this->claimed_components);

        return implode(', ', $labels);
    }

    /**
     * Get warranty status badge for the claim
     */
    public function getWarrantyStatusBadgeAttribute(): array
    {
        if (!$this->isWarrantyValid()) {
            return [
                'label' => 'Warranty Expired',
                'color' => 'red',
                'icon' => 'fa-exclamation-circle'
            ];
        }

        // Check if any claimed component is expiring soon
        $statuses = $this->claimed_components_status;
        foreach ($statuses as $status) {
            if ($status['status'] === 'expiring_soon') {
                return [
                    'label' => 'Warranty Expiring Soon',
                    'color' => 'orange',
                    'icon' => 'fa-clock'
                ];
            }
        }

        return [
            'label' => 'Warranty Active',
            'color' => 'green',
            'icon' => 'fa-shield-alt'
        ];
    }

    /**
     * Get the list of component names as an array
     */
    public function getComponentListAttribute(): array
    {
        return $this->claimed_components ?? [];
    }

    /**
     * Check if a specific component was claimed
     */
    public function hasComponent(string $component): bool
    {
        return in_array($component, $this->getComponentListAttribute());
    }

    /**
     * Get the count of claimed components
     */
    public function getComponentsCountAttribute(): int
    {
        return count($this->claimed_components ?? []);
    }

    /**
     * Generate a unique claim number
     */
    public static function generateClaimNumber(int $companyId): string
    {
        $year = date('Y');
        $month = date('m');

        $lastClaim = self::where('company_id', $companyId)
            ->whereYear('created_at', $year)
            ->orderBy('id', 'desc')
            ->first();

        if ($lastClaim) {
            $lastNumber = intval(substr($lastClaim->claim_number ?? 'WC-0000', -4));
            $newNumber = str_pad($lastNumber + 1, 4, '0', STR_PAD_LEFT);
        } else {
            $newNumber = '0001';
        }

        return "WC-{$year}{$month}-{$newNumber}";
    }

    /**
     * Scope for claims by specific component
     */
    public function scopeForComponent($query, string $component)
    {
        return $query->whereJsonContains('claimed_components', $component);
    }

    // Add this method to WarrantyClaim model
    public static function isComponentClaimed($billItemId, $component, $serialNumber = null)
    {
        $query = self::where('bill_item_id', $billItemId)
            ->whereJsonContains('claimed_components', $component)
            ->whereIn('status', ['pending', 'in_progress', 'approved']);

        if ($serialNumber) {
            $query->where('component_number', $serialNumber);
        }

        return $query->exists();
    }

    // Get all claimed components for a bill item
    public static function getClaimedComponents($billItemId)
    {
        $claims = self::where('bill_item_id', $billItemId)
            ->whereIn('status', ['pending', 'in_progress', 'approved'])
            ->get();

        $claimed = [];
        foreach ($claims as $claim) {
            foreach ($claim->claimed_components as $component) {
                $key = $component;
                if ($component === 'battery' && $claim->component_number) {
                    $key = $component . '_' . $claim->component_number;
                }
                $claimed[$key] = [
                    'component' => $component,
                    'claim_id' => $claim->id,
                    'claim_number' => $claim->claim_number,
                    'status' => $claim->status,
                    'serial_number' => $claim->component_number
                ];
            }
        }

        return $claimed;
    }
}
