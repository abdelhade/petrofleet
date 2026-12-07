<?php

namespace Tests\Feature;

use App\Models\Driver;
use App\Models\FuelTransaction;
use App\Models\User;
use App\Models\Vehicle;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DriverAppTest extends TestCase
{
    use RefreshDatabase;

    public function test_driver_can_login_and_only_view_their_assigned_vehicles_and_transactions(): void
    {
        $this->seed(DatabaseSeeder::class);

        $driver = Driver::where('national_id', 'DEMO-001')->firstOrFail();
        $driver->phone = '01143466685';
        $driver->save();
        $vehicle = Vehicle::firstOrFail();
        $attendant = User::where('username', 'attendant_tagamoa')->firstOrFail();

        $otherDriver = Driver::create([
            'company_id' => $driver->company_id,
            'name' => 'سائق آخر',
            'pin_hash' => Hash::make('5678'),
            'status' => 'active',
        ]);

        foreach ([
            [$driver, 'DRIVER-OWN-TX'],
            [$otherDriver, 'DRIVER-OTHER-TX'],
        ] as [$transactionDriver, $transactionCode]) {
            FuelTransaction::create([
                'transaction_code' => $transactionCode,
                'idempotency_key' => strtolower($transactionCode),
                'company_id' => $driver->company_id,
                'station_id' => $attendant->station_id,
                'attendant_id' => $attendant->id,
                'vehicle_id' => $vehicle->id,
                'driver_id' => $transactionDriver->id,
                'fuel_type_id' => $vehicle->fuel_type_id,
                'liters' => 12,
                'unit_price' => 15,
                'total_amount' => 180,
                'status' => 'completed',
                'created_at' => now(),
            ]);
        }

        $token = $this->postJson('/api/v1/driver/login', [
            'driver_identifier' => $driver->phone,
            'pin' => '1234',
        ])->assertOk()
            ->assertJsonPath('user.role', 'driver')
            ->json('token');

        $this->withToken($token)
            ->getJson('/api/v1/driver/dashboard')
            ->assertOk()
            ->assertJsonPath('data.driver.id', $driver->id)
            ->assertJsonPath('data.vehicles.0.id', $vehicle->id)
            ->assertJsonPath('data.summary.transactions_count', 1)
            ->assertJsonPath('data.transactions.0.transaction_code', 'DRIVER-OWN-TX')
            ->assertJsonCount(1, 'data.transactions');

        $this->withToken($token)
            ->getJson('/api/v1/driver/transactions?page=1&per_page=1')
            ->assertOk()
            ->assertJsonPath('data.0.transaction_code', 'DRIVER-OWN-TX')
            ->assertJsonPath('pagination.total', 1);
    }

    public function test_duplicate_driver_phone_requires_the_internal_driver_number(): void
    {
        $this->seed(DatabaseSeeder::class);
        $driver = Driver::where('national_id', 'DEMO-001')->firstOrFail();
        $driver->phone = '01143466685';
        $driver->save();

        Driver::create([
            'company_id' => $driver->company_id,
            'name' => 'سائق آخر',
            'phone' => $driver->phone,
            'pin_hash' => Hash::make('5678'),
            'status' => 'active',
        ]);

        $this->postJson('/api/v1/driver/login', [
            'driver_identifier' => $driver->phone,
            'pin' => '1234',
        ])->assertStatus(409)
            ->assertJsonPath('code', 'DRIVER_PHONE_NOT_UNIQUE');
    }

    public function test_driver_pin_is_locked_after_three_failed_login_attempts(): void
    {
        $this->seed(DatabaseSeeder::class);
        $driver = Driver::where('national_id', 'DEMO-001')->firstOrFail();

        $this->postJson('/api/v1/driver/login', [
            'driver_id' => $driver->id,
            'pin' => '9999',
        ])->assertUnauthorized();

        $this->postJson('/api/v1/driver/login', [
            'driver_id' => $driver->id,
            'pin' => '9999',
        ])->assertUnauthorized();

        $this->postJson('/api/v1/driver/login', [
            'driver_id' => $driver->id,
            'pin' => '9999',
        ])->assertForbidden()
            ->assertJsonPath('code', 'DRIVER_LOCKED_OUT');

        $this->assertDatabaseHas('drivers', [
            'id' => $driver->id,
            'failed_attempts' => 3,
        ]);

        $this->postJson('/api/v1/driver/login', [
            'driver_id' => $driver->id,
            'pin' => '1234',
        ])->assertForbidden()
            ->assertJsonPath('code', 'DRIVER_LOCKED_OUT');
    }

    public function test_staff_tokens_cannot_access_the_driver_dashboard(): void
    {
        $this->seed(DatabaseSeeder::class);
        $token = $this->postJson('/api/v1/auth/login', [
            'username' => 'worker',
            'password' => 'worker123',
        ])->assertOk()->json('token');

        $this->withToken($token)
            ->getJson('/api/v1/driver/dashboard')
            ->assertForbidden();
    }
}
