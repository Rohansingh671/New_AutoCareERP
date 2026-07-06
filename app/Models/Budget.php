<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Traits\LogsActivity;

class Budget extends Model
{
    use HasFactory, LogsActivity;

    protected $fillable = [
        'company_id',
        'fiscal_year',
        'account_id',
        'month',
        'amount',
        'notes',
    ];

    protected $casts = [
        'month' => 'integer',
        'amount' => 'decimal:2',
    ];

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function account()
    {
        return $this->belongsTo(Account::class);
    }

    public function getMonthNameAttribute()
    {
        return date('F', mktime(0, 0, 0, $this->month, 1));
    }
}
