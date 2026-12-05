<?php

namespace Tests\Feature;

use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class RolePermissionTest extends TestCase
{
    use RefreshDatabase;

    public function test_company_admin_routes_and_profile_respect_individual_permissions(): void
    {
        $this->seed(DatabaseSeeder::class);

        Role::findByName('company_admin', 'web')->revokePermissionTo('vehicle.manage');
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $login = $this->postJson('/api/v1/auth/login', [
            'username' => 'alnoor_admin',
            'password' => 'password123',
        ])->assertOk();
        $token = $login->json('token');

        $this->assertNotContains('vehicle.manage', $login->json('user.permissions'));
        $this->assertContains('company.manage', $login->json('user.permissions'));

        $profile = $this->withToken($token)->getJson('/api/v1/auth/me')->assertOk();
        $this->assertNotContains('vehicle.manage', $profile->json('user.permissions'));

        $this->withToken($token)->getJson('/api/v1/company/vehicles')->assertForbidden();
        $this->withToken($token)->getJson('/api/v1/company/dashboard')->assertOk();
        $this->withToken($token)->getJson('/api/v1/company/reports')->assertOk();
    }

    public function test_worker_role_cannot_access_company_admin_routes(): void
    {
        $this->seed(DatabaseSeeder::class);

        $token = $this->postJson('/api/v1/auth/login', [
            'username' => 'worker',
            'password' => 'worker123',
        ])->assertOk()->json('token');

        $this->withToken($token)->getJson('/api/v1/company/dashboard')->assertForbidden();
    }
}
