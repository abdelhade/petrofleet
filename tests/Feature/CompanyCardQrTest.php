<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\FuelType;
use App\Models\User;
use App\Models\Vehicle;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompanyCardQrTest extends TestCase
{
    use RefreshDatabase;

    public function test_company_admin_can_add_an_nfc_card_and_get_signed_vehicle_qr_codes(): void
    {
        $this->seed(DatabaseSeeder::class);
        $token = $this->companyAdminToken();
        $companyId = User::where('username', 'alnoor_admin')->value('company_id');
        $vehicle = Vehicle::create([
            'company_id' => $companyId,
            'plate_number' => 'CARD-QR-001',
            'model' => 'اختبار QR',
            'fuel_type_id' => FuelType::query()->value('id'),
            'status' => 'active',
        ]);

        $this->withToken($token)->postJson('/api/v1/company/cards', [
            'vehicle_id' => $vehicle->id,
            'tag_uid' => 'NFC-CARD-QR-001',
        ])->assertCreated()
            ->assertJsonPath('success', true);

        $this->assertDatabaseHas('nfc_tags', [
            'tag_uid' => 'NFC-CARD-QR-001',
            'vehicle_id' => $vehicle->id,
            'status' => 'active',
        ]);

        $this->withToken($token)->getJson('/api/v1/company/qr-codes')
            ->assertOk()
            ->assertJsonFragment([
                'id' => $vehicle->id,
                'plate_number' => 'CARD-QR-001',
                'qr_payload' => $vehicle->qrPayload(),
            ]);

        $this->withToken($token)->getJson('/api/v1/company/vehicles')
            ->assertOk()
            ->assertJsonFragment([
                'id' => $vehicle->id,
                'tag_uid' => 'NFC-CARD-QR-001',
                'qr_payload' => $vehicle->qrPayload(),
            ]);

        $this->withToken($token)->getJson('/api/v1/company/cards')
            ->assertOk()
            ->assertJsonFragment(['tag_uid' => 'NFC-CARD-QR-001']);
    }

    public function test_company_cannot_pair_nfc_or_retrieve_qr_for_another_company_vehicle(): void
    {
        $this->seed(DatabaseSeeder::class);
        $token = $this->companyAdminToken();
        $otherCompanyId = Company::where('name', 'أوراسكوم')->value('id');
        $vehicle = Vehicle::create([
            'company_id' => $otherCompanyId,
            'plate_number' => 'OTHER-COMPANY-001',
            'model' => 'سيارة خارج النطاق',
            'fuel_type_id' => FuelType::query()->value('id'),
            'status' => 'active',
        ]);

        $this->withToken($token)->postJson('/api/v1/company/cards', [
            'vehicle_id' => $vehicle->id,
            'tag_uid' => 'NFC-OUT-OF-SCOPE',
        ])->assertNotFound();

        $this->withToken($token)->getJson('/api/v1/company/qr-codes')
            ->assertOk()
            ->assertJsonMissing(['plate_number' => 'OTHER-COMPANY-001']);

        $this->assertDatabaseMissing('nfc_tags', ['tag_uid' => 'NFC-OUT-OF-SCOPE']);
    }

    public function test_nfc_tag_uid_cannot_be_reused_for_another_vehicle(): void
    {
        $this->seed(DatabaseSeeder::class);
        $token = $this->companyAdminToken();
        $companyId = User::where('username', 'alnoor_admin')->value('company_id');
        $vehicle = Vehicle::create([
            'company_id' => $companyId,
            'plate_number' => 'CARD-QR-002',
            'model' => 'اختبار التكرار',
            'fuel_type_id' => FuelType::query()->value('id'),
            'status' => 'active',
        ]);

        $this->withToken($token)->postJson('/api/v1/company/cards', [
            'vehicle_id' => $vehicle->id,
            'tag_uid' => 'NFC-424-DNA-001',
        ])->assertStatus(409);

        $this->assertDatabaseHas('nfc_tags', [
            'tag_uid' => 'NFC-424-DNA-001',
            'status' => 'active',
        ]);
        $this->assertDatabaseMissing('nfc_tags', ['vehicle_id' => $vehicle->id]);
    }

    public function test_company_cards_page_shows_nfc_and_qr_management(): void
    {
        $this->seed(DatabaseSeeder::class);
        $companyAdmin = User::where('username', 'alnoor_admin')->firstOrFail();

        $this->actingAs($companyAdmin)->get('/company/cards')
            ->assertOk()
            ->assertSee('بطاقات NFC')
            ->assertSee('رموز QR للسيارات')
            ->assertSee('عرض / تحميل QR');
    }

    public function test_super_admin_can_load_company_vehicles_and_qr_codes_with_company_scope(): void
    {
        $this->seed(DatabaseSeeder::class);
        $token = $this->postJson('/api/v1/auth/login', [
            'username' => 'admin',
            'password' => 'admin123',
        ])->assertOk()->json('token');
        $companyId = User::where('username', 'alnoor_admin')->value('company_id');
        $vehicle = Vehicle::create([
            'company_id' => $companyId,
            'plate_number' => 'SUPER-ADMIN-QR-001',
            'model' => 'سيارة الإدارة',
            'fuel_type_id' => FuelType::query()->value('id'),
            'status' => 'active',
        ]);

        $this->withToken($token)->getJson('/api/v1/company/vehicles?company_id='.$companyId)
            ->assertOk()
            ->assertJsonFragment(['plate_number' => 'SUPER-ADMIN-QR-001']);

        $this->withToken($token)->getJson('/api/v1/company/qr-codes?company_id='.$companyId)
            ->assertOk()
            ->assertJsonFragment([
                'plate_number' => 'SUPER-ADMIN-QR-001',
                'qr_payload' => $vehicle->qrPayload(),
            ]);
    }

    private function companyAdminToken(): string
    {
        return $this->postJson('/api/v1/auth/login', [
            'username' => 'alnoor_admin',
            'password' => 'password123',
        ])->assertOk()->json('token');
    }
}
