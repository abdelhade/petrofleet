<?php

namespace Database\Seeders;

use App\Models\FuelType;
use Illuminate\Database\Seeder;

class FuelTypeSeeder extends Seeder
{
    public function run(): void
    {
        FuelType::updateOrCreate(
            ['code' => 'diesel'],
            ['name' => 'سولار',    'price_per_liter' => 15.75]
        );

        FuelType::updateOrCreate(
            ['code' => 'gas_92'],
            ['name' => 'بنزين 92', 'price_per_liter' => 17.25]
        );

        FuelType::updateOrCreate(
            ['code' => 'gas_95'],
            ['name' => 'بنزين 95', 'price_per_liter' => 19.00]
        );
    }
}
