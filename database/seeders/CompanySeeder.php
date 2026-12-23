<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\CompanyFuelPrice;
use App\Models\FuelType;
use App\Models\LedgerEntry;
use Illuminate\Database\Seeder;

class CompanySeeder extends Seeder
{
    public function run(): void
    {
        $fuelTypes = FuelType::all()->keyBy('code');

        // ------------------------------------------------------------------ //
        // شركة النور — مسبقة الدفع (prepaid)
        // ------------------------------------------------------------------ //
        $nur = Company::updateOrCreate(
            ['name' => 'شركة النور'],
            [
                'billing_type' => 'prepaid',
                'balance'      => 100000,
                'credit_limit' => 0,
                'status'       => 'active',
            ]
        );

        // أسعار خاصة بشركة النور (أقل من السعر العالمي — عقد مميز)
        $nurPrices = [
            'diesel' => 14.50,
            'gas_92' => 16.00,
            'gas_95' => 17.50,
        ];

        foreach ($nurPrices as $code => $price) {
            $ft = $fuelTypes->get($code);
            if (! $ft) {
                continue;
            }
            CompanyFuelPrice::updateOrCreate(
                ['company_id' => $nur->id, 'fuel_type_id' => $ft->id],
                ['price_per_liter' => $price]
            );
        }

        // Ledger entry افتتاحي إذا لم يكن موجوداً
        if (LedgerEntry::where('company_id', $nur->id)->doesntExist()) {
            LedgerEntry::create([
                'company_id'   => $nur->id,
                'entry_type'   => 'credit',
                'amount'       => 100000,
                'balance_after'=> 100000,
                'description'  => 'رصيد افتتاحي — شركة النور',
                'created_by'   => null,
            ]);
        }

        // ------------------------------------------------------------------ //
        // أوراسكوم — آجل الدفع (postpaid)
        // ------------------------------------------------------------------ //
        $oras = Company::updateOrCreate(
            ['name' => 'أوراسكوم'],
            [
                'billing_type' => 'postpaid',
                'balance'      => 0,
                'credit_limit' => 50000,
                'status'       => 'active',
            ]
        );

        // أسعار خاصة بأوراسكوم
        $orasPrices = [
            'diesel' => 15.00,
            'gas_92' => 16.75,
            'gas_95' => 18.25,
        ];

        foreach ($orasPrices as $code => $price) {
            $ft = $fuelTypes->get($code);
            if (! $ft) {
                continue;
            }
            CompanyFuelPrice::updateOrCreate(
                ['company_id' => $oras->id, 'fuel_type_id' => $ft->id],
                ['price_per_liter' => $price]
            );
        }
    }
}
