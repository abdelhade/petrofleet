<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\FuelType;
use App\Models\NfcTag;
use App\Models\Station;
use App\Models\Vehicle;
use App\Models\VehiclePolicy;
use Illuminate\Database\Seeder;

class VehicleSeeder extends Seeder
{
    public function run(): void
    {
        $alnoor  = Company::where('name', 'شركة النور')->firstOrFail();
        $diesel  = FuelType::where('code', 'diesel')->firstOrFail();
        $station = Station::where('code', 'PETROMIN-AJA')->firstOrFail();

        $vehicle = Vehicle::updateOrCreate(
            ['company_id' => $alnoor->id, 'plate_number' => 'ط س ر 4821'],
            [
                'model'                 => 'تويوتا هيلوكس',
                'fuel_type_id'          => $diesel->id,
                'max_liters_per_tx'     => 80,
                'daily_limit_liters'    => 150,
                'monthly_limit_liters'  => 2000,
                'status'                => 'active',
            ]
        );

        NfcTag::updateOrCreate(
            ['tag_uid' => 'NFC-424-DNA-001'],
            [
                'vehicle_id' => $vehicle->id,
                'tag_type'   => 'NTAG424_DNA',
                'status'     => 'active',
            ]
        );

        VehiclePolicy::updateOrCreate(
            ['vehicle_id' => $vehicle->id],
            [
                'allowed_stations' => [$station->id],
                'allowed_days'     => [0, 1, 2, 3, 4, 5, 6],
                'status'           => 'active',
            ]
        );
    }
}
