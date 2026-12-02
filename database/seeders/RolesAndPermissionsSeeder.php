<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = [
            'admin.manage',
            'company.manage',
            'station.manage',
            'worker.operate',
            'vehicle.manage',
            'driver.manage',
            'nfc.manage',
            'fuel.manage',
            'transaction.view',
            'transaction.reverse',
            'ledger.view',
            'report.view',
            'audit.view',
        ];

        $rolePermissions = [
            'super_admin' => $permissions,
            'company_admin' => [
                'company.manage',
                'vehicle.manage',
                'driver.manage',
                'nfc.manage',
                'transaction.view',
                'ledger.view',
                'report.view',
            ],
            'station_admin' => [
                'station.manage',
                'worker.operate',
                'transaction.view',
                'report.view',
            ],
            'attendant' => [
                'worker.operate',
                'transaction.view',
            ],
            'worker' => [
                'worker.operate',
                'transaction.view',
            ],
        ];

        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach ($rolePermissions as $roleName => $rolePermissionNames) {
            $role = Role::findOrCreate($roleName, 'web');
            $role->syncPermissions($rolePermissionNames);
        }
    }
}
