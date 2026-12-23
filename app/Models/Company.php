<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Company extends Model
{
    use SoftDeletes;

    protected $table = 'companies';

    protected $fillable = [
        'name',
        'tax_number',
        'billing_type',
        'balance',
        'credit_limit',
        'status',
    ];

    protected $casts = [
        'balance'      => 'decimal:2',
        'credit_limit' => 'decimal:2',
    ];

    // -------------------------------------------------------------------------
    // Relations
    // -------------------------------------------------------------------------

    public function vehicles()
    {
        return $this->hasMany(Vehicle::class, 'company_id');
    }

    public function drivers()
    {
        return $this->hasMany(Driver::class, 'company_id');
    }

    public function users()
    {
        return $this->hasMany(User::class, 'company_id');
    }

    public function transactions()
    {
        return $this->hasMany(FuelTransaction::class, 'company_id');
    }

    public function ledgerEntries()
    {
        return $this->hasMany(LedgerEntry::class, 'company_id');
    }

    /** أسعار الوقود الخاصة بالشركة */
    public function fuelPrices()
    {
        return $this->hasMany(CompanyFuelPrice::class, 'company_id');
    }

    // -------------------------------------------------------------------------
    // Per-fuel helpers
    // -------------------------------------------------------------------------

    /**
     * يُرجع سعر اللتر الخاص بالشركة لنوع الوقود المحدد.
     * إذا لم يوجد سعر خاص يُرجع السعر العالمي من FuelType.
     */
    public function priceForFuelType(int $fuelTypeId): float
    {
        $custom = $this->fuelPrices()
            ->where('fuel_type_id', $fuelTypeId)
            ->first();

        if ($custom) {
            return (float) $custom->price_per_liter;
        }

        $ft = \App\Models\FuelType::find($fuelTypeId);
        return $ft ? (float) $ft->price_per_liter : 0.0;
    }
}
