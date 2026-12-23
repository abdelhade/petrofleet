<?php

namespace App\Notifications;

use App\Models\FuelTransaction;
use Illuminate\Notifications\Notification;

/**
 * يُرسَل لـ company_admin عند اكتمال عملية تمويل لشركته.
 */
class FuelTransactionCompleted extends Notification
{
    public function __construct(
        public readonly FuelTransaction $transaction
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $tx = $this->transaction;

        return [
            'type'             => 'fuel_transaction_completed',
            'title'            => 'عملية تمويل مكتملة',
            'body'             => sprintf(
                'تم تمويل سيارة %s بـ %.2f لتر (%s) بمبلغ %.2f جنيه في محطة %s',
                $tx->vehicle?->plate_number ?? '—',
                (float) $tx->liters,
                $tx->fuelType?->name ?? '—',
                (float) $tx->total_amount,
                $tx->station?->name ?? '—'
            ),
            'transaction_id'   => $tx->id,
            'transaction_code' => $tx->transaction_code,
            'company_id'       => $tx->company_id,
            'vehicle_plate'    => $tx->vehicle?->plate_number,
            'driver_name'      => $tx->driver?->name,
            'fuel_type'        => $tx->fuelType?->name,
            'liters'           => (float) $tx->liters,
            'total_amount'     => (float) $tx->total_amount,
            'balance_after'    => (float) ($tx->company?->balance ?? 0),
            'station_name'     => $tx->station?->name,
            'created_at'       => $tx->created_at?->toIso8601String(),
        ];
    }
}
