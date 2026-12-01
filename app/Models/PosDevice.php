<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PosDevice extends Model
{
    public $timestamps = false;

    protected $table = 'pos_devices';

    protected $fillable = [
        'station_id',
        'device_code',
        'name',
        'device_type',
        'status',
        'last_seen_at',
        'created_at',
    ];

    protected $casts = [
        'last_seen_at' => 'datetime',
    ];

    public function station()
    {
        return $this->belongsTo(Station::class, 'station_id');
    }

    public function shifts()
    {
        return $this->hasMany(WorkerShift::class, 'device_id');
    }
}
