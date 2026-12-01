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
        'started_at',
        'ended_at',
        'opening_cash',
        'closing_cash',
        'status',
        'created_at',
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'ended_at' => 'datetime',
        'opening_cash' => 'decimal:2',
        'closing_cash' => 'decimal:2',
    ];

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
