<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Vehicle extends Model
{
    protected $table = 'vehicles';

    protected $fillable = [
        'company_id',
        'plate_number',
        'model',
        'fuel_type_id',
        'max_liters_per_tx',
        'daily_limit_liters',
        'monthly_limit_liters',
        'status',
    ];

    protected $casts = [
        'max_liters_per_tx' => 'decimal:2',
        'daily_limit_liters' => 'decimal:2',
        'monthly_limit_liters' => 'decimal:2',
    ];

    public function company()
    {
        return $this->belongsTo(Company::class, 'company_id');
    }

    public function fuelType()
    {
        return $this->belongsTo(FuelType::class, 'fuel_type_id');
    }

    public function nfcTag()
    {
        return $this->hasOne(NfcTag::class, 'vehicle_id');
    }

    public function transactions()
    {
        return $this->hasMany(FuelTransaction::class, 'vehicle_id');
    }

    public function whitelistedDrivers()
    {
        return $this->belongsToMany(Driver::class, 'driver_vehicle_whitelist', 'vehicle_id', 'driver_id');
    }

    public function policy()
    {
        return $this->hasOne(VehiclePolicy::class, 'vehicle_id');
    }

    /**
     * Generate a signed QR payload for identifying this vehicle at POS stations.
     */
    public function qrPayload(): string
    {
        $sig = substr(hash_hmac('sha256', "PETROFLEET:VEH:{$this->id}", (string) config('app.key')), 0, 12);

        return "PETROFLEET:VEH:{$this->id}:{$sig}";
    }
}
