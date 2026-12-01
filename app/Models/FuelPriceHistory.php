<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FuelPriceHistory extends Model
{
    protected $table = 'fuel_price_history';
    public $timestamps = false;

    protected $fillable = [
        'fuel_type_id',
        'price_per_liter',
        'effective_from',
        'changed_by_user_id',
    ];

    protected $casts = [
        'price_per_liter' => 'decimal:2',
        'effective_from' => 'datetime',
    ];

    public function fuelType()
    {
        return $this->belongsTo(FuelType::class, 'fuel_type_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'changed_by_user_id');
    }
}
