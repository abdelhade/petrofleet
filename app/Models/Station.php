<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Station extends Model
{
    protected $table = 'stations';
    public $timestamps = false;

    protected $fillable = [
        'name',
        'code',
        'latitude',
        'longitude',
        'geofence_radius_meters',
        'city',
        'address',
        'status',
    ];

    protected $casts = [
        'latitude' => 'decimal:8',
        'longitude' => 'decimal:8',
        'geofence_radius_meters' => 'integer',
    ];

    public function attendants()
    {
        return $this->hasMany(User::class, 'station_id')->where('role', 'attendant');
    }

    public function transactions()
    {
        return $this->hasMany(FuelTransaction::class, 'station_id');
    }
}
