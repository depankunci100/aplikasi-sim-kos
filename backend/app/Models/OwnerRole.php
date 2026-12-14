<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OwnerRole extends Model
{
    use HasFactory;

    protected $fillable = [
        'owner_id',
        'name',
        'slug',
        'base_role',
        'description',
        'allowed_menus',
        'is_active',
    ];

    protected $casts = [
        'allowed_menus' => 'array',
        'is_active' => 'boolean',
    ];

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'owner_role_id');
    }

    public function hasMenu(string $menuKey): bool
    {
        return in_array($menuKey, $this->allowed_menus ?? [], true);
    }

    public function baseRoleLabel(): string
    {
        return match ($this->base_role) {
            'manager' => 'Manajer Cabang',
            'receptionist' => 'Kasir / Resepsionis',
            default => 'Staf Lapangan',
        };
    }
}
