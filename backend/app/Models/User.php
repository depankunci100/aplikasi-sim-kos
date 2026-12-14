<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Enums\Role;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

#[Fillable(['name', 'email', 'phone', 'role', 'owner_role_id', 'avatar_url', 'is_active', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => Role::class,
            'is_active' => 'boolean',
        ];
    }

    public function isMasterAdmin(): bool
    {
        return $this->role === Role::MASTER_ADMIN;
    }

    public function isSuperAdmin(): bool
    {
        return $this->isMasterAdmin();
    }

    public function isOwner(): bool
    {
        return $this->role === Role::OWNER;
    }

    public function isManager(): bool
    {
        return $this->role === Role::MANAGER;
    }

    public function isStaff(): bool
    {
        return $this->role === Role::STAFF;
    }

    public function isCashier(): bool
    {
        return $this->role === Role::RECEPTIONIST;
    }

    public function isTenant(): bool
    {
        return $this->role === Role::TENANT;
    }

    public function properties(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(Property::class, 'property_users')->withPivot('role')->withTimestamps();
    }

    public function expenses(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Expense::class, 'user_id');
    }

    public function approvedExpenses(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Expense::class, 'approved_by');
    }

    public function expensePayments(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(ExpensePayment::class, 'recorded_by');
    }

    public function depositLedgers(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(DepositLedger::class, 'tenant_id');
    }

    public function settlements(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(CheckOutSettlement::class, 'tenant_id');
    }

    public function hasRole(string ...$roles): bool
    {
        $currentRole = $this->role instanceof Role ? $this->role->value : (string) $this->role;
        $normalizedRoles = array_map(
            fn (string $r) => $r === 'super_admin' ? 'master_admin' : $r,
            $roles
        );
        return in_array($currentRole, $normalizedRoles, true);
    }

    public function canManageFinances(): bool
    {
        return $this->hasRole('master_admin', 'owner', 'manager', 'receptionist');
    }

    public function subscriptions(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function activeSubscription(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(Subscription::class)
            ->where('status', Subscription::STATUS_ACTIVE)
            ->latestOfMany();
    }

    public function subscriptionUpgradeRequests(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(SubscriptionUpgradeRequest::class);
    }

    public function ownedProperties(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Property::class, 'owner_id');
    }

    public function ownerRole(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(OwnerRole::class, 'owner_role_id');
    }

    public function customRoles(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(OwnerRole::class, 'owner_id');
    }

    /**
     * Cek apakah user boleh mengakses menu sidebar tertentu.
     * Owner & Master Admin selalu punya akses penuh.
     * Staf dengan custom OwnerRole mengikuti daftar allowed_menus-nya.
     */
    public function canAccessMenu(string $menuKey): bool
    {
        if ($this->isMasterAdmin() || $this->isOwner()) {
            return true;
        }

        if ($this->owner_role_id) {
            $customRole = $this->relationLoaded('ownerRole') ? $this->ownerRole : $this->ownerRole()->first();
            if ($customRole && $customRole->is_active) {
                return $customRole->hasMenu($menuKey);
            }
        }

        // Fallback default berdasarkan built-in Role enum
        return match ($menuKey) {
            'properties' => $this->hasRole('master_admin', 'owner', 'manager'),
            'pelunasan', 'payments', 'accounting' => $this->hasRole('master_admin', 'owner', 'manager', 'receptionist'),
            'buildings', 'room_types', 'rooms', 'assets', 'utility_meters', 'utility_tariffs', 'utility_readings', 'inspections', 'subscription' => $this->hasRole('master_admin', 'owner', 'manager', 'receptionist', 'staff'),
            'finance', 'expenses', 'expense_categories', 'reports' => !$this->isTenant(),
            default => true,
        };
    }

    public function canAccessAnyMenu(array $menuKeys): bool
    {
        foreach ($menuKeys as $key) {
            if ($this->canAccessMenu($key)) {
                return true;
            }
        }

        return false;
    }

    public function currentPlan(): ?SubscriptionPlan
    {
        return app(\App\Services\Saas\SubscriptionService::class)->getActivePlanForUser($this);
    }

    public function isProPlan(): bool
    {
        if ($this->isMasterAdmin()) {
            return true;
        }
        return $this->currentPlan()?->isPro() ?? false;
    }

    public function canAccessFinancialReports(): bool
    {
        return app(\App\Services\Saas\SubscriptionService::class)->canAccessFinancialReports($this);
    }

    public function tenantProfile(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(TenantProfile::class);
    }

    public function announcementReads(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(AnnouncementRead::class);
    }

    public function passwordResetLogs(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(PasswordResetLog::class);
    }

    public function bookings(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Booking::class);
    }

    /**
     * Daftar ID properti yang dapat diakses pengguna (dari relasi property_users).
     *
     * @return \Illuminate\Support\Collection<int, int>
     */
    public function accessiblePropertyIds(): \Illuminate\Support\Collection
    {
        return \Illuminate\Support\Facades\DB::table('property_users')
            ->where('user_id', $this->id)
            ->pluck('property_id')
            ->map(fn ($id) => (int) $id);
    }

    /**
     * Cek apakah pengguna memiliki akses ke properti tertentu.
     */
    public function hasPropertyAccess(int $propertyId): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        return \Illuminate\Support\Facades\DB::table('property_users')
            ->where('user_id', $this->id)
            ->where('property_id', $propertyId)
            ->exists();
    }
}

