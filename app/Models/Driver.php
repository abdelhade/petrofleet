<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Driver extends Model
{
    protected $table = 'drivers';
    public $timestamps = false;

    protected $fillable = [
        'company_id',
        'name',
        'national_id',
        'phone',
        'pin_hash',
        'failed_attempts',
        'locked_until',
        'status',
    ];

    protected $hidden = [
        'pin_hash',
    ];

    protected $casts = [
        'failed_attempts' => 'integer',
        'locked_until' => 'datetime',
    ];

    public function company()
    {
        return $this->belongsTo(Company::class, 'company_id');
    }

    public function whitelistedVehicles()
    {
        return $this->belongsToMany(Vehicle::class, 'driver_vehicle_whitelist', 'driver_id', 'vehicle_id');
    }

    public function transactions()
    {
        return $this->hasMany(FuelTransaction::class, 'driver_id');
    }
}
