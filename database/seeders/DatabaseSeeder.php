<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\Driver;
use App\Models\FuelType;
use App\Models\NfcTag;
use App\Models\PosDevice;
use App\Models\Station;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehiclePolicy;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(RolesAndPermissionsSeeder::class);

        $alnoor = Company::updateOrCreate(
            ['name' => 'شركة النور'],
            ['billing_type' => 'prepaid', 'balance' => 100000, 'credit_limit' => 0, 'status' => 'active']
        );
        $orascom = Company::updateOrCreate(
            ['name' => 'أوراسكوم'],
            ['billing_type' => 'postpaid', 'balance' => 0, 'credit_limit' => 50000, 'status' => 'active']
        );
        $station = Station::updateOrCreate(
            ['code' => 'PETROMIN-AJA'],
            [
                'name' => 'محطة بترومين أجا',
                'latitude' => 30.96068,
                'longitude' => 31.24435,
                'geofence_radius_meters' => 200,
                'city' => 'أجا',
                'address' => 'محطة بترومين أجا',
                'status' => 'active',
            ]
        );

        PosDevice::updateOrCreate(
            ['device_code' => 'POS-DEMO-001'],
            [
                'station_id' => $station->id,
                'name' => 'جهاز نقطة البيع التجريبي',
                'device_type' => 'POS',
                'status' => 'active',
                'created_at' => now(),
            ]
        );

        $diesel = FuelType::updateOrCreate(
            ['code' => 'diesel'],
            ['name' => 'سولار', 'price_per_liter' => 15.75]
        );
        FuelType::updateOrCreate(
            ['code' => 'gas_92'],
            ['name' => 'بنزين 92', 'price_per_liter' => 17.25]
        );
        FuelType::updateOrCreate(
            ['code' => 'gas_95'],
            ['name' => 'بنزين 95', 'price_per_liter' => 19.00]
        );

        $vehicle = Vehicle::updateOrCreate(
            ['company_id' => $alnoor->id, 'plate_number' => 'ط س ر 4821'],
            [
                'model' => 'تويوتا هيلوكس',
                'fuel_type_id' => $diesel->id,
                'max_liters_per_tx' => 80,
                'daily_limit_liters' => 150,
                'monthly_limit_liters' => 2000,
                'status' => 'active',
            ]
        );

        NfcTag::updateOrCreate(
            ['tag_uid' => 'NFC-424-DNA-001'],
            [
                'vehicle_id' => $vehicle->id,
                'tag_type' => 'NTAG424_DNA',
                'status' => 'active',
            ]
        );

        VehiclePolicy::updateOrCreate(
            ['vehicle_id' => $vehicle->id],
            [
                'allowed_stations' => [$station->id],
                'allowed_days' => [0, 1, 2, 3, 4, 5, 6],
                'status' => 'active',
            ]
        );

        $driver = Driver::updateOrCreate(
            ['company_id' => $alnoor->id, 'national_id' => 'DEMO-001'],
            [
                'name' => 'سائق تجريبي',
                'phone' => null,
                'pin_hash' => Hash::make('1234'),
                'failed_attempts' => 0,
                'locked_until' => null,
                'status' => 'active',
            ]
        );
        $driver->whitelistedVehicles()->sync([$vehicle->id]);

        $accounts = [
            [
                'username' => 'admin',
                'password' => 'admin123',
                'role' => 'super_admin',
                'full_name' => 'مدير النظام',
                'company_id' => null,
                'station_id' => null,
            ],
            [
                'username' => 'alnoor_admin',
                'password' => 'password123',
                'role' => 'company_admin',
                'full_name' => 'مدير شركة النور',
                'company_id' => (int) $alnoor->getKey(),
                'station_id' => null,
            ],
            [
                'username' => 'orascom_admin',
                'password' => 'password123',
                'role' => 'company_admin',
                'full_name' => 'مدير أوراسكوم',
                'company_id' => (int) $orascom->getKey(),
                'station_id' => null,
            ],
            [
                'username' => 'attendant_tagamoa',
                'password' => 'station123',
                'role' => 'attendant',
                'full_name' => 'عامل محطة بترومين أجا',
                'company_id' => null,
                'station_id' => (int) $station->getKey(),
            ],
            [
                'username' => 'station_admin',
                'password' => 'station123',
                'role' => 'station_admin',
                'full_name' => 'مدير محطة بترومين أجا',
                'company_id' => null,
                'station_id' => (int) $station->getKey(),
            ],
            [
                'username' => 'worker',
                'password' => 'worker123',
                'role' => 'worker',
                'full_name' => 'عامل POS',
                'company_id' => null,
                'station_id' => (int) $station->getKey(),
            ],
        ];

        foreach ($accounts as $account) {
            $user = User::firstOrNew(['username' => $account['username']]);
            $attributes = [
                'role' => $account['role'],
                'company_id' => $account['company_id'],
                'station_id' => $account['station_id'],
                'password_hash' => Hash::make($account['password']),
                'full_name' => $account['full_name'],
                'status' => 'active',
            ];

            $user->forceFill($attributes);
            $user->syncLegacyAuthenticationColumns();
            $user->save();
            $user->syncRoles([$account['role']]);
        }
    }
}
