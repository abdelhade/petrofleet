<?php

namespace Database\Seeders;

use App\Models\Company;
use Illuminate\Database\Seeder;

class CompanySeeder extends Seeder
{
    public function run(): void
    {
        Company::updateOrCreate(
            ['name' => 'شركة النور'],
            [
                'billing_type' => 'prepaid',
                'balance'      => 100000,
                'credit_limit' => 0,
                'status'       => 'active',
            ]
        );

        Company::updateOrCreate(
            ['name' => 'أوراسكوم'],
            [
                'billing_type' => 'postpaid',
                'balance'      => 0,
                'credit_limit' => 50000,
                'status'       => 'active',
            ]
        );
    }
}
