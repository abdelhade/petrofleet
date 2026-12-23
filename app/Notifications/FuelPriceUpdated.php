<?php

namespace App\Notifications;

use App\Models\Company;
use Illuminate\Notifications\Notification;

/**
 * يُرسَل لـ company_admin عند تغيير أسعار الوقود لشركته.
 */
class FuelPriceUpdated extends Notification
{
    public function __construct(
        public readonly ?Company $company,   // null = تغيير سعر عالمي
        public readonly array    $updatedPrices,
        public readonly string   $updatedBy
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $scope = $this->company
            ? sprintf('لشركة "%s"', $this->company->name)
            : 'عالمي (لجميع الشركات)';

        $pricesText = collect($this->updatedPrices)
            ->map(fn ($p) => sprintf('%s: %.2f جنيه/لتر', $p['fuel_name'] ?? 'وقود', $p['new_price']))
            ->implode(' | ');

        return [
            'type'           => 'fuel_price_updated',
            'title'          => 'تحديث أسعار الوقود',
            'body'           => sprintf('تم تحديث أسعار الوقود %s بواسطة %s. %s', $scope, $this->updatedBy, $pricesText),
            'company_id'     => $this->company?->id,
            'company_name'   => $this->company?->name,
            'updated_prices' => $this->updatedPrices,
            'updated_by'     => $this->updatedBy,
            'scope'          => $this->company ? 'company' : 'global',
        ];
    }
}
