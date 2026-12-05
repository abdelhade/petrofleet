<?php

namespace Tests\Feature;

use App\Models\Station;
use App\Models\User;
use App\Models\WorkerShift;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorkerCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_list_create_update_and_delete_workers(): void
    {
        $this->seed(DatabaseSeeder::class);
        $token = $this->adminToken();
        $stationId = Station::query()->value('id');

        $this->withToken($token)->getJson('/api/v1/super-admin/workers')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonFragment(['username' => 'attendant_tagamoa'])
            ->assertJsonFragment(['username' => 'worker']);

        $workerId = $this->withToken($token)->postJson('/api/v1/super-admin/workers', [
            'full_name' => 'عامل جديد',
            'username' => 'new_station_worker',
            'password' => 'worker-password',
            'role' => 'attendant',
            'station_id' => $stationId,
            'phone' => '01000000000',
        ])->assertCreated()
            ->assertJsonPath('success', true)
            ->json('workerId');

        $worker = User::findOrFail($workerId);
        $this->assertTrue($worker->hasRole('attendant'));

        $this->withToken($token)->patchJson('/api/v1/super-admin/workers/'.$workerId, [
            'full_name' => 'عامل تم تحديثه',
            'role' => 'worker',
            'status' => 'suspended',
        ])->assertOk();

        $worker->refresh();
        $this->assertSame('عامل تم تحديثه', $worker->full_name);
        $this->assertTrue($worker->hasRole('worker'));
        $this->assertSame('suspended', $worker->status);

        $this->withToken($token)->deleteJson('/api/v1/super-admin/workers/'.$workerId)
            ->assertOk();
        $this->assertDatabaseMissing('users', ['id' => $workerId]);
    }

    public function test_worker_with_shift_history_cannot_be_deleted(): void
    {
        $this->seed(DatabaseSeeder::class);
        $token = $this->adminToken();
        $worker = User::where('username', 'attendant_tagamoa')->firstOrFail();

        WorkerShift::create([
            'worker_id' => $worker->id,
            'station_id' => $worker->station_id,
            'device_id' => null,
            'started_at' => now(),
            'opening_cash' => 0,
            'status' => 'ended',
        ]);

        $this->withToken($token)->deleteJson('/api/v1/super-admin/workers/'.$worker->id)
            ->assertStatus(409)
            ->assertJsonPath('success', false);
        $this->assertDatabaseHas('users', ['id' => $worker->id]);
    }

    public function test_non_super_admin_cannot_manage_workers(): void
    {
        $this->seed(DatabaseSeeder::class);
        $token = $this->postJson('/api/v1/auth/login', [
            'username' => 'alnoor_admin',
            'password' => 'password123',
        ])->assertOk()->json('token');

        $this->withToken($token)->getJson('/api/v1/super-admin/workers')
            ->assertForbidden();
    }

    public function test_super_admin_can_open_the_worker_management_page(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::where('username', 'admin')->firstOrFail();

        $this->actingAs($admin)->get('/admin/workers')
            ->assertOk()
            ->assertSee('إدارة العمال')
            ->assertSee('<div class="modal fade crud-modal" id="crud-modal"', false)
            ->assertSee('/super-admin/workers');
    }

    private function adminToken(): string
    {
        return $this->postJson('/api/v1/auth/login', [
            'username' => 'admin',
            'password' => 'admin123',
        ])->assertOk()->json('token');
    }
}
