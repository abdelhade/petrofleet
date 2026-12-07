<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PosRejection extends Model
{
    public $timestamps = false;

    protected $table = 'pos_rejections';

    protected $fillable = [
        'worker_id',
        'station_id',
        'shift_id',
        'verification_method',
        'reason_code',
        'reason_message',
        'tag_uid',
        'vehicle_id',
        'driver_id',
        'created_at',
    ];

    public static function record(
        $request,
        string $code,
        string $message,
        array $context = []
    ): self {
        return self::create([
            'worker_id' => $request->user()?->id,
            'station_id' => $context['station_id'] ?? $request->user()?->station_id,
            'shift_id' => $context['shift_id'] ?? null,
            'verification_method' => $context['verification_method'] ?? null,
            'reason_code' => $code,
            'reason_message' => $message,
            'tag_uid' => $context['tag_uid'] ?? null,
            'vehicle_id' => $context['vehicle_id'] ?? null,
            'driver_id' => $context['driver_id'] ?? null,
            'created_at' => now(),
        ]);
    }
}
