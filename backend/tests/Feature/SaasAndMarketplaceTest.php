<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Enums\RoomStatus;
use App\Models\Property;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\SubscriptionPlan;
use App\Models\SubscriptionUpgradeRequest;
use App\Models\User;
use App\Services\Saas\SubscriptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SaasAndMarketplaceTest extends TestCase
{
    use RefreshDatabase;

    protected SubscriptionService $subscriptionService;
    protected User $masterAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->subscriptionService = app(SubscriptionService::class);
        $this->subscriptionService->ensureDefaultPlansExist();

        $this->masterAdmin = User::factory()->create([
            'name' => 'Master Admin SaaS',
            'email' => 'master@simkos.test',
            'role' => Role::MASTER_ADMIN,
            'is_active' => true,
        ]);
    }

    public function test_owner_registration_assigns_free_plan_and_draft_property_hidden_from_marketplace(): void
    {
        $response = $this->post(route('register.post'), [
            'name' => 'Owner Baru',
            'email' => 'ownerbaru@simkos.test',
            'phone' => '081999888777',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'property_name' => 'Kos Baru Sejahtera',
            'property_city' => 'Bandung',
            'property_type' => 'kos',
            'property_address' => 'Jl. Dago No. 99',
        ]);

        $response->assertRedirect(route('dashboard.index'));

        $owner = User::where('email', 'ownerbaru@simkos.test')->firstOrFail();
        $this->assertEquals(Role::OWNER, $owner->role);
        $this->assertEquals(SubscriptionPlan::CODE_FREE, $owner->currentPlan()->code);

        $property = Property::where('owner_id', $owner->id)->firstOrFail();
        $this->assertEquals(Property::MARKETPLACE_DRAFT, $property->marketplace_status);

        // Tambah 1 kamar aktif, pastikan tetap TIDAK tampil di Marketplace sebelum disetujui Master Admin
        $roomType = RoomType::where('property_id', $property->id)->firstOrFail();
        Room::create([
            'property_id' => $property->id,
            'room_type_id' => $roomType->id,
            'room_number' => '101',
            'floor' => 1,
            'status' => RoomStatus::AVAILABLE,
            'is_active' => true,
        ]);

        $catalogResponse = $this->get(route('public.catalog'));
        $catalogResponse->assertStatus(200);
        $catalogResponse->assertDontSee('Kos Baru Sejahtera');
    }

    public function test_free_owner_cannot_create_more_than_5_rooms_and_cannot_access_financial_reports(): void
    {
        $owner = User::factory()->create([
            'role' => Role::OWNER,
            'is_active' => true,
        ]);
        $this->subscriptionService->assignPlanToOwner($owner, $this->subscriptionService->getFreePlan());

        $property = Property::create([
            'owner_id' => $owner->id,
            'code' => 'FREE-PROP-01',
            'name' => 'Kos Free Test',
            'type' => 'kos',
            'address' => 'Jl. Free No. 1',
            'city' => 'Malang',
            'is_active' => true,
            'marketplace_status' => Property::MARKETPLACE_DRAFT,
        ]);
        $property->users()->attach($owner->id, ['role' => 'owner']);

        $roomType = RoomType::create([
            'property_id' => $property->id,
            'name' => 'Standard',
            'base_price_monthly' => 900000,
            'base_price_daily' => 100000,
            'max_occupants' => 1,
        ]);

        // Buat 5 kamar — semua harus sukses
        for ($i = 1; $i <= 5; $i++) {
            $res = $this->actingAs($owner)->post(route('dashboard.rooms.store'), [
                'property_id' => $property->id,
                'room_type_id' => $roomType->id,
                'room_number' => "F0{$i}",
                'floor' => 1,
            ]);
            $res->assertRedirect();
            $res->assertSessionHas('success');
        }

        $this->assertEquals(5, Room::where('property_id', $property->id)->count());

        // Kamar ke-6 harus ditolak oleh kuota paket Free
        $res6 = $this->actingAs($owner)->post(route('dashboard.rooms.store'), [
            'property_id' => $property->id,
            'room_type_id' => $roomType->id,
            'room_number' => 'F06',
            'floor' => 1,
        ]);
        $res6->assertSessionHas('error');
        $this->assertEquals(5, Room::where('property_id', $property->id)->count());

        // Laporan Keuangan & Akuntansi terkunci untuk paket Free (403)
        $this->actingAs($owner)->get(route('dashboard.finance.index'))->assertStatus(403);
        $this->actingAs($owner)->get(route('dashboard.reports.income'))->assertStatus(403);
        $this->actingAs($owner)->get(route('dashboard.reports.cash-flow'))->assertStatus(403);
        $this->actingAs($owner)->get(route('dashboard.accounting.coa'))->assertStatus(403);
        $this->actingAs($owner)->get(route('dashboard.accounting.journals.index'))->assertStatus(403);

        // API finansial juga terkunci 403 JSON
        $this->actingAs($owner, 'sanctum')
            ->getJson('/api/v1/finance/dashboard')
            ->assertStatus(403)
            ->assertJsonPath('code', 'SAAS_UPGRADE_REQUIRED');

        // Dashboard Utama tetap dapat diakses (KPI ringkas)
        $this->actingAs($owner)->get(route('dashboard.index'))->assertStatus(200);
    }

    public function test_upgrade_request_approved_by_master_admin_unlocks_unlimited_rooms_and_finance_reports(): void
    {
        $owner = User::factory()->create(['role' => Role::OWNER, 'is_active' => true]);
        $this->subscriptionService->assignPlanToOwner($owner, $this->subscriptionService->getFreePlan());

        $property = Property::create([
            'owner_id' => $owner->id,
            'code' => 'UPG-PROP-01',
            'name' => 'Kos Siap Pro',
            'type' => 'kos',
            'address' => 'Jl. Upgrade No. 5',
            'city' => 'Yogyakarta',
            'is_active' => true,
        ]);
        $property->users()->attach($owner->id, ['role' => 'owner']);

        $roomType = RoomType::create([
            'property_id' => $property->id,
            'name' => 'Deluxe',
            'base_price_monthly' => 1500000,
            'max_occupants' => 2,
        ]);

        for ($i = 1; $i <= 5; $i++) {
            Room::create([
                'property_id' => $property->id,
                'room_type_id' => $roomType->id,
                'room_number' => "U0{$i}",
                'floor' => 1,
                'status' => RoomStatus::AVAILABLE,
                'is_active' => true,
            ]);
        }

        $proPlan = $this->subscriptionService->getProPlan();

        // Owner ajukan upgrade
        $this->actingAs($owner)->post(route('dashboard.subscription.upgrade'), [
            'requested_plan_id' => $proPlan->id,
            'billing_cycle' => 'monthly',
            'payment_reference' => 'TRF-PRO-001',
        ])->assertRedirect(route('dashboard.subscription.index'));

        $upgradeReq = SubscriptionUpgradeRequest::where('user_id', $owner->id)->firstOrFail();
        $this->assertEquals(SubscriptionUpgradeRequest::STATUS_PENDING, $upgradeReq->status);

        // Non-Master Admin tidak bisa akses panel SaaS
        $this->actingAs($owner)->get(route('dashboard.saas.index'))->assertStatus(403);

        // Master Admin menyetujui upgrade
        $this->actingAs($this->masterAdmin)
            ->post(route('dashboard.saas.upgrades.approve', $upgradeReq))
            ->assertRedirect();

        $this->assertTrue($owner->fresh()->isProPlan());

        // Sekarang kamar ke-6 berhasil dibuat & laporan keuangan terbuka (200)
        $this->actingAs($owner)->post(route('dashboard.rooms.store'), [
            'property_id' => $property->id,
            'room_type_id' => $roomType->id,
            'room_number' => 'U06',
            'floor' => 2,
        ])->assertSessionHas('success');

        $this->assertEquals(6, Room::where('property_id', $property->id)->count());
        $this->actingAs($owner)->get(route('dashboard.finance.index'))->assertStatus(200);
        $this->actingAs($owner)->get(route('dashboard.reports.cash-flow'))->assertStatus(200);
        $this->actingAs($owner)->get(route('dashboard.accounting.coa'))->assertStatus(200);
    }

    public function test_marketplace_approval_workflow_controls_public_visibility(): void
    {
        $owner = User::factory()->create(['role' => Role::OWNER, 'is_active' => true]);
        $property = Property::create([
            'owner_id' => $owner->id,
            'code' => 'MKT-PROP-01',
            'name' => 'Kos Eksklusif Marketplace',
            'type' => 'hybrid',
            'address' => 'Jl. Sudirman No. 10',
            'city' => 'Surabaya',
            'is_active' => true,
            'marketplace_status' => Property::MARKETPLACE_DRAFT,
        ]);
        $property->users()->attach($owner->id, ['role' => 'owner']);

        $roomType = RoomType::create([
            'property_id' => $property->id,
            'name' => 'VIP Suite',
            'base_price_monthly' => 2500000,
            'base_price_daily' => 250000,
            'max_occupants' => 2,
        ]);

        $room = Room::create([
            'property_id' => $property->id,
            'room_type_id' => $roomType->id,
            'room_number' => 'VIP-01',
            'floor' => 2,
            'status' => RoomStatus::AVAILABLE,
            'is_active' => true,
        ]);

        // 1. Draft: tidak tampil di catalog, detail kamar 404, public API tidak menampilkan
        $this->get(route('public.catalog'))->assertDontSee('Kos Eksklusif Marketplace');
        $this->get(route('public.rooms.show', $room->id))->assertStatus(404);
        $this->getJson('/api/v1/public/properties')->assertJsonMissing(['name' => 'Kos Eksklusif Marketplace']);

        // 2. Owner mengajukan izin tayang -> status pending, masih belum tampil
        $this->actingAs($owner)
            ->post(route('dashboard.properties.submit-marketplace', $property))
            ->assertRedirect();
        $this->assertEquals(Property::MARKETPLACE_PENDING, $property->fresh()->marketplace_status);
        $this->get(route('public.catalog'))->assertDontSee('VIP-01');

        // 3. Master Admin menyetujui izin tayang -> langsung tampil di Marketplace Web & API
        $this->actingAs($this->masterAdmin)
            ->post(route('dashboard.saas.marketplace.approve', $property))
            ->assertRedirect();
        $this->assertEquals(Property::MARKETPLACE_APPROVED, $property->fresh()->marketplace_status);

        $this->get(route('public.catalog'))->assertStatus(200)->assertSee('Kos Eksklusif Marketplace');
        $this->get(route('public.rooms.show', $room->id))->assertStatus(200)->assertSee('VIP-01');
        $this->getJson('/api/v1/public/properties')->assertStatus(200)->assertJsonFragment(['name' => 'Kos Eksklusif Marketplace']);

        // 4. Master Admin menarik tayangan (unpublish) -> kembali tersembunyi
        $this->actingAs($this->masterAdmin)
            ->post(route('dashboard.saas.marketplace.unpublish', $property))
            ->assertRedirect();
        $this->get(route('public.catalog'))->assertDontSee('VIP-01');
        $this->get(route('public.rooms.show', $room->id))->assertStatus(404);
    }
}
