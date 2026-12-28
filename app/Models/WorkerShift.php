<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WorkerShift extends Model
{
    public $timestamps = false;

    protected $table = 'worker_shifts';

    protected $fillable = [
        'worker_id',
        'station_id',
        'device_id',
        'previous_shift_id',
        'previous_closing_meter',
        'meter_discrepancy',
        'has_meter_discrepancy',
        'discrepancy_note',
        'started_at',
        'ended_at',
        'opening_cash',
        'closing_cash',
        'opening_meter_reading',
        'closing_meter_reading',
        'opening_meter_image',
        'closing_meter_image',
        'status',
        'created_at',
    ];

    protected $casts = [
        'started_at'             => 'datetime',
        'ended_at'               => 'datetime',
        'opening_cash'           => 'decimal:2',
        'closing_cash'           => 'decimal:2',
        'opening_meter_reading'  => 'decimal:2',
        'closing_meter_reading'  => 'decimal:2',
        'previous_closing_meter' => 'decimal:2',
        'meter_discrepancy'      => 'decimal:2',
        'has_meter_discrepancy'  => 'boolean',
    ];

    public function openingMeterImageUrl(): ?string
    {
        return $this->opening_meter_image
            ? asset('storage/' . ltrim($this->opening_meter_image, '/'))
            : null;
    }

    public function closingMeterImageUrl(): ?string
    {
        return $this->closing_meter_image
            ? asset('storage/' . ltrim($this->closing_meter_image, '/'))
            : null;
    }

    public function meterLiters(): ?float
    {
        if ($this->opening_meter_reading === null || $this->closing_meter_reading === null) {
            return null;
        }

        return round((float) $this->closing_meter_reading - (float) $this->opening_meter_reading, 2);
    }

    public function previousShift()
    {
        return $this->belongsTo(self::class, 'previous_shift_id');
    }

    public function worker()
    {
        return $this->belongsTo(User::class, 'worker_id');
    }

    public function station()
    {
        return $this->belongsTo(Station::class, 'station_id');
    }

    public function device()
    {
        return $this->belongsTo(PosDevice::class, 'device_id');
    }
}
