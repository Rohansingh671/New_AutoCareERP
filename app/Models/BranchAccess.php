<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BranchAccess extends Model
{
    use HasFactory;

    protected $fillable = [
        'company_id',
        'name',
        'url',
        'username',
        'password_encrypted',
        'remarks',
    ];

    protected $hidden = [
        'password_encrypted',
    ];

    public function company()
    {
        return $this->belongsTo(Company::class);
    }
}
