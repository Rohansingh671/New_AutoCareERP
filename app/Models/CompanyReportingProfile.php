<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CompanyReportingProfile extends Model
{
    use HasFactory;

    public const FRAMEWORK_FULL_NFRS = 'full_nfrs';
    public const FRAMEWORK_NFRS_FOR_SMES = 'nfrs_for_smes';
    public const FRAMEWORK_NAS_FOR_MES = 'nas_for_mes';

    public const FRAMEWORKS = [
        self::FRAMEWORK_FULL_NFRS,
        self::FRAMEWORK_NFRS_FOR_SMES,
        self::FRAMEWORK_NAS_FOR_MES,
    ];

    protected $fillable = [
        'company_id',
        'framework',
        'presentation_currency',
        'basis_of_preparation',
        'account_mappings',
    ];

    protected $casts = [
        'account_mappings' => 'array',
    ];

    public function company()
    {
        return $this->belongsTo(Company::class);
    }
}