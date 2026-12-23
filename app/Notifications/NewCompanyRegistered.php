<?php

namespace App\Notifications;

use App\Models\Company;
use Illuminate\Notifications\Notification;

/**
 * يُرسَل لـ super_admin عند تسجيل شركة جديدة.
 */
class NewCompanyRegistered extends Notification
{
    public function __construct(
        public readonly Company $company,
        public readonly string  $createdBy
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type'         => 'new_company_registered',
            'title'        => 'شركة جديدة مسجلة',
            'body'         => sprintf(
                'تم تسجيل شركة جديدة: "%s" بواسطة %s',
                $this->company->name,
                $this->createdBy
            ),
            'company_id'   => $this->company->id,
            'company_name' => $this->company->name,
            'billing_type' => $this->company->billing_type,
            'created_by'   => $this->createdBy,
        ];
    }
}
