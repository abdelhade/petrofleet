<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NfcTag extends Model
{
    protected $table = 'nfc_tags';
    public $timestamps = false;

    protected $fillable = [
        'tag_uid',
        'encrypted_payload',
        'vehicle_id',
        'tag_type',
        'status',
        'last_scanned_at',
    ];

    protected $casts = [
        'last_scanned_at' => 'datetime',
    ];

    public function vehicle()
    {
        return $this->belongsTo(Vehicle::class, 'vehicle_id');
    }
}
