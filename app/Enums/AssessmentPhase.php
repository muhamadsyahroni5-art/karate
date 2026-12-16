<?php

namespace App\Enums;

enum AssessmentPhase: string
{
    case GeneralPrep = 'general_prep';
    case SpecificPrep = 'specific_prep';
    case Competition = 'competition';
    case Recovery = 'recovery';

    public function label(): string
    {
        return match ($this) {
            self::GeneralPrep => 'Persiapan umum',
            self::SpecificPrep => 'Persiapan khusus',
            self::Competition => 'Pertandingan',
            self::Recovery => 'Pemulihan',
        };
    }
}
