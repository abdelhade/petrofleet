<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FuelTransaction extends Model
{
    protected $table = 'fuel_transactions';
    public $timestamps = false;

    protected $fillable = [
        'transaction_code',
        'idempotency_key',
        'company_id',
        'station_id',
        'attendant_id',
        'vehicle_id',
        'driver_id',
        'fuel_type_id',
        'liters',
        'unit_price',
        'total_amount',
        'gps_lat',
        'gps_lng',
        'distance_to_station_meters',
        'is_flagged',
        'flag_reason',
        'device_id',
        'verification_method',
        'odometer_image',
        'status',
        'created_at',
        'completed_at',
        'reversed_by',
        'reversed_at',
        'reversal_reason',
        'reversal_of_transaction_id',
        'currency',
    ];

    protected $casts = [
        'liters' => 'decimal:2',
        'unit_price' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'gps_lat' => 'decimal:8',
        'gps_lng' => 'decimal:8',
        'distance_to_station_meters' => 'decimal:2',
        'is_flagged' => 'boolean',
        'created_at' => 'datetime',
    ];

    public function company()
    {
        return $this->belongsTo(Company::class, 'company_id');
    }

    public function station()
    {
        return $this->belongsTo(Station::class, 'station_id');
    }

    public function attendant()
    {
        return $this->belongsTo(User::class, 'attendant_id');
    }

    public function vehicle()
    {
        return $this->belongsTo(Vehicle::class, 'vehicle_id');
    }

    public function driver()
    {
        return $this->belongsTo(Driver::class, 'driver_id');
    }

    public function fuelType()
    {
        return $this->belongsTo(FuelType::class, 'fuel_type_id');
    }

    public function odometerImageUrl(): ?string
    {
        return $this->odometer_image
            ? asset('storage/' . ltrim($this->odometer_image, '/'))
            : null;
    }
}
