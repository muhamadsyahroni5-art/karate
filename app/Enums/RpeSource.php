<?php

namespace App\Enums;

enum RpeSource: string
{
    case Athlete = 'athlete';
    case Staff = 'staff';

    public function label(): string
    {
        return match ($this) {
            self::Athlete => 'Atlet',
            self::Staff => 'Staf',
        };
    }
}
