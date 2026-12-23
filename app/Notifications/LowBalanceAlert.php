<?php

namespace App\Notifications;

use App\Models\Company;
use Illuminate\Notifications\Notification;

/**
 * يُرسَل لـ company_admin وsuper_admin عندما يصل رصيد الشركة لأقل من الحد المحدد.
 */
class LowBalanceAlert extends Notification
{
    public function __construct(
        public readonly Company $company,
        public readonly float   $currentBalance,
        public readonly float   $threshold
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type'            => 'low_balance_alert',
            'title'           => 'تحذير: رصيد منخفض',
            'body'            => sprintf(
                'رصيد شركة "%s" وصل إلى %.2f جنيه (أقل من حد التنبيه %.2f جنيه)',
                $this->company->name,
                $this->currentBalance,
                $this->threshold
            ),
            'company_id'      => $this->company->id,
            'company_name'    => $this->company->name,
            'current_balance' => $this->currentBalance,
            'threshold'       => $this->threshold,
            'severity'        => $this->currentBalance <= 0 ? 'critical' : 'warning',
        ];
    }
}
