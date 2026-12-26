<?php

namespace Tests\Feature;

use App\Models\Driver;
use App\Models\User;
use App\Models\Vehicle;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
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
            'gps_lat' => 30.96068,
            'gps_lng' => 31.24435,
            'gps_captured_at' => $this->gpsCapturedAt(),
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
            'gps_lat' => 30.96068,
            'gps_lng' => 31.24435,
            'gps_captured_at' => $this->gpsCapturedAt(),
        ])->assertOk()
            ->assertJsonPath('data.verification_method', 'qr')
            ->assertJsonPath('data.vehicle.id', $vehicle->id);

        // 3. Manual entry with normalized Arabic plate (no spaces)
        $this->withToken($token)->postJson('/api/v1/fueling/verify-vehicle', [
            'method' => 'manual',
            'plate_number' => 'طسر4821',
            'device_code' => 'POS-DEMO-001',
            'gps_lat' => 30.96068,
            'gps_lng' => 31.24435,
            'gps_captured_at' => $this->gpsCapturedAt(),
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
                'device_id' => 'UNAPPROVED-CLIENT-DEVICE',
                'gps_lat' => 30.96068,
                'gps_lng' => 31.24435,
                'gps_captured_at' => $this->gpsCapturedAt(),
            ])->assertOk()
                ->assertJsonPath('success', true)
                ->assertJsonPath('transaction.verification_method', $method);

            $this->assertDatabaseHas('fuel_transactions', [
                'idempotency_key' => "worker-app-{$method}-{$index}",
                'verification_method' => $method,
                'device_id' => 'POS-DEMO-001',
            ]);

            if ($method === 'qr') {
                $this->withToken($token)->postJson('/api/v1/fueling/confirm', [
                    'idempotency_key' => 'worker-app-qr-0',
                    'vehicle_id' => $vehicle->id,
                    'fuel_type_id' => $vehicle->fuel_type_id,
                    'liters' => 10,
                    'driver_id' => $driverId,
                    'driver_pin' => '1234',
                    'verification_method' => 'qr',
                ])->assertOk()
                    ->assertJsonPath('is_idempotent_replay', true);

                $this->withToken($token)->postJson('/api/v1/fueling/confirm', [
                    'idempotency_key' => 'worker-app-qr-0',
                    'vehicle_id' => $vehicle->id,
                    'fuel_type_id' => $vehicle->fuel_type_id,
                    'liters' => 11,
                    'driver_id' => $driverId,
                    'driver_pin' => '1234',
                    'verification_method' => 'qr',
                ])->assertStatus(409)
                    ->assertJsonPath('code', 'IDEMPOTENCY_KEY_REUSED');
            }
        }
    }

    public function test_fueling_requires_a_fresh_gps_fix_inside_the_station_geofence(): void
    {
        $this->seed(DatabaseSeeder::class);

        $token = $this->postJson('/api/v1/auth/login', [
            'username' => 'worker',
            'password' => 'worker123',
        ])->assertOk()->json('token');

        $vehicle = Vehicle::with('fuelType')->firstOrFail();
        $driverId = $vehicle->whitelistedDrivers()->value('drivers.id');

        $this->withToken($token)->postJson('/api/v1/worker/shift/start', [
            'device_code' => 'POS-DEMO-001',
            'opening_cash' => 0,
        ])->assertOk();

        $basePayload = [
            'method' => 'manual',
            'vehicle_id' => $vehicle->id,
            'fuel_type_id' => $vehicle->fuel_type_id,
            'liters' => 5,
            'driver_id' => $driverId,
            'driver_pin' => '1234',
            'device_code' => 'POS-DEMO-001',
            'idempotency_key' => 'gps-required-test',
        ];

        $this->withToken($token)->postJson('/api/v1/fueling/verify-vehicle', [
            'method' => 'manual',
            'vehicle_id' => $vehicle->id,
            'device_code' => 'POS-DEMO-001',
        ])->assertStatus(422)
            ->assertJsonPath('code', 'GPS_LOCATION_REQUIRED');

        $this->withToken($token)->postJson('/api/v1/fueling/verify-vehicle', [
            'method' => 'manual',
            'vehicle_id' => $vehicle->id,
            'device_code' => 'POS-DEMO-001',
            'gps_lat' => 30.96068,
            'gps_lng' => 31.24435,
            'gps_captured_at' => $this->gpsCapturedAt() - 120001,
        ])->assertStatus(422)
            ->assertJsonPath('code', 'GPS_LOCATION_STALE');

        $outsideGps = [
            'gps_lat' => 30.02,
            'gps_lng' => 31.24435,
            'gps_captured_at' => $this->gpsCapturedAt(),
        ];
        $this->withToken($token)->postJson('/api/v1/fueling/verify-vehicle', [
            'method' => 'manual',
            'vehicle_id' => $vehicle->id,
            'device_code' => 'POS-DEMO-001',
            ...$outsideGps,
        ])->assertStatus(403)
            ->assertJsonPath('code', 'GEOFENCE_OUTSIDE');

        $this->withToken($token)->postJson('/api/v1/fueling/verify-vehicle', [
            'method' => 'manual',
            'vehicle_id' => $vehicle->id,
            'device_code' => 'POS-DEMO-001',
            'gps_lat' => 0,
            'gps_lng' => 0,
            'gps_captured_at' => $this->gpsCapturedAt(),
        ])->assertStatus(403)
            ->assertJsonPath('code', 'GEOFENCE_OUTSIDE');

        $balanceBefore = $vehicle->company()->value('balance');
        $this->withToken($token)->postJson('/api/v1/fueling/confirm', $basePayload)
            ->assertStatus(422)
            ->assertJsonPath('code', 'GPS_LOCATION_REQUIRED');

        $this->withToken($token)->postJson('/api/v1/fueling/confirm', [
            ...$basePayload,
            ...$outsideGps,
        ])->assertStatus(403)
            ->assertJsonPath('code', 'GEOFENCE_OUTSIDE');

        $this->assertSame((string) $balanceBefore, (string) $vehicle->company()->value('balance'));
        $this->assertDatabaseCount('fuel_transactions', 0);
        $this->assertDatabaseHas('pos_rejections', [
            'reason_code' => 'GPS_LOCATION_REQUIRED',
            'vehicle_id' => $vehicle->id,
        ]);
        $this->assertDatabaseHas('pos_rejections', [
            'reason_code' => 'GEOFENCE_OUTSIDE',
            'vehicle_id' => $vehicle->id,
        ]);
    }

    public function test_fueling_lists_only_whitelisted_drivers_for_vehicle_and_rechecks_quota(): void
    {
        $this->seed(DatabaseSeeder::class);

        $token = $this->postJson('/api/v1/auth/login', [
            'username' => 'worker',
            'password' => 'worker123',
        ])->assertOk()->json('token');

        $vehicle = Vehicle::with('fuelType')->firstOrFail();
        $assignedDriver = $vehicle->whitelistedDrivers()->firstOrFail();
        $secondDriver = Driver::create([
            'company_id' => $vehicle->company_id,
            'name' => 'سائق غير معين',
            'national_id' => 'TEST-UNASSIGNED',
            'phone' => null,
            'pin_hash' => Hash::make('1234'),
            'failed_attempts' => 0,
            'locked_until' => null,
            'status' => 'active',
        ]);
        $vehicle->daily_limit_liters = 10;
        $vehicle->save();

        $this->withToken($token)->postJson('/api/v1/worker/shift/start', [
            'device_code' => 'POS-DEMO-001',
            'opening_cash' => 0,
        ])->assertOk();

        $gps = [
            'gps_lat' => 30.96068,
            'gps_lng' => 31.24435,
            'gps_captured_at' => $this->gpsCapturedAt(),
        ];

        // 1. Only whitelisted driver appears for this vehicle
        $verification = $this->withToken($token)->postJson('/api/v1/fueling/verify-vehicle', [
            'method' => 'manual',
            'vehicle_id' => $vehicle->id,
            'device_code' => 'POS-DEMO-001',
            ...$gps,
        ])->assertOk()
            ->assertJsonCount(1, 'data.eligible_drivers')
            ->assertJsonPath('data.eligible_drivers.0.id', $assignedDriver->id);

        $payload = [
            'vehicle_id' => $vehicle->id,
            'fuel_type_id' => $vehicle->fuel_type_id,
            'liters' => 4,
            'driver_pin' => '1234',
            'verification_method' => 'manual',
            ...$gps,
        ];

        // 2. Unassigned driver is rejected at fueling confirm
        $this->withToken($token)->postJson('/api/v1/fueling/confirm', [
            ...$payload,
            'idempotency_key' => 'unassigned-driver-test',
            'driver_id' => $secondDriver->id,
        ])->assertStatus(403)
            ->assertJsonPath('code', 'DRIVER_VEHICLE_NOT_AUTHORIZED');

        // 3. Assign the second driver to the same vehicle (multiple drivers per vehicle)
        $adminToken = $this->postJson('/api/v1/auth/login', [
            'username' => 'admin',
            'password' => 'admin123',
        ])->assertOk()->json('token');

        $this->withToken($adminToken)->patchJson("/api/v1/super-admin/drivers/{$secondDriver->id}", [
            'whitelisted_vehicle_ids' => [$vehicle->id],
        ])->assertOk();

        $verificationAfter = $this->withToken($token)->postJson('/api/v1/fueling/verify-vehicle', [
            'method' => 'manual',
            'vehicle_id' => $vehicle->id,
            'device_code' => 'POS-DEMO-001',
            ...$gps,
        ])->assertOk()
            ->assertJsonCount(2, 'data.eligible_drivers');
        $this->assertEqualsCanonicalizing(
            [$assignedDriver->id, $secondDriver->id],
            array_column($verificationAfter->json('data.eligible_drivers'), 'id')
        );

        // 4. Newly assigned driver can fuel within daily quota
        $this->withToken($token)->postJson('/api/v1/fueling/confirm', [
            ...$payload,
            'idempotency_key' => 'second-assigned-driver-test',
            'driver_id' => $secondDriver->id,
        ])->assertOk()
            ->assertJsonPath('transaction.driver_name', 'سائق غير معين');

        // 5. Daily quota is still enforced across both drivers on the vehicle
        $this->withToken($token)->postJson('/api/v1/fueling/confirm', [
            ...$payload,
            'idempotency_key' => 'daily-limit-test',
            'liters' => 7,
            'driver_id' => $assignedDriver->id,
        ])->assertStatus(403)
            ->assertJsonPath('code', 'DAILY_LIMIT_EXCEEDED');

        $this->assertDatabaseCount('fuel_transactions', 1);
        $this->assertDatabaseHas('fuel_transactions', [
            'idempotency_key' => 'second-assigned-driver-test',
            'driver_id' => $secondDriver->id,
        ]);
        $this->assertDatabaseHas('pos_rejections', [
            'reason_code' => 'DRIVER_VEHICLE_NOT_AUTHORIZED',
            'vehicle_id' => $vehicle->id,
        ]);
        $this->assertDatabaseHas('pos_rejections', [
            'reason_code' => 'DAILY_LIMIT_EXCEEDED',
            'vehicle_id' => $vehicle->id,
            'driver_id' => $assignedDriver->id,
        ]);
    }

    private function gpsCapturedAt(): int
    {
        return (int) floor(microtime(true) * 1000);
    }
}
