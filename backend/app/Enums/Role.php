<?php

namespace App\Enums;

enum Role: string
{
    case MASTER_ADMIN = 'master_admin';
    case OWNER = 'owner';
    case MANAGER = 'manager';
    case RECEPTIONIST = 'receptionist';
    case STAFF = 'staff';
    case TENANT = 'tenant';

    public function label(): string
    {
        return match ($this) {
            self::MASTER_ADMIN => 'Master Admin SaaS',
            self::OWNER => 'Pemilik Properti',
            self::MANAGER => 'Pengelola Cabang',
            self::RECEPTIONIST => 'Resepsionis',
            self::STAFF => 'Staf Maintenance & Housekeeping',
            self::TENANT => 'Penyewa / Tamu',
        };
    }

    public function isStaffOrAdmin(): bool
    {
        return in_array($this, [
            self::MASTER_ADMIN,
            self::OWNER,
            self::MANAGER,
            self::RECEPTIONIST,
            self::STAFF,
        ]);
    }
}
