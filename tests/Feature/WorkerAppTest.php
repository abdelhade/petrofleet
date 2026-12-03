<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Vehicle;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorkerAppTest extends TestCase
{
    use RefreshDatabase;

    public function test_worker_app_route_requires_auth_and_worker_role(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->get('/worker/app')->assertRedirect('/login');

        $companyAdmin = User::where('username', 'alnoor_admin')->firstOrFail();
        $this->actingAs($companyAdmin)->get('/worker/app')->assertForbidden();

        $attendant = User::where('username', 'attendant_tagamoa')->firstOrFail();
        $this->actingAs($attendant)
            ->get('/worker/app')
            ->assertOk()
            ->assertSee('تحديد السيارة')
            ->assertSee('/worker-app.js');

        $worker = User::where('username', 'worker')->firstOrFail();
        $this->actingAs($worker)->get('/worker/app')->assertOk();
    }

    public function test_worker_can_verify_and_fuel_via_nfc_qr_and_manual_entry(): void
    {
        $this->seed(DatabaseSeeder::class);

        $token = $this->postJson('/api/v1/auth/login', [
            'username' => 'worker',
            'password' => 'worker123',
        ])->assertOk()->json('token');

        $vehicle = Vehicle::with(['nfcTag', 'fuelType'])->firstOrFail();

        // Shift required before verifying vehicle
        $this->withToken($token)->postJson('/api/v1/fueling/verify-vehicle', [
            'method' => 'manual',
            'plate_number' => $vehicle->plate_number,
        ])->assertStatus(409)->assertJsonPath('code', 'SHIFT_NOT_ACTIVE');

        // Start shift with approved station device
        $this->withToken($token)->postJson('/api/v1/worker/shift/start', [
            'device_code' => 'POS-DEMO-001',
            'opening_cash' => 100,
        ])->assertOk();

        // Vehicle search endpoint
        $this->withToken($token)
            ->getJson('/api/v1/fueling/vehicles/search?q='.urlencode('طسر4821'))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.0.id', $vehicle->id);

        // 1. Verify via NFC
        $nfcVerify = $this->withToken($token)->postJson('/api/v1/fueling/verify-vehicle', [
            'method' => 'nfc',
            'tag_uid' => 'NFC-424-DNA-001',
            'device_code' => 'POS-DEMO-001',
            'gps_lat' => 30.0131,
            'gps_lng' => 31.4328,
        ])->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.verification_method', 'nfc')
            ->assertJsonPath('data.vehicle.id', $vehicle->id);

        // 2. Tampered QR signature rejected
        $this->withToken($token)->postJson('/api/v1/fueling/verify-vehicle', [
            'method' => 'qr',
            'qr_payload' => "PETROFLEET:VEH:{$vehicle->id}:deadbeef1234",
            'device_code' => 'POS-DEMO-001',
        ])->assertStatus(400)->assertJsonPath('code', 'QR_SECURITY_ALERT');

        // 2b. Valid signed QR payload accepted
        $this->withToken($token)->postJson('/api/v1/fueling/verify-vehicle', [
            'method' => 'qr',
            'qr_payload' => $vehicle->qrPayload(),
            'device_code' => 'POS-DEMO-001',
        ])->assertOk()
            ->assertJsonPath('data.verification_method', 'qr')
            ->assertJsonPath('data.vehicle.id', $vehicle->id);

        // 3. Manual entry with normalized Arabic plate (no spaces)
        $this->withToken($token)->postJson('/api/v1/fueling/verify-vehicle', [
            'method' => 'manual',
            'plate_number' => 'طسر4821',
            'device_code' => 'POS-DEMO-001',
        ])->assertOk()
            ->assertJsonPath('data.verification_method', 'manual')
            ->assertJsonPath('data.vehicle.id', $vehicle->id);

        $driverId = $nfcVerify->json('data.eligible_drivers.0.id');

        // Confirm transactions for QR and Manual and verify verification_method persistence
        foreach (['qr', 'manual'] as $index => $method) {
            $this->withToken($token)->postJson('/api/v1/fueling/confirm', [
                'idempotency_key' => "worker-app-{$method}-{$index}",
                'vehicle_id' => $vehicle->id,
                'fuel_type_id' => $vehicle->fuel_type_id,
                'liters' => 10,
                'driver_id' => $driverId,
                'driver_pin' => '1234',
                'verification_method' => $method,
                'gps_lat' => 30.0131,
                'gps_lng' => 31.4328,
            ])->assertOk()
                ->assertJsonPath('success', true)
                ->assertJsonPath('transaction.verification_method', $method);

            $this->assertDatabaseHas('fuel_transactions', [
                'idempotency_key' => "worker-app-{$method}-{$index}",
                'verification_method' => $method,
            ]);
        }
    }
}
