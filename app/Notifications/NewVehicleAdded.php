<?php

namespace App\Notifications;

use App\Models\Vehicle;
use App\Models\Company;
use Illuminate\Notifications\Notification;

/**
 * يُرسَل لـ super_admin عند إضافة مركبة جديدة من قِبَل company_admin.
 */
class NewVehicleAdded extends Notification
{
    public function __construct(
        public readonly Vehicle $vehicle,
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
            'type'         => 'new_vehicle_added',
            'title'        => 'مركبة جديدة أضافتها شركة',
            'body'         => sprintf(
                'أضافت شركة "%s" مركبة جديدة: %s (%s) بواسطة %s',
                $this->company->name,
                $this->vehicle->plate_number,
                $this->vehicle->model,
                $this->addedBy
            ),
            'vehicle_id'   => $this->vehicle->id,
            'plate_number' => $this->vehicle->plate_number,
            'model'        => $this->vehicle->model,
            'company_id'   => $this->company->id,
            'company_name' => $this->company->name,
            'added_by'     => $this->addedBy,
        ];
    }
}
