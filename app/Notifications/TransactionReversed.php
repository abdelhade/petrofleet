<?php

namespace App\Notifications;

use App\Models\FuelTransaction;
use Illuminate\Notifications\Notification;

/**
 * يُرسَل لـ company_admin عند عكس (إلغاء) معاملة وقود.
 */
class TransactionReversed extends Notification
{
    public function __construct(
        public readonly FuelTransaction $transaction,
        public readonly string          $reason,
        public readonly string          $reversedBy
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $tx = $this->transaction;

        return [
            'type'             => 'transaction_reversed',
            'title'            => 'تم عكس معاملة وقود',
            'body'             => sprintf(
                'تم عكس معاملة %s (%.2f جنيه) للسيارة %s. السبب: %s',
                $tx->transaction_code,
                (float) $tx->total_amount,
                $tx->vehicle?->plate_number ?? '—',
                $this->reason
            ),
            'transaction_id'   => $tx->id,
            'transaction_code' => $tx->transaction_code,
            'company_id'       => $tx->company_id,
            'vehicle_plate'    => $tx->vehicle?->plate_number,
            'amount_refunded'  => (float) $tx->total_amount,
            'reason'           => $this->reason,
            'reversed_by'      => $this->reversedBy,
        ];
    }
}
