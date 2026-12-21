<?php

namespace Database\Seeders;

use App\Models\PosDevice;
use App\Models\Station;
use Illuminate\Database\Seeder;

class StationSeeder extends Seeder
{
    public function run(): void
    {
        $station = Station::updateOrCreate(
            ['code' => 'PETROMIN-AJA'],
            [
                'name'                   => 'محطة بترومين أجا',
                'latitude'               => 30.96068,
                'longitude'              => 31.24435,
                'geofence_radius_meters' => 200,
                'city'                   => 'أجا',
                'address'                => 'محطة بترومين أجا',
                'status'                 => 'active',
            ]
        );

        PosDevice::updateOrCreate(
            ['device_code' => 'POS-DEMO-001'],
            [
                'station_id'  => $station->id,
                'name'        => 'جهاز نقطة البيع التجريبي',
                'device_type' => 'POS',
                'status'      => 'active',
                'created_at'  => now(),
            ]
        );
    }
}
