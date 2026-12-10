<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Enums\RoomStatus;
use App\Models\Property;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\User;
use App\Services\Saas\SubscriptionService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $subscriptionService = app(SubscriptionService::class);
        $subscriptionService->ensureDefaultPlansExist();
        $freePlan = $subscriptionService->getFreePlan();
        $proPlan = $subscriptionService->getProPlan();

        // 1. Master Admin SaaS
        $masterAdmin = User::updateOrCreate(
            ['email' => 'admin@simkos.id'],
            [
                'name' => 'Master Admin SaaS',
                'phone' => '081100000001',
                'password' => Hash::make('Password123!'),
                'role' => Role::MASTER_ADMIN,
                'is_active' => true,
            ]
        );

        // 2. Owner Pro
        $owner = User::updateOrCreate(
            ['email' => 'owner@simkos.id'],
            [
                'name' => 'Haji Huda (Owner Pro)',
                'phone' => '081100000002',
                'password' => Hash::make('Password123!'),
                'role' => Role::OWNER,
                'is_active' => true,
            ]
        );

        $subscriptionService->assignPlanToOwner(
            $owner,
            $proPlan,
            $masterAdmin,
            'Akun demo Owner paket Pro (Unlimited kamar & laporan lengkap).'
        );

        // 3. Owner Free (untuk pengujian kuota maks. 5 kamar & approval marketplace)
        $ownerFree = User::updateOrCreate(
            ['email' => 'owner.free@simkos.id'],
            [
                'name' => 'Rina Kos (Owner Free)',
                'phone' => '081100000007',
                'password' => Hash::make('Password123!'),
                'role' => Role::OWNER,
                'is_active' => true,
            ]
        );

        $subscriptionService->assignPlanToOwner(
            $ownerFree,
            $freePlan,
            $masterAdmin,
            'Akun demo Owner paket Free (Maks. 5 kamar & laporan terbatas).'
        );

        // 4. Manager / Pengelola Cabang
        $manager = User::updateOrCreate(
            ['email' => 'manager@simkos.id'],
            [
                'name' => 'Bambang Manager',
                'phone' => '081100000003',
                'password' => Hash::make('Password123!'),
                'role' => Role::MANAGER,
                'is_active' => true,
            ]
        );

        // 5. Receptionist / Kasir
        $receptionist = User::updateOrCreate(
            ['email' => 'resepsionis@simkos.id'],
            [
                'name' => 'Siti Resepsionis',
                'phone' => '081100000004',
                'password' => Hash::make('Password123!'),
                'role' => Role::RECEPTIONIST,
                'is_active' => true,
            ]
        );

        // 6. Staff Maintenance & Housekeeping
        $staff = User::updateOrCreate(
            ['email' => 'staff@simkos.id'],
            [
                'name' => 'Joko Housekeeping',
                'phone' => '081100000005',
                'password' => Hash::make('Password123!'),
                'role' => Role::STAFF,
                'is_active' => true,
            ]
        );

        // 7. Tenant / Penyewa
        User::updateOrCreate(
            ['email' => 'penyewa@simkos.id'],
            [
                'name' => 'Rizky Mahasiswa',
                'phone' => '081100000006',
                'password' => Hash::make('Password123!'),
                'role' => Role::TENANT,
                'is_active' => true,
            ]
        );

        // 8. Sample Property Pro (Sudah Disetujui Marketplace)
        $property = Property::updateOrCreate(
            ['code' => 'PROP-MLG-01'],
            [
                'owner_id' => $owner->id,
                'name' => 'Wisma Melati Harmoni & Guesthouse',
                'type' => 'hybrid',
                'address' => 'Jl. Bendungan Sigura-gura No. 18, Lowokwaru',
                'city' => 'Malang',
                'province' => 'Jawa Timur',
                'postal_code' => '65145',
                'latitude' => -7.9542000,
                'longitude' => 112.6135000,
                'phone' => '081234567890',
                'rules' => "1. Wajib lapor tamu menginap.\n2. Dilarang merokok di dalam kamar ber-AC.\n3. Gerbang utama dikunci pukul 23:00 WIB.",
                'facilities' => ['WiFi 100Mbps', 'Parkir Motor & Mobil', 'CCTV 24 Jam', 'Dapur Bersama', 'Rooftop Jemuran'],
                'is_active' => true,
                'marketplace_status' => Property::MARKETPLACE_APPROVED,
                'marketplace_submitted_at' => now()->subDays(2),
                'marketplace_reviewed_at' => now()->subDay(),
                'marketplace_reviewed_by' => $masterAdmin->id,
            ]
        );

        $property->users()->syncWithoutDetaching([
            $owner->id => ['role' => 'owner'],
            $manager->id => ['role' => 'manager'],
            $receptionist->id => ['role' => 'receptionist'],
            $staff->id => ['role' => 'staff'],
        ]);

        // Room Types Property Pro
        $typeDeluxe = RoomType::updateOrCreate(
            ['property_id' => $property->id, 'name' => 'Deluxe AC (Kamar Mandi Dalam)'],
            [
                'description' => 'Kamar modern dengan AC, water heater, kasur queen, meja belajar, dan lemari 2 pintu.',
                'base_price_daily' => 180000.00,
                'base_price_monthly' => 1500000.00,
                'base_price_yearly' => 16500000.00,
                'max_occupants' => 2,
                'size_m2' => 16.00,
                'facilities' => ['AC 1 PK', 'Water Heater', 'Smart TV', 'Kasur Springbed', 'WiFi', 'Kamar Mandi Dalam'],
                'photos' => [],
            ]
        );

        $typeStandard = RoomType::updateOrCreate(
            ['property_id' => $property->id, 'name' => 'Standard Fan (Ventilasi Alami)'],
            [
                'description' => 'Kamar sejuk dengan kipas angin gantung, kasur single, meja belajar, dan lemari.',
                'base_price_daily' => 100000.00,
                'base_price_monthly' => 850000.00,
                'base_price_yearly' => 9500000.00,
                'max_occupants' => 1,
                'size_m2' => 12.00,
                'facilities' => ['Kipas Angin Gantung', 'Kasur Busa Tebal', 'Meja & Kursi', 'WiFi', 'Kamar Mandi Luar'],
                'photos' => [],
            ]
        );

        $roomNumbers = [
            ['101', 1, $typeDeluxe->id, RoomStatus::AVAILABLE],
            ['102', 1, $typeDeluxe->id, RoomStatus::AVAILABLE],
            ['103', 1, $typeDeluxe->id, RoomStatus::AVAILABLE],
            ['201', 2, $typeStandard->id, RoomStatus::AVAILABLE],
            ['202', 2, $typeStandard->id, RoomStatus::AVAILABLE],
            ['203', 2, $typeStandard->id, RoomStatus::AVAILABLE],
        ];

        foreach ($roomNumbers as [$num, $floor, $typeId, $status]) {
            Room::updateOrCreate(
                ['property_id' => $property->id, 'room_number' => $num],
                [
                    'room_type_id' => $typeId,
                    'floor' => $floor,
                    'status' => $status,
                    'is_active' => true,
                ]
            );
        }

        // 9. Sample Property Free (Menunggu Izin Tayang Marketplace dari Master Admin)
        $freeProperty = Property::updateOrCreate(
            ['code' => 'PROP-SBY-01'],
            [
                'owner_id' => $ownerFree->id,
                'name' => 'Kos Mawar Indah Surabaya',
                'type' => 'kos',
                'address' => 'Jl. Dharmawangsa No. 42, Gubeng',
                'city' => 'Surabaya',
                'province' => 'Jawa Timur',
                'postal_code' => '60286',
                'phone' => '081100000007',
                'rules' => "1. Khusus penghuni bulanan.\n2. Jam malam pukul 22:30 WIB.",
                'facilities' => ['WiFi 50Mbps', 'Parkir Motor', 'Dapur Bersama'],
                'is_active' => true,
                'marketplace_status' => Property::MARKETPLACE_PENDING,
                'marketplace_submitted_at' => now(),
            ]
        );

        $freeProperty->users()->syncWithoutDetaching([
            $ownerFree->id => ['role' => 'owner'],
        ]);

        $freeRoomType = RoomType::updateOrCreate(
            ['property_id' => $freeProperty->id, 'name' => 'Kamar Standar Putri'],
            [
                'description' => 'Kamar nyaman bersih dekat kampus dan pusat kota.',
                'base_price_daily' => 95000.00,
                'base_price_monthly' => 950000.00,
                'base_price_yearly' => 10500000.00,
                'max_occupants' => 1,
                'size_m2' => 12.00,
                'facilities' => ['Kasur', 'Lemari', 'Meja Belajar', 'WiFi'],
                'photos' => [],
            ]
        );

        foreach (['A1', 'A2', 'A3', 'A4'] as $num) {
            Room::updateOrCreate(
                ['property_id' => $freeProperty->id, 'room_number' => $num],
                [
                    'room_type_id' => $freeRoomType->id,
                    'floor' => 1,
                    'status' => RoomStatus::AVAILABLE,
                    'is_active' => true,
                ]
            );
        }
    }
}
