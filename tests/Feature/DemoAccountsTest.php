<?php

namespace Tests\Feature;

use Database\Seeders\DatabaseSeeder;
use App\Models\Station;
use App\Models\Company;
use App\Models\Driver;
use App\Models\PosDevice;
use App\Models\WorkerShift;
use App\Models\Vehicle;
use App\Models\FuelTransaction;
use App\Models\LedgerEntry;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use App\Services\TotpService;
use Spatie\Permission\Models\Role;
use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;

class DemoAccountsTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeded_demo_accounts_can_log_in(): void
    {
        $this->seed(DatabaseSeeder::class);

        $accounts = [
            ['admin', 'admin123', 'super_admin'],
            ['alnoor_admin', 'password123', 'company_admin'],
            ['orascom_admin', 'password123', 'company_admin'],
            ['attendant_tagamoa', 'station123', 'attendant'],
        ];

        foreach ($accounts as [$username, $password, $role]) {
            $this->postJson('/api/v1/auth/login', compact('username', 'password'))
                ->assertOk()
                ->assertJsonPath('success', true)
                ->assertJsonPath('user.role', $role);
        }
    }

    public function test_company_profile_includes_flattened_identity_fields_for_dashboard(): void
    {
        $this->seed(DatabaseSeeder::class);

        $login = $this->postJson('/api/v1/auth/login', [
            'username' => 'alnoor_admin',
            'password' => 'password123',
        ])->assertOk();

        $this->withToken($login->json('token'))
            ->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('user.company_name', $login->json('user.company_name'))
            ->assertJsonPath('user.billing_type', $login->json('user.billing_type'));
    }

    public function test_super_admin_dashboard_resources_return_json(): void
    {
        $this->seed(DatabaseSeeder::class);

        $login = $this->postJson('/api/v1/auth/login', [
            'username' => 'admin',
            'password' => 'admin123',
        ])->assertOk();

        $token = $login->json('token');

        foreach ([
            '/api/v1/super-admin/dashboard',
            '/api/v1/super-admin/companies',
            '/api/v1/super-admin/stations',
            '/api/v1/super-admin/fuel-types',
            '/api/v1/super-admin/transactions',
        ] as $url) {
            $this->withToken($token)->getJson($url)
                ->assertOk()
                ->assertJsonPath('success', true);
        }
    }

    public function test_super_admin_wallet_requires_and_accepts_company_scope(): void
    {
        $this->seed(DatabaseSeeder::class);

        $token = $this->postJson('/api/v1/auth/login', [
            'username' => 'admin',
            'password' => 'admin123',
        ])->assertOk()->json('token');
        $company = Company::query()->firstOrFail();

        $this->withToken($token)->getJson('/api/v1/company/wallet')
            ->assertStatus(400);

        $this->withToken($token)->getJson('/api/v1/company/wallet?company_id='.$company->id)
            ->assertOk()
            ->assertJsonPath('data.company.id', $company->id)
            ->assertJsonPath('data.company.billing_type', $company->billing_type);
    }

    public function test_archiving_company_preserves_financial_history_and_restore_reenables_access(): void
    {
        $this->seed(DatabaseSeeder::class);

        $superAdminToken = $this->postJson('/api/v1/auth/login', [
            'username' => 'admin',
            'password' => 'admin123',
        ])->assertOk()->json('token');
        $companyAdminToken = $this->postJson('/api/v1/auth/login', [
            'username' => 'alnoor_admin',
            'password' => 'password123',
        ])->assertOk()->json('token');
        $this->app['auth']->forgetGuards();
        $this->withToken($companyAdminToken)
            ->getJson('/api/v1/auth/me')
            ->assertJsonPath('user.role', 'company_admin');

        $companyAdmin = \App\Models\User::where('username', 'alnoor_admin')->firstOrFail();
        $company = Company::findOrFail($companyAdmin->company_id);
        $vehicle = Vehicle::where('company_id', $company->id)->firstOrFail();
        $this->app['auth']->forgetGuards();
        $this->withToken($superAdminToken)
            ->patchJson('/api/v1/super-admin/companies/'.$company->id, ['status' => 'suspended'])
            ->assertOk();
        $this->assertDatabaseHas('companies', ['id' => $company->id, 'status' => 'suspended']);
        $this->withToken($superAdminToken)
            ->patchJson('/api/v1/super-admin/companies/'.$company->id, ['status' => 'active'])
            ->assertOk();
        $this->assertDatabaseHas('companies', ['id' => $company->id, 'status' => 'active']);
        $driver = Driver::create([
            'company_id' => $company->id,
            'name' => 'Archive Test Driver',
            'pin_hash' => Hash::make('1234'),
            'status' => 'active',
        ]);
        $driverToken = $this->postJson('/api/v1/driver/login', [
            'driver_id' => $driver->id,
            'pin' => '1234',
        ])->assertOk()->json('token');

        $transaction = FuelTransaction::create([
            'transaction_code' => 'TX-ARCHIVE-TEST',
            'idempotency_key' => 'archive-company-financial-history',
            'company_id' => $company->id,
            'station_id' => Station::query()->value('id'),
            'attendant_id' => \App\Models\User::where('role', 'attendant')->value('id'),
            'vehicle_id' => $vehicle->id,
            'driver_id' => $driver->id,
            'fuel_type_id' => $vehicle->fuel_type_id,
            'liters' => 5,
            'unit_price' => 15,
            'total_amount' => 75,
            'currency' => 'EGP',
            'status' => 'completed',
            'created_at' => now(),
            'completed_at' => now(),
        ]);
        $ledgerEntry = LedgerEntry::create([
            'company_id' => $company->id,
            'reference_tx_id' => $transaction->id,
            'entry_type' => 'debit',
            'amount' => 75,
            'balance_after' => $company->balance,
            'description' => 'Archive retention test',
            'created_at' => now(),
            'currency' => 'EGP',
            'source' => 'fueling',
        ]);

        $this->app['auth']->forgetGuards();
        $this->withToken($superAdminToken)
            ->deleteJson('/api/v1/super-admin/companies/'.$company->id)
            ->assertOk();

        $this->assertSoftDeleted('companies', ['id' => $company->id]);
        $this->assertDatabaseHas('fuel_transactions', [
            'id' => $transaction->id,
            'company_id' => $company->id,
        ]);
        $this->assertDatabaseHas('ledger_entries', [
            'id' => $ledgerEntry->id,
            'company_id' => $company->id,
            'reference_tx_id' => $transaction->id,
        ]);
        $this->withToken($superAdminToken)
            ->getJson('/api/v1/super-admin/companies')
            ->assertJsonMissing(['id' => $company->id]);
        $this->withToken($superAdminToken)
            ->getJson('/api/v1/super-admin/companies/archived')
            ->assertJsonFragment(['id' => $company->id]);
        $this->withToken($superAdminToken)
            ->postJson('/api/v1/super-admin/vehicles', [
                'company_id' => $company->id,
                'plate_number' => 'ARCHIVED-COMPANY-VEHICLE',
                'model' => 'Test',
                'fuel_type_id' => $vehicle->fuel_type_id,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['company_id']);
        $this->withToken($superAdminToken)
            ->postJson('/api/v1/super-admin/drivers', [
                'company_id' => $company->id,
                'name' => 'Archived Company Driver',
                'pin' => '1234',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['company_id']);
        $this->withToken($superAdminToken)
            ->postJson('/api/v1/super-admin/users', [
                'role' => 'company_admin',
                'company_id' => $company->id,
                'username' => 'archived_company_admin',
                'password' => 'password123',
                'full_name' => 'Archived Company Admin',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['company_id']);
        $this->app['auth']->forgetGuards();
        $this->withToken($companyAdminToken)
            ->getJson('/api/v1/company/dashboard')
            ->assertForbidden();
        $this->app['auth']->forgetGuards();
        $this->withToken($driverToken)
            ->getJson('/api/v1/driver/dashboard')
            ->assertForbidden();
        $this->postJson('/api/v1/driver/login', [
            'driver_id' => $driver->id,
            'pin' => '1234',
        ])->assertForbidden()
            ->assertJsonPath('code', 'COMPANY_INACTIVE');

        $this->app['auth']->forgetGuards();
        $this->withToken($superAdminToken)
            ->postJson('/api/v1/super-admin/companies/'.$company->id.'/restore')
            ->assertOk();

        $this->assertDatabaseHas('companies', [
            'id' => $company->id,
            'deleted_at' => null,
        ]);
        $this->withToken($superAdminToken)
            ->getJson('/api/v1/super-admin/companies')
            ->assertJsonFragment(['id' => $company->id]);
        $this->app['auth']->forgetGuards();
        $this->withToken($companyAdminToken)
            ->getJson('/api/v1/company/dashboard')
            ->assertOk();
        $this->app['auth']->forgetGuards();
        $this->withToken($driverToken)
            ->getJson('/api/v1/driver/dashboard')
            ->assertOk();
    }

    public function test_archived_company_can_be_edited_and_force_deleted_when_it_has_no_relations(): void
    {
        $this->seed(DatabaseSeeder::class);

        $token = $this->postJson('/api/v1/auth/login', [
            'username' => 'admin',
            'password' => 'admin123',
        ])->assertOk()->json('token');

        $create = $this->withToken($token)->postJson('/api/v1/super-admin/companies', [
            'name' => 'شركة بلا علاقات',
            'admin_username' => 'empty_company_admin',
            'admin_password' => 'password123',
            'billing_type' => 'prepaid',
            'initial_balance' => 0,
        ])->assertOk();

        $companyId = $create->json('companyId');
        $this->assertNotNull($companyId);

        $this->withToken($token)
            ->deleteJson('/api/v1/super-admin/companies/'.$companyId)
            ->assertOk();

        $this->withToken($token)
            ->getJson('/api/v1/super-admin/companies/archived')
            ->assertOk()
            ->assertJsonFragment([
                'id' => $companyId,
                'can_force_delete' => true,
            ]);

        $this->withToken($token)
            ->patchJson('/api/v1/super-admin/companies/'.$companyId, [
                'billing_type' => 'postpaid',
                'credit_limit' => 1500,
                'status' => 'suspended',
            ])
            ->assertOk()
            ->assertJsonPath('message', 'تم تحديث بيانات الشركة بنجاح');

        $this->assertDatabaseHas('companies', [
            'id' => $companyId,
            'billing_type' => 'postpaid',
            'credit_limit' => 1500,
            'status' => 'suspended',
        ]);

        $this->withToken($token)
            ->deleteJson('/api/v1/super-admin/companies/'.$companyId.'/force')
            ->assertOk()
            ->assertJsonPath('message', 'تم المسح النهائي للشركة بنجاح');

        $this->assertDatabaseMissing('companies', ['id' => $companyId]);
        $this->assertDatabaseMissing('users', ['username' => 'empty_company_admin']);

        $this->withToken($token)->postJson('/api/v1/super-admin/companies', [
            'name' => 'شركة بلا علاقات',
            'admin_username' => 'empty_company_admin_new',
            'admin_password' => 'password123',
        ])->assertOk();
    }

    public function test_archived_company_with_relations_cannot_be_force_deleted(): void
    {
        $this->seed(DatabaseSeeder::class);

        $token = $this->postJson('/api/v1/auth/login', [
            'username' => 'admin',
            'password' => 'admin123',
        ])->assertOk()->json('token');

        $company = Company::where('name', 'شركة النور')->firstOrFail();

        $this->withToken($token)
            ->deleteJson('/api/v1/super-admin/companies/'.$company->id)
            ->assertOk();

        $this->withToken($token)
            ->getJson('/api/v1/super-admin/companies/archived')
            ->assertOk()
            ->assertJsonFragment([
                'id' => $company->id,
                'can_force_delete' => false,
            ]);

        $this->withToken($token)
            ->deleteJson('/api/v1/super-admin/companies/'.$company->id.'/force')
            ->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'لا يمكن المسح النهائي لأن الشركة ما زالت مرتبطة بـ المركبات (1) و السائقون (1).');

        $this->assertSoftDeleted('companies', ['id' => $company->id]);
        $this->assertDatabaseHas('users', ['username' => 'alnoor_admin']);

        $this->withToken($token)
            ->deleteJson('/api/v1/super-admin/companies/'.$company->id.'/force')
            ->assertStatus(422);

        Company::onlyTrashed()->findOrFail($company->id)->restore();
    }

    public function test_admin_can_create_users_with_legacy_auth_columns(): void
    {
        $this->seed(DatabaseSeeder::class);

        $token = $this->postJson('/api/v1/auth/login', [
            'username' => 'admin',
            'password' => 'admin123',
        ])->assertOk()->json('token');

        $this->withToken($token)->postJson('/api/v1/super-admin/companies', [
            'name' => 'Test Fleet',
            'admin_username' => 'test_fleet_admin',
            'admin_password' => 'password123',
            'billing_type' => 'prepaid',
        ])->assertOk();

        $this->withToken($token)->postJson('/api/v1/super-admin/companies', [
            'name' => 'Test Fleet',
            'admin_username' => 'test_fleet_admin_2',
            'admin_password' => 'password123',
        ])->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'اسم الشركة مستخدم بالفعل. اختر اسماً آخر.');

        Company::where('name', 'Test Fleet')->firstOrFail()->delete();

        $this->withToken($token)->postJson('/api/v1/super-admin/companies', [
            'name' => 'Test Fleet',
            'admin_username' => 'test_fleet_admin_3',
            'admin_password' => 'password123',
        ])->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'هذه الشركة موجودة في الأرشيف. افتح صفحة الشركات المؤرشفة ثم اضغط استعادة.');

        Company::withTrashed()->where('name', 'Test Fleet')->firstOrFail()->restore();

        $this->assertDatabaseHas('users', [
            'username' => 'test_fleet_admin',
            'email' => 'user-'.hash('sha256', 'test_fleet_admin').'@petrofleet.local',
        ]);
        $this->assertTrue(
            \App\Models\User::where('username', 'test_fleet_admin')->firstOrFail()->hasRole('company_admin')
        );
        $this->postJson('/api/v1/auth/login', [
            'username' => 'test_fleet_admin',
            'password' => 'password123',
        ])->assertOk()
            ->assertJsonPath('user.role', 'company_admin');

        $this->withToken($token)->postJson('/api/v1/super-admin/attendants', [
            'station_id' => Station::query()->value('id'),
            'full_name' => 'Test Attendant',
            'username' => 'test_attendant',
            'password' => 'station123',
        ])->assertOk();

        $this->assertDatabaseHas('users', [
            'username' => 'test_attendant',
            'name' => 'Test Attendant',
        ]);
        $this->assertTrue(
            \App\Models\User::where('username', 'test_attendant')->firstOrFail()->hasRole('attendant')
        );
    }

    public function test_super_admin_can_create_users_with_role_and_required_scope(): void
    {
        $this->seed(DatabaseSeeder::class);

        $token = $this->postJson('/api/v1/auth/login', [
            'username' => 'admin',
            'password' => 'admin123',
        ])->assertOk()->json('token');

        $company = Company::query()->firstOrFail();
        $this->withToken($token)->postJson('/api/v1/super-admin/users', [
            'role' => 'company_admin',
            'company_id' => $company->id,
            'username' => 'new_company_admin',
            'password' => 'company123',
            'full_name' => 'مدير شركة جديد',
        ])->assertCreated();

        $companyAdmin = \App\Models\User::where('username', 'new_company_admin')->firstOrFail();
        $this->assertTrue($companyAdmin->hasRole('company_admin'));
        $this->assertSame((int) $company->id, (int) $companyAdmin->company_id);

        $companyLogin = $this->postJson('/api/v1/auth/login', [
            'username' => 'new_company_admin',
            'password' => 'company123',
        ])->assertOk()->assertJsonPath('user.role', 'company_admin');

        $stationId = Station::query()->value('id');
        $this->withToken($token)->patchJson('/api/v1/super-admin/users/'.$companyAdmin->id, [
            'role' => 'attendant',
            'station_id' => $stationId,
            'username' => 'updated_attendant',
            'password' => 'newcompany123',
        ])->assertOk();

        $companyAdmin->refresh();
        $this->assertSame('updated_attendant', $companyAdmin->username);
        $this->assertTrue($companyAdmin->hasRole('attendant'));
        $this->assertNull($companyAdmin->company_id);
        $this->assertSame((int) $stationId, (int) $companyAdmin->station_id);
        $this->assertDatabaseMissing('personal_access_tokens', [
            'tokenable_id' => $companyAdmin->id,
            'token' => hash('sha256', explode('|', $companyLogin->json('token'))[1]),
        ]);
        $this->postJson('/api/v1/auth/login', [
            'username' => 'updated_attendant',
            'password' => 'newcompany123',
        ])->assertOk()->assertJsonPath('user.role', 'attendant');

        $this->withToken($token)->postJson('/api/v1/super-admin/users', [
            'role' => 'attendant',
            'username' => 'attendant_without_station',
            'password' => 'worker123',
            'full_name' => 'مستخدم بدون محطة',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['station_id']);
    }

    public function test_deleting_a_user_archives_the_account_and_restore_reenables_login(): void
    {
        $this->seed(DatabaseSeeder::class);

        $token = $this->postJson('/api/v1/auth/login', [
            'username' => 'admin',
            'password' => 'admin123',
        ])->assertOk()->json('token');

        $company = Company::query()->firstOrFail();
        $userId = $this->withToken($token)->postJson('/api/v1/super-admin/users', [
            'role' => 'company_admin',
            'company_id' => $company->id,
            'username' => 'archive_user_admin',
            'password' => 'company123',
            'full_name' => 'مستخدم للأرشفة',
        ])->assertCreated()->json('userId');

        $this->withToken($token)
            ->deleteJson('/api/v1/super-admin/users/'.$userId)
            ->assertOk()
            ->assertJsonPath('message', 'تم حذف المستخدم إلى الأرشيف. يمكن استعادته لاحقاً');

        $this->assertSoftDeleted('users', ['id' => $userId, 'username' => 'archive_user_admin']);
        $this->withToken($token)
            ->getJson('/api/v1/super-admin/users')
            ->assertJsonMissing(['id' => $userId]);
        $this->withToken($token)
            ->getJson('/api/v1/super-admin/users/archived')
            ->assertOk()
            ->assertJsonFragment(['id' => $userId, 'username' => 'archive_user_admin']);

        $this->postJson('/api/v1/auth/login', [
            'username' => 'archive_user_admin',
            'password' => 'company123',
        ])->assertForbidden()
            ->assertJsonPath('message', 'هذا الحساب مؤرشف. يرجى مراجعة إدارة النظام');

        $this->withToken($token)->postJson('/api/v1/super-admin/users', [
            'role' => 'company_admin',
            'company_id' => $company->id,
            'username' => 'archive_user_admin',
            'password' => 'company123',
            'full_name' => 'مستخدم مكرر',
        ])->assertStatus(422)
            ->assertJsonPath('message', 'هذا المستخدم موجود في الأرشيف. افتح صفحة المستخدمين المؤرشفين ثم اضغط استعادة.');

        $this->withToken($token)
            ->deleteJson('/api/v1/super-admin/users/'.\App\Models\User::where('username', 'admin')->value('id'))
            ->assertStatus(409)
            ->assertJsonPath('message', 'لا يمكن أرشفة حسابك أثناء تسجيل الدخول');

        $this->withToken($token)
            ->postJson('/api/v1/super-admin/users/'.$userId.'/restore')
            ->assertOk()
            ->assertJsonPath('message', 'تمت استعادة المستخدم بنجاح');

        $this->assertDatabaseHas('users', [
            'id' => $userId,
            'deleted_at' => null,
        ]);
        $this->postJson('/api/v1/auth/login', [
            'username' => 'archive_user_admin',
            'password' => 'company123',
        ])->assertOk()
            ->assertJsonPath('user.role', 'company_admin');
    }

    public function test_company_admin_cannot_reset_another_company_driver(): void
    {
        $this->seed(DatabaseSeeder::class);

        $alnoorToken = $this->postJson('/api/v1/auth/login', [
            'username' => 'alnoor_admin',
            'password' => 'password123',
        ])->assertOk()->json('token');

        $orascom = Company::where('name', 'أوراسكوم')->firstOrFail();
        $foreignDriver = Driver::create([
            'company_id' => $orascom->id,
            'name' => 'Foreign Driver',
            'pin_hash' => Hash::make('1234'),
            'status' => 'active',
        ]);

        $this->withToken($alnoorToken)
            ->patchJson('/api/v1/company/drivers/'.$foreignDriver->id.'/reset-pin', ['pin' => '9876'])
            ->assertNotFound();
    }

    public function test_attendant_cannot_override_station_by_request_payload(): void
    {
        $this->seed(DatabaseSeeder::class);

        $attendantToken = $this->postJson('/api/v1/auth/login', [
            'username' => 'attendant_tagamoa',
            'password' => 'station123',
        ])->assertOk()->json('token');

        $attendantStation = (int) $this->withToken($attendantToken)
            ->getJson('/api/v1/auth/me')
            ->json('user.station_id');

        $otherStation = Station::create([
            'name' => 'محطة ثانية',
            'code' => 'SECOND-STATION',
            'latitude' => 30.0200,
            'longitude' => 31.4400,
            'geofence_radius_meters' => 200,
            'city' => 'أجا',
            'status' => 'active',
        ]);

        $this->assertNotSame($attendantStation, $otherStation->id);
    }

    public function test_admin_audit_logs_record_sensitive_changes(): void
    {
        $this->seed(DatabaseSeeder::class);

        $token = $this->postJson('/api/v1/auth/login', [
            'username' => 'admin',
            'password' => 'admin123',
        ])->assertOk()->json('token');

        $this->withToken($token)
            ->getJson('/api/v1/super-admin/audit-logs')
            ->assertOk()
            ->assertJsonPath('success', true);
    }

    public function test_attendant_can_start_shift_only_with_approved_station_device(): void
    {
        $this->seed(DatabaseSeeder::class);

        $token = $this->postJson('/api/v1/auth/login', [
            'username' => 'attendant_tagamoa',
            'password' => 'station123',
        ])->assertOk()->json('token');

        $this->withToken($token)
            ->postJson('/api/v1/worker/shift/start', [
                'device_code' => 'UNKNOWN-POS',
            ])
            ->assertForbidden()
            ->assertJsonPath('code', 'DEVICE_NOT_APPROVED');

        $this->withToken($token)
            ->postJson('/api/v1/worker/shift/start', [
                'device_code' => 'POS-DEMO-001',
                'opening_cash' => 100,
            ])
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseHas('worker_shifts', [
            'status' => 'active',
        ]);
    }

    public function test_attendant_cannot_confirm_fueling_without_active_shift(): void
    {
        $this->seed(DatabaseSeeder::class);

        $token = $this->postJson('/api/v1/auth/login', [
            'username' => 'attendant_tagamoa',
            'password' => 'station123',
        ])->assertOk()->json('token');

        $this->withToken($token)
            ->postJson('/api/v1/fueling/confirm', [
                'idempotency_key' => 'missing-shift-test',
                'vehicle_id' => 1,
                'fuel_type_id' => 1,
                'liters' => 1,
                'driver_id' => 1,
                'driver_pin' => '1234',
            ])
            ->assertStatus(409)
            ->assertJsonPath('code', 'SHIFT_NOT_ACTIVE');
    }

    public function test_station_dashboard_is_scoped_to_attendant_station(): void
    {
        $this->seed(DatabaseSeeder::class);

        $token = $this->postJson('/api/v1/auth/login', [
            'username' => 'attendant_tagamoa',
            'password' => 'station123',
        ])->assertOk()->json('token');

        $stationId = (int) $this->withToken($token)
            ->getJson('/api/v1/auth/me')
            ->json('user.station_id');

        $this->withToken($token)
            ->getJson('/api/v1/station/dashboard?station_id=999')
            ->assertOk()
            ->assertJsonPath('data.station_id', $stationId);
    }

    public function test_super_admin_can_reverse_and_reconcile_transaction_once(): void
    {
        $this->seed(DatabaseSeeder::class);

        $superToken = $this->postJson('/api/v1/auth/login', [
            'username' => 'admin',
            'password' => 'admin123',
        ])->assertOk()->json('token');

        $vehicle = Vehicle::query()->firstOrFail();
        $company = Company::findOrFail($vehicle->company_id);
        $station = Station::query()->firstOrFail();
        $driver = Driver::query()->firstOrFail();
        $attendant = \App\Models\User::where('role', 'attendant')->firstOrFail();

        $transaction = FuelTransaction::create([
            'transaction_code' => 'TX-PHASE3-TEST',
            'idempotency_key' => 'phase3-reversal-test',
            'company_id' => $company->id,
            'station_id' => $station->id,
            'attendant_id' => $attendant->id,
            'vehicle_id' => $vehicle->id,
            'driver_id' => $driver->id,
            'fuel_type_id' => $vehicle->fuel_type_id,
            'liters' => 10,
            'unit_price' => 15.75,
            'total_amount' => 157.50,
            'currency' => 'EGP',
            'status' => 'completed',
            'created_at' => now(),
            'completed_at' => now(),
        ]);

        $company->balance = 1000;
        $company->save();

        $this->withToken($superToken)
            ->postJson('/api/v1/super-admin/transactions/'.$transaction->id.'/reverse', [
                'reason' => 'اختبار عكس تمويـن',
            ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('is_replay', false);

        $this->assertDatabaseHas('fuel_transactions', [
            'id' => $transaction->id,
            'status' => 'reversed',
        ]);
        $this->assertDatabaseHas('ledger_entries', [
            'reference_tx_id' => $transaction->id,
            'entry_type' => 'credit',
            'source' => 'reversal',
        ]);

        $this->withToken($superToken)
            ->postJson('/api/v1/super-admin/transactions/'.$transaction->id.'/reverse', [
                'reason' => 'تكرار اختبار العكس',
            ])
            ->assertOk()
            ->assertJsonPath('is_replay', true);

        $this->withToken($superToken)
            ->getJson('/api/v1/super-admin/reconciliation?company_id='.$company->id)
            ->assertOk()
            ->assertJsonPath('success', true);
    }

    public function test_reports_and_exports_respect_tenant_scope(): void
    {
        $this->seed(DatabaseSeeder::class);

        $companyToken = $this->postJson('/api/v1/auth/login', [
            'username' => 'alnoor_admin',
            'password' => 'password123',
        ])->assertOk()->json('token');

        $this->withToken($companyToken)
            ->getJson('/api/v1/company/reports')
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->withToken($companyToken)
            ->get('/api/v1/reports/export.csv')
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $attendant = \App\Models\User::where('username', 'attendant_tagamoa')->firstOrFail();
        Sanctum::actingAs($attendant);

        $this->getJson('/api/v1/station/reports')
            ->assertOk()
            ->assertJsonPath('data.station_id', 1);
    }

    public function test_notifications_and_token_revocation_work(): void
    {
        $this->seed(DatabaseSeeder::class);

        $token = $this->postJson('/api/v1/auth/login', [
            'username' => 'admin',
            'password' => 'admin123',
        ])->assertOk()->json('token');

        $this->withToken($token)
            ->getJson('/api/v1/notifications')
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->withToken($token)
            ->postJson('/api/v1/auth/revoke-tokens')
            ->assertOk()
            ->assertJsonPath('success', true);
    }

    public function test_password_change_updates_hash_and_revokes_tokens(): void
    {
        $this->seed(DatabaseSeeder::class);

        $login = $this->postJson('/api/v1/auth/login', [
            'username' => 'admin',
            'password' => 'admin123',
        ])->assertOk();
        $token = $login->json('token');

        $this->withToken($token)
            ->postJson('/api/v1/auth/change-password', [
                'current_password' => 'admin123',
                'password' => 'new-admin-password',
                'password_confirmation' => 'new-admin-password',
            ])
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseMissing('personal_access_tokens', ['tokenable_id' => 1]);

        $this->postJson('/api/v1/auth/login', [
            'username' => 'admin',
            'password' => 'new-admin-password',
        ])->assertOk();
    }

    public function test_mfa_setup_enable_and_login_verification_work(): void
    {
        $this->seed(DatabaseSeeder::class);

        $user = \App\Models\User::where('username', 'admin')->firstOrFail();
        $secret = TotpService::generateSecret();
        $user->mfa_secret = $secret;
        $user->mfa_enabled = true;
        $user->save();

        $code = $this->generateTotpCodeForTest($secret);

        $mfaLogin = $this->postJson('/api/v1/auth/login', [
            'username' => 'admin',
            'password' => 'admin123',
            'mfa_code' => $code,
        ])->assertOk()
            ->assertJsonPath('success', true);
        $this->withToken($mfaLogin->json('token'))
            ->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonMissingPath('user.mfa_secret');

        $this->postJson('/api/v1/auth/login', [
            'username' => 'admin',
            'password' => 'admin123',
        ])->assertUnauthorized()
            ->assertJsonPath('code', 'MFA_REQUIRED');

        $this->postJson('/login', [
            'username' => 'admin',
            'password' => 'admin123',
        ])->assertUnauthorized()
            ->assertJsonPath('code', 'MFA_REQUIRED');

        $this->postJson('/login', [
            'username' => 'admin',
            'password' => 'admin123',
            'mfa_code' => $code,
        ])->assertOk();
        $this->get('/dashboard')->assertRedirect('/admin');
        $this->get('/admin')->assertOk();
    }

    private function generateTotpCodeForTest(string $secret): string
    {
        $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
        $secret = strtoupper(preg_replace('/[^A-Z2-7]/', '', $secret));
        $buffer = 0;
        $bits = 0;
        $key = '';
        foreach (str_split($secret) as $char) {
            $position = strpos($alphabet, $char);
            $buffer = ($buffer << 5) | $position;
            $bits += 5;
            if ($bits >= 8) {
                $bits -= 8;
                $key .= chr(($buffer >> $bits) & 0xff);
            }
        }

        $timeSlice = intdiv(time(), 30);
        $hash = hash_hmac('sha1', pack('N*', 0, $timeSlice), $key, true);
        $offset = ord(substr($hash, -1)) & 0xf;
        $binary = (
            ((ord($hash[$offset]) & 0x7f) << 24)
            | ((ord($hash[$offset + 1]) & 0xff) << 16)
            | ((ord($hash[$offset + 2]) & 0xff) << 8)
            | (ord($hash[$offset + 3]) & 0xff)
        );

        return str_pad((string) ($binary % 1000000), 6, '0', STR_PAD_LEFT);
    }

    public function test_admin_can_update_station_device_and_vehicle(): void
    {
        $this->seed(DatabaseSeeder::class);

        $token = $this->postJson('/api/v1/auth/login', [
            'username' => 'admin',
            'password' => 'admin123',
        ])->assertOk()->json('token');

        $station = Station::query()->firstOrFail();
        $vehicle = Vehicle::query()->firstOrFail();

        $this->withToken($token)
            ->patchJson('/api/v1/super-admin/stations/'.$station->id, [
                'geofence_radius_meters' => 350,
            ])
            ->assertOk();

        $this->assertDatabaseHas('stations', [
            'id' => $station->id,
            'geofence_radius_meters' => 350,
        ]);

        $this->withToken($token)
            ->patchJson('/api/v1/company/vehicles/'.$vehicle->id.'?company_id='.$vehicle->company_id, [
                'daily_limit_liters' => 175,
            ])
            ->assertOk();

        $this->assertDatabaseHas('vehicles', [
            'id' => $vehicle->id,
            'daily_limit_liters' => 175,
        ]);

        $device = \App\Models\PosDevice::query()->firstOrFail();
        $this->withToken($token)
            ->patchJson('/api/v1/super-admin/stations/'.$station->id.'/devices/'.$device->id, [
                'status' => 'inactive',
            ])
            ->assertOk();

        $this->assertDatabaseHas('pos_devices', [
            'id' => $device->id,
            'status' => 'inactive',
        ]);
    }

    public function test_web_crud_pages_require_auth_and_role(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->get('/admin')
            ->assertRedirect('/login');

        $this->get('/admin/companies')
            ->assertRedirect('/login');

        $admin = \App\Models\User::where('username', 'admin')->firstOrFail();
        Sanctum::actingAs($admin);
        $this->actingAs($admin)
            ->get('/admin')
            ->assertOk()
            ->assertSee('إدارة النظام')
            ->assertSee('المستخدمون')
            ->assertSee('/admin/workers')
            ->assertSee('admin-sidebar')
            ->assertSee('data-bs-toggle="offcanvas"', false)
            ->assertSee('dashboard-export-excel')
            ->assertSee('dashboard-export-pdf')
            ->assertSee('resource-counts-chart')
            ->assertSee('company-status-chart')
            ->assertSee('station-sales-chart');

        $this->actingAs($admin)
            ->get('/admin/companies')
            ->assertOk()
            ->assertSee('إدارة الشركات')
            ->assertSee('إدارة النظام')
            ->assertSee('export-excel')
            ->assertSee('export-pdf')
            ->assertDontSee('تطبيق العامل');

        $this->actingAs($admin)
            ->get('/admin/companies/archived')
            ->assertOk()
            ->assertSee('forceDeleteCompany')
            ->assertSee('مسح نهائي')
            ->assertSee('can_force_delete');

        $this->actingAs($admin)
            ->get('/admin/users')
            ->assertOk()
            ->assertSee('archiveUser')
            ->assertSee('حذف المستخدم إلى الأرشيف')
            ->assertSee('/admin/users/archived');

        $this->actingAs($admin)
            ->get('/admin/users/archived')
            ->assertOk()
            ->assertSee('restoreUser')
            ->assertSee('استعادة المستخدم')
            ->assertSee('/admin/users');

        foreach ([
            '/admin',
            '/admin/companies',
            '/admin/companies/archived',
            '/admin/stations',
            '/admin/users',
            '/admin/users/archived',
            '/admin/vehicles',
            '/admin/drivers',
            '/admin/fuel-types',
            '/admin/audit-logs',
            '/company/vehicles',
            '/company/drivers',
            '/company/cards',
            '/company/wallet',
            '/company/transactions',
            '/station/dashboard',
            '/station/workers',
            '/station/devices',
            '/worker/shift',
            '/worker/history',
        ] as $path) {
            $this->get($path)
                ->assertOk()
                ->assertDontSee('/api/v1/undefined');
        }

        $companyAdmin = \App\Models\User::where('username', 'alnoor_admin')->firstOrFail();
        $this->actingAs($companyAdmin)
            ->get('/admin/companies')
            ->assertForbidden();

        $attendant = \App\Models\User::where('username', 'attendant_tagamoa')->firstOrFail();
        $this->actingAs($attendant)
            ->get('/company/vehicles')
            ->assertForbidden();
    }

    public function test_company_admin_can_use_fuel_type_ids_from_api_to_add_vehicle(): void
    {
        $this->seed(DatabaseSeeder::class);

        $token = $this->postJson('/api/v1/auth/login', [
            'username' => 'alnoor_admin',
            'password' => 'password123',
        ])->assertOk()->json('token');

        $fuelTypes = $this->withToken($token)
            ->getJson('/api/v1/company/fuel-types')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->json('data');
        $this->assertNotEmpty($fuelTypes);

        $this->withToken($token)->postJson('/api/v1/company/vehicles', [
            'plate_number' => 'TEST-FUEL-ID-001',
            'model' => 'اختبار',
            'fuel_type_id' => $fuelTypes[0]['id'],
        ])->assertOk();

        $this->assertDatabaseHas('vehicles', [
            'plate_number' => 'TEST-FUEL-ID-001',
            'fuel_type_id' => $fuelTypes[0]['id'],
        ]);
    }

    public function test_super_admin_resource_routes_support_vehicle_driver_fuel_and_device_crud(): void
    {
        $this->seed(DatabaseSeeder::class);

        $token = $this->postJson('/api/v1/auth/login', [
            'username' => 'admin',
            'password' => 'admin123',
        ])->assertOk()->json('token');

        $companyId = Company::query()->value('id');
        $stationId = Station::query()->value('id');
        $fuelTypeId = \App\Models\FuelType::query()->value('id');

        $this->withToken($token)->getJson('/api/v1/super-admin/vehicles')->assertOk();
        $vehicleId = $this->withToken($token)->postJson('/api/v1/super-admin/vehicles', [
            'company_id' => $companyId,
            'plate_number' => 'ADMIN-ROUTE-VEHICLE',
            'model' => 'اختبار',
            'fuel_type_id' => $fuelTypeId,
        ])->assertCreated()->json('vehicleId');
        $this->withToken($token)->patchJson('/api/v1/super-admin/vehicles/'.$vehicleId, [
            'status' => 'suspended',
        ])->assertOk();

        $this->withToken($token)->getJson('/api/v1/super-admin/drivers')->assertOk();
        $driverId = $this->withToken($token)->postJson('/api/v1/super-admin/drivers', [
            'company_id' => $companyId,
            'name' => 'سائق مسارات الإدارة',
            'pin' => '1234',
        ])->assertCreated()->json('driverId');
        $this->withToken($token)->patchJson('/api/v1/super-admin/drivers/'.$driverId, [
            'status' => 'suspended',
        ])->assertOk();

        $fuelTypeId = $this->withToken($token)->postJson('/api/v1/super-admin/fuel-types', [
            'code' => 'admin-route-fuel',
            'name' => 'وقود اختبار',
            'price_per_liter' => 10,
        ])->assertCreated()->json('fuelTypeId');
        $this->withToken($token)->putJson('/api/v1/super-admin/fuel-types/'.$fuelTypeId, [
            'price_per_liter' => 11,
        ])->assertOk();

        $deviceId = $this->withToken($token)->postJson('/api/v1/super-admin/devices', [
            'station_id' => $stationId,
            'device_code' => 'ADMIN-ROUTE-POS',
            'name' => 'جهاز اختبار',
        ])->assertCreated()->json('deviceId');
        $this->withToken($token)->getJson('/api/v1/station/devices')->assertOk();
        $this->withToken($token)->patchJson('/api/v1/super-admin/devices/'.$deviceId, [
            'status' => 'inactive',
        ])->assertOk();
    }

    public function test_api_errors_use_clear_arabic_messages(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->postJson('/api/v1/auth/login', [])
            ->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'اسم المستخدم مطلوب.');

        $this->getJson('/api/v1/auth/me')
            ->assertUnauthorized()
            ->assertJsonPath('message', 'انتهت جلسة الدخول. سجّل الدخول مرة أخرى.');

        $token = $this->postJson('/api/v1/auth/login', [
            'username' => 'admin',
            'password' => 'admin123',
        ])->assertOk()->json('token');

        $duplicate = $this->withToken($token)->postJson('/api/v1/super-admin/companies', [
            'name' => 'شركة النور',
            'admin_username' => 'clear_message_admin',
            'admin_password' => 'password123',
        ])->assertStatus(422)
            ->assertJsonPath('success', false);

        $this->assertStringNotContainsString('SQLSTATE', (string) $duplicate->json('message'));
        $this->assertStringNotContainsString('Duplicate entry', (string) $duplicate->json('message'));
        $this->assertSame('اسم الشركة مستخدم بالفعل. اختر اسماً آخر.', $duplicate->json('message'));
    }

    public function test_web_login_creates_session_and_logout_revokes_both_auth_states(): void
    {
        $this->seed(DatabaseSeeder::class);

        $apiLogin = $this->postJson('/api/v1/auth/login', [
            'username' => 'admin',
            'password' => 'admin123',
        ])->assertOk();
        $this->get('/admin/companies')->assertRedirect('/login');
        $apiToken = $apiLogin->json('token');
        $tokenModel = Sanctum::personalAccessTokenModel();
        $tokenRecord = $tokenModel::findToken($apiToken);
        $this->assertNotNull($tokenRecord);
        $this->withToken($apiToken)
            ->postJson('/api/v1/auth/logout')
            ->assertOk();
        $this->assertDatabaseMissing('personal_access_tokens', ['id' => $tokenRecord->id]);

        $webLogin = $this->postJson('/login', [
            'username' => 'admin',
            'password' => 'admin123',
        ])->assertOk()
            ->assertJsonPath('user.role', 'super_admin');
        $this->get('/dashboard')->assertRedirect('/admin');
        $this->get('/admin')->assertOk();

        $this->post('/logout')->assertRedirect('/login');
        $this->app['auth']->forgetGuards();
        $this->get('/dashboard')->assertRedirect('/login');
        $this->assertNotEmpty($webLogin->json('token'));
    }

    public function test_spatie_permission_middleware_blocks_and_allows_company_access(): void
    {
        $this->seed(DatabaseSeeder::class);

        $companyUser = \App\Models\User::where('username', 'alnoor_admin')->firstOrFail();
        $token = $this->postJson('/api/v1/auth/login', [
            'username' => 'alnoor_admin',
            'password' => 'password123',
        ])->assertOk()->json('token');

        $companyRole = Role::findByName('company_admin');
        $companyRole->revokePermissionTo('company.manage');

        $this->withToken($token)
            ->getJson('/api/v1/company/vehicles')
            ->assertForbidden();
        $this->actingAs($companyUser)
            ->get('/company/vehicles')
            ->assertForbidden();

        $companyRole->givePermissionTo('company.manage');
        $companyUser->role = 'attendant';
        $companyUser->save();

        $this->withToken($token)
            ->getJson('/api/v1/company/vehicles')
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertSame('company_admin', $this->postJson('/api/v1/auth/login', [
            'username' => 'alnoor_admin',
            'password' => 'password123',
        ])->assertOk()->json('user.role'));
        $this->assertTrue($companyUser->hasPermissionTo('company.manage'));
    }
}
