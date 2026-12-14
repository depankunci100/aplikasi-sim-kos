<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Enums\InvoiceStatus;
use App\Enums\Role;
use App\Enums\RoomStatus;
use App\Enums\UtilityType;
use App\Models\Booking;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Property;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\User;
use App\Models\UtilityMeter;
use App\Services\Auth\PasswordRecoveryService;
use App\Services\Payment\PaymentService;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditFixesTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_cannot_initiate_password_reset_for_tenant_in_another_property(): void
    {
        $ownerA = User::factory()->create(['role' => Role::OWNER]);
        $ownerB = User::factory()->create(['role' => Role::OWNER]);
        $tenantB = User::factory()->create(['role' => Role::TENANT]);

        $propA = Property::create(['owner_id' => $ownerA->id, 'code' => 'KOS-A1', 'name' => 'Kos A', 'type' => 'kos', 'address' => 'Jl A', 'city' => 'Malang']);
        $propB = Property::create(['owner_id' => $ownerB->id, 'code' => 'KOS-B1', 'name' => 'Kos B', 'type' => 'kos', 'address' => 'Jl B', 'city' => 'Malang']);
        $ownerA->properties()->attach($propA->id, ['role' => 'owner']);

        $rtB = RoomType::create(['property_id' => $propB->id, 'name' => 'Standard', 'base_price_monthly' => 1000000]);
        $roomB = Room::create(['property_id' => $propB->id, 'room_type_id' => $rtB->id, 'room_number' => 'B1', 'floor' => 1, 'status' => RoomStatus::AVAILABLE, 'is_active' => true]);

        Booking::create([
            'booking_code' => 'BK-CROSS-001',
            'property_id' => $propB->id,
            'room_id' => $roomB->id,
            'user_id' => $tenantB->id,
            'rental_type' => 'monthly',
            'start_date' => now()->toDateString(),
            'end_date' => now()->addMonth()->toDateString(),
            'rate_amount' => 1000000,
            'total_amount' => 1000000,
            'status' => BookingStatus::ACTIVE,
        ]);

        $this->expectException(DomainException::class);
        app(PasswordRecoveryService::class)->initiateTenantPasswordReset($tenantB->id, $ownerA);
    }

    public function test_verify_payment_rejects_second_pending_payment_that_would_overpay_invoice(): void
    {
        $owner = User::factory()->create(['role' => Role::OWNER]);
        $tenant = User::factory()->create(['role' => Role::TENANT]);
        $prop = Property::create(['owner_id' => $owner->id, 'code' => 'KOS-OP1', 'name' => 'Kos A', 'type' => 'kos', 'address' => 'Jl A', 'city' => 'Malang']);
        $owner->properties()->attach($prop->id, ['role' => 'owner']);

        $rt = RoomType::create(['property_id' => $prop->id, 'name' => 'Standard', 'base_price_monthly' => 1000000]);
        $room = Room::create(['property_id' => $prop->id, 'room_type_id' => $rt->id, 'room_number' => 'A0', 'floor' => 1, 'status' => RoomStatus::AVAILABLE, 'is_active' => true]);
        $booking = Booking::create([
            'booking_code' => 'BK-OVERPAY-1',
            'property_id' => $prop->id,
            'room_id' => $room->id,
            'user_id' => $tenant->id,
            'rental_type' => 'monthly',
            'start_date' => now()->toDateString(),
            'end_date' => now()->addMonth()->toDateString(),
            'rate_amount' => 1000000,
            'total_amount' => 1000000,
            'status' => BookingStatus::PENDING,
        ]);

        $invoice = Invoice::create([
            'invoice_number' => 'INV-OVERPAY-1',
            'property_id' => $prop->id,
            'booking_id' => $booking->id,
            'user_id' => $tenant->id,
            'invoice_type' => 'rent',
            'total_amount' => 1000000,
            'paid_amount' => 0,
            'status' => InvoiceStatus::UNPAID,
            'due_date' => now()->addDays(3)->toDateString(),
        ]);

        $service = app(PaymentService::class);
        $p1 = $service->submitManualPayment($invoice, $tenant, 1000000, ['payment_method' => 'manual_transfer']);
        $p2 = $service->submitManualPayment($invoice, $tenant, 1000000, ['payment_method' => 'manual_transfer']);

        $service->verifyPayment($p1, $owner);
        $this->assertEquals(InvoiceStatus::PAID, $invoice->fresh()->status);

        $this->expectException(DomainException::class);
        $service->verifyPayment($p2, $owner);
    }

    public function test_active_tenant_can_view_their_room_utility_meters(): void
    {
        $owner = User::factory()->create(['role' => Role::OWNER]);
        $tenant = User::factory()->create(['role' => Role::TENANT]);
        $prop = Property::create(['owner_id' => $owner->id, 'code' => 'KOS-OP1', 'name' => 'Kos A', 'type' => 'kos', 'address' => 'Jl A', 'city' => 'Malang']);
        $rt = RoomType::create(['property_id' => $prop->id, 'name' => 'Standard', 'base_price_monthly' => 1000000]);
        $room = Room::create(['property_id' => $prop->id, 'room_type_id' => $rt->id, 'room_number' => 'A1', 'floor' => 1, 'status' => RoomStatus::OCCUPIED, 'is_active' => true]);

        Booking::create([
            'booking_code' => 'BK-ACT-001',
            'property_id' => $prop->id,
            'room_id' => $room->id,
            'user_id' => $tenant->id,
            'rental_type' => 'monthly',
            'start_date' => now()->toDateString(),
            'end_date' => now()->addMonth()->toDateString(),
            'rate_amount' => 1000000,
            'total_amount' => 1000000,
            'status' => BookingStatus::ACTIVE,
        ]);

        UtilityMeter::create([
            'property_id' => $prop->id,
            'room_id' => $room->id,
            'utility_type' => UtilityType::ELECTRICITY,
            'meter_number' => 'EL-A1',
            'is_active' => true,
        ]);

        $res = $this->actingAs($tenant, 'sanctum')->getJson('/api/v1/utilities/meters');
        $res->assertStatus(200);
        $this->assertCount(1, $res->json('data.data'));
    }

    public function test_staff_can_check_in_confirmed_booking_via_api(): void
    {
        $owner = User::factory()->create(['role' => Role::OWNER]);
        $staff = User::factory()->create(['role' => Role::STAFF]);
        $tenant = User::factory()->create(['role' => Role::TENANT]);

        $prop = Property::create(['owner_id' => $owner->id, 'code' => 'KOS-OP1', 'name' => 'Kos A', 'type' => 'kos', 'address' => 'Jl A', 'city' => 'Malang']);
        $staff->properties()->attach($prop->id, ['role' => 'staff']);

        $rt = RoomType::create(['property_id' => $prop->id, 'name' => 'Standard', 'base_price_monthly' => 1000000]);
        $room = Room::create(['property_id' => $prop->id, 'room_type_id' => $rt->id, 'room_number' => 'A2', 'floor' => 1, 'status' => RoomStatus::AVAILABLE, 'is_active' => true]);

        $booking = Booking::create([
            'booking_code' => 'BK-STAFF-001',
            'property_id' => $prop->id,
            'room_id' => $room->id,
            'user_id' => $tenant->id,
            'rental_type' => 'monthly',
            'start_date' => now()->toDateString(),
            'end_date' => now()->addMonth()->toDateString(),
            'rate_amount' => 1000000,
            'total_amount' => 1000000,
            'status' => BookingStatus::CONFIRMED,
        ]);

        $res = $this->actingAs($staff, 'sanctum')->postJson("/api/v1/bookings/{$booking->id}/check-in");
        $res->assertStatus(200);
        $this->assertEquals(BookingStatus::ACTIVE, $booking->fresh()->status);
    }
}
