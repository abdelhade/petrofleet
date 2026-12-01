<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NfcTagHistory extends Model
{
    public $timestamps = false;

    protected $table = 'nfc_tag_history';

    protected $fillable = [
        'nfc_tag_id',
        'tag_uid',
        'vehicle_id',
        'action',
        'performed_by',
        'reason',
        'created_at',
    ];

    protected $casts = [
        'created_at' => 'datetime',
    ];

    public function tag()
    {
        return $this->belongsTo(NfcTag::class, 'nfc_tag_id');
    }

    public function vehicle()
    {
        return $this->belongsTo(Vehicle::class, 'vehicle_id');
    }

    public function performer()
    {
        return $this->belongsTo(User::class, 'performed_by');
    }
}
