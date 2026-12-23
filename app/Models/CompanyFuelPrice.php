<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * CompanyFuelPrice
 *
 * سعر اللتر الخاص بكل شركة لكل نوع وقود.
 * لو مفيش صف → يُستخدم السعر العالمي من fuel_types.price_per_liter.
 */
class CompanyFuelPrice extends Model
{
    protected $table = 'company_fuel_prices';

    protected $fillable = [
        'company_id',
        'fuel_type_id',
        'price_per_liter',
    ];

    protected $casts = [
        'price_per_liter' => 'decimal:2',
    ];

    public function company()
    {
        return $this->belongsTo(Company::class, 'company_id');
    }

    public function fuelType()
    {
        return $this->belongsTo(FuelType::class, 'fuel_type_id');
    }
}
