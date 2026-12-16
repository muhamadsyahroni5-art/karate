<?php

namespace App\Enums;

enum DisciplineScope: string
{
    case All = 'all';
    case Kata = 'kata';
    case Kumite = 'kumite';

    public function label(): string
    {
        return match ($this) {
            self::All => 'Semua',
            self::Kata => 'Kata',
            self::Kumite => 'Kumite',
        };
    }
}
