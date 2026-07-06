<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class SavedReport extends Model
{
    use HasFactory;

    protected $fillable = [
        'company_id', 'user_id', 'name', 'description', 'module', 'config', 'is_shared',
    ];

    protected $casts = [
        'config' => 'array',
        'is_shared' => 'boolean',
    ];

    public function company() { return $this->belongsTo(Company::class); }
    public function user() { return $this->belongsTo(User::class); }
}
