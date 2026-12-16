<?php

namespace App\Enums;

enum AthleteStatus: string
{
    case Active = 'active';
    case Injured = 'injured';
    case Inactive = 'inactive';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Aktif',
            self::Injured => 'Cedera',
            self::Inactive => 'Nonaktif',
        };
    }
}
