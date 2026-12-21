<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\Station;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $alnoor  = Company::where('name', 'شركة النور')->firstOrFail();
        $orascom = Company::where('name', 'أوراسكوم')->firstOrFail();
        $station = Station::where('code', 'PETROMIN-AJA')->firstOrFail();

        $accounts = [
            [
                'username'   => 'admin',
                'password'   => 'admin123',
                'role'       => 'super_admin',
                'full_name'  => 'مدير النظام',
                'company_id' => null,
                'station_id' => null,
            ],
            [
                'username'   => 'alnoor_admin',
                'password'   => 'password123',
                'role'       => 'company_admin',
                'full_name'  => 'مدير شركة النور',
                'company_id' => (int) $alnoor->getKey(),
                'station_id' => null,
            ],
            [
                'username'   => 'orascom_admin',
                'password'   => 'password123',
                'role'       => 'company_admin',
                'full_name'  => 'مدير أوراسكوم',
                'company_id' => (int) $orascom->getKey(),
                'station_id' => null,
            ],
            [
                'username'   => 'attendant_tagamoa',
                'password'   => 'station123',
                'role'       => 'attendant',
                'full_name'  => 'عامل محطة بترومين أجا',
                'company_id' => null,
                'station_id' => (int) $station->getKey(),
            ],
            [
                'username'   => 'station_admin',
                'password'   => 'station123',
                'role'       => 'station_admin',
                'full_name'  => 'مدير محطة بترومين أجا',
                'company_id' => null,
                'station_id' => (int) $station->getKey(),
            ],
            [
                'username'   => 'worker',
                'password'   => 'worker123',
                'role'       => 'worker',
                'full_name'  => 'عامل POS',
                'company_id' => null,
                'station_id' => (int) $station->getKey(),
            ],
        ];

        foreach ($accounts as $account) {
            $user = User::firstOrNew(['username' => $account['username']]);
            $user->forceFill([
                'role'        => $account['role'],
                'company_id'  => $account['company_id'],
                'station_id'  => $account['station_id'],
                'password_hash' => Hash::make($account['password']),
                'full_name'   => $account['full_name'],
                'status'      => 'active',
            ]);
            $user->syncLegacyAuthenticationColumns();
            $user->save();
            $user->syncRoles([$account['role']]);
        }
    }
}
