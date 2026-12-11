<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SubscriptionPlan extends Model
{
    use HasFactory;

    public const CODE_FREE = 'free';
    public const CODE_PRO = 'pro';

    protected $fillable = [
        'code',
        'name',
        'description',
        'price_monthly',
        'price_semiannual',
        'price_yearly',
        'max_rooms',
        'max_properties',
        'has_financial_reports',
        'has_accounting',
        'has_export',
        'features',
        'is_active',
    ];

    protected $casts = [
        'price_monthly' => 'decimal:2',
        'price_semiannual' => 'decimal:2',
        'price_yearly' => 'decimal:2',
        'max_rooms' => 'integer',
        'max_properties' => 'integer',
        'has_financial_reports' => 'boolean',
        'has_accounting' => 'boolean',
        'has_export' => 'boolean',
        'features' => 'array',
        'is_active' => 'boolean',
    ];

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function isFree(): bool
    {
        return $this->code === self::CODE_FREE;
    }

    public function isPro(): bool
    {
        return $this->code !== self::CODE_FREE;
    }

    public function isUnlimitedRooms(): bool
    {
        return $this->max_rooms === null;
    }

    public function isUnlimitedProperties(): bool
    {
        return $this->max_properties === null;
    }

    public function priceForCycle(string $cycle): float
    {
        return match ($cycle) {
            'yearly' => (float) $this->price_yearly,
            'semiannual' => (float) $this->price_semiannual,
            default => (float) $this->price_monthly,
        };
    }
}
