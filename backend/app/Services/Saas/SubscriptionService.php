<?php

namespace App\Services\Saas;

use App\Enums\Role;
use App\Models\Property;
use App\Models\Room;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\SubscriptionUpgradeRequest;
use App\Models\User;
use DomainException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class SubscriptionService
{
    /**
     * Pastikan paket default Free & Pro selalu tersedia.
     */
    public function ensureDefaultPlansExist(): void
    {
        if (!SubscriptionPlan::where('code', SubscriptionPlan::CODE_FREE)->exists()) {
            SubscriptionPlan::create([
                'code' => SubscriptionPlan::CODE_FREE,
                'name' => 'Free',
                'description' => 'Cocok untuk pemilik kos pemula yang mengelola hingga 5 kamar.',
                'price_monthly' => 0,
                'price_semiannual' => 0,
                'price_yearly' => 0,
                'max_rooms' => 5,
                'max_properties' => 1,
                'has_financial_reports' => false,
                'has_accounting' => false,
                'has_export' => false,
                'features' => [
                    'Maksimal 5 kamar aktif',
                    'Maksimal 1 properti kos/guesthouse',
                    'KPI ringkas pada Dashboard Utama',
                    'Manajemen booking, tagihan & verifikasi pembayaran',
                    'Pengajuan tayang di Marketplace Publik (dengan izin Master Admin)',
                ],
                'is_active' => true,
            ]);
        }

        if (!SubscriptionPlan::where('code', SubscriptionPlan::CODE_PRO)->exists()) {
            SubscriptionPlan::create([
                'code' => SubscriptionPlan::CODE_PRO,
                'name' => 'Pro',
                'description' => 'Solusi lengkap tanpa batas kamar untuk pengelolaan kos & guesthouse profesional.',
                'price_monthly' => 20000,
                'price_semiannual' => 100000,
                'price_yearly' => 200000,
                'max_rooms' => null,
                'max_properties' => null,
                'has_financial_reports' => true,
                'has_accounting' => true,
                'has_export' => true,
                'features' => [
                    'Kamar tanpa batas (Unlimited)',
                    'Multi-properti tanpa batas',
                    'Dashboard Keuangan & Analitik lengkap',
                    'Laporan Pendapatan, Pengeluaran, Arus Kas, Piutang & Laba Rugi',
                    'Modul Akuntansi Double-Entry, COA, Jurnal & Neraca',
                    'Ekspor laporan CSV/Excel & prioritas verifikasi Marketplace',
                ],
                'is_active' => true,
            ]);
        }
    }

    public function getFreePlan(): SubscriptionPlan
    {
        $this->ensureDefaultPlansExist();

        return SubscriptionPlan::where('code', SubscriptionPlan::CODE_FREE)->firstOrFail();
    }

    public function getProPlan(): SubscriptionPlan
    {
        $this->ensureDefaultPlansExist();

        return SubscriptionPlan::where('code', SubscriptionPlan::CODE_PRO)->firstOrFail();
    }

    /**
     * Resolusi akun Owner pemilik properti dari user yang sedang login (Owner maupun staf cabangnya).
     */
    public function resolveOwnerForUser(User $user, ?int $propertyId = null): ?User
    {
        if ($user->isMasterAdmin()) {
            return null;
        }

        if ($user->isOwner()) {
            return $user;
        }

        if ($propertyId) {
            $property = Property::find($propertyId);
            if ($property) {
                if ($property->owner_id) {
                    return User::find($property->owner_id);
                }
                $pivotOwner = $property->users()->wherePivot('role', 'owner')->first();
                if ($pivotOwner) {
                    return $pivotOwner;
                }
            }
        }

        $userPropertyIds = $user->properties()->pluck('properties.id')->toArray();
        if (empty($userPropertyIds)) {
            return null;
        }

        $ownerId = Property::whereIn('id', $userPropertyIds)
            ->whereNotNull('owner_id')
            ->value('owner_id');

        if ($ownerId) {
            return User::find($ownerId);
        }

        $pivotOwnerId = DB::table('property_users')
            ->whereIn('property_id', $userPropertyIds)
            ->where('role', 'owner')
            ->value('user_id');

        return $pivotOwnerId ? User::find($pivotOwnerId) : null;
    }

    /**
     * Dapatkan objek Subscription aktif untuk Owner.
     */
    public function getActiveSubscriptionForOwner(User $owner): ?Subscription
    {
        $subscription = Subscription::with('plan')
            ->where('user_id', $owner->id)
            ->where('status', Subscription::STATUS_ACTIVE)
            ->latest('id')
            ->first();

        if ($subscription && $subscription->isCurrentlyActive()) {
            return $subscription;
        }

        return null;
    }

    /**
     * Dapatkan paket SaaS aktif untuk user (Master Admin dianggap Pro / unlimited).
     */
    public function getActivePlanForUser(User $user, ?int $propertyId = null): SubscriptionPlan
    {
        if ($user->isMasterAdmin()) {
            return $this->getProPlan();
        }

        $owner = $this->resolveOwnerForUser($user, $propertyId);
        if (!$owner) {
            return $this->getFreePlan();
        }

        $subscription = $this->getActiveSubscriptionForOwner($owner);
        if ($subscription && $subscription->plan) {
            return $subscription->plan;
        }

        return $this->getFreePlan();
    }

    /**
     * Ambil semua ID properti yang dimiliki oleh seorang Owner.
     */
    public function getOwnedPropertyIds(User $owner): array
    {
        $directIds = Property::where('owner_id', $owner->id)->pluck('id')->toArray();
        $pivotIds = DB::table('property_users')
            ->where('user_id', $owner->id)
            ->where('role', 'owner')
            ->pluck('property_id')
            ->toArray();

        return array_values(array_unique(array_merge($directIds, $pivotIds)));
    }

    /**
     * Ringkasan kuota & status langganan untuk Owner (atau user yang bekerja di bawah Owner).
     */
    public function getUsageForUser(User $user): array
    {
        if ($user->isMasterAdmin()) {
            $pro = $this->getProPlan();
            return [
                'is_master_admin' => true,
                'owner' => null,
                'subscription' => null,
                'plan' => $pro,
                'is_pro' => true,
                'is_free' => false,
                'properties_count' => Property::count(),
                'rooms_count' => Room::count(),
                'max_properties' => null,
                'max_rooms' => null,
                'can_add_property' => true,
                'can_add_room' => true,
                'rooms_remaining' => null,
                'properties_remaining' => null,
                'has_financial_reports' => true,
                'has_accounting' => true,
                'has_export' => true,
            ];
        }

        $owner = $this->resolveOwnerForUser($user);
        $plan = $this->getActivePlanForUser($user);
        $subscription = $owner ? $this->getActiveSubscriptionForOwner($owner) : null;

        $propertyIds = $owner ? $this->getOwnedPropertyIds($owner) : [];
        $propertiesCount = count($propertyIds);
        $roomsCount = empty($propertyIds) ? 0 : Room::whereIn('property_id', $propertyIds)->count();

        $maxRooms = $plan->max_rooms;
        $maxProperties = $plan->max_properties;

        return [
            'is_master_admin' => false,
            'owner' => $owner,
            'subscription' => $subscription,
            'plan' => $plan,
            'is_pro' => $plan->isPro(),
            'is_free' => $plan->isFree(),
            'properties_count' => $propertiesCount,
            'rooms_count' => $roomsCount,
            'max_properties' => $maxProperties,
            'max_rooms' => $maxRooms,
            'can_add_property' => $maxProperties === null || $propertiesCount < $maxProperties,
            'can_add_room' => $maxRooms === null || $roomsCount < $maxRooms,
            'rooms_remaining' => $maxRooms === null ? null : max(0, $maxRooms - $roomsCount),
            'properties_remaining' => $maxProperties === null ? null : max(0, $maxProperties - $propertiesCount),
            'has_financial_reports' => (bool) $plan->has_financial_reports,
            'has_accounting' => (bool) $plan->has_accounting,
            'has_export' => (bool) $plan->has_export,
        ];
    }

    /**
     * Validasi kuota tambah kamar sesuai paket SaaS (Free maks. 5 kamar).
     */
    public function assertCanCreateRoom(User $actor, int $propertyId): void
    {
        if ($actor->isMasterAdmin()) {
            return;
        }

        $owner = $this->resolveOwnerForUser($actor, $propertyId);
        if (!$owner) {
            return;
        }

        $plan = $this->getActivePlanForUser($owner, $propertyId);
        if ($plan->max_rooms === null) {
            return;
        }

        $propertyIds = $this->getOwnedPropertyIds($owner);
        $currentRooms = empty($propertyIds) ? 0 : Room::whereIn('property_id', $propertyIds)->count();

        if ($currentRooms >= $plan->max_rooms) {
            throw new DomainException(
                "Batas kuota paket {$plan->name} tercapai ({$currentRooms}/{$plan->max_rooms} kamar). " .
                "Upgrade ke paket Pro melalui menu Langganan SaaS untuk mengelola kamar tanpa batas."
            );
        }
    }

    /**
     * Validasi kuota tambah properti sesuai paket SaaS (Free maks. 1 properti).
     */
    public function assertCanCreateProperty(User $actor): void
    {
        if ($actor->isMasterAdmin()) {
            return;
        }

        $owner = $this->resolveOwnerForUser($actor);
        if (!$owner) {
            throw new DomainException('Hanya Owner atau Master Admin yang dapat menambah properti baru.');
        }

        $plan = $this->getActivePlanForUser($owner);
        if ($plan->max_properties === null) {
            return;
        }

        $currentProperties = count($this->getOwnedPropertyIds($owner));
        if ($currentProperties >= $plan->max_properties) {
            throw new DomainException(
                "Batas kuota paket {$plan->name} tercapai ({$currentProperties}/{$plan->max_properties} properti). " .
                "Upgrade ke paket Pro untuk menambah cabang properti tanpa batas."
            );
        }
    }

    /**
     * Cek apakah user berhak mengakses Dashboard Keuangan, Laporan Finansial & Akuntansi.
     */
    public function canAccessFinancialReports(User $user): bool
    {
        if ($user->isMasterAdmin()) {
            return true;
        }

        if ($user->isTenant()) {
            return false;
        }

        $plan = $this->getActivePlanForUser($user);

        return (bool) $plan->has_financial_reports;
    }

    /**
     * Cek apakah user berhak mengakses modul Akuntansi & Jurnal.
     */
    public function canAccessAccounting(User $user): bool
    {
        if ($user->isMasterAdmin()) {
            return true;
        }

        if ($user->isTenant()) {
            return false;
        }

        $plan = $this->getActivePlanForUser($user);

        return (bool) $plan->has_accounting;
    }

    /**
     * Assign paket langganan ke Owner (oleh sistem saat registrasi atau langsung oleh Master Admin).
     */
    public function assignPlanToOwner(
        User $owner,
        SubscriptionPlan $plan,
        ?User $assignedBy = null,
        ?string $notes = null,
        ?Carbon $endsAt = null
    ): Subscription {
        return DB::transaction(function () use ($owner, $plan, $assignedBy, $notes, $endsAt) {
            Subscription::where('user_id', $owner->id)
                ->where('status', Subscription::STATUS_ACTIVE)
                ->update(['status' => Subscription::STATUS_CANCELLED]);

            return Subscription::create([
                'user_id' => $owner->id,
                'subscription_plan_id' => $plan->id,
                'status' => Subscription::STATUS_ACTIVE,
                'starts_at' => now(),
                'ends_at' => $endsAt,
                'notes' => $notes,
                'assigned_by' => $assignedBy?->id,
            ]);
        });
    }

    /**
     * Owner mengajukan permintaan upgrade ke paket Pro.
     */
    public function submitUpgradeRequest(User $owner, array $data): SubscriptionUpgradeRequest
    {
        if (!$owner->isOwner()) {
            throw new DomainException('Hanya akun Pemilik Properti (Owner) yang dapat mengajukan upgrade paket.');
        }

        $hasPending = SubscriptionUpgradeRequest::where('user_id', $owner->id)
            ->where('status', SubscriptionUpgradeRequest::STATUS_PENDING)
            ->exists();

        if ($hasPending) {
            throw new DomainException('Anda sudah memiliki pengajuan upgrade yang sedang menunggu persetujuan Master Admin.');
        }

        $currentPlan = $this->getActivePlanForUser($owner);
        $targetPlan = isset($data['requested_plan_id'])
            ? SubscriptionPlan::findOrFail($data['requested_plan_id'])
            : $this->getProPlan();

        if ($currentPlan->id === $targetPlan->id && $currentPlan->isPro()) {
            throw new DomainException("Akun Anda sudah aktif pada paket {$targetPlan->name}.");
        }

        $cycleInput = $data['billing_cycle'] ?? 'monthly';
        $billingCycle = in_array($cycleInput, ['monthly', 'semiannual', 'yearly'], true) ? $cycleInput : 'monthly';
        $amount = $targetPlan->priceForCycle($billingCycle);

        return SubscriptionUpgradeRequest::create([
            'user_id' => $owner->id,
            'current_plan_id' => $currentPlan->id,
            'requested_plan_id' => $targetPlan->id,
            'billing_cycle' => $billingCycle,
            'amount' => $amount,
            'payment_reference' => $data['payment_reference'] ?? null,
            'payment_proof_path' => $data['payment_proof_path'] ?? null,
            'payment_notes' => $data['payment_notes'] ?? null,
            'status' => SubscriptionUpgradeRequest::STATUS_PENDING,
        ]);
    }

    /**
     * Master Admin menyetujui pengajuan upgrade paket Owner.
     */
    public function approveUpgradeRequest(SubscriptionUpgradeRequest $request, User $masterAdmin, ?string $adminNotes = null): Subscription
    {
        if (!$masterAdmin->isMasterAdmin()) {
            throw new DomainException('Hanya Master Admin SaaS yang berhak menyetujui upgrade paket.');
        }

        if ($request->status !== SubscriptionUpgradeRequest::STATUS_PENDING) {
            throw new DomainException('Pengajuan upgrade ini sudah diproses sebelumnya.');
        }

        return DB::transaction(function () use ($request, $masterAdmin, $adminNotes) {
            $endsAt = match ($request->billing_cycle) {
                'yearly' => now()->addYear(),
                'semiannual' => now()->addMonths(6),
                default => now()->addMonth(),
            };

            $subscription = $this->assignPlanToOwner(
                $request->user,
                $request->requestedPlan,
                $masterAdmin,
                $adminNotes ?: "Upgrade disetujui (siklus {$request->billing_cycle}).",
                $endsAt
            );

            $request->update([
                'status' => SubscriptionUpgradeRequest::STATUS_APPROVED,
                'reviewed_by' => $masterAdmin->id,
                'reviewed_at' => now(),
                'admin_notes' => $adminNotes,
            ]);

            return $subscription;
        });
    }

    /**
     * Master Admin menolak pengajuan upgrade paket Owner.
     */
    public function rejectUpgradeRequest(SubscriptionUpgradeRequest $request, User $masterAdmin, string $reason): SubscriptionUpgradeRequest
    {
        if (!$masterAdmin->isMasterAdmin()) {
            throw new DomainException('Hanya Master Admin SaaS yang berhak menolak upgrade paket.');
        }

        if ($request->status !== SubscriptionUpgradeRequest::STATUS_PENDING) {
            throw new DomainException('Pengajuan upgrade ini sudah diproses sebelumnya.');
        }

        $request->update([
            'status' => SubscriptionUpgradeRequest::STATUS_REJECTED,
            'reviewed_by' => $masterAdmin->id,
            'reviewed_at' => now(),
            'admin_notes' => $reason,
        ]);

        return $request->fresh();
    }
}
