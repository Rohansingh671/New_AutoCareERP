<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Traits\LogsActivity;

class InsuranceClaim extends Model
{
    use HasFactory, LogsActivity;

    protected $table = 'insurance_claims';

    protected $fillable = [
        'company_id',
        'bill_id',
        'bill_item_id',
        'product_id',
        'claim_number',
        'claim_date',
        'accident_date',
        'customer_name',
        'customer_phone',
        'customer_email',
        // 'customer_address', // Remove this line if your table doesn't have this column
        'product_name',
        'workshop_name',
        'estimated_amount',
        'approved_amount',
        'status',
        'description',
        'notes',
        
        // Documents
        'insurance_policy',
        'claim_form',
        'fir_copy',
        'accident_photos',
        'survey_report',
        'repair_bill',
    ];

    protected $casts = [
        'claim_date' => 'date',
        'accident_date' => 'date',
        'estimated_amount' => 'decimal:2',
        'approved_amount' => 'decimal:2',
        'accident_photos' => 'array',
    ];

    protected $appends = [
        'formatted_estimated_amount',
        'formatted_approved_amount',
        'status_label',
        'status_color',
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
        return $this->belongsTo(BillItem::class, 'bill_item_id');
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Get the insurance details from the bill item.
     */
    public function getInsuranceDetailsAttribute()
    {
        if ($this->billItem) {
            return [
                'company_name' => $this->billItem->insurance_company_name,
                'policy_number' => $this->billItem->policy_number,
                'insurance_type' => $this->billItem->insurance_type,
                'start_date' => $this->billItem->insurance_start_date,
                'expiry_date' => $this->billItem->insurance_expiry_date,
            ];
        }
        return null;
    }

    // Accessors
    public function getFormattedEstimatedAmountAttribute()
    {
        return 'Rs ' . number_format($this->estimated_amount, 2);
    }
    
    public function getFormattedApprovedAmountAttribute()
    {
        return $this->approved_amount ? 'Rs ' . number_format($this->approved_amount, 2) : 'Pending';
    }
    
    public function getStatusLabelAttribute()
    {
        $labels = [
            'pending' => 'Pending',
            'approved' => 'Approved',
            'rejected' => 'Rejected',
        ];
        return $labels[$this->status] ?? ucfirst($this->status);
    }
    
    public function getStatusColorAttribute()
    {
        $colors = [
            'pending' => 'yellow',
            'approved' => 'green',
            'rejected' => 'red',
        ];
        return $colors[$this->status] ?? 'gray';
    }

    // Document URL accessors
    public function getInsurancePolicyUrlAttribute()
    {
        return $this->insurance_policy ? asset('storage/' . $this->insurance_policy) : null;
    }
    
    public function getClaimFormUrlAttribute()
    {
        return $this->claim_form ? asset('storage/' . $this->claim_form) : null;
    }
    
    public function getFirCopyUrlAttribute()
    {
        return $this->fir_copy ? asset('storage/' . $this->fir_copy) : null;
    }
    
    public function getSurveyReportUrlAttribute()
    {
        return $this->survey_report ? asset('storage/' . $this->survey_report) : null;
    }
    
    public function getRepairBillUrlAttribute()
    {
        return $this->repair_bill ? asset('storage/' . $this->repair_bill) : null;
    }
    
    public function getAccidentPhotoUrlsAttribute()
    {
        if ($this->accident_photos && is_array($this->accident_photos)) {
            return collect($this->accident_photos)->map(function($path) {
                return asset('storage/' . $path);
            });
        }
        return collect();
    }

    // Generate claim number
    public static function generateClaimNumber(int $companyId): string
    {
        $lastClaim = self::where('company_id', $companyId)->orderBy('id', 'desc')->first();
        $nextNum = $lastClaim ? intval(substr($lastClaim->claim_number ?? 'IC-0000', 3)) + 1 : 1;
        return 'IC-' . str_pad($nextNum, 4, '0', STR_PAD_LEFT);
    }

    // Scopes
    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }
    
    public function scopeApproved($query)
    {
        return $query->where('status', 'approved');
    }
    
    public function scopeRejected($query)
    {
        return $query->where('status', 'rejected');
    }
}