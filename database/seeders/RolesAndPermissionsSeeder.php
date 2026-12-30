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

        $legacyPermissions = [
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

        $modules = [
            'dashboard',
            'companies',
            'stations',
            'users',
            'workers',
            'shifts',
            'vehicles',
            'drivers',
            'fuel_types',
            'transactions',
            'audit_logs',
            'settings',
            'reports',
        ];

        $actions = ['view', 'create', 'edit', 'delete'];

        $crudPermissions = [];
        foreach ($modules as $module) {
            foreach ($actions as $action) {
                $crudPermissions[] = "{$module}.{$action}";
            }
        }

        $permissions = array_values(array_unique(array_merge($legacyPermissions, $crudPermissions)));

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
                'dashboard.view',
                'vehicles.view', 'vehicles.create', 'vehicles.edit', 'vehicles.delete',
                'drivers.view', 'drivers.create', 'drivers.edit', 'drivers.delete',
                'transactions.view',
                'reports.view',
                'settings.view', 'settings.edit',
            ],
            'station_admin' => [
                'station.manage',
                'worker.operate',
                'transaction.view',
                'report.view',
                'dashboard.view',
                'workers.view', 'workers.create', 'workers.edit',
                'shifts.view', 'shifts.create', 'shifts.edit',
                'transactions.view',
                'reports.view',
                'settings.view', 'settings.edit',
            ],
            'attendant' => [
                'worker.operate',
                'transaction.view',
                'shifts.view', 'shifts.create', 'shifts.edit',
                'transactions.view', 'transactions.create',
                'settings.view', 'settings.edit',
            ],
            'worker' => [
                'worker.operate',
                'transaction.view',
                'shifts.view', 'shifts.create', 'shifts.edit',
                'transactions.view', 'transactions.create',
                'settings.view', 'settings.edit',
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
