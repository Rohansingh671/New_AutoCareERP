<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Company extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'name',
        'address',
        'phone',
        'email',
        'panNumber',
        'vatNumber',
        'logo',
        'settings',
        'category_level_labels',
        'registration_number',
        'fiscal_year_start',
        'onboarding_complete',
    ];

    protected $casts = [
        'settings' => 'array',
        'category_level_labels' => 'array',
        'onboarding_complete' => 'boolean',
    ];

    /**
     * The owner of this company
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * All users belonging to this company (owner + sub-users)
     */
    public function users()
    {
        return $this->hasMany(User::class, 'company_id');
    }

     public function reportingProfile()
    {
        return $this->hasOne(CompanyReportingProfile::class);
    }

    public function financialReportNotes()
    {
        return $this->hasMany(FinancialReportNote::class);
    }

    /**
     * Get current Nepali fiscal year.
     */
    public function getCurrentFiscalYear(): string
    {
        return \App\Services\BikramSambat::getCurrentFiscalYear();
    }
}
