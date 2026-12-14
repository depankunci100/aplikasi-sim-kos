<?php

namespace App\Enums;

enum MeterType: string
{
    case INDIVIDUAL = 'individual';
    case SHARED = 'shared';
    case OPERATIONAL = 'operational';

    public function label(): string
    {
        return match ($this) {
            self::INDIVIDUAL => 'Individual (1 Kamar)',
            self::SHARED => 'Bersama (Komunal)',
            self::OPERATIONAL => 'Operasional Kos / Area Umum',
        };
    }
}
