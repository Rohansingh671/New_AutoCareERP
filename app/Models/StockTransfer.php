<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Traits\LogsActivity;

class StockTransfer extends Model
{
    use HasFactory, LogsActivity;

    protected $fillable = [
        'company_id',
        'transfer_number',
        'from_location_id',
        'to_location_id',
        'transfer_date',
        'status',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'transfer_date' => 'date',
    ];

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function fromLocation()
    {
        return $this->belongsTo(Location::class, 'from_location_id');
    }

    public function toLocation()
    {
        return $this->belongsTo(Location::class, 'to_location_id');
    }

    public function items()
    {
        return $this->hasMany(StockTransferItem::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public static function generateNumber($companyId)
    {
        $count = static::where('company_id', $companyId)->count();

        return 'ST-' . str_pad($count + 1, 5, '0', STR_PAD_LEFT);
    }
}
