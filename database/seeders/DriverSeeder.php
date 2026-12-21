<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\Driver;
use App\Models\Vehicle;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DriverSeeder extends Seeder
{
    public function run(): void
    {
        $alnoor  = Company::where('name', 'شركة النور')->firstOrFail();
        $vehicle = Vehicle::where('plate_number', 'ط س ر 4821')
            ->where('company_id', $alnoor->id)
            ->firstOrFail();

        $driver = Driver::updateOrCreate(
            ['company_id' => $alnoor->id, 'national_id' => 'DEMO-001'],
            [
                'name'            => 'سائق تجريبي',
                'phone'           => null,
                'pin_hash'        => Hash::make('1234'),
                'failed_attempts' => 0,
                'locked_until'    => null,
                'status'          => 'active',
            ]
        );

        $driver->whitelistedVehicles()->sync([$vehicle->id]);
    }
}
