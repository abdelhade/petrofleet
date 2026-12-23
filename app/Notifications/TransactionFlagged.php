<?php

namespace App\Notifications;

use App\Models\FuelTransaction;
use Illuminate\Notifications\Notification;

/**
 * يُرسَل لـ super_admin وcompany_admin عند وجود معاملة مشبوهة.
 */
class TransactionFlagged extends Notification
{
    public function __construct(
        public readonly FuelTransaction $transaction,
        public readonly string          $reason
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $tx = $this->transaction;

        return [
            'type'             => 'transaction_flagged',
            'title'            => 'تنبيه: معاملة مشبوهة',
            'body'             => sprintf(
                'معاملة %s مشبوهة - سيارة %s في محطة %s. السبب: %s',
                $tx->transaction_code,
                $tx->vehicle?->plate_number ?? '—',
                $tx->station?->name ?? '—',
                $this->reason
            ),
            'transaction_id'   => $tx->id,
            'transaction_code' => $tx->transaction_code,
            'company_id'       => $tx->company_id,
            'company_name'     => $tx->company?->name,
            'vehicle_plate'    => $tx->vehicle?->plate_number,
            'station_name'     => $tx->station?->name,
            'flag_reason'      => $this->reason,
            'total_amount'     => (float) $tx->total_amount,
            'liters'           => (float) $tx->liters,
            'severity'         => 'warning',
        ];
    }
}
