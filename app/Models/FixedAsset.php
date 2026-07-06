<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FixedAsset extends Model
{
    use HasFactory;

    protected $fillable = [
        'company_id',
        'account_id',
        'asset_code',
        'name',
        'description',
        'category',
        'depreciation_rate',
        'purchase_date',
        'purchase_cost',
        'salvage_value',
        'accumulated_depreciation',
        'current_value',
        'disposal_date',
        'disposal_amount',
        'disposal_type',
        'status',
        'location',
        'notes',
    ];

    protected $casts = [
        'depreciation_rate' => 'decimal:2',
        'purchase_date' => 'date',
        'purchase_cost' => 'decimal:2',
        'salvage_value' => 'decimal:2',
        'accumulated_depreciation' => 'decimal:2',
        'current_value' => 'decimal:2',
        'disposal_date' => 'date',
        'disposal_amount' => 'decimal:2',
    ];

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function account()
    {
        return $this->belongsTo(Account::class);
    }

    public function depreciationEntries()
    {
        return $this->hasMany(DepreciationEntry::class);
    }

    /**
     * Get category label.
     */
    public function getCategoryLabel(): string
    {
        return match ($this->category) {
            'group_a' => 'Group A - Buildings (5%)',
            'group_b' => 'Group B - Furniture/Equipment (25%)',
            'group_c' => 'Group C - Vehicles (20%)',
            'group_d' => 'Group D - Intangible Assets (15%)',
            'group_e' => 'Group E - Others',
            default => $this->category,
        };
    }

    /**
     * Get IRD depreciation rate based on category.
     */
    public static function getIrdRate(string $category): float
    {
        return match ($category) {
            'group_a' => 5.00,
            'group_b' => 25.00,
            'group_c' => 20.00,
            'group_d' => 15.00,
            'group_e' => 15.00,
            default => 0.00,
        };
    }

    /**
     * Calculate depreciation for this asset using diminishing balance method.
     */
    public function calculateDepreciation(): float
    {
        if ($this->status === 'disposed') {
            return 0;
        }

        $bookValue = $this->current_value;
        $depreciation = round($bookValue * ($this->depreciation_rate / 100), 2);

        // Ensure we don't depreciate below salvage value
        if (($bookValue - $depreciation) < $this->salvage_value) {
            $depreciation = $bookValue - $this->salvage_value;
        }

        return max(0, $depreciation);
    }

    /**
     * Generate next asset code.
     */
    public static function generateAssetCode(int $companyId): string
    {
        $last = self::where('company_id', $companyId)
            ->orderByRaw('CAST(SUBSTRING(asset_code, 4) AS UNSIGNED) DESC')
            ->first();

        $next = $last ? ((int) substr($last->asset_code, 3) + 1) : 1;
        return 'FA-' . str_pad($next, 4, '0', STR_PAD_LEFT);
    }
}
