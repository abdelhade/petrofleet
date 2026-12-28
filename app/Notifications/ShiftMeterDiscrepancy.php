<?php

namespace App\Notifications;

use App\Models\WorkerShift;
use Illuminate\Notifications\Notification;

/**
 * يُرسَل للمديرين (super_admin + station_admin) عند وجود فرق بين قراءة عداد
 * بداية الشيفت الجديد وقراءة إغلاق الشيفت السابق لنفس المحطة/الجهاز.
 */
class ShiftMeterDiscrepancy extends Notification
{
    public function __construct(
        public readonly WorkerShift $shift,
        public readonly float       $previousClosing,
        public readonly float       $openingReading,
        public readonly float       $discrepancy
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $workerName  = $this->shift->worker?->full_name ?: $this->shift->worker?->username ?: 'عامل';
        $stationName = $this->shift->station?->name ?? 'المحطة';
        $deviceCode  = $this->shift->device?->device_code;
        $diffSign    = $this->discrepancy > 0 ? '+' : '';

        return [
            'type'                   => 'shift_meter_discrepancy',
            'title'                  => 'تنبيه: فرق في قراءة عداد الشيفت',
            'body'                   => sprintf(
                'بدأ العامل "%s" شيفت #%d في محطة "%s"%s بقراءة عداد %.2f بينما إغلاق الشيفت السابق كان %.2f (الفرق: %s%.2f).',
                $workerName,
                $this->shift->id,
                $stationName,
                $deviceCode ? " (جهاز {$deviceCode})" : '',
                $this->openingReading,
                $this->previousClosing,
                $diffSign,
                $this->discrepancy
            ),
            'shift_id'               => $this->shift->id,
            'previous_shift_id'      => $this->shift->previous_shift_id,
            'station_id'             => $this->shift->station_id,
            'station_name'           => $stationName,
            'worker_id'              => $this->shift->worker_id,
            'worker_name'            => $workerName,
            'previous_closing_meter' => $this->previousClosing,
            'opening_meter_reading'  => $this->openingReading,
            'meter_discrepancy'      => $this->discrepancy,
            'severity'               => 'warning',
        ];
    }
}
