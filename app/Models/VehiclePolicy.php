<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VehiclePolicy extends Model
{
    public $timestamps = false;

    protected $table = 'vehicle_policies';

    protected $fillable = [
        'vehicle_id',
        'allowed_stations',
        'allowed_days',
        'allowed_time_from',
        'allowed_time_to',
        'status',
        'created_at',
        'updated_at',
    ];

    protected $casts = [
        'allowed_stations' => 'array',
        'allowed_days' => 'array',
    ];

    public function vehicle()
    {
        return $this->belongsTo(Vehicle::class, 'vehicle_id');
    }
}
