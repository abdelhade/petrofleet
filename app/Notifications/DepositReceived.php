<?php

namespace App\Notifications;

use App\Models\Company;
use Illuminate\Notifications\Notification;

/**
 * يُرسَل لـ company_admin عند إيداع رصيد في حساب شركته.
 */
class DepositReceived extends Notification
{
    public function __construct(
        public readonly Company $company,
        public readonly float   $amount,
        public readonly float   $balanceAfter,
        public readonly string  $depositedBy
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type'          => 'deposit_received',
            'title'         => 'تم استلام إيداع',
            'body'          => sprintf(
                'تم إيداع %.2f جنيه في حساب شركة "%s". الرصيد الجديد: %.2f جنيه',
                $this->amount,
                $this->company->name,
                $this->balanceAfter
            ),
            'company_id'    => $this->company->id,
            'company_name'  => $this->company->name,
            'amount'        => $this->amount,
            'balance_after' => $this->balanceAfter,
            'deposited_by'  => $this->depositedBy,
        ];
    }
}
