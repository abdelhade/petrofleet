<?php

namespace App\Notifications;

use App\Models\Driver;
use App\Models\Company;
use Illuminate\Notifications\Notification;

/**
 * يُرسَل لـ super_admin عند إضافة سائق جديد من قِبَل company_admin.
 */
class NewDriverAdded extends Notification
{
    public function __construct(
        public readonly Driver  $driver,
        public readonly Company $company,
        public readonly string  $addedBy
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type'         => 'new_driver_added',
            'title'        => 'سائق جديد أضافته شركة',
            'body'         => sprintf(
                'أضافت شركة "%s" سائقاً جديداً: %s بواسطة %s',
                $this->company->name,
                $this->driver->name,
                $this->addedBy
            ),
            'driver_id'    => $this->driver->id,
            'driver_name'  => $this->driver->name,
            'driver_phone' => $this->driver->phone,
            'company_id'   => $this->company->id,
            'company_name' => $this->company->name,
            'added_by'     => $this->addedBy,
        ];
    }
}
