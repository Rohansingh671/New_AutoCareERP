<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Traits\LogsActivity;

class Product extends Model
{
    use HasFactory, LogsActivity;

    protected $fillable = [
        'company_id',
        'category_id',
        'name',
        'sku',
        'barcode',
        'hs_code',
        'purchase_price',
        'selling_price',
        'tax_rate',
        'vat_type',
        'stock_quantity',
        'min_stock_level',
        'unit',
        'image',
        'is_active',
        'description',
        'has_warranty',
        'warranty_duration',
        'battery_warranty_duration',
        'motor_warranty_duration',
        'controller_warranty_duration',
        'converter_warranty_duration',
        'warranty_type',
        'warranty_terms',

        // Vehicle specific fields
        'vehicle_id',
        'brand_name',
        'color',
        'chassis_number',
        'key_number',
        'manufacturing_year',
        'vehicle_capacity',
        'battery_capacity',
        'vehicle_status',

        // Vehicle documents
        'bill_book',
        'customs_paper',
        'tax_invoice',
        'warranty_card',
        'insurance_copy',
        'yatayat_documents',
        'service_history',
    ];

    protected $casts = [
        'purchase_price' => 'decimal:2',
        'selling_price' => 'decimal:2',
        'tax_rate' => 'decimal:2',
        'stock_quantity' => 'integer',
        'min_stock_level' => 'integer',
        'is_active' => 'boolean',
        'has_warranty' => 'boolean',
        'warranty_duration' => 'integer',
        'battery_warranty_duration' => 'integer',
        'motor_warranty_duration' => 'integer',
        'controller_warranty_duration' => 'integer',
        'converter_warranty_duration' => 'integer',
        'manufacturing_year' => 'integer',
        'service_history' => 'array', // Cast JSON to array automatically
    ];

    protected $appends = [
        'stock_status',
        'formatted_purchase_price',
        'formatted_selling_price',
        'formatted_tax_rate',
    ];

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function category()
    {
        return $this->belongsTo(ProductCategory::class, 'category_id');
    }

    public function billItems()
    {
        return $this->hasMany(BillItem::class);
    }

    public function quotationItems()
    {
        return $this->hasMany(QuotationItem::class);
    }

    public function purchaseItems()
    {
        return $this->hasMany(PurchaseItem::class);
    }

    public function getTruncatedFilename($filepath)
    {
        $filename = basename($filepath);
        $nameWithoutExt = pathinfo($filename, PATHINFO_FILENAME);
        $extension = pathinfo($filename, PATHINFO_EXTENSION);
        $truncatedName = strlen($nameWithoutExt) > 5 ? substr($nameWithoutExt, 0, 5) . '...' : $nameWithoutExt;
        return $truncatedName . '.' . $extension;
    }

    // Accessors (Added for stock status and formatted attributes by Rohan Patel on 2026-05-30)
    public function getStockStatusAttribute()
    {
        if ($this->stock_quantity <= 0) {
            return 'Out of Stock';
        }
        if ($this->stock_quantity <= $this->min_stock_level) {
            return 'Low Stock';
        }
        return 'In Stock';
    }

    public function getStockStatusColorAttribute()
    {
        if ($this->stock_quantity <= 0) {
            return 'danger';
        }
        if ($this->stock_quantity <= $this->min_stock_level) {
            return 'warning';
        }
        return 'success';
    }

    public function getFormattedPurchasePriceAttribute()
    {
        return 'Rs ' . number_format($this->purchase_price, 2);
    }

    public function getFormattedSellingPriceAttribute()
    {
        return 'Rs ' . number_format($this->selling_price, 2);
    }

    public function getFormattedTaxRateAttribute()
    {
        return $this->tax_rate . '%';
    }

    public function getImageUrlAttribute()
    {
        if ($this->image) {
            return asset('storage/' . $this->image);
        }
        return asset('images/default-product.png');
    }

    // Document URL accessors
    public function getBillBookUrlAttribute()
    {
        return $this->bill_book ? asset('storage/' . $this->bill_book) : null;
    }

    public function getCustomsPaperUrlAttribute()
    {
        return $this->customs_paper ? asset('storage/' . $this->customs_paper) : null;
    }

    public function getTaxInvoiceUrlAttribute()
    {
        return $this->tax_invoice ? asset('storage/' . $this->tax_invoice) : null;
    }

    public function getWarrantyCardUrlAttribute()
    {
        return $this->warranty_card ? asset('storage/' . $this->warranty_card) : null;
    }

    public function getInsuranceCopyUrlAttribute()
    {
        return $this->insurance_copy ? asset('storage/' . $this->insurance_copy) : null;
    }

    public function getYatayatDocumentsUrlAttribute()
    {
        return $this->yatayat_documents ? asset('storage/' . $this->yatayat_documents) : null;
    }

    public function getServiceHistoryUrlsAttribute()
    {
        if ($this->service_history && is_array($this->service_history)) {
            return collect($this->service_history)->map(function ($path) {
                return asset('storage/' . $path);
            });
        }
        return collect();
    }

    public function hasValidWarranty()
    {
        if (!$this->has_warranty) {
            return false;
        }

        // Check if any component has warranty
        return $this->battery_warranty_duration ||
            $this->motor_warranty_duration ||
            $this->controller_warranty_duration ||
            $this->converter_warranty_duration;
    }

    public function getWarrantySummary()
    {
        $components = [];

        if ($this->battery_warranty_duration) {
            $components[] = "Battery: {$this->battery_warranty_duration} months";
        }
        if ($this->motor_warranty_duration) {
            $components[] = "Motor: {$this->motor_warranty_duration} months";
        }
        if ($this->controller_warranty_duration) {
            $components[] = "Controller: {$this->controller_warranty_duration} months";
        }
        if ($this->converter_warranty_duration) {
            $components[] = "Converter: {$this->converter_warranty_duration} months";
        }

        return implode(' | ', $components);
    }

    public function getWarrantyRemainingDays()
    {
        if (!$this->has_warranty || !$this->warranty_duration) {
            return 0;
        }

        $warrantyEndDate = $this->created_at->addMonths($this->warranty_duration);
        $remainingDays = now()->diffInDays($warrantyEndDate, false);

        return $remainingDays > 0 ? $remainingDays : 0;
    }

    public function isLowStock()
    {
        return $this->stock_quantity > 0 && $this->stock_quantity <= $this->min_stock_level;
    }

    public function isOutOfStock()
    {
        return $this->stock_quantity <= 0;
    }

    public function updateStock($quantity, $operation = 'subtract')
    {
        if ($operation === 'add') {
            $this->increment('stock_quantity', $quantity);
        } else {
            $this->decrement('stock_quantity', $quantity);
        }
    }

    // Scope queries
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeInStock($query)
    {
        return $query->where('stock_quantity', '>', 0);
    }

    public function scopeLowStock($query)
    {
        return $query->whereRaw('stock_quantity > 0 AND stock_quantity <= min_stock_level');
    }

    public function scopeOutOfStock($query)
    {
        return $query->where('stock_quantity', '<=', 0);
    }


    public function scopeByVehicleStatus($query, $status)
    {
        return $query->where('vehicle_status', $status);
    }

    /**
     * Get the Yatayat Insurance details for this product.
     */
    public function yatayatInsurance()
    {
        return $this->hasOne(ProductItemsYatayatInsurance::class, 'product_id');
    }
}
