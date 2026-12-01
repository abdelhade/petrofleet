<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FuelType extends Model
{
    protected $table = 'fuel_types';
    public $timestamps = false;

    protected $fillable = [
        'code',
        'name',
        'price_per_liter',
    ];

    protected $casts = [
        'price_per_liter' => 'decimal:2',
    ];

    public function priceHistories()
    {
        return $this->hasMany(FuelPriceHistory::class, 'fuel_type_id');
    }

    public function vehicles()
    {
        return $this->hasMany(Vehicle::class, 'fuel_type_id');
    }
}
