<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RolesAndPermissionsSeeder::class,
            CompanySeeder::class,
            StationSeeder::class,
            FuelTypeSeeder::class,
            VehicleSeeder::class,
            DriverSeeder::class,
            UserSeeder::class,
        ]);
    }
}
