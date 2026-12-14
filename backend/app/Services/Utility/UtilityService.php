<?php

namespace App\Services\Utility;

use App\Enums\InvoiceStatus;
use App\Enums\Role;
use App\Enums\UtilityReadingStatus;
use App\Enums\UtilityType;
use App\Models\Booking;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Property;
use App\Models\Room;
use App\Models\User;
use App\Models\UtilityMeter;
use App\Models\UtilityReading;
use App\Models\UtilityReadingLog;
use App\Models\UtilityTariff;
use DomainException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class UtilityService
{
    /**
     * Pastikan pengguna memiliki hak akses terhadap properti tertentu
     */
    public function authorizePropertyAccess(User $user, int $propertyId): void
    {
        if ($user->isSuperAdmin()) {
            return;
        }

        $hasAccess = DB::table('property_users')
            ->where('user_id', $user->id)
            ->where('property_id', $propertyId)
            ->exists();

        if (!$hasAccess) {
            throw new DomainException('Anda tidak memiliki hak akses untuk mengelola data pada properti ini.');
        }
    }

    /**
     * Dapatkan daftar ID properti yang dapat diakses pengguna
     *
     * @return array<int>|null Null berarti seluruh properti (Super Admin)
     */
    public function getAccessiblePropertyIds(User $user): ?array
    {
        if ($user->isSuperAdmin()) {
            return null;
        }

        return DB::table('property_users')
            ->where('user_id', $user->id)
            ->pluck('property_id')
            ->toArray();
    }

    // ==========================================
    // 1. MANAJEMEN METER UTILITAS FISIK
    // ==========================================

    /**
     * Ambil query meter utilitas berdasarkan filter dan hak akses
     */
    public function getMetersQuery(User $user, array $filters = []): Builder
    {
        $query = UtilityMeter::with(['property', 'room.roomType', 'latestReading'])
            ->latest('id');

        if ($user->isTenant()) {
            // Penyewa hanya melihat meter kamar miliknya yang aktif/disewa
            $activeRoomIds = Booking::where('user_id', $user->id)
                ->whereIn('status', ['confirmed', 'active'])
                ->pluck('room_id')
                ->filter();

            $query->whereIn('room_id', $activeRoomIds);
        } else {
            $accessiblePropertyIds = $this->getAccessiblePropertyIds($user);
            if ($accessiblePropertyIds !== null) {
                $query->whereIn('property_id', $accessiblePropertyIds);
            }
        }

        if (!empty($filters['property_id'])) {
            $query->where('property_id', $filters['property_id']);
        }

        if (!empty($filters['room_id'])) {
            $query->where('room_id', $filters['room_id']);
        }

        if (!empty($filters['utility_type'])) {
            $query->where('utility_type', $filters['utility_type']);
        }

        if (!empty($filters['billing_scheme'])) {
            $query->where('billing_scheme', $filters['billing_scheme']);
        }

        if (!empty($filters['meter_type'])) {
            $query->where('meter_type', $filters['meter_type']);
        }

        if (!empty($filters['billing_scheme'])) {
            $query->where('billing_scheme', $filters['billing_scheme']);
        }

        if (isset($filters['is_active']) && $filters['is_active'] !== '') {
            $query->where('is_active', filter_var($filters['is_active'], FILTER_VALIDATE_BOOLEAN));
        }

        if (!empty($filters['search'])) {
            $term = trim($filters['search']);
            $query->where(function ($sub) use ($term) {
                $sub->where('meter_number', 'like', "%{$term}%")
                    ->orWhereHas('room', fn ($r) => $r->where('room_number', 'like', "%{$term}%"))
                    ->orWhereHas('property', fn ($p) => $p->where('name', 'like', "%{$term}%"));
            });
        }

        return $query;
    }

    /**
     * Buat meter utilitas baru
     */
    public function createMeter(array $data, User $actor): UtilityMeter
    {
        if ($actor->isTenant() || $actor->isCashier()) {
            throw new DomainException('Hanya Pemilik, Manajer, atau Staf berwenang yang dapat membuat meter utilitas.');
        }

        $this->authorizePropertyAccess($actor, (int) $data['property_id']);

        $property = Property::findOrFail($data['property_id']);
        $room = null;

        if (!empty($data['room_id'])) {
            $room = Room::where('property_id', $property->id)->findOrFail($data['room_id']);

            // Mencegah duplikasi meter aktif untuk jenis utilitas yang sama di kamar yang sama
            $existsActive = UtilityMeter::where('room_id', $room->id)
                ->where('utility_type', $data['utility_type'])
                ->where('is_active', true)
                ->exists();

            if ($existsActive) {
                throw new DomainException("Kamar {$room->room_number} sudah memiliki meter {$data['utility_type']} yang aktif.");
            }
        }

        $initialReading = number_format((float) ($data['initial_reading'] ?? 0.00), 2, '.', '');
        $unit = $data['unit'] ?? ($data['utility_type'] === 'electricity' ? 'kWh' : 'm3');
        $billingScheme = ($data['utility_type'] === 'electricity' && ($data['billing_scheme'] ?? 'postpaid') === 'prepaid')
            ? 'prepaid'
            : 'postpaid';
        $meterType = $data['meter_type'] ?? ($room ? 'individual' : 'shared');

        return DB::transaction(function () use ($data, $property, $room, $initialReading, $unit, $billingScheme, $meterType) {
            return UtilityMeter::create([
                'property_id' => $property->id,
                'room_id' => $room?->id,
                'utility_type' => $data['utility_type'],
                'meter_number' => $data['meter_number'],
                'meter_type' => $meterType,
                'billing_scheme' => $billingScheme,
                'power_capacity' => $data['power_capacity'] ?? null,
                'unit' => $unit,
                'initial_reading' => $initialReading,
                'current_reading' => $initialReading, // Baseline awal sama dengan initial reading (atau sisa kWh awal untuk token)
                'max_reading' => !empty($data['max_reading']) ? number_format((float) $data['max_reading'], 2, '.', '') : null,
                'installed_at' => $data['installed_at'] ?? now()->toDateString(),
                'is_active' => $data['is_active'] ?? true,
                'notes' => $data['notes'] ?? null,
            ]);
        });
    }

    /**
     * Perbarui konfigurasi meter
     */
    public function updateMeter(UtilityMeter $meter, array $data, User $actor): UtilityMeter
    {
        if ($actor->isTenant() || $actor->isCashier()) {
            throw new DomainException('Hanya Pemilik, Manajer, atau Staf berwenang yang dapat mengubah konfigurasi meter.');
        }

        $this->authorizePropertyAccess($actor, $meter->property_id);

        if (!empty($data['room_id']) && $data['room_id'] != $meter->room_id) {
            $room = Room::where('property_id', $meter->property_id)->findOrFail($data['room_id']);
            $meter->room_id = $room->id;
        }

        if (isset($data['meter_number']) && $data['meter_number'] !== $meter->meter_number) {
            $meter->meter_number = $data['meter_number'];
        }

        if (isset($data['unit'])) {
            $meter->unit = $data['unit'];
        }

        if (isset($data['meter_type']) && in_array($data['meter_type'], ['individual', 'shared', 'operational'], true)) {
            $meter->meter_type = $data['meter_type'];
        }

        if (isset($data['billing_scheme']) && in_array($data['billing_scheme'], ['postpaid', 'prepaid'], true)) {
            $meter->billing_scheme = $meter->utility_type === UtilityType::ELECTRICITY ? $data['billing_scheme'] : 'postpaid';
        }

        if (array_key_exists('power_capacity', $data)) {
            $meter->power_capacity = $data['power_capacity'] ?: null;
        }

        if (isset($data['max_reading'])) {
            $meter->max_reading = !empty($data['max_reading']) ? number_format((float) $data['max_reading'], 2, '.', '') : null;
        }

        if (isset($data['installed_at'])) {
            $meter->installed_at = $data['installed_at'];
        }

        if (isset($data['is_active'])) {
            $meter->is_active = filter_var($data['is_active'], FILTER_VALIDATE_BOOLEAN);
        }

        if (isset($data['notes'])) {
            $meter->notes = $data['notes'];
        }

        $meter->save();

        return $meter;
    }

    // ==========================================
    // 2. PENGELOLAAN TARIF UTILITAS
    // ==========================================

    /**
     * Ambil query tarif utilitas
     */
    public function getTariffsQuery(User $user, array $filters = []): Builder
    {
        $query = UtilityTariff::with(['property', 'creator', 'updater'])
            ->latest('effective_from');

        if (!$user->isSuperAdmin()) {
            $accessiblePropertyIds = $this->getAccessiblePropertyIds($user);
            if ($accessiblePropertyIds !== null) {
                $query->whereIn('property_id', $accessiblePropertyIds);
            }
        }

        if (!empty($filters['property_id'])) {
            $query->where('property_id', $filters['property_id']);
        }

        if (!empty($filters['utility_type'])) {
            $query->where('utility_type', $filters['utility_type']);
        }

        if (!empty($filters['billing_scheme'])) {
            $query->where('billing_scheme', $filters['billing_scheme']);
        }

        if (isset($filters['is_active']) && $filters['is_active'] !== '') {
            $query->where('is_active', filter_var($filters['is_active'], FILTER_VALIDATE_BOOLEAN));
        }

        return $query;
    }

    /**
     * Konfigurasi tarif baru untuk properti dan jenis utilitas
     */
    public function createTariff(array $data, User $actor): UtilityTariff
    {
        if ($actor->isTenant() || $actor->isStaff()) {
            throw new DomainException('Hanya Pemilik, Manajer, atau Kasir yang dapat mengatur tarif utilitas.');
        }

        $this->authorizePropertyAccess($actor, (int) $data['property_id']);

        $rateDecimal = number_format((float) $data['rate_per_unit'], 2, '.', '');
        if ((float) $rateDecimal <= 0) {
            throw new DomainException('Tarif per satuan harus lebih besar dari 0.');
        }

        $unit = $data['unit'] ?? ($data['utility_type'] === 'electricity' ? 'kWh' : 'm3');
        $billingScheme = ($data['utility_type'] === 'electricity' && ($data['billing_scheme'] ?? 'postpaid') === 'prepaid')
            ? 'prepaid'
            : 'postpaid';

        return DB::transaction(function () use ($data, $actor, $rateDecimal, $unit, $billingScheme) {
            return UtilityTariff::create([
                'property_id' => $data['property_id'],
                'utility_type' => $data['utility_type'],
                'billing_scheme' => $billingScheme,
                'rate_per_unit' => $rateDecimal,
                'unit' => $unit,
                'effective_from' => $data['effective_from'],
                'effective_to' => !empty($data['effective_to']) ? $data['effective_to'] : null,
                'is_active' => $data['is_active'] ?? true,
                'created_by' => $actor->id,
                'updated_by' => $actor->id,
                'notes' => $data['notes'] ?? null,
            ]);
        });
    }

    /**
     * Dapatkan tarif yang berlaku untuk tanggal, jenis utilitas, dan skema (postpaid/prepaid) tertentu
     */
    public function getEffectiveTariff(
        int $propertyId,
        UtilityType|string $utilityType,
        string|\DateTimeInterface $date,
        ?string $billingScheme = null
    ): ?UtilityTariff {
        $typeString = $utilityType instanceof UtilityType ? $utilityType->value : $utilityType;
        $dateString = is_string($date) ? $date : $date->format('Y-m-d');

        $query = UtilityTariff::where('property_id', $propertyId)
            ->where('utility_type', $typeString)
            ->active()
            ->forDate($dateString);

        if ($billingScheme !== null && $typeString === 'electricity') {
            $query->where('billing_scheme', $billingScheme);
        }

        return $query
            ->orderByDesc('effective_from')
            ->orderByDesc('id')
            ->first();
    }

    // ==========================================
    // 3. PENCATATAN & AUDIT METER
    // ==========================================

    /**
     * Ambil query pembacaan meter dengan filter & isolasi keamanan
     */
    public function getReadingsQuery(User $user, array $filters = []): Builder
    {
        $query = UtilityReading::with(['meter', 'property', 'room.roomType', 'booking.user', 'invoice', 'recorder', 'reviewer'])
            ->latest('reading_date')
            ->latest('id');

        if ($user->isTenant()) {
            // Penyewa hanya melihat pembacaan untuk kamar yang pernah/sedang disewanya
            $userBookingIds = Booking::where('user_id', $user->id)->pluck('id');
            $userRoomIds = Booking::where('user_id', $user->id)->pluck('room_id')->filter();

            $query->where(function ($sub) use ($userBookingIds, $userRoomIds) {
                $sub->whereIn('booking_id', $userBookingIds)
                    ->orWhereIn('room_id', $userRoomIds);
            })->where('status', UtilityReadingStatus::APPROVED);
        } else {
            $accessiblePropertyIds = $this->getAccessiblePropertyIds($user);
            if ($accessiblePropertyIds !== null) {
                $query->whereIn('property_id', $accessiblePropertyIds);
            }
        }

        if (!empty($filters['meter_id'])) {
            $query->where('meter_id', $filters['meter_id']);
        }

        if (!empty($filters['property_id'])) {
            $query->where('property_id', $filters['property_id']);
        }

        if (!empty($filters['room_id'])) {
            $query->where('room_id', $filters['room_id']);
        }

        if (!empty($filters['utility_type'])) {
            $query->where('utility_type', $filters['utility_type']);
        }

        if (!empty($filters['billing_scheme'])) {
            $query->where('billing_scheme', $filters['billing_scheme']);
        }

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (isset($filters['is_billed']) && $filters['is_billed'] !== '') {
            $query->where('is_billed', filter_var($filters['is_billed'], FILTER_VALIDATE_BOOLEAN));
        }

        return $query;
    }

    /**
     * Simpan pembacaan meter baru dengan validasi baseline, urutan tanggal, dan foto bukti privat
     */
    public function recordReading(array $data, ?UploadedFile $photo, User $actor): UtilityReading
    {
        if ($actor->isTenant() || $actor->isCashier()) {
            throw new DomainException('Penyewa dan Kasir tidak diizinkan mencatat pembacaan meter fisik.');
        }

        $meter = UtilityMeter::findOrFail($data['meter_id']);
        $this->authorizePropertyAccess($actor, $meter->property_id);

        $readingDate = $data['reading_date'] ?? now()->toDateString();
        $isPrepaidToken = $meter->isPrepaid() || !empty($data['is_prepaid_token']);

        $tokenAmount = null;
        $adminFee = 0.00;
        $kwhAdded = null;
        $remainingKwh = null;
        $tokenCode = null;
        $tokenPayer = null;

        if ($isPrepaidToken) {
            $tokenAmount = round((float) ($data['token_amount'] ?? 0), 2);
            $adminFee = round((float) ($data['admin_fee'] ?? 0), 2);
            $kwhAdded = isset($data['kwh_added']) && $data['kwh_added'] !== '' && $data['kwh_added'] !== null
                ? round((float) $data['kwh_added'], 2)
                : 0.00;
            // Fallback otomatis: hitung kWh dari Master Tarif Listrik Prabayar (Token) jika user tidak mengisi manual
            if ($kwhAdded <= 0 && $tokenAmount > 0) {
                $elecTariff = $this->getEffectiveTariff($meter->property_id, UtilityType::ELECTRICITY, $readingDate, 'prepaid');
                if ($elecTariff && (float) $elecTariff->rate_per_unit > 0) {
                    $kwhAdded = round($tokenAmount / (float) $elecTariff->rate_per_unit, 2);
                }
            }
            $remainingKwh = isset($data['remaining_kwh']) && $data['remaining_kwh'] !== '' && $data['remaining_kwh'] !== null
                ? round((float) $data['remaining_kwh'], 2)
                : round((float) ($data['current_meter'] ?? $meter->current_reading), 2);
            $tokenCode = !empty($data['token_code']) ? trim((string) $data['token_code']) : null;
            $tokenPayer = $data['token_payer'] ?? ($meter->isOperational() ? 'owner_operational' : 'tenant_billed');

            $previousMeter = (float) $meter->current_reading;
            $currentMeter = $remainingKwh;
            $usage = $kwhAdded;
            $totalCost = round($tokenAmount + $adminFee, 2);
            $ratePerUnit = ($kwhAdded > 0 && $totalCost > 0) ? round($totalCost / $kwhAdded, 2) : 0.00;
        } else {
            $currentMeter = round((float) $data['current_meter'], 2);

            // Validasi urutan kronologis: tidak boleh mencatat sebelum pembacaan yang sudah disetujui
            $newerApprovedReading = UtilityReading::where('meter_id', $meter->id)
                ->where('status', UtilityReadingStatus::APPROVED)
                ->where('reading_date', '>', $readingDate)
                ->exists();

            if ($newerApprovedReading) {
                throw new DomainException("Sudah ada pembacaan yang disetujui setelah tanggal {$readingDate}. Tanggal pembacaan harus berurutan secara kronologis.");
            }

            // Validasi duplikasi tanggal pembacaan yang sudah disetujui
            $sameDateApproved = UtilityReading::where('meter_id', $meter->id)
                ->where('status', UtilityReadingStatus::APPROVED)
                ->where('reading_date', $readingDate)
                ->exists();

            if ($sameDateApproved) {
                throw new DomainException("Sudah ada pembacaan yang disetujui pada tanggal {$readingDate} untuk meter ini.");
            }

            // Validasi periode tumpang tindih jika periode disediakan
            if (!empty($data['period_start']) && !empty($data['period_end'])) {
                $overlapExists = UtilityReading::where('meter_id', $meter->id)
                    ->where('status', UtilityReadingStatus::APPROVED)
                    ->whereNotNull('period_start')
                    ->whereNotNull('period_end')
                    ->where(function ($q) use ($data) {
                        $q->whereBetween('period_start', [$data['period_start'], $data['period_end']])
                          ->orWhereBetween('period_end', [$data['period_start'], $data['period_end']])
                          ->orWhere(function ($sub) use ($data) {
                              $sub->where('period_start', '<=', $data['period_start'])
                                  ->where('period_end', '>=', $data['period_end']);
                          });
                    })
                    ->exists();

                if ($overlapExists) {
                    throw new DomainException('Terdapat periode pembacaan yang tumpang tindih dengan pembacaan yang sudah disetujui untuk meter ini.');
                }
            }

            // Ambil pembacaan terakhir yang disetujui sebelum atau pada tanggal ini
            $lastApprovedReading = UtilityReading::where('meter_id', $meter->id)
                ->where('status', UtilityReadingStatus::APPROVED)
                ->where('reading_date', '<=', $readingDate)
                ->orderByDesc('reading_date')
                ->orderByDesc('id')
                ->first();

            // 1. Tentukan Pembacaan Sebelumnya:
            if ($lastApprovedReading) {
                $previousMeter = (float) $lastApprovedReading->current_meter;
            } else {
                $previousMeter = (float) $meter->initial_reading;
            }

            // 2. Validasi Pembacaan: Tidak boleh lebih kecil dari sebelumnya tanpa koreksi resmi / rollover
            if ($currentMeter < $previousMeter) {
                throw new DomainException(
                    "Nilai pembacaan saat ini ({$currentMeter}) tidak boleh lebih kecil dari pembacaan sebelumnya ({$previousMeter}). " .
                    "Jika meter fisik mengalami penggantian atau rollover, lakukan koreksi resmi berizin."
                );
            }

            // 3. Hitung Pemakaian Bersih
            $usage = round($currentMeter - $previousMeter, 2);
            if ($usage < 0) {
                throw new DomainException('Nilai pemakaian utilitas tidak boleh bernilai negatif.');
            }
        }

        // 4. Hubungkan Kamar dan Booking Terkait dengan Validasi Konsistensi
        $roomId = $meter->room_id;
        if (!empty($data['room_id'])) {
            if ($meter->room_id && (int) $data['room_id'] !== (int) $meter->room_id) {
                throw new DomainException("Kamar yang dipilih (ID: {$data['room_id']}) tidak sesuai dengan kamar yang terhubung ke meter ini (ID: {$meter->room_id}).");
            }

            if (!$meter->room_id) {
                $room = Room::where('property_id', $meter->property_id)->findOrFail($data['room_id']);
                $roomId = $room->id;
            }
        }

        $bookingId = $data['booking_id'] ?? null;
        if ($bookingId) {
            $booking = Booking::where('property_id', $meter->property_id)->find($bookingId);
            if (!$booking) {
                throw new DomainException("Booking (ID: {$bookingId}) tidak ditemukan pada properti ini.");
            }
            if ($roomId && (int) $booking->room_id !== (int) $roomId) {
                throw new DomainException("Booking (ID: {$bookingId}) tidak sesuai dengan kamar meter (ID: {$roomId}).");
            }
        } elseif ($roomId) {
            // Cari booking aktif pada tanggal pembacaan
            $activeBooking = Booking::where('room_id', $roomId)
                ->whereIn('status', ['confirmed', 'active'])
                ->where('start_date', '<=', $readingDate)
                ->where('end_date', '>=', $readingDate)
                ->first();

            $bookingId = $activeBooking?->id;
        }

        // 5. Snapshot Tarif yang Berlaku pada Tanggal Pembacaan (hanya untuk pascabayar)
        if (!$isPrepaidToken) {
            $tariff = $this->getEffectiveTariff($meter->property_id, $meter->utility_type, $readingDate, 'postpaid');
            $ratePerUnit = $tariff ? (float) $tariff->rate_per_unit : 0.00;
            $totalCost = round($usage * $ratePerUnit, 2);
        }

        // 6. Upload Foto Bukti ke Storage Privat Lokal
        $proofPhotoPath = null;
        if ($photo) {
            $allowedMimes = ['image/jpeg', 'image/png', 'image/jpg', 'image/webp'];
            if (!in_array($photo->getMimeType(), $allowedMimes)) {
                throw new DomainException('File bukti harus berformat JPG, PNG, atau WebP.');
            }
            if ($photo->getSize() > 5 * 1024 * 1024) {
                throw new DomainException('Ukuran foto bukti tidak boleh melebihi 5 MB.');
            }

            $proofPhotoPath = $photo->store("utility_proofs/{$meter->id}", 'local');
        }

        // 7. Status Pembacaan
        // Jika pencatat adalah Owner atau Manajer, dapat langsung disetujui jika dispesifikasi;
        // selain itu default 'pending_review'
        $initialStatus = $data['status'] ?? UtilityReadingStatus::PENDING_REVIEW->value;
        if (!in_array($initialStatus, [UtilityReadingStatus::DRAFT->value, UtilityReadingStatus::PENDING_REVIEW->value, UtilityReadingStatus::APPROVED->value])) {
            $initialStatus = UtilityReadingStatus::PENDING_REVIEW->value;
        }

        return DB::transaction(function () use (
            $meter,
            $roomId,
            $bookingId,
            $isPrepaidToken,
            $tokenAmount,
            $adminFee,
            $kwhAdded,
            $remainingKwh,
            $tokenCode,
            $tokenPayer,
            $previousMeter,
            $currentMeter,
            $usage,
            $ratePerUnit,
            $totalCost,
            $readingDate,
            $data,
            $proofPhotoPath,
            $initialStatus,
            $actor
        ) {
            $reading = UtilityReading::create([
                'meter_id' => $meter->id,
                'property_id' => $meter->property_id,
                'room_id' => $roomId,
                'booking_id' => $bookingId,
                'utility_type' => $meter->utility_type,
                'is_prepaid_token' => $isPrepaidToken,
                'token_amount' => $isPrepaidToken ? number_format($tokenAmount, 2, '.', '') : null,
                'admin_fee' => $isPrepaidToken ? number_format($adminFee, 2, '.', '') : 0,
                'kwh_added' => $isPrepaidToken ? number_format($kwhAdded, 2, '.', '') : null,
                'remaining_kwh' => $isPrepaidToken ? number_format($remainingKwh, 2, '.', '') : null,
                'token_code' => $tokenCode,
                'token_payer' => $tokenPayer,
                'previous_meter' => number_format($previousMeter, 2, '.', ''),
                'current_meter' => number_format($currentMeter, 2, '.', ''),
                'usage' => number_format($usage, 2, '.', ''),
                'rate_per_unit' => number_format($ratePerUnit, 2, '.', ''),
                'total_cost' => number_format($totalCost, 2, '.', ''),
                'reading_date' => $readingDate,
                'period_start' => $data['period_start'] ?? null,
                'period_end' => $data['period_end'] ?? null,
                'proof_photo' => $proofPhotoPath,
                'status' => $initialStatus,
                'recorded_by' => $actor->id,
                'reviewed_by' => $initialStatus === UtilityReadingStatus::APPROVED->value ? $actor->id : null,
                'reviewed_at' => $initialStatus === UtilityReadingStatus::APPROVED->value ? now() : null,
                'is_billed' => false,
                'notes' => $data['notes'] ?? null,
            ]);

            // Audit Trail Log
            UtilityReadingLog::create([
                'utility_reading_id' => $reading->id,
                'user_id' => $actor->id,
                'action' => 'recorded',
                'new_data' => [
                    'current_meter' => $currentMeter,
                    'previous_meter' => $previousMeter,
                    'usage' => $usage,
                    'rate_per_unit' => $ratePerUnit,
                    'total_cost' => $totalCost,
                    'status' => $initialStatus,
                ],
                'notes' => 'Pembacaan meter dicatat oleh ' . $actor->name,
            ]);

            // Update meter current reading jika status disetujui
            if ($initialStatus === UtilityReadingStatus::APPROVED->value) {
                $meter->update(['current_reading' => number_format($currentMeter, 2, '.', '')]);
                $this->syncOperationalUtilityExpense($reading, $actor);
            }

            return $reading;
        });
    }

    /**
     * Otomatis catat biaya utilitas (Token PLN / Listrik / Air) yang ditanggung kos/operasional
     * ke Pengeluaran Operasional (Expense + ExpensePayment + Jurnal Akuntansi) secara idempoten.
     */
    protected function syncOperationalUtilityExpense(UtilityReading $reading, User $actor): ?\App\Models\Expense
    {
        if ($reading->expense_id !== null || (float) $reading->total_cost <= 0) {
            return null;
        }

        $reading->loadMissing('meter');
        $meter = $reading->meter;

        $isOperationalExpense = ($reading->is_prepaid_token && $reading->token_payer === 'owner_operational')
            || (!$reading->is_prepaid_token && $meter && ($meter->isOperational() || ($meter->isShared() && !$reading->room_id)));

        if (!$isOperationalExpense) {
            return null;
        }

        // Pastikan kategori 'Listrik & Air' (electricity_water) tersedia
        $expenseService = app(\App\Services\Finance\ExpenseService::class);
        $expenseService->seedDefaultCategoriesIfEmpty($reading->property_id);

        $category = \App\Models\ExpenseCategory::where('code', 'electricity_water')
            ->where(function ($q) use ($reading) {
                $q->where('property_id', $reading->property_id)->orWhereNull('property_id');
            })
            ->orderByRaw('property_id IS NULL')
            ->first();

        if (!$category) {
            $category = \App\Models\ExpenseCategory::create([
                'property_id' => $reading->property_id,
                'code' => 'electricity_water',
                'name' => 'Listrik & Air',
                'description' => 'Biaya utilitas PLN dan PDAM operasional',
                'is_active' => true,
            ]);
        }

        $amount = round((float) $reading->total_cost, 2);
        $meterNo = $meter?->meter_number ?? '-';
        $title = $reading->is_prepaid_token
            ? "Isi Token PLN Operasional ({$meterNo})"
            : "Biaya {$reading->utility_type->label()} Operasional ({$meterNo})";

        $descParts = [];
        if ($reading->is_prepaid_token) {
            if ((float) $reading->kwh_added > 0) {
                $descParts[] = '+' . number_format((float) $reading->kwh_added, 2) . ' kWh';
            }
            if ($reading->token_code) {
                $descParts[] = 'Kode: ' . $reading->token_code;
            }
        } else {
            $descParts[] = 'Pemakaian ' . number_format((float) $reading->usage, 2) . ' ' . ($meter?->unit ?? '');
        }
        if ($reading->notes) {
            $descParts[] = $reading->notes;
        }

        $expense = \App\Models\Expense::create([
            'expense_number' => 'EXP-UTL-' . date('Ymd') . '-' . strtoupper(Str::random(5)),
            'property_id' => $reading->property_id,
            'expense_category_id' => $category->id,
            'user_id' => $actor->id,
            'title' => $title,
            'description' => implode(' • ', $descParts) ?: 'Pencatatan utilitas operasional otomatis',
            'amount' => $amount,
            'paid_amount' => $amount,
            'expense_date' => $reading->reading_date->format('Y-m-d'),
            'payment_method' => 'cash',
            'vendor_name' => $reading->utility_type->value === 'water' ? 'PDAM / Air' : 'PLN',
            'reference_number' => $reading->token_code ?: $meterNo,
            'approval_status' => \App\Enums\ExpenseApprovalStatus::APPROVED,
            'payment_status' => \App\Enums\ExpensePaymentStatus::PAID,
            'approved_by' => $actor->id,
            'approved_at' => now(),
            'paid_by' => $actor->id,
            'paid_at' => now(),
        ]);

        $expensePayment = \App\Models\ExpensePayment::create([
            'expense_id' => $expense->id,
            'payment_number' => 'EXPPAY-' . date('Ymd') . '-' . strtoupper(Str::random(6)),
            'amount' => $amount,
            'payment_date' => $reading->reading_date->format('Y-m-d'),
            'payment_method' => 'cash',
            'recorded_by' => $actor->id,
            'notes' => 'Pembayaran otomatis dari pencatatan utilitas #' . $reading->id,
        ]);

        $reading->update(['expense_id' => $expense->id]);

        // Posting otomatis ke Jurnal Akuntansi
        app(\App\Services\Accounting\JournalPostingService::class)->postExpensePaymentJournal($expensePayment, $actor);

        return $expense;
    }

    /**
     * Tinjau dan setujui / tolak pembacaan meter
     */
    public function reviewReading(UtilityReading $reading, string $status, ?string $rejectionReason, User $actor): UtilityReading
    {
        if ($actor->isTenant() || $actor->isStaff()) {
            throw new DomainException('Hanya Pemilik, Manajer, atau Kasir yang dapat meninjau pembacaan meter.');
        }

        $this->authorizePropertyAccess($actor, $reading->property_id);

        if ($reading->is_billed || $reading->invoice_id !== null) {
            throw new DomainException('Pembacaan ini sudah ditagihkan ke invoice dan tidak dapat diubah statusnya.');
        }

        if (!in_array($status, [UtilityReadingStatus::APPROVED->value, UtilityReadingStatus::REJECTED->value])) {
            throw new DomainException('Status review tidak valid. Pilih disetujui atau ditolak.');
        }

        if ($status === UtilityReadingStatus::REJECTED->value && empty(trim($rejectionReason ?? ''))) {
            throw new DomainException('Alasan penolakan wajib diisi saat menolak pembacaan meter.');
        }

        return DB::transaction(function () use ($reading, $status, $rejectionReason, $actor) {
            $prevStatus = $reading->status->value;

            $reading->update([
                'status' => $status,
                'rejection_reason' => $status === UtilityReadingStatus::REJECTED->value ? $rejectionReason : null,
                'reviewed_by' => $actor->id,
                'reviewed_at' => now(),
            ]);

            if ($status === UtilityReadingStatus::APPROVED->value && $reading->meter) {
                $reading->meter->update([
                    'current_reading' => $reading->current_meter,
                ]);
                $this->syncOperationalUtilityExpense($reading, $actor);
            }

            UtilityReadingLog::create([
                'utility_reading_id' => $reading->id,
                'user_id' => $actor->id,
                'action' => $status,
                'previous_data' => ['status' => $prevStatus],
                'new_data' => [
                    'status' => $status,
                    'rejection_reason' => $rejectionReason,
                ],
                'notes' => $status === UtilityReadingStatus::APPROVED->value
                    ? 'Pembacaan disetujui oleh ' . $actor->name
                    : 'Pembacaan ditolak oleh ' . $actor->name . '. Alasan: ' . $rejectionReason,
            ]);

            return $reading;
        });
    }

    /**
     * Koreksi pembacaan meter dengan audit log ketat (nilai lama, baru, aktor, alasan)
     */
    public function correctReading(UtilityReading $reading, float $newCurrentMeter, string $reason, User $actor): UtilityReading
    {
        if ($actor->isTenant() || $actor->isStaff() || $actor->isCashier()) {
            throw new DomainException('Hanya Pemilik atau Manajer yang berwenang melakukan koreksi teknis pembacaan meter.');
        }

        $this->authorizePropertyAccess($actor, $reading->property_id);

        if ($reading->is_billed || $reading->invoice_id !== null) {
            throw new DomainException('Pembacaan yang telah ditagihkan ke invoice tidak boleh dikoreksi langsung. Hubungi kasir untuk penyesuaian invoice.');
        }

        if (empty(trim($reason))) {
            throw new DomainException('Alasan koreksi pembacaan meter wajib diisi.');
        }

        $previousMeter = (float) $reading->previous_meter;
        if ($newCurrentMeter < $previousMeter) {
            throw new DomainException("Nilai koreksi ({$newCurrentMeter}) tidak boleh lebih kecil dari pembacaan sebelumnya ({$previousMeter}).");
        }

        $newUsage = round($newCurrentMeter - $previousMeter, 2);
        $ratePerUnit = (float) $reading->rate_per_unit;
        $newTotalCost = round($newUsage * $ratePerUnit, 2);

        return DB::transaction(function () use ($reading, $newCurrentMeter, $newUsage, $newTotalCost, $reason, $actor) {
            $oldData = [
                'current_meter' => (float) $reading->current_meter,
                'usage' => (float) $reading->usage,
                'total_cost' => (float) $reading->total_cost,
            ];

            $reading->update([
                'current_meter' => number_format($newCurrentMeter, 2, '.', ''),
                'usage' => number_format($newUsage, 2, '.', ''),
                'total_cost' => number_format($newTotalCost, 2, '.', ''),
            ]);

            if ($reading->status === UtilityReadingStatus::APPROVED && $reading->meter) {
                $reading->meter->update([
                    'current_reading' => number_format($newCurrentMeter, 2, '.', ''),
                ]);
            }

            UtilityReadingLog::create([
                'utility_reading_id' => $reading->id,
                'user_id' => $actor->id,
                'action' => 'corrected',
                'previous_data' => $oldData,
                'new_data' => [
                    'current_meter' => $newCurrentMeter,
                    'usage' => $newUsage,
                    'total_cost' => $newTotalCost,
                ],
                'notes' => 'Koreksi pembacaan: ' . $reason,
            ]);

            return $reading;
        });
    }

    /**
     * Koreksi data pencatatan Token PLN (Prabayar) dengan audit trail
     */
    public function correctTokenReading(UtilityReading $reading, array $data, string $reason, User $actor): UtilityReading
    {
        if ($actor->isTenant() || $actor->isStaff() || $actor->isCashier()) {
            throw new DomainException('Hanya Pemilik atau Manajer yang berwenang melakukan koreksi pencatatan token.');
        }

        $this->authorizePropertyAccess($actor, $reading->property_id);

        if ($reading->is_billed || $reading->invoice_id !== null) {
            throw new DomainException('Transaksi token yang sudah ditagihkan ke invoice tidak boleh dikoreksi langsung.');
        }

        if (empty(trim($reason))) {
            throw new DomainException('Alasan koreksi wajib diisi.');
        }

        $tokenAmount = round((float) ($data['token_amount'] ?? $reading->token_amount ?? 0), 2);
        $adminFee = round((float) ($data['admin_fee'] ?? $reading->admin_fee ?? 0), 2);
        $kwhAdded = isset($data['kwh_added']) && $data['kwh_added'] !== '' ? round((float) $data['kwh_added'], 2) : (float) ($reading->kwh_added ?? 0);
        $remainingKwh = isset($data['remaining_kwh']) && $data['remaining_kwh'] !== '' ? round((float) $data['remaining_kwh'], 2) : (float) ($reading->remaining_kwh ?? $reading->current_meter ?? 0);
        $tokenCode = array_key_exists('token_code', $data) ? (trim((string) $data['token_code']) ?: null) : $reading->token_code;
        $tokenPayer = $data['token_payer'] ?? $reading->token_payer ?? 'tenant_billed';
        $totalCost = round($tokenAmount + $adminFee, 2);
        $ratePerUnit = ($kwhAdded > 0 && $totalCost > 0) ? round($totalCost / $kwhAdded, 2) : 0.00;

        return DB::transaction(function () use ($reading, $tokenAmount, $adminFee, $kwhAdded, $remainingKwh, $tokenCode, $tokenPayer, $totalCost, $ratePerUnit, $reason, $actor) {
            $oldData = [
                'token_amount' => (float) $reading->token_amount,
                'admin_fee' => (float) $reading->admin_fee,
                'kwh_added' => (float) $reading->kwh_added,
                'remaining_kwh' => (float) $reading->remaining_kwh,
                'token_code' => $reading->token_code,
                'token_payer' => $reading->token_payer,
                'total_cost' => (float) $reading->total_cost,
            ];

            $reading->update([
                'token_amount' => number_format($tokenAmount, 2, '.', ''),
                'admin_fee' => number_format($adminFee, 2, '.', ''),
                'kwh_added' => number_format($kwhAdded, 2, '.', ''),
                'remaining_kwh' => number_format($remainingKwh, 2, '.', ''),
                'token_code' => $tokenCode,
                'token_payer' => $tokenPayer,
                'current_meter' => number_format($remainingKwh, 2, '.', ''),
                'usage' => number_format($kwhAdded, 2, '.', ''),
                'rate_per_unit' => number_format($ratePerUnit, 2, '.', ''),
                'total_cost' => number_format($totalCost, 2, '.', ''),
            ]);

            if ($reading->status === UtilityReadingStatus::APPROVED && $reading->meter) {
                $reading->meter->update([
                    'current_reading' => number_format($remainingKwh, 2, '.', ''),
                ]);
            }

            UtilityReadingLog::create([
                'utility_reading_id' => $reading->id,
                'user_id' => $actor->id,
                'action' => 'corrected',
                'previous_data' => $oldData,
                'new_data' => [
                    'token_amount' => $tokenAmount,
                    'admin_fee' => $adminFee,
                    'kwh_added' => $kwhAdded,
                    'remaining_kwh' => $remainingKwh,
                    'token_code' => $tokenCode,
                    'token_payer' => $tokenPayer,
                    'total_cost' => $totalCost,
                ],
                'notes' => 'Koreksi token PLN: ' . $reason,
            ]);

            return $reading;
        });
    }
    // ==========================================

    /**
     * Pratinjau perhitungan tagihan utilitas sebelum diterbitkan
     */
    public function previewBill(int $readingId, User $actor): array
    {
        $reading = UtilityReading::with(['meter', 'property', 'room.roomType', 'booking.user'])
            ->findOrFail($readingId);

        $this->authorizePropertyAccess($actor, $reading->property_id);

        $tariff = $this->getEffectiveTariff($reading->property_id, $reading->utility_type, $reading->reading_date);

        return [
            'reading_id' => $reading->id,
            'property' => [
                'id' => $reading->property->id,
                'name' => $reading->property->name,
            ],
            'room' => $reading->room ? [
                'id' => $reading->room->id,
                'room_number' => $reading->room->room_number,
                'type' => $reading->room->roomType?->name,
            ] : null,
            'meter' => [
                'id' => $reading->meter?->id,
                'number' => $reading->meter?->meter_number,
                'type' => $reading->meter?->meter_type?->label() ?? 'Individual',
                'unit' => $reading->meter?->unit ?? $reading->utility_type->defaultUnit(),
            ],
            'utility_type' => $reading->utility_type->value,
            'utility_type_label' => $reading->utility_type->label(),
            'reading_date' => $reading->reading_date->format('Y-m-d'),
            'period_start' => $reading->period_start?->format('Y-m-d'),
            'period_end' => $reading->period_end?->format('Y-m-d'),
            'previous_meter' => (float) $reading->previous_meter,
            'current_meter' => (float) $reading->current_meter,
            'usage' => (float) $reading->usage,
            'rate_per_unit' => (float) $reading->rate_per_unit,
            'tariff_configured_rate' => $tariff ? (float) $tariff->rate_per_unit : null,
            'total_cost' => (float) $reading->total_cost,
            'status' => $reading->status->value,
            'is_billed' => (bool) $reading->is_billed,
            'invoice_id' => $reading->invoice_id,
            'booking' => $reading->booking ? [
                'id' => $reading->booking->id,
                'booking_code' => $reading->booking->booking_code,
                'tenant_name' => $reading->booking->user?->name,
            ] : null,
        ];
    }

    /**
     * Terbitkan tagihan utilitas ke sistem invoice existing secara idempoten
     * Menjamin tidak ada penagihan ganda menggunakan row-level locking (lockForUpdate)
     */
    public function generateUtilityInvoice(int $readingId, User $actor, ?int $targetInvoiceId = null): Invoice
    {
        if ($actor->isTenant() || $actor->isStaff()) {
            throw new DomainException('Hanya Pemilik, Manajer, atau Kasir yang berwenang menerbitkan tagihan utilitas.');
        }

        return DB::transaction(function () use ($readingId, $actor, $targetInvoiceId) {
            // Lock row reading untuk mencegah race condition atau double billing
            $reading = UtilityReading::with(['meter', 'property', 'room', 'booking.user'])
                ->where('id', $readingId)
                ->lockForUpdate()
                ->firstOrFail();

            $this->authorizePropertyAccess($actor, $reading->property_id);

            if ($reading->is_billed || $reading->invoice_id) {
                throw new DomainException(
                    "Tagihan untuk pembacaan meter ini sudah pernah diterbitkan sebelumnya (Invoice ID: {$reading->invoice_id})."
                );
            }

            if ($reading->status !== UtilityReadingStatus::APPROVED) {
                throw new DomainException(
                    "Pembacaan meter harus disetujui terlebih dahulu sebelum dapat diterbitkan menjadi tagihan. Status saat ini: {$reading->status->label()}."
                );
            }

            if ($reading->is_prepaid_token && $reading->token_payer === 'owner_operational') {
                throw new DomainException('Transaksi Token PLN ini ditanggung oleh Operasional Kos dan tidak ditagihkan ke penyewa.');
            }

            if ($reading->is_prepaid_token && $reading->token_payer === 'tenant_self') {
                throw new DomainException('Transaksi Token PLN ini diisi mandiri oleh penyewa sehingga tidak perlu dibuatkan tagihan.');
            }

            // Tentukan penyewa tujuan tagihan
            $tenantId = null;
            $bookingId = $reading->booking_id;

            if ($reading->booking) {
                $tenantId = $reading->booking->user_id;
            } elseif ($reading->room_id) {
                $activeBooking = Booking::where('room_id', $reading->room_id)
                    ->whereIn('status', ['confirmed', 'active'])
                    ->latest('id')
                    ->first();

                if ($activeBooking) {
                    $tenantId = $activeBooking->user_id;
                    $bookingId = $activeBooking->id;
                    $reading->booking_id = $bookingId;
                }
            }

            if (!$tenantId && !$targetInvoiceId) {
                throw new DomainException(
                    'Tidak ditemukan data penyewa aktif untuk kamar ini. Lampirkan ke invoice existing atau pastikan kamar berpenyewa.'
                );
            }

            $cost = round((float) $reading->total_cost, 2);
            $unit = $reading->meter?->unit ?? $reading->utility_type->defaultUnit();
            $roomName = $reading->room
                ? "Kamar {$reading->room->room_number}"
                : ($reading->meter?->isOperational() ? 'Operasional Kos' : 'Meter Bersama');
            if ($reading->is_prepaid_token) {
                $itemName = "Isi Token PLN ({$roomName})" . ($reading->token_code ? " • Kode: {$reading->token_code}" : '');
                $itemQuantity = (float) $reading->kwh_added > 0 ? (float) $reading->kwh_added : 1;
                $itemUnit = (float) $reading->kwh_added > 0 ? 'kWh' : 'token';
                $itemRate = (float) $reading->kwh_added > 0 ? (float) $reading->rate_per_unit : $cost;
            } else {
                $itemName = "Tagihan {$reading->utility_type->label()} ({$roomName})";
                $itemQuantity = $reading->usage;
                $itemUnit = $unit;
                $itemRate = $reading->rate_per_unit;
            }

            $metadataSnapshot = [
                'reading_id' => $reading->id,
                'meter_id' => $reading->meter_id,
                'meter_number' => $reading->meter?->meter_number,
                'previous_meter' => (float) $reading->previous_meter,
                'current_meter' => (float) $reading->current_meter,
                'usage' => (float) $reading->usage,
                'unit' => $unit,
                'rate' => (float) $reading->rate_per_unit,
                'reading_date' => $reading->reading_date->format('Y-m-d'),
                'period_start' => $reading->period_start?->format('Y-m-d'),
                'period_end' => $reading->period_end?->format('Y-m-d'),
                'issued_by' => $actor->name,
                'issued_at' => now()->toIso8601String(),
            ];

            if ($targetInvoiceId) {
                // Skenario A: Tambahkan item ke Invoice existing
                $invoice = Invoice::where('id', $targetInvoiceId)->lockForUpdate()->firstOrFail();

                if ($invoice->property_id !== $reading->property_id) {
                    throw new DomainException('Invoice tujuan harus berada pada properti yang sama.');
                }

                if ($invoice->status === InvoiceStatus::PAID) {
                    throw new DomainException('Tidak dapat menambahkan tagihan utilitas ke invoice yang sudah lunas.');
                }

                InvoiceItem::create([
                    'invoice_id' => $invoice->id,
                    'item_type' => $reading->utility_type->value,
                    'name' => $itemName,
                    'quantity' => $itemQuantity,
                    'unit' => $itemUnit,
                    'rate' => $itemRate,
                    'amount' => $cost,
                    'metadata' => $metadataSnapshot,
                ]);

                $newSubtotal = round((float) $invoice->subtotal + $cost, 2);
                $newTotal = round((float) $invoice->total_amount + $cost, 2);

                $invoice->update([
                    'subtotal' => number_format($newSubtotal, 2, '.', ''),
                    'total_amount' => number_format($newTotal, 2, '.', ''),
                ]);

                $invoice->syncPaidAmountAndStatus();
            } else {
                // Skenario B: Terbitkan Invoice baru khusus tagihan utilitas
                $invoiceNumber = 'INV-UTL-' . date('Ymd') . '-' . strtoupper(Str::random(5));

                $invoice = Invoice::create([
                    'invoice_number' => $invoiceNumber,
                    'property_id' => $reading->property_id,
                    'booking_id' => $bookingId,
                    'user_id' => $tenantId,
                    'invoice_type' => $reading->utility_type->value,
                    'period_start' => $reading->period_start ?? $reading->reading_date,
                    'period_end' => $reading->period_end ?? $reading->reading_date,
                    'subtotal' => number_format($cost, 2, '.', ''),
                    'discount' => 0.00,
                    'penalty' => 0.00,
                    'total_amount' => number_format($cost, 2, '.', ''),
                    'paid_amount' => 0.00,
                    'status' => InvoiceStatus::UNPAID,
                    'due_date' => now()->addDays(7)->toDateString(),
                ]);

                InvoiceItem::create([
                    'invoice_id' => $invoice->id,
                    'item_type' => $reading->utility_type->value,
                    'name' => $itemName,
                    'quantity' => $itemQuantity,
                    'unit' => $itemUnit,
                    'rate' => $itemRate,
                    'amount' => $cost,
                    'metadata' => $metadataSnapshot,
                ]);
            }

            // Kunci reading agar idempoten dan tidak dapat ditagihkan lagi
            $reading->update([
                'invoice_id' => $invoice->id,
                'is_billed' => true,
            ]);

            // Audit Trail
            UtilityReadingLog::create([
                'utility_reading_id' => $reading->id,
                'user_id' => $actor->id,
                'action' => 'billed',
                'new_data' => [
                    'invoice_id' => $invoice->id,
                    'invoice_number' => $invoice->invoice_number,
                    'amount' => $cost,
                ],
                'notes' => "Tagihan diterbitkan ke Invoice #{$invoice->invoice_number} oleh {$actor->name}",
            ]);

            return $invoice;
        });
    }

    /**
     * Dapatkan path file foto bukti privat jika pengguna memiliki hak akses
     */
    public function getAuthorizedProofPhotoPath(UtilityReading $reading, User $user): string
    {
        if (empty($reading->proof_photo)) {
            throw new DomainException('Foto bukti tidak tersedia untuk pembacaan meter ini.');
        }

        // Cek otorisasi akses:
        // 1. Super Admin
        // 2. Pemilik / Manajer / Staf dari properti terkait
        // 3. Penyewa yang terikat dengan kamar/booking pembacaan ini
        $isAuthorized = false;

        if ($user->isSuperAdmin()) {
            $isAuthorized = true;
        } elseif (!$user->isTenant()) {
            $isAuthorized = DB::table('property_users')
                ->where('user_id', $user->id)
                ->where('property_id', $reading->property_id)
                ->exists();
        } else {
            // Tenant
            if ($reading->booking_id) {
                $isAuthorized = Booking::where('id', $reading->booking_id)
                    ->where('user_id', $user->id)
                    ->exists();
            } elseif ($reading->room_id) {
                $isAuthorized = Booking::where('room_id', $reading->room_id)
                    ->where('user_id', $user->id)
                    ->whereIn('status', ['confirmed', 'active'])
                    ->exists();
            }
        }

        if (!$isAuthorized) {
            throw new DomainException('Anda tidak berhak melihat foto bukti pembacaan meter ini.');
        }

        if (!Storage::disk('local')->exists($reading->proof_photo)) {
            throw new DomainException('Berkas foto bukti tidak ditemukan di penyimpanan server.');
        }

        return Storage::disk('local')->path($reading->proof_photo);
    }
}
